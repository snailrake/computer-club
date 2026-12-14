<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Computer;
use App\Models\Hall;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComputerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_complete_computer_crud(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get('/computers/create')->assertOk();
        $this->post('/computers', ['name' => 'PC-TEST', 'description' => 'Description', 'is_active' => 1])->assertRedirect();

        $computer = Computer::query()->sole();
        $this->get('/computers')->assertOk()->assertSee('PC-TEST');
        $this->get(route('computers.show', $computer))->assertOk()->assertSee('Description');
        $this->get(route('computers.edit', $computer))->assertOk();
        $this->patch(route('computers.update', $computer), ['name' => 'PC-UPDATED', 'description' => 'Updated', 'is_active' => 0])
            ->assertRedirect(route('computers.show', $computer));
        $this->assertDatabaseHas('computers', ['id' => $computer->id, 'name' => 'PC-UPDATED', 'is_active' => 0]);
        $this->delete(route('computers.destroy', $computer))->assertRedirect('/computers');
        $this->assertModelMissing($computer);
    }

    public function test_computer_can_be_detached_by_sending_a_null_hall_id(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $hall = Hall::create(['name' => 'Arena']);
        $computer = Computer::create(['name' => 'PC-01', 'hall_id' => $hall->id]);
        $data = ['name' => $computer->name, 'is_active' => 1];
        $url = route('computers.update', $computer);

        $this->patchJson($url, $data)->assertRedirect(route('computers.show', $computer));
        $this->assertSame($hall->id, $computer->fresh()->hall_id);

        $this->patchJson($url, $data + ['hall_id' => null])->assertRedirect(route('computers.show', $computer));
        $this->assertNull($computer->fresh()->hall_id);
    }

    public function test_computer_cannot_be_moved_from_or_to_a_booked_hall(): void
    {
        $now = CarbonImmutable::parse('2026-12-02 08:00:00', 'UTC');
        $this->travelTo($now);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        $bookedHall = Hall::create(['name' => 'Arena']);
        $freeHall = Hall::create(['name' => 'Lounge']);
        $inside = Computer::create(['name' => 'PC-01', 'hall_id' => $bookedHall->id]);
        $outside = Computer::create(['name' => 'PC-02', 'hall_id' => $freeHall->id]);
        $booking = User::factory()->create()->bookings()->create([
            'hall_id' => $bookedHall->id,
            'starts_at' => $now->addDay(),
            'ends_at' => $now->addDay()->addHour(),
        ]);

        $this->patchJson(route('computers.update', $inside), [
            'name' => $inside->name,
            'is_active' => 1,
            'hall_id' => $freeHall->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('hall_id');
        $this->assertSame($bookedHall->id, $inside->fresh()->hall_id);

        $this->patchJson(route('computers.update', $outside), [
            'name' => $outside->name,
            'is_active' => 1,
            'hall_id' => $bookedHall->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('hall_id');
        $this->assertSame($freeHall->id, $outside->fresh()->hall_id);
        $this->assertSame($bookedHall->id, $booking->fresh()->hall_id);
    }

    public function test_client_can_read_but_cannot_manage_computers(): void
    {
        $computer = Computer::query()->create(['name' => 'PC-01', 'is_active' => true]);
        $this->actingAs(User::factory()->create());
        $this->get('/computers')->assertOk()->assertDontSee('Добавить компьютер');
        $this->get(route('computers.show', $computer))->assertOk();
        $this->get('/computers/create')->assertForbidden();
        $this->post('/computers', ['name' => 'PC-02', 'is_active' => 1])->assertForbidden();
        $this->get(route('computers.edit', $computer))->assertForbidden();
        $this->patch(route('computers.update', $computer), ['name' => 'Changed', 'is_active' => 0])->assertForbidden();
        $this->delete(route('computers.destroy', $computer))->assertForbidden();
        $this->assertDatabaseHas('computers', ['id' => $computer->id, 'name' => 'PC-01', 'is_active' => 1]);
    }

    public function test_computer_validation_and_unique_name(): void
    {
        $computer = Computer::query()->create(['name' => 'PC-01', 'is_active' => true]);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->postJson('/computers', ['name' => 'PC-01', 'is_active' => 1])->assertJsonValidationErrors('name');
        $this->postJson('/computers', ['name' => str_repeat('a', 81), 'is_active' => 'invalid'])->assertJsonValidationErrors(['name', 'is_active']);
        $this->patch(route('computers.update', $computer), ['name' => 'PC-01', 'is_active' => 1])->assertRedirect();
        $this->assertDatabaseCount('computers', 1);
    }

    public function test_a_computer_with_bookings_cannot_be_deleted(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin]);
        $computer = Computer::query()->create(['name' => 'PC-01', 'is_active' => true]);
        $booking = new Booking(['computer_id' => $computer->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour()]);
        $user->bookings()->save($booking);

        $this->actingAs($user)->from(route('computers.show', $computer))->delete(route('computers.destroy', $computer))
            ->assertRedirect(route('computers.show', $computer))->assertSessionHasErrors('computer');
        $this->assertModelExists($computer);
        $this->assertModelExists($booking);
    }

    public function test_missing_computer_has_a_readable_404_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/computers/99999')->assertNotFound()->assertSee('Страница не найдена');
    }

    public function test_catalog_pagination_preserves_filters_and_sorting(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 08:00:00', 'UTC'));
        Computer::create(['name' => 'Standard', 'is_vip' => false, 'hourly_rate' => 900]);
        Hall::create(['name' => 'VIP Hall', 'is_vip' => true, 'hourly_rate' => 950]);

        for ($number = 1; $number <= 11; $number++) {
            Computer::create([
                'name' => sprintf('VIP-%02d', $number),
                'is_vip' => true,
                'hourly_rate' => 100 + $number,
            ]);
        }

        $filters = ['type' => 'computer', 'vip' => '1', 'sort' => 'price_desc'];
        $response = $this->get(route('computers.index', $filters))->assertOk();
        $catalog = $response->viewData('catalog');

        $this->assertSame(11, $catalog->total());
        $this->assertSame(10, $catalog->count());
        $this->assertSame(2, $catalog->lastPage());
        $response->assertSeeInOrder(['VIP-11', 'VIP-10', 'VIP-02'])
            ->assertDontSee('VIP-01')->assertDontSee('Standard')->assertDontSee('VIP Hall');

        $nextPage = $catalog->nextPageUrl();
        $response->assertSee($nextPage);
        parse_str(parse_url($nextPage, PHP_URL_QUERY), $query);
        $this->assertEquals($filters + ['page' => '2'], $query);

        $this->get($nextPage)->assertOk()->assertSee('VIP-01')->assertDontSee('VIP-02')->assertDontSee('VIP-11');
    }

    public function test_catalog_paginates_and_inactive_computers_cannot_be_booked(): void
    {
        for ($number = 1; $number <= 11; $number++) {
            Computer::query()->create(['name' => sprintf('PC-%02d', $number), 'is_active' => $number !== 11]);
        }

        $this->actingAs(User::factory()->create());
        $this->get('/computers')->assertOk()->assertSee('Страница 1 из 2')->assertDontSee('PC-11');
        $this->get('/computers?page=2')->assertOk()->assertSee('PC-11');
        $computer = Computer::query()->where('name', 'PC-11')->firstOrFail();
        $this->get(route('computers.show', $computer))->assertOk()->assertDontSee('Забронировать компьютер');
    }
}
