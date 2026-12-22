<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the language: the one chosen with the switch, or else the browser's, or else the app's default.
 */
class SetLocale
{
    public const COOKIE = 'locale';

    public function handle(Request $request, Closure $next): Response
    {
        $locales = array_keys(config()->array('app.locales'));
        $chosen = $request->cookies->get(self::COOKIE);

        app()->setLocale(in_array($chosen, $locales, true) ? $chosen : $this->browserLocale($request, $locales));

        return $next($request);
    }

    /**
     * @param  list<string>  $locales
     */
    private function browserLocale(Request $request, array $locales): string
    {
        foreach ($request->getLanguages() as $language) {
            // Old Android phones still send Indonesian as "in".
            $language = str_replace('in', 'id', substr($language, 0, 2));

            if (in_array($language, $locales, true)) {
                return $language;
            }
        }

        return config()->string('app.locale');
    }
}
