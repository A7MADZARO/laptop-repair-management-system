<?php

namespace App\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class AccountPage
{
    public static function wantsHtml(Request $request): bool
    {
        return !$request->expectsJson() && !$request->isJson()
            && in_array('text/html', $request->getAcceptableContentTypes(), true);
    }

    public static function language(Request $request): string
    {
        // New links carry the language inside the signature. Older links use the browser preference.
        $language = $request->input('lang');
        return in_array($language, ['ar', 'en'], true)
            ? $language : $request->getPreferredLanguage(['en', 'ar']);
    }

    public static function render(Request $request, string $state, int $status = 200, bool $invalidInput = false): Response
    {
        $language = self::language($request);

        return response()->view('account', [
            'lang' => $language,
            'copy' => trans('account', [], $language),
            'state' => $state,
            'invalidInput' => $invalidInput,
            'login' => app()->environment('local') ? 'http://localhost:5173/' : '/',
        ], $status, [
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'private, no-store',
            'Content-Language' => $language,
        ]);
    }
}
