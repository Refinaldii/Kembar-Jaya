@extends('layouts.app')

@section('title', $product->name . ' - Kembar Jaya Farm')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:20px;">
    <div class="page-title" style="margin-bottom:0;">Detail Produk</div>
    <a href="{{ route('products.index') }}" class="section-link">&larr; Kembali ke Katalog</a>
</div>

<style>
.product-detail { display: grid; grid-template-columns: 1fr 1.1fr; gap: 32px; background: var(--surface); padding: 28px; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,0.06); }
.product-main-img { height: 360px; background: linear-gradient(135deg, #e8f5e9, #c8e6c9); display: flex; align-items: center; justify-content: center; border-radius: 10px; color: var(--primary-dark); font-weight: 600; background-size: cover; background-position: center; }
.product-info { display: flex; flex-direction: column; gap: 14px; }
.product-name { font-size: 26px; font-weight: 700; color: var(--primary-dark); line-height: 1.25; }
.product-price-big { font-size: 28px; font-weight: 700; color: var(--primary); }
.product-desc { font-size: 14px; color: #444; line-height: 1.7; padding: 16px 0; border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); white-space: pre-line; }
.qty-selector { display: inline-flex; align-items: center; border: 1px solid var(--border); border-radius: 8px; overflow: hidden; background: #fff; }
.qty-btn { width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; background: #f2f4f3; cursor: pointer; font-size: 18px; font-weight: 700; color: #333; border: none; }
.qty-btn:hover { background: #e2e8e4; }
.qty-display { width: 54px; height: 40px; text-align: center; font-size: 15px; font-weight: 600; border: none; }
@media (max-width: 768px) {
    .product-detail { grid-template-columns: 1fr; }
    .product-main-img { height: 260px; }
}
</style>

<div class="product-detail">
    <div>
        <div class="product-main-img" @if($product->image_url) style="background-image: url('{{ $product->image_url }}');" @endif>
            @if(!$product->image_url) 🌱 {{ $product->name }} @endif
        </div>
    </div>

    <div class="product-info">
        <div class="card-meta">{{ $product->category->name ?? 'Umum' }}</div>
        <h1 class="product-name">{{ $product->name }}</h1>
        <div class="product-price-big">Rp{{ number_format($product->price, 0, ',', '.') }}</div>

        <div>
            @if($product->stock > 5)
                <span class="status-badge status-completed">Tersedia ({{ $product->stock }} unit)</span>
            @elseif($product->stock > 0)
                <span class="status-badge status-pending">Stok Terbatas (Sisa {{ $product->stock }} unit)</span>
            @else
                <span class="status-badge" style="background:#f8d7da; color:#721c24;">Stok Habis</span>
            @endif
        </div>

        <div class="product-desc"><strong>Deskripsi Produk:</strong>
{{ $product->description ?: 'Produk pertanian berkualitas dari Kembar Jaya Farm.' }}</div>

        @if($product->stock > 0)
        <form action="{{ route('cart.add', $product->id) }}" method="POST">
            @csrf
            <div style="font-size:13px; font-weight:600; color:#444; margin-bottom:8px;">Jumlah Pembelian:</div>
            <div class="qty-selector" style="margin-bottom: 18px;">
                <button type="button" class="qty-btn" onclick="var i=this.nextElementSibling; i.value=Math.max(1, parseInt(i.value||1)-1);">-</button>
                <input type="number" name="quantity" class="qty-display" value="1" min="1" max="{{ $product->stock }}">
                <button type="button" class="qty-btn" onclick="var i=this.previousElementSibling; i.value=Math.min({{ $product->stock }}, parseInt(i.value||1)+1);">+</button>
            </div>

            <div style="display:flex; gap:12px; flex-wrap:wrap;">
                <button type="submit" class="btn-add-cart" style="flex:1; min-width:180px; padding:13px 18px; font-size:14px;">+ Tambah ke Keranjang</button>
                <button type="submit" name="buy_now" value="1" class="btn-add-cart" style="flex:1; min-width:180px; padding:13px 18px; font-size:14px; background:var(--primary-dark);">Beli Sekarang &rarr;</button>
            </div>
        </form>
        @else
        <div class="alert alert-error" style="margin-bottom:0;">Produk ini sedang kehabisan stok.</div>
        @endif
    </div>
</div>

@if($relatedProducts->isNotEmpty())
<div class="section-header" style="margin-top:40px;">
    <div class="section-title">Produk Terkait</div>
</div>
<div class="grid grid-4">
    @foreach($relatedProducts as $rel)
    <div class="card">
        <div class="card-img" style="height:140px; @if($rel->image_url) background-image: url('{{ $rel->image_url }}'); @endif">
            @if(!$rel->image_url) 🌱 {{ $rel->category->name ?? 'Produk' }} @endif
        </div>
        <div class="card-body">
            <div class="card-title">{{ $rel->name }}</div>
            <div class="card-price">Rp{{ number_format($rel->price, 0, ',', '.') }}</div>
            <a href="{{ route('products.show', $rel->id) }}" class="card-btn">Lihat Detail</a>
        </div>
    </div>
    @endforeach
</div>
@endif
@endsection
