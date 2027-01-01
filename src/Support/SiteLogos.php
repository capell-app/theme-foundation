<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support;

use Capell\Core\Contracts\Media\MediaContract;
use Capell\Core\Data\Rendering\RenderHookContext;
use Capell\Core\Models\Site;
use Capell\FoundationTheme\Data\FoundationThemeTokensData;
use Capell\Frontend\Enums\RenderHookLocation;
use Capell\Frontend\Support\Themes\ThemeTokenHeadCloseHook;

/**
 * Chooses the site's logo by the colour behind it.
 *
 * A site has an ordinary logo, made for a light background, and may have an inverted one for a dark background. A
 * page shows the one that fits what is behind it in light mode and in dark mode. When the site has no such version, the
 * other one stands on a plate of the opposite colour, unless its own colours can be read there without; see LogoInk and
 * site-logo.css.
 */
final class SiteLogos
{
    /** Below this, white reads better on a colour than black does. */
    private const float DARK_BELOW = 0.179;

    /**
     * The rules of site-logo.css, for the header and footer to print: a live site does not build its front end again
     * on an update, and Foundation ships no ready-made stylesheet.
     */
    public static function plateRules(): string
    {
        $rules = (string) file_get_contents(__DIR__ . '/../../resources/css/theme/site-logo.css');

        return trim((string) preg_replace('#/\*.*?\*/#s', '', $rules));
    }

    /**
     * The logos inside a child theme's own header and footer. Its paper is the page colour of the chosen preset, and
     * dark in dark mode. A theme whose header and footer are dark under every preset says so.
     *
     * @return list<array{media: MediaContract, class: string}>
     */
    public static function onThemePaper(Site $site, bool $alwaysDark = false): array
    {
        return self::choose($site, $alwaysDark || self::isDark(self::themeSurface(), false), true, true);
    }

    /**
     * The logos on a header or footer in Foundation's own colours.
     *
     * @return list<array{media: MediaContract, class: string}>
     */
    public static function on(Site $site, ?string $lightModePaper = null, ?string $darkModePaper = null): array
    {
        $darkInLightMode = self::isDark($lightModePaper, false);

        // A site whose light-mode header is dark already had to choose a logo for it, often a white one, which a
        // white plate would hide.
        return self::choose($site, $darkInLightMode, self::isDark($darkModePaper, true), ! $darkInLightMode);
    }

    /** @return list<array{media: MediaContract, class: string}> */
    private static function choose(Site $site, bool $darkInLightMode, bool $darkInDarkMode, bool $plateOnDark): array
    {
        $logos = [];
        $classes = [];

        foreach (['light' => $darkInLightMode, 'dark' => $darkInDarkMode] as $mode => $isDark) {
            $fitting = $isDark ? $site->logoInverted : $site->logo;
            $logo = $fitting ?? $site->logo ?? $site->logoInverted;

            if (! $logo instanceof MediaContract) {
                return [];
            }

            $id = spl_object_id($logo);
            $logos[$id] = $logo;
            $classes[$id][$mode] = $fitting === null && (! $isDark || $plateOnDark) && LogoInk::isLight($logo) !== $isDark
                ? ["site-logo--{$mode}-mode-on-" . ($isDark ? 'white' : 'black')]
                : [];
        }

        return array_map(static fn (int $id): array => [
            'media' => $logos[$id],
            'class' => implode(' ', [
                ...(isset($classes[$id]['light']) ? [] : ['hidden dark:block']),
                ...(isset($classes[$id]['dark']) ? [] : ['dark:hidden']),
                ...array_merge(...array_values($classes[$id])),
            ]),
        ], array_keys($logos));
    }

    private static function isDark(?string $colour, bool $unknown): bool
    {
        $luminance = $colour === null ? null : FoundationThemeTokensData::relativeLuminance($colour);

        return $luminance === null ? $unknown : $luminance < self::DARK_BELOW;
    }

    /** The page colour the visitor's page carries, read from the theme colours Capell writes into its head. */
    private static function themeSurface(): ?string
    {
        $head = resolve(ThemeTokenHeadCloseHook::class)->render(new RenderHookContext(RenderHookLocation::HeadClose->value, null));

        return preg_match('/--theme-surface:\s*([^;}]+)/', $head, $match) === 1 ? trim($match[1]) : null;
    }
}
