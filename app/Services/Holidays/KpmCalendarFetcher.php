<?php

namespace App\Services\Holidays;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class KpmCalendarFetcher
{
    private const BASE_URL = 'https://www.moe.gov.my';

    private const PAGE_URL = self::BASE_URL.'/kalendar-akademik-semasa';

    private const MAX_BYTES = 10 * 1024 * 1024;

    /**
     * Find and download the official KPM calendar PDF for an academic year.
     *
     * @return array{url: string, contents: string}
     *
     * @throws RuntimeException with a message that is safe to show to an admin
     */
    public function fetch(int $year): array
    {
        $url = $this->findPdfUrl($this->get(self::PAGE_URL)->body(), $year);

        if ($url === null) {
            throw new RuntimeException("KPM has no calendar PDF for {$year} on its page. Upload the PDF instead.");
        }

        $contents = $this->get($url)->body();

        if (! str_starts_with($contents, '%PDF') || strlen($contents) > self::MAX_BYTES) {
            throw new RuntimeException('KPM did not return a usable PDF. Upload the PDF instead.');
        }

        return ['url' => $url, 'contents' => $contents];
    }

    private function findPdfUrl(string $html, int $year): ?string
    {
        preg_match_all('/href="([^"]+\.pdf)"/i', $html, $matches);

        return collect($matches[1])
            ->map(fn (string $href): string => html_entity_decode($href))
            ->map(fn (string $href): string => str_starts_with($href, '/') ? self::BASE_URL.$href : $href)
            ->filter(fn (string $url): bool => str_starts_with($url, self::BASE_URL.'/'))
            ->filter(function (string $url) use ($year): bool {
                $filename = rawurldecode(basename($url));
                preg_match_all('/20\d{2}/', $filename, $years);

                // Files such as "2025_2026" cover an older two-year session, not the 2026 academic year.
                return stripos($filename, 'kalendar') !== false && array_unique($years[0]) === [(string) $year];
            })
            ->sortByDesc(fn (string $url): bool => stripos($url, 'pindaan') !== false)
            ->first();
    }

    private function get(string $url): Response
    {
        try {
            $response = Http::timeout(20)->withoutRedirecting()->get($url);
        } catch (ConnectionException) {
            throw new RuntimeException('Could not reach the KPM website. Try again later or upload the PDF.');
        }

        if (! $response->ok()) {
            throw new RuntimeException("The KPM website returned HTTP {$response->status()}. Try again later or upload the PDF.");
        }

        return $response;
    }
}
