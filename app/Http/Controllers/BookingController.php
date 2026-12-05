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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BookingController
{
    public function __construct(private Availability $availability) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Booking::STATUSES))],
            'type' => ['nullable', Rule::in(['computer', 'hall'])],
            'vip' => ['nullable', Rule::in(['0', '1'])],
            'sort' => ['nullable', Rule::in(['new', 'old', 'start'])],
        ]);
        $bookings = Booking::with(['computer', 'hall', 'user']);
        if (!$request->user()->isStaff()) { $bookings->where('user_id', $request->user()->id); }
        if ($request->filled('status')) { $bookings->where('status', $filters['status']); }
        if ($request->filled('type')) { $bookings->whereNotNull($filters['type'].'_id'); }
        if ($request->filled('vip')) {
            $bookings->where(fn ($q) => $q->whereHas('computer', fn ($r) => $r->where('is_vip', $filters['vip']))
                ->orWhereHas('hall', fn ($r) => $r->where('is_vip', $filters['vip'])));
        }
        match ($filters['sort'] ?? 'new') {
            'old' => $bookings->orderBy('created_at'), 'start' => $bookings->orderBy('starts_at'),
            default => $bookings->orderByDesc('created_at'),
        };
        return view('bookings.index', ['bookings' => $bookings->orderByDesc('id')->paginate(12)->withQueryString()]);
    }

    private function form(Booking $booking, Request $request): array
    {
        $computers = Computer::orderBy('name')->get()->filter(fn ($c) => $this->availability->operational($c));
        $halls = Hall::orderBy('name')->get()->filter(fn ($h) => $this->availability->operational($h));
        return compact('booking', 'computers', 'halls') + [
            'selectedComputerId' => $booking->exists ? $booking->computer_id : $request->integer('computer'),
            'selectedHallId' => $booking->exists ? $booking->hall_id : $request->integer('hall'),
            'prefillStart' => is_string($request->query('starts_at')) ? $request->query('starts_at') : null,
            'prefillEnd' => is_string($request->query('ends_at')) ? $request->query('ends_at') : null,
        ];
    }

    public function create(Request $request) { return view('bookings.create', $this->form(new Booking(), $request)); }

    public function store(BookingRequest $request)
    {
        $booking = ClubWrite::run(function () use ($request) {
            $booking = new Booking();
            $booking->user()->associate($request->user());
            $this->saveBooking($request, $booking);
            return $booking;
        });
        return redirect()->route('bookings.show', $booking)->with('success', 'Заявка на бронь создана. Ожидайте подтверждения менеджера.');
    }

    public function show(Booking $booking)
    {
        Gate::authorize('view', $booking);
        return view('bookings.show', ['booking' => $booking->load(['computer', 'hall', 'user', 'reviewer'])]);
    }

    public function edit(Request $request, Booking $booking)
    {
        Gate::authorize('update', $booking);
        return view('bookings.edit', $this->form($booking, $request));
    }

    public function update(BookingRequest $request, Booking $booking)
    {
        ClubWrite::run(function () use ($request, $booking) {
            $booking->refresh();
            Gate::authorize('update', $booking);
            $this->saveBooking($request, $booking);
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
        $data = $request->validate(['status' => ['required', Rule::in(['confirmed', 'rejected'])], 'review_note' => ['nullable', 'string', 'max:500']]);
        ClubWrite::run(function () use ($request, $booking, $data) {
            $booking->refresh();
            if ($booking->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Эта заявка уже рассмотрена.']);
            }
            if ($data['status'] === 'confirmed') {
                $this->check($booking);
            }
            $booking->forceFill(['status' => $data['status'], 'review_note' => $data['review_note'] ?? null,
                'reviewed_by' => $request->user()->id, 'reviewed_at' => now()])->save();
        });
        return back()->with('success', 'Решение по брони сохранено.');
    }

    private function saveBooking(BookingRequest $request, Booking $booking): void
    {
        $booking->fill([
            'computer_id' => $request->validated('computer_id'), 'hall_id' => $request->validated('hall_id'),
            'starts_at' => CarbonImmutable::parse($request->validated('starts_at'), config('app.club_timezone'))->utc(),
            'ends_at' => CarbonImmutable::parse($request->validated('ends_at'), config('app.club_timezone'))->utc(),
        ]);
        $booking->unsetRelation('computer')->unsetRelation('hall');
        $this->check($booking);
        $booking->forceFill(['status' => 'pending', 'reviewed_by' => null, 'reviewed_at' => null, 'review_note' => null])->save();
    }

    private function check(Booking $booking): void
    {
        $resource = $booking->resource();
        if (!$resource || !$this->availability->operational($resource)) {
            throw ValidationException::withMessages([$booking->hall_id ? 'hall_id' : 'computer_id' => 'Услуга сейчас недоступна для бронирования.']);
        }
        if (!$booking->starts_at->isFuture()) {
            throw ValidationException::withMessages(['starts_at' => 'Начало брони должно быть в будущем.']);
        }
        if ($booking->ends_at <= $booking->starts_at || $this->availability->blocking($resource, $booking->starts_at, $booking->ends_at, $booking->id)->exists()) {
            throw ValidationException::withMessages(['starts_at' => 'Услуга уже забронирована на часть этого периода или период некорректен.']);
        }
    }
}
