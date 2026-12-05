<x-layout :title="$computer->name">
    <p><a href="{{ route('computers.index') }}">← Каталог</a></p>
    <h1>{{ $computer->name }}</h1>
    <section class="panel detail-panel">
        <x-resource-photo type="computer" />
        <div class="small muted">{{ $computer->is_vip ? 'VIP-ПК' : 'СТАНДАРТНЫЙ ПК' }}</div>
        <div class="price">{{ $computer->hourly_rate }} ₽ <small>/ час</small></div>
        @if($computer->hall)<p>Зал: <a href="{{ route('halls.show', $computer->hall) }}">{{ $computer->hall->name }}</a></p>@endif
        <p class="description">{{ $computer->description ?: 'Описание не добавлено.' }}</p>
        <p>{{ $operational ? 'Компьютер доступен для бронирования.' : 'Приём бронирований отключён.' }}</p>
        <div class="actions">
            @if ($operational)
                <a class="button" href="{{ route('bookings.create', ['computer' => $computer->id]) }}">Забронировать компьютер</a>
            @endif
            @can('update', $computer)
                <a class="button secondary" href="{{ route('computers.edit', $computer) }}">Редактировать</a>
            @endcan
            @can('delete', $computer)
                <form action="{{ route('computers.destroy', $computer) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button class="danger" type="submit">Удалить компьютер</button>
                </form>
            @endcan
        </div>
    </section>
</x-layout>
