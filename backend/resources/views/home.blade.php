@extends('layouts.app')

@section('title', 'Beranda - Kembar Jaya Farm')

@section('content')
<!-- Hero Section -->
<div class="hero">
    <div class="hero-text">KEMBAR JAYA FARM</div>
    <div class="hero-sub">Edukasi Pertanian Terpadu &amp; Produk Kebun Berkualitas untuk Semua</div>
    <div style="display:flex; gap:12px; flex-wrap:wrap; justify-content:center; margin-top:20px;">
        <a href="{{ route('products.index') }}" class="hero-btn" style="margin-top:0;">Belanja Produk</a>
        <a href="{{ route('articles.index') }}" class="hero-btn" style="margin-top:0; background:#fff; color:var(--primary-dark);">Baca Berita &amp; Edukasi</a>
    </div>
</div>

<!-- Features -->
<div class="grid grid-4" style="margin-bottom:30px;">
    <a href="{{ route('products.index') }}" class="card" style="text-align:center; padding:20px; text-decoration:none; color:inherit;">
        <div style="font-size:28px; margin-bottom:8px;">🌱</div>
        <div style="font-weight:700; margin-bottom:4px;">Produk Segar</div>
        <div style="font-size:12px; color:var(--muted);">Bibit &amp; tanaman pilihan langsung dari kebun</div>
    </a>
    <a href="{{ route('articles.index') }}" class="card" style="text-align:center; padding:20px; text-decoration:none; color:inherit;">
        <div style="font-size:28px; margin-bottom:8px;">📚</div>
        <div style="font-weight:700; margin-bottom:4px;">Edukasi Pertanian</div>
        <div style="font-size:12px; color:var(--muted);">Artikel panduan bertani untuk pemula hingga mahir</div>
    </a>
    <a href="{{ route('cart.index') }}" class="card" style="text-align:center; padding:20px; text-decoration:none; color:inherit;">
        <div style="font-size:28px; margin-bottom:8px;">🛒</div>
        <div style="font-weight:700; margin-bottom:4px;">Belanja Mudah</div>
        <div style="font-size:12px; color:var(--muted);">Proses pemesanan cepat &amp; transparan</div>
    </a>
    <div class="card" role="button" tabindex="0" onclick="alert('Layanan Konsultasi Gratis via WhatsApp akan segera hadir.')" style="text-align:center; padding:20px; cursor:pointer;">
        <div style="font-size:28px; margin-bottom:8px;">💬</div>
        <div style="font-weight:700; margin-bottom:4px;">Konsultasi Gratis</div>
        <div style="font-size:12px; color:var(--muted);">Bantuan perawatan tanaman dari tim kami (WhatsApp segera hadir)</div>
    </div>
</div>

<!-- Produk Unggulan -->
<div class="section-header">
    <div class="section-title">Produk Unggulan</div>
    <a href="{{ route('products.index') }}" class="section-link">Lihat Semua &rarr;</a>
</div>
<div class="grid grid-4">
    @forelse($products as $product)
    <div class="card">
        <div class="card-img" @if($product->image_url) style="background-image: url('{{ $product->image_url }}');" @endif>
            @if(!$product->image_url) 🌱 {{ $product->category->name ?? 'Produk Kebun' }} @endif
        </div>
        <div class="card-body">
            <div class="card-meta">{{ $product->category->name ?? 'Umum' }}</div>
            <div class="card-title">{{ $product->name }}</div>
            <div class="card-text">{{ Str::limit($product->description, 65) }}</div>
            <div class="card-price">Rp{{ number_format($product->price, 0, ',', '.') }}</div>
            <a href="{{ route('products.show', $product->id) }}" class="card-btn">Lihat &amp; Beli</a>
        </div>
    </div>
    @empty
    <div style="grid-column: 1 / -1; text-align:center; color:#666; padding:40px; background:var(--surface); border-radius:12px;">Belum ada produk unggulan.</div>
    @endforelse
</div>

<!-- Artikel Edukasi Terbaru -->
<div class="section-header" style="margin-top:40px;">
    <div class="section-title">Berita &amp; Artikel Edukasi Terbaru</div>
    <a href="{{ route('articles.index') }}" class="section-link">Lihat Semua &rarr;</a>
</div>
<div class="grid grid-2">
    @forelse($articles as $article)
    <div class="article-card">
        <div class="article-img" @if($article->image_url) style="background-image: url('{{ $article->image_url }}');" @endif>
            @if(!$article->image_url) 📰 {{ $article->category ?? 'Edukasi' }} @endif
        </div>
        <div class="article-content">
            <div class="article-date">{{ $article->category ?? 'Edukasi' }} &bull; {{ $article->created_at->format('d M Y') }}</div>
            <div class="card-title">{{ $article->title }}</div>
            <div class="card-text">{{ $article->excerpt ?: Str::limit(strip_tags($article->content), 100) }}</div>
            <div style="margin-top:14px;">
                <a href="{{ route('articles.show', $article->slug ?: $article->id) }}" class="section-link">Baca Selengkapnya &rarr;</a>
            </div>
        </div>
    </div>
    @empty
    <div style="grid-column: 1 / -1; text-align:center; color:#666; padding:40px; background:var(--surface); border-radius:12px;">Belum ada artikel edukasi terbaru.</div>
    @endforelse
</div>

<!-- CTA Section -->
<div style="background: var(--surface); border: 2px solid var(--primary-dark); border-radius: 16px; padding: 36px 24px; text-align: center; margin-top: 40px;">
    <div style="font-size:22px; font-weight:700; color:var(--primary-dark); margin-bottom:8px;">Mulai Bertani Sekarang!</div>
    <div style="font-size:14px; color:var(--muted); margin-bottom:20px;">Dapatkan produk pertanian berkualitas dan panduan edukasi terbaik dari Kembar Jaya Farm.</div>
    <a href="{{ route('products.index') }}" class="hero-btn" style="margin-top:0;">Belanja Sekarang</a>
</div>
@endsection
