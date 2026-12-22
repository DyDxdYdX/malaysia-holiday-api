<?php

use App\Models\AuditLog;
use App\Models\SchoolHoliday;
use App\Models\User;

function schoolHolidayPayload(array $overrides = []): array
{
    return [
        'year' => 2027,
        'name' => 'Cuti Penggal 1',
        'type' => 'term_break',
        'school_group' => 'A',
        'start_date' => '2027-03-05',
        'end_date' => '2027-03-13',
        'status' => 'draft',
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
});

test('guests cannot manage school holidays', function () {
    auth()->logout();

    $this->get(route('admin.school-holidays.index'))->assertRedirect(route('login'));
    $this->post(route('admin.school-holidays.store'), schoolHolidayPayload())->assertRedirect(route('login'));
    expect(SchoolHoliday::query()->count())->toBe(0);
});

test('admin can view the school holiday pages', function () {
    $schoolHoliday = SchoolHoliday::factory()->draft()->create();

    $this->get(route('admin.school-holidays.index', ['year' => 2027]))->assertOk()->assertSee('Cuti Penggal 1')->assertSee('Publish all 1 drafts');
    $this->get(route('admin.school-holidays.create'))->assertOk()->assertSee('Add School Holiday');
    $this->get(route('admin.school-holidays.edit', $schoolHoliday))->assertOk()->assertSee('2027-03-06');
    $this->get(route('admin.holidays.calendar', ['year' => 2027, 'month' => 3]))->assertOk()->assertSee('Cuti Penggal 1');
});

test('creating without states applies the whole group', function () {
    $this->post(route('admin.school-holidays.store'), schoolHolidayPayload())
        ->assertRedirect(route('admin.school-holidays.index', ['year' => 2027]));

    expect(SchoolHoliday::query()->sole()->state_codes)->toBe(['KDH', 'KTN', 'TRG'])
        ->and(AuditLog::query()->where('action', 'school_holiday_created')->count())->toBe(1);
});

test('admin can limit a school holiday to chosen states', function () {
    $this->post(route('admin.school-holidays.store'), schoolHolidayPayload(['state_codes' => ['KDH']]))->assertRedirect();

    expect(SchoolHoliday::query()->sole()->state_codes)->toBe(['KDH']);
});

test('school holiday input is validated', function (array $input, string $field) {
    $this->post(route('admin.school-holidays.store'), schoolHolidayPayload($input))->assertSessionHasErrors($field);

    expect(SchoolHoliday::query()->count())->toBe(0);
})->with([
    'end before start' => [['end_date' => '2027-03-04'], 'end_date'],
    'malformed date' => [['start_date' => 'garbage'], 'start_date'],
    'unknown state' => [['state_codes' => ['XXX']], 'state_codes.0'],
    'unknown group' => [['school_group' => 'C'], 'school_group'],
    'unsafe source url' => [['source_url' => 'javascript:alert(1)'], 'source_url'],
]);

test('duplicates are rejected but a record can be saved unchanged', function () {
    $schoolHoliday = SchoolHoliday::factory()->groupA()->create();

    $this->post(route('admin.school-holidays.store'), schoolHolidayPayload())->assertSessionHasErrors('name');
    $this->put(route('admin.school-holidays.update', $schoolHoliday), schoolHolidayPayload(['end_date' => '2027-03-14', 'status' => 'published']))
        ->assertSessionHasNoErrors();

    expect($schoolHoliday->refresh()->end_date->toDateString())->toBe('2027-03-14')
        ->and(SchoolHoliday::query()->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'school_holiday_updated')->count())->toBe(1);
});

test('publishing only affects drafts in the chosen year', function () {
    $draft = SchoolHoliday::factory()->draft()->create();
    $otherYear = SchoolHoliday::factory()->draft()->create(['year' => 2026]);

    $this->post(route('admin.school-holidays.publish'), ['year' => 2027])->assertRedirect();

    expect($draft->refresh()->status)->toBe('published')
        ->and($otherYear->refresh()->status)->toBe('draft')
        ->and(AuditLog::query()->where('action', 'school_holiday_published')->count())->toBe(1);
});

test('admin can delete a school holiday', function () {
    $schoolHoliday = SchoolHoliday::factory()->create();

    $this->delete(route('admin.school-holidays.destroy', $schoolHoliday))->assertRedirect();

    expect(SchoolHoliday::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'school_holiday_deleted')->count())->toBe(1);
});
