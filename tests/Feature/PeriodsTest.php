<?php

use App\Models\Event;
use App\Models\Period;
use App\Models\User;
use Livewire\Volt\Volt;

test('regular members and bph cannot access periods management', function (string $state) {
    $user = $state === 'admin'
        ? User::factory()->admin()->create()
        : User::factory()->create();

    $this->actingAs($user)
        ->get(route('periods.index'))
        ->assertForbidden();
})->with(['user', 'admin']);

test('super admin can create periods and only one stays active', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $this->actingAs($superAdmin);

    $first = Period::factory()->active()->create(['name' => '2025/2026']);

    Volt::test('pages.periods.index')
        ->call('openCreate')
        ->set('name', '2026/2027')
        ->set('starts_on', '2026-09-01')
        ->set('ends_on', '2027-08-31')
        ->set('is_active', true)
        ->call('save')
        ->assertHasNoErrors();

    $second = Period::query()->where('name', '2026/2027')->first();

    expect($second)->not->toBeNull()
        ->and($second->is_active)->toBeTrue()
        ->and($first->refresh()->is_active)->toBeFalse();

    Volt::test('pages.periods.index')
        ->call('activate', $first->id);

    expect($first->refresh()->is_active)->toBeTrue()
        ->and($second->refresh()->is_active)->toBeFalse();
});

test('period end date must not be before start date', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $this->actingAs($superAdmin);

    Volt::test('pages.periods.index')
        ->call('openCreate')
        ->set('name', '2026/2027')
        ->set('starts_on', '2026-09-01')
        ->set('ends_on', '2026-08-01')
        ->call('save')
        ->assertHasErrors(['ends_on' => 'after_or_equal']);
});

test('period with events cannot be deleted', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $this->actingAs($superAdmin);

    $period = Period::factory()->active()->create();
    Event::factory()->for($period)->create();

    Volt::test('pages.periods.index')
        ->call('confirmDelete', $period->id);

    expect(Period::query()->find($period->id))->not->toBeNull();
});
