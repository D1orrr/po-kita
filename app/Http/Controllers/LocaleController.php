<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    /**
     * Remembers the language in this browser for a year, and on the account for emails and notifications.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        /** @var array{locale: string} $data */
        $data = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys(config()->array('app.locales')))],
        ]);

        $request->user()?->forceFill(['locale' => $data['locale']])->save();

        return back(fallback: route('home'))->withCookie(cookie(SetLocale::COOKIE, $data['locale'], 60 * 24 * 365));
    }
}
