<?php

declare(strict_types=1);

use App\Http\Controllers\BookingController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ComputerController;
use App\Http\Controllers\HallController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\RepairController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/computers');
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
    Route::get('/register', [RegistrationController::class, 'create'])->name('register');
    Route::post('/register', [RegistrationController::class, 'store'])->middleware('throttle:6,1')->name('register.store');
});
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::resource('bookings', BookingController::class);
    Route::resource('repairs', RepairController::class)->only(['index', 'create', 'store']);
    Route::middleware('role:manager,admin')->group(function (): void {
        Route::patch('/bookings/{booking}/review', [BookingController::class, 'review'])->name('bookings.review');
        Route::patch('/repairs/{repair}', [RepairController::class, 'update'])->name('repairs.update');
    });
    Route::middleware('role:admin')->group(function (): void {
        Route::resource('computers', ComputerController::class)->except(['index', 'show']);
        Route::resource('halls', HallController::class)->except(['index', 'show']);
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/role', [UserController::class, 'update'])->name('users.update');
    });
});
Route::get('/computers', [CatalogController::class, 'index'])->name('computers.index');
Route::get('/computers/{computer}', [ComputerController::class, 'show'])->name('computers.show');
Route::get('/halls', [CatalogController::class, 'index'])->name('halls.index');
Route::get('/halls/{hall}', [HallController::class, 'show'])->name('halls.show');
