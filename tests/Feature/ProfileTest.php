<?php

use App\Models\User;
use Livewire\Volt\Volt;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->get('/profile');

    $response
        ->assertOk()
        ->assertSeeVolt('profile.update-profile-information-form')
        ->assertSeeVolt('profile.update-password-form');
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $component = Volt::test('profile.update-profile-information-form')
        ->set('name', 'Nama Baru')
        ->set('phone', '081234567890')
        ->set('email', 'anggota@example.com')
        ->call('updateProfileInformation');

    $component
        ->assertHasNoErrors()
        ->assertNoRedirect()
        ->assertDispatched('profile-updated', name: 'Nama Baru');

    $user->refresh();

    expect($user->name)->toBe('Nama Baru')
        ->and($user->phone)->toBe('081234567890')
        ->and($user->email)->toBe('anggota@example.com');
});

test('optional contact fields can be cleared', function () {
    $user = User::factory()->create(['phone' => '081234567890', 'email' => 'anggota@example.com']);

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->set('phone', '')
        ->set('email', '')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->phone)->toBeNull()
        ->and($user->email)->toBeNull();
});

test('email must be unique across members', function () {
    User::factory()->create(['email' => 'dipakai@example.com']);
    $user = User::factory()->create();

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->set('email', 'dipakai@example.com')
        ->call('updateProfileInformation')
        ->assertHasErrors(['email' => 'unique']);
});

test('phone number only accepts digits, spaces, plus and dashes', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->set('phone', 'bukan nomor')
        ->call('updateProfileInformation')
        ->assertHasErrors(['phone' => 'regex']);
});
