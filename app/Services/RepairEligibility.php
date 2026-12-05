<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Computer;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

class RepairEligibility
{
    public const GRACE_MINUTES = 10;
    public const NO_RENTAL = 'У вас нет действующей аренды или аренды, завершившейся не более 10 минут назад.';

    /** Возвращает только ПК, о которых пользователь вправе сообщить. */
    public function options(User $user): array
    {
        if ($user->isStaff()) {
            return ['computers' => Computer::with('hall')->orderBy('name')->get(), 'hasRental' => true, 'chooseComputer' => true];
        }

        $now = CarbonImmutable::now('UTC');
        $rentals = $user->bookings()->where('status', 'confirmed')
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now->subMinutes(self::GRACE_MINUTES))
            ->get(['computer_id', 'hall_id']);
        $computerIds = $rentals->pluck('computer_id')->filter()->unique();
        $hallIds = $rentals->pluck('hall_id')->filter()->unique();
        $computers = new Collection();
        if ($rentals->isNotEmpty()) {
            $computers = Computer::with('hall')->where(function ($query) use ($computerIds, $hallIds) {
                $query->whereIn('id', $computerIds)->orWhereIn('hall_id', $hallIds);
            })->orderBy('name')->get();
        }

        return [
            'computers' => $computers,
            'hasRental' => $rentals->isNotEmpty(),
            'chooseComputer' => $hallIds->isNotEmpty() || $computers->count() !== 1,
        ];
    }
}
