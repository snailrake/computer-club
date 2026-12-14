<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ComputerRequest;
use App\Models\Booking;
use App\Models\Computer;
use App\Models\Hall;
use App\Services\Availability;
use App\Services\Catalog;
use App\Services\ClubWrite;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ComputerController
{
    public function index(Request $request, Catalog $catalog)
    {
        return $catalog->view($request);
    }

    public function create()
    {
        $computer = new Computer([
            'is_active' => true,
            'is_vip' => false,
            'hourly_rate' => 150,
        ]);

        return view('computers.create', [
            'computer' => $computer,
            'halls' => Hall::orderBy('name')->get(),
        ]);
    }

    public function store(ComputerRequest $request)
    {
        $data = $request->validated();

        $computer = ClubWrite::run(function () use ($data) {
            $this->ensureHallCompositionCanChange($data['hall_id'] ?? null);

            return Computer::create($data);
        });

        return redirect()->route('computers.show', $computer)->with('success', 'Компьютер добавлен.');
    }

    public function show(Computer $computer, Availability $availability)
    {
        return view('computers.show', [
            'computer' => $computer,
            'operational' => $availability->isOperational($computer),
        ]);
    }

    public function edit(Computer $computer)
    {
        return view('computers.edit', [
            'computer' => $computer,
            'halls' => Hall::orderBy('name')->get(),
        ]);
    }

    public function update(ComputerRequest $request, Computer $computer)
    {
        $data = $request->validated();

        ClubWrite::run(function () use ($computer, $data) {
            $computer->refresh();

            if (array_key_exists('hall_id', $data) && (int) $data['hall_id'] !== (int) $computer->hall_id) {
                $this->ensureComputerCanMove($computer, $data['hall_id']);
            }

            $computer->update($data);
        });

        return redirect()->route('computers.show', $computer)->with('success', 'Компьютер обновлён.');
    }

    private function ensureComputerCanMove(Computer $computer, mixed $newHallId): void
    {
        $hasBlockingBookings = $computer->bookings()
            ->whereIn('status', Booking::BLOCKING_STATUSES)
            ->where('ends_at', '>', now())
            ->exists();

        if ($hasBlockingBookings) {
            throw ValidationException::withMessages(['hall_id' => 'Нельзя перемещать компьютер с действующими бронями.']);
        }

        $this->ensureHallCompositionCanChange($computer->hall_id);
        $this->ensureHallCompositionCanChange($newHallId);
    }

    public function destroy(Computer $computer)
    {
        ClubWrite::run(function () use ($computer) {
            $computer->refresh();

            if ($computer->bookings()->exists() || $computer->repairReports()->exists()) {
                throw ValidationException::withMessages([
                    'computer' => 'У компьютера есть бронирования или заявки. Вместо удаления отключите приём броней.',
                ]);
            }

            $this->ensureHallCompositionCanChange($computer->hall_id);
            $computer->delete();
        });

        return redirect()->route('computers.index')->with('success', 'Компьютер удалён.');
    }

    private function ensureHallCompositionCanChange(mixed $hallId): void
    {
        if (!$hallId) {
            return;
        }

        $hasBlockingBookings = Booking::where('hall_id', $hallId)
            ->whereIn('status', Booking::BLOCKING_STATUSES)
            ->where('ends_at', '>', now())
            ->exists();

        if ($hasBlockingBookings) {
            throw ValidationException::withMessages(['hall_id' => 'Нельзя менять состав зала с действующими бронями.']);
        }
    }
}
