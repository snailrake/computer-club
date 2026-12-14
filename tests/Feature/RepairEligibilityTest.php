<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Computer;
use App\Models\Hall;
use App\Models\User;
use App\Services\RepairEligibility;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RepairEligibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $client;
    private Computer $pc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-02 12:00:00', 'UTC'));
        $this->client = User::factory()->create();
        $this->pc = Computer::create(['name' => 'PC-RENTED', 'is_active' => true]);
        $this->actingAs($this->client);
    }

    private function rental(User $user, array $resource, int $start, int $end, string $status = 'confirmed'): Booking
    {
        $booking = new Booking($resource + ['starts_at' => now()->addMinutes($start), 'ends_at' => now()->addMinutes($end)]);
        $booking->forceFill(['status' => $status]);
        $user->bookings()->save($booking);
        return $booking;
    }

    private function payload(Computer $pc): array
    {
        return ['computer_id' => $pc->id, 'description' => 'Не работает монитор'];
    }

    public function test_no_rental_shows_notice_and_blocks_direct_post(): void
    {
        $this->get('/computers')->assertOk()->assertSee('Мой ПК сломался');
        $this->get('/repairs/create')->assertOk()->assertSee(RepairEligibility::NO_RENTAL)->assertDontSee('name="computer_id"', false);
        $this->postJson('/repairs', $this->payload($this->pc))->assertUnprocessable()->assertJsonValidationErrors('computer_id');
        $this->assertDatabaseCount('repair_reports', 0);
    }

    public function test_single_active_pc_is_selected_automatically_and_other_pc_is_forbidden(): void
    {
        $other = Computer::create(['name' => 'PC-OTHER', 'is_active' => true]);
        $this->rental($this->client, ['computer_id' => $this->pc->id], 0, 60);
        $this->get('/repairs/create?computer='.$other->id)->assertOk()->assertSee($this->pc->name)
            ->assertDontSee($other->name)->assertSee('type="hidden" name="computer_id"', false);
        $this->postJson('/repairs', $this->payload($other))->assertUnprocessable()->assertJsonValidationErrors('computer_id');
        $this->post('/repairs', $this->payload($this->pc))->assertRedirect('/repairs');
        $this->assertDatabaseHas('repair_reports', ['user_id' => $this->client->id, 'computer_id' => $this->pc->id, 'status' => 'new']);
    }

    public function test_client_can_choose_between_multiple_rented_computers(): void
    {
        $secondComputer = Computer::create(['name' => 'PC-SECOND']);
        $otherComputer = Computer::create(['name' => 'PC-OTHER']);
        $this->rental($this->client, ['computer_id' => $this->pc->id], -20, 40);
        $this->rental($this->client, ['computer_id' => $secondComputer->id], -10, 50);

        $this->get('/repairs/create')->assertOk()
            ->assertSee('Выберите ПК')
            ->assertSee($this->pc->name)
            ->assertSee($secondComputer->name)
            ->assertDontSee($otherComputer->name);

        $this->postJson('/repairs', $this->payload($otherComputer))
            ->assertUnprocessable()->assertJsonValidationErrors('computer_id');
        $this->assertDatabaseCount('repair_reports', 0);

        $this->post('/repairs', $this->payload($secondComputer))->assertRedirect('/repairs');
        $this->assertDatabaseHas('repair_reports', [
            'computer_id' => $secondComputer->id,
            'user_id' => $this->client->id,
            'status' => 'new',
        ]);
    }

    public function test_exact_ten_minute_boundary_and_expired_form_submission(): void
    {
        $this->rental($this->client, ['computer_id' => $this->pc->id], -70, -10);
        $this->get('/repairs/create')->assertOk()->assertSee($this->pc->name);
        $this->post('/repairs', $this->payload($this->pc))->assertRedirect('/repairs');
        $this->travel(1)->seconds();
        $this->postJson('/repairs', $this->payload($this->pc))->assertUnprocessable()->assertJsonValidationErrors('computer_id');
        $this->get('/repairs/create')->assertOk()->assertSee(RepairEligibility::NO_RENTAL);
        $this->assertDatabaseCount('repair_reports', 1);
    }

    public function test_future_pending_rejected_and_other_users_rentals_do_not_qualify(): void
    {
        $this->rental($this->client, ['computer_id' => $this->pc->id], 1, 60);
        $this->rental($this->client, ['computer_id' => $this->pc->id], -30, 60, 'pending');
        $this->rental($this->client, ['computer_id' => $this->pc->id], -30, 60, 'rejected');
        $this->rental(User::factory()->create(), ['computer_id' => $this->pc->id], -30, 60);
        $this->get('/repairs/create')->assertOk()->assertSee(RepairEligibility::NO_RENTAL);
        $this->postJson('/repairs', $this->payload($this->pc))->assertUnprocessable()->assertJsonValidationErrors('computer_id');
        $this->assertDatabaseCount('repair_reports', 0);
    }

    public function test_hall_rental_only_allows_its_own_computers(): void
    {
        $hall = Hall::create(['name' => 'Hall A', 'is_active' => true]);
        $first = Computer::create(['name' => 'PC-A1', 'hall_id' => $hall->id, 'is_active' => true]);
        $second = Computer::create(['name' => 'PC-A2', 'hall_id' => $hall->id, 'is_active' => true]);
        $this->rental($this->client, ['hall_id' => $hall->id], -30, 20);
        $this->get('/repairs/create')->assertOk()->assertSee('Выберите ПК')->assertSee($first->name)->assertSee($second->name)->assertDontSee($this->pc->name);
        $this->postJson('/repairs', $this->payload($this->pc))->assertUnprocessable()->assertJsonValidationErrors('computer_id');
        $this->post('/repairs', $this->payload($second))->assertRedirect('/repairs');
        $this->assertDatabaseHas('repair_reports', ['computer_id' => $second->id, 'user_id' => $this->client->id]);
    }

    public function test_staff_can_still_report_any_pc_without_rental(): void
    {
        foreach ([UserRole::Manager, UserRole::Admin] as $role) {
            $staff = User::factory()->create(['role' => $role]);
            $this->actingAs($staff)->get('/repairs/create')->assertOk()->assertSee($this->pc->name);
            $this->post('/repairs', $this->payload($this->pc))->assertRedirect('/repairs');
        }
        $this->assertDatabaseCount('repair_reports', 2);
    }
}
