<?php

use App\Models\User;
use Livewire\Volt\Volt;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response
        ->assertOk()
        ->assertSeeVolt('pages.auth.login');
});

test('users can authenticate with their nim', function () {
    $user = User::factory()->create();

    $component = Volt::test('pages.auth.login')
        ->set('form.nim', $user->nim)
        ->set('form.password', 'password');

    $component->call('login');

    $component
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $component = Volt::test('pages.auth.login')
        ->set('form.nim', $user->nim)
        ->set('form.password', 'wrong-password');

    $component->call('login');

    $component
        ->assertHasErrors(['form.nim' => 'NIM atau password salah.'])
        ->assertNoRedirect();

    $this->assertGuest();
});

test('deactivated members can not authenticate and are told why', function () {
    $user = User::factory()->inactive()->create();

    $component = Volt::test('pages.auth.login')
        ->set('form.nim', $user->nim)
        ->set('form.password', 'password');

    $component->call('login');

    $component
        ->assertHasErrors(['form.nim' => 'Akun kamu sudah dinonaktifkan. Hubungi BPH jika ini keliru.'])
        ->assertNoRedirect();

    $this->assertGuest();
});

test('deactivated state is hidden when the password is wrong', function () {
    $user = User::factory()->inactive()->create();

    Volt::test('pages.auth.login')
        ->set('form.nim', $user->nim)
        ->set('form.password', 'wrong-password')
        ->call('login')
        ->assertHasErrors(['form.nim' => 'NIM atau password salah.']);
});

test('login is throttled after five failed attempts', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        Volt::test('pages.auth.login')
            ->set('form.nim', $user->nim)
            ->set('form.password', 'wrong-password')
            ->call('login');
    }

    Volt::test('pages.auth.login')
        ->set('form.nim', $user->nim)
        ->set('form.password', 'password')
        ->call('login')
        ->assertHasErrors('form.nim');

    $this->assertGuest();
});

test('members deactivated during a session are signed out on the next request', function () {
    $user = User::factory()->inactive()->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertRedirect(route('login'))
        ->assertSessionHas('status');

    $this->assertGuest();
});

test('guests are redirected to the login page', function () {
    $this->get('/dashboard')->assertRedirect(route('login'));
});

test('registration and email password reset are not available', function (string $uri) {
    $this->get($uri)->assertNotFound();
})->with(['/register', '/forgot-password']);

test('navigation menu can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->get('/dashboard');

    $response
        ->assertOk()
        ->assertSeeVolt('layout.navigation');
});

test('users can logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $component = Volt::test('layout.navigation');

    $component->call('logout');

    $component
        ->assertHasNoErrors()
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
