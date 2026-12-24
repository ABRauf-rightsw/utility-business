<?php

namespace App\Http\Controllers;

use App\Models\BotEvent;
use App\Services\SupportBot;
use App\Services\SupportSettings;
use Illuminate\Http\Request;

// Public assistant endpoints. Reads only the published knowledge base and never business records.
class SupportBotController
{
    public const SOURCES = ['bot', 'fallback', 'help', 'article', 'contact', 'footer', 'panel', 'faq'];

    public function config()
    {
        abort_unless(SupportSettings::enabled('bot_enabled'), 404);
        $brief = fn (array $e) => ['id' => $e['id'], 'title' => $e['title']];
        $topics = [];
        foreach (SupportBot::topics() as $name => $entries) {
            $topics[] = ['name' => $name, 'questions' => array_map($brief, array_slice($entries, 0, 6))];
        }

        return response()->json([
            'name' => SupportSettings::get('bot_name'),
            'welcome' => SupportSettings::get('bot_welcome'),
            'whatsapp' => '/support/whatsapp?from=bot',
            'whatsappDisplay' => SupportSettings::whatsappDisplay(),
            'help' => '/help',
            'suggested' => array_map($brief, SupportBot::suggested()),
            'topics' => $topics,
        ])->header('Cache-Control', 'no-store');
    }

    public function ask(Request $request)
    {
        abort_unless(SupportSettings::enabled('bot_enabled'), 404);
        $data = $request->validate([
            'q' => 'nullable|required_without:id|string|max:300',
            'id' => 'nullable|required_without:q|integer|min:1',
            // Honeypot. People never see or fill this field.
            'website' => 'prohibited',
        ]);
        if (isset($data['id'])) {
            $entry = SupportBot::find((int) $data['id']);
            abort_unless($entry, 404);
            $result = ['entry' => $entry, 'related' => SupportBot::related($entry)];
            $question = $entry['title'];
            $source = 'suggestion';
        } elseif ($reply = SupportBot::smalltalk($data['q'])) {
            return response()->json(['answered' => true, 'answer' => $reply, 'related' => array_map(fn (array $e) => ['id' => $e['id'], 'title' => $e['title']], array_slice(SupportBot::suggested(), 0, 3))])->header('Cache-Control', 'no-store');
        } else {
            $question = trim($data['q']);
            $result = SupportBot::answer($question);
            $entry = $result['entry'];
            $source = 'typed';
        }
        $event = new BotEvent;
        $event->kind = 'question';
        $event->question = SupportBot::redact($question);
        $event->normalized = mb_substr(implode(' ', SupportBot::tokens($event->question)), 0, 200) ?: null;
        $event->help_article_id = $entry['id'] ?? null;
        $event->answered = $entry !== null;
        $event->source = $source;
        $event->save();

        $brief = fn (array $e) => ['id' => $e['id'], 'title' => $e['title']];

        return response()->json($entry ? [
            'answered' => true,
            'title' => $entry['title'],
            'answer' => SupportBot::present($entry['answer']),
            'url' => $entry['url'],
            'related' => array_map($brief, $result['related']),
        ] : [
            'answered' => false,
            'answer' => SupportSettings::get('bot_fallback'),
            'whatsapp' => '/support/whatsapp?from=fallback',
            'related' => array_map($brief, $result['related']),
        ])->header('Cache-Control', 'no-store');
    }

    public function whatsapp(Request $request)
    {
        $source = in_array($request->query('from'), self::SOURCES, true) ? $request->query('from') : 'other';
        $event = new BotEvent;
        $event->kind = 'whatsapp';
        $event->source = $source;
        $event->save();

        return redirect()->away(SupportSettings::whatsappUrl())->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
