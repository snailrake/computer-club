<x-layout title="Каталог услуг">
    <div class="page-heading" id="catalog"><h1>Компьютеры и залы</h1>
        @can('create', App\Models\Computer::class)
            <div class="actions"><a class="button" href="{{ route('computers.create') }}">Добавить компьютер</a><a class="button secondary" href="{{ route('halls.create') }}">Добавить зал</a></div>
        @endcan
    </div>
    <form method="GET" action="{{ route('computers.index') }}" class="panel filters">
        <div class="filter-grid">
            <div class="field"><label for="type">Услуга</label><select name="type" id="type"><option value="">Все услуги</option><option value="computer" @selected($type === 'computer')>Компьютеры</option><option value="hall" @selected($type === 'hall')>Залы</option></select></div>
            <div class="field"><label for="vip">Категория</label><select name="vip" id="vip"><option value="">Все</option><option value="0" @selected(request('vip') === '0')>Стандарт</option><option value="1" @selected(request('vip') === '1')>VIP</option></select></div>
            <div class="field"><label for="state">Состояние</label><select name="state" id="state"><option value="">Любое</option><option value="operational" @selected(request('state') === 'operational')>Принимает заявки</option><option value="unavailable" @selected(request('state') === 'unavailable')>Недоступно / ремонт</option></select></div>
            <div class="field"><label for="sort">Сортировка</label><select id="sort" name="sort">@foreach(['name'=>'По названию','price_asc'=>'Сначала дешевле','price_desc'=>'Сначала дороже','free'=>'Больше свободного времени','next'=>'Ближайшее свободное время'] as $value=>$label)<option value="{{ $value }}" @selected(request('sort','name') === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="field"><label for="starts_at">Начало периода</label><input type="datetime-local" name="starts_at" id="starts_at" value="{{ request('starts_at') }}"></div>
            <div class="field"><label for="ends_at">Конец периода</label><input type="datetime-local" name="ends_at" id="ends_at" value="{{ request('ends_at') }}"></div>
            <label class="checkbox"><input type="checkbox" name="available" value="1" @checked(request('available') === '1')> Свободны весь период</label>
        </div>
        <div class="actions"><button type="submit">Применить фильтры</button><a class="button secondary" href="{{ route('computers.index') }}">Сбросить</a></div>
        <p class="muted small">Период оценки: {{ $start->format('d.m H:i') }} — {{ $end->format('d.m H:i') }} (Саратов). По умолчанию — ближайшие 24 часа.</p>
    </form>
    <p class="muted">Найдено: {{ $catalog->total() }}</p>
    <div class="catalog-grid">
    @forelse($catalog as $item)
        @php($r = $item['resource'])
        <article class="panel resource-card">
            <x-resource-photo :type="$item['type']" />
            <div class="resource-body">
                <h2>{{ $r->name }}</h2>
                <p class="small muted">{{ $item['type'] === 'computer' ? 'ПК' : 'Зал' }} · {{ $r->is_vip ? 'VIP' : 'Стандарт' }}</p>
                @if($r->description)<p class="description">{{ $r->description }}</p>@endif
                @if($item['type'] === 'hall')<p class="small">Вместимость: {{ $r->capacity }} чел.</p>@elseif($r->hall)<p class="small">Зал: {{ $r->hall->name }}</p>@endif
                <span class="status {{ $item['available'] ? 'confirmed' : ($item['operational'] ? 'pending' : 'rejected') }}">{{ $item['available'] ? 'Свободно весь период' : ($item['operational'] ? 'Частично занято / занято' : 'Недоступно') }}</span>
                <p class="small muted">Свободно: {{ number_format($item['free']/3600, 1, ',', ' ') }} ч. · Ближайшее: {{ $item['next'] !== null ? \Carbon\CarbonImmutable::createFromTimestamp($item['next'], config('app.club_timezone'))->format('d.m H:i') : '—' }}</p>
                <div class="resource-bottom"><div class="price">{{ number_format($r->hourly_rate, 0, ',', ' ') }} ₽ <small>/ час</small></div><a class="button secondary" href="{{ route($item['type'] === 'computer' ? 'computers.show' : 'halls.show', $r) }}">Открыть</a>
                @if($item['operational'])<a class="button" href="{{ route('bookings.create', [$item['type'] => $r->id, 'starts_at' => request('starts_at'), 'ends_at' => request('ends_at')]) }}">Забронировать</a>@endif</div>
            </div>
        </article>
    @empty
        <div class="panel empty">Нет услуг, подходящих под фильтры. <a href="{{ route('computers.index') }}">Сбросить фильтры</a></div>
    @endforelse
    </div>
    {{ $catalog->links('components.pagination') }}
</x-layout>
