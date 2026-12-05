<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    // SQLite can only change the foreign_keys pragma outside a transaction.
    public $withinTransaction = false;

    public function up(): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'sqlite') {
            throw new RuntimeException('Расширение схемы рассчитано на SQLite.');
        }
        if ($connection->transactionLevel() !== 0) {
            throw new RuntimeException('Миграция должна выполняться вне внешней транзакции.');
        }
        $sql = file_get_contents(__DIR__.'/sql/expand_club_sqlite.sql');
        if ($sql === false) {
            throw new RuntimeException('Не удалось прочитать SQL миграции.');
        }
        $foreignKeys = (int) $connection->selectOne('PRAGMA foreign_keys')->foreign_keys;
        $connection->statement('PRAGMA foreign_keys = OFF');
        try {
            $connection->transaction(function () use ($connection, $sql): void {
                // PDO SQLite executes all statements, with an explicit transaction for atomicity.
                if (!$connection->unprepared($sql)) {
                    throw new RuntimeException('Не удалось обновить схему.');
                }
                if ($connection->select('PRAGMA foreign_key_check') !== []) {
                    throw new RuntimeException('Обнаружено нарушение внешних ключей.');
                }
            });
        } finally {
            $connection->statement('PRAGMA foreign_keys = '.($foreignKeys ? 'ON' : 'OFF'));
        }
    }

    public function down(): void
    {
        // Do not silently discard bookings, reports or manager roles on rollback.
        throw new RuntimeException('Откат расширения не поддерживается без потери данных. Восстановите резервную копию БД.');
    }
};
