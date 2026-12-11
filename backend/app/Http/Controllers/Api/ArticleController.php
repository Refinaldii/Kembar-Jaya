<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $baseQuery = Article::with('author')->published();

        $categories = Article::published()
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->values();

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

        $perPage = min(24, max(1, $request->integer('per_page', 9)));
        $paginator = $query->latest()->paginate($perPage);

        return response()->json([
            'data' => $paginator->getCollection()->map(fn ($a) => $this->transform($a, false))->values(),
            'categories' => $categories,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show($slugOrId)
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

        $related = Article::with('author')
            ->published()
            ->where('id', '!=', $article->id)
            ->when($article->category, fn ($q) => $q->where('category', $article->category))
            ->latest()
            ->take(3)
            ->get()
            ->map(fn ($a) => $this->transform($a, false));

        return response()->json([
            'data' => $this->transform($article, true),
            'related' => $related,
        ]);
    }

    private function transform(Article $article, bool $withContent): array
    {
        $data = [
            'id' => $article->id,
            'title' => $article->title,
            'slug' => $article->slug,
            'category' => $article->category,
            'excerpt' => $article->excerpt,
            'image_url' => $article->image_url,
            'author' => $article->author?->name ?? 'Admin Kembar Jaya',
            'created_at' => $article->created_at?->toISOString(),
        ];

        if ($withContent) {
            $data['content'] = $article->content;
        }

        return $data;
    }
}
