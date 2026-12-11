@extends('layouts.app')

@section('title', 'Katalog Produk - Kembar Jaya Farm')

@section('content')
<div class="page-title">Katalog Produk</div>

<!-- Filter & Search -->
<form method="GET" action="{{ route('products.index') }}" style="display:flex; gap:12px; margin-bottom:24px; flex-wrap:wrap; align-items:center; background:var(--surface); padding:16px; border-radius:12px;">
    <input type="text" name="q" value="{{ request('q') }}" class="search-box" style="flex:1; min-width:220px;" placeholder="Cari produk tanaman, pupuk, bibit...">
    <select name="category" class="form-input" style="min-width:180px;">
        <option value="">Semua Kategori</option>
        @foreach($categories as $category)
            <option value="{{ $category->slug }}" {{ request('category') == $category->slug || request('category') == (string) $category->id ? 'selected' : '' }}>
                {{ $category->name }} ({{ $category->products_count }})
            </option>
        @endforeach
    </select>
    <select name="sort" class="form-input" style="min-width:170px;">
        <option value="latest" {{ request('sort', 'latest') === 'latest' ? 'selected' : '' }}>Urutkan: Terbaru</option>
        <option value="price_asc" {{ request('sort') === 'price_asc' ? 'selected' : '' }}>Harga: Terendah</option>
        <option value="price_desc" {{ request('sort') === 'price_desc' ? 'selected' : '' }}>Harga: Tertinggi</option>
        <option value="name_asc" {{ request('sort') === 'name_asc' ? 'selected' : '' }}>Nama: A - Z</option>
    </select>
    <button type="submit" class="btn-auth" style="padding:10px 18px;">Cari</button>
    @if(request()->hasAny(['q', 'category', 'sort']))
        <a href="{{ route('products.index') }}" class="btn-sm btn-secondary" style="padding:10px 14px;">Reset</a>
    @endif
</form>

<div class="grid grid-4">
    @forelse($products as $product)
    <div class="card">
        <div class="card-img" @if($product->image_url) style="background-image: url('{{ $product->image_url }}');" @endif>
            @if(!$product->image_url) 🌱 {{ $product->category->name ?? 'Produk' }} @endif
        </div>
        <div class="card-body">
            <div class="card-meta">{{ $product->category->name ?? 'Umum' }} &bull; Stok: {{ $product->stock }}</div>
            <div class="card-title">{{ $product->name }}</div>
            <div class="card-text">{{ Str::limit($product->description, 65) }}</div>
            <div class="card-price">Rp{{ number_format($product->price, 0, ',', '.') }}</div>
            <div style="display:flex; gap:8px; margin-top:12px;">
                <a href="{{ route('products.show', $product->id) }}" class="card-btn" style="margin-top:0; flex:1;">Detail</a>
                @if($product->stock > 0)
                    <form action="{{ route('cart.add', $product->id) }}" method="POST" style="flex:1;">
                        @csrf
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit" class="card-btn" style="margin-top:0; background:var(--primary-dark);">+ Keranjang</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
    @empty
    <div style="grid-column: 1 / -1; text-align:center; color:#666; padding:40px; background:var(--surface); border-radius:12px;">
        Produk tidak ditemukan.
    </div>
    @endforelse
</div>

@if($products->hasPages())
    <div class="pagination-wrap">
        {{ $products->links() }}
    </div>
@endif
@endsection
