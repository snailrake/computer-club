<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Computer;
use App\Models\Hall;
use App\Models\RepairReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClubExpansionTest extends TestCase
{
    use RefreshDatabase;

    private function period(string $start = '10:00', string $end = '12:00'): array
    {
        $day = now(config('app.club_timezone'))->addDay()->format('Y-m-d');
        return ['starts_at' => $day.'T'.$start, 'ends_at' => $day.'T'.$end];
    }

    public function test_registration_forces_client_role_and_normalizes_email(): void
    {
        $data = ['name' => 'Новый клиент', 'email' => 'NEW@club.test', 'password' => 'SafePass123', 'password_confirmation' => 'SafePass123'];
        $this->postJson('/register', $data + ['role' => 'admin'])->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->post('/register', $data)->assertRedirect('/computers');
        $user = User::where('email', 'new@club.test')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(UserRole::Client, $user->role);
        $this->post('/logout')->assertRedirect();
        $this->postJson('/register', $data)->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_only_admin_can_assign_manager_and_cannot_create_admin(): void
    {
        $client = User::factory()->create();
        $manager = User::factory()->create(['role' => UserRole::Manager]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $url = route('users.update', $client);
        $this->actingAs($client)->patch($url, ['role' => 'manager'])->assertForbidden();
        $this->actingAs($manager)->get('/users')->assertForbidden();
        $this->patch($url, ['role' => 'manager'])->assertForbidden();
        $this->actingAs($admin)->get('/users')->assertOk();
        $this->patchJson($url, ['role' => 'admin'])->assertUnprocessable();
        $this->patch($url, ['role' => 'manager'])->assertRedirect();
        $this->assertSame(UserRole::Manager, $client->fresh()->role);
        $this->patch($url, ['role' => 'client'])->assertRedirect();
        $this->assertSame(UserRole::Client, $client->fresh()->role);
        $this->patch(route('users.update', $admin), ['role' => 'client'])->assertForbidden();
    }

    public function test_manager_reviews_and_editing_resets_approval(): void
    {
        $client = User::factory()->create();
        $manager = User::factory()->create(['role' => UserRole::Manager]);
        $pc = Computer::create(['name' => 'VIP-TEST', 'is_active' => true, 'is_vip' => true]);
        $period = $this->period() + ['computer_id' => $pc->id];
        $this->actingAs($client)->postJson('/bookings', $period + ['status' => 'confirmed'])->assertUnprocessable();
        $this->post('/bookings', $period)->assertRedirect();
        $booking = Booking::sole();
        $this->assertSame('pending', $booking->status);
        $url = route('bookings.review', $booking);
        $this->patch($url, ['status' => 'confirmed'])->assertForbidden();
        $this->actingAs($manager)->get('/bookings?status=pending')->assertOk()->assertSee('VIP-TEST');
        $this->patch($url, ['status' => 'confirmed', 'review_note' => 'Готово'])->assertRedirect();
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertSame($manager->id, $booking->fresh()->reviewed_by);
        $this->patchJson($url, ['status' => 'rejected'])->assertUnprocessable();
        $this->actingAs($client)->patch(route('bookings.update', $booking), $period)->assertRedirect();
        $this->assertSame('pending', $booking->fresh()->status);
        $this->assertNull($booking->fresh()->reviewed_by);
        $this->actingAs($manager)->patch($url, ['status' => 'rejected'])->assertRedirect();
        $this->actingAs($client)->post('/bookings', $period)->assertRedirect();
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_hall_and_member_computer_block_each_other(): void
    {
        $hall = Hall::create(['name' => 'VIP Hall', 'is_active' => true, 'is_vip' => true]);
        $pc = Computer::create(['name' => 'VIP PC', 'is_active' => true, 'hall_id' => $hall->id]);
        $this->actingAs(User::factory()->create());
        $this->post('/bookings', $this->period() + ['resource' => 'hall:'.$hall->id])->assertRedirect();
        $booking = Booking::sole();
        $this->assertNull($booking->computer_id);
        $this->assertSame($hall->id, $booking->hall_id);
        $this->get(route('bookings.show', $booking))->assertOk()->assertSee('VIP Hall');
        $this->postJson('/bookings', $this->period() + ['computer_id' => $pc->id])->assertUnprocessable()->assertJsonValidationErrors('starts_at');
        $this->delete(route('bookings.destroy', $booking))->assertRedirect();
        $this->post('/bookings', $this->period() + ['computer_id' => $pc->id])->assertRedirect();
        $this->postJson('/bookings', $this->period() + ['hall_id' => $hall->id])->assertUnprocessable()->assertJsonValidationErrors('starts_at');
        $this->post('/bookings', $this->period('12:00', '13:00') + ['hall_id' => $hall->id])->assertRedirect();
        $this->postJson('/bookings', $this->period() + ['hall_id' => $hall->id, 'computer_id' => $pc->id])->assertUnprocessable();
    }

    public function test_repairs_are_private_and_repairing_blocks_bookings_until_resolved(): void
    {
        $client = User::factory()->create();
        $other = User::factory()->create();
        $manager = User::factory()->create(['role' => UserRole::Manager]);
        $hall = Hall::create(['name' => 'Arena', 'is_active' => true]);
        $pc = Computer::create(['name' => 'Broken PC', 'is_active' => true, 'hall_id' => $hall->id]);
        $booking = new Booking(['computer_id' => $pc->id, 'starts_at' => now()->subHour(), 'ends_at' => now()->subMinute()]);
        $booking->forceFill(['status' => 'confirmed']);
        $client->bookings()->save($booking);
        $this->actingAs($client)->post('/repairs', ['computer_id' => $pc->id, 'description' => 'Keyboard broken'])->assertRedirect();
        $report = RepairReport::sole();
        $url = route('repairs.update', $report);
        $this->get('/repairs')->assertOk()->assertSee('Keyboard broken');
        $this->actingAs($other)->get('/repairs')->assertOk()->assertDontSee('Keyboard broken');
        $this->patch($url, ['status' => 'seen'])->assertForbidden();
        $this->actingAs($manager)->get('/repairs')->assertOk()->assertSee('Keyboard broken');
        $this->patchJson($url, ['status' => 'resolved'])->assertUnprocessable();
        $this->patch($url, ['status' => 'seen'])->assertRedirect();
        $this->patch($url, ['status' => 'repairing'])->assertRedirect();
        $this->actingAs($client)->postJson('/bookings', $this->period() + ['computer_id' => $pc->id])->assertUnprocessable();
        $this->postJson('/bookings', $this->period() + ['hall_id' => $hall->id])->assertUnprocessable();
        $this->actingAs($manager)->patch($url, ['status' => 'resolved'])->assertRedirect();
        $this->assertSame('resolved', $report->fresh()->status);
        $this->actingAs($client)->post('/bookings', $this->period() + ['computer_id' => $pc->id])->assertRedirect();
    }

    public function test_catalog_filters_and_free_time_sorting(): void
    {
        $hall = Hall::create(['name' => 'VIP-Lounge', 'is_active' => true, 'is_vip' => true]);
        $busy = Computer::create(['name' => 'AAA Busy', 'is_active' => true]);
        Computer::create(['name' => 'ZZZ Free', 'is_active' => true]);
        $this->actingAs(User::factory()->create())->post('/bookings', $this->period() + ['computer_id' => $busy->id])->assertRedirect();
        $this->get('/computers?type=hall&vip=1')->assertOk()->assertSee($hall->name)->assertDontSee('AAA Busy');
        $this->get('/computers?'.http_build_query($this->period() + ['type' => 'computer', 'available' => '1']))
            ->assertOk()->assertSee('ZZZ Free')->assertDontSee('AAA Busy');
        $this->get('/computers?'.http_build_query($this->period() + ['type' => 'computer', 'sort' => 'free']))
            ->assertOk()->assertSeeInOrder(['ZZZ Free', 'AAA Busy']);
    }

    public function test_admin_manages_halls_and_manager_cannot(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Manager]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $data = ['name' => 'Test Hall', 'capacity' => 6, 'hourly_rate' => 1500, 'is_active' => 1, 'is_vip' => 1];
        $this->actingAs($manager)->post('/halls', $data)->assertForbidden();
        $this->actingAs($admin)->get('/halls/create')->assertOk();
        $this->post('/halls', $data)->assertRedirect();
        $hall = Hall::sole();
        $this->get(route('halls.show', $hall))->assertOk()->assertSee('Test Hall');
        $this->get(route('halls.edit', $hall))->assertOk();
        $this->patch(route('halls.update', $hall), array_replace($data, ['capacity' => 8]))->assertRedirect();
        $this->assertSame(8, $hall->fresh()->capacity);
        $this->delete(route('halls.destroy', $hall))->assertRedirect();
        $this->assertModelMissing($hall);
    }
}
