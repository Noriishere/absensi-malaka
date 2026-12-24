<?php

use App\Enums\Role;
use App\Models\Division;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;

test('regular members cannot access members management', function () {
    $member = User::factory()->create();

    $this->actingAs($member)
        ->get(route('members.index'))
        ->assertForbidden();
});

test('bph can create, update, toggle active, and reset password for regular members', function () {
    $division = Division::factory()->create(['name' => 'Humas']);
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    Volt::test('pages.members.index')
        ->call('openCreate')
        ->set('nim', '2410631170001')
        ->set('name', 'Budi Santoso')
        ->set('entry_year', '2024')
        ->set('division_id', (string) $division->id)
        ->set('role', Role::SuperAdmin->value)
        ->call('save')
        ->assertHasNoErrors();

    $member = User::query()->where('nim', '2410631170001')->first();

    expect($member)->not->toBeNull()
        ->and($member->role)->toBe(Role::User)
        ->and($member->must_change_password)->toBeTrue()
        ->and(Hash::check('2410631170001', $member->password))->toBeTrue();

    Volt::test('pages.members.index')
        ->call('toggleActive', $member->id);

    expect($member->refresh()->is_active)->toBeFalse();

    Volt::test('pages.members.index')
        ->call('openResetPassword', $member->id)
        ->set('temporaryPassword', 'sementara123')
        ->call('confirmResetPassword')
        ->assertHasNoErrors();

    expect(Hash::check('sementara123', $member->refresh()->password))->toBeTrue()
        ->and($member->must_change_password)->toBeTrue();
});

test('bph cannot edit, deactivate, or reset password of super admin or another bph', function () {
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($admin);

    Volt::test('pages.members.index')
        ->call('openEdit', $superAdmin->id)
        ->assertForbidden();

    Volt::test('pages.members.index')
        ->call('toggleActive', $otherAdmin->id)
        ->assertForbidden();

    Volt::test('pages.members.index')
        ->call('openResetPassword', $superAdmin->id)
        ->assertForbidden();
});

test('super admin can promote a member to bph and cannot deactivate themselves', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $member = User::factory()->create();

    $this->actingAs($superAdmin);

    Volt::test('pages.members.index')
        ->call('openEdit', $member->id)
        ->set('role', Role::Admin->value)
        ->call('save')
        ->assertHasNoErrors();

    expect($member->refresh()->role)->toBe(Role::Admin);

    Volt::test('pages.members.index')
        ->call('toggleActive', $superAdmin->id)
        ->assertForbidden();
});

test('members list filters by search and division', function () {
    $humas = Division::factory()->create(['name' => 'Humas']);
    $kader = Division::factory()->create(['name' => 'Kaderisasi']);

    User::factory()->for($humas)->create(['name' => 'Siti Aminah', 'nim' => '230001']);
    User::factory()->for($kader)->create(['name' => 'Rudi Hartono', 'nim' => '230002']);

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    Volt::test('pages.members.index')
        ->set('search', '230001')
        ->assertSee('Siti Aminah')
        ->assertDontSee('Rudi Hartono');

    Volt::test('pages.members.index')
        ->set('divisionFilter', (string) $kader->id)
        ->assertSee('Rudi Hartono')
        ->assertDontSee('Siti Aminah');
});
