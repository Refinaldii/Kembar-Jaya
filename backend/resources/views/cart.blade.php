@extends('layouts.app')

@section('title', 'Keranjang Belanja - Kembar Jaya Farm')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:20px;">
    <div class="page-title" style="margin-bottom:0;">Keranjang Belanja</div>
    <a href="{{ route('products.index') }}" class="section-link">&larr; Lanjut Belanja</a>
</div>

<div style="background: var(--surface); padding: 24px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.06); overflow-x:auto;">
    <table style="width: 100%; border-collapse: collapse; min-width:620px;">
        <thead>
            <tr style="border-bottom: 2px solid var(--border); text-align: left; font-size:13px; color:var(--muted);">
                <th style="padding: 12px 10px;">Produk</th>
                <th style="padding: 12px 10px;">Harga</th>
                <th style="padding: 12px 10px;">Jumlah</th>
                <th style="padding: 12px 10px;">Subtotal</th>
                <th style="padding: 12px 10px;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($cart as $id => $item)
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 16px 10px;">
                    <div style="display: flex; align-items: center; gap: 14px;">
                        <div style="width: 60px; height: 60px; border-radius: 8px; background: linear-gradient(135deg, #e8f5e9, #c8e6c9); display:flex; align-items:center; justify-content:center; background-size: cover; background-position:center; flex-shrink:0; @if(!empty($item['image_url'])) background-image: url('{{ $item['image_url'] }}'); @endif">
                            @if(empty($item['image_url'])) 🌱 @endif
                        </div>
                        <div>
                            <a href="{{ route('products.show', $id) }}" style="font-weight: 600; color:var(--text); text-decoration:none;">{{ $item['name'] }}</a>
                            <div style="font-size:12px; color:var(--muted);">Stok tersedia: {{ $item['stock'] ?? '-' }}</div>
                        </div>
                    </div>
                </td>
                <td style="padding: 16px 10px;">Rp{{ number_format($item['price'], 0, ',', '.') }}</td>
                <td style="padding: 16px 10px;">
                    <form action="{{ route('cart.update', $id) }}" method="POST" style="display:inline-flex; align-items:center; gap:6px;">
                        @csrf
                        @method('PATCH')
                        <input type="number" name="quantity" value="{{ $item['quantity'] }}" min="1" max="{{ $item['stock'] ?? 999 }}" class="form-input" style="width:72px; padding:6px 8px; text-align:center;">
                        <button type="submit" class="btn-sm">Update</button>
                    </form>
                </td>
                <td style="padding: 16px 10px; font-weight: 700; color: var(--primary-dark);">Rp{{ number_format($item['price'] * $item['quantity'], 0, ',', '.') }}</td>
                <td style="padding: 16px 10px;">
                    <form action="{{ route('cart.remove', $id) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-sm btn-danger">Hapus</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" style="padding: 40px; text-align: center; color: var(--muted);">
                    Keranjang belanja masih kosong. <a href="{{ route('products.index') }}" class="section-link">Mulai belanja sekarang</a>.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    @if(count($cart) > 0)
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap:wrap; gap:16px; margin-top: 24px; padding-top: 20px; border-top: 2px solid var(--border);">
        <div>
            <div style="font-size: 20px; font-weight: 700;">Total Belanja: <span style="color: var(--primary);">Rp{{ number_format($total, 0, ',', '.') }}</span></div>
            <div style="font-size: 12px; color: var(--muted); margin-top: 4px;">Ongkos kirim akan dihitung terpisah setelah integrasi API pengiriman aktif.</div>
        </div>
        @auth
            <a href="{{ route('checkout.index') }}" class="btn-auth" style="padding: 12px 28px; font-size: 15px;">Lanjut ke Pembayaran &rarr;</a>
        @else
            <a href="{{ route('login') }}" class="btn-auth" style="padding: 12px 28px; font-size: 15px;">Login untuk Checkout &rarr;</a>
        @endauth
    </div>
    @endif
</div>
@endsection
