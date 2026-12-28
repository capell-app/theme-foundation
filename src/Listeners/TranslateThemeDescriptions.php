<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Listeners;

use Capell\Admin\Http\Middleware\SetAdminLocale;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Illuminate\Foundation\Events\LocaleUpdated;

/**
 * Themes are registered before anybody is signed in, so their line is English
 * then. Once the admin's language is known, each theme that ships its line as
 * `theme.description` says it in that language. Public pages never print the
 * line, so a change of language there does nothing.
 */
final readonly class TranslateThemeDescriptions
{
    public function __construct(private ThemeRegistry $themes) {}

    public function handle(LocaleUpdated $event): void
    {
        if (! request()->attributes->has(SetAdminLocale::APPLICATION_LOCALE_ATTRIBUTE)) {
            return;
        }

        foreach ($this->themes->definitions() as $definition) {
            $line = $this->line($definition->package, $event->locale);

            if ($line === null) {
                continue;
            }

            // The registry adds a site's own JSON presets to Foundation each time it is read; they are not stored here.
            $translated = $definition->key === FoundationThemeServiceProvider::THEME_KEY
                ? FoundationThemeServiceProvider::definition()
                : clone $definition;
            $translated->description = $line;
            $this->themes->register($translated);
        }
    }

    /** Null for a theme of somebody else, and for a release of ours that ships no line: both keep the one they have. */
    private function line(string $package, string $locale): ?string
    {
        $line = match ($package) {
            'capell-app/theme-foundation' => __('capell-theme-foundation::theme.description', locale: $locale),
            'capell-app/theme-blog' => __('capell-theme-blog::theme.description', locale: $locale),
            'capell-app/theme-business' => __('capell-theme-business::theme.description', locale: $locale),
            'capell-app/theme-knowledge' => __('capell-theme-knowledge::theme.description', locale: $locale),
            'capell-app/theme-platform' => __('capell-theme-platform::theme.description', locale: $locale),
            default => null,
        };

        return is_string($line) && ! str_ends_with($line, '::theme.description') ? $line : null;
    }
}
