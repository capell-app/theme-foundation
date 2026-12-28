<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support\Assets;

/**
 * The picture of a theme on the Themes screen: its own home page, as captured
 * for the guides. It is published to the address the theme definitions name.
 */
final class PackagedThemePicture
{
    public const string PUBLISH_TAG = 'capell-theme-preview-images';

    /** @return array<string, string> source file => public file */
    public static function publishes(): array
    {
        return array_map(
            static fn (string $themeKey): string => public_path('vendor/capell/themes/' . $themeKey . '.webp'),
            self::sources(),
        );
    }

    /** @return array<string, string> source file => theme key */
    public static function sources(): array
    {
        $sources = [];

        foreach (glob(dirname(__DIR__, 4) . '/theme-*', GLOB_ONLYDIR) ?: [] as $directory) {
            $themeKey = substr(basename($directory), strlen('theme-'));
            $picture = $directory . '/docs/screenshots/' . $themeKey . '-homepage.webp';

            if (is_file($picture)) {
                $sources[$picture] = $themeKey;
            }
        }

        return $sources;
    }
}
