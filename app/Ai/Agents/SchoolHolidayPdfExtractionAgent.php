<?php

namespace App\Ai\Agents;

use App\Models\SchoolHoliday;
use App\Support\MalaysiaStates;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

class SchoolHolidayPdfExtractionAgent implements Agent, HasStructuredOutput
{
    use Promptable;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return <<<'PROMPT'
You extract school holidays from the official academic calendar PDF of the Malaysian Ministry of Education (KPM). The PDF may be a scan, so read the page images.

The PDF has three parts:
- Lampiran A: term dates for KUMPULAN A.
- Lampiran B: term dates for KUMPULAN B.
- Lampiran C: "CUTI PERAYAAN", the extra festival days KPM grants to each group.

Term breaks (`type = "term_break"`):
- Extract only the rows headed "CUTI ..." in Lampiran A and B. Never extract the school term rows under "MULA PERSEKOLAHAN" and "AKHIR PERSEKOLAHAN".
- Return one row per break, with its full date range. The start and end may be in one cell ("05.03.2027 - 13.03.2027") or in two cells.
- Set `printed_days` to the number in the "JUMLAH HARI" column of that break.
- Set `name` to the heading in title case without the year, for example "Cuti Penggal 1", "Cuti Pertengahan Tahun", "Cuti Penggal 2" or "Cuti Akhir Persekolahan".

Extra festival days (`type = "festival"`):
- Extract only dates inside the "KUMPULAN A" and "KUMPULAN B" columns of Lampiran C. Never extract dates from the "CUTI PERAYAAN" column or from the notes below the table, because those are public holidays.
- Return one row per date, with `start_date` equal to `end_date` and `printed_days` null.
- Set `name` to "Cuti Tambahan " followed by the festival in title case, for example "Cuti Tambahan Hari Deepavali".

States:
- `only_states`: state codes when a date is limited to named states ("Kedah sahaja", "Negeri Sarawak sahaja"). Otherwise an empty array.
- `except_states`: state codes when a date excludes named states ("kecuali Negeri Sarawak"). Otherwise an empty array.
- Codes: JHR Johor, KDH Kedah, KTN Kelantan, MLK Melaka, NSN Negeri Sembilan, PHG Pahang, PRK Perak, PLS Perlis, PNG Pulau Pinang, SBH Sabah, SWK Sarawak, SGR Selangor, TRG Terengganu, KUL Kuala Lumpur, LBN Labuan, PJY Putrajaya.

Dates in the PDF are DD.MM.YYYY. Return them as YYYY-MM-DD. Do not guess: when anything is unclear, describe it in `warnings`.
PROMPT;
    }

    /**
     * Get the agent's structured output schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        $stateCodes = fn () => $schema->array()->items($schema->string()->enum(MalaysiaStates::codes()))->required();

        return [
            'rows' => $schema->array()
                ->items($schema->object([
                    'name' => $schema->string()->required(),
                    'type' => $schema->string()->enum(SchoolHoliday::TYPES)->required(),
                    'group' => $schema->string()->enum(array_keys(MalaysiaStates::schoolGroups()))->required(),
                    'start_date' => $schema->string()->required(),
                    'end_date' => $schema->string()->required(),
                    'printed_days' => $schema->integer()->nullable(),
                    'only_states' => $stateCodes(),
                    'except_states' => $stateCodes(),
                    'warnings' => $schema->array()->items($schema->string())->required(),
                ])->withoutAdditionalProperties())
                ->required(),
        ];
    }
}
