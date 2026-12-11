@extends('layouts.app')

@section('title', 'Berita & Edukasi Pertanian - Kembar Jaya Farm')

@section('content')
<div class="page-title">Berita &amp; Artikel Edukasi Pertanian</div>

<!-- Search Form -->
<form method="GET" action="{{ route('articles.index') }}" style="display:flex; gap:12px; margin-bottom:20px; flex-wrap:wrap; align-items:center; background:var(--surface); padding:16px; border-radius:12px;">
    @if(request('category'))
        <input type="hidden" name="category" value="{{ request('category') }}">
    @endif
    <input type="text" name="q" value="{{ request('q') }}" class="search-box" style="flex:1; min-width:220px;" placeholder="Cari berita atau panduan budidaya...">
    <button type="submit" class="btn-auth" style="padding:10px 18px;">Cari Artikel</button>
    @if(request()->hasAny(['q', 'category']))
        <a href="{{ route('articles.index') }}" class="btn-sm btn-secondary" style="padding:10px 14px;">Reset</a>
    @endif
</form>

<!-- Category Tabs -->
<div class="filter-tabs">
    <a href="{{ route('articles.index', request()->only('q')) }}" class="filter-tab {{ !request('category') ? 'active' : '' }}">Semua</a>
    @foreach($categories as $cat)
        <a href="{{ route('articles.index', array_merge(request()->only('q'), ['category' => $cat])) }}"
           class="filter-tab {{ request('category') === $cat ? 'active' : '' }}">
            {{ $cat }}
        </a>
    @endforeach
</div>

<!-- Featured Article -->
@if($featuredArticle)
<div class="article-card" style="margin-bottom:28px;">
    <div class="article-img" style="width:45%; min-height:260px; @if($featuredArticle->image_url) background-image: url('{{ $featuredArticle->image_url }}'); @endif">
        @if(!$featuredArticle->image_url) 📰 Artikel Pilihan @endif
    </div>
    <div class="article-content" style="justify-content:center; padding:28px;">
        <div class="article-date">{{ $featuredArticle->category ?? 'Edukasi' }} &bull; {{ $featuredArticle->created_at->format('d M Y') }}</div>
        <h2 style="font-size:22px; color:var(--primary-dark); margin-bottom:10px; line-height:1.3;">{{ $featuredArticle->title }}</h2>
        <p class="card-text" style="flex:0; margin-bottom:18px;">{{ $featuredArticle->excerpt ?: Str::limit(strip_tags($featuredArticle->content), 160) }}</p>
        <div>
            <a href="{{ route('articles.show', $featuredArticle->slug ?: $featuredArticle->id) }}" class="btn-auth" style="padding:10px 20px; font-size:13px;">Baca Selengkapnya &rarr;</a>
        </div>
    </div>
</div>
@endif

<!-- Article Grid -->
<div class="grid grid-3">
    @forelse($articles as $article)
    <div class="card">
        <div class="card-img" style="height:170px; @if($article->image_url) background-image: url('{{ $article->image_url }}'); @endif">
            @if(!$article->image_url) 📰 {{ $article->category ?? 'Edukasi' }} @endif
        </div>
        <div class="card-body">
            <div class="card-meta">{{ $article->category ?? 'Edukasi' }} &bull; {{ $article->created_at->format('d M Y') }}</div>
            <div class="card-title">{{ $article->title }}</div>
            <div class="card-text">{{ $article->excerpt ?: Str::limit(strip_tags($article->content), 110) }}</div>
            <div style="margin-top:14px;">
                <a href="{{ route('articles.show', $article->slug ?: $article->id) }}" class="card-btn">Baca Selengkapnya</a>
            </div>
        </div>
    </div>
    @empty
        @if(!$featuredArticle)
        <div style="grid-column: 1 / -1; text-align:center; color:#666; padding:40px; background:var(--surface); border-radius:12px;">
            Belum ada berita atau artikel yang cocok dengan pencarian Anda.
        </div>
        @endif
    @endforelse
</div>

@if($articles->hasPages())
    <div class="pagination-wrap">
        {{ $articles->links() }}
    </div>
@endif
@endsection
