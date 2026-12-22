<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogs;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordActivityLog
{
    public function __construct(private ActivityLogs $activityLogs) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        $response = $next($request);

        if ($response->isSuccessful() || $response->isRedirection()) {
            $this->activityLogs->recordRequest($request, $response);
        }

        return $response;
    }
}
