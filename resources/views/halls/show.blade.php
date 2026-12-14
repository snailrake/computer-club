<x-layout :title="$hall->name">
    <p><a href="{{ route('computers.index', ['type' => 'hall']) }}">← Залы</a></p>
    <div class="small muted">{{ $hall->is_vip ? 'VIP-ЗАЛ' : 'СТАНДАРТНЫЙ ЗАЛ' }}</div>
    <h1>{{ $hall->name }}</h1>

    <section class="panel detail-panel">
        <x-resource-photo type="hall" />
        <div class="price">{{ $hall->hourly_rate }} ₽ <small>/ час</small></div>
        <p>{{ $hall->description ?: 'Описание не добавлено.' }}</p>
        <p>Вместимость: {{ $hall->capacity }} чел.</p>
        <span class="status {{ $operational ? 'confirmed' : 'rejected' }}">{{ $operational ? 'Принимает заявки' : 'Недоступен' }}</span>

        <div class="actions">
            @if ($operational)
                <a class="button" href="{{ route('bookings.create', ['hall' => $hall->id]) }}">Забронировать зал</a>
            @endif

            @if (auth()->user()?->isAdmin())
                <a class="button secondary" href="{{ route('halls.edit', $hall) }}">Редактировать</a>
                <form method="POST" action="{{ route('halls.destroy', $hall) }}">
                    @csrf
                    @method('DELETE')
                    <button class="danger">Удалить зал</button>
                </form>
            @endif
        </div>
    </section>

    <h2>Компьютеры в зале</h2>
    <div class="panel">
        @forelse ($hall->computers as $computer)
            <p>
                <a href="{{ route('computers.show', $computer) }}">{{ $computer->name }}</a>
                · {{ $computer->is_vip ? 'VIP' : 'Стандарт' }} · {{ $computer->hourly_rate }} ₽/час
            </p>
        @empty
            <p class="muted">Компьютеры пока не добавлены.</p>
        @endforelse
    </div>
</x-layout>
