<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\BookingRequest;
use App\Models\Booking;
use App\Models\Computer;
use App\Models\Hall;
use App\Services\Availability;
use App\Services\ClubWrite;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BookingController
{
    public function __construct(private Availability $availability)
    {
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Booking::STATUSES))],
            'type' => ['nullable', Rule::in(['computer', 'hall'])],
            'vip' => ['nullable', Rule::in(['0', '1'])],
            'sort' => ['nullable', Rule::in(['new', 'old', 'start'])],
        ]);

        $user = $request->user();
        $bookings = Booking::with(['computer', 'hall', 'user']);

        if (!$user->isStaff()) {
            $bookings->where('user_id', $user->id);
        }

        if (isset($filters['status'])) {
            $bookings->where('status', $filters['status']);
        }

        $type = $filters['type'] ?? null;

        if ($type === 'computer') {
            $bookings->whereNotNull('computer_id');
        } elseif ($type === 'hall') {
            $bookings->whereNotNull('hall_id');
        }

        if (isset($filters['vip'])) {
            $vip = $filters['vip'];

            $bookings->where(function (Builder $query) use ($vip) {
                $query->whereRelation('computer', 'is_vip', $vip)
                    ->orWhereRelation('hall', 'is_vip', $vip);
            });
        }

        match ($filters['sort'] ?? 'new') {
            'old' => $bookings->orderBy('created_at'),
            'start' => $bookings->orderBy('starts_at'),
            default => $bookings->orderByDesc('created_at'),
        };

        return view('bookings.index', [
            'bookings' => $bookings->orderByDesc('id')->paginate(12)->withQueryString(),
        ]);
    }

    public function create(Request $request)
    {
        return view('bookings.create', $this->bookingFormData(new Booking(), $request));
    }

    public function store(BookingRequest $request)
    {
        $data = $request->validated();
        $user = $request->user();

        $booking = ClubWrite::run(function () use ($user, $data) {
            $booking = new Booking();
            $booking->user()->associate($user);

            $this->saveBooking($booking, $data);

            return $booking;
        });

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Заявка на бронь создана. Ожидайте подтверждения менеджера.');
    }

    public function show(Booking $booking)
    {
        Gate::authorize('view', $booking);

        return view('bookings.show', [
            'booking' => $booking->load(['computer', 'hall', 'user', 'reviewer']),
        ]);
    }

    public function edit(Request $request, Booking $booking)
    {
        Gate::authorize('update', $booking);

        return view('bookings.edit', $this->bookingFormData($booking, $request));
    }

    public function update(BookingRequest $request, Booking $booking)
    {
        $data = $request->validated();

        ClubWrite::run(function () use ($booking, $data) {
            $booking->refresh();
            Gate::authorize('update', $booking);

            $this->saveBooking($booking, $data);
        });

        return redirect()->route('bookings.show', $booking)->with('success', 'Бронь изменена и снова ожидает подтверждения.');
    }

    public function destroy(Booking $booking)
    {
        Gate::authorize('delete', $booking);

        ClubWrite::run(fn () => $booking->delete());

        return redirect()->route('bookings.index')->with('success', 'Бронирование удалено.');
    }

    public function review(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['confirmed', 'rejected'])],
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);
        $reviewer = $request->user();

        ClubWrite::run(function () use ($booking, $data, $reviewer) {
            $booking->refresh();

            if ($booking->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Эта заявка уже рассмотрена.']);
            }

            if ($data['status'] === 'confirmed') {
                $this->ensureBookingIsAvailable($booking);
            }

            $booking->status = $data['status'];
            $booking->review_note = $data['review_note'] ?? null;
            $booking->reviewed_by = $reviewer->id;
            $booking->reviewed_at = now();
            $booking->save();
        });

        return back()->with('success', 'Решение по брони сохранено.');
    }

    private function bookingFormData(Booking $booking, Request $request): array
    {
        $computers = Computer::orderBy('name')->get()
            ->filter(fn (Computer $computer) => $this->availability->isOperational($computer));

        $halls = Hall::orderBy('name')->get()
            ->filter(fn (Hall $hall) => $this->availability->isOperational($hall));

        $start = $request->query('starts_at');
        $end = $request->query('ends_at');

        return [
            'booking' => $booking,
            'computers' => $computers,
            'halls' => $halls,
            'selectedComputerId' => $booking->exists ? $booking->computer_id : $request->integer('computer'),
            'selectedHallId' => $booking->exists ? $booking->hall_id : $request->integer('hall'),
            'prefillStart' => is_string($start) ? $start : null,
            'prefillEnd' => is_string($end) ? $end : null,
        ];
    }

    private function saveBooking(Booking $booking, array $data): void
    {
        $timezone = config('app.club_timezone');

        $booking->computer_id = $data['computer_id'] ?? null;
        $booking->hall_id = $data['hall_id'] ?? null;
        $booking->starts_at = CarbonImmutable::parse($data['starts_at'], $timezone)->utc();
        $booking->ends_at = CarbonImmutable::parse($data['ends_at'], $timezone)->utc();

        // сбрасываем старые связи, чтобы загрузить новый пк или зал
        $booking->unsetRelation('computer');
        $booking->unsetRelation('hall');

        $this->ensureBookingIsAvailable($booking);

        $booking->status = 'pending';
        $booking->reviewed_by = null;
        $booking->reviewed_at = null;
        $booking->review_note = null;
        $booking->save();
    }

    private function ensureBookingIsAvailable(Booking $booking): void
    {
        $resource = $booking->resource();

        if (!$resource || !$this->availability->isOperational($resource)) {
            $field = $booking->hall_id ? 'hall_id' : 'computer_id';

            throw ValidationException::withMessages([$field => 'Услуга сейчас недоступна для бронирования.']);
        }

        $start = $booking->starts_at;
        $end = $booking->ends_at;

        if (!$start->isFuture()) {
            throw ValidationException::withMessages(['starts_at' => 'Начало брони должно быть в будущем.']);
        }

        if ($end <= $start || $this->availability->blockingBookings($resource, $start, $end, $booking->id)->exists()) {
            throw ValidationException::withMessages([
                'starts_at' => 'Услуга уже забронирована на часть этого периода или период некорректен.',
            ]);
        }
    }
}
