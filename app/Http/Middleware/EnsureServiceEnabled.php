<?php

namespace App\Http\Middleware;

use App\Services\ServiceStatusService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureServiceEnabled
{
    public function __construct(
        protected ServiceStatusService $serviceStatus,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->serviceStatus->isEnabled()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => ServiceStatusService::OFF_MESSAGE,
                    'redirect' => route('service.off'),
                ], 503);
            }

            return redirect()->route('service.off');
        }

        return $next($request);
    }
}
