<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Booking;
use App\Models\Computer;
use App\Models\Hall;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class Availability
{
    public function isOperational(Computer|Hall $resource): bool
    {
        if (!$resource->is_active) {
            return false;
        }

        if ($resource instanceof Computer) {
            if ($resource->hall && !$resource->hall->is_active) {
                return false;
            }

            // завершение ремонта не отменяет ручное отключение пк
            return $resource->repairReports()->where('status', 'repairing')->doesntExist();
        }

        return $resource->computers()
            ->where(function (Builder $query) {
                $query->where('is_active', false)
                    ->orWhereRelation('repairReports', 'status', 'repairing');
            })
            ->doesntExist();
    }

    public function blockingBookings(
        Computer|Hall $resource,
        CarbonImmutable $start,
        CarbonImmutable $end,
        ?int $excludedBookingId = null
    ): Builder {
        // новая бронь может начинаться сразу после окончания предыдущей
        $bookings = Booking::query()
            ->whereIn('status', Booking::BLOCKING_STATUSES)
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start);

        if ($excludedBookingId !== null) {
            $bookings->whereKeyNot($excludedBookingId);
        }

        // бронь зала занимает все его пк, а бронь одного пк блокирует зал
        return $bookings->where(function (Builder $query) use ($resource) {
            if ($resource instanceof Computer) {
                $query->where('computer_id', $resource->id);

                if ($resource->hall_id) {
                    $query->orWhere('hall_id', $resource->hall_id);
                }
            } else {
                $query->where('hall_id', $resource->id)
                    ->orWhereIn('computer_id', $resource->computers()->select('id'));
            }
        });
    }

    public function calculateAvailability(Computer|Hall $resource, CarbonImmutable $start, CarbonImmutable $end): array
    {
        if (!$this->isOperational($resource)) {
            return ['free' => 0, 'next' => null, 'available' => false, 'operational' => false];
        }

        $bookings = $this->blockingBookings($resource, $start, $end)
            ->orderBy('starts_at')
            ->get();

        $periodStart = $start->timestamp;
        $periodEnd = $end->timestamp;
        $cursor = $periodStart;
        $freeSeconds = 0;
        $nextAvailableAt = null;

        foreach ($bookings as $booking) {
            $bookingStart = max($periodStart, $booking->starts_at->timestamp);
            $bookingEnd = min($periodEnd, $booking->ends_at->timestamp);

            if ($bookingStart > $cursor) {
                $freeSeconds += $bookingStart - $cursor;
                $nextAvailableAt ??= $cursor;
            }

            // не считаем занятое время дважды, если брони пересекаются
            $cursor = max($cursor, $bookingEnd);
        }

        if ($cursor < $periodEnd) {
            $freeSeconds += $periodEnd - $cursor;
            $nextAvailableAt ??= $cursor;
        }

        return [
            'free' => $freeSeconds,
            'next' => $nextAvailableAt,
            'available' => $bookings->isEmpty(),
            'operational' => true,
        ];
    }
}
