<?php

use App\Livewire\ApiPlayground;
use App\Models\SchoolHoliday;
use Database\Seeders\SchoolHolidaySeeder;
use Livewire\Livewire;

test('school holidays endpoint returns published records for the year', function () {
    SchoolHoliday::factory()->create();
    SchoolHoliday::factory()->draft()->create(['name' => 'Draft Break']);
    SchoolHoliday::factory()->create(['year' => 2026, 'start_date' => '2026-03-21', 'end_date' => '2026-03-29']);

    $this->getJson('/api/v1/school-holidays?year=2027')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Cuti Penggal 1')
        ->assertJsonPath('data.0.group', 'B')
        ->assertJsonPath('data.0.start_date', '2027-03-06')
        ->assertJsonPath('data.0.end_date', '2027-03-14')
        ->assertJsonPath('data.0.duration_days', 9)
        ->assertJsonPath('meta', ['year' => 2027, 'count' => 1]);
});

test('school holidays endpoint filters by state, group and type', function () {
    SchoolHoliday::factory()->create();
    SchoolHoliday::factory()->groupA()->create();
    SchoolHoliday::factory()->create(['type' => 'festival', 'name' => 'Festival', 'state_codes' => ['SWK']]);

    $this->getJson('/api/v1/school-holidays?year=2027&state=KDH')->assertJsonCount(1, 'data')->assertJsonPath('data.0.group', 'A');
    $this->getJson('/api/v1/school-holidays?year=2027&group=B')->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/school-holidays?year=2027&type=festival&state=SWK')->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/school-holidays?year=2027&type=festival&state=SGR')->assertJsonCount(0, 'data');
});

test('school holidays endpoints validate their parameters', function () {
    $this->getJson('/api/v1/school-holidays?state=XXX&group=C&type=other')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['year', 'state', 'group', 'type']);
    $this->getJson('/api/v1/school-holidays/check?date=08-03-2027')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['date']);
});

test('school holiday check includes both boundary dates', function (string $date, bool $expected) {
    SchoolHoliday::factory()->create();

    $this->getJson("/api/v1/school-holidays/check?date={$date}&state=SGR")
        ->assertOk()
        ->assertJsonPath('is_school_holiday', $expected)
        ->assertJsonCount($expected ? 1 : 0, 'school_holidays');
})->with([
    ['2027-03-05', false],
    ['2027-03-06', true],
    ['2027-03-14', true],
    ['2027-03-15', false],
]);

test('school holiday check ignores drafts and other states', function () {
    SchoolHoliday::factory()->create();
    SchoolHoliday::factory()->groupA()->draft()->create();

    $this->getJson('/api/v1/school-holidays/check?date=2027-03-08&state=KDH')
        ->assertOk()
        ->assertJsonPath('is_school_holiday', false);
});

test('school holidays do not affect the public holiday endpoints', function () {
    SchoolHoliday::factory()->create();

    $this->getJson('/api/v1/holidays?year=2027')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/holidays/check?date=2027-03-08&state=SGR')->assertOk()->assertJsonPath('is_holiday', false);
});

test('seeder loads the KPM calendars as drafts and can run twice', function () {
    $this->seed(SchoolHolidaySeeder::class);
    SchoolHoliday::query()->first()->update(['status' => 'published']);
    $this->seed(SchoolHolidaySeeder::class);

    expect(SchoolHoliday::query()->count())->toBe(39)
        ->and(SchoolHoliday::query()->where('status', 'published')->count())->toBe(1);

    // Extra festival days per state, as counted in the "Catatan" column of KPM Lampiran C.
    $festivalDays = fn (int $year, string $state): int => SchoolHoliday::query()
        ->where('year', $year)->where('type', 'festival')->forState($state)->get()
        ->sum(fn (SchoolHoliday $schoolHoliday): int => $schoolHoliday->durationDays());

    expect($festivalDays(2026, 'KDH'))->toBe(5)
        ->and($festivalDays(2026, 'SGR'))->toBe(6)
        ->and($festivalDays(2026, 'SWK'))->toBe(6)
        ->and($festivalDays(2027, 'KDH'))->toBe(8)
        ->and($festivalDays(2027, 'KTN'))->toBe(8)
        ->and($festivalDays(2027, 'SGR'))->toBe(10)
        ->and($festivalDays(2027, 'SWK'))->toBe(9);
});

test('public calendar shows published school holidays only', function () {
    SchoolHoliday::factory()->create();
    SchoolHoliday::factory()->groupA()->draft()->create(['name' => 'Draft Break']);

    $this->get(route('holidays.calendar', ['year' => 2027, 'month' => 3, 'state_code' => 'SGR']))
        ->assertOk()
        ->assertSee('Cuti Penggal 1')
        ->assertDontSee('Draft Break');
    $this->get(route('holidays.calendar', ['year' => 2027, 'month' => 3, 'state_code' => 'KDH']))
        ->assertOk()
        ->assertDontSee('Cuti Penggal 1');
});

test('playground and docs cover the school holiday endpoints', function () {
    Livewire::test(ApiPlayground::class)
        ->set('endpoint', 'school-holidays')
        ->set('state', 'SGR')
        ->assertSee('/api/v1/school-holidays?year=2026', false)
        ->assertDontSee('include_source')
        ->set('endpoint', 'school-holidays/check')
        ->set('date', '2027-03-08')
        ->assertSee('/api/v1/school-holidays/check?date=2027-03-08', false);

    $this->get(route('api.docs'))->assertSee('/api/v1/school-holidays/check');
});
