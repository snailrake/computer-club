<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Computer;
use App\Models\Hall;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $accounts = [
            ['name' => 'Администратор', 'email' => 'admin@club.test', 'role' => UserRole::Admin],
            ['name' => 'Менеджер', 'email' => 'manager@club.test', 'role' => UserRole::Manager],
            ['name' => 'Алексей', 'email' => 'client@club.test', 'role' => UserRole::Client],
            ['name' => 'Мария', 'email' => 'second@club.test', 'role' => UserRole::Client],
        ];

        foreach ($accounts as $account) {
            $user = User::query()->firstOrNew(['email' => $account['email']]);

            if (! $user->exists) {
                $user->forceFill([...$account, 'password' => '123'])->save();
            }
        }

        $standard = Hall::firstOrCreate(['name' => 'Arena'], ['description' => 'Командная зона для компаний и турниров.', 'capacity' => 6, 'hourly_rate' => 900, 'is_active' => true, 'is_vip' => false]);
        $vip = Hall::firstOrCreate(['name' => 'VIP Lounge'], ['description' => 'Приватный зал с мощным оборудованием.', 'capacity' => 4, 'hourly_rate' => 1600, 'is_active' => true, 'is_vip' => true]);
        foreach ([
            ['name' => 'PC-01', 'description' => 'Intel Core i5 · GeForce RTX 4060 · 16 ГБ RAM', 'is_active' => true],
            ['name' => 'PC-02', 'description' => 'AMD Ryzen 5 · GeForce RTX 4070 · 32 ГБ RAM', 'is_active' => true],
            ['name' => 'PC-03', 'description' => 'Техническое обслуживание. Временно не принимает новые брони.', 'is_active' => false],
            ['name' => 'Arena-01', 'description' => 'Ryzen 5 · RTX 4060 · 165 Гц', 'is_active' => true, 'hall_id' => $standard->id, 'hourly_rate' => 150],
            ['name' => 'Arena-02', 'description' => 'Ryzen 5 · RTX 4060 · 165 Гц', 'is_active' => true, 'hall_id' => $standard->id, 'hourly_rate' => 150],
            ['name' => 'VIP-01', 'description' => 'Ryzen 7 · RTX 4080 · 240 Гц', 'is_active' => true, 'is_vip' => true, 'hall_id' => $vip->id, 'hourly_rate' => 300],
            ['name' => 'VIP-02', 'description' => 'Core i7 · RTX 4080 · 240 Гц', 'is_active' => true, 'is_vip' => true, 'hall_id' => $vip->id, 'hourly_rate' => 300],
        ] as $computer) {
            Computer::query()->firstOrCreate(['name' => $computer['name']], $computer);
        }
    }
}
