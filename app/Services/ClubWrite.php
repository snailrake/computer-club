<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ClubWrite
{
    public static function run(callable $action): mixed
    {
        return DB::transaction(function () use ($action) {
            // берем блокировку записи до проверки доступности
            DB::table('club_write_lock')->where('id', 1)->increment('revision');

            return $action();
        }, 3);
    }
}
