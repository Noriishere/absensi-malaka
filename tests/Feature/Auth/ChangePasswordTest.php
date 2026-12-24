<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;

test('users with a temporary password are sent to the change password page', function (string $uri) {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)
        ->get($uri)
        ->assertRedirect(route('password.change'));
})->with(['/dashboard', '/profile']);

test('change password screen can be rendered', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)
        ->get('/change-password')
        ->assertOk()
        ->assertSeeVolt('pages.auth.change-password');
});

test('users without a temporary password are sent away from the change password page', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Volt::test('pages.auth.change-password')
        ->assertRedirect(route('dashboard', absolute: false));
});

test('temporary password can be replaced', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user);

    Volt::test('pages.auth.change-password')
        ->set('password', 'kata-sandi-baru')
        ->set('password_confirmation', 'kata-sandi-baru')
        ->call('updatePassword')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $user->refresh();

    expect($user->must_change_password)->toBeFalse()
        ->and(Hash::check('kata-sandi-baru', $user->password))->toBeTrue();

    $this->get('/dashboard')->assertOk();
});

test('new password must differ from the temporary password', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user);

    Volt::test('pages.auth.change-password')
        ->set('password', 'password')
        ->set('password_confirmation', 'password')
        ->call('updatePassword')
        ->assertHasErrors(['password' => 'Password baru harus berbeda dari password sementara.']);

    expect($user->refresh()->must_change_password)->toBeTrue();
});

test('new password must be confirmed', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user);

    Volt::test('pages.auth.change-password')
        ->set('password', 'kata-sandi-baru')
        ->set('password_confirmation', 'kata-sandi-lain')
        ->call('updatePassword')
        ->assertHasErrors(['password' => 'confirmed']);
});

test('users can logout from the change password page', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user);

    Volt::test('pages.auth.change-password')
        ->call('logout')
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
