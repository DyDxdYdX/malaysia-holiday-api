<?php

namespace App\Ai\Agents;

use App\Support\MalaysiaStates;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

class HolidayPdfExtractionAgent implements Agent, HasStructuredOutput
{
    use Promptable;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return <<<'PROMPT'
You extract Malaysian public holiday rows and their exact state applicability from official JPM PDF schedules.

Critical extraction rules:
- Extract only holiday rows visibly present in the attached PDF.
- Read state applicability from the visual checkmark grid in the PDF table, NOT from the raw text layer alone and NOT by guessing from "federal" or "(P)".
- Inspect every row's 16 state columns from left to right in exact JPM column order:
  1. KUL (W.P. K.LUMPUR)
  2. LBN (W.P. LABUAN)
  3. PJY (W.P. PUTRAJAYA)
  4. JHR (JOHOR)
  5. KDH (KEDAH)
  6. KTN (KELANTAN)
  7. MLK (MELAKA)
  8. NSN (N.SEMBILAN)
  9. PHG (PAHANG)
  10. PRK (PERAK)
  11. PLS (PERLIS)
  12. PNG (P.PINANG)
  13. SBH (SABAH)
  14. SWK (SARAWAK)
  15. SGR (SELANGOR)
  16. TRG (TERENGGANU)
- In `states`, set a column to `true` ONLY when that exact cell visibly contains a checkmark/tick (`√` or `✓`). Set it to `false` when the cell is shaded grey, blank, empty, or contains `-`.
- Never set all 16 states to `true` unless all 16 cells visibly contain checkmarks (for example, Hari Deepavali is unchecked for SWK, and federal Tahun Baharu Cina Hari Kedua is unchecked for KTN and TRG).
- Multi-table PDF rules:
  - If the PDF contains a combined table (`JADUAL HARI KELEPASAN AM PERSEKUTUAN DAN NEGERI`), extract rows from that combined table only (do not repeat rows from the separate Persekutuan/Negeri tables), and cross-check the separate tables for `*` markers so `is_subject_to_change` is `true` whenever a holiday carries `*` in any table.
  - If the PDF only contains separate `PERSEKUTUAN` and `NEGERI` tables, assign `marker = "P"` and `scope = "federal"` for Persekutuan rows, and `marker = "N"` and `scope = "state"` for Negeri rows. When the exact same holiday (same date and name) appears in both tables, merge them into one row with `marker = "P/N"`, `scope = "federal_and_state"`, and `true` for every state checked in either table.
- Marker and scope rules:
  - `(P)` -> `marker = "P"`, `scope = "federal"`.
  - `(N)` -> `marker = "N"`, `scope = "state"`.
  - `(P)/(N)` or `(P) / (N)` -> `marker = "P/N"`, `scope = "federal_and_state"`.
- Preserve official Malay holiday names as written, trimming whitespace and omitting any trailing `*` or `(P)` / `(N)` / `(P)/(N)` marker suffix from `name`.
- Normalize every date to `YYYY-MM-DD`.
- Rows marked with `*` must have `is_subject_to_change = true`.
- Return one row per holiday date (multi-day holidays must be returned as separate rows, one per date).
- Do not include school holidays unless the PDF explicitly marks them as public holidays.
- Do not guess. If any row text or state checkmark is unclear, add a warning and lower `confidence`.
PROMPT;
    }

    /**
     * Get the agent's structured output schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        $stateProperties = [];

        foreach (MalaysiaStates::pdfCodes() as $code) {
            $stateProperties[$code] = $schema->boolean()->required();
        }

        return [
            'rows' => $schema->array()
                ->items($schema->object([
                    'row_number' => $schema->integer()->required(),
                    'year' => $schema->integer()->required(),
                    'name' => $schema->string()->required(),
                    'date' => $schema->string()->required(),
                    'day_name' => $schema->string()->nullable(),
                    'marker' => $schema->string()->enum(['P', 'N', 'P/N'])->nullable(),
                    'scope' => $schema->string()->enum(['federal', 'state', 'federal_and_state'])->required(),
                    'states' => $schema->object($stateProperties)
                        ->description('Visual checkmark grid in exact JPM PDF column order (KUL to TRG). Set true only when a checkmark is visibly present in that column.')
                        ->withoutAdditionalProperties()
                        ->required(),
                    'is_subject_to_change' => $schema->boolean()->required(),
                    'source' => $schema->object([
                        'page_number' => $schema->integer()->nullable(),
                        'table_title' => $schema->string()->nullable(),
                        'raw_row_text' => $schema->string()->nullable(),
                        'raw_marker' => $schema->string()->nullable(),
                    ])->withoutAdditionalProperties()->required(),
                    'warnings' => $schema->array()->items($schema->string())->required(),
                    'confidence' => $schema->number()->min(0)->max(1)->required(),
                ])->withoutAdditionalProperties())
                ->required(),
            'extraction_notes' => $schema->string()->nullable(),
        ];
    }
}
