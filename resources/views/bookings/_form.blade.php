@php
    $minimumTime = now(config('app.club_timezone'))->addMinute()->startOfMinute()->format(App\Models\Booking::INPUT_DATE_FORMAT);
@endphp
@php($selected = old('resource', $selectedHallId ? 'hall:'.$selectedHallId : ($selectedComputerId ? 'computer:'.$selectedComputerId : '')))
<div class="field">
    <label for="resource">Услуга</label>
    <select id="resource" name="resource" required>
        <option value="">Выберите ПК или зал</option>
        @foreach([['Компьютеры', $computers, 'computer'], ['Залы', $halls, 'hall']] as [$label, $items, $type])
            <optgroup label="{{ $label }}">
                @foreach($items as $item)
                    <option value="{{ $type }}:{{ $item->id }}" @selected($selected === $type.':'.$item->id)>{{ $item->name }} · {{ $item->is_vip ? 'VIP' : 'Стандарт' }} · {{ $item->hourly_rate }} ₽/час</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
</div>
<p class="notice">После отправки заявка ожидает подтверждения менеджера. При изменении брони потребуется повторное подтверждение.</p>
<div class="field-row">
    <div class="field">
        <label for="starts_at">Начало</label>
        <input id="starts_at" name="starts_at" type="datetime-local" min="{{ $minimumTime }}" required
               value="{{ old('starts_at', $booking->exists ? $booking->startsAtInClubTime()->format(App\Models\Booking::INPUT_DATE_FORMAT) : $prefillStart) }}"
               aria-describedby="time-hint">
    </div>
    <div class="field">
        <label for="ends_at">Окончание</label>
        <input id="ends_at" name="ends_at" type="datetime-local" min="{{ $minimumTime }}" required
               value="{{ old('ends_at', $booking->exists ? $booking->endsAtInClubTime()->format(App\Models\Booking::INPUT_DATE_FORMAT) : $prefillEnd) }}"
               aria-describedby="time-hint">
    </div>
</div>
<p id="time-hint" class="muted">Время по Саратову (UTC+4). Начало — в будущем, окончание — позже начала.</p>
