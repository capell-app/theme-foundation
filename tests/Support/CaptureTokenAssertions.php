<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

/** @return array<string, string> */
function captureFoundationTokens(bool $dark): array
{
    $html = strip_tags(Blade::render('<x-capell::app.head.tokens />'));
    $html = (string) preg_replace('/^\h+/m', '', $html);

    $tokens = captureCssDeclarations($html, ':root');

    return $dark ? [...$tokens, ...captureCssDeclarations($html, '.dark:root')] : $tokens;
}

/** @return array<string, string> */
function captureCssDeclarations(string $css, string $selector): array
{
    $css = (string) preg_replace('~/\*.*?\*/~s', '', $css);
    $css = (string) preg_replace('/@(?:media|container|supports)[^{]*(\{(?:[^{}]++|(?1))*\})/s', '', $css);
    preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $rules, PREG_SET_ORDER);
    $declarations = [];
    foreach ($rules as $rule) {
        if (! in_array($selector, array_map(trim(...), explode(',', trim($rule[1]))), true)) {
            continue;
        }

        preg_match_all('/([a-z-]+):\s*([^;]+);/', $rule[2], $pairs, PREG_SET_ORDER);
        foreach ($pairs as $pair) {
            $declarations[$pair[1]] = trim($pair[2]);
        }
    }

    return $declarations;
}

/**
 * @param  array<string, string>  $tokens
 * @return list<int>
 */
function captureTokenRgb(string $value, array $tokens): array
{
    $value = (string) preg_replace('/\s+/', ' ', trim($value));
    $value = (string) preg_replace(['/\(\s+/', '/\s+\)/'], ['(', ')'], $value);
    if ($value === 'white') {
        return [255, 255, 255];
    }

    if (preg_match('/^var\((--[a-z-]+)(?:,\s*(.*))?\)$/s', $value, $variable) === 1) {
        return captureTokenRgb($tokens[$variable[1]] ?? $variable[2] ?? '', $tokens);
    }

    if (preg_match('/^rgb\((.*)\)$/s', $value, $rgb) === 1) {
        return captureTokenRgb($rgb[1], $tokens);
    }

    if (preg_match('/^color-mix\(in (srgb|oklab), (var\(--[a-z-]+(?:, [^)]*)?\)|#[0-9a-fA-F]{6}) (\d+)%, (.*?)(?: \d+%)?\)$/s', $value, $mix) === 1) {
        $first = captureTokenRgb($mix[2], $tokens);
        $second = captureTokenRgb($mix[4], $tokens);
        $weight = (int) $mix[3] / 100;
        $blend = static fn (float|int $a, float|int $b): float => $a * $weight + $b * (1 - $weight);

        return $mix[1] === 'oklab'
            ? captureOklabRgb(array_map($blend, captureOklab($first), captureOklab($second)))
            : array_map(static fn (int $a, int $b): int => (int) round($blend($a, $b)), $first, $second);
    }

    if (preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1) {
        return array_map(static fn (string $channel): int => (int) hexdec($channel), str_split(substr($value, 1), 2));
    }

    expect($value)->toMatch('/^\d+[\s,]+\d+[\s,]+\d+$/');

    return array_map(intval(...), preg_split('/[\s,]+/', $value) ?: []);
}

/**
 * @param  list<int>  $rgb
 * @return list<float>
 */
function captureOklab(array $rgb): array
{
    [$r, $g, $b] = array_map(static fn (int $channel): float => $channel / 255 <= 0.04045 ? $channel / 255 / 12.92 : (($channel / 255 + 0.055) / 1.055) ** 2.4, $rgb);
    $l = (0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b) ** (1 / 3);
    $m = (0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b) ** (1 / 3);
    $s = (0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b) ** (1 / 3);

    return [
        0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s,
        1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s,
        0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s,
    ];
}

/**
 * @param  list<float>  $lab
 * @return list<int>
 */
function captureOklabRgb(array $lab): array
{
    [$light, $a, $b] = $lab;
    $l = ($light + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
    $m = ($light - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
    $s = ($light - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;

    return array_map(static fn (float $channel): int => (int) round(255 * max(0, min(1, $channel <= 0.0031308 ? 12.92 * $channel : 1.055 * $channel ** (1 / 2.4) - 0.055))), [
        4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
        -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
        -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
    ]);
}

/**
 * @param  list<int>  $foreground
 * @param  list<int>  $background
 */
function captureContrast(array $foreground, array $background): float
{
    /** @param list<int> $rgb */
    $luminance = static function (array $rgb): float {
        $channels = array_map(static function (int $channel): float {
            $value = $channel / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    };

    return (max($luminance($foreground), $luminance($background)) + 0.05)
        / (min($luminance($foreground), $luminance($background)) + 0.05);
}
