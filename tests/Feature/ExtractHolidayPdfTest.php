<?php

use App\Ai\Agents\HolidayPdfExtractionAgent;
use App\Jobs\ExtractHolidayPdf;
use App\Livewire\Admin\BatchShow;
use App\Models\AuditLog;
use App\Models\Holiday;
use App\Models\HolidayImportBatch;
use App\Models\HolidayImportRow;
use App\Models\HolidaySource;
use App\Models\User;
use App\Services\Holidays\HolidayImportService;
use App\Support\MalaysiaStates;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * Build a 16-column JPM state grid map with the given checked codes set to true.
 *
 * @param  list<string>  $checked
 * @return array<string, bool>
 */
function pdfStateGrid(array $checked): array
{
    $grid = [];

    foreach (MalaysiaStates::pdfCodes() as $code) {
        $grid[$code] = in_array($code, $checked, true);
    }

    return $grid;
}

test('holiday pdf extraction schema includes all 16 state columns in jpm order', function () {
    $schema = (new HolidayPdfExtractionAgent)->schema(new JsonSchemaTypeFactory);
    $rowSchema = $schema['rows']->toArray()['items'];

    expect($rowSchema['properties'])->toHaveKey('states')
        ->and(array_keys($rowSchema['properties']['states']['properties']))->toBe(MalaysiaStates::pdfCodes());
});

test('pdf extraction queues a job for pdf sources', function () {
    Queue::fake();
    Storage::fake();

    $user = User::factory()->create(['role' => 'admin']);
    Storage::put('sources/hka-2026.pdf', 'fake pdf content');
    $source = HolidaySource::create([
        'year' => 2026,
        'source_name' => 'JPM PDF 2026',
        'source_type' => 'federal_pdf',
        'file_path' => 'sources/hka-2026.pdf',
        'status' => 'draft',
        'uploaded_by' => $user->id,
        'uploaded_at' => now(),
    ]);

    $response = $this->actingAs($user)
        ->post(route('admin.sources.import.pdf', $source));

    $batch = HolidayImportBatch::query()->firstOrFail();

    $response->assertRedirect(route('admin.batches.show', $batch));
    Queue::assertPushed(ExtractHolidayPdf::class, fn (ExtractHolidayPdf $job): bool => $job->batchId === $batch->id);

    expect($batch->refresh())
        ->import_method->toBe('pdf_ai')
        ->provider->toBe('gemini')
        ->model->toBe(config('ai.holiday_pdf_extraction_model'))
        ->status->toBe('draft');
});

test('pending pdf extraction batch shows loading state and refreshes', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $source = HolidaySource::create([
        'year' => 2026,
        'source_name' => 'JPM PDF 2026',
        'source_type' => 'federal_pdf',
        'file_path' => 'sources/hka-2026.pdf',
        'status' => 'draft',
        'uploaded_by' => $user->id,
        'uploaded_at' => now(),
    ]);
    $batch = HolidayImportBatch::create([
        'holiday_source_id' => $source->id,
        'year' => 2026,
        'status' => 'draft',
        'import_method' => 'pdf_ai',
        'provider' => 'gemini',
        'model' => 'gemini-2.5-flash-lite',
        'started_at' => now(),
        'imported_by' => $user->id,
        'imported_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('admin.batches.show', $batch))
        ->assertOk()
        ->assertHeader('Refresh', '5')
        ->assertSee('PDF extraction in progress');
});

test('completed pdf extraction batch does not keep refreshing', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $source = HolidaySource::create([
        'year' => 2026,
        'source_name' => 'JPM PDF 2026',
        'source_type' => 'federal_pdf',
        'file_path' => 'sources/hka-2026.pdf',
        'status' => 'draft',
        'uploaded_by' => $user->id,
        'uploaded_at' => now(),
    ]);
    $batch = HolidayImportBatch::create([
        'holiday_source_id' => $source->id,
        'year' => 2026,
        'status' => 'review_required',
        'import_method' => 'pdf_ai',
        'provider' => 'gemini',
        'model' => 'gemini-2.5-flash-lite',
        'started_at' => now(),
        'completed_at' => now(),
        'imported_by' => $user->id,
        'imported_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('admin.batches.show', $batch))
        ->assertOk()
        ->assertHeaderMissing('Refresh')
        ->assertDontSee('PDF extraction in progress');
});

test('pdf extraction rejects non pdf sources', function () {
    Queue::fake();

    $user = User::factory()->create(['role' => 'admin']);
    $source = HolidaySource::create([
        'year' => 2026,
        'source_name' => 'CSV Source',
        'source_type' => 'admin_csv',
        'file_path' => 'sources/holidays.csv',
        'status' => 'draft',
        'uploaded_by' => $user->id,
        'uploaded_at' => now(),
    ]);

    $this->actingAs($user)
        ->post(route('admin.sources.import.pdf', $source))
        ->assertStatus(422);

    Queue::assertNothingPushed();
});

test('pdf extraction job stores ai rows states warnings counts and draft holidays', function () {
    Storage::fake();
    Storage::put('sources/hka-2026.pdf', 'fake pdf content');

    $user = User::factory()->create(['role' => 'admin']);
    $source = HolidaySource::create([
        'year' => 2026,
        'source_name' => 'JPM PDF 2026',
        'source_type' => 'federal_pdf',
        'file_path' => 'sources/hka-2026.pdf',
        'status' => 'draft',
        'uploaded_by' => $user->id,
        'uploaded_at' => now(),
    ]);
    $batch = HolidayImportBatch::create([
        'holiday_source_id' => $source->id,
        'year' => 2026,
        'status' => 'draft',
        'import_method' => 'pdf_ai',
        'provider' => 'gemini',
        'model' => 'gemini-2.5-flash-lite',
        'started_at' => now(),
        'imported_by' => $user->id,
        'imported_at' => now(),
    ]);

    HolidayPdfExtractionAgent::fake([[
        'rows' => [
            [
                'row_number' => 4,
                'year' => 2026,
                'name' => 'Pesta Kaamatan',
                'date' => '2026-05-30',
                'day_name' => 'Sabtu',
                'marker' => 'N',
                'scope' => 'state',
                'states' => pdfStateGrid(['LBN', 'SBH']),
                'is_subject_to_change' => false,
                'source' => [
                    'page_number' => 4,
                    'table_title' => 'JADUAL HARI KELEPASAN AM PERSEKUTUAN DAN NEGERI 2026',
                    'raw_row_text' => 'Pesta Kaamatan (N) 30 Mei Sabtu',
                    'raw_marker' => 'N',
                ],
                'warnings' => [],
                'confidence' => 0.98,
            ],
            [
                'row_number' => 5,
                'year' => 2026,
                'name' => 'Hari Kebangsaan',
                'date' => '2026-08-31',
                'day_name' => 'Isnin',
                'marker' => 'P',
                'scope' => 'federal',
                'states' => pdfStateGrid(MalaysiaStates::pdfCodes()),
                'is_subject_to_change' => true,
                'source' => [
                    'page_number' => 5,
                    'table_title' => 'JADUAL HARI KELEPASAN AM PERSEKUTUAN DAN NEGERI 2026',
                    'raw_row_text' => 'Hari Kebangsaan * (P) 31 Ogos Isnin',
                    'raw_marker' => 'P',
                ],
                'warnings' => ['Date was marked as subject to change.'],
                'confidence' => 0.74,
            ],
        ],
        'extraction_notes' => 'Extracted from table.',
    ]]);

    (new ExtractHolidayPdf($batch->id))->handle(app(HolidayImportService::class));

    $firstRow = HolidayImportRow::query()->orderBy('row_number')->firstOrFail();
    $firstHoliday = Holiday::query()->orderBy('date')->firstOrFail();

    expect($batch->refresh())
        ->status->toBe('review_required')
        ->total_rows->toBe(2)
        ->valid_rows->toBe(2)
        ->warning_rows->toBe(1)
        ->invalid_rows->toBe(0)
        ->ai_raw_response->toBeArray()
        ->and($batch->refresh()->ai_raw_response['extraction_notes'] ?? null)->toBe('Extracted from table.')
        ->and(HolidayImportRow::query()->count())->toBe(2)
        ->and(Holiday::query()->where('status', 'draft')->count())->toBe(2)
        ->and(AuditLog::query()->where('action', 'pdf_parse_completed')->exists())->toBeTrue()
        ->and($firstRow->warnings)->toBe([])
        ->and($firstHoliday->stateCodes())->toBe(['LBN', 'SBH']);

    HolidayPdfExtractionAgent::assertPrompted(fn ($prompt): bool => $prompt->attachments->isNotEmpty());
});

test('pdf extraction extracts checked states cleans markers and preserves unchecked columns', function () {
    Storage::fake();
    Storage::put('sources/hka-2025.pdf', 'fake pdf content');

    $user = User::factory()->create(['role' => 'admin']);
    $source = HolidaySource::create([
        'year' => 2025,
        'source_name' => 'JPM PDF 2025',
        'source_type' => 'federal_pdf',
        'file_path' => 'sources/hka-2025.pdf',
        'status' => 'draft',
        'uploaded_by' => $user->id,
        'uploaded_at' => now(),
    ]);
    $batch = HolidayImportBatch::create([
        'holiday_source_id' => $source->id,
        'year' => 2025,
        'status' => 'draft',
        'import_method' => 'pdf_ai',
        'provider' => 'gemini',
        'model' => 'gemini-2.5-flash-lite',
        'started_at' => now(),
        'imported_by' => $user->id,
        'imported_at' => now(),
    ]);

    $deepavaliStates = array_values(array_diff(MalaysiaStates::pdfCodes(), ['SWK']));

    HolidayPdfExtractionAgent::fake([[
        'rows' => [
            [
                'row_number' => 45,
                'year' => 2025,
                'name' => 'Hari Deepavali * (P)',
                'date' => '2025-10-20',
                'day_name' => 'Isnin',
                'marker' => 'P',
                'scope' => 'federal',
                'states' => pdfStateGrid($deepavaliStates),
                'is_subject_to_change' => false,
                'source' => [
                    'page_number' => 6,
                    'table_title' => 'JADUAL HARI KELEPASAN AM PERSEKUTUAN DAN NEGERI 2025',
                    'raw_row_text' => 'Hari Deepavali * (P) 20 Oktober Isnin',
                    'raw_marker' => 'P',
                ],
                'warnings' => [],
                'confidence' => 0.98,
            ],
        ],
        'extraction_notes' => 'Extracted from combined table.',
    ]]);

    (new ExtractHolidayPdf($batch->id))->handle(app(HolidayImportService::class));

    $row = HolidayImportRow::query()->firstOrFail();
    $holiday = Holiday::query()->firstOrFail();

    expect($row->raw_payload)
        ->name->toBe('Hari Deepavali')
        ->state_codes->toBe($deepavaliStates)
        ->is_subject_to_change->toBeTrue()
        ->warnings->toBe([])
        ->confidence->toBe(0.98)
        ->and($row->normalized_payload)
        ->name->toBe('Hari Deepavali')
        ->state_codes->toBe(implode(',', $deepavaliStates))
        ->is_subject_to_change->toBeTrue()
        ->source_note->toContain('Page 6')
        ->and($holiday->name)->toBe('Hari Deepavali')
        ->and($holiday->stateCodes())->not->toContain('SWK')
        ->and($holiday->stateCodes())->toHaveCount(15)
        ->and($holiday->is_subject_to_change)->toBeTrue();
});

test('pdf extraction merges split federal and state rows for the same holiday date and name', function () {
    Storage::fake();
    Storage::put('sources/hka-2023.pdf', 'fake pdf content');

    $user = User::factory()->create(['role' => 'admin']);
    $source = HolidaySource::create([
        'year' => 2023,
        'source_name' => 'JPM PDF 2023',
        'source_type' => 'federal_pdf',
        'file_path' => 'sources/hka-2023.pdf',
        'status' => 'draft',
        'uploaded_by' => $user->id,
        'uploaded_at' => now(),
    ]);
    $batch = HolidayImportBatch::create([
        'holiday_source_id' => $source->id,
        'year' => 2023,
        'status' => 'draft',
        'import_method' => 'pdf_ai',
        'provider' => 'gemini',
        'model' => 'gemini-2.5-flash-lite',
        'started_at' => now(),
        'imported_by' => $user->id,
        'imported_at' => now(),
    ]);

    HolidayPdfExtractionAgent::fake([[
        'rows' => [
            [
                'row_number' => 7,
                'year' => 2023,
                'name' => 'Hari Raya Qurban (Hari Kedua) *',
                'date' => '2023-06-30',
                'day_name' => 'Jumaat',
                'marker' => 'P',
                'scope' => 'federal',
                'states' => pdfStateGrid(['KTN', 'TRG']),
                'is_subject_to_change' => true,
                'source' => [
                    'page_number' => 1,
                    'table_title' => 'JADUAL HARI KELEPASAN AM PERSEKUTUAN 2023',
                    'raw_row_text' => 'Hari Raya Qurban (Hari Kedua) * 30 Jun Jumaat',
                    'raw_marker' => 'P',
                ],
                'warnings' => [],
                'confidence' => 0.96,
            ],
            [
                'row_number' => 20,
                'year' => 2023,
                'name' => 'Hari Raya Qurban (Hari Kedua)',
                'date' => '2023-06-30',
                'day_name' => 'Jumaat',
                'marker' => 'N',
                'scope' => 'state',
                'states' => pdfStateGrid(['KDH', 'PLS']),
                'is_subject_to_change' => false,
                'source' => [
                    'page_number' => 3,
                    'table_title' => 'JADUAL HARI KELEPASAN AM NEGERI 2023',
                    'raw_row_text' => 'Hari Raya Qurban (Hari Kedua) * 30 Jun Jumaat',
                    'raw_marker' => 'N',
                ],
                'warnings' => [],
                'confidence' => 0.91,
            ],
        ],
        'extraction_notes' => 'Extracted from separate tables.',
    ]]);

    (new ExtractHolidayPdf($batch->id))->handle(app(HolidayImportService::class));

    $holiday = Holiday::query()->firstOrFail();

    expect($batch->refresh())
        ->total_rows->toBe(1)
        ->valid_rows->toBe(1)
        ->invalid_rows->toBe(0)
        ->and($holiday->name)->toBe('Hari Raya Qurban (Hari Kedua)')
        ->and($holiday->scope)->toBe('federal_and_state')
        ->and($holiday->type)->toBe('custom')
        ->and($holiday->is_subject_to_change)->toBeTrue()
        ->and($holiday->stateCodes())->toBe(['KDH', 'KTN', 'PLS', 'TRG']);
});

test('batch review displays manual state review prompt when ai returns no states', function () {
    Storage::fake();
    Storage::put('sources/hka-2026.pdf', 'fake pdf content');

    $user = User::factory()->create(['role' => 'admin']);
    $source = HolidaySource::create([
        'year' => 2026,
        'source_name' => 'JPM PDF 2026',
        'source_type' => 'federal_pdf',
        'file_path' => 'sources/hka-2026.pdf',
        'status' => 'draft',
        'uploaded_by' => $user->id,
        'uploaded_at' => now(),
    ]);
    $batch = HolidayImportBatch::create([
        'holiday_source_id' => $source->id,
        'year' => 2026,
        'status' => 'draft',
        'import_method' => 'pdf_ai',
        'provider' => 'gemini',
        'model' => 'gemini-2.5-flash-lite',
        'started_at' => now(),
        'imported_by' => $user->id,
        'imported_at' => now(),
    ]);

    HolidayPdfExtractionAgent::fake([[
        'rows' => [
            [
                'row_number' => 1,
                'year' => 2026,
                'name' => 'Tahun Baharu Cina',
                'date' => '2026-02-17',
                'day_name' => 'Selasa',
                'marker' => 'P',
                'scope' => 'federal',
                'states' => pdfStateGrid([]),
                'is_subject_to_change' => false,
                'source' => [
                    'page_number' => 1,
                    'table_title' => 'JADUAL HARI KELEPASAN AM PERSEKUTUAN 2026',
                    'raw_row_text' => '1 Tahun Baharu Cina 17 Februari Selasa',
                    'raw_marker' => 'P',
                ],
                'warnings' => [],
                'confidence' => 0.98,
            ],
        ],
        'extraction_notes' => 'Extracted from table.',
    ]]);

    (new ExtractHolidayPdf($batch->id))->handle(app(HolidayImportService::class));

    expect(HolidayImportRow::query()->firstOrFail()->warnings)
        ->toContain('State applicability requires manual review.')
        ->and(Holiday::query()->firstOrFail()->stateCodes())->toBe([]);

    $this->actingAs($user)
        ->get(route('admin.batches.show', $batch->refresh()))
        ->assertOk()
        ->assertSee('State applicability requires manual review.');

    Livewire::test(BatchShow::class, ['batch' => $batch])
        ->assertSeeInOrder(array_values(MalaysiaStates::pdfColumns()))
        ->assertSee('KUL')
        ->assertSee('SBH');
});
