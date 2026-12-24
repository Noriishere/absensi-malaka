<?php

use App\Models\Division;
use App\Models\User;
use Livewire\Volt\Volt;

test('regular members cannot access divisions management', function () {
    $member = User::factory()->create();

    $this->actingAs($member)
        ->get(route('divisions.index'))
        ->assertForbidden();
});

test('bph can create, update, and delete divisions', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $this->get(route('divisions.index'))
        ->assertOk()
        ->assertSeeVolt('pages.divisions.index');

    Volt::test('pages.divisions.index')
        ->call('openCreate')
        ->set('name', 'Humas')
        ->call('save')
        ->assertHasNoErrors();

    $division = Division::query()->where('name', 'Humas')->first();
    expect($division)->not->toBeNull();

    Volt::test('pages.divisions.index')
        ->call('openEdit', $division->id)
        ->set('name', 'Hubungan Masyarakat')
        ->call('save')
        ->assertHasNoErrors();

    expect($division->refresh()->name)->toBe('Hubungan Masyarakat');

    $member = User::factory()->for($division)->create();

    Volt::test('pages.divisions.index')
        ->call('confirmDelete', $division->id)
        ->call('delete');

    expect(Division::query()->find($division->id))->toBeNull()
        ->and($member->refresh()->division_id)->toBeNull();
});

test('division name must be unique', function () {
    Division::factory()->create(['name' => 'Kaderisasi']);
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    Volt::test('pages.divisions.index')
        ->call('openCreate')
        ->set('name', 'Kaderisasi')
        ->call('save')
        ->assertHasErrors(['name' => 'unique']);
});
