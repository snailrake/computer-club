<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Computer;
use App\Models\Hall;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Catalog
{
    public function __construct(private Availability $availability) {}

    public function view(Request $request, ?string $defaultType = null)
    {
        $data = $request->validate([
            'type' => ['nullable', Rule::in(['computer', 'hall'])],
            'vip' => ['nullable', Rule::in(['0', '1'])],
            'available' => ['nullable', Rule::in(['1'])],
            'state' => ['nullable', Rule::in(['operational', 'unavailable'])],
            'sort' => ['nullable', Rule::in(['name', 'price_asc', 'price_desc', 'free', 'next'])],
            'starts_at' => ['nullable', 'required_with:ends_at', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['nullable', 'required_with:starts_at', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
        ]);
        $zone = config('app.club_timezone');
        $now = CarbonImmutable::now($zone)->startOfMinute()->addMinute();
        $start = isset($data['starts_at']) ? CarbonImmutable::parse($data['starts_at'], $zone) : $now;
        $end = isset($data['ends_at']) ? CarbonImmutable::parse($data['ends_at'], $zone) : $start->addDay();
        if ($start < $now->subMinute() || $end <= $start || $end > $start->addDays(31)) {
            throw ValidationException::withMessages(['starts_at' => 'Укажите будущий период не более 31 дня.']);
        }
        $type = $data['type'] ?? $defaultType;
        $resources = collect();
        if ($type !== 'hall') { $resources = $resources->concat(Computer::with('hall')->get()); }
        if ($type !== 'computer') { $resources = $resources->concat(Hall::all()); }
        $resources = $resources->filter(fn ($r) => !isset($data['vip']) || (int) $r->is_vip === (int) $data['vip']);
        $items = $resources->map(fn ($r) => ['resource' => $r, 'type' => $r instanceof Computer ? 'computer' : 'hall']
            + $this->availability->calculateAvailability($r, $start->utc(), $end->utc()));
        if (isset($data['state'])) {
            $items = $items->filter(fn ($r) => $r['operational'] === ($data['state'] === 'operational'));
        }
        if (isset($data['available'])) { $items = $items->filter(fn ($r) => $r['available']); }
        $items = $items->sortBy(fn ($r) => match ($data['sort'] ?? 'name') {
            'price_asc' => $r['resource']->hourly_rate, 'price_desc' => -$r['resource']->hourly_rate,
            'free' => -$r['free'], 'next' => $r['next'] ?? PHP_INT_MAX, default => $r['resource']->name,
        })->values();
        $page = LengthAwarePaginator::resolveCurrentPage();
        $catalog = new LengthAwarePaginator($items->forPage($page, 10), $items->count(), 10, $page,
            ['path' => $request->url(), 'query' => $request->query()]);
        return view('computers.index', compact('catalog', 'type', 'start', 'end'));
    }
}
