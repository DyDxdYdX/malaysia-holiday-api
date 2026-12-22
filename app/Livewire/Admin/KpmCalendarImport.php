<?php

namespace App\Livewire\Admin;

use App\Jobs\ExtractSchoolHolidayPdf;
use App\Services\Holidays\KpmCalendarFetcher;
use App\Services\Holidays\SchoolHolidayImportService;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use RuntimeException;

class KpmCalendarImport extends Component
{
    use WithFileUploads;

    public bool $open = false;

    public string $year = '';

    public ?TemporaryUploadedFile $file = null;

    /**
     * The year being imported, which can differ from the year typed in the form.
     */
    #[Locked]
    public int $importYear;

    public function mount(int $year, SchoolHolidayImportService $imports): void
    {
        $this->year = (string) $year;
        $this->importYear = $year;
        // Reopen after a page reload, so a running import or an unread result is not missed.
        $this->open = $imports->status($year) !== null;
    }

    /**
     * Queue AI extraction of a KPM calendar, from an uploaded PDF or the KPM website.
     */
    public function start(KpmCalendarFetcher $kpm, SchoolHolidayImportService $imports, AuditLogger $auditLogger): void
    {
        abort_unless(request()->user()?->role === 'admin', 403);

        $this->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
            'file' => ['nullable', File::types(['pdf'])->max(10 * 1024)],
        ]);
        $year = (int) $this->year;
        $sourceUrl = null;

        if ($this->file !== null) {
            $path = $this->file->store('school-holidays');
        } else {
            try {
                ['url' => $sourceUrl, 'contents' => $contents] = $kpm->fetch($year);
            } catch (RuntimeException $exception) {
                $this->addError('year', $exception->getMessage());

                return;
            }

            $path = 'school-holidays/'.Str::uuid().'.pdf';
            Storage::put($path, $contents);
        }

        $auditLogger->logFromRequest(
            request: request(),
            action: 'school_holiday_import_started',
            entityType: 'school_holiday',
            newValues: ['year' => $year, 'source_url' => $sourceUrl],
        );
        $this->importYear = $year;
        $this->reset('file');
        $imports->setStatus($year, 'pending', __('Reading the :year calendar', ['year' => $year]));
        ExtractSchoolHolidayPdf::dispatch($year, $path, $sourceUrl);
    }

    /**
     * Clear a finished import. A running import is left alone.
     */
    public function dismiss(SchoolHolidayImportService $imports): void
    {
        $state = $imports->status($this->importYear)['state'] ?? null;

        if ($state === null || $state === 'pending') {
            return;
        }

        $imports->clearStatus($this->importYear);

        if ($state === 'completed') {
            $this->redirectRoute('admin.school-holidays.index', ['year' => $this->importYear], navigate: true);
        }
    }

    public function render(SchoolHolidayImportService $imports): View
    {
        return view('livewire.admin.kpm-calendar-import', [
            'status' => $imports->status($this->importYear),
        ]);
    }
}
