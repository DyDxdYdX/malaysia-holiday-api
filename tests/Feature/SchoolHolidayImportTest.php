<?php

use App\Ai\Agents\SchoolHolidayPdfExtractionAgent;
use App\Jobs\ExtractSchoolHolidayPdf;
use App\Livewire\Admin\KpmCalendarImport;
use App\Models\AuditLog;
use App\Models\SchoolHoliday;
use App\Models\User;
use App\Services\Holidays\KpmCalendarFetcher;
use App\Services\Holidays\SchoolHolidayImportService;
use Database\Seeders\SchoolHolidaySeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

const KPM_PAGE = 'https://www.moe.gov.my/kalendar-akademik-semasa';

function kpmRow(array $overrides = []): array
{
    return [
        'name' => 'Cuti Penggal 1',
        'type' => 'term_break',
        'group' => 'A',
        'start_date' => '2027-03-05',
        'end_date' => '2027-03-13',
        'printed_days' => 9,
        'only_states' => [],
        'except_states' => [],
        'warnings' => [],
        ...$overrides,
    ];
}

function kpmFestival(string $group, string $date, array $overrides = []): array
{
    return kpmRow(['name' => 'Cuti Tambahan Hari Deepavali', 'type' => 'festival', 'group' => $group, 'start_date' => $date, 'end_date' => $date, 'printed_days' => null, ...$overrides]);
}

beforeEach(function () {
    Http::preventStrayRequests();
    Storage::fake();
    $this->actingAs(User::factory()->create(['role' => 'admin']));
});

test('import downloads the matching PDF from the KPM page and queues extraction', function () {
    Queue::fake();
    Http::fake([
        KPM_PAGE => Http::response('<a href="/files/Kalendar%20Akademik%202026_2027.pdf">x</a><a href="https://evil.test/Kalendar%202027.pdf">x</a><a href="/files/Kalendar%20Akademik%20Tahun%202027.pdf">x</a>'),
        'https://www.moe.gov.my/files/Kalendar%20Akademik%20Tahun%202027.pdf' => Http::response('%PDF-1.4 fake'),
    ]);

    Livewire::test(KpmCalendarImport::class, ['year' => 2026])
        ->assertSet('open', false)
        ->set('year', '2027')
        ->call('start')
        ->assertHasNoErrors()
        ->assertSee('Reading the 2027 calendar')
        ->assertDontSee('Start import')
        ->call('dismiss')
        ->assertSee('Reading the 2027 calendar');

    Queue::assertPushed(ExtractSchoolHolidayPdf::class, function (ExtractSchoolHolidayPdf $job): bool {
        Storage::assertExists($job->path);

        return $job->year === 2027 && $job->sourceUrl === 'https://www.moe.gov.my/files/Kalendar%20Akademik%20Tahun%202027.pdf';
    });

    // A page reload shows the running import again, and a stalled worker is pointed out.
    $this->get(route('admin.school-holidays.index', ['year' => 2027]))->assertOk()->assertSee('Reading the 2027 calendar');
    $this->travel(3)->minutes();
    Livewire::test(KpmCalendarImport::class, ['year' => 2027])->assertSet('open', true)->assertSee('Check that the queue worker is running');
});

test('an amended KPM calendar wins over the original', function () {
    Http::fake([
        KPM_PAGE => Http::response('<a href="/a/Kalendar%202027.pdf">x</a><a href="/a/Kalendar%202027%20%28Pindaan%29.pdf">x</a>'),
        '*' => Http::response('%PDF-1.4'),
    ]);

    expect(app(KpmCalendarFetcher::class)->fetch(2027)['url'])->toContain('Pindaan');
});

test('import reports KPM website problems without queueing', function (Closure $fake, string $message) {
    Queue::fake();
    $fake();

    Livewire::test(KpmCalendarImport::class, ['year' => 2027])
        ->call('start')
        ->assertHasErrors('year')
        ->assertSee($message)
        ->assertSee('Start import');
    Queue::assertNothingPushed();
})->with([
    'year missing' => [fn () => Http::fake(['*' => Http::response('<p>none</p>')]), 'KPM has no calendar PDF for 2027 on its page. Upload the PDF instead.'],
    'site down' => [fn () => Http::fake(['*' => Http::response('', 503)]), 'The KPM website returned HTTP 503. Try again later or upload the PDF.'],
    'not a pdf' => [fn () => Http::fake([KPM_PAGE => Http::response('<a href="/Kalendar%202027.pdf">x</a>'), '*' => Http::response('<html>')]), 'KPM did not return a usable PDF. Upload the PDF instead.'],
]);

test('an uploaded PDF is used without calling KPM', function () {
    Queue::fake();
    Http::fake();

    Livewire::test(KpmCalendarImport::class, ['year' => 2028])
        ->set('file', UploadedFile::fake()->createWithContent('kalendar.pdf', "%PDF-1.4\n%%EOF"))
        ->call('start')
        ->assertHasNoErrors();

    Http::assertNothingSent();
    Queue::assertPushed(ExtractSchoolHolidayPdf::class, fn (ExtractSchoolHolidayPdf $job): bool => $job->year === 2028 && $job->sourceUrl === null);
});

test('only pdf uploads are accepted and only admins can import', function () {
    Queue::fake();

    Livewire::test(KpmCalendarImport::class, ['year' => 2027])
        ->set('file', UploadedFile::fake()->create('a.csv', 1, 'text/csv'))
        ->call('start')
        ->assertHasErrors('file');
    auth()->logout();
    Livewire::test(KpmCalendarImport::class, ['year' => 2027])->call('start')->assertForbidden();
    Queue::assertNothingPushed();
});

test('extraction saves drafts with state exceptions and merged festival days', function () {
    Storage::put('school-holidays/a.pdf', '%PDF');
    SchoolHolidayPdfExtractionAgent::fake([['rows' => [
        kpmRow(),
        kpmFestival('B', '2027-10-27', ['except_states' => ['SWK']]),
        kpmFestival('B', '2027-10-28', ['except_states' => ['SWK']]),
        kpmFestival('B', '2027-10-28', ['only_states' => ['SWK']]),
    ]]]);

    ExtractSchoolHolidayPdf::dispatchSync(2027, 'school-holidays/a.pdf', 'https://www.moe.gov.my/a.pdf');

    $break = SchoolHoliday::query()->where('type', 'term_break')->sole();
    $merged = SchoolHoliday::query()->whereDate('start_date', '2027-10-27')->sole();
    $sarawak = SchoolHoliday::query()->where('type', 'festival')->whereDate('start_date', '2027-10-28')->sole();

    expect($break->status)->toBe('draft')
        ->and($break->state_codes)->toBe(['KDH', 'KTN', 'TRG'])
        ->and($break->source_url)->toBe('https://www.moe.gov.my/a.pdf')
        ->and($merged->end_date->toDateString())->toBe('2027-10-28')
        ->and($merged->state_codes)->not->toContain('SWK')->toHaveCount(12)
        ->and($sarawak->state_codes)->toBe(['SWK'])
        ->and(AuditLog::query()->where('action', 'school_holiday_import_completed')->count())->toBe(1);
    Storage::assertMissing('school-holidays/a.pdf');
    Livewire::test(KpmCalendarImport::class, ['year' => 2027])
        ->assertSee('Import finished')
        ->assertSee('3 drafts added')
        ->assertSee('Kumpulan B has 0 term breaks; 4 were expected.')
        ->call('dismiss')
        ->assertRedirect(route('admin.school-holidays.index', ['year' => 2027]));
    expect(app(SchoolHolidayImportService::class)->status(2027))->toBeNull();
});

test('bad rows are skipped and misread dates are flagged', function () {
    $result = app(SchoolHolidayImportService::class)->import(2027, [
        kpmRow(['end_date' => '2027-03-18']),
        kpmRow(['start_date' => '2026-03-05']),
        kpmRow(['start_date' => '05.03.2027']),
        kpmFestival('A', '2027-10-27', ['only_states' => ['SWK']]),
        'garbage',
    ], null);

    expect($result['created'])->toBe(1)
        ->and(collect($result['problems'])->filter(fn (string $problem): bool => str_contains($problem, 'skipped')))->toHaveCount(4)
        ->and(SchoolHoliday::query()->sole()->source_note)->toContain('CHECK DATES: the PDF says 9 days but these dates cover 14.');
});

test('importing a stored calendar adds nothing and reports amended dates', function () {
    $this->seed(SchoolHolidaySeeder::class);
    $rows = SchoolHoliday::query()->where('year', 2027)->get()->map(fn (SchoolHoliday $stored): array => kpmRow([
        'name' => $stored->name,
        'type' => $stored->type,
        'group' => $stored->school_group,
        'start_date' => $stored->start_date->toDateString(),
        'end_date' => $stored->end_date->toDateString(),
        'printed_days' => null,
        'only_states' => $stored->state_codes,
    ]))->all();
    $imports = app(SchoolHolidayImportService::class);

    expect($imports->import(2027, $rows, null))->toBe(['created' => 0, 'existing' => 22, 'problems' => []]);

    $result = $imports->import(2027, [kpmRow(['end_date' => '2027-03-14', 'printed_days' => 10])], null);

    expect($result['created'])->toBe(0)
        ->and($result['problems'][0] ?? '')->not->toBe('')
        ->and(implode(' ', $result['problems']))->toContain('Cuti Penggal 1 (Kumpulan A, 2027-03-05) differs from the stored record.')
        ->and(SchoolHoliday::query()->count())->toBe(39);
});

test('a failed extraction is shown to the admin', function () {
    Storage::put('school-holidays/a.pdf', '%PDF');
    SchoolHolidayPdfExtractionAgent::fake([['rows' => []]]);

    expect(fn () => ExtractSchoolHolidayPdf::dispatchSync(2027, 'school-holidays/a.pdf'))->toThrow(RuntimeException::class);
    Livewire::test(KpmCalendarImport::class, ['year' => 2027])
        ->assertSee('Import failed')
        ->assertSee('No school holidays were found in the PDF.')
        ->call('dismiss')
        ->assertNoRedirect()
        ->assertSee('Start import');
    Storage::assertMissing('school-holidays/a.pdf');
});

test('a rejected Gemini key gets a clear message', function () {
    (new ExtractSchoolHolidayPdf(2027, 'school-holidays/a.pdf'))->failed(new RuntimeException('HTTP 400: API key not valid. Please pass a valid API key.'));

    expect(app(SchoolHolidayImportService::class)->status(2027)['message'])->toContain('Set GEMINI_API_KEY in .env');
});
