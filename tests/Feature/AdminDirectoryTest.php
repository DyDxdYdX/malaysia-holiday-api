<?php

use App\Livewire\Admin\AuditLogIndex;
use App\Livewire\Admin\BatchIndex;
use App\Livewire\Admin\OverrideIndex;
use App\Livewire\Admin\SchoolHolidayIndex;
use App\Livewire\Admin\SourceIndex;
use App\Models\AuditLog;
use App\Models\Holiday;
use App\Models\HolidayImportBatch;
use App\Models\HolidayOverride;
use App\Models\HolidaySource;
use App\Models\SchoolHoliday;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('school directory filters by academic year and coverage and opens an edit dialog', function () {
    $school = SchoolHoliday::factory()->groupA()->draft()->create();
    Livewire::test(SchoolHolidayIndex::class)->set('year', '2027')->set('group', 'A')
        ->set('stateCode', 'KDH')->set('status', 'draft')->assertSee('9 days')
        ->assertSeeHtmlInOrder(['bg-red-500', 'Delete '.$school->name, 'bg-red-500'])
        ->assertSee('Reset')->call('edit', $school->id)->assertDispatched('modal-show')
        ->assertSee('Edit School Holiday')->assertSee('2027-03-05')
        ->set('group', 'B')->assertSee('No records match')->call('clearFilters')->assertDontSee('Reset');
    $this->putJson(route('admin.school-holidays.update', $school), [
        ...$school->only(['name', 'type', 'state_codes', 'status', 'year', 'school_group']),
        'start_date' => '2027-03-05', 'end_date' => '2027-03-15',
    ])->assertOk()->assertJsonPath('message', 'School holiday updated.');
});

test('override directory filters corrections and loads the linked record for editing', function () {
    $holiday = Holiday::create(['name' => 'Original name', 'year' => 2027, 'date' => '2027-01-01', 'type' => 'state', 'scope' => 'state', 'status' => 'overridden']);
    $entry = HolidayOverride::create(['holiday_id' => $holiday->id, 'year' => 2027, 'date' => '2027-01-01', 'state_code' => 'SBH', 'name' => 'New name', 'action' => 'rename', 'reason' => 'Circular 45']);
    Livewire::test(OverrideIndex::class)->set('search', 'circular')->set('action', 'rename')->set('stateCode', 'SBH')
        ->assertSee('New name')->assertSee('Original name')->call('edit', $entry->id)->assertDispatched('modal-show')
        ->assertSee('Edit Override')->set('action', 'replace')->assertSee('No records match');
});

test('source upload dialog returns the saved source and directories filter imports', function () {
    $this->postJson(route('admin.sources.store'), ['year' => 2027, 'source_name' => 'Federal schedule', 'source_type' => 'admin_csv'])->assertCreated();
    $source = HolidaySource::sole();
    $batch = HolidayImportBatch::create(['holiday_source_id' => $source->id, 'year' => 2027, 'status' => 'review_required', 'total_rows' => 10, 'valid_rows' => 9, 'invalid_rows' => 1, 'warning_rows' => 2]);
    Livewire::test(SourceIndex::class)->assertDontSee('Reset')->set('search', 'schedule')->set('type', 'admin_csv')
        ->assertSee('Federal schedule')->assertSee(route('admin.sources.import.create', $source), false)
        ->assertDontSee('Batch #'.$batch->id)->call('showSource', $source->id)->assertDispatched('modal-show')
        ->assertSee('Uploaded by')->assertSee('Batch #'.$batch->id)->assertSee('Review required')->assertSee('10 rows')
        ->assertSee(route('admin.batches.show', $batch), false)->assertDontSee('Checksum')
        ->set('importing', true)->assertSee('Choose a file')->assertSeeHtml('accept=".csv,.txt"')
        ->assertSee('Run CSV Import')->assertDontSee('Extract PDF')
        ->assertSee(route('admin.sources.import.store', $source), false)->assertDontSee('Batch #'.$batch->id)
        ->call('closeSource')->assertDontSee('Batch #'.$batch->id)
        ->set('year', '2026')->assertSee('No records match')->call('clearFilters')->assertSee('Federal schedule');
    $this->get(route('admin.sources.show', $source))->assertOk()->assertSee('Batch #'.$batch->id)->assertSee('All sources');
    $source->update(['file_path' => 'sources/schedule.PDF']);
    Livewire::test(SourceIndex::class)->call('showSource', $source->id, true)->assertDispatched('modal-show')
        ->assertSee('Extract PDF')->assertSee(route('admin.sources.import.pdf', $source), false)->assertSee('Download Template');
    Livewire::test(BatchIndex::class)->set('search', '#'.$batch->id)->set('method', 'csv')
        ->assertSee('9/10')->assertSee('1 error')->assertSee('2 warnings')->set('status', 'approved')->assertSee('No records match');
});

test('audit filters use inclusive Malaysia dates and show a field comparison', function () {
    $log = AuditLog::create(['actor_id' => auth()->id(), 'entity_type' => 'holiday', 'action' => 'holiday_updated', 'entity_id' => 12, 'old_values' => ['name' => 'Prior name'], 'new_values' => ['name' => 'Correct name']]);
    $log->forceFill(['created_at' => '2026-12-31 16:01:00'])->save();
    Livewire::test(AuditLogIndex::class)->set('search', auth()->user()->name)->set('action', 'holiday_updated')
        ->set('entity', 'holiday')->set('from', '2027-01-01')->set('to', '2027-01-01')
        ->assertSee('12:01:00 AM')->assertSee('View changes')->assertSee('Before')->assertSee('After')->assertSee('Prior name')
        ->set('from', '2027-01-02')->assertDontSee('Prior name');
});
