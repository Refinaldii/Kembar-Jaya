<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with('items.product')
            ->where('user_id', auth()->id());

        if ($request->filled('status') && array_key_exists($request->input('status'), Order::STATUS_LABELS)) {
            $query->where('status', $request->input('status'));
        }

        $orders = $query->latest()->paginate(10)->withQueryString();

        return view('orders', compact('orders'));
    }

    public function show(Order $order)
    {
        if ($order->user_id !== auth()->id() && auth()->user()?->role !== 'admin') {
            abort(403);
        }

        $order->load('items.product');

        return view('order_detail', compact('order'));
    }

    public function confirmPayment(Request $request, Order $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        if ($order->payment_method === 'cod') {
            return back()->with('error', 'Pembayaran COD dilakukan saat pesanan diterima.');
        }

        if ($order->status !== 'pending') {
            return back()->with('error', 'Bukti hanya dapat dikirim untuk pesanan yang menunggu pembayaran.');
        }

        $validated = $request->validate([
            'payment_proof' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ], [
            'payment_proof.required' => 'Pilih foto atau bukti pembayaran terlebih dahulu.',
            'payment_proof.mimes' => 'Bukti pembayaran harus berupa JPG, PNG, WEBP, atau PDF.',
            'payment_proof.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ]);

        $path = $validated['payment_proof']->store('payment-proofs', 'local');

        if (!$path) {
            return back()->with('error', 'Bukti pembayaran gagal disimpan. Silakan coba lagi.');
        }

        $previousPath = $order->payment_proof;
        $order->update(['payment_proof' => $path]);

        if ($previousPath && $previousPath !== $path) {
            Storage::disk('local')->delete($previousPath);
        }

        return back()->with('success', 'Bukti pembayaran berhasil dikirim dan menunggu verifikasi admin.');
    }

    public function showPaymentProof(Order $order)
    {
        abort_unless($order->user_id === auth()->id() || auth()->user()?->role === 'admin', 403);

        if (!$order->payment_proof || !Storage::disk('local')->exists($order->payment_proof)) {
            abort(404);
        }

        return Storage::disk('local')->response($order->payment_proof);
    }

    public function downloadPaymentProof(Request $request, Order $order)
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        if (!$order->payment_proof || !Storage::disk('local')->exists($order->payment_proof)) {
            abort(404);
        }

        if ($request->boolean('inline')) {
            return Storage::disk('local')->response($order->payment_proof);
        }

        $extension = pathinfo($order->payment_proof, PATHINFO_EXTENSION);
        $orderNumber = $order->order_number ?: 'order-' . $order->id;

        return Storage::disk('local')->download(
            $order->payment_proof,
            'bukti-pembayaran-' . $orderNumber . ($extension ? '.' . $extension : ''),
        );
    }
}
