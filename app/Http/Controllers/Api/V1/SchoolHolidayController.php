<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\SchoolHolidayResource;
use App\Models\SchoolHoliday;
use App\Support\MalaysiaStates;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class SchoolHolidayController extends Controller
{
    /**
     * GET /api/v1/school-holidays
     *
     * Returns published school holidays for an academic year.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
            'state' => ['nullable', 'string', Rule::in(MalaysiaStates::codes())],
            'group' => ['nullable', 'string', Rule::in(array_keys(MalaysiaStates::schoolGroups()))],
            'type' => ['nullable', 'string', Rule::in(SchoolHoliday::TYPES)],
        ]);

        $schoolHolidays = SchoolHoliday::query()
            ->where('status', 'published')
            ->where('year', $validated['year'])
            ->when($validated['state'] ?? null, fn ($query, string $state) => $query->forState($state))
            ->when($validated['group'] ?? null, fn ($query, string $group) => $query->where('school_group', $group))
            ->when($validated['type'] ?? null, fn ($query, string $type) => $query->where('type', $type))
            ->orderBy('start_date')
            ->orderBy('school_group')
            ->get();

        return SchoolHolidayResource::collection($schoolHolidays)->additional([
            'meta' => [
                'year' => (int) $validated['year'],
                'count' => $schoolHolidays->count(),
                ...array_filter([
                    'state' => $validated['state'] ?? null,
                    'group' => $validated['group'] ?? null,
                    'type' => $validated['type'] ?? null,
                ]),
            ],
        ]);
    }

    /**
     * GET /api/v1/school-holidays/check
     *
     * Returns whether a date falls inside a published school holiday.
     */
    public function check(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'state' => ['nullable', 'string', Rule::in(MalaysiaStates::codes())],
        ]);

        $schoolHolidays = SchoolHoliday::query()
            ->where('status', 'published')
            ->overlapping($validated['date'], $validated['date'])
            ->when($validated['state'] ?? null, fn ($query, string $state) => $query->forState($state))
            ->orderBy('start_date')
            ->orderBy('school_group')
            ->get();

        return response()->json([
            'date' => $validated['date'],
            'state_code' => $validated['state'] ?? null,
            'is_school_holiday' => $schoolHolidays->isNotEmpty(),
            'school_holidays' => SchoolHolidayResource::collection($schoolHolidays),
        ]);
    }
}
