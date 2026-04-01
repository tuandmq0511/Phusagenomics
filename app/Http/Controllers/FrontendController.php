<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Language;
use App\Models\System;
use Illuminate\Support\Facades\DB;

class FrontendController extends Controller
{
    protected $language;
    protected $systemRepository;
    protected $system;

    public function __construct(
        // SystemRepository $systemRepository
    ){
        // IMPORTANT:
        // Don't resolve language/system in constructor because controller instances
        // can be created before the `web` middleware (session + SetLocale) runs.
        // That leads to always using the default locale (often 'vn') for data queries.
        $this->middleware(function ($request, $next) {
            $this->setLanguage();
            $this->setSystem();
            return $next($request);
        });

    }

    public function setLanguage(){
        $locale = strtolower((string) app()->getLocale()); // vn en vi ...
        $localeAliases = [
            'vi' => ['vi', 'vn', 'vietnamese'],
            'vn' => ['vn', 'vi', 'vietnamese'],
            'en' => ['en', 'eng', 'english', 'en-us', 'en_us', 'us'],
        ];

        $candidates = $localeAliases[$locale] ?? [$locale];
        $candidates = array_values(array_unique(array_filter(array_map(
            fn($v) => strtolower(trim((string) $v)),
            $candidates
        ))));

        // Be tolerant of DB values like "EN", " en ", "en-US", etc.
        $language = Language::query()
            ->whereIn(DB::raw('LOWER(TRIM(canonical))'), $candidates)
            ->first();

        if (! $language) {
            $language = Language::query()
                ->where('current', 1)
                ->whereNull('deleted_at')
                ->first();
        }

        if (! $language) {
            $language = Language::first();
        }

        $this->language = $language?->id ?? 1;
    }

    /**
     * RouterController dispatches sub-controllers via app(...)->index() without the HTTP
     * middleware stack, so setLanguage()/setSystem() never run on those instances.
     */
    public function ensureFrontendContext(): void
    {
        if ($this->language === null) {
            $this->setLanguage();
            $this->setSystem();
        }
    }

    public function setSystem(){
        $system = convert_array(
            System::where('language_id', $this->language)->get(),
            'keyword',
            'content'
        );

        // Nếu ngôn ngữ hiện tại chưa có config, fallback về ngôn ngữ mặc định để tránh title/meta trống.
        if (empty($system)) {
            $fallbackLanguageId = Language::query()
                ->where('canonical', 'vn')
                ->value('id');

            if (! $fallbackLanguageId) {
                $fallbackLanguageId = Language::first()?->id;
            }

            if ($fallbackLanguageId) {
                $system = convert_array(
                    System::where('language_id', $fallbackLanguageId)->get(),
                    'keyword',
                    'content'
                );
            }
        }

        $this->system = $system;
    }
   

}
