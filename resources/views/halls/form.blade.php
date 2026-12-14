@php
    $title = $hall->exists ? 'Редактировать зал' : 'Новый зал';
    $action = $hall->exists ? route('halls.update', $hall) : route('halls.store');
@endphp

<x-layout :title="$title">
    <h1>{{ $title }}</h1>

    <form class="panel form-panel" method="POST" action="{{ $action }}">
        @csrf

        @if ($hall->exists)
            @method('PATCH')
        @endif

        <div class="field">
            <label for="name">Название</label>
            <input id="name" name="name" value="{{ old('name', $hall->name) }}" maxlength="80" required>
        </div>

        <div class="field">
            <label for="description">Описание</label>
            <textarea id="description" name="description" rows="4" maxlength="2000">{{ old('description', $hall->description) }}</textarea>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="capacity">Вместимость</label>
                <input id="capacity" name="capacity" type="number" min="1" max="1000" required
                       value="{{ old('capacity', $hall->capacity) }}">
            </div>

            <div class="field">
                <label for="hourly_rate">Цена, ₽/час</label>
                <input id="hourly_rate" name="hourly_rate" type="number" min="1" max="1000000" required
                       value="{{ old('hourly_rate', $hall->hourly_rate) }}">
            </div>
        </div>

        <div class="field">
            <label for="is_vip">Категория</label>
            <select id="is_vip" name="is_vip">
                <option value="0" @selected(!old('is_vip', $hall->is_vip))>Стандарт</option>
                <option value="1" @selected(old('is_vip', $hall->is_vip))>VIP</option>
            </select>
        </div>

        <label class="checkbox">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $hall->is_active))>
            Принимать бронирования
        </label>

        <p class="muted small">Компьютеры добавляются в зал через форму создания или редактирования ПК.</p>

        <div class="actions">
            <button>Сохранить</button>
            <a class="button secondary" href="{{ route('computers.index') }}">Отмена</a>
        </div>
    </form>
</x-layout>
