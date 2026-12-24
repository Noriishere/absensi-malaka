<?php

use App\Models\Division;
use App\Models\User;

test('home redirects to the dashboard', function () {
    $this->get('/')->assertRedirect('/dashboard');
});

test('dashboard shows the member account details', function () {
    $division = Division::factory()->create(['name' => 'Divisi Humas']);
    $user = User::factory()->admin()->for($division)->create(['nim' => '2210631170001']);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('2210631170001')
        ->assertSee('Divisi Humas')
        ->assertSee('BPH');
});

test('dashboard shows a placeholder when the member has no division', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Belum ditentukan');
});
