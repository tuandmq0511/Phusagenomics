<?php

namespace App\Http\Middleware;

use App\Models\Language;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\App;

class SetDefaultLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Keep backend locale stable after login/session regeneration.
        // Priority: existing session -> language marked current in DB -> app default.
        $locale = Session::get('app_locale') ?: Session::get('locale');
        if (empty($locale)) {
            $currentLanguage = Language::query()
                ->where('current', 1)
                ->whereNull('deleted_at')
                ->first();
            $locale = $currentLanguage->canonical ?? config('app.locale');
        }

        App::setLocale($locale);

        // Sync both keys because this project still uses both middlewares.
        Session::put('app_locale', $locale);
        Session::put('locale', $locale);

        return $next($request);
    }
}
