@extends('layouts.app')

@section('title', 'Riwayat Pesanan - Kembar Jaya Farm')

@section('content')
<div class="page-title">Riwayat Pesanan Saya</div>

<div class="filter-tabs">
    <a href="{{ route('orders.index') }}" class="filter-tab {{ !request('status') ? 'active' : '' }}">Semua</a>
    @foreach(\App\Models\Order::STATUS_LABELS as $key => $label)
        <a href="{{ route('orders.index', ['status' => $key]) }}" class="filter-tab {{ request('status') === $key ? 'active' : '' }}">{{ $label }}</a>
    @endforeach
</div>

<div style="background: var(--surface); padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.06); overflow-x:auto;">
    <table style="width:100%; border-collapse:collapse; min-width:650px;">
        <thead>
            <tr style="border-bottom:2px solid var(--border); text-align:left; font-size:13px; color:var(--muted);">
                <th style="padding:12px 10px;">No. Pesanan</th>
                <th style="padding:12px 10px;">Tanggal</th>
                <th style="padding:12px 10px;">Item</th>
                <th style="padding:12px 10px;">Metode</th>
                <th style="padding:12px 10px;">Total</th>
                <th style="padding:12px 10px;">Status</th>
                <th style="padding:12px 10px;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $order)
            <tr style="border-bottom:1px solid var(--border);">
                <td style="padding:14px 10px; font-weight:700; color:var(--primary-dark);">{{ $order->order_number ?? ('#ORD-' . $order->id) }}</td>
                <td style="padding:14px 10px; font-size:13px;">{{ $order->created_at->format('d M Y H:i') }}</td>
                <td style="padding:14px 10px; font-size:13px;">{{ $order->items->sum('quantity') }} item</td>
                <td style="padding:14px 10px; font-size:13px;">{{ $order->payment_method_label }}</td>
                <td style="padding:14px 10px; font-weight:700;">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</td>
                <td style="padding:14px 10px;">
                    <span class="status-badge status-{{ $order->status }}">{{ $order->status_label }}</span>
                </td>
                <td style="padding:14px 10px;">
                    <a href="{{ route('orders.show', $order->id) }}" class="btn-sm">Detail</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" style="padding:40px; text-align:center; color:var(--muted);">
                    Belum ada pesanan. <a href="{{ route('products.index') }}" class="section-link">Belanja sekarang</a>.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($orders->hasPages())
    <div class="pagination-wrap">
        {{ $orders->links() }}
    </div>
@endif
@endsection
