<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolHoliday;
use App\Support\AuditLogger;
use App\Support\MalaysiaStates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SchoolHolidayController extends Controller
{
    public function index(Request $request): View
    {
        $year = $request->integer('year') ?: now()->year;
        $stateCode = strtoupper(trim($request->string('state_code')->toString()));
        $status = trim($request->string('status')->toString());

        return view('admin.school-holidays.index', [
            'schoolHolidays' => SchoolHoliday::query()
                ->where('year', $year)
                ->when($stateCode !== '', fn ($query) => $query->forState($stateCode))
                ->when($status !== '', fn ($query) => $query->where('status', $status))
                ->orderBy('start_date')
                ->orderBy('school_group')
                ->paginate(50)
                ->withQueryString(),
            'draftCount' => SchoolHoliday::query()->where('year', $year)->where('status', 'draft')->count(),
            'filters' => [
                'year' => (string) $year,
                'state_code' => $stateCode,
                'status' => $status,
            ],
            'stateOptions' => MalaysiaStates::options(),
            'schoolGroups' => MalaysiaStates::schoolGroups(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new SchoolHoliday([
            'year' => now()->year,
            'type' => 'term_break',
            'school_group' => 'B',
            'state_codes' => [],
            'status' => 'draft',
        ]));
    }

    public function edit(SchoolHoliday $schoolHoliday): View
    {
        return $this->form($schoolHoliday);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $schoolHoliday = SchoolHoliday::query()->create($this->validateSchoolHoliday($request));
        $auditLogger->logFromRequest(
            request: $request,
            action: 'school_holiday_created',
            entityType: 'school_holiday',
            entityId: $schoolHoliday->id,
            newValues: $auditLogger->modelSnapshot($schoolHoliday),
        );

        return $this->redirectToYear($schoolHoliday->year, 'School holiday added.');
    }

    public function update(Request $request, SchoolHoliday $schoolHoliday, AuditLogger $auditLogger): RedirectResponse
    {
        $oldValues = $schoolHoliday->toArray();
        $schoolHoliday->update($this->validateSchoolHoliday($request, $schoolHoliday));
        $auditLogger->logFromRequest(
            request: $request,
            action: 'school_holiday_updated',
            entityType: 'school_holiday',
            entityId: $schoolHoliday->id,
            oldValues: $oldValues,
            newValues: $auditLogger->modelSnapshot($schoolHoliday),
        );

        return $this->redirectToYear($schoolHoliday->year, 'School holiday updated.');
    }

    public function destroy(Request $request, SchoolHoliday $schoolHoliday, AuditLogger $auditLogger): RedirectResponse
    {
        $oldValues = $schoolHoliday->toArray();
        $schoolHoliday->delete();
        $auditLogger->logFromRequest(
            request: $request,
            action: 'school_holiday_deleted',
            entityType: 'school_holiday',
            entityId: $schoolHoliday->id,
            oldValues: $oldValues,
        );

        return $this->redirectToYear($schoolHoliday->year, 'School holiday deleted.');
    }

    /**
     * Publish every draft in an academic year.
     */
    public function publish(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $year = (int) $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
        ])['year'];

        $count = DB::transaction(function () use ($request, $auditLogger, $year): int {
            $drafts = SchoolHoliday::query()
                ->where('year', $year)
                ->where('status', 'draft')
                ->lockForUpdate()
                ->get();

            foreach ($drafts as $draft) {
                $draft->update(['status' => 'published']);
                $auditLogger->logFromRequest(
                    request: $request,
                    action: 'school_holiday_published',
                    entityType: 'school_holiday',
                    entityId: $draft->id,
                    oldValues: ['status' => 'draft'],
                    newValues: ['status' => 'published'],
                );
            }

            return $drafts->count();
        });

        return $this->redirectToYear($year, "{$count} school holidays published for {$year}.");
    }

    private function form(SchoolHoliday $schoolHoliday): View
    {
        return view('admin.school-holidays.form', [
            'schoolHoliday' => $schoolHoliday,
            'stateOptions' => MalaysiaStates::options(),
            'schoolGroups' => MalaysiaStates::schoolGroups(),
        ]);
    }

    private function redirectToYear(int $year, string $status): RedirectResponse
    {
        return redirect()
            ->route('admin.school-holidays.index', ['year' => $year])
            ->with('status', $status);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSchoolHoliday(Request $request, ?SchoolHoliday $schoolHoliday = null): array
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(SchoolHoliday::TYPES)],
            'school_group' => ['required', Rule::in(array_keys(MalaysiaStates::schoolGroups()))],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'state_codes' => ['nullable', 'array'],
            'state_codes.*' => ['string', 'distinct', Rule::in(MalaysiaStates::codes())],
            'status' => ['required', Rule::in(SchoolHoliday::STATUSES)],
            'source_url' => ['nullable', 'url:http,https', 'max:2048'],
            'source_note' => ['nullable', 'string', 'max:5000'],
        ]);

        $isDuplicate = SchoolHoliday::query()
            ->where('year', $validated['year'])
            ->where('school_group', $validated['school_group'])
            ->where('name', $validated['name'])
            ->whereDate('start_date', $validated['start_date'])
            ->when($schoolHoliday, fn ($query) => $query->whereKeyNot($schoolHoliday->getKey()))
            ->exists();

        if ($isDuplicate) {
            throw ValidationException::withMessages([
                'name' => __('This group already has a school holiday with the same name and start date.'),
            ]);
        }

        // No state ticked means the whole group. States outside the group stay allowed: KPM moves states between groups.
        $validated['state_codes'] = array_values(($validated['state_codes'] ?? []) ?: MalaysiaStates::schoolGroups()[$validated['school_group']]);

        return $validated;
    }
}
