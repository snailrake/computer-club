<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\HallRequest;
use App\Models\Hall;
use App\Services\Availability;
use App\Services\Catalog;
use App\Services\ClubWrite;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class HallController
{
    public function index(Request $request, Catalog $catalog)
    {
        return $catalog->view($request, 'hall');
    }

    public function create()
    {
        $hall = new Hall([
            'is_active' => true,
            'capacity' => 4,
            'hourly_rate' => 1000,
        ]);

        return view('halls.form', ['hall' => $hall]);
    }

    public function store(HallRequest $request)
    {
        $data = $request->validated();
        $hall = ClubWrite::run(fn () => Hall::create($data));

        return redirect()->route('halls.show', $hall)->with('success', 'Зал добавлен.');
    }

    public function show(Hall $hall, Availability $availability)
    {
        return view('halls.show', [
            'hall' => $hall->load('computers'),
            'operational' => $availability->isOperational($hall),
        ]);
    }

    public function edit(Hall $hall)
    {
        return view('halls.form', ['hall' => $hall]);
    }

    public function update(HallRequest $request, Hall $hall)
    {
        $data = $request->validated();
        ClubWrite::run(fn () => $hall->update($data));

        return redirect()->route('halls.show', $hall)->with('success', 'Зал обновлён.');
    }

    public function destroy(Hall $hall)
    {
        ClubWrite::run(function () use ($hall) {
            if ($hall->computers()->exists() || $hall->bookings()->exists()) {
                throw ValidationException::withMessages([
                    'hall' => 'Зал содержит компьютеры или бронирования. Отключите его или освободите состав.',
                ]);
            }

            $hall->delete();
        });

        return redirect()->route('computers.index')->with('success', 'Зал удалён.');
    }
}
