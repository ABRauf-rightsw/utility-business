<?php

namespace App\Models;

use Illuminate\Validation\Rule;

class ProductField extends BusinessModel
{
    public const TYPES = ['text' => 'Short text', 'textarea' => 'Long text', 'number' => 'Decimal', 'integer' => 'Whole number', 'money' => 'Amount', 'email' => 'Email', 'date' => 'Date', 'time' => 'Time', 'url' => 'Website', 'phone' => 'Phone', 'select' => 'Dropdown', 'boolean' => 'Yes or no', 'color' => 'Color'];

    protected function casts(): array
    {
        return ['choices' => 'array', 'required' => 'boolean', 'visible' => 'boolean', 'archived' => 'boolean'];
    }

    public function key(): string
    {
        return 'f'.$this->id;
    }

    public function rules(): array
    {
        return [$this->required ? 'required' : 'nullable', ...match ($this->type) {
            'date' => ['date_format:Y-m-d'],'time' => ['date_format:H:i'],'email' => ['email', 'max:200'],
            'number' => ['regex:/^-?[0-9]{1,14}(\.[0-9]{1,6})?$/'],
            'integer' => ['regex:/^-?[0-9]{1,15}$/'],'money' => ['regex:/^[0-9]{1,12}(\.[0-9]{1,2})?$/'],
            'phone' => ['regex:/^\+?[0-9 ()-]{7,22}$/'],'url' => ['url:http,https', 'max:500'],
            'color' => ['regex:/^#[a-fA-F0-9]{6}$/'],'boolean' => ['string', Rule::in(['Yes', 'No'])],
            'select' => ['string', Rule::in($this->choices)],'textarea' => ['string', 'max:3000'],'text' => ['string', 'max:255']
        }];
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('position')->orderBy('id');
    }
}
