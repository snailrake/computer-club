<x-layout title="Новая бронь">
    <h1>Новое бронирование</h1>

    @if ($selectedComputerId > 0 && !$computers->contains('id', $selectedComputerId))
        <p class="notice">Выбранный компьютер больше не принимает бронирования. Выберите другой.</p>
    @endif

    @if ($selectedHallId && !$halls->contains('id', $selectedHallId))
        <p class="notice">Выбранный зал больше не принимает бронирования.</p>
    @endif

    @if ($computers->isEmpty() && $halls->isEmpty())
        <div class="panel">
            <h2>Нет доступных компьютеров или залов</h2>
            <p>Сейчас ни одна услуга не принимает бронирования.</p>
            <a href="{{ route('computers.index') }}">К компьютерам</a>
        </div>
    @else
        <form class="panel form-panel" action="{{ route('bookings.store') }}" method="POST">
            @csrf
            @include('bookings._form')
            <div class="actions">
                <button type="submit">Отправить заявку</button>
                <a class="button secondary" href="{{ route('bookings.index') }}">Отмена</a>
            </div>
        </form>
    @endif
</x-layout>
