<?php

declare(strict_types=1);

use Capell\Core\Models\Theme;
use Capell\Core\ThemeStudio\Contracts\ThemeRuntimeSettings;
use Capell\Core\ThemeStudio\Data\BrandProfileData;
use Capell\FoundationTheme\Actions\ResolveFoundationThemeTokensAction;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\FoundationTheme\Settings\FoundationThemeSettings;
use Capell\Frontend\Facades\Frontend;
use Illuminate\Support\Facades\Blade;

/**
 * Colours saved in the visual editor's theme rail live in Theme Studio's per-theme overrides. Foundation follows only
 * the colours saved there, so a site nobody changed in the rail keeps the look its Foundation settings give it.
 *
 * @param  array<string, array<string, mixed>>  $overrides
 */
function foundationRailHead(array $overrides, string $activeTheme = FoundationThemeServiceProvider::THEME_KEY): string
{
    app()->instance(ThemeRuntimeSettings::class, new readonly class($overrides, $activeTheme) implements ThemeRuntimeSettings
    {
        /** @param  array<string, array<string, mixed>>  $overrides */
        public function __construct(private array $overrides, private string $theme) {}

        public function activeTheme(): string
        {
            return $this->theme;
        }

        public function activePreset(): string
        {
            return 'default';
        }

        public function brandProfile(): BrandProfileData
        {
            return new BrandProfileData;
        }

        public function themeOverrides(): array
        {
            return $this->overrides;
        }
    });

    $settings = new FoundationThemeSettings;
    $settings->accent_color = '#123456';
    $settings->page_background_color = '#fefefe';

    app()->instance(FoundationThemeSettings::class, $settings);

    $theme = (new Theme)->forceFill(['key' => FoundationThemeServiceProvider::THEME_KEY]);
    Frontend::setFrontendData('foundation.theme.tokens', ResolveFoundationThemeTokensAction::run(theme: $theme));

    return Blade::render('<x-capell::app.head.custom />');
}

/** @return array<string, string> */
function foundationRailVariables(string $html): array
{
    preg_match('/:root\s*\{(.*?)\}/s', $html, $root);
    preg_match_all('/(--foundation-[a-z0-9-]+|--color-link):\s*([^;]+);/', $root[1] ?? '', $matches, PREG_SET_ORDER);

    return collect($matches)->mapWithKeys(static fn (array $match): array => [$match[1] => trim($match[2])])->all();
}

it('renders the same colour variables for a site nobody changed in the rail', function (array $overrides, string $activeTheme): void {
    $untouched = foundationRailVariables(foundationRailHead([]));

    expect($untouched)->toHaveKey('--foundation-accent', '#123456')
        ->toHaveKey('--foundation-page-bg', 'rgb(254, 254, 254)')
        ->and(foundationRailVariables(foundationRailHead($overrides, $activeTheme)))->toBe($untouched);
})->with([
    'a rail change that is not a colour' => [[FoundationThemeServiceProvider::THEME_KEY => ['radius' => 'lg']], FoundationThemeServiceProvider::THEME_KEY],
    'a colour saved for another theme' => [['corporate' => ['accentColor' => '#ff0000']], FoundationThemeServiceProvider::THEME_KEY],
    'a value that is not a whole colour' => [[FoundationThemeServiceProvider::THEME_KEY => ['accentColor' => 'red;}body{']], FoundationThemeServiceProvider::THEME_KEY],
]);

it("lets a colour changed in the rail win over Foundation's own setting", function (): void {
    $html = foundationRailHead([FoundationThemeServiceProvider::THEME_KEY => ['accentColor' => '#AA3311', 'surfaceColor' => '#f0f0e0']]);
    $variables = foundationRailVariables($html);

    expect($variables)->toHaveKey('--foundation-accent', '#aa3311')
        ->toHaveKey('--foundation-primary-action', '#aa3311')
        ->toHaveKey('--color-link', '#aa3311')
        ->toHaveKey('--foundation-page-bg', 'rgb(240, 240, 224)')
        ->and($html)->not->toContain('accentColor')
        ->not->toContain('surfaceColor');
});

it("falls back to Foundation's setting once the rail colour is cleared", function (): void {
    foundationRailHead([FoundationThemeServiceProvider::THEME_KEY => ['accentColor' => '#aa3311']]);

    expect(foundationRailVariables(foundationRailHead([FoundationThemeServiceProvider::THEME_KEY => []])))
        ->toHaveKey('--foundation-accent', '#123456')
        ->toHaveKey('--foundation-page-bg', 'rgb(254, 254, 254)');
});
