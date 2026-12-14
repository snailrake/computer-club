<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegistrationController
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => Str::lower($email)]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'max:72'],
            'role' => ['prohibited'],
        ]);

        // у bcrypt ограничение в 72 байта, а не символа
        if (strlen($data['password']) > 72 || str_contains($data['password'], "\0")) {
            throw ValidationException::withMessages([
                'password' => 'Пароль не должен превышать 72 байта или содержать нулевой байт.',
            ]);
        }

        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('computers.index'))->with('success', 'Аккаунт создан. Добро пожаловать!');
    }
}
