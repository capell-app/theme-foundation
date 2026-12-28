<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support;

/** The public file with a language's flag. A flag that is not set, or not published on this site, has none. */
final class LanguageFlag
{
    public static function url(?string $flag): ?string
    {
        if ($flag === null || preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $flag) !== 1) {
            return null;
        }

        $file = 'vendor/blade-country-flags/4x3-' . $flag . '.svg';

        return file_exists(public_path($file)) ? asset($file) : null;
    }
}
