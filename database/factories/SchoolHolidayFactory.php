<?php

namespace Database\Factories;

use App\Models\SchoolHoliday;
use App\Support\MalaysiaStates;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolHoliday>
 */
class SchoolHolidayFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'year' => 2027,
            'name' => 'Cuti Penggal 1',
            'type' => 'term_break',
            'school_group' => 'B',
            'start_date' => '2027-03-06',
            'end_date' => '2027-03-14',
            'state_codes' => MalaysiaStates::schoolGroups()['B'],
            'status' => 'published',
        ];
    }

    public function groupA(): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_group' => 'A',
            'start_date' => '2027-03-05',
            'end_date' => '2027-03-13',
            'state_codes' => MalaysiaStates::schoolGroups()['A'],
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => 'draft']);
    }
}
