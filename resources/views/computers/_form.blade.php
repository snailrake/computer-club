<div class="field">
    <label for="name">Название компьютера</label>
    <input id="name" name="name" value="{{ old('name', $computer->name) }}" maxlength="80" required>
</div>

<div class="field">
    <label for="description">Описание</label>
    <textarea id="description" name="description" rows="4" maxlength="2000">{{ old('description', $computer->description) }}</textarea>
</div>

<label class="checkbox">
    <input type="hidden" name="is_active" value="0">
    <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $computer->is_active))>
    Принимать новые бронирования
</label>

<div class="field-row">
    <div class="field">
        <label for="hourly_rate">Цена, ₽/час</label>
        <input id="hourly_rate" name="hourly_rate" type="number" min="1" max="1000000"
               value="{{ old('hourly_rate', $computer->hourly_rate) }}" required>
    </div>

    <div class="field">
        <label for="is_vip">Категория</label>
        <select name="is_vip" id="is_vip">
            <option value="0" @selected(!old('is_vip', $computer->is_vip))>Стандарт</option>
            <option value="1" @selected(old('is_vip', $computer->is_vip))>VIP</option>
        </select>
    </div>
</div>

<div class="field">
    <label for="hall_id">Расположение</label>
    <select name="hall_id" id="hall_id">
        <option value="">Вне арендуемых залов</option>
        @php($selectedHallId = (string) old('hall_id', $computer->hall_id))
        @foreach ($halls as $hall)
            <option value="{{ $hall->id }}" @selected($selectedHallId === (string) $hall->id)>{{ $hall->name }}</option>
        @endforeach
    </select>
</div>
