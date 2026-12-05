<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class BookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return !$this->route('booking') || Gate::allows('update', $this->route('booking'));
    }

    protected function prepareForValidation(): void
    {
        // Новый интерфейс использует единый список; старые запросы с computer_id сохраняют совместимость.
        if ($this->filled('resource')) {
            $value = $this->input('resource');
            if (is_string($value) && preg_match('/^(computer|hall):([1-9][0-9]*)$/D', $value, $parts)) {
                $this->merge(['computer_id' => $parts[1] === 'computer' ? $parts[2] : null,
                    'hall_id' => $parts[1] === 'hall' ? $parts[2] : null]);
            } else {
                $this->merge(['computer_id' => null, 'hall_id' => null]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'computer_id' => ['nullable', 'required_without:hall_id', 'prohibits:hall_id', 'integer', Rule::exists('computers', 'id')->where('is_active', true)],
            'hall_id' => ['nullable', 'required_without:computer_id', 'integer', Rule::exists('halls', 'id')->where('is_active', true)],
            'starts_at' => ['bail', 'required', 'date_format:'.Booking::INPUT_DATE_FORMAT],
            'ends_at' => ['required', 'date_format:'.Booking::INPUT_DATE_FORMAT, 'after:starts_at'],
            'user_id' => ['prohibited'], 'role' => ['prohibited'], 'status' => ['prohibited'],
            'reviewed_by' => ['prohibited'], 'reviewed_at' => ['prohibited'],
        ];
    }
}
