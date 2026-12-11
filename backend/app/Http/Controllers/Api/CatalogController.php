<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function home()
    {
        $products = Product::with('category')->latest()->take(4)->get()->map(fn ($p) => $this->transformProduct($p));
        $articles = Article::with('author')->published()->latest()->take(4)->get()->map(fn ($a) => $this->transformArticle($a));
        $categories = Category::withCount('products')->get();

        return response()->json([
            'products' => $products,
            'articles' => $articles,
            'categories' => $categories,
        ]);
    }

    public function categories()
    {
        return response()->json([
            'data' => Category::withCount('products')->get(),
        ]);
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

        $perPage = min(48, max(1, $request->integer('per_page', 12)));
        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => $paginator->getCollection()->map(fn ($p) => $this->transformProduct($p))->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function product($id)
    {
        $product = Product::with('category')->findOrFail($id);

        $related = Product::with('category')
            ->where('id', '!=', $product->id)
            ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
            ->latest()
            ->take(4)
            ->get()
            ->map(fn ($p) => $this->transformProduct($p));

        return response()->json([
            'data' => $this->transformProduct($product),
            'related' => $related,
        ]);
    }

    private function transformProduct(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => (float) $product->price,
            'stock' => (int) $product->stock,
            'image_url' => $product->image_url,
            'category_id' => $product->category_id,
            'category' => $product->category ? [
                'id' => $product->category->id,
                'name' => $product->category->name,
                'slug' => $product->category->slug,
            ] : null,
            'created_at' => $product->created_at?->toISOString(),
        ];
    }

    private function transformArticle(Article $article): array
    {
        return [
            'id' => $article->id,
            'title' => $article->title,
            'slug' => $article->slug,
            'category' => $article->category,
            'excerpt' => $article->excerpt,
            'image_url' => $article->image_url,
            'author' => $article->author?->name ?? 'Admin Kembar Jaya',
            'created_at' => $article->created_at?->toISOString(),
        ];
    }
}
