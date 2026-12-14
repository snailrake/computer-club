<x-layout title="Неисправности">
    @php
        $isStaff = auth()->user()->isStaff();
        $actionLabels = [
            'seen' => 'Мастер уведомлён',
            'repairing' => 'Начать ремонт',
            'resolved' => 'Отметить исправленной',
        ];
    @endphp

    <div class="page-heading">
        <div>
            <h1>{{ $isStaff ? 'Заявки на ремонт' : 'Мои сообщения о поломках' }}</h1>
        </div>

        @if ($isStaff)
            <a class="button" href="{{ route('repairs.create') }}">Сообщить о поломке</a>
        @endif
    </div>

    <form class="panel filters" method="GET">
        <div class="inline-form">
            <div class="field">
                <label for="status">Статус</label>
                <select id="status" name="status">
                    <option value="">Все заявки</option>
                    @foreach (\App\Models\RepairReport::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <button>Фильтровать</button>
            <a class="button secondary" href="{{ route('repairs.index') }}">Сбросить</a>
        </div>
    </form>

    <div class="reports-grid">
        @forelse ($reports as $report)
            <article class="panel report">
                <div class="page-heading">
                    <div>
                        <div class="small muted">Заявка №{{ $report->id }}</div>
                        <h3>{{ $report->computer->name }}</h3>
                    </div>
                    <span class="status {{ $report->status }}">{{ \App\Models\RepairReport::STATUSES[$report->status] }}</span>
                </div>

                <p class="description">{{ $report->description }}</p>
                <p class="small muted">
                    {{ $report->created_at->setTimezone(config('app.club_timezone'))->format('d.m.Y H:i') }}
                    @if ($isStaff)
                        · {{ $report->user->name }}
                    @endif
                </p>

                @if ($report->manager_note)
                    <p class="notice">Комментарий: {{ $report->manager_note }}</p>
                @endif

                @if ($report->handler)
                    <p class="small muted">Ответственный: {{ $report->handler->name }}</p>
                @endif

                @php($nextStatus = \App\Models\RepairReport::NEXT[$report->status] ?? null)
                @if ($isStaff && $nextStatus)
                    <form method="POST" action="{{ route('repairs.update', $report) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $nextStatus }}">

                        <div class="field">
                            <label for="note-{{ $report->id }}">Комментарий</label>
                            <textarea id="note-{{ $report->id }}" name="manager_note" maxlength="2000" rows="2">{{ $report->manager_note }}</textarea>
                        </div>

                        <button>{{ $actionLabels[$nextStatus] }}</button>
                    </form>
                @endif
            </article>
        @empty
            <div class="panel empty">Заявок пока нет.</div>
        @endforelse
    </div>

    {{ $reports->links('components.pagination') }}
</x-layout>
