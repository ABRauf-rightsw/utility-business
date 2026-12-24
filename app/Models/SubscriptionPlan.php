<?php

namespace App\Models;

use App\Services\PublicSeo;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $casts = ['ledger_access' => 'array'];

    public function option(): string
    {
        return $this->id.'-'.$this->months.'-'.$this->price_minor;
    }

    public static function published()
    {
        return self::where('active', true)->where('currency', 'PKR')->orderBy('months')->get();
    }

    public function displayPrice(?int $minor = null): string
    {
        $amount = Invoice::amount($minor ?? $this->price_minor);

        return $this->currency.' '.preg_replace('/\.00$/', '', $amount);
    }

    public function offer(): array
    {
        return ['@type' => 'Offer', 'name' => $this->name, 'url' => PublicSeo::url('/pricing').'#plan-'.$this->months, 'priceCurrency' => $this->currency, 'price' => str_replace(',', '', Invoice::amount($this->price_minor)), 'eligibleDuration' => ['@type' => 'QuantitativeValue', 'value' => $this->months, 'unitCode' => 'MON']];
    }
}
