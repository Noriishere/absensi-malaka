<?php

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Division;
use App\Models\Event;
use App\Models\Period;
use App\Models\User;
use Livewire\Volt\Volt;

test('regular members cannot access attendance roster, reports, or exports', function () {
    $event = Event::factory()->open()->create();
    $member = User::factory()->create();

    $this->actingAs($member)->get(route('events.attendances', $event))->assertForbidden();
    $this->actingAs($member)->get(route('events.export.excel', $event))->assertForbidden();
    $this->actingAs($member)->get(route('events.export.pdf', $event))->assertForbidden();
    $this->actingAs($member)->get(route('reports.index'))->assertForbidden();
    $this->actingAs($member)->get(route('reports.export.excel'))->assertForbidden();
    $this->actingAs($member)->get(route('reports.export.pdf'))->assertForbidden();
});

test('bph can view event attendance roster and manually correct member status with audit trail', function () {
    $division = Division::factory()->create(['name' => 'Humas']);
    $event = Event::factory()->open()->create();
    $member = User::factory()->for($division)->create(['name' => 'Siti Aminah']);
    $admin = User::factory()->admin()->create(['name' => 'Ketua BPH']);

    $this->actingAs($admin);

    $this->get(route('events.attendances', $event))
        ->assertOk()
        ->assertSee('Siti Aminah')
        ->assertSee('Belum absen');

    Volt::test('pages.events.attendances', ['event' => $event])
        ->call('openCorrection', $member->id)
        ->set('correctionStatus', AttendanceStatus::Excused->value)
        ->set('correctionNote', 'Izin praktikum kampus')
        ->call('saveCorrection')
        ->assertHasNoErrors();

    $attendance = Attendance::query()
        ->where('event_id', $event->id)
        ->where('user_id', $member->id)
        ->first();

    expect($attendance)->not->toBeNull()
        ->and($attendance->status)->toBe(AttendanceStatus::Excused)
        ->and($attendance->method)->toBe(AttendanceMethod::Manual)
        ->and($attendance->note)->toBe('Izin praktikum kampus')
        ->and($attendance->updated_by)->toBe($admin->id);
});

test('member history shows attendance status and percentage for active period', function () {
    $period = Period::factory()->active()->create(['name' => '2026/2027']);
    $eventOne = Event::factory()->for($period)->create(['name' => 'Rapat Perdana']);
    Event::factory()->for($period)->create(['name' => 'Pelatihan Kader']);
    $member = User::factory()->create();

    Attendance::factory()->for($eventOne)->for($member)->create([
        'status' => AttendanceStatus::Present,
    ]);

    $this->actingAs($member)
        ->get(route('history'))
        ->assertOk()
        ->assertSee('Rapat Perdana')
        ->assertSee('Pelatihan Kader')
        ->assertSee('50%');
});

test('period recap matrix calculates percentages and exports valid excel and pdf files', function () {
    $period = Period::factory()->active()->create(['name' => '2026/2027']);
    $division = Division::factory()->create(['name' => 'Kaderisasi']);
    $member = User::factory()->for($division)->create(['name' => 'Rudi Hartono']);
    $admin = User::factory()->admin()->create();

    $eventOne = Event::factory()->for($period)->create(['name' => 'Rapat 1']);
    $eventTwo = Event::factory()->for($period)->create(['name' => 'Rapat 2']);

    Attendance::factory()->for($eventOne)->for($member)->create(['status' => AttendanceStatus::Present]);
    Attendance::factory()->for($eventTwo)->for($member)->create(['status' => AttendanceStatus::Late]);

    $this->actingAs($admin);

    $this->get(route('reports.index'))
        ->assertOk()
        ->assertSee('Rudi Hartono')
        ->assertSee('100%');

    $eventXlsx = $this->get(route('events.export.excel', $eventOne))
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    expect(substr($eventXlsx->getContent(), 0, 4))->toBe("PK\x03\x04");

    $eventPdf = $this->get(route('events.export.pdf', $eventOne))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
    expect(substr($eventPdf->getContent(), 0, 5))->toBe('%PDF-');

    $periodXlsx = $this->get(route('reports.export.excel', ['period_id' => $period->id, 'division_id' => $division->id]))
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    expect(substr($periodXlsx->getContent(), 0, 4))->toBe("PK\x03\x04");

    $periodPdf = $this->get(route('reports.export.pdf', ['period_id' => $period->id]))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
    expect(substr($periodPdf->getContent(), 0, 5))->toBe('%PDF-');
});
