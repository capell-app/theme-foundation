<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support;

use Illuminate\Support\HtmlString;

/**
 * An email or web address that may go onto the next line after an @, a dot or a slash.
 * Without these places a narrow column cuts it in the middle of a word, or it runs out of the column.
 */
final class BreakableAddress
{
    public static function html(mixed $text): HtmlString
    {
        $text = is_scalar($text) ? trim((string) $text) : '';

        // Words with a space between them have places to break already.
        if (preg_match('/\A\S*[@.\/]\S+\z/u', $text) !== 1) {
            return new HtmlString(e($text));
        }

        $parts = preg_split('/(?<=[@.\/])(?=[^@.\/])/u', $text);

        return new HtmlString(implode('<wbr>', array_map(e(...), $parts === false ? [$text] : $parts)));
    }
}
