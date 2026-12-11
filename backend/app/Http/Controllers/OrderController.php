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

    public function confirmPayment(Order $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        if ($order->payment_method === 'cod') {
            return back()->with('error', 'Pembayaran COD dilakukan saat pesanan diterima.');
        }

        if ($order->status === 'pending') {
            $order->update(['status' => 'paid']);
            return back()->with('success', 'Konfirmasi pembayaran diterima! Pesanan Anda sedang diproses.');
        }

        return back();
    }

    public function downloadPaymentProof(Order $order)
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        if (!$order->payment_proof || !Storage::disk('local')->exists($order->payment_proof)) {
            abort(404);
        }

        $extension = pathinfo($order->payment_proof, PATHINFO_EXTENSION);
        $orderNumber = $order->order_number ?: 'order-' . $order->id;

        return Storage::disk('local')->download(
            $order->payment_proof,
            'bukti-pembayaran-' . $orderNumber . ($extension ? '.' . $extension : ''),
        );
    }
}
