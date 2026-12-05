<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'is_active', 'is_vip', 'hourly_rate', 'capacity'])]
class Hall extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_vip' => 'boolean', 'hourly_rate' => 'integer', 'capacity' => 'integer'];
    }

    public function computers(): HasMany
    {
        return $this->hasMany(Computer::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
