<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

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
        ->assertSee('method="POST"', false);
});

test('users without a temporary password are sent away from the change password page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/change-password')
        ->assertRedirect(route('dashboard'));
});

test('temporary password can be replaced', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)
        ->post(route('password.change.store'), [
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard'));

    $user->refresh();

    expect($user->must_change_password)->toBeFalse()
        ->and(Hash::check('kata-sandi-baru', $user->password))->toBeTrue();

    $this->get('/dashboard')->assertOk();
});

test('new password must differ from the temporary password', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)
        ->post(route('password.change.store'), [
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertSessionHasErrors(['password' => 'Password baru harus berbeda dari password sementara.']);

    expect($user->refresh()->must_change_password)->toBeTrue();
});

test('new password must be confirmed', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)
        ->post(route('password.change.store'), [
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-lain',
        ])
        ->assertSessionHasErrors('password');
});

test('users can logout from the change password page', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
