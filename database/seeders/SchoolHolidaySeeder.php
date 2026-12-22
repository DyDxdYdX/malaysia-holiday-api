<?php

namespace Database\Seeders;

use App\Models\SchoolHoliday;
use App\Support\MalaysiaStates;
use Illuminate\Database\Seeder;

class SchoolHolidaySeeder extends Seeder
{
    private const SOURCES = [
        2026 => [
            'url' => 'https://www.moe.gov.my/storage/files/shares/Takwim/Takwim%20Persekolahan/Kalendar%20Akademik%202026.pdf',
            'note' => 'KPM Kalendar Akademik 2026 (Surat Siaran KPM Bil. 3/2025), Lampiran A-C',
        ],
        2027 => [
            'url' => 'https://www.moe.gov.my/storage/files/shares/Takwim/Takwim%20Persekolahan/Kalendar%20Akademik%20Tahun%202027.pdf',
            'note' => 'KPM Kalendar Akademik 2027, Lampiran A-C',
        ],
    ];

    /**
     * Load the KPM academic calendars as drafts for an admin to review and publish.
     * Existing records are left alone, so admin edits survive a re-run.
     */
    public function run(): void
    {
        foreach ($this->rows() as [$group, $type, $name, $startDate, $endDate, $stateCodes]) {
            $year = (int) substr($startDate, 0, 4);

            $exists = SchoolHoliday::query()
                ->where('year', $year)
                ->where('school_group', $group)
                ->where('name', $name)
                ->whereDate('start_date', $startDate)
                ->exists();

            if ($exists) {
                continue;
            }

            SchoolHoliday::query()->create([
                'year' => $year,
                'name' => $name,
                'type' => $type,
                'school_group' => $group,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'state_codes' => $stateCodes,
                'status' => 'draft',
                'source_url' => self::SOURCES[$year]['url'],
                'source_note' => self::SOURCES[$year]['note'],
            ]);
        }
    }

    /**
     * @return list<array{string, string, string, string, string, list<string>}>
     */
    private function rows(): array
    {
        ['A' => $groupA, 'B' => $groupB] = MalaysiaStates::schoolGroups();
        $groupBExceptSarawak = array_values(array_diff($groupB, ['SWK']));

        return [
            ['A', 'term_break', 'Cuti Penggal 1', '2026-03-20', '2026-03-28', $groupA],
            ['A', 'term_break', 'Cuti Pertengahan Tahun', '2026-05-22', '2026-06-06', $groupA],
            ['A', 'term_break', 'Cuti Penggal 2', '2026-08-28', '2026-09-05', $groupA],
            ['A', 'term_break', 'Cuti Akhir Persekolahan', '2026-12-04', '2026-12-31', $groupA],
            ['B', 'term_break', 'Cuti Penggal 1', '2026-03-21', '2026-03-29', $groupB],
            ['B', 'term_break', 'Cuti Pertengahan Tahun', '2026-05-23', '2026-06-07', $groupB],
            ['B', 'term_break', 'Cuti Penggal 2', '2026-08-29', '2026-09-06', $groupB],
            ['B', 'term_break', 'Cuti Akhir Persekolahan', '2026-12-05', '2026-12-31', $groupB],

            ['A', 'festival', 'Cuti Tambahan Tahun Baharu Cina', '2026-02-15', '2026-02-16', $groupA],
            ['A', 'festival', 'Cuti Tambahan Tahun Baharu Cina', '2026-02-19', '2026-02-19', $groupA],
            ['B', 'festival', 'Cuti Tambahan Tahun Baharu Cina', '2026-02-16', '2026-02-16', $groupB],
            ['B', 'festival', 'Cuti Tambahan Tahun Baharu Cina', '2026-02-19', '2026-02-20', $groupB],
            ['A', 'festival', 'Cuti Tambahan Hari Raya Aidilfitri', '2026-03-19', '2026-03-19', $groupA],
            ['B', 'festival', 'Cuti Tambahan Hari Raya Aidilfitri', '2026-03-19', '2026-03-20', $groupB],
            ['A', 'festival', 'Cuti Tambahan Hari Deepavali', '2026-11-09', '2026-11-09', $groupA],
            ['B', 'festival', 'Cuti Tambahan Hari Deepavali', '2026-11-10', '2026-11-10', $groupBExceptSarawak],
            ['B', 'festival', 'Cuti Peruntukan KPM Hari Deepavali', '2026-11-09', '2026-11-09', ['SWK']],

            ['A', 'term_break', 'Cuti Penggal 1', '2027-03-05', '2027-03-13', $groupA],
            ['A', 'term_break', 'Cuti Pertengahan Tahun', '2027-05-21', '2027-06-05', $groupA],
            ['A', 'term_break', 'Cuti Penggal 2', '2027-08-27', '2027-09-04', $groupA],
            ['A', 'term_break', 'Cuti Akhir Persekolahan', '2027-12-03', '2027-12-31', $groupA],
            ['B', 'term_break', 'Cuti Penggal 1', '2027-03-06', '2027-03-14', $groupB],
            ['B', 'term_break', 'Cuti Pertengahan Tahun', '2027-05-22', '2027-06-06', $groupB],
            ['B', 'term_break', 'Cuti Penggal 2', '2027-08-28', '2027-09-05', $groupB],
            ['B', 'term_break', 'Cuti Akhir Persekolahan', '2027-12-04', '2027-12-31', $groupB],

            ['A', 'festival', 'Cuti Tambahan Tahun Baharu Cina', '2027-02-08', '2027-02-08', ['KTN', 'TRG']],
            ['A', 'festival', 'Cuti Tambahan Tahun Baharu Cina', '2027-02-09', '2027-02-11', $groupA],
            ['B', 'festival', 'Cuti Tambahan Tahun Baharu Cina', '2027-02-05', '2027-02-05', $groupB],
            ['B', 'festival', 'Cuti Tambahan Tahun Baharu Cina', '2027-02-09', '2027-02-12', $groupB],
            ['A', 'festival', 'Cuti Tambahan Hari Raya Puasa', '2027-03-14', '2027-03-14', $groupA],
            ['A', 'festival', 'Cuti Tambahan Hari Raya Korban', '2027-05-16', '2027-05-16', $groupA],
            ['A', 'festival', 'Cuti Tambahan Hari Raya Korban', '2027-05-18', '2027-05-18', ['KDH']],
            ['A', 'festival', 'Cuti Tambahan Hari Raya Korban', '2027-05-19', '2027-05-19', $groupA],
            ['B', 'festival', 'Cuti Tambahan Hari Raya Korban', '2027-05-18', '2027-05-19', $groupB],
            ['B', 'festival', 'Cuti Tambahan Hari Wesak', '2027-05-21', '2027-05-21', $groupB],
            ['A', 'festival', 'Cuti Tambahan Hari Deepavali', '2027-10-27', '2027-10-27', $groupA],
            ['B', 'festival', 'Cuti Tambahan Hari Deepavali', '2027-10-27', '2027-10-27', $groupBExceptSarawak],
            ['B', 'festival', 'Cuti Tambahan Hari Deepavali', '2027-10-29', '2027-10-29', $groupBExceptSarawak],
            ['B', 'festival', 'Cuti Tambahan Hari Deepavali', '2027-10-28', '2027-10-28', ['SWK']],
        ];
    }
}
