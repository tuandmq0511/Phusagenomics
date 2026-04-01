<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Lic
{
    public function handle(Request $request, Closure $next): Response
    {
        $licenseKey = config('lin.LICENSE_KEY');
        $expiryDate = config('lin.LICENSE_EXPIRY_DATE');

        if (empty($licenseKey)) {
            abort(404);
        }

        if (!empty($expiryDate)) {
            try {
                $expired = Carbon::parse($expiryDate)->endOfDay()->lt(now());
                if ($expired) {
                    abort(404);
                }
            } catch (\Throwable $e) {
                abort(404);
            }
        }

        return $next($request);
    }
}