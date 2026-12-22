<?php

namespace App\Services\Holidays;

use App\Models\SchoolHoliday;
use App\Support\MalaysiaStates;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SchoolHolidayImportService
{
    /**
     * @return array{state: string, message: string, problems: list<string>, updated_at: int}|null
     */
    public function status(int $year): ?array
    {
        return Cache::get($this->statusKey($year));
    }

    /**
     * @param  list<string>  $problems
     */
    public function setStatus(int $year, string $state, string $message, array $problems = []): void
    {
        Cache::put($this->statusKey($year), [
            'state' => $state,
            'message' => $message,
            'problems' => $problems,
            'updated_at' => now()->timestamp,
        ], now()->addDay());
    }

    public function clearStatus(int $year): void
    {
        Cache::forget($this->statusKey($year));
    }

    /**
     * Save extracted rows as drafts. Records already stored are never changed.
     *
     * @param  array<int, mixed>  $rows
     * @return array{created: int, existing: int, problems: list<string>}
     */
    public function import(int $year, array $rows, ?string $sourceUrl): array
    {
        $problems = [];
        $valid = collect();

        foreach (array_values($rows) as $index => $row) {
            $error = $this->rowError($year, $row);

            if ($error !== null) {
                $problems[] = 'Row '.($index + 1)." skipped: {$error}";

                continue;
            }

            $valid->push($this->normalize($row));
        }

        foreach (array_keys(MalaysiaStates::schoolGroups()) as $group) {
            $breaks = $valid->where('type', 'term_break')->where('school_group', $group)->count();

            if ($breaks !== 4) {
                $problems[] = "Kumpulan {$group} has {$breaks} term breaks; 4 were expected.";
            }
        }

        return DB::transaction(function () use ($year, $valid, $sourceUrl, $problems): array {
            $created = 0;
            $existing = 0;

            foreach ($this->mergeConsecutiveDays($valid) as $row) {
                $sameStart = SchoolHoliday::query()
                    ->where('year', $year)
                    ->where('school_group', $row['school_group'])
                    ->where('type', $row['type'])
                    ->whereDate('start_date', $row['start_date'])
                    ->get();

                if ($sameStart->contains(fn (SchoolHoliday $stored): bool => $this->matches($stored, $row))) {
                    $existing++;

                    continue;
                }

                if ($sameStart->contains('name', $row['name'])) {
                    $problems[] = "{$row['name']} (Kumpulan {$row['school_group']}, {$row['start_date']}) differs from the stored record. Compare it with the PDF.";

                    continue;
                }

                SchoolHoliday::query()->create([
                    ...collect($row)->except('warnings')->all(),
                    'year' => $year,
                    'status' => 'draft',
                    'source_url' => $sourceUrl,
                    'source_note' => implode(' ', ["Read by AI from the KPM {$year} calendar.", ...$row['warnings']]),
                ]);
                $created++;
            }

            return ['created' => $created, 'existing' => $existing, 'problems' => $problems];
        });
    }

    private function rowError(int $year, mixed $row): ?string
    {
        if (! is_array($row)) {
            return 'unreadable row.';
        }

        $validator = Validator::make($row, [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(SchoolHoliday::TYPES)],
            'group' => ['required', Rule::in(array_keys(MalaysiaStates::schoolGroups()))],
            'start_date' => ['required', 'date_format:Y-m-d', "after_or_equal:{$year}-01-01", "before_or_equal:{$year}-12-31"],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'printed_days' => ['nullable', 'integer'],
            'only_states' => ['nullable', 'array'],
            'except_states' => ['nullable', 'array'],
            'only_states.*' => [Rule::in(MalaysiaStates::codes())],
            'except_states.*' => [Rule::in(MalaysiaStates::codes())],
            'warnings' => ['nullable', 'array'],
            'warnings.*' => ['string'],
        ]);

        if ($validator->fails()) {
            return $validator->errors()->first();
        }

        return $this->stateCodes($row) === [] ? 'no state left in the group.' : null;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{name: string, type: string, school_group: string, start_date: string, end_date: string, state_codes: list<string>, warnings: list<string>}
     */
    private function normalize(array $row): array
    {
        $warnings = $row['warnings'] ?? [];
        $days = (int) Carbon::parse($row['start_date'])->diffInDays($row['end_date']) + 1;

        // The PDF prints a day count beside each break, which exposes a misread date.
        if (isset($row['printed_days']) && (int) $row['printed_days'] !== $days) {
            $warnings[] = "CHECK DATES: the PDF says {$row['printed_days']} days but these dates cover {$days}.";
        }

        return [
            'name' => trim($row['name']),
            'type' => $row['type'],
            'school_group' => $row['group'],
            'start_date' => $row['start_date'],
            'end_date' => $row['end_date'],
            'state_codes' => $this->stateCodes($row),
            'warnings' => $warnings,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return list<string>
     */
    private function stateCodes(array $row): array
    {
        $codes = MalaysiaStates::schoolGroups()[$row['group']];

        if (($row['only_states'] ?? []) !== []) {
            $codes = array_intersect($codes, $row['only_states']);
        }

        return array_values(array_diff($codes, $row['except_states'] ?? []));
    }

    /**
     * Join festival days that follow each other, because the PDF lists them one date at a time.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function mergeConsecutiveDays(Collection $rows): array
    {
        $merged = [];
        $lastIndexByKey = [];

        foreach ($rows->sortBy('start_date') as $row) {
            $key = implode('|', [$row['type'], $row['school_group'], $row['name'], implode(',', $row['state_codes'])]);
            $last = $lastIndexByKey[$key] ?? null;

            if ($last !== null && $row['type'] === 'festival'
                && $row['start_date'] <= Carbon::parse($merged[$last]['end_date'])->addDay()->toDateString()) {
                $merged[$last]['end_date'] = max($merged[$last]['end_date'], $row['end_date']);
                $merged[$last]['warnings'] = array_values(array_unique([...$merged[$last]['warnings'], ...$row['warnings']]));

                continue;
            }

            $merged[] = $row;
            $lastIndexByKey[$key] = count($merged) - 1;
        }

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function matches(SchoolHoliday $stored, array $row): bool
    {
        return $stored->end_date->toDateString() === $row['end_date']
            && collect($stored->state_codes)->sort()->values()->all() === collect($row['state_codes'])->sort()->values()->all();
    }

    private function statusKey(int $year): string
    {
        return "school-holiday-import:{$year}";
    }
}
