<?php

namespace App\Support;

class MalaysiaStates
{
    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            'JHR' => 'Johor',
            'KDH' => 'Kedah',
            'KTN' => 'Kelantan',
            'MLK' => 'Melaka',
            'NSN' => 'Negeri Sembilan',
            'PHG' => 'Pahang',
            'PRK' => 'Perak',
            'PLS' => 'Perlis',
            'PNG' => 'Pulau Pinang',
            'SBH' => 'Sabah',
            'SWK' => 'Sarawak',
            'SGR' => 'Selangor',
            'TRG' => 'Terengganu',
            'KUL' => 'Wilayah Persekutuan Kuala Lumpur',
            'LBN' => 'Wilayah Persekutuan Labuan',
            'PJY' => 'Wilayah Persekutuan Putrajaya',
        ];
    }

    /**
     * @return list<string>
     */
    public static function codes(): array
    {
        return array_keys(self::options());
    }

    /**
     * KPM academic calendar groups. Schools in each group share term dates.
     *
     * @return array{A: list<string>, B: list<string>}
     */
    public static function schoolGroups(): array
    {
        $groupA = ['KDH', 'KTN', 'TRG'];

        return [
            'A' => $groupA,
            'B' => array_values(array_diff(self::codes(), $groupA)),
        ];
    }

    /**
     * JPM public-holiday PDF state-grid column order, left to right.
     *
     * @return array<string, string>
     */
    public static function pdfColumns(): array
    {
        return [
            'KUL' => 'W.P. K. Lumpur',
            'LBN' => 'W.P. Labuan',
            'PJY' => 'W.P. Putrajaya',
            'JHR' => 'Johor',
            'KDH' => 'Kedah',
            'KTN' => 'Kelantan',
            'MLK' => 'Melaka',
            'NSN' => 'N. Sembilan',
            'PHG' => 'Pahang',
            'PRK' => 'Perak',
            'PLS' => 'Perlis',
            'PNG' => 'P. Pinang',
            'SBH' => 'Sabah',
            'SWK' => 'Sarawak',
            'SGR' => 'Selangor',
            'TRG' => 'Terengganu',
        ];
    }

    /**
     * Official JPM schedule header labels for PDF comparison exports.
     *
     * @return array<string, string>
     */
    public static function scheduleHeaders(): array
    {
        return [
            'KUL' => 'W.P. KUALA LUMPUR',
            'LBN' => 'W.P. LABUAN',
            'PJY' => 'W.P. PUTRAJAYA',
            'JHR' => 'JOHOR',
            'KDH' => 'KEDAH',
            'KTN' => 'KELANTAN',
            'MLK' => 'MELAKA',
            'NSN' => 'N. SEMBILAN',
            'PHG' => 'PAHANG',
            'PRK' => 'PERAK',
            'PLS' => 'PERLIS',
            'PNG' => 'P. PINANG',
            'SBH' => 'SABAH',
            'SWK' => 'SARAWAK',
            'SGR' => 'SELANGOR',
            'TRG' => 'TERENGGANU',
        ];
    }

    /**
     * @return list<string>
     */
    public static function pdfCodes(): array
    {
        return array_keys(self::pdfColumns());
    }

    /**
     * @return array<string, array{label: string, codes: list<string>}>
     */
    public static function presets(): array
    {
        return [
            'all' => [
                'label' => 'All states',
                'codes' => self::codes(),
            ],
            'peninsular' => [
                'label' => 'Peninsular Malaysia',
                'codes' => ['JHR', 'KDH', 'KTN', 'MLK', 'NSN', 'PHG', 'PRK', 'PLS', 'PNG', 'SGR', 'TRG', 'KUL', 'PJY'],
            ],
            'east_malaysia' => [
                'label' => 'East Malaysia',
                'codes' => ['SBH', 'SWK'],
            ],
            'federal_territories' => [
                'label' => 'Federal Territories',
                'codes' => ['KUL', 'LBN', 'PJY'],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function presetCodes(string $key): array
    {
        return self::presets()[$key]['codes'] ?? [];
    }

    /**
     * @param  list<string>  $stateCodes
     */
    public static function isAll(array $stateCodes): bool
    {
        $normalized = collect($stateCodes)
            ->map(fn (string $stateCode): string => strtoupper(trim($stateCode)))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $allCodes = collect(self::codes())->sort()->values()->all();

        return $normalized === $allCodes;
    }
}
