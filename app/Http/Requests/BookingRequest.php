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
        $booking = $this->route('booking');

        return $booking === null || Gate::allows('update', $booking);
    }

    protected function prepareForValidation(): void
    {
        if (!$this->filled('resource')) {
            return;
        }

        $resource = $this->input('resource');
        $computerId = null;
        $hallId = null;

        if (is_string($resource) && preg_match('/^(computer|hall):([1-9][0-9]*)$/D', $resource, $matches)) {
            if ($matches[1] === 'computer') {
                $computerId = $matches[2];
            } else {
                $hallId = $matches[2];
            }
        }

        $this->merge([
            'computer_id' => $computerId,
            'hall_id' => $hallId,
        ]);
    }

    public function rules(): array
    {
        return [
            'computer_id' => [
                'nullable',
                'required_without:hall_id',
                'prohibits:hall_id',
                'integer',
                Rule::exists('computers', 'id')->where('is_active', true),
            ],
            'hall_id' => [
                'nullable',
                'required_without:computer_id',
                'integer',
                Rule::exists('halls', 'id')->where('is_active', true),
            ],
            'starts_at' => ['bail', 'required', 'date_format:'.Booking::INPUT_DATE_FORMAT],
            'ends_at' => ['required', 'date_format:'.Booking::INPUT_DATE_FORMAT, 'after:starts_at'],
            'user_id' => ['prohibited'],
            'role' => ['prohibited'],
            'status' => ['prohibited'],
            'reviewed_by' => ['prohibited'],
            'reviewed_at' => ['prohibited'],
        ];
    }
}
