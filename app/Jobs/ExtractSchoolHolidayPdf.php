<?php

namespace App\Jobs;

use App\Ai\Agents\SchoolHolidayPdfExtractionAgent;
use App\Services\Holidays\SchoolHolidayImportService;
use App\Support\AuditLogger;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Files\Document;
use RuntimeException;
use Throwable;

class ExtractSchoolHolidayPdf implements ShouldQueue
{
    use Queueable;

    public int $timeout = 360;

    public int $tries = 2;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public int $year,
        public string $path,
        public ?string $sourceUrl = null,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(SchoolHolidayImportService $imports, AuditLogger $auditLogger): void
    {
        $response = (new SchoolHolidayPdfExtractionAgent)->prompt(
            prompt: "Extract every school holiday for academic year {$this->year} from this KPM calendar.",
            attachments: [Document::fromStorage($this->path)],
            provider: Lab::Gemini,
            model: config('ai.holiday_pdf_extraction_model', 'gemini-2.5-flash-lite'),
            timeout: $this->timeout,
        )->toArray();

        $rows = is_array($response['rows'] ?? null) ? $response['rows'] : [];

        if ($rows === []) {
            throw new RuntimeException('No school holidays were found in the PDF.');
        }

        $result = $imports->import($this->year, $rows, $this->sourceUrl);
        $imports->setStatus(
            $this->year,
            'completed',
            "{$result['created']} drafts added, {$result['existing']} already stored.",
            $result['problems'],
        );
        $auditLogger->logSystem(
            action: 'school_holiday_import_completed',
            entityType: 'school_holiday',
            newValues: ['year' => $this->year, 'source_url' => $this->sourceUrl, ...$result],
        );
        Storage::delete($this->path);
    }

    public function failed(?Throwable $exception): void
    {
        $reason = $exception?->getMessage() ?? 'Unknown error.';

        app(SchoolHolidayImportService::class)->setStatus(
            $this->year,
            'failed',
            str_contains($reason, 'API key not valid')
                ? 'Google rejected the Gemini API key. Set GEMINI_API_KEY in .env, then restart the queue worker.'
                : $reason,
        );
        app(AuditLogger::class)->logSystem(
            action: 'school_holiday_import_failed',
            entityType: 'school_holiday',
            newValues: ['year' => $this->year, 'source_url' => $this->sourceUrl, 'failure_reason' => $reason],
        );
        Storage::delete($this->path);
    }
}
