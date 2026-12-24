<?php

namespace App\Services;

use App\Models\LedgerAccount;
use App\Models\LedgerReminder;
use App\Models\Tenant;

class LedgerMessages
{
    public const TEXT = [
        'en' => ['reminder' => 'Hello {name}, your outstanding balance with {business} is {balance}. Due date {due}. Please arrange payment. Thank you. {contact}', 'confirmation' => 'Hello {name}, {business} received {amount}. Remaining balance {balance}. Thank you. {contact}', 'statement' => '{business} · {name} · Account balance {balance} · {contact}'],
        'roman' => ['reminder' => 'Assalam o Alaikum {name}, {business} ka aap ke zimme {balance} baqaya hai. Adaigi ki tareekh {due}. Shukriya. {contact}', 'confirmation' => '{name}, {business} ko {amount} mil gaye hain. Baqaya {balance}. Shukriya. {contact}', 'statement' => '{business} · {name} · Khata balance {balance} · {contact}'],
        'ur' => ['reminder' => 'السلام علیکم {name}، آپ کے ذمے {business} کی بقایا رقم {balance} ہے۔ ادائیگی کی تاریخ {due}۔ شکریہ۔ {contact}', 'confirmation' => '{name}، {business} کو {amount} موصول ہوئے۔ بقایا رقم {balance} ہے۔ شکریہ۔ {contact}', 'statement' => '{business} · {name} · کھاتے کا بیلنس {balance} · {contact}']];

    public static function number(string $value): string
    {
        $n = preg_replace('/\D/', '', $value);
        if (str_starts_with($n, '00')) {
            $n = substr($n, 2);
        } elseif (str_starts_with($n, '0')) {
            $n = '92'.substr($n, 1);
        } elseif (strlen($n) === 10 && $n[0] === '3') {
            $n = '92'.$n;
        }
        if (! preg_match('/^[1-9]\d{7,14}$/D', $n)) {
            Ledger::fail('Enter a valid mobile number including country code.');
        }

        return $n;
    }

    public static function initiate(Tenant $t, LedgerAccount $a, array $data)
    {
        $settings = $t->ledger_preferences ?? [];
        $kind = isset($data['payment']) ? 'confirmation' : (! empty($data['statement']) ? 'statement' : 'reminder');
        abort_unless($a->active && ($a->side === 'customer' || $kind === 'statement'), 403);
        $number = self::number($a->whatsapp ?: $a->phone ?? '');
        if ($kind === 'reminder') {
            if ($a->balance <= 0) {
                Ledger::fail('No outstanding balance.');
            }
            $days = (int) ($settings['frequency'] ?? 1);
            if ($days && $a->reminders()->whereKind('reminder')->where('created_at', '>', now()->subDays($days))->exists()) {
                Ledger::fail('A reminder was already initiated within the configured interval.');
            }
        }
        $payment = $kind === 'confirmation' ? $a->entries()->whereKind('payment')->whereDoesntHave('reversal')->findOrFail($data['payment']) : null;
        $template = $settings[$kind] ?? self::TEXT[$settings['language'] ?? 'en'][$kind];
        $text = strtr($template, ['{name}' => $a->name, '{business}' => $settings['sender'] ?? $t->name, '{balance}' => $t->currency.' '.Ledger::amount($a->balance), '{due}' => $a->nextDue() ?? '—', '{contact}' => $settings['contact'] ?? $t->phone, '{amount}' => $payment ? $t->currency.' '.Ledger::amount(-$payment->delta) : '']);
        $row = new LedgerReminder;
        $row->account_id = $a->id;
        $row->user_id = auth()->id();
        $row->kind = $kind;
        $row->save();

        $url = 'https://wa.me/'.$number.'?text='.rawurlencode($text);

        return request()->expectsJson() ? response()->json(['url' => $url]) : redirect()->away($url, 303);
    }
}
