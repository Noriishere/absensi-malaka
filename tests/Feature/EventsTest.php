<?php

use App\Enums\EventStatus;
use App\Models\Division;
use App\Models\Event;
use App\Models\Period;
use App\Models\User;
use Livewire\Volt\Volt;

test('regular members cannot access events management', function () {
    $member = User::factory()->create();

    $this->actingAs($member)
        ->get(route('events.index'))
        ->assertForbidden();
});

test('bph can create an event in the active period with generated secret', function () {
    $period = Period::factory()->active()->create(['name' => '2026/2027']);
    $division = Division::factory()->create(['name' => 'Kaderisasi']);
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    Volt::test('pages.events.index')
        ->call('openCreate')
        ->set('name', 'Kumpulan Rutin')
        ->set('location', 'Gedung D Ruang 302')
        ->set('division_id', (string) $division->id)
        ->set('check_in_opens_at', '2026-12-25T13:00')
        ->set('check_in_closes_at', '2026-12-25T15:00')
        ->set('late_after', '2026-12-25T13:15')
        ->call('save')
        ->assertHasNoErrors();

    $event = Event::query()->where('name', 'Kumpulan Rutin')->first();

    expect($event)->not->toBeNull()
        ->and($event->period_id)->toBe($period->id)
        ->and($event->division_id)->toBe($division->id)
        ->and($event->created_by)->toBe($admin->id)
        ->and($event->public_id)->not->toBeEmpty()
        ->and($event->code_secret)->not->toBeEmpty();
});

test('event check-in window validation rejects invalid times', function () {
    Period::factory()->active()->create();
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    Volt::test('pages.events.index')
        ->call('openCreate')
        ->set('name', 'Rapat')
        ->set('location', 'Sekretariat')
        ->set('check_in_opens_at', '2026-12-25T15:00')
        ->set('check_in_closes_at', '2026-12-25T14:00')
        ->call('save')
        ->assertHasErrors(['check_in_closes_at' => 'after']);

    Volt::test('pages.events.index')
        ->call('openCreate')
        ->set('name', 'Rapat')
        ->set('location', 'Sekretariat')
        ->set('check_in_opens_at', '2026-12-25T13:00')
        ->set('check_in_closes_at', '2026-12-25T15:00')
        ->set('late_after', '2026-12-25T16:00')
        ->call('save')
        ->assertHasErrors(['late_after' => 'before_or_equal']);
});

test('bph can open and close check-in early and archive an event', function () {
    $period = Period::factory()->active()->create();
    $event = Event::factory()->for($period)->create([
        'check_in_opens_at' => now()->addHours(2),
        'check_in_closes_at' => now()->addHours(4),
    ]);

    expect($event->status())->toBe(EventStatus::Upcoming);

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    Volt::test('pages.events.index')
        ->call('openCheckInNow', $event->id);

    expect($event->refresh()->status())->toBe(EventStatus::Open);

    Volt::test('pages.events.index')
        ->call('closeCheckInNow', $event->id);

    expect($event->refresh()->status())->toBe(EventStatus::Closed);

    Volt::test('pages.events.index')
        ->call('toggleArchive', $event->id);

    expect($event->refresh()->isArchived())->toBeTrue();
});
