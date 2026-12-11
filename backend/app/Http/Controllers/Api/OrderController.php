<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with('items.product')
            ->where('user_id', $request->user()->id);

        if ($request->filled('status') && array_key_exists($request->input('status'), Order::STATUS_LABELS)) {
            $query->where('status', $request->input('status'));
        }

        $orders = $query->latest()->get()->map(fn ($o) => $this->transform($o));

        return response()->json([
            'data' => $orders,
        ]);
    }

    public function show(Request $request, $id)
    {
        $order = Order::with('items.product')
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json([
            'data' => $this->transform($order),
        ]);
    }

    public function uploadPaymentProof(Request $request, $id)
    {
        $validated = $request->validate([
            'payment_proof' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ], [
            'payment_proof.required' => 'Pilih bukti pembayaran terlebih dahulu.',
            'payment_proof.mimes' => 'Bukti pembayaran harus berupa JPG, PNG, WEBP, atau PDF.',
            'payment_proof.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ]);

        $order = Order::where('user_id', $request->user()->id)->findOrFail($id);

        if ($order->payment_method === 'cod') {
            return response()->json([
                'message' => 'Pesanan COD tidak memerlukan bukti pembayaran.',
            ], 422);
        }

        if ($order->status !== 'pending') {
            return response()->json([
                'message' => 'Bukti hanya dapat dikirim untuk pesanan yang menunggu pembayaran.',
            ], 422);
        }

        $path = $validated['payment_proof']->store('payment-proofs', 'local');

        if (!$path) {
            return response()->json([
                'message' => 'Bukti pembayaran gagal disimpan. Silakan coba lagi.',
            ], 500);
        }

        $previousPath = $order->payment_proof;
        $order->update(['payment_proof' => $path]);

        if ($previousPath && $previousPath !== $path) {
            Storage::disk('public')->delete($previousPath);
        }

        $order->load('items.product');

        return response()->json([
            'message' => 'Bukti pembayaran berhasil dikirim dan menunggu verifikasi admin.',
            'data' => $this->transform($order),
        ]);
    }

    public function downloadPaymentProof(Request $request, $id)
    {
        $order = Order::where('user_id', $request->user()->id)->findOrFail($id);

        if (!$order->payment_proof || !Storage::disk('local')->exists($order->payment_proof)) {
            abort(404);
        }

        $extension = pathinfo($order->payment_proof, PATHINFO_EXTENSION);

        return Storage::disk('local')->download(
            $order->payment_proof,
            'bukti-pembayaran-' . $order->order_number . ($extension ? '.' . $extension : ''),
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'recipient_name' => 'required|string|max:120',
            'recipient_phone' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'shipping_address' => 'required|string|max:500',
            'shipping_city' => 'required|string|max:120',
            'postal_code' => ['nullable', 'regex:/^[0-9]{5}$/'],
            'notes' => 'nullable|string|max:500',
            'payment_method' => 'required|in:bank_transfer,e_wallet,cod',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ], [
            'recipient_name.required' => 'Nama penerima wajib diisi.',
            'recipient_phone.required' => 'Nomor telepon wajib diisi.',
            'recipient_phone.regex' => 'Nomor telepon harus terdiri dari 10 sampai 15 digit angka.',
            'shipping_address.required' => 'Alamat pengiriman wajib diisi.',
            'shipping_city.required' => 'Kota / kecamatan wajib diisi.',
            'postal_code.regex' => 'Kode pos harus terdiri dari 5 digit angka.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'items.required' => 'Keranjang belanja tidak boleh kosong.',
        ]);

        try {
            $order = DB::transaction(function () use ($request, $validated) {
                $subtotal = 0;
                $lineItems = [];

                foreach ($validated['items'] as $entry) {
                    $product = Product::lockForUpdate()->findOrFail((int) $entry['product_id']);
                    $qty = (int) $entry['quantity'];

                    if ($product->stock < $qty) {
                        throw new \RuntimeException('Stok "' . $product->name . '" hanya tersisa ' . $product->stock . ' unit.');
                    }

                    $price = (float) $product->price;
                    $subtotal += $price * $qty;
                    $lineItems[] = [
                        'product' => $product,
                        'quantity' => $qty,
                        'price' => $price,
                    ];
                }

                // Shipping API is postponed: shipping_cost defaults to 0
                $shippingCost = 0;

                $order = Order::create([
                    'order_number' => 'KJF-' . date('Ymd') . '-' . strtoupper(Str::random(4)),
                    'user_id' => $request->user()->id,
                    'recipient_name' => $validated['recipient_name'],
                    'recipient_phone' => $validated['recipient_phone'],
                    'shipping_address' => $validated['shipping_address'],
                    'shipping_city' => $validated['shipping_city'],
                    'postal_code' => $validated['postal_code'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'shipping_cost' => $shippingCost,
                    'total_amount' => $subtotal + $shippingCost,
                    'payment_method' => $validated['payment_method'],
                    'status' => 'pending',
                ]);

                foreach ($lineItems as $line) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $line['product']->id,
                        'quantity' => $line['quantity'],
                        'price' => $line['price'],
                    ]);
                    $line['product']->decrement('stock', $line['quantity']);
                }

                return $order->load('items.product');
            });
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'Pesanan berhasil dibuat!',
            'data' => $this->transform($order),
        ], 201);
    }

    public function confirmPayment(Request $request, $id)
    {
        $order = Order::with('items.product')
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        if ($order->payment_method === 'cod') {
            return response()->json([
                'message' => 'Pembayaran COD dilakukan saat pesanan diterima.',
            ], 422);
        }

        return response()->json([
            'message' => $order->payment_proof
                ? 'Bukti pembayaran sedang menunggu verifikasi admin.'
                : 'Unggah bukti pembayaran terlebih dahulu.',
            'data' => $this->transform($order),
        ], 422);
    }

    private function transform(Order $order): array
    {
        return [
            'id' => $order->id,
            'order_number' => $order->order_number ?? ('#ORD-' . $order->id),
            'recipient_name' => $order->recipient_name,
            'recipient_phone' => $order->recipient_phone,
            'shipping_address' => $order->shipping_address,
            'shipping_city' => $order->shipping_city,
            'postal_code' => $order->postal_code,
            'notes' => $order->notes,
            'shipping_cost' => (float) $order->shipping_cost,
            'total_amount' => (float) $order->total_amount,
            'payment_method' => $order->payment_method,
            'payment_method_label' => $order->payment_method_label,
            'has_payment_proof' => (bool) $order->payment_proof,
            'payment_proof_extension' => $order->payment_proof
                ? strtolower(pathinfo($order->payment_proof, PATHINFO_EXTENSION))
                : null,
            'status' => $order->status,
            'status_label' => $order->status_label,
            'created_at' => $order->created_at?->toISOString(),
            'items' => $order->items->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product?->name ?? 'Produk #' . $item->product_id,
                'image_url' => $item->product?->image_url,
                'quantity' => (int) $item->quantity,
                'price' => (float) $item->price,
                'subtotal' => (float) ($item->price * $item->quantity),
            ])->values(),
        ];
    }
}
