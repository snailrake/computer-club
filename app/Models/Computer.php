<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'is_active', 'is_vip', 'hourly_rate', 'hall_id'])]
class Computer extends Model
{
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class);
    }

    public function repairReports(): HasMany
    {
        return $this->hasMany(RepairReport::class);
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_vip' => 'boolean', 'hourly_rate' => 'integer'];
    }
}
