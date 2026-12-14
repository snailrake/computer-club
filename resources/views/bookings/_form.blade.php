@php
    $dateFormat = App\Models\Booking::INPUT_DATE_FORMAT;
    $minimumTime = now(config('app.club_timezone'))->addMinute()->startOfMinute()->format($dateFormat);
    $start = $booking->exists ? $booking->startsAtInClubTime()->format($dateFormat) : $prefillStart;
    $end = $booking->exists ? $booking->endsAtInClubTime()->format($dateFormat) : $prefillEnd;

    $selectedResource = '';
    if ($selectedHallId) {
        $selectedResource = "hall:$selectedHallId";
    } elseif ($selectedComputerId) {
        $selectedResource = "computer:$selectedComputerId";
    }

    $selectedResource = old('resource', $selectedResource);
@endphp

<div class="field">
    <label for="resource">Услуга</label>
    <select id="resource" name="resource" required>
        <option value="">Выберите ПК или зал</option>
        <optgroup label="Компьютеры">
            @foreach ($computers as $computer)
                <option value="computer:{{ $computer->id }}" @selected($selectedResource === "computer:$computer->id")>
                    {{ $computer->name }} · {{ $computer->is_vip ? 'VIP' : 'Стандарт' }} · {{ $computer->hourly_rate }} ₽/час
                </option>
            @endforeach
        </optgroup>
        <optgroup label="Залы">
            @foreach ($halls as $hall)
                <option value="hall:{{ $hall->id }}" @selected($selectedResource === "hall:$hall->id")>
                    {{ $hall->name }} · {{ $hall->is_vip ? 'VIP' : 'Стандарт' }} · {{ $hall->hourly_rate }} ₽/час
                </option>
            @endforeach
        </optgroup>
    </select>
</div>

<p class="notice">После отправки заявка ожидает подтверждения менеджера. При изменении брони потребуется повторное подтверждение.</p>

<div class="field-row">
    <div class="field">
        <label for="starts_at">Начало</label>
        <input id="starts_at" name="starts_at" type="datetime-local" min="{{ $minimumTime }}" required
               value="{{ old('starts_at', $start) }}" aria-describedby="time-hint">
    </div>

    <div class="field">
        <label for="ends_at">Окончание</label>
        <input id="ends_at" name="ends_at" type="datetime-local" min="{{ $minimumTime }}" required
               value="{{ old('ends_at', $end) }}" aria-describedby="time-hint">
    </div>
</div>

<p id="time-hint" class="muted">Время по Саратову (UTC+4). Начало — в будущем, окончание — позже начала.</p>
