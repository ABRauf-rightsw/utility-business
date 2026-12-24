<?php

namespace App\Services;

use App\Models\HelpArticle;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

// Knowledge-base matcher for the support assistant. It reads only published help articles, never business records.
class SupportBot
{
    private const CACHE = 'support_kb_v1';

    public static function flush(): void
    {
        Cache::forget(self::CACHE);
    }

    // Published assistant entries with pre-tokenized phrases and keywords.
    public static function knowledge(): array
    {
        return Cache::rememberForever(self::CACHE, function () {
            $entries = [];
            foreach (HelpArticle::published()->where('in_bot', true)->with('category')->orderBy('position')->orderBy('id')->get() as $article) {
                $phrases = [self::tokens($article->title)];
                foreach (preg_split('/\R/', (string) $article->variations) as $line) {
                    if (trim($line) !== '') {
                        $phrases[] = self::tokens($line);
                    }
                }
                $keywords = [];
                foreach (explode(',', (string) $article->keywords) as $keyword) {
                    array_push($keywords, ...self::tokens($keyword));
                }
                $entries[] = [
                    'id' => $article->id,
                    'title' => $article->title,
                    'answer' => $article->answer,
                    'url' => $article->url(),
                    'category' => $article->category->name,
                    'category_id' => $article->help_category_id,
                    'suggested' => $article->suggested,
                    'normalized' => [self::normalize($article->title), ...array_map(self::normalize(...), array_filter(preg_split('/\R/', (string) $article->variations)))],
                    'phrases' => array_values(array_filter($phrases)),
                    'keywords' => array_values(array_unique($keywords)),
                ];
            }

            return $entries;
        });
    }

    public static function normalize(string $text): string
    {
        $text = Str::lower(Str::ascii($text));
        $text = str_replace(["'", '’'], '', $text);

        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9]+/', ' ', $text)));
    }

    /** @return list<string> */
    public static function tokens(string $text): array
    {
        $config = config('support');
        $text = ' '.self::normalize($text).' ';
        foreach ($config['phrases'] as $from => $to) {
            $text = str_replace(' '.self::normalize($from).' ', ' '.$to.' ', $text);
        }
        $stop = array_flip($config['stopwords']);
        $tokens = [];
        foreach (explode(' ', trim($text)) as $word) {
            if ($word === '' || isset($stop[$word]) || strlen($word) > 30) {
                continue;
            }
            $tokens[] = $config['synonyms'][$word] ?? $config['synonyms'][self::stem($word)] ?? self::stem($word);
        }

        return array_values(array_unique($tokens));
    }

    public static function stem(string $word): string
    {
        $n = strlen($word);

        return match (true) {
            $n > 5 && str_ends_with($word, 'ies') => substr($word, 0, -3).'y',
            $n > 6 && str_ends_with($word, 'ing') => substr($word, 0, -3),
            $n > 4 && str_ends_with($word, 's') && ! preg_match('/(ss|us|is)$/', $word) => substr($word, 0, -1),
            default => $word,
        };
    }

    private static function same(string $a, string $b): bool
    {
        if ($a === $b) {
            return true;
        }
        $min = min(strlen($a), strlen($b));
        if ($min < 4 || ctype_digit($a) || ctype_digit($b)) {
            return false;
        }
        if ($min >= 5 && (str_starts_with($a, $b) || str_starts_with($b, $a))) {
            return true;
        }

        return levenshtein($a, $b) <= ($min >= 8 ? 2 : 1);
    }

    private static function overlap(array $query, array $other): int
    {
        $hits = 0;
        foreach ($query as $q) {
            foreach ($other as $o) {
                if (self::same($q, $o)) {
                    $hits++;
                    break;
                }
            }
        }

        return $hits;
    }

    // Friendly reply for a bare greeting or thanks. Anything with a real question returns null.
    public static function smalltalk(string $question): ?string
    {
        $words = array_filter(explode(' ', self::normalize($question)));
        if (! $words || count($words) > 6) {
            return null;
        }
        foreach (config('support.smalltalk') as $kind) {
            if (! array_diff($words, $kind['words'])) {
                return $kind['reply'];
            }
        }

        return null;
    }

    /** @return list<array{entry: array, score: float}> */
    public static function rank(string $question): array
    {
        $query = self::tokens($question);
        $normalized = self::normalize($question);
        if (! $query) {
            return [];
        }
        $ranked = [];
        foreach (self::knowledge() as $entry) {
            if (in_array($normalized, $entry['normalized'], true)) {
                $ranked[] = ['entry' => $entry, 'score' => 1.0];

                continue;
            }
            $phrase = 0.0;
            foreach ($entry['phrases'] as $tokens) {
                $hits = self::overlap($query, $tokens);
                $phrase = max($phrase, 2 * $hits / (count($query) + count($tokens)));
            }
            $keywords = $entry['keywords'] ? self::overlap($query, $entry['keywords']) / count($query) : 0;
            // Words the entry does not know at all lower confidence, so "delete account" does not match "create account".
            $coverage = self::overlap($query, array_merge($entry['keywords'], ...$entry['phrases'])) / count($query);
            $score = min(1.0, (0.65 * $phrase + 0.45 * $keywords) * (0.5 + 0.5 * $coverage));
            if ($score > 0) {
                $ranked[] = ['entry' => $entry, 'score' => round($score, 4)];
            }
        }
        usort($ranked, fn ($a, $b) => $b['score'] <=> $a['score'] ?: $a['entry']['id'] <=> $b['entry']['id']);

        return $ranked;
    }

    /** @return array{entry: ?array, score: float, related: list<array>} */
    public static function answer(string $question): array
    {
        $ranked = self::rank($question);
        $best = $ranked[0] ?? null;
        if (! $best || $best['score'] < (float) config('support.threshold')) {
            return ['entry' => null, 'score' => $best['score'] ?? 0.0, 'related' => array_map(fn ($r) => $r['entry'], array_slice(array_filter($ranked, fn ($r) => $r['score'] >= 0.2), 0, 3))];
        }

        return ['entry' => $best['entry'], 'score' => $best['score'], 'related' => self::related($best['entry'], $ranked)];
    }

    public static function find(int $id): ?array
    {
        foreach (self::knowledge() as $entry) {
            if ($entry['id'] === $id) {
                return $entry;
            }
        }

        return null;
    }

    /** @return list<array> */
    public static function related(array $entry, array $ranked = []): array
    {
        $pool = array_map(fn ($r) => $r['entry'], array_filter($ranked, fn ($r) => $r['score'] >= 0.25));
        foreach (self::knowledge() as $candidate) {
            if ($candidate['category_id'] === $entry['category_id']) {
                $pool[] = $candidate;
            }
        }
        $related = [];
        foreach ($pool as $candidate) {
            if ($candidate['id'] !== $entry['id'] && ! isset($related[$candidate['id']])) {
                $related[$candidate['id']] = $candidate;
            }
        }

        return array_slice(array_values($related), 0, 3);
    }

    // Replaces live placeholders. Output is plain text and must be escaped by the caller.
    public static function present(string $answer): string
    {
        if (str_contains($answer, '{plans}')) {
            $plans = SubscriptionPlan::published()->map(fn ($p) => $p->name.' '.$p->displayPrice())->implode(', ');
            $answer = str_replace('{plans}', $plans ?: 'see the pricing page', $answer);
        }

        return $answer;
    }

    // Removes contact details and long numbers before a question is stored for analytics.
    public static function redact(string $question): string
    {
        $text = preg_replace('/[^\s@]+@[^\s@]+\.[^\s@]+/u', '[email]', $question);
        $text = preg_replace('/\+?\d[\d\s\-]{4,}\d/', '[number]', $text);
        $text = preg_replace('/\b(password|pin|otp|cvv)\b\s*[:=]?\s*\S+/i', '$1 [hidden]', $text);

        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($text))), 197);
    }

    /** @return array<string, list<array>> */
    public static function topics(): array
    {
        $topics = [];
        foreach (self::knowledge() as $entry) {
            $topics[$entry['category']][] = $entry;
        }

        return $topics;
    }

    public static function suggested(): array
    {
        $entries = array_values(array_filter(self::knowledge(), fn ($e) => $e['suggested']));

        return array_slice($entries ?: self::knowledge(), 0, 6);
    }
}
