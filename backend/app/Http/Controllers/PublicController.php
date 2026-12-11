<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function index()
    {
        $products = Product::with('category')->latest()->take(4)->get();
        $articles = Article::with('author')->published()->latest()->take(4)->get();
        $categories = Category::withCount('products')->get();

        return view('home', compact('products', 'articles', 'categories'));
    }

    public function products(Request $request)
    {
        $query = Product::with('category');

        if ($request->filled('q')) {
            $search = $request->string('q')->trim();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $cat = $request->string('category')->trim();
            $query->whereHas('category', function ($q) use ($cat) {
                $q->where('slug', $cat)->orWhere('id', $cat);
            });
        }

        match ($request->input('sort')) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'name_asc' => $query->orderBy('name', 'asc'),
            default => $query->latest(),
        };

        $products = $query->paginate(12)->withQueryString();
        $categories = Category::withCount('products')->get();

        return view('products', compact('products', 'categories'));
    }

    public function product($id)
    {
        $product = Product::with('category')->findOrFail($id);
        $relatedProducts = Product::with('category')
            ->where('id', '!=', $product->id)
            ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
            ->latest()
            ->take(4)
            ->get();

        return view('product_detail', compact('product', 'relatedProducts'));
    }

    public function articles(Request $request)
    {
        $baseQuery = Article::with('author')->published();

        $categories = Article::published()
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category');

        $featuredArticle = null;
        if (!$request->filled('q') && !$request->filled('category') && $request->integer('page', 1) === 1) {
            $featuredArticle = (clone $baseQuery)->latest()->first();
        }

        $query = (clone $baseQuery);

        if ($request->filled('q')) {
            $search = $request->string('q')->trim();
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->trim());
        }

        if ($featuredArticle) {
            $query->where('id', '!=', $featuredArticle->id);
        }

        $articles = $query->latest()->paginate(6)->withQueryString();

        return view('articles', compact('articles', 'featuredArticle', 'categories'));
    }

    public function article($slugOrId)
    {
        $article = Article::with('author')
            ->published()
            ->where(function ($q) use ($slugOrId) {
                if (is_numeric($slugOrId)) {
                    $q->where('id', (int) $slugOrId)->orWhere('slug', $slugOrId);
                } else {
                    $q->where('slug', $slugOrId);
                }
            })
            ->firstOrFail();

        $relatedArticles = Article::with('author')
            ->published()
            ->where('id', '!=', $article->id)
            ->when($article->category, fn ($q) => $q->where('category', $article->category))
            ->latest()
            ->take(3)
            ->get();

        return view('article_detail', compact('article', 'relatedArticles'));
    }
}
