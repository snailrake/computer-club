<x-layout :title="'Бронь #'.$booking->id">
    <p><a href="{{ route('bookings.index') }}">← Бронирования</a></p>

    <div class="page-heading">
        <h1>Бронирование #{{ $booking->id }}</h1>
        <span class="status {{ $booking->status }}">{{ $booking->statusLabel() }}</span>
    </div>

    <section class="panel detail-panel">
        @php($resource = $booking->resource())
        <dl class="details">
            <dt>Услуга</dt>
            <dd>
                <a href="{{ route($booking->hall_id ? 'halls.show' : 'computers.show', $resource) }}">{{ $resource->name }}</a>
                · {{ $resource->is_vip ? 'VIP' : 'Стандарт' }}
            </dd>
            <dt>Начало</dt>
            <dd>{{ $booking->startsAtInClubTime()->format('d.m.Y · H:i') }}</dd>
            <dt>Окончание</dt>
            <dd>{{ $booking->endsAtInClubTime()->format('d.m.Y · H:i') }}</dd>
            <dt>Клиент</dt>
            <dd>{{ $booking->user->name }}</dd>

            @if ($booking->reviewer)
                <dt>Рассмотрел</dt>
                <dd>
                    {{ $booking->reviewer->name }} ·
                    {{ $booking->reviewed_at?->setTimezone(config('app.club_timezone'))->format('d.m.Y H:i') }}
                </dd>
            @endif

            @if ($booking->review_note)
                <dt>Комментарий</dt>
                <dd>{{ $booking->review_note }}</dd>
            @endif
        </dl>

        <div class="actions">
            @can('update', $booking)
                <a class="button secondary" href="{{ route('bookings.edit', $booking) }}">Изменить бронирование</a>
            @endcan

            @can('delete', $booking)
                <form method="POST" action="{{ route('bookings.destroy', $booking) }}">
                    @csrf
                    @method('DELETE')
                    <button class="danger">Удалить бронирование</button>
                </form>
            @endcan
        </div>
    </section>

    @if (auth()->user()->isStaff() && $booking->status === 'pending')
        <section class="panel form-panel">
            <h2>Рассмотреть заявку</h2>
            <p class="muted">При подтверждении доступность проверяется повторно.</p>

            <form method="POST" action="{{ route('bookings.review', $booking) }}">
                @csrf
                @method('PATCH')

                <div class="field">
                    <label for="review_note">Комментарий клиенту</label>
                    <textarea name="review_note" id="review_note" maxlength="500" rows="3">{{ old('review_note') }}</textarea>
                </div>

                <div class="actions">
                    <button name="status" value="confirmed">Подтвердить бронь</button>
                    <button class="danger" name="status" value="rejected">Отклонить</button>
                </div>
            </form>
        </section>
    @endif
</x-layout>
