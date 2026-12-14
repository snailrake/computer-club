<x-layout title="Бронирования">
    @php($isStaff = auth()->user()->isStaff())

    <div class="page-heading">
        <div>
            <h1>{{ $isStaff ? 'Все бронирования' : 'Мои бронирования' }}</h1>
        </div>
        <a class="button" href="{{ route('bookings.create') }}">Новое бронирование</a>
    </div>

    <form class="panel filters" method="GET">
        <div class="filter-grid">
            <div class="field">
                <label for="status">Статус</label>
                <select id="status" name="status">
                    <option value="">Все</option>
                    @foreach (\App\Models\Booking::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="type">Услуга</label>
                <select id="type" name="type">
                    <option value="">Все</option>
                    <option value="computer" @selected(request('type') === 'computer')>ПК</option>
                    <option value="hall" @selected(request('type') === 'hall')>Зал</option>
                </select>
            </div>

            <div class="field">
                <label for="vip">Категория</label>
                <select id="vip" name="vip">
                    <option value="">Все</option>
                    <option value="0" @selected(request('vip') === '0')>Стандарт</option>
                    <option value="1" @selected(request('vip') === '1')>VIP</option>
                </select>
            </div>

            <div class="field">
                <label for="sort">Сортировка</label>
                <select id="sort" name="sort">
                    <option value="new" @selected(request('sort', 'new') === 'new')>Сначала новые</option>
                    <option value="old" @selected(request('sort', 'new') === 'old')>Сначала старые</option>
                    <option value="start" @selected(request('sort', 'new') === 'start')>По началу брони</option>
                </select>
            </div>
        </div>

        <div class="actions">
            <button>Применить</button>
            <a class="button secondary" href="{{ route('bookings.index') }}">Сбросить</a>
        </div>
    </form>

    <div class="panel table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Услуга</th>
                    <th>Период (Саратов)</th>
                    <th>Статус</th>
                    @if ($isStaff)
                        <th>Клиент</th>
                    @endif
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bookings as $booking)
                    @php($resource = $booking->resource())
                    <tr>
                        <td>
                            <strong>{{ $resource?->name }}</strong>
                            <small class="table-sub">
                                {{ $booking->hall_id ? 'Зал' : 'ПК' }} · {{ $resource?->is_vip ? 'VIP' : 'Стандарт' }}
                            </small>
                        </td>
                        <td>
                            {{ $booking->startsAtInClubTime()->format('d.m.Y H:i') }}
                            <small class="table-sub">до {{ $booking->endsAtInClubTime()->format('d.m.Y H:i') }}</small>
                        </td>
                        <td>
                            <span class="status {{ $booking->status }}">{{ $booking->statusLabel() }}</span>
                        </td>

                        @if ($isStaff)
                            <td>{{ $booking->user->name }}</td>
                        @endif
                        <td>
                            <a class="button secondary" href="{{ route('bookings.show', $booking) }}">Открыть</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="muted">Бронирований пока нет.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $bookings->links('components.pagination') }}
</x-layout>
