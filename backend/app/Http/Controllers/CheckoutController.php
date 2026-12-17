<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function index()
    {
        $cart = session()->get(CartController::sessionKey(), []);
        if (empty($cart)) {
            return redirect()->route('cart.index')->with('error', 'Keranjang belanja masih kosong.');
        }

        $products = Product::whereIn('id', array_keys($cart))->get()->keyBy('id');
        $validatedCart = [];
        $total = 0;

        foreach ($cart as $id => $item) {
            $product = $products->get((int) $id);
            if (!$product || $product->stock < $item['quantity']) {
                return redirect()->route('cart.index')->with('error', 'Stok produk "' . ($item['name'] ?? 'Item') . '" tidak mencukupi. Silakan perbarui keranjang.');
            }
            $validatedCart[$id] = array_merge($item, [
                'price' => (float) $product->price,
                'name' => $product->name,
            ]);
            $total += (float) $product->price * (int) $item['quantity'];
        }

        return view('checkout', [
            'cart' => $validatedCart,
            'total' => $total,
            'shippingCost' => 0,
        ]);
    }

    public function store(Request $request)
    {
        $cart = session()->get(CartController::sessionKey(), []);
        if (empty($cart)) {
            return redirect()->route('cart.index')->with('error', 'Keranjang belanja masih kosong.');
        }

        $validated = $request->validate([
            'recipient_name' => 'required|string|max:120',
            'recipient_phone' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'shipping_address' => 'required|string|max:500',
            'shipping_city' => 'required|string|max:120',
            'postal_code' => ['nullable', 'regex:/^[0-9]{5}$/'],
            'notes' => 'nullable|string|max:500',
            'payment_method' => 'required|in:bank_transfer,e_wallet,cod',
        ], [
            'recipient_name.required' => 'Nama penerima wajib diisi.',
            'recipient_phone.required' => 'Nomor telepon wajib diisi.',
            'recipient_phone.regex' => 'Nomor telepon harus terdiri dari 10 sampai 15 digit angka.',
            'shipping_address.required' => 'Alamat lengkap pengiriman wajib diisi.',
            'shipping_city.required' => 'Kota / kecamatan wajib diisi.',
            'postal_code.regex' => 'Kode pos harus terdiri dari 5 digit angka.',
            'payment_method.required' => 'Silakan pilih metode pembayaran.',
        ]);

        try {
            $order = DB::transaction(function () use ($cart, $validated) {
                $subtotal = 0;
                $lineItems = [];

                foreach ($cart as $productId => $item) {
                    $product = Product::lockForUpdate()->find((int) $productId);
                    $qty = max(1, (int) ($item['quantity'] ?? 1));

                    if (!$product) {
                        throw new \RuntimeException('Produk tidak lagi tersedia.');
                    }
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

                // Shipping API postponed: shipping_cost defaults to 0
                $shippingCost = 0;
                $totalAmount = $subtotal + $shippingCost;

                $order = Order::create([
                    'order_number' => 'KJF-' . date('Ymd') . '-' . strtoupper(Str::random(4)),
                    'user_id' => auth()->id(),
                    'recipient_name' => $validated['recipient_name'],
                    'recipient_phone' => $validated['recipient_phone'],
                    'shipping_address' => $validated['shipping_address'],
                    'shipping_city' => $validated['shipping_city'],
                    'postal_code' => $validated['postal_code'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'shipping_cost' => $shippingCost,
                    'total_amount' => $totalAmount,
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

                return $order;
            });
        } catch (\RuntimeException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        session()->forget(CartController::sessionKey());

        $successMessage = $order->payment_method === 'cod'
            ? 'Pesanan ' . $order->order_number . ' berhasil dibuat! Pembayaran dilakukan saat barang diterima.'
            : 'Pesanan ' . $order->order_number . ' berhasil dibuat! Silakan selesaikan pembayaran.';

        return redirect()->route('orders.show', $order->id)
            ->with('success', $successMessage);
    }
}
