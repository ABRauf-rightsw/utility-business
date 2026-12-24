<?php

namespace App\Models;

use App\Services\SupportBot;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

// One entry in the shared knowledge base used by the Help Center, FAQ page and support assistant.
class HelpArticle extends Model
{
    protected $fillable = ['help_category_id', 'slug', 'title', 'answer', 'body', 'variations', 'keywords', 'is_faq', 'in_bot', 'suggested', 'position', 'seo_title', 'seo_description', 'noindex', 'published_at'];

    protected function casts(): array
    {
        return ['is_faq' => 'boolean', 'in_bot' => 'boolean', 'suggested' => 'boolean', 'noindex' => 'boolean', 'published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => SupportBot::flush());
        static::deleted(fn () => SupportBot::flush());
    }

    public function scopePublished($query)
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function category()
    {
        return $this->belongsTo(HelpCategory::class, 'help_category_id');
    }

    public function url(): string
    {
        return '/help/'.$this->category->slug.'/'.$this->slug;
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }

    public function metaTitle(): string
    {
        return $this->seo_title ?: $this->title;
    }

    public function metaDescription(): string
    {
        return $this->seo_description ?: Str::limit(SupportBot::present($this->answer), 155);
    }

    // Markdown body with raw HTML escaped and unsafe links removed. Headings start at level 2 under the page title.
    public function html(): string
    {
        $html = Str::markdown(SupportBot::present((string) $this->body), ['html_input' => 'escape', 'allow_unsafe_links' => false]);

        return preg_replace(['/<h1(\s|>)/', '/<\/h1>/'], ['<h2$1', '</h2>'], $html);
    }
}
