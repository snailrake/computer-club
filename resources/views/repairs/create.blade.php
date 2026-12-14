<x-layout title="Сообщить о поломке">
    <h1>Сообщить о поломке</h1>

    @if (!$hasRental)
        <p class="notice error" role="alert">{{ \App\Services\RepairEligibility::NO_RENTAL }}</p>
        <a class="button secondary" href="{{ route('bookings.index') }}">К бронированиям</a>
    @elseif ($computers->isEmpty())
        <p class="notice" role="status">Нет компьютеров, для которых можно подать заявку.</p>
        <a class="button secondary" href="{{ route('repairs.index') }}">К заявкам</a>
    @else
        <form class="panel form-panel" method="POST" action="{{ route('repairs.store') }}">
            @csrf

            @if ($chooseComputer)
                <div class="field">
                    <label for="computer_id">Компьютер</label>
                    <select id="computer_id" name="computer_id" required>
                        <option value="">Выберите ПК</option>
                        @php($selectedComputerId = (string) old('computer_id', $selected))
                        @foreach ($computers as $computer)
                            <option value="{{ $computer->id }}" @selected($selectedComputerId === (string) $computer->id)>
                                {{ $computer->name }}{{ $computer->hall ? ' — '.$computer->hall->name : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @else
                @php($computer = $computers->first())
                <p>Компьютер: <strong>{{ $computer->name }}</strong></p>
                <input type="hidden" name="computer_id" value="{{ $computer->id }}">
            @endif

            <div class="field">
                <label for="description">Описание поломки</label>
                <textarea id="description" name="description" rows="5" maxlength="2000" required>{{ old('description') }}</textarea>
            </div>

            <div class="actions">
                <button type="submit">Отправить</button>
                <a class="button secondary" href="{{ route('repairs.index') }}">Отмена</a>
            </div>
        </form>
    @endif
</x-layout>
