<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class MeasureLocalWriteRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->environment('local') || ! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        $started = hrtime(true);
        $queryCount = 0;
        $databaseMs = 0.0;
        DB::listen(static function (QueryExecuted $query) use (&$queryCount, &$databaseMs): void {
            $queryCount++;
            $databaseMs += $query->time;
        });

        $response = null;
        try {
            return $response = $next($request);
        } finally {
            Log::info('Local write request timing', [
                'route' => $request->route()?->getName(),
                'method' => $request->method(),
                'status' => $response?->getStatusCode(),
                'duration_ms' => round((hrtime(true) - $started) / 1_000_000, 1),
                'database_ms' => round($databaseMs, 1),
                'query_count' => $queryCount,
            ]);
        }
    }
}
