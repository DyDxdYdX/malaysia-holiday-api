<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class TrackRequests
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $start = hrtime(true);
        try {
            return $next($request);
        } finally {
            $request->attributes->set('api_duration_us', (int) ((hrtime(true) - $start) / 1000));
        }
    }

    /**
     * Handle tasks after the response has been sent to the browser.
     */
    public function terminate(Request $request, Response $response): void
    {
        try {
            if (! config('analytics.enabled', true)) {
                return;
            }

            $path = $request->path();

            if ($this->shouldExclude($path, $request)) {
                return;
            }

            $date = now('UTC')->toDateString();
            $route = $request->route();
            $isApi = $route && in_array('api', $route->middleware(), true);
            $duration = $request->attributes->get('api_duration_us');
            if ($duration !== null && ($isApi || (! $route && $request->is('api', 'api/*')))) {
                $endpoint = $isApi ? $route->methods()[0].' /'.$route->uri() : 'Unmatched API route';
                $this->recordResponse($date, $endpoint, $response->getStatusCode(), $duration);
            }

            if (! $this->shouldTrackResponse($request, $response)) {
                return;
            }

            $daily = DB::table('analytics_daily_requests');
            $counter = $daily->getGrammar()->wrap('analytics_daily_requests.live_api_requests');

            $daily->upsert(
                ['stat_date' => $date, 'live_api_requests' => 1],
                ['stat_date'],
                ['live_api_requests' => DB::raw($counter.' + 1')],
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function recordResponse(string $date, string $endpoint, int $status, int $duration): void
    {
        $stats = DB::table('analytics_api_responses');
        $grammar = $stats->getGrammar();
        $stats->upsert([
            'stat_date' => $date,
            'endpoint' => $endpoint,
            'status_code' => $status,
            'responses' => 1,
            'duration_us' => $duration,
        ], ['stat_date', 'endpoint', 'status_code'], [
            'responses' => DB::raw($grammar->wrap('analytics_api_responses.responses').' + 1'),
            'duration_us' => DB::raw($grammar->wrap('analytics_api_responses.duration_us').' + '.$duration),
        ]);
    }

    /**
     * Determine if the request path should be excluded from counting.
     */
    protected function shouldExclude(string $path, Request $request): bool
    {
        if ($path === 'up' || $request->is('_boost/*') || $request->is('flux/*')) {
            return true;
        }

        if (preg_match('/\.(css|js|ico|png|jpg|jpeg|gif|svg|woff2?|map|json|txt)$/i', $path)) {
            return true;
        }

        return false;
    }

    private function shouldTrackResponse(Request $request, Response $response): bool
    {
        if (! in_array($response->getStatusCode(), [Response::HTTP_OK, Response::HTTP_NOT_FOUND], true)) {
            return false;
        }

        if ($response->getStatusCode() === Response::HTTP_NOT_FOUND) {
            return $request->is('api') || $request->is('api/*');
        }

        $route = $request->route();

        return $route !== null && in_array('api', $route->middleware(), true);
    }
}
