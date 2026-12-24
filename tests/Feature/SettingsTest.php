<?php

use App\Models\Period;
use App\Models\Setting;
use App\Models\User;
use Livewire\Volt\Volt;

test('non super admins cannot access global settings', function (string $role) {
    $user = $role === 'admin'
        ? User::factory()->admin()->create()
        : User::factory()->create();

    $this->actingAs($user)
        ->get(route('settings.index'))
        ->assertForbidden();
})->with(['user', 'admin']);

test('super admin can update organization identity and active period', function () {
    $oldPeriod = Period::factory()->active()->create(['name' => '2025/2026']);
    $newPeriod = Period::factory()->create(['name' => '2026/2027', 'is_active' => false]);
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin);

    $this->get(route('settings.index'))
        ->assertOk()
        ->assertSeeVolt('pages.settings.index');

    Volt::test('pages.settings.index')
        ->set('organizationName', 'UKM MALAKA UBP Karawang')
        ->set('organizationSubtitle', 'Kampus Perjuangan Karawang')
        ->set('activePeriodId', (string) $newPeriod->id)
        ->call('save')
        ->assertHasNoErrors();

    expect(Setting::organizationName())->toBe('UKM MALAKA UBP Karawang')
        ->and(Setting::organizationSubtitle())->toBe('Kampus Perjuangan Karawang')
        ->and($newPeriod->refresh()->is_active)->toBeTrue()
        ->and($oldPeriod->refresh()->is_active)->toBeFalse();
});
