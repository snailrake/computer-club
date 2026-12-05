<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Hall;
use App\Services\Availability;
use App\Services\Catalog;
use App\Services\ClubWrite;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HallController
{
    public function index(Request $request, Catalog $catalog) { return $catalog->view($request, 'hall'); }
    public function create() { return view('halls.form', ['hall' => new Hall(['is_active' => true, 'capacity' => 4, 'hourly_rate' => 1000])]); }
    public function edit(Hall $hall) { return view('halls.form', compact('hall')); }
    public function show(Hall $hall, Availability $availability)
    {
        return view('halls.show', ['hall' => $hall->load('computers'), 'operational' => $availability->operational($hall)]);
    }
    private function data(Request $request, ?Hall $hall = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('halls')->ignore($hall?->id)],
            'description' => ['nullable', 'string', 'max:2000'], 'is_active' => ['required', 'boolean'],
            'is_vip' => ['required', 'boolean'], 'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'hourly_rate' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);
    }
    public function store(Request $request)
    {
        $data = $this->data($request);
        $hall = ClubWrite::run(fn () => Hall::create($data));
        return redirect()->route('halls.show', $hall)->with('success', 'Зал добавлен.');
    }
    public function update(Request $request, Hall $hall)
    {
        $data = $this->data($request, $hall);
        ClubWrite::run(fn () => $hall->update($data));
        return redirect()->route('halls.show', $hall)->with('success', 'Зал обновлён.');
    }
    public function destroy(Hall $hall)
    {
        ClubWrite::run(function () use ($hall) {
            if ($hall->computers()->exists() || $hall->bookings()->exists()) {
                throw ValidationException::withMessages(['hall' => 'Зал содержит компьютеры или бронирования. Отключите его или освободите состав.']);
            }
            $hall->delete();
        });
        return redirect()->route('computers.index')->with('success', 'Зал удалён.');
    }
}
