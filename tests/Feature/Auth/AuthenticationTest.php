<?php

use App\Models\User;
use Livewire\Volt\Volt;

test('login screen can be rendered', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('method="POST"', false);
});

test('get login with leaked query credentials redirects cleanly without authenticating', function () {
    $user = User::factory()->create();

    $this->get('/login?nim='.$user->nim.'&password=password')
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('users can authenticate with their nim via post', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'nim' => $user->nim,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'nim' => $user->nim,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors(['nim' => 'NIM atau password salah.']);

    $this->assertGuest();
});

test('deactivated members can not authenticate and are told why', function () {
    $user = User::factory()->inactive()->create();

    $this->post('/login', [
        'nim' => $user->nim,
        'password' => 'password',
    ])->assertSessionHasErrors(['nim' => 'Akun kamu sudah dinonaktifkan. Hubungi BPH jika ini keliru.']);

    $this->assertGuest();
});

test('deactivated state is hidden when the password is wrong', function () {
    $user = User::factory()->inactive()->create();

    $this->post('/login', [
        'nim' => $user->nim,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors(['nim' => 'NIM atau password salah.']);
});

test('login is throttled after five failed attempts', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', [
            'nim' => $user->nim,
            'password' => 'wrong-password',
        ]);
    }

    $this->post('/login', [
        'nim' => $user->nim,
        'password' => 'password',
    ])->assertSessionHasErrors('nim');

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

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertSeeVolt('layout.navigation');
});

test('users can logout via controller and navigation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();

    $this->actingAs($user);

    Volt::test('layout.navigation')
        ->call('logout')
        ->assertHasNoErrors()
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
