@extends('layouts.app')

@section('title', $article->title . ' - Kembar Jaya Farm')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:20px;">
    <div class="page-title" style="margin-bottom:0;">Baca Berita &amp; Edukasi</div>
    <a href="{{ route('articles.index') }}" class="section-link">&larr; Kembali ke Daftar Berita</a>
</div>

<article style="max-width:860px; margin:0 auto; background:var(--surface); padding:32px; border-radius:14px; box-shadow:0 8px 24px rgba(0,0,0,0.06);">
    <div class="article-date" style="margin-bottom:10px;">
        {{ $article->category ?? 'Edukasi Pertanian' }} &bull; {{ $article->created_at->format('d F Y') }}
        @if($article->author) &bull; Oleh {{ $article->author->name }} @endif
    </div>
    <h1 style="font-size:28px; color:var(--primary-dark); line-height:1.3; margin-bottom:22px;">{{ $article->title }}</h1>

    <div style="width:100%; height:320px; border-radius:12px; margin-bottom:26px; background: linear-gradient(135deg, #e8f5e9, #c8e6c9); display:flex; align-items:center; justify-content:center; color:var(--primary-dark); font-weight:600; background-size:cover; background-position:center; @if($article->image_url) background-image: url('{{ $article->image_url }}'); @endif">
        @if(!$article->image_url) 📰 {{ $article->category ?? 'Edukasi Pertanian' }} @endif
    </div>

    <div style="font-size:15px; line-height:1.85; color:#2f3b45;">
        @if(Str::contains($article->content, ['<p>', '<h', '<ul>', '<ol>', '<br']))
            {!! $article->content !!}
        @else
            {!! nl2br(e($article->content)) !!}
        @endif
    </div>
</article>

@if($relatedArticles->isNotEmpty())
<div class="section-header" style="margin-top:44px;">
    <div class="section-title">Artikel Terkait</div>
</div>
<div class="grid grid-3">
    @foreach($relatedArticles as $rel)
    <div class="card">
        <div class="card-img" style="height:140px; @if($rel->image_url) background-image: url('{{ $rel->image_url }}'); @endif">
            @if(!$rel->image_url) 📰 {{ $rel->category ?? 'Edukasi' }} @endif
        </div>
        <div class="card-body">
            <div class="card-meta">{{ $rel->created_at->format('d M Y') }}</div>
            <div class="card-title">{{ $rel->title }}</div>
            <div class="card-text">{{ $rel->excerpt ?: Str::limit(strip_tags($rel->content), 85) }}</div>
            <a href="{{ route('articles.show', $rel->slug ?: $rel->id) }}" class="card-btn">Baca Artikel</a>
        </div>
    </div>
    @endforeach
</div>
@endif
@endsection
