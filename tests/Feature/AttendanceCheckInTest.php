<?php

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Period;
use App\Models\Setting;
use App\Models\User;
use App\Services\AttendanceCodeService;
use Illuminate\Support\Carbon;
use Livewire\Volt\Volt;

test('regular members cannot view the bph qr projector screen', function () {
    $event = Event::factory()->open()->create();
    $member = User::factory()->create();

    $this->actingAs($member)
        ->get(route('events.qr', $event))
        ->assertForbidden();
});

test('bph can view qr projector screen and regenerate secret', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-25 19:05:10'));

    $event = Event::factory()->open()->create();
    $admin = User::factory()->admin()->create();
    $codes = app(AttendanceCodeService::class);

    $this->actingAs($admin)
        ->get(route('events.qr', $event))
        ->assertOk()
        ->assertSee($codes->currentCode($event))
        ->assertSee('<svg', false);

    $oldCode = $codes->currentCode($event);

    Volt::test('pages.events.qr', ['event' => $event])
        ->call('regenerateSecret');

    $event->refresh();

    expect($codes->verifyCode($event, $oldCode))->toBeFalse();

    Carbon::setTestNow();
});

test('member can check in with current qr payload and previous 30s grace slot', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-25 19:05:10'));

    $event = Event::factory()->for(Period::factory()->active())->create([
        'check_in_opens_at' => now()->subMinutes(5),
        'check_in_closes_at' => now()->addMinutes(55),
        'late_after' => now()->addMinutes(10),
    ]);

    $codes = app(AttendanceCodeService::class);
    $memberOne = User::factory()->create();
    $memberTwo = User::factory()->create();

    $this->actingAs($memberOne);
    Volt::test('pages.check-in')
        ->call('submitQr', $codes->qrPayload($event, now()))
        ->assertSet('errorMessage', null)
        ->assertSee('Hadir');

    expect(Attendance::query()->where('event_id', $event->id)->where('user_id', $memberOne->id)->first())
        ->status->toBe(AttendanceStatus::Present)
        ->method->toBe(AttendanceMethod::Qr);

    // Previous 30-second slot must still be accepted within the grace window.
    $previousPayload = $codes->qrPayload($event, now()->subSeconds(30));

    $this->actingAs($memberTwo);
    Volt::test('pages.check-in')
        ->call('submitQr', $previousPayload)
        ->assertSet('errorMessage', null);

    expect(Attendance::query()->where('event_id', $event->id)->where('user_id', $memberTwo->id)->exists())->toBeTrue();

    Carbon::setTestNow();
});

test('expired qr payload from two slots ago is rejected', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-25 19:05:10'));

    $event = Event::factory()->open()->create();
    $codes = app(AttendanceCodeService::class);
    $member = User::factory()->create();

    $expiredPayload = $codes->qrPayload($event, now()->subSeconds(65));

    $this->actingAs($member);
    Volt::test('pages.check-in')
        ->call('submitQr', $expiredPayload)
        ->assertSet('successMessage', null)
        ->assertSee('QR sudah kedaluwarsa');

    expect(Attendance::query()->count())->toBe(0);

    Carbon::setTestNow();
});

test('check-in records late status after late_after threshold', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-25 19:20:00'));

    $event = Event::factory()->create([
        'check_in_opens_at' => now()->subMinutes(20),
        'check_in_closes_at' => now()->addMinutes(40),
        'late_after' => now()->subMinutes(5),
    ]);

    $codes = app(AttendanceCodeService::class);
    $member = User::factory()->create();

    $this->actingAs($member);
    Volt::test('pages.check-in')
        ->set('manualCode', strtolower($codes->currentCode($event)))
        ->call('submitCode')
        ->assertSet('errorMessage', null)
        ->assertSee('Terlambat');

    expect(Attendance::query()->first())
        ->status->toBe(AttendanceStatus::Late)
        ->method->toBe(AttendanceMethod::Code);

    Carbon::setTestNow();
});

test('check-in rejects outside window, wrong code, and duplicate attempts', function () {
    $codes = app(AttendanceCodeService::class);
    $member = User::factory()->create();
    $this->actingAs($member);

    $closedEvent = Event::factory()->closed()->create();
    Volt::test('pages.check-in')
        ->call('submitQr', $codes->qrPayload($closedEvent))
        ->assertSee('Absen sudah ditutup');

    $upcomingEvent = Event::factory()->create([
        'check_in_opens_at' => now()->addHour(),
        'check_in_closes_at' => now()->addHours(2),
    ]);
    Volt::test('pages.check-in')
        ->call('submitQr', $codes->qrPayload($upcomingEvent))
        ->assertSee('Absen belum dibuka');

    $openEvent = Event::factory()->open()->create();
    Volt::test('pages.check-in')
        ->set('manualCode', 'ZZZZZZ')
        ->call('submitCode')
        ->assertSee('Kode salah atau sudah kedaluwarsa');

    // First valid check-in succeeds, second is rejected as duplicate.
    $payload = $codes->qrPayload($openEvent);
    Volt::test('pages.check-in')->call('submitQr', $payload)->assertSet('errorMessage', null);
    Volt::test('pages.check-in')->call('submitQr', $payload)->assertSee('sudah tercatat');

    expect(Attendance::query()->where('event_id', $openEvent->id)->where('user_id', $member->id)->count())->toBe(1);
});

test('event with attendance records cannot be deleted', function () {
    $event = Event::factory()->open()->create();
    Attendance::factory()->for($event)->create();

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    Volt::test('pages.events.index')
        ->call('confirmDelete', $event->id);

    expect(Event::query()->find($event->id))->not->toBeNull();
});

test('qr rotation follows global setting configured by super admin', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-25 19:05:10'));

    Setting::setValue('qr_rotation_seconds', '60');

    $event = Event::factory()->open()->create();
    $codes = app(AttendanceCodeService::class);
    $member = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('events.qr', $event))
        ->assertOk()
        ->assertSee('tiap 60 detik');

    // A QR from 55 seconds ago is still within the previous 60-second grace slot.
    $previousSlotPayload = $codes->qrPayload($event, now()->subSeconds(55));
    $this->actingAs($member);
    Volt::test('pages.check-in')
        ->call('submitQr', $previousSlotPayload)
        ->assertSet('errorMessage', null);

    // A QR from 125 seconds ago (2 slots old at 60s) must be rejected.
    $otherMember = User::factory()->create();
    $expiredPayload = $codes->qrPayload($event, now()->subSeconds(125));
    $this->actingAs($otherMember);
    Volt::test('pages.check-in')
        ->call('submitQr', $expiredPayload)
        ->assertSee('QR sudah kedaluwarsa');

    Carbon::setTestNow();
});

test('check-in is rate limited after fifteen attempts', function () {
    $event = Event::factory()->open()->create();
    $member = User::factory()->create();
    $this->actingAs($member);

    foreach (range(1, 15) as $attempt) {
        Volt::test('pages.check-in')
            ->set('manualCode', 'AAAAAA')
            ->call('submitCode');
    }

    $codes = app(AttendanceCodeService::class);
    Volt::test('pages.check-in')
        ->set('manualCode', $codes->currentCode($event))
        ->call('submitCode')
        ->assertSee('Terlalu banyak percobaan absen');

    expect(Attendance::query()->count())->toBe(0);
});
