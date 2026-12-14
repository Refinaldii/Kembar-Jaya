@extends('layouts.app')

@section('title', 'Detail Pesanan - Kembar Jaya Farm')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:20px;">
    <div class="page-title" style="margin-bottom:0;">Detail Pesanan {{ $order->order_number ?? ('#ORD-' . $order->id) }}</div>
    <a href="{{ route('orders.index') }}" class="section-link">&larr; Kembali ke Riwayat Pesanan</a>
</div>

<div class="grid grid-2" style="margin-top:0;">
    <div style="background: var(--surface); padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.06);">
        <h3 style="color:var(--primary-dark); margin-bottom:14px;">Informasi Pesanan</h3>
        <p style="font-size:14px; line-height:1.9;">
            <strong>No. Pesanan:</strong> {{ $order->order_number ?? ('#ORD-' . $order->id) }}<br>
            <strong>Tanggal:</strong> {{ $order->created_at->format('d F Y, H:i') }}<br>
            <strong>Status:</strong> <span class="status-badge status-{{ $order->status }}">{{ $order->status_label }}</span><br>
            <strong>Pembayaran:</strong> {{ $order->payment_method_label }}
        </p>

        @if($order->status === 'pending' && $order->payment_method !== 'cod')
        <div style="margin-top:18px; padding:16px; background:#fff; border-radius:10px; border:1px solid var(--border);">
            <div style="font-weight:700; color:var(--primary-dark); margin-bottom:6px;">Instruksi Pembayaran</div>
            <p style="font-size:13px; color:var(--muted); line-height:1.6; margin-bottom:12px;">
                @if($order->payment_method === 'bank_transfer')
                    Silakan transfer sebesar <strong>Rp{{ number_format($order->total_amount, 0, ',', '.') }}</strong> ke Rekening BCA <strong>780-561-6393</strong> a.n. <strong>Kembar Jaya Farm</strong>.
                @else
                    Silakan selesaikan pembayaran e-wallet sebesar <strong>Rp{{ number_format($order->total_amount, 0, ',', '.') }}</strong> ke nomor <strong>0812-3456-7890</strong> a.n. <strong>Kembar Jaya Farm</strong>.
                @endif
            </p>

            @if($order->payment_proof)
                <div style="margin-bottom:14px; padding:12px; background:#eef7ee; border:1px solid #c3e6cb; border-radius:8px; font-size:13px; color:#155724;">
                    <div style="font-weight:600; margin-bottom:8px;">Bukti pembayaran sudah dikirim dan menunggu verifikasi admin.</div>
                    @if($order->hasImagePaymentProof())
                        <div style="margin-bottom:8px;">
                            <a href="{{ route('orders.payment-proof', $order) }}" target="_blank" rel="noopener">
                                <img src="{{ route('orders.payment-proof', $order) }}" alt="Bukti Pembayaran {{ $order->order_number }}" style="max-width:100%; max-height:220px; border-radius:8px; border:1px solid var(--border); display:block;">
                            </a>
                        </div>
                    @endif
                    <a href="{{ route('orders.payment-proof', $order) }}" target="_blank" rel="noopener" class="btn-sm btn-secondary" style="display:inline-block; text-decoration:none;">Lihat Bukti Pembayaran</a>
                </div>
            @endif

            <form action="{{ route('orders.confirm-payment', $order->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div style="margin-bottom:12px;">
                    <label for="payment_proof" style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Upload Foto / Screenshot Bukti Pembayaran (JPG, PNG, WEBP, atau PDF; maks. 5 MB)</label>
                    <input type="file" id="payment_proof" name="payment_proof" class="form-input" style="width:100%;" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" required>
                </div>
                <button type="submit" class="btn-auth" style="padding:10px 18px; font-size:13px;">{{ $order->payment_proof ? 'Ganti Bukti Pembayaran' : 'Kirim Bukti Pembayaran' }}</button>
            </form>
        </div>
        @elseif($order->payment_proof)
        <div style="margin-top:18px; padding:16px; background:#fff; border-radius:10px; border:1px solid var(--border);">
            <div style="font-weight:700; color:var(--primary-dark); margin-bottom:8px;">Bukti Pembayaran</div>
            @if($order->hasImagePaymentProof())
                <div style="margin-bottom:8px;">
                    <a href="{{ route('orders.payment-proof', $order) }}" target="_blank" rel="noopener">
                        <img src="{{ route('orders.payment-proof', $order) }}" alt="Bukti Pembayaran {{ $order->order_number }}" style="max-width:100%; max-height:220px; border-radius:8px; border:1px solid var(--border); display:block;">
                    </a>
                </div>
            @endif
            <a href="{{ route('orders.payment-proof', $order) }}" target="_blank" rel="noopener" class="btn-sm btn-secondary" style="display:inline-block; text-decoration:none;">Lihat Bukti Pembayaran</a>
        </div>
        @endif
    </div>

    <div style="background: var(--surface); padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.06);">
        <h3 style="color:var(--primary-dark); margin-bottom:14px;">Alamat Pengiriman</h3>
        <p style="font-size:14px; line-height:1.9;">
            <strong>Penerima:</strong> {{ $order->recipient_name ?? $order->user->name }}<br>
            <strong>Telepon:</strong> {{ $order->recipient_phone ?? '-' }}<br>
            <strong>Alamat:</strong> {{ $order->shipping_address }}<br>
            <strong>Kota / Kode Pos:</strong> {{ $order->shipping_city ?? '-' }} {{ $order->postal_code ? '(' . $order->postal_code . ')' : '' }}<br>
            @if($order->notes)
                <strong>Catatan:</strong> {{ $order->notes }}
            @endif
        </p>
    </div>
</div>

<div style="background: var(--surface); padding: 24px; border-radius: 14px; margin-top:20px; box-shadow: 0 8px 24px rgba(0,0,0,0.06);">
    <h3 style="color:var(--primary-dark); margin-bottom:14px;">Daftar Produk</h3>
    <table style="width:100%; border-collapse:collapse;">
        <thead>
            <tr style="border-bottom:2px solid var(--border); text-align:left; font-size:13px; color:var(--muted);">
                <th style="padding:10px;">Produk</th>
                <th style="padding:10px;">Harga</th>
                <th style="padding:10px;">Jumlah</th>
                <th style="padding:10px;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
            <tr style="border-bottom:1px solid var(--border);">
                <td style="padding:12px 10px; font-weight:600;">{{ $item->product->name ?? 'Produk #' . $item->product_id }}</td>
                <td style="padding:12px 10px;">Rp{{ number_format($item->price, 0, ',', '.') }}</td>
                <td style="padding:12px 10px;">{{ $item->quantity }}</td>
                <td style="padding:12px 10px; font-weight:600;">Rp{{ number_format($item->price * $item->quantity, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <div style="margin-top:16px; text-align:right; font-size:18px; font-weight:700; color:var(--primary-dark);">
        Total: Rp{{ number_format($order->total_amount, 0, ',', '.') }}
    </div>
</div>
@endsection
