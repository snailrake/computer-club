<x-layout title="Каталог услуг">
    <div class="page-heading" id="catalog">
        <h1>Компьютеры и залы</h1>

        @if (auth()->user()?->isAdmin())
            <div class="actions">
                <a class="button" href="{{ route('computers.create') }}">Добавить компьютер</a>
                <a class="button secondary" href="{{ route('halls.create') }}">Добавить зал</a>
            </div>
        @endif
    </div>

    <form method="GET" action="{{ route('computers.index') }}" class="panel filters">
        <div class="filter-grid">
            <div class="field">
                <label for="type">Услуга</label>
                <select name="type" id="type">
                    <option value="">Все услуги</option>
                    <option value="computer" @selected($type === 'computer')>Компьютеры</option>
                    <option value="hall" @selected($type === 'hall')>Залы</option>
                </select>
            </div>

            <div class="field">
                <label for="vip">Категория</label>
                <select name="vip" id="vip">
                    <option value="">Все</option>
                    <option value="0" @selected(request('vip') === '0')>Стандарт</option>
                    <option value="1" @selected(request('vip') === '1')>VIP</option>
                </select>
            </div>

            <div class="field">
                <label for="state">Состояние</label>
                <select name="state" id="state">
                    <option value="">Любое</option>
                    <option value="operational" @selected(request('state') === 'operational')>Принимает заявки</option>
                    <option value="unavailable" @selected(request('state') === 'unavailable')>Недоступно / ремонт</option>
                </select>
            </div>

            <div class="field">
                <label for="sort">Сортировка</label>
                <select id="sort" name="sort">
                    <option value="name" @selected(request('sort', 'name') === 'name')>По названию</option>
                    <option value="price_asc" @selected(request('sort', 'name') === 'price_asc')>Сначала дешевле</option>
                    <option value="price_desc" @selected(request('sort', 'name') === 'price_desc')>Сначала дороже</option>
                    <option value="free" @selected(request('sort', 'name') === 'free')>Больше свободного времени</option>
                    <option value="next" @selected(request('sort', 'name') === 'next')>Ближайшее свободное время</option>
                </select>
            </div>

            <div class="field">
                <label for="starts_at">Начало периода</label>
                <input type="datetime-local" name="starts_at" id="starts_at" value="{{ request('starts_at') }}">
            </div>

            <div class="field">
                <label for="ends_at">Конец периода</label>
                <input type="datetime-local" name="ends_at" id="ends_at" value="{{ request('ends_at') }}">
            </div>

            <label class="checkbox">
                <input type="checkbox" name="available" value="1" @checked(request('available') === '1')>
                Свободны весь период
            </label>
        </div>

        <div class="actions">
            <button type="submit">Применить фильтры</button>
            <a class="button secondary" href="{{ route('computers.index') }}">Сбросить</a>
        </div>

        <p class="muted small">
            Период оценки: {{ $start->format('d.m H:i') }} — {{ $end->format('d.m H:i') }} (Саратов).
            По умолчанию — ближайшие 24 часа.
        </p>
    </form>

    <p class="muted">Найдено: {{ $catalog->total() }}</p>

    <div class="catalog-grid">
        @forelse ($catalog as $item)
            @php
                $resource = $item['resource'];
                $isComputer = $item['type'] === 'computer';
                $nextTime = $item['next'] === null
                    ? null
                    : Carbon\CarbonImmutable::createFromTimestamp($item['next'], config('app.club_timezone'));
            @endphp

            <article class="panel resource-card">
                <x-resource-photo :type="$item['type']" />

                <div class="resource-body">
                    <h2>{{ $resource->name }}</h2>
                    <p class="small muted">{{ $isComputer ? 'ПК' : 'Зал' }} · {{ $resource->is_vip ? 'VIP' : 'Стандарт' }}</p>

                    @if ($resource->description)
                        <p class="description">{{ $resource->description }}</p>
                    @endif

                    @if (!$isComputer)
                        <p class="small">Вместимость: {{ $resource->capacity }} чел.</p>
                    @elseif ($resource->hall)
                        <p class="small">Зал: {{ $resource->hall->name }}</p>
                    @endif

                    @if ($item['available'])
                        <span class="status confirmed">Свободно весь период</span>
                    @elseif ($item['operational'])
                        <span class="status pending">Частично занято / занято</span>
                    @else
                        <span class="status rejected">Недоступно</span>
                    @endif

                    <p class="small muted">
                        Свободно: {{ number_format($item['free'] / 3600, 1, ',', ' ') }} ч. ·
                        Ближайшее: {{ $nextTime?->format('d.m H:i') ?? '—' }}
                    </p>

                    <div class="resource-bottom">
                        <div class="price">{{ number_format($resource->hourly_rate, 0, ',', ' ') }} ₽ <small>/ час</small></div>
                        <a class="button secondary" href="{{ route($isComputer ? 'computers.show' : 'halls.show', $resource) }}">Открыть</a>

                        @if ($item['operational'])
                            @php
                                $bookingUrl = route('bookings.create', [
                                    $item['type'] => $resource->id,
                                    'starts_at' => request('starts_at'),
                                    'ends_at' => request('ends_at'),
                                ]);
                            @endphp
                            <a class="button" href="{{ $bookingUrl }}">Забронировать</a>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="panel empty">
                Нет услуг, подходящих под фильтры. <a href="{{ route('computers.index') }}">Сбросить фильтры</a>
            </div>
        @endforelse
    </div>

    {{ $catalog->links('components.pagination') }}
</x-layout>
