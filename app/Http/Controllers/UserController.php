<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController
{
    public function index()
    {
        return view('users.index', ['users' => User::orderBy('name')->paginate(15)]);
    }

    public function update(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 403);

        $data = $request->validate([
            'role' => ['required', Rule::in(['client', 'manager'])],
        ]);

        $user->role = UserRole::from($data['role']);
        $user->save();

        return back()->with('success', 'Роль пользователя обновлена.');
    }
}
