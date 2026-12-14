<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Computer;
use App\Models\Hall;
use App\Services\Availability;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CatalogController
{
    public function index(Request $request, Availability $availability)
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::in(['computer', 'hall'])],
            'vip' => ['nullable', Rule::in(['0', '1'])],
            'available' => ['nullable', Rule::in(['1'])],
            'state' => ['nullable', Rule::in(['operational', 'unavailable'])],
            'sort' => ['nullable', Rule::in(['name', 'price_asc', 'price_desc', 'free', 'next'])],
            'starts_at' => ['nullable', 'required_with:ends_at', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['nullable', 'required_with:starts_at', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
        ]);

        $defaultType = $request->routeIs('halls.index') ? 'hall' : null;
        $type = $filters['type'] ?? $defaultType;
        [$start, $end] = $this->catalogPeriod($filters);

        $resources = collect();

        if ($type !== 'hall') {
            $resources = $resources->concat(Computer::with('hall')->get());
        }

        if ($type !== 'computer') {
            $resources = $resources->concat(Hall::all());
        }

        $startUtc = $start->utc();
        $endUtc = $end->utc();
        $state = $filters['state'] ?? null;
        $items = collect();

        foreach ($resources as $resource) {
            if (isset($filters['vip']) && (int) $resource->is_vip !== (int) $filters['vip']) {
                continue;
            }

            $metrics = $availability->calculateAvailability($resource, $startUtc, $endUtc);

            if ($state === 'operational' && !$metrics['operational']) {
                continue;
            }

            if ($state === 'unavailable' && $metrics['operational']) {
                continue;
            }

            if (isset($filters['available']) && !$metrics['available']) {
                continue;
            }

            $items[] = [
                'resource' => $resource,
                'type' => $resource instanceof Computer ? 'computer' : 'hall',
                ...$metrics,
            ];
        }

        $sorted = match ($filters['sort'] ?? 'name') {
            'price_asc' => $items->sortBy('resource.hourly_rate'),
            'price_desc' => $items->sortByDesc('resource.hourly_rate'),
            'free' => $items->sortByDesc('free'),
            'next' => $items->sortBy(fn (array $item) => $item['next'] ?? PHP_INT_MAX),
            default => $items->sortBy('resource.name'),
        };

        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 10;
        $catalog = new LengthAwarePaginator(
            $sorted->values()->forPage($page, $perPage),
            $sorted->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('computers.index', compact('catalog', 'type', 'start', 'end'));
    }

    private function catalogPeriod(array $filters): array
    {
        $timezone = config('app.club_timezone');
        $currentMinute = CarbonImmutable::now($timezone)->startOfMinute();

        if (isset($filters['starts_at'])) {
            $start = CarbonImmutable::parse($filters['starts_at'], $timezone);
            $end = CarbonImmutable::parse($filters['ends_at'], $timezone);
        } else {
            $start = $currentMinute->addMinute();
            $end = $start->addDay();
        }

        if ($start < $currentMinute || $end <= $start || $end > $start->addDays(31)) {
            throw ValidationException::withMessages(['starts_at' => 'Укажите будущий период не более 31 дня.']);
        }

        return [$start, $end];
    }
}
