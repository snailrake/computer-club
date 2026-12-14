<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Computer;
use App\Models\Hall;
use App\Models\RepairReport;
use App\Models\User;
use App\Services\Availability;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClubExpansionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-02 08:00:00', 'UTC'));
    }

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
        $this->assertDatabaseCount('bookings', 0);
        $this->post('/bookings', $period)->assertRedirect();
        $booking = Booking::sole();
        $this->assertSame('pending', $booking->status);
        $url = route('bookings.review', $booking);
        $this->patch($url, ['status' => 'confirmed'])->assertForbidden();
        $this->assertSame($booking->getAttributes(), $booking->fresh()->getAttributes());

        $this->actingAs($manager)->get('/bookings?status=pending')->assertOk()->assertSee('VIP-TEST');
        $this->patch($url, ['status' => 'confirmed', 'review_note' => 'Готово'])->assertRedirect();
        $booking->refresh();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame($manager->id, $booking->reviewed_by);
        $this->assertSame('Готово', $booking->review_note);
        $this->assertTrue($booking->reviewed_at->equalTo(CarbonImmutable::now('UTC')));

        $this->patchJson($url, ['status' => 'rejected'])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertSame($booking->getAttributes(), $booking->fresh()->getAttributes());

        $this->actingAs($client)->patch(route('bookings.update', $booking), $period)->assertRedirect();
        $booking->refresh();
        $this->assertSame('pending', $booking->status);
        $this->assertNull($booking->reviewed_by);
        $this->assertNull($booking->reviewed_at);
        $this->assertNull($booking->review_note);

        $this->actingAs($manager)->patch($url, ['status' => 'rejected'])->assertRedirect();
        $this->actingAs($client)->post('/bookings', $period)->assertRedirect();
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_booking_cannot_be_confirmed_when_computer_becomes_unavailable(): void
    {
        $computer = Computer::create(['name' => 'PC-01', 'is_active' => true]);
        $manager = User::factory()->create(['role' => UserRole::Manager]);
        $this->actingAs(User::factory()->create())
            ->post('/bookings', $this->period() + ['computer_id' => $computer->id])->assertRedirect();
        $booking = Booking::sole();
        $computer->update(['is_active' => false]);

        $this->actingAs($manager)->patchJson(route('bookings.review', $booking), [
            'status' => 'confirmed',
            'review_note' => 'Готово',
        ])->assertUnprocessable()->assertJsonValidationErrors('computer_id');

        $this->assertSame('pending', $booking->status);
        $this->assertSame($booking->getAttributes(), Booking::sole()->getAttributes());
    }

    public function test_hall_availability_merges_overlapping_computer_bookings(): void
    {
        $hall = Hall::create(['name' => 'Arena', 'is_active' => true]);
        $first = Computer::create(['name' => 'PC-01', 'hall_id' => $hall->id]);
        $second = Computer::create(['name' => 'PC-02', 'hall_id' => $hall->id]);
        $this->actingAs(User::factory()->create());

        $this->postJson('/bookings', $this->period('10:00', '13:00') + ['computer_id' => $first->id])->assertRedirect();
        $this->postJson('/bookings', $this->period('12:00', '14:00') + ['computer_id' => $second->id])->assertRedirect();
        $this->postJson('/bookings', $this->period('16:00', '17:00') + ['computer_id' => $first->id])->assertRedirect();

        $availability = app(Availability::class);
        $start = CarbonImmutable::parse('2026-12-03 10:00', 'Europe/Saratov')->utc();
        $metrics = $availability->calculateAvailability($hall, $start, $start->addHours(8));

        $this->assertTrue($metrics['operational']);
        $this->assertFalse($metrics['available']);
        $this->assertSame(10800, $metrics['free']);
        $this->assertSame($start->addHours(4)->timestamp, $metrics['next']);

        $fullyBooked = $availability->calculateAvailability($hall, $start, $start->addHours(4));
        $this->assertFalse($fullyBooked['available']);
        $this->assertSame(0, $fullyBooked['free']);
        $this->assertNull($fullyBooked['next']);
    }

    public function test_inactive_computer_blocks_hall_but_not_other_computers(): void
    {
        $hall = Hall::create(['name' => 'Arena', 'is_active' => true]);
        $inactiveComputer = Computer::create(['name' => 'PC-01', 'hall_id' => $hall->id, 'is_active' => false]);
        $activeComputer = Computer::create(['name' => 'PC-02', 'hall_id' => $hall->id, 'is_active' => true]);
        $availability = app(Availability::class);

        $this->assertFalse($availability->isOperational($inactiveComputer));
        $this->assertTrue($availability->isOperational($activeComputer));
        $this->assertFalse($availability->isOperational($hall));

        $hall->update(['is_active' => false]);
        $this->assertFalse($availability->isOperational($activeComputer->fresh()));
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

    public function test_only_the_last_repair_releases_a_computer_unless_manually_disabled(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Manager]);
        $this->actingAs($manager);
        $availability = app(Availability::class);

        foreach (['PC-01' => true, 'PC-02' => false] as $name => $isActive) {
            $computer = Computer::create(['name' => $name, 'is_active' => true]);
            $repairs = [];

            foreach (['Монитор', 'Клавиатура'] as $description) {
                $report = new RepairReport(['description' => $description]);
                $report->user_id = $manager->id;
                $report->status = 'repairing';
                $computer->repairReports()->save($report);
                $repairs[] = $report;
            }

            if (!$isActive) {
                $computer->update(['is_active' => false]);
            }

            $this->patchJson(route('repairs.update', $repairs[0]), ['status' => 'resolved'])->assertRedirect();
            $this->assertSame('resolved', $repairs[0]->fresh()->status);
            $this->assertSame('repairing', $repairs[1]->fresh()->status);
            $this->assertFalse($availability->isOperational($computer->fresh()));

            $this->patchJson(route('repairs.update', $repairs[1]), ['status' => 'resolved'])->assertRedirect();
            $this->assertSame('resolved', $repairs[1]->fresh()->status);
            $computer->refresh();
            $this->assertSame($isActive, $computer->is_active);
            $this->assertSame($isActive, $availability->isOperational($computer));
        }
    }

    public function test_catalog_filters_and_free_time_sorting(): void
    {
        $hall = Hall::create(['name' => 'VIP-Lounge', 'is_active' => true, 'is_vip' => true]);
        $busy = Computer::create(['name' => 'AAA Busy', 'is_active' => true]);
        Computer::create(['name' => 'ZZZ Free', 'is_active' => true]);
        $this->actingAs(User::factory()->create())->post('/bookings', $this->period() + ['computer_id' => $busy->id])->assertRedirect();
        $this->get('/computers?type=hall&vip=1')->assertOk()->assertSee($hall->name)->assertDontSee('AAA Busy');
        $this->get('/computers?vip=0')->assertOk()->assertSee('AAA Busy')->assertSee('ZZZ Free')->assertDontSee($hall->name);
        $this->get('/computers?'.http_build_query($this->period() + ['type' => 'computer', 'available' => '1']))
            ->assertOk()->assertSee('ZZZ Free')->assertDontSee('AAA Busy');
        $this->get('/computers?'.http_build_query($this->period() + ['type' => 'computer', 'sort' => 'free']))
            ->assertOk()->assertSeeInOrder(['ZZZ Free', 'AAA Busy']);
    }

    public function test_catalog_sorts_by_first_free_time_with_fully_booked_computers_last(): void
    {
        $fullyBooked = Computer::create(['name' => 'A Full']);
        $freeLater = Computer::create(['name' => 'B Later']);
        $freeNow = Computer::create(['name' => 'C Now']);
        $this->actingAs(User::factory()->create());

        $this->postJson('/bookings', $this->period() + ['computer_id' => $fullyBooked->id])->assertRedirect();
        $this->postJson('/bookings', $this->period('10:00', '10:30') + ['computer_id' => $freeLater->id])->assertRedirect();
        $this->postJson('/bookings', $this->period('10:15', '12:00') + ['computer_id' => $freeNow->id])->assertRedirect();

        $this->get(route('computers.index', $this->period() + ['sort' => 'next']))
            ->assertOk()->assertSeeInOrder([$freeNow->name, $freeLater->name, $fullyBooked->name]);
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
