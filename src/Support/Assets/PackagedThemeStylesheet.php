<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support\Assets;

/**
 * The ready-made stylesheet a theme package ships.
 *
 * A production site does not rebuild its front end when an owner adds a theme,
 * so each theme carries plain CSS that works as it is. It is published to the
 * address the theme definitions name; `scripts/build-theme-stylesheets.php`
 * makes it from the theme's own source.
 */
final class PackagedThemeStylesheet
{
    public const string PUBLISH_TAG = 'capell-theme-stylesheets';

    private const string FILE = 'publishes/css/theme.css';

    public static function publicPath(string $themeKey): string
    {
        return 'vendor/capell/themes/' . $themeKey . '.css';
    }

    /** The package's own copy, or null when no installed theme package ships one for this key. */
    public static function contents(string $themeKey): ?string
    {
        if (preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $themeKey) !== 1) {
            return null;
        }

        $file = self::packagesDirectory() . '/theme-' . $themeKey . '/' . self::FILE;
        $contents = is_file($file) ? file_get_contents($file) : false;

        return is_string($contents) && trim($contents) !== '' ? $contents : null;
    }

    /** @return array<string, string> source file => public file */
    public static function publishes(): array
    {
        $publishes = [];

        foreach (glob(self::packagesDirectory() . '/theme-*/' . self::FILE) ?: [] as $file) {
            $themeKey = substr(basename(dirname($file, 3)), strlen('theme-'));
            $publishes[$file] = public_path(self::publicPath($themeKey));
        }

        return $publishes;
    }

    private static function packagesDirectory(): string
    {
        return dirname(__DIR__, 4);
    }
}
