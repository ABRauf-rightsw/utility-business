<?php

namespace App\Http\Controllers;

use App\Models\BotEvent;
use App\Models\HelpArticle;
use App\Models\HelpCategory;
use App\Services\SupportBot;
use App\Services\SupportSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

// Super admin management for the assistant, Help Center content and support analytics.
class SupportAdminController
{
    public const ICONS = ['rocket', 'user-round', 'boxes', 'file-text', 'store', 'receipt', 'shield-check', 'life-buoy', 'circle-help', 'settings', 'users', 'chart-column', 'wallet', 'package', 'smartphone', 'lightbulb'];

    public function index()
    {
        $since = now()->subDays(30);
        $questions = BotEvent::where('kind', 'question')->where('created_at', '>=', $since);
        $total = (clone $questions)->count();
        $answered = (clone $questions)->where('answered', true)->count();
        $topics = [];
        foreach (BotEvent::where('kind', 'question')->where('created_at', '>=', $since)->whereNotNull('normalized')->latest('id')->limit(2000)->pluck('normalized') as $normalized) {
            foreach (array_unique(explode(' ', $normalized)) as $token) {
                if (strlen($token) > 2) {
                    $topics[$token] = ($topics[$token] ?? 0) + 1;
                }
            }
        }
        arsort($topics);

        return view('platform.support', [
            'settings' => SupportSettings::all(),
            'visibility' => SupportSettings::VISIBILITY,
            'total' => $total,
            'answered' => $answered,
            'clicks' => BotEvent::where('kind', 'whatsapp')->where('created_at', '>=', $since)->selectRaw('source, count(*) as total')->groupBy('source')->orderByDesc('total')->pluck('total', 'source'),
            'top' => BotEvent::where('kind', 'question')->where('answered', true)->where('created_at', '>=', $since)->selectRaw('help_article_id, count(*) as total')->groupBy('help_article_id')->orderByDesc('total')->limit(8)->with('article')->get(),
            'topics' => array_slice($topics, 0, 12, true),
            'unanswered' => BotEvent::where('kind', 'question')->where('answered', false)->whereNull('resolved_at')->whereNotNull('normalized')->selectRaw('normalized, count(*) as total, max(question) as sample, max(created_at) as last_asked')->groupBy('normalized')->orderByDesc('total')->orderByDesc('last_asked')->limit(15)->get(),
            'categories' => HelpCategory::orderBy('position')->withCount('articles')->get(),
            'icons' => self::ICONS,
            'counts' => ['articles' => HelpArticle::count(), 'published' => HelpArticle::published()->count(), 'bot' => HelpArticle::published()->where('in_bot', true)->count()],
        ]);
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'bot_enabled' => 'sometimes|boolean',
            'bot_name' => 'required|string|min:2|max:40',
            'bot_welcome' => 'required|string|max:500',
            'bot_fallback' => 'required|string|max:500',
            'bot_visibility' => ['required', Rule::in(array_keys(SupportSettings::VISIBILITY))],
            'whatsapp_number' => ['required', 'string', 'regex:/^\+?[0-9][0-9 -]{8,18}[0-9]$/'],
            'whatsapp_message' => 'required|string|max:300',
            'support_hours' => 'nullable|string|max:120',
        ]);
        $digits = preg_replace('/\D/', '', $data['whatsapp_number']);
        if (strlen($digits) < 10 || strlen($digits) > 15 || str_starts_with($digits, '0')) {
            return back()->withErrors(['whatsapp_number' => 'Enter the number in international format, such as +92 308 8591793.'])->withInput();
        }
        $data['whatsapp_number'] = $digits;
        $data['bot_enabled'] = $request->boolean('bot_enabled') ? '1' : '0';
        SupportSettings::put($data);

        return redirect('/platform/support')->with('notice', 'Support settings saved.');
    }

    public function articles(Request $request)
    {
        $filters = $request->validate(['category' => 'nullable|integer', 'status' => 'nullable|in:published,draft', 'q' => 'nullable|string|max:100']);
        $articles = HelpArticle::with('category')
            ->when($filters['category'] ?? null, fn ($q, $id) => $q->where('help_category_id', $id))
            ->when(($filters['status'] ?? null) === 'published', fn ($q) => $q->published())
            ->when(($filters['status'] ?? null) === 'draft', fn ($q) => $q->whereNull('published_at'))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('title', 'like', '%'.addcslashes($term, '%_\\').'%'))
            ->orderBy('help_category_id')->orderBy('position')->orderBy('id')->paginate(25)->withQueryString();

        return view('platform.help-articles', ['articles' => $articles, 'categories' => HelpCategory::orderBy('position')->get(), 'filters' => $filters]);
    }

    public function editor(Request $request, ?HelpArticle $article = null)
    {
        $question = $request->validate(['question' => 'nullable|string|max:200', 'resolve' => 'nullable|string|max:200']);

        return view('platform.help-editor', [
            'article' => $article,
            'categories' => HelpCategory::orderBy('position')->get(),
            'prefill' => $question['question'] ?? null,
            'resolve' => $question['resolve'] ?? null,
        ]);
    }

    public function save(Request $request, ?HelpArticle $article = null)
    {
        $data = $request->validate([
            'help_category_id' => 'required|integer|exists:help_categories,id',
            'title' => 'required|string|min:5|max:150',
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('help_articles', 'slug')->ignore($article?->id)],
            'answer' => 'required|string|max:1000',
            'body' => 'nullable|string|max:20000',
            'variations' => 'nullable|string|max:3000',
            'keywords' => 'nullable|string|max:500',
            'position' => 'nullable|integer|min:0|max:999',
            'seo_title' => 'nullable|string|max:70',
            'seo_description' => 'nullable|string|max:170',
            'status' => 'required|in:published,draft',
            'resolve' => 'nullable|string|max:200',
        ]);
        $article ??= new HelpArticle;
        $slug = ($data['slug'] ?? null) ?: Str::limit(Str::slug($data['title']), 110, '');
        if (empty($data['slug'])) {
            $base = $slug;
            for ($i = 2; HelpArticle::where('slug', $slug)->where('id', '!=', $article->id ?? 0)->exists(); $i++) {
                $slug = $base.'-'.$i;
            }
        }
        $article->fill([
            'help_category_id' => $data['help_category_id'],
            'slug' => $slug,
            'title' => $data['title'],
            'answer' => $data['answer'],
            'body' => $data['body'] ?? null,
            'variations' => $data['variations'] ?? null,
            'keywords' => $data['keywords'] ?? null,
            'position' => $data['position'] ?? 0,
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'is_faq' => $request->boolean('is_faq'),
            'in_bot' => $request->boolean('in_bot'),
            'suggested' => $request->boolean('suggested'),
            'noindex' => $request->boolean('noindex'),
        ]);
        $article->published_at = $data['status'] === 'published' ? ($article->published_at ?? now()) : null;
        DB::transaction(function () use ($article, $data) {
            $article->save();
            if (! empty($data['resolve'])) {
                BotEvent::where('kind', 'question')->where('answered', false)->whereNull('resolved_at')->where('normalized', $data['resolve'])->each(function (BotEvent $event) {
                    $event->resolved_at = now();
                    $event->save();
                });
            }
        });

        return redirect('/platform/support/articles/'.$article->id)->with('notice', $data['status'] === 'published' ? 'Article published.' : 'Draft saved.');
    }

    public function destroy(HelpArticle $article)
    {
        $article->delete();

        return redirect('/platform/support/articles')->with('notice', 'Article deleted.');
    }

    public function category(Request $request, ?HelpCategory $category = null)
    {
        $data = $request->validate([
            'name' => 'required|string|min:2|max:80',
            'slug' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('help_categories', 'slug')->ignore($category?->id)],
            'description' => 'nullable|string|max:255',
            'icon' => ['required', Rule::in(self::ICONS)],
            'position' => 'nullable|integer|min:0|max:999',
        ]);
        $category ??= new HelpCategory;
        $slug = ($data['slug'] ?? null) ?: Str::slug($data['name']);
        if (HelpCategory::where('slug', $slug)->where('id', '!=', $category->id ?? 0)->exists()) {
            return back()->withErrors(['slug' => 'Another category already uses this address.'])->withInput();
        }
        $category->fill(['name' => $data['name'], 'slug' => $slug, 'description' => $data['description'] ?? null, 'icon' => $data['icon'], 'position' => $data['position'] ?? 0])->save();

        return redirect('/platform/support#categories')->with('notice', 'Category saved.');
    }

    public function destroyCategory(HelpCategory $category)
    {
        if ($category->articles()->exists()) {
            return back()->withErrors(['category' => 'Move or delete the articles in this category first.']);
        }
        $category->delete();

        return redirect('/platform/support#categories')->with('notice', 'Category deleted.');
    }

    public function dismiss(Request $request)
    {
        $normalized = $request->validate(['normalized' => 'required|string|max:200'])['normalized'];
        BotEvent::where('kind', 'question')->where('answered', false)->whereNull('resolved_at')->where('normalized', $normalized)->each(function (BotEvent $event) {
            $event->resolved_at = now();
            $event->save();
        });

        return redirect('/platform/support#unanswered')->with('notice', 'Question dismissed.');
    }

    // Lets an administrator test the matcher without recording analytics.
    public function preview(Request $request)
    {
        $q = $request->validate(['q' => 'required|string|max:300'])['q'];
        $result = SupportBot::answer($q);

        return back()->withInput()->with('preview', [
            'q' => $q,
            'score' => $result['score'],
            'title' => $result['entry']['title'] ?? null,
            'tokens' => SupportBot::tokens($q),
        ]);
    }
}
