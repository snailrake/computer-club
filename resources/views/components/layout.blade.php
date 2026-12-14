@props(['title'])
<!DOCTYPE html>
<html lang="ru">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} · Компьютерный клуб</title>
        <link rel="stylesheet" href="{{ asset('styles.css') }}">
    </head>
    <body>
        <header class="site-header">
            <div class="header-inner">
                <a class="brand" href="{{ route('computers.index') }}">Компьютерный клуб</a>

                <nav aria-label="Основная навигация">
                    <a class="{{ request()->routeIs('computers.*', 'halls.*') ? 'active' : '' }}" href="{{ route('computers.index') }}">Каталог</a>

                    @auth
                        <a class="{{ request()->routeIs('bookings.*') ? 'active' : '' }}" href="{{ route('bookings.index') }}">
                            {{ auth()->user()->isStaff() ? 'Все бронирования' : 'Мои бронирования' }}
                        </a>
                        <a class="{{ request()->routeIs('repairs.*') ? 'active' : '' }}" href="{{ route('repairs.index') }}">Неисправности</a>
                        @if (auth()->user()->isAdmin())
                            <a class="{{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">Пользователи</a>
                        @endif
                    @endauth
                </nav>

                @auth
                    <div class="account">
                        <span>{{ auth()->user()->name }}<small>{{ auth()->user()->role->label() }}</small></span>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button class="secondary" type="submit">Выйти</button>
                        </form>
                    </div>
                @else
                    <div class="actions">
                        <a class="button secondary" href="{{ route('login') }}">Войти</a>
                        <a class="button" href="{{ route('register') }}">Регистрация</a>
                    </div>
                @endauth
            </div>
        </header>

        <main class="container">
            @if (session('success'))
                <p class="notice success" role="status">{{ session('success') }}</p>
            @endif

            @if (isset($errors) && $errors->any())
                <div class="notice error" role="alert">
                    <strong>Проверьте данные</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{ $slot }}
        </main>

        <footer>Саратов (UTC+4)</footer>

        @if (auth()->check() && !auth()->user()->isStaff())
            <a class="button danger report-button" href="{{ route('repairs.create') }}">Мой ПК сломался</a>
        @endif
    </body>
</html>
