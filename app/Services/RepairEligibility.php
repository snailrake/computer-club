<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Computer;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

class RepairEligibility
{
    // на сообщение о поломке дается 10 минут после аренды
    public const GRACE_MINUTES = 10;
    public const NO_RENTAL = 'У вас нет действующей аренды или аренды, завершившейся не более 10 минут назад.';

    public function options(User $user): array
    {
        $computers = Computer::with('hall')->orderBy('name');

        if ($user->isStaff()) {
            return [
                'computers' => $computers->get(),
                'hasRental' => true,
                'chooseComputer' => true,
            ];
        }

        $now = CarbonImmutable::now('UTC');
        $rentals = $user->bookings()
            ->where('status', 'confirmed')
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now->subMinutes(self::GRACE_MINUTES))
            ->get(['computer_id', 'hall_id']);

        if ($rentals->isEmpty()) {
            return [
                'computers' => new Collection(),
                'hasRental' => false,
                'chooseComputer' => true,
            ];
        }

        $computerIds = $rentals->pluck('computer_id')->filter();
        $hallIds = $rentals->pluck('hall_id')->filter();

        $rentedComputers = $computers->whereIn('id', $computerIds)
            ->orWhereIn('hall_id', $hallIds)
            ->get();

        return [
            'computers' => $rentedComputers,
            'hasRental' => true,
            'chooseComputer' => $hallIds->isNotEmpty() || $rentedComputers->count() !== 1,
        ];
    }
}
