<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bahasa tampilan (English / Indonesia) dari cookie "lang", diatur lewat /lang/{lang}.
 * Teks sumber berbahasa Inggris; terjemahan Indonesia ada di lang/id.json.
 */
class SetLocale
{
    public const LOCALES = ['en', 'id'];

    public function handle(Request $request, Closure $next): Response
    {
        $lang = $request->cookie('lang');
        if (is_string($lang) && in_array($lang, self::LOCALES, true)) {
            app()->setLocale($lang);
        }

        return $next($request);
    }
}
