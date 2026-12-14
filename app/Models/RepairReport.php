<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['computer_id', 'description'])]
class RepairReport extends Model
{
    public const STATUSES = [
        'new' => 'Новая',
        'seen' => 'Мастер уведомлён',
        'repairing' => 'В ремонте',
        'resolved' => 'Исправлено',
    ];

    public const NEXT = [
        'new' => 'seen',
        'seen' => 'repairing',
        'repairing' => 'resolved',
    ];

    protected $attributes = ['status' => 'new'];

    public function computer(): BelongsTo
    {
        return $this->belongsTo(Computer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
