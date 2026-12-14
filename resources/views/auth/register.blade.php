<x-layout title="Регистрация">
    <h1>Регистрация</h1>

    <form class="panel form-panel" action="{{ route('register.store') }}" method="POST">
        @csrf

        <div class="field">
            <label for="name">Имя</label>
            <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="100" required>
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="254" required>
        </div>

        <div class="field">
            <label for="password">Пароль (от 8 символов)</label>
            <input id="password" name="password" type="password"
                   autocomplete="new-password" minlength="8" maxlength="72" required>
        </div>

        <div class="field">
            <label for="password_confirmation">Повторите пароль</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                   autocomplete="new-password" minlength="8" maxlength="72" required>
        </div>

        <button type="submit">Зарегистрироваться</button>
        <p class="muted">Уже есть аккаунт? <a href="{{ route('login') }}">Войти</a></p>
    </form>
</x-layout>
