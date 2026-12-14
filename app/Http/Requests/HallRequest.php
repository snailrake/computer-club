<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HallRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80', Rule::unique('halls')->ignore($this->route('hall'))],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'is_vip' => ['required', 'boolean'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'hourly_rate' => ['required', 'integer', 'min:1', 'max:1000000'],
        ];
    }
}
