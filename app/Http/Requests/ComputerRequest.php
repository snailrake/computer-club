<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ComputerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80', Rule::unique('computers')->ignore($this->route('computer'))],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'is_vip' => ['sometimes', 'required', 'boolean'],
            'hourly_rate' => ['sometimes', 'required', 'integer', 'min:1', 'max:1000000'],
            'hall_id' => ['nullable', 'integer', 'exists:halls,id'],
        ];
    }
}
