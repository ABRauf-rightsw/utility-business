<?php

namespace App\Http\Controllers;

use App\Models\HelpArticle;
use App\Models\HelpCategory;
use App\Services\SupportBot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HelpCenterController
{
    public function index(Request $request)
    {
        $term = trim((string) ($request->validate(['q' => 'nullable|string|max:120'])['q'] ?? ''));
        $categories = HelpCategory::orderBy('position')->withCount(['articles' => fn ($q) => $q->published()])->get()->where('articles_count', '>', 0)->values();

        return view('help.index', [
            'term' => $term,
            'results' => $term !== '' ? $this->search($term) : null,
            'categories' => $categories,
            'faqs' => HelpArticle::published()->where('is_faq', true)->with('category')->orderBy('position')->limit(8)->get(),
            'starting' => HelpArticle::published()->whereRelation('category', 'slug', 'getting-started')->with('category')->orderBy('position')->limit(5)->get(),
            'intro' => DB::table('pages')->whereSlug('help')->value('body'),
        ]);
    }

    public function category(string $category)
    {
        $category = HelpCategory::whereSlug($category)->firstOrFail();
        $articles = $category->articles()->published()->with('category')->get();
        abort_if($articles->isEmpty(), 404);

        return view('help.category', ['category' => $category, 'articles' => $articles, 'others' => HelpCategory::where('id', '!=', $category->id)->orderBy('position')->get()]);
    }

    public function article(string $category, string $slug)
    {
        $article = HelpArticle::published()->whereSlug($slug)->with('category')->firstOrFail();
        if ($article->category->slug !== $category) {
            return redirect($article->url(), 301);
        }
        $related = HelpArticle::published()->where('help_category_id', $article->help_category_id)->where('id', '!=', $article->id)->with('category')->orderBy('position')->limit(4)->get();

        return view('help.article', ['article' => $article, 'related' => $related]);
    }

    // Ranks with the assistant matcher, then falls back to a plain text search across published articles.
    private function search(string $term)
    {
        $ids = array_map(fn ($r) => $r['entry']['id'], array_filter(SupportBot::rank($term), fn ($r) => $r['score'] >= 0.2));
        $like = '%'.addcslashes($term, '%_\\').'%';
        $text = HelpArticle::published()->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('answer', 'like', $like)->orWhere('body', 'like', $like))->orderBy('position')->limit(20)->pluck('id')->all();
        $ids = array_slice(array_values(array_unique([...$ids, ...$text])), 0, 20);
        $articles = HelpArticle::published()->whereIn('id', $ids)->with('category')->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $articles[$id] ?? null)->filter()->values();
    }
}
