<x-layout title="Бронирования">
    <div class="page-heading"><div><h1>{{ auth()->user()->isStaff() ? 'Все бронирования' : 'Мои бронирования' }}</h1></div><a class="button" href="{{ route('bookings.create') }}">Новое бронирование</a></div>
    <form class="panel filters" method="GET"><div class="filter-grid">
        <div class="field"><label for="status">Статус</label><select id="status" name="status"><option value="">Все</option>@foreach(\App\Models\Booking::STATUSES as $key=>$label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach</select></div>
        <div class="field"><label for="type">Услуга</label><select id="type" name="type"><option value="">Все</option><option value="computer" @selected(request('type') === 'computer')>ПК</option><option value="hall" @selected(request('type') === 'hall')>Зал</option></select></div>
        <div class="field"><label for="vip">Категория</label><select id="vip" name="vip"><option value="">Все</option><option value="0" @selected(request('vip') === '0')>Стандарт</option><option value="1" @selected(request('vip') === '1')>VIP</option></select></div>
        <div class="field"><label for="sort">Сортировка</label><select id="sort" name="sort">@foreach(['new'=>'Сначала новые','old'=>'Сначала старые','start'=>'По началу брони'] as $key=>$label)<option value="{{ $key }}" @selected(request('sort','new') === $key)>{{ $label }}</option>@endforeach</select></div>
    </div><div class="actions"><button>Применить</button><a class="button secondary" href="{{ route('bookings.index') }}">Сбросить</a></div></form>
    <div class="panel table-wrap"><table><thead><tr><th>Услуга</th><th>Период (Саратов)</th><th>Статус</th>@if(auth()->user()->isStaff())<th>Клиент</th>@endif<th>Действия</th></tr></thead><tbody>
        @forelse($bookings as $booking)
            <tr><td><strong>{{ $booking->resource()?->name }}</strong><small class="table-sub">{{ $booking->hall_id ? 'Зал' : 'ПК' }} · {{ $booking->resource()?->is_vip ? 'VIP' : 'Стандарт' }}</small></td><td>{{ $booking->startsAtInClubTime()->format('d.m.Y H:i') }}<small class="table-sub">до {{ $booking->endsAtInClubTime()->format('d.m.Y H:i') }}</small></td><td><span class="status {{ $booking->status }}">{{ $booking->statusLabel() }}</span></td>@if(auth()->user()->isStaff())<td>{{ $booking->user->name }}</td>@endif<td><a class="button secondary" href="{{ route('bookings.show', $booking) }}">Открыть</a></td></tr>
        @empty<tr><td colspan="5" class="muted">Бронирований пока нет.</td></tr>@endforelse
    </tbody></table></div>{{ $bookings->links('components.pagination') }}
</x-layout>
