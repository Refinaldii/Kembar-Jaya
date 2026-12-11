@extends('layouts.app')

@section('title', 'Checkout - Kembar Jaya Farm')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:20px;">
    <div class="page-title" style="margin-bottom:0;">Pembayaran &amp; Pengiriman</div>
    <a href="{{ route('cart.index') }}" class="section-link">&larr; Kembali ke Keranjang</a>
</div>

<div style="display: grid; grid-template-columns: 1.6fr 1fr; gap: 28px;">
    <!-- Form Pembayaran -->
    <div style="background: var(--surface); padding: 28px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.06);">
        <form action="{{ route('checkout.store') }}" method="POST">
            @csrf
            <h3 style="margin-bottom: 18px; color: var(--primary-dark);">Informasi Penerima &amp; Alamat</h3>

            <div class="grid grid-2" style="margin:0 0 14px; gap:14px;">
                <div>
                    <label style="display: block; font-size: 13px; font-weight:600; margin-bottom: 6px;">Nama Penerima</label>
                    <input type="text" name="recipient_name" value="{{ old('recipient_name', auth()->user()->name) }}" class="form-input" style="width: 100%;" required placeholder="Nama lengkap penerima">
                </div>
                <div>
                    <label style="display: block; font-size: 13px; font-weight:600; margin-bottom: 6px;">No. Telepon / WhatsApp</label>
                    <input type="text" name="recipient_phone" value="{{ old('recipient_phone') }}" class="form-input" style="width: 100%;" required placeholder="08xxxxxxxxxx">
                </div>
            </div>

            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 13px; font-weight:600; margin-bottom: 6px;">Alamat Lengkap</label>
                <textarea name="shipping_address" class="form-input" style="width: 100%; height: 90px;" required placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan...">{{ old('shipping_address') }}</textarea>
            </div>

            <div class="grid grid-2" style="margin:0 0 14px; gap:14px;">
                <div>
                    <label style="display: block; font-size: 13px; font-weight:600; margin-bottom: 6px;">Kota / Kecamatan</label>
                    <input type="text" name="shipping_city" value="{{ old('shipping_city') }}" class="form-input" style="width: 100%;" required placeholder="Contoh: Sleman, Yogyakarta">
                </div>
                <div>
                    <label style="display: block; font-size: 13px; font-weight:600; margin-bottom: 6px;">Kode Pos (Opsional)</label>
                    <input type="text" name="postal_code" value="{{ old('postal_code') }}" class="form-input" style="width: 100%;" placeholder="55xxx">
                </div>
            </div>

            <div style="margin-bottom: 24px;">
                <label style="display: block; font-size: 13px; font-weight:600; margin-bottom: 6px;">Catatan Pengiriman (Opsional)</label>
                <input type="text" name="notes" value="{{ old('notes') }}" class="form-input" style="width: 100%;" placeholder="Patokan rumah atau catatan khusus...">
            </div>

            <h3 style="margin-bottom: 14px; color: var(--primary-dark);">Metode Pembayaran</h3>
            <div style="display:flex; flex-direction:column; gap:10px; margin-bottom: 24px;">
                <label style="display: flex; align-items:center; gap:10px; background:#fff; padding:12px 14px; border-radius:8px; border:1px solid var(--border); cursor:pointer;">
                    <input type="radio" name="payment_method" value="bank_transfer" {{ old('payment_method', 'bank_transfer') === 'bank_transfer' ? 'checked' : '' }} required>
                    <div>
                        <div style="font-weight:600;">Transfer Bank (BCA / Mandiri)</div>
                        <div style="font-size:12px; color:var(--muted);">Verifikasi transfer manual / konfirmasi pesanan</div>
                    </div>
                </label>
                <label style="display: flex; align-items:center; gap:10px; background:#fff; padding:12px 14px; border-radius:8px; border:1px solid var(--border); cursor:pointer;">
                    <input type="radio" name="payment_method" value="e_wallet" {{ old('payment_method') === 'e_wallet' ? 'checked' : '' }} required>
                    <div>
                        <div style="font-weight:600;">E-Wallet (GoPay / OVO / DANA)</div>
                        <div style="font-size:12px; color:var(--muted);">Pembayaran instan via dompet digital</div>
                    </div>
                </label>
                <label style="display: flex; align-items:center; gap:10px; background:#fff; padding:12px 14px; border-radius:8px; border:1px solid var(--border); cursor:pointer;">
                    <input type="radio" name="payment_method" value="cod" {{ old('payment_method') === 'cod' ? 'checked' : '' }} required>
                    <div>
                        <div style="font-weight:600;">Cash on Delivery (Bayar di Tempat)</div>
                        <div style="font-size:12px; color:var(--muted);">Bayar langsung saat pesanan tiba</div>
                    </div>
                </label>
            </div>

            <button type="submit" class="btn-auth" style="width:100%; padding: 14px; font-size: 16px;">Konfirmasi &amp; Buat Pesanan &rarr;</button>
        </form>
    </div>

    <!-- Ringkasan Pesanan -->
    <div style="background: var(--surface); padding: 28px; border-radius: 14px; align-self: start; box-shadow: 0 8px 24px rgba(0,0,0,0.06);">
        <h3 style="margin-bottom: 18px; color: var(--primary-dark);">Ringkasan Pesanan</h3>
        <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 18px;">
            @foreach($cart as $item)
            <div style="display: flex; justify-content: space-between; font-size: 14px; gap:10px;">
                <span>{{ $item['name'] }} <strong>(x{{ $item['quantity'] }})</strong></span>
                <span style="white-space:nowrap;">Rp{{ number_format($item['price'] * $item['quantity'], 0, ',', '.') }}</span>
            </div>
            @endforeach
        </div>
        <div style="border-top: 1px solid var(--border); padding-top: 12px; display:flex; flex-direction:column; gap:8px; font-size:14px;">
            <div style="display:flex; justify-content:space-between;">
                <span>Subtotal</span>
                <span>Rp{{ number_format($total, 0, ',', '.') }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; color:var(--muted);">
                <span>Ongkos Kirim</span>
                <span>Rp{{ number_format($shippingCost, 0, ',', '.') }} (Menyusul)</span>
            </div>
        </div>
        <div style="border-top: 2px solid var(--border); margin-top:14px; padding-top: 14px; display: flex; justify-content: space-between; font-size: 18px; font-weight: 700;">
            <span>Total</span>
            <span style="color: var(--primary);">Rp{{ number_format($total + $shippingCost, 0, ',', '.') }}</span>
        </div>
        <div style="margin-top:12px; font-size:12px; color:var(--muted); background:#fff; padding:10px 12px; border-radius:8px;">
            Catatan: Integrasi API ongkos kirim belum diaktifkan; tim kami akan mengonfirmasi pengiriman jika diperlukan.
        </div>
    </div>
</div>
@endsection
