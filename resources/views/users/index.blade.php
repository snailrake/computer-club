<x-layout title="Пользователи">
    <h1>Пользователи</h1>

    <div class="panel table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Имя</th>
                    <th>Email</th>
                    <th>Роль</th>
                    <th>Управление</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>
                            <span class="tag">{{ $user->role->label() }}</span>
                        </td>
                        <td>
                            @if (!$user->isAdmin())
                                <form class="inline-form" method="POST" action="{{ route('users.update', $user) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" aria-label="Роль пользователя {{ $user->name }}">
                                        <option value="client" @selected($user->role->value === 'client')>Клиент</option>
                                        <option value="manager" @selected($user->role->value === 'manager')>Менеджер</option>
                                    </select>
                                    <button>Сохранить</button>
                                </form>
                            @else
                                <span class="muted">Защищённая роль</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $users->links('components.pagination') }}
</x-layout>
