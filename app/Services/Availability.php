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
    public function operational(Computer|Hall $resource): bool
    {
        if (!$resource->is_active) { return false; }
        if ($resource instanceof Computer) {
            return (!$resource->hall || $resource->hall->is_active)
                && !$resource->repairReports()->where('status', 'repairing')->exists();
        }
        return !$resource->computers()->where(function (Builder $q): void {
            $q->where('is_active', false)->orWhereHas('repairReports', fn (Builder $r) => $r->where('status', 'repairing'));
        })->exists();
    }

    public function blocking(Computer|Hall $resource, CarbonImmutable $start, CarbonImmutable $end, ?int $except = null): Builder
    {
        return Booking::query()->whereIn('status', ['pending', 'confirmed'])
            ->where('starts_at', '<', $end)->where('ends_at', '>', $start)
            ->when($except !== null, fn (Builder $q) => $q->whereKeyNot($except))
            ->where(function (Builder $q) use ($resource): void {
                if ($resource instanceof Computer) {
                    $q->where('computer_id', $resource->id);
                    if ($resource->hall_id) { $q->orWhere('hall_id', $resource->hall_id); }
                } else {
                    $q->where('hall_id', $resource->id)->orWhereIn('computer_id', $resource->computers()->select('id'));
                }
            });
    }

    public function metrics(Computer|Hall $resource, CarbonImmutable $start, CarbonImmutable $end): array
    {
        if (!$this->operational($resource)) { return ['free' => 0, 'next' => null, 'available' => false, 'operational' => false]; }
        $cursor = $start->timestamp;
        $limit = $end->timestamp;
        $free = 0;
        $next = null;
        $bookings = $this->blocking($resource, $start, $end)->orderBy('starts_at')->get();
        foreach ($bookings as $booking) {
            $from = max($start->timestamp, $booking->starts_at->timestamp);
            $to = min($limit, $booking->ends_at->timestamp);
            if ($from > $cursor) { $free += $from - $cursor; $next ??= $cursor; }
            $cursor = max($cursor, $to);
        }
        if ($cursor < $limit) { $free += $limit - $cursor; $next ??= $cursor; }
        return ['free' => $free, 'next' => $next, 'available' => $bookings->isEmpty(), 'operational' => true];
    }
}
