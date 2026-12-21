<?php

namespace App\Jobs;

use App\Ai\Agents\HolidayPdfExtractionAgent;
use App\Models\HolidayImportBatch;
use App\Services\Holidays\HolidayImportService;
use App\Support\AuditLogger;
use App\Support\MalaysiaStates;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Files\Document;
use Throwable;

class ExtractHolidayPdf implements ShouldQueue
{
    use Queueable;

    public int $timeout = 360;

    public int $tries = 2;

    /**
     * Create a new job instance.
     */
    public function __construct(public int $batchId) {}

    /**
     * Execute the job.
     */
    public function handle(
        HolidayImportService $imports,
        ?AuditLogger $auditLogger = null,
    ): void {
        $auditLogger ??= app(AuditLogger::class);
        $batch = HolidayImportBatch::query()
            ->with('source')
            ->findOrFail($this->batchId);

        if ($batch->source->file_path === null) {
            $imports->markFailed($batch, 'The source does not have a stored PDF file.');
            $auditLogger->logSystem(
                action: 'pdf_parse_completed',
                entityType: 'holiday_import_batch',
                entityId: $batch->id,
                newValues: ['status' => 'rejected', 'failure_reason' => 'The source does not have a stored PDF file.'],
            );

            return;
        }

        $model = config('ai.holiday_pdf_extraction_model', 'gemini-2.5-flash-lite');
        $agent = new HolidayPdfExtractionAgent;
        $response = $agent->prompt(
            prompt: $this->prompt($batch),
            attachments: [
                Document::fromStorage($batch->source->file_path),
            ],
            provider: Lab::Gemini,
            model: $model,
            timeout: $this->timeout,
        );
        $responsePayload = $this->prepareExtractedRows($response->toArray());

        $batch->update([
            'ai_raw_response' => $responsePayload,
        ]);

        $imports->completePendingBatch($batch, $this->rowsFromResponse($responsePayload));
        $auditLogger->logSystem(
            action: 'pdf_parse_completed',
            entityType: 'holiday_import_batch',
            entityId: $batch->id,
            newValues: [
                'status' => $batch->fresh()?->status,
                'total_rows' => $batch->fresh()?->total_rows,
                'valid_rows' => $batch->fresh()?->valid_rows,
                'invalid_rows' => $batch->fresh()?->invalid_rows,
            ],
        );
    }

    public function failed(Throwable $exception): void
    {
        $batch = HolidayImportBatch::query()->find($this->batchId);

        if ($batch !== null) {
            app(HolidayImportService::class)->markFailed($batch, $exception->getMessage());
            app(AuditLogger::class)->logSystem(
                action: 'pdf_parse_completed',
                entityType: 'holiday_import_batch',
                entityId: $batch->id,
                newValues: ['status' => 'rejected', 'failure_reason' => $exception->getMessage()],
            );
        }
    }

    private function prompt(HolidayImportBatch $batch): string
    {
        return "Extract all public holiday rows and their exact per-state checkmark applicability for source year {$batch->year}. Verify each row's 16 state columns visually from left to right (KUL to TRG).";
    }

    /**
     * @param  array<string, mixed>  $response
     * @return array<string, mixed>
     */
    private function prepareExtractedRows(array $response): array
    {
        $rows = is_array($response['rows'] ?? null) ? $response['rows'] : [];
        $prepared = [];
        $indexByKey = [];

        foreach ($rows as $index => $rawRow) {
            $row = is_array($rawRow) ? $rawRow : [];
            $rowNumber = (int) ($row['row_number'] ?? $index + 1);
            $source = is_array($row['source'] ?? null) ? $row['source'] : [];
            $rawText = (string) ($source['raw_row_text'] ?? '');
            $rawName = (string) ($row['name'] ?? '');
            $cleanName = $this->cleanName($row['name'] ?? null);
            $marker = $this->normalizeMarker($row['marker'] ?? null);
            $scope = $this->scopeFromMarker($marker, $row['scope'] ?? null);
            $states = $this->extractStates($row['states'] ?? null, $row['state_codes'] ?? null);
            $stateCodes = array_keys(array_filter($states));

            $normalizedRow = [
                'row_number' => $rowNumber,
                'year' => $row['year'] ?? null,
                'name' => $cleanName,
                'date' => is_string($row['date'] ?? null) ? trim($row['date']) : ($row['date'] ?? null),
                'day_name' => $row['day_name'] ?? null,
                'marker' => $marker,
                'scope' => $scope,
                'states' => $states,
                'state_codes' => $stateCodes,
                'type' => $this->typeFromMarker($marker, $scope),
                'is_subject_to_change' => (bool) ($row['is_subject_to_change'] ?? false)
                    || str_contains($rawName, '*')
                    || str_contains($rawText, '*'),
                'source' => $row['source'] ?? null,
                'warnings' => $this->stringList($row['warnings'] ?? []),
                'confidence' => $this->confidence($row['confidence'] ?? null),
            ];

            $mergeKey = $this->mergeKey($normalizedRow);

            if ($mergeKey !== null && isset($indexByKey[$mergeKey])) {
                $existingIndex = $indexByKey[$mergeKey];
                $prepared[$existingIndex] = $this->mergeRows($prepared[$existingIndex], $normalizedRow);

                continue;
            }

            if ($mergeKey !== null) {
                $indexByKey[$mergeKey] = count($prepared);
            }

            $prepared[] = $normalizedRow;
        }

        $response['rows'] = array_values(array_map(function (array $row): array {
            if ($row['state_codes'] === []) {
                $row['warnings'] = array_values(array_unique(array_merge(
                    $row['warnings'],
                    ['State applicability requires manual review.'],
                )));
            }

            return $row;
        }, $prepared));

        return $response;
    }

    /**
     * @param  array<string, mixed>  $response
     * @return list<array<string, mixed>>
     */
    private function rowsFromResponse(array $response): array
    {
        $rows = is_array($response['rows'] ?? null) ? $response['rows'] : [];

        return array_values(array_map(function (mixed $row, int $index): array {
            $payload = is_array($row) ? $row : [];

            return [
                'row_number' => (int) ($payload['row_number'] ?? $index + 1),
                'raw_payload' => $payload,
                'normalized_payload' => [
                    'year' => $payload['year'] ?? null,
                    'state_codes' => is_array($payload['state_codes'] ?? null)
                        ? implode(',', $payload['state_codes'])
                        : ($payload['state_codes'] ?? ($payload['state_code'] ?? null)),
                    'name' => $payload['name'] ?? null,
                    'date' => $payload['date'] ?? null,
                    'scope' => $payload['scope'] ?? null,
                    'type' => $payload['type'] ?? null,
                    'is_subject_to_change' => $payload['is_subject_to_change'] ?? false,
                    'source_note' => $payload['source_note'] ?? $this->sourceNote($payload['source'] ?? null),
                ],
                'errors' => [],
                'warnings' => is_array($payload['warnings'] ?? null) ? $payload['warnings'] : [],
                'confidence' => $payload['confidence'] ?? null,
            ];
        }, $rows, array_keys($rows)));
    }

    private function sourceNote(mixed $source): ?string
    {
        if (! is_array($source)) {
            return null;
        }

        $parts = array_filter([
            $source['table_title'] ?? null,
            isset($source['page_number']) ? 'Page '.$source['page_number'] : null,
            $source['raw_marker'] ?? null,
            $source['raw_row_text'] ?? null,
        ], fn (mixed $part): bool => is_string($part) && trim($part) !== '');

        return $parts === [] ? null : implode(' | ', $parts);
    }

    private function scopeFromMarker(mixed $marker, mixed $scope): string
    {
        return match ($marker) {
            'P' => 'federal',
            'N' => 'state',
            'P/N' => 'federal_and_state',
            default => in_array($scope, ['federal', 'state', 'federal_and_state'], true) ? $scope : 'state',
        };
    }

    private function typeFromMarker(mixed $marker, ?string $scope = null): string
    {
        return match ($marker) {
            'P' => 'federal',
            'N' => 'state',
            'P/N' => 'custom',
            default => match ($scope) {
                'federal' => 'federal',
                'state' => 'state',
                default => 'custom',
            },
        };
    }

    private function normalizeMarker(mixed $marker): ?string
    {
        if (! is_string($marker)) {
            return null;
        }

        $normalized = strtoupper(str_replace(' ', '', trim($marker)));

        return in_array($normalized, ['P', 'N', 'P/N'], true) ? $normalized : null;
    }

    private function cleanName(mixed $name): ?string
    {
        if (! is_string($name)) {
            return null;
        }

        $cleaned = preg_replace('/(?:\s*\*|\s*\(\s*P\s*\)\s*\/\s*\(\s*N\s*\)|\s*\(\s*[PN]\s*\))+\s*$/i', '', trim($name));
        $cleaned = trim((string) $cleaned);

        return $cleaned !== '' ? $cleaned : null;
    }

    /**
     * @return array<string, bool>
     */
    private function extractStates(mixed $states, mixed $fallbackStateCodes = null): array
    {
        $grid = [];
        $pdfCodes = MalaysiaStates::pdfCodes();

        if (is_array($states)) {
            $upperStates = array_change_key_case($states, CASE_UPPER);

            foreach ($pdfCodes as $code) {
                $grid[$code] = filter_var($upperStates[$code] ?? false, FILTER_VALIDATE_BOOL);
            }

            return $grid;
        }

        $fallback = $this->parseStateCodes($fallbackStateCodes);

        foreach ($pdfCodes as $code) {
            $grid[$code] = in_array($code, $fallback, true);
        }

        return $grid;
    }

    /**
     * @return list<string>
     */
    private function parseStateCodes(mixed $value): array
    {
        if (is_string($value)) {
            $value = preg_split('/[\s,|]+/', $value) ?: [];
        }

        if (! is_array($value)) {
            return [];
        }

        $valid = MalaysiaStates::pdfCodes();

        return array_values(array_unique(array_filter(array_map(
            fn (mixed $code): string => strtoupper(trim((string) $code)),
            $value,
        ), fn (string $code): bool => in_array($code, $valid, true))));
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function mergeKey(array $row): ?string
    {
        $year = $row['year'] ?? null;
        $date = is_string($row['date'] ?? null) ? trim($row['date']) : '';
        $name = is_string($row['name'] ?? null) ? mb_strtolower(trim($row['name'])) : '';

        if ($year === null || $date === '' || $name === '') {
            return null;
        }

        return "{$year}|{$date}|{$name}";
    }

    /**
     * Merge split Persekutuan/Negeri rows for the same holiday date and name.
     *
     * @param  array<string, mixed>  $existing
     * @param  array<string, mixed>  $incoming
     * @return array<string, mixed>
     */
    private function mergeRows(array $existing, array $incoming): array
    {
        $mergedStates = [];

        foreach (MalaysiaStates::pdfCodes() as $code) {
            $mergedStates[$code] = (bool) ($existing['states'][$code] ?? false)
                || (bool) ($incoming['states'][$code] ?? false);
        }

        $marker = $this->mergeMarkers($existing['marker'], $incoming['marker']);
        $scope = $this->mergeScopes($marker, $existing['scope'], $incoming['scope']);

        return [
            ...$existing,
            'marker' => $marker,
            'scope' => $scope,
            'type' => $this->typeFromMarker($marker, $scope),
            'states' => $mergedStates,
            'state_codes' => array_keys(array_filter($mergedStates)),
            'is_subject_to_change' => (bool) $existing['is_subject_to_change'] || (bool) $incoming['is_subject_to_change'],
            'warnings' => array_values(array_unique(array_merge($existing['warnings'], $incoming['warnings']))),
            'confidence' => min((float) $existing['confidence'], (float) $incoming['confidence']),
        ];
    }

    private function mergeMarkers(?string $first, ?string $second): ?string
    {
        if ($first === 'P/N' || $second === 'P/N') {
            return 'P/N';
        }

        if ($first !== null && $second !== null && $first !== $second) {
            return 'P/N';
        }

        return $first ?? $second;
    }

    private function mergeScopes(?string $marker, string $first, string $second): string
    {
        if ($marker === 'P/N' || ($first !== $second && in_array('federal', [$first, $second], true) && in_array('state', [$first, $second], true))) {
            return 'federal_and_state';
        }

        return $this->scopeFromMarker($marker, $first);
    }

    /**
     * @return list<string>
     */
    private function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn (mixed $warning): string => trim((string) $warning),
            $value,
        )));
    }

    private function confidence(mixed $confidence): float
    {
        if (! is_numeric($confidence)) {
            return 0.0;
        }

        return max(0.0, min(1.0, (float) $confidence));
    }
}
