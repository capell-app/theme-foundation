<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support\Themes;

use Capell\Core\Support\Themes\ThemeChromeRegistry;
use Capell\Core\ThemeStudio\Preview\ThemePreviewContext;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;

/**
 * Says which header and footer a page is drawn with.
 *
 * They are the ones on the record of the site's theme. While another theme is only previewed, the page has that
 * theme's styles and none of the site's theme, so a header or footer made by a theme gives way to the previewed
 * theme's own, or to Foundation's when it has none. One that no theme made is the owner's own and stays.
 */
final readonly class ThemeChrome
{
    private const string FOUNDATION = 'default';

    public function __construct(
        private ThemeChromeRegistry $chrome,
        private ThemeRegistry $themes,
        private ThemePreviewContext $preview,
    ) {}

    /** The component to draw, or null for Foundation's header. */
    public function header(mixed $stored, ?string $siteThemeKey): ?string
    {
        return $this->inUse($stored, $siteThemeKey, array_keys($this->chrome->headerOptions()));
    }

    /** The component to draw, or null for Foundation's footer. */
    public function footer(mixed $stored, ?string $siteThemeKey): ?string
    {
        return $this->inUse($stored, $siteThemeKey, array_keys($this->chrome->footerOptions()));
    }

    /** The class Foundation's own header and footer wear, so they take the colours of a theme that brings none. */
    public function shellClass(?string $siteThemeKey): ?string
    {
        $theme = $this->preview->previewing && filled($this->preview->themeKey) ? $this->preview->themeKey : $siteThemeKey;
        $shell = $theme !== null && $this->themes->has($theme) ? ($this->themes->definition($theme)->frontend['siteShell'] ?? null) : null;

        return is_string($shell) && $shell !== '' ? $shell : null;
    }

    /** @param  list<string>  $registered */
    private function inUse(mixed $stored, ?string $siteThemeKey, array $registered): ?string
    {
        $stored = is_string($stored) && $stored !== '' ? $stored : null;
        $previewed = $this->preview->previewing ? $this->preview->themeKey : null;

        if (in_array($previewed, [null, '', $siteThemeKey], true) || ! $this->isMadeByTheme($stored)) {
            return $stored;
        }

        // A theme built on another one uses its parent's until it brings its own.
        for ($seen = []; ! in_array($previewed, $seen, true) && $this->themes->has($previewed); $previewed = $this->themes->definition($previewed)->extends ?? $previewed) {
            $seen[] = $previewed;

            foreach ($registered as $component) {
                if ($this->maker($component) === $previewed) {
                    return $component;
                }
            }
        }

        return null;
    }

    private function isMadeByTheme(?string $component): bool
    {
        return $component === null || str_starts_with($component, 'capell::') || $this->maker($component) !== null;
    }

    /** The key of the theme whose views hold the component: `capell-theme-<theme key>::…`. */
    private function maker(string $component): ?string
    {
        return preg_match('/\A(?:[a-z0-9-]+-)?theme-([a-z0-9-]+)::/', $component, $found) === 1
            && $found[1] !== self::FOUNDATION
            && $this->themes->has($found[1]) ? $found[1] : null;
    }
}
