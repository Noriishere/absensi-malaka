<?php

use App\Enums\Role;
use App\Models\Division;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;

test('regular members cannot access csv import or template', function () {
    $member = User::factory()->create();

    $this->actingAs($member)
        ->get(route('members.import'))
        ->assertForbidden();

    $this->actingAs($member)
        ->get(route('members.import.template'))
        ->assertForbidden();
});

test('bph can download the csv template', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('members.import.template'))
        ->assertOk()
        ->assertHeader('content-disposition', 'attachment; filename=template-anggota-malaka.csv');
});

test('csv preview flags invalid rows and imports only valid rows', function () {
    $division = Division::factory()->create(['name' => 'Humas']);
    User::factory()->create(['nim' => '230001']);

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $csvContent = implode("\n", [
        'nim;nama;angkatan;divisi;no_hp;email',
        '230002;Ani Wijaya;2023;humas;08123456789;ani@example.com',
        '230001;NIM Duplikat DB;2023;Humas;;',
        '230003;Divisi Salah;2023;TidakAda;;',
        ';Tanpa NIM;2023;;;',
    ]);

    $file = UploadedFile::fake()->createWithContent('anggota.csv', $csvContent);

    Volt::test('pages.members.import')
        ->set('csvFile', $file)
        ->call('preview')
        ->assertSet('hasPreview', true)
        ->assertCount('validRows', 1)
        ->assertCount('invalidRows', 3)
        ->call('import')
        ->assertRedirect(route('members.index'));

    $imported = User::query()->where('nim', '230002')->first();

    expect($imported)->not->toBeNull()
        ->and($imported->name)->toBe('Ani Wijaya')
        ->and($imported->division_id)->toBe($division->id)
        ->and($imported->entry_year)->toBe(2023)
        ->and($imported->role)->toBe(Role::User)
        ->and($imported->must_change_password)->toBeTrue()
        ->and(Hash::check('230002', $imported->password))->toBeTrue()
        ->and(User::query()->where('nim', '230003')->exists())->toBeFalse();
});

test('csv import supports a shared custom temporary password', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $csvContent = "nim,nama\n240010,Dewi Lestari\n";
    $file = UploadedFile::fake()->createWithContent('anggota.csv', $csvContent);

    Volt::test('pages.members.import')
        ->set('csvFile', $file)
        ->call('preview')
        ->set('passwordMode', 'custom')
        ->set('customPassword', 'malaka2026')
        ->call('import')
        ->assertRedirect(route('members.index'));

    $imported = User::query()->where('nim', '240010')->first();

    expect($imported)->not->toBeNull()
        ->and(Hash::check('malaka2026', $imported->password))->toBeTrue()
        ->and($imported->must_change_password)->toBeTrue();
});
