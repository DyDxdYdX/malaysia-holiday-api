<?php

use App\Livewire\Admin\HolidayIndex;
use App\Models\AuditLog;
use App\Models\Holiday;
use App\Models\HolidayImportBatch;
use App\Models\HolidaySource;
use App\Models\User;
use App\Support\MalaysiaStates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function adminForHolidays(): User
{
    return User::factory()->create([
        'role' => 'admin',
    ]);
}

function createHoliday(array $attributes = []): Holiday
{
    return Holiday::query()->create([
        'year' => 2026,
        'state_codes' => 'SBH',
        'name' => 'Pesta Kaamatan',
        'date' => '2026-05-30',
        'day_name' => 'Saturday',
        'scope' => 'state',
        'type' => 'state',
        'status' => 'published',
        'is_subject_to_change' => false,
        ...$attributes,
    ]);
}

test('holiday management pages require authentication', function () {
    $this->get(route('admin.holidays.index'))
        ->assertRedirect(route('login'));

    $this->get(route('admin.holidays.create'))
        ->assertRedirect(route('login'));

    $this->get(route('admin.holidays.calendar'))
        ->assertRedirect(route('login'));
});

test('public holiday calendar is accessible and only shows published holidays', function () {
    createHoliday([
        'year' => 2026,
        'state_codes' => 'SBH',
        'name' => 'Published Day',
        'date' => '2026-01-10',
        'status' => 'published',
    ]);

    createHoliday([
        'year' => 2026,
        'state_codes' => 'SBH',
        'name' => 'Draft Day',
        'date' => '2026-01-11',
        'status' => 'pending',
    ]);

    $this->get(route('holidays.calendar', ['year' => 2026]))
        ->assertOk()
        ->assertSee('Public Holidays')
        ->assertSee('Published Day')
        ->assertDontSee('Draft Day');
});

test('public holiday calendar shows all states label for nationwide holidays', function () {
    createHoliday([
        'year' => 2026,
        'state_codes' => implode(',', MalaysiaStates::codes()),
        'name' => 'National Celebration Day',
        'date' => '2026-03-10',
        'scope' => 'federal',
        'status' => 'published',
    ]);

    $this->get(route('holidays.calendar', ['year' => 2026, 'month' => 3]))
        ->assertOk()
        ->assertSee('National Celebration Day')
        ->assertSee('All States')
        ->assertDontSee('All States · federal');
});

test('data admins can view holiday management index with filters', function () {
    $this->travelTo(now('UTC')->setDate(2026, 7, 20)->setTime(18, 45));
    $user = adminForHolidays();

    createHoliday([
        'year' => 2027,
        'state_codes' => 'KUL',
        'name' => 'Hari Kebangsaan',
        'date' => '2027-08-31',
        'day_name' => 'Tuesday',
        'scope' => 'federal',
        'type' => 'federal',
    ]);

    createHoliday([
        'year' => 2026,
        'state_codes' => 'SRW',
        'name' => 'Sarawak Day',
        'date' => '2026-07-22',
        'day_name' => 'Wednesday',
        'scope' => 'state',
        'type' => 'state',
    ]);

    $response = $this->actingAs($user)
        ->get(route('admin.holidays.index', [
            'q' => 'Sarawak',
            'year' => 2026,
            'state_codes' => 'srw',
            'scope' => 'state',
        ]));

    $response->assertOk()
        ->assertSee('Holiday Management')
        ->assertDontSee('Calendar View')
        ->assertSee('placeholder="Enter year"', false)
        ->assertSee('data-flux-badge', false)
        ->assertSee('Published')
        ->assertSee('Sarawak Day')
        ->assertSee('22 Jul 2026')
        ->assertSee('Wednesday')
        ->assertSee('Last updated (MYT)')
        ->assertSee('21 Jul 2026')
        ->assertSee('2:45 AM')
        ->assertDontSee('Hari Kebangsaan');
});

test('holiday filters update results, reset pagination and only show reset when active', function () {
    createHoliday();
    createHoliday(['name' => 'Sarawak Day', 'state_codes' => 'SWK', 'date' => '2027-07-22', 'year' => 2027]);

    Livewire::actingAs(adminForHolidays())->test(HolidayIndex::class)
        ->assertDontSee('Reset')->assertDontSee('Filter')
        ->call('setPage', 2)
        ->set('search', 'kaamatan')->assertSet('paginators.page', 1)
        ->assertSee('Pesta Kaamatan')->assertDontSee('Sarawak Day')->assertSee('Reset')
        ->set('search', '')->set('year', '2027')->assertDontSee('Pesta Kaamatan')
        ->set('stateCode', 'SBH')->assertSee('No holidays match')
        ->set('year', '')->assertSee('Pesta Kaamatan')
        ->set('scope', 'federal')->assertSee('No holidays match')
        ->call('clearFilters')->assertDontSee('Reset')->assertSee('Sarawak Day')->assertSee('Pesta Kaamatan');
});

test('data admins can view holiday calendar with all statuses and filters', function () {
    $user = adminForHolidays();

    createHoliday([
        'year' => 2026,
        'state_codes' => 'SBH',
        'name' => 'Sabah Published Day',
        'date' => '2026-02-02',
        'scope' => 'state',
        'status' => 'published',
    ]);

    createHoliday([
        'year' => 2026,
        'state_codes' => 'SBH',
        'name' => 'Sabah Confirmed Day',
        'date' => '2026-02-03',
        'scope' => 'state',
        'status' => 'confirmed',
    ]);

    createHoliday([
        'year' => 2026,
        'state_codes' => 'KUL',
        'name' => 'Federal Day',
        'date' => '2026-04-04',
        'scope' => 'federal',
        'status' => 'published',
    ]);

    $this->actingAs($user)
        ->get(route('admin.holidays.calendar', [
            'year' => 2026,
            'month' => 2,
            'state_code' => 'sbh',
            'scope' => 'state',
        ]))
        ->assertOk()
        ->assertSee('Sabah Published Day')
        ->assertSee('February 2026')->assertSeeHtml('aria-current="date"')
        ->assertDontSee('Table view')
        ->assertSeeHtml('x-on:input.debounce.350ms')->assertSee('Reset')
        ->assertSee(route('admin.holidays.calendar', ['month' => 2]))
        ->assertSee(route('admin.holidays.calendar', ['year' => 2026, 'month' => 3, 'state_code' => 'SBH', 'scope' => 'state']))
        ->assertSee('Edit Sabah Published Day')
        ->assertSeeHtml('rounded-r-sm border-s-[3px]')
        ->assertSee('Sabah Confirmed Day')
        ->assertDontSee('Federal Day');

    $this->get(route('admin.holidays.calendar', ['month' => 2]))->assertOk()->assertDontSee('Reset');
});

test('holiday calendar shows empty state when no records match filters', function () {
    $this->get(route('holidays.calendar', [
        'year' => 2099,
        'state_codes' => 'AAA',
        'scope' => 'custom',
    ]))
        ->assertOk()
        ->assertSee('January')
        ->assertSee('No holidays match the selected year and filters.');
});

test('public holiday calendar hides state codes on holiday cards once filtered by state', function () {
    createHoliday([
        'year' => 2026,
        'state_codes' => 'KUL,SBH',
        'name' => 'Tahun Baharu',
        'date' => '2026-01-01',
        'scope' => 'state',
        'type' => 'state',
        'status' => 'published',
    ]);

    $this->get(route('holidays.calendar', ['year' => 2026, 'month' => 1]))
        ->assertOk()
        ->assertSee('Tahun Baharu')
        ->assertSee('KUL, SBH')
        ->assertDontSee('KUL, SBH · state');

    $this->get(route('holidays.calendar', ['year' => 2026, 'month' => 1, 'state_code' => 'SBH']))
        ->assertOk()
        ->assertSee('Tahun Baharu')
        ->assertDontSee('KUL, SBH');
});

test('data admins can create manual holiday entries', function () {
    $user = adminForHolidays();

    $response = $this->actingAs($user)
        ->post(route('admin.holidays.store'), [
            'year' => 2028,
            'state_codes' => ['kul', 'SBH'],
            'name' => 'Special Closure Day',
            'date' => '2028-09-18',
            'scope' => 'custom',
            'type' => 'custom',
            'is_subject_to_change' => '1',
            'source_note' => 'Manual correction from official circular.',
        ]);

    $response->assertRedirect(route('admin.holidays.index'));

    $holiday = Holiday::query()->where('name', 'Special Closure Day')->firstOrFail();

    expect($holiday)
        ->year->toBe(2028)
        ->state_codes->toBe('KUL,SBH')
        ->day_name->toBe('Monday')
        ->status->toBe('published')
        ->is_subject_to_change->toBeTrue()
        ->and(AuditLog::query()->where('action', 'holiday_created')->exists())->toBeTrue();
});

test('manual holiday creation validates required fields', function () {
    $user = adminForHolidays();

    $this->actingAs($user)
        ->post(route('admin.holidays.store'), [
            'year' => '',
            'state_codes' => [],
            'name' => '',
            'date' => '',
            'scope' => '',
            'type' => '',
        ])
        ->assertSessionHasErrors([
            'year',
            'state_codes',
            'name',
            'date',
            'scope',
            'type',
        ]);
});

test('manual holiday dialog publishes records and returns duplicate errors without redirecting', function () {
    $this->actingAs(adminForHolidays());
    $this->get(route('admin.holidays.index'))->assertOk()
        ->assertSee('data-modal="manual-holiday"', false)
        ->assertSee('data-modal="create-override"', false);

    $entry = [
        'year' => 2028, 'date' => '2028-01-01', 'name' => 'Special holiday',
        'state_codes' => ['SBH'], 'type' => 'custom', 'scope' => 'state',
    ];
    $this->postJson(route('admin.holidays.store'), $entry)->assertCreated()->assertJsonPath('message', 'Manual holiday added.');
    $this->postJson(route('admin.holidays.store'), $entry)->assertUnprocessable()->assertJsonValidationErrors('name');
    $this->assertDatabaseCount('holidays', 1);
});

test('manual holiday creation rejects invalid state codes', function () {
    $user = adminForHolidays();

    $this->actingAs($user)
        ->post(route('admin.holidays.store'), [
            'year' => 2028,
            'state_codes' => ['XXX'],
            'name' => 'Invalid State Day',
            'date' => '2028-10-18',
            'scope' => 'custom',
            'type' => 'custom',
        ])
        ->assertSessionHasErrors(['state_codes.0']);
});

test('data admins can update holiday with multiple selected states', function () {
    $user = adminForHolidays();
    $holiday = createHoliday([
        'status' => 'draft',
    ]);

    $source = HolidaySource::query()->create([
        'year' => 2026,
        'source_name' => 'Source',
        'source_type' => 'admin_csv',
        'status' => 'draft',
        'uploaded_by' => $user->id,
        'uploaded_at' => now(),
    ]);

    $batch = HolidayImportBatch::query()->create([
        'holiday_source_id' => $source->id,
        'year' => 2026,
        'status' => 'review_required',
        'import_method' => 'csv',
        'started_at' => now(),
        'imported_by' => $user->id,
        'imported_at' => now(),
        'total_rows' => 1,
        'valid_rows' => 1,
        'invalid_rows' => 0,
        'warning_rows' => 0,
    ]);

    $holiday->update([
        'holiday_source_id' => $source->id,
        'holiday_import_batch_id' => $batch->id,
    ]);

    $this->actingAs($user)
        ->put(route('admin.holidays.update', $holiday), [
            'year' => 2026,
            'state_codes' => ['sbh', 'kul'],
            'name' => 'Updated Holiday',
            'date' => '2026-06-01',
            'scope' => 'state',
            'type' => 'state',
        ])
        ->assertRedirect(route('admin.batches.show', $batch));

    expect($holiday->fresh()->state_codes)->toBe('KUL,SBH');
});

test('holiday list provides create override action with selected holiday context', function () {
    $user = adminForHolidays();

    $holiday = createHoliday([
        'name' => 'Holiday For Override',
    ]);

    $this->actingAs($user)
        ->get(route('admin.holidays.index'))
        ->assertOk()
        ->assertSee('aria-label="Create override for Holiday For Override"', false)
        ->assertSeeText('Create override')
        ->assertSee('data-holiday=', false)
        ->assertSee(route('admin.overrides.create', ['holiday_id' => $holiday->id]), false);

    $this->actingAs($user)
        ->get(route('admin.overrides.create', ['holiday_id' => $holiday->id]))
        ->assertOk()
        ->assertSee('Holiday For Override')
        ->assertSee('value="'.$holiday->year.'"', false)
        ->assertSee('value="'.$holiday->state_codes.'"', false);
});
