<?php

declare(strict_types=1);

use Capell\Core\Models\Theme;
use Capell\FoundationTheme\Actions\ResolveFoundationThemeTokensAction;
use Capell\FoundationTheme\Data\FoundationThemeTokensData;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\FoundationTheme\Settings\FoundationThemeSettings;
use Capell\FoundationTheme\Settings\FoundationThemeSettingsMigrationProvider;

use function Capell\FoundationTheme\Tests\Support\preparePublicChrome;
use function Capell\FoundationTheme\Tests\Support\renderPublicChromeView;

use Capell\Frontend\Facades\Frontend;
use Capell\Tests\Support\CssDeclarations;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;
use Spatie\LaravelSettings\Migrations\SettingsMigrator;

require_once __DIR__ . '/../Support/PublicChromeFixture.php';

/**
 * Render the head tokens for the given setting values and parse the declarations.
 *
 * @param  array<string, string|null>  $values
 * @return Collection<int, array{selector: string, contexts: list<string>, property: string, value: string, important: bool}>
 */
function rebrandTokenDeclarations(array $values = [], ?Theme $theme = null): Collection
{
    $settings = new FoundationThemeSettings;
    foreach ($values as $property => $value) {
        $settings->{$property} = $value;
    }

    Frontend::setFrontendData('foundation.theme.tokens', ResolveFoundationThemeTokensAction::run(theme: $theme, settings: $settings, resolveSettings: false));
    $html = Blade::render('<x-capell::app.head.tokens />');
    preg_match('/<style>(.*?)<\/style>/s', $html, $matches);

    return collect(CssDeclarations::parse(preg_replace('/\/\*.*?\*\//s', '', $matches[1] ?? '') ?? ''));
}

/** @param Collection<int, array{selector: string, contexts: list<string>, property: string, value: string, important: bool}> $declarations */
function rebrandTokenValue(Collection $declarations, string $selector, string $property): ?string
{
    $value = $declarations->where('selector', $selector)->where('property', $property)->pluck('value')->last();

    return is_string($value) ? $value : null;
}

it('renders the neutral stone palette, Schibsted Grotesk headings, soft radius and comfortable density by default', function (): void {
    $css = rebrandTokenDeclarations();

    expect(rebrandTokenValue($css, ':root', '--foundation-page-bg'))->toBe('rgb(250, 250, 249)')
        ->and(rebrandTokenValue($css, ':root', '--foundation-border'))->toBe('rgb(231, 229, 228)')
        ->and(rebrandTokenValue($css, ':root', '--foundation-primary-action'))->toBe('rgb(28, 25, 23)')
        ->and(rebrandTokenValue($css, ':root', '--foundation-primary-action-fg'))->toBe('#ffffff')
        ->and(rebrandTokenValue($css, ':root', '--foundation-body-fg'))->toBe('#44403c')
        ->and(rebrandTokenValue($css, ':root', '--foundation-muted-fg'))->toBe('#6b6560')
        ->and(rebrandTokenValue($css, ':root', '--foundation-radius'))->toBe('0.625rem')
        ->and(rebrandTokenValue($css, ':root', '--foundation-density'))->toBe('1.15')
        ->and(rebrandTokenValue($css, ':root:root:root', '--theme-heading-font'))->toBe('"Schibsted Grotesk", "Inter", system-ui, sans-serif')
        ->and(rebrandTokenValue($css, ':root:root:not(.dark)', '--color-base'))->toBe('68 64 60')
        ->and(rebrandTokenValue($css, '.dark:root', '--foundation-page-bg'))->toBe('rgb(20, 19, 18)')
        ->and(rebrandTokenValue($css, '.dark:root', '--foundation-primary-action'))->toBe('rgb(245, 245, 244)')
        ->and(rebrandTokenValue($css, '.dark:root', '--foundation-primary-action-fg'))->toBe('#1c1917')
        ->and(rebrandTokenValue($css, '.dark:root', '--color-base'))->toBe('214 211 209');
});

it('keeps an accent that reads well for links, and darkens one that is too pale only for links', function (string $accent, bool $darker): void {
    $css = rebrandTokenDeclarations(['accent_color' => $accent]);
    $link = (string) rebrandTokenValue($css, ':root', '--color-link');

    // The owner's colour stays on buttons and highlights.
    expect(rebrandTokenValue($css, ':root', '--foundation-primary-action'))->toBe($accent)
        ->and(rebrandTokenValue($css, ':root', '--foundation-accent'))->toBe($accent)
        ->and($link !== $accent)->toBe($darker)
        ->and(rebrandTokenValue($css, ':root', '--color-link-active'))->toBe($link)
        ->and(rebrandTokenValue($css, ':root', '--foundation-link'))->toBe($darker ? $link : null)
        ->and(rebrandTokenValue($css, '.dark:root', '--foundation-link'))->toBe($darker ? rebrandTokenValue($css, '.dark:root', '--foundation-accent') : null)
        ->and(rebrandTokenValue($css, '.dark:root', '--color-link'))->toBe(rebrandTokenValue($css, '.dark:root', '--foundation-accent'));

    foreach (['--foundation-page-bg', '--foundation-surface-bg', '--foundation-muted-bg', '--foundation-card-bg'] as $background) {
        $ground = FoundationThemeTokensData::relativeLuminance((string) rebrandTokenValue($css, ':root', $background));
        expect(($ground + 0.05) / (FoundationThemeTokensData::relativeLuminance($link) + 0.05))->toBeGreaterThanOrEqual(4.5);
    }
})->with([
    'a dark red' => ['#b4441f', false],
    'a pale yellow' => ['#fde68a', true],
    'a pale blue' => ['#93c5fd', true],
    'a mid orange' => ['#f97316', true],
]);

it('keeps the accent for links where no shade of it reads on a dark page and on white cards', function (): void {
    $css = rebrandTokenDeclarations(['accent_color' => '#f97316', 'page_background_color' => '#111827', 'card_background_color' => '#ffffff']);

    expect(rebrandTokenValue($css, ':root', '--color-link'))->toBe('#f97316')
        ->and(rebrandTokenValue($css, ':root', '--foundation-link'))->toBeNull();
});

it('leaves the links of another theme to that theme, and darkens those of Foundation', function (): void {
    $links = static function (string $themeKey): array {
        $css = rebrandTokenDeclarations(['accent_color' => '#fde68a'], new Theme(['key' => $themeKey]));

        return [rebrandTokenValue($css, ':root', '--color-link'), rebrandTokenValue($css, ':root', '--foundation-link'), rebrandTokenValue($css, '.dark:root', '--foundation-link')];
    };

    expect($links('knowledge'))->toBe(['#fde68a', null, null])
        ->and($links(FoundationThemeServiceProvider::THEME_KEY))->not->toContain('#fde68a')->not->toContain(null);
});

it('gives links on a panel and in a section the colour that reads well', function (): void {
    $rules = collect(['theme.css', 'sections.css'])
        ->flatMap(static fn (string $file): array => CssDeclarations::fromFile(dirname(__DIR__, 2) . '/resources/css/theme/' . $file));
    $colour = static fn (string $selector, string $property): mixed => $rules
        ->last(static fn (array $rule): bool => $rule['selector'] === $selector && $rule['property'] === $property)['value'] ?? null;

    expect($colour('.capell-widget-panel', '--color-link'))->toStartWith('var(--foundation-link')
        ->and($colour('.fs .fs-more', 'color'))->toStartWith('var(--foundation-link')
        ->and($colour('.fs .fs-trail a', 'color'))->toStartWith('var(--foundation-link');
});

it('rebrands buttons, links and focus in both schemes from one accent colour', function (): void {
    $css = rebrandTokenDeclarations(['accent_color' => '#B4441F']);

    expect(rebrandTokenValue($css, ':root', '--foundation-primary-action'))->toBe('#b4441f')
        ->and(rebrandTokenValue($css, ':root', '--foundation-primary-action-fg'))->toBe('#ffffff')
        ->and(rebrandTokenValue($css, ':root', '--color-link'))->toBe('#b4441f')
        ->and(rebrandTokenValue($css, ':root', '--foundation-focus-ring'))->toBe('#b4441f')
        // Dark mode lifts the accent towards white so it reads on the dark ground, and flips its label to ink.
        ->and(rebrandTokenValue($css, '.dark:root', '--foundation-primary-action'))->toBe('#d69884')
        ->and(rebrandTokenValue($css, '.dark:root', '--foundation-primary-action-fg'))->toBe('#1c1917')
        ->and(rebrandTokenValue($css, '.dark:root', '--color-link'))->toBe('#d69884');
});

it('uses a chosen dark accent as given and labels a pale accent with ink', function (): void {
    $css = rebrandTokenDeclarations(['accent_color' => '#fde047', 'dark_accent_color' => '#2747ff']);

    expect(rebrandTokenValue($css, ':root', '--foundation-primary-action-fg'))->toBe('#1c1917')
        ->and(rebrandTokenValue($css, '.dark:root', '--foundation-primary-action'))->toBe('#2747ff')
        ->and(rebrandTokenValue($css, '.dark:root', '--foundation-primary-action-fg'))->toBe('#ffffff');
});

it('ignores an accent that is not a hex colour', function (string $unsafe): void {
    $css = rebrandTokenDeclarations(['accent_color' => $unsafe, 'dark_accent_color' => $unsafe]);

    expect(rebrandTokenValue($css, ':root', '--foundation-primary-action'))->toBe('rgb(28, 25, 23)')
        ->and(rebrandTokenValue($css, '.dark:root', '--color-link'))->toBe(rebrandTokenValue($css, '.dark:root', '--foundation-primary-action'))
        ->and($css->pluck('value')->implode(' '))->not->toContain('javascript')->not->toContain('display:none');
})->with([
    'css injection' => ['red;}body{display:none'],
    'url' => ['url(javascript:alert(1))'],
    'short hex typo' => ['#12345'],
]);

it('swaps the heading face with the display font setting, after any type pairing', function (): void {
    expect(rebrandTokenValue(rebrandTokenDeclarations(['display_font' => 'fraunces']), ':root:root:root', '--theme-heading-font'))
        ->toBe('"Fraunces", Georgia, serif')
        ->and(rebrandTokenValue(rebrandTokenDeclarations(['display_font' => 'fraunces', 'type_pairing' => 'technical']), ':root:root:root', '--theme-heading-font'))
        ->toBe('"Fraunces", Georgia, serif');

    // No display font, or an unknown one, leaves headings to the pairing and then the brand profile.
    foreach ([null, 'not-a-font'] as $displayFont) {
        $paired = rebrandTokenDeclarations(['display_font' => $displayFont, 'type_pairing' => 'technical']);
        expect($paired->where('selector', ':root:root:root')->all())->toBe([])
            ->and(rebrandTokenValue($paired, ':root:root', '--theme-heading-font'))->toContain('Space Grotesk');
    }
});

it('maps radius and density choices and falls back on unknown values', function (string $radius, string $density, string $radiusCss, string $densityCss): void {
    $css = rebrandTokenDeclarations(['radius' => $radius, 'density' => $density]);

    expect(rebrandTokenValue($css, ':root', '--foundation-radius'))->toBe($radiusCss)
        ->and(rebrandTokenValue($css, ':root', '--foundation-density'))->toBe($densityCss);
})->with([
    'square and compact' => ['none', 'compact', '0rem', '0.85'],
    'round and standard' => ['round', 'standard', '1rem', '1'],
    'unknown values' => ['pill', 'huge', '0.625rem', '1.15'],
]);

it('aliases the body font, reading width, elevation and heading tracking as public tokens in both schemes', function (): void {
    $css = rebrandTokenDeclarations();

    expect(rebrandTokenValue($css, ':root', '--capell-font-body'))->toBe('var(--theme-body-font)')
        ->and(rebrandTokenValue($css, ':root', '--capell-measure'))->toBe('68ch')
        ->and(rebrandTokenValue($css, ':root', '--capell-shadow'))->toBe('0 1px 2px rgb(28 25 23 / 5%), 0 1px 1px rgb(28 25 23 / 3%)')
        ->and(rebrandTokenValue($css, ':root', '--capell-heading-tracking'))->toBe('var(--foundation-heading-tracking)')
        // Elevation reads poorly on dark surfaces, so the dark scheme drops it; the other three carry through from :root.
        ->and(rebrandTokenValue($css, '.dark:root', '--capell-shadow'))->toBe('none')
        ->and(rebrandTokenValue($css, '.dark:root', '--capell-measure'))->toBeNull();
});

it('lets the public shadow token reach the cards, panels and controls the theme stylesheet draws', function (): void {
    $css = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/css/theme/theme.css');

    expect($css)->toMatch('/--foundation-shadow-soft:\s*var\(\s*--foundation-shadow-chosen\s*,\s*var\(\s*--capell-shadow\b/');
});

it('lets a chosen shadow win over the hairline card style, which only drops the default shadow', function (): void {
    $css = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/css/theme/theme.css');

    // Both the root fallback and the hairline rule read the chosen shadow first; the hairline rule used to set none outright.
    expect($css)->toMatch('/--foundation-shadow-soft:\s*var\(\s*--foundation-shadow-chosen\s*,\s*none\s*\)/')
        ->and($css)->not->toMatch('/--foundation-shadow-soft:\s*none\s*;/');

    $unchosen = rebrandTokenDeclarations();
    expect(rebrandTokenValue($unchosen, ':root', '--foundation-shadow-chosen'))->toBeNull()
        ->and(rebrandTokenValue($unchosen, ':root', '--capell-shadow'))->toBe(FoundationThemeSettings::SHADOW_OPTIONS['soft']);

    foreach (['soft', 'crisp', 'none'] as $choice) {
        $chosen = rebrandTokenDeclarations(['shadow' => $choice]);
        expect(rebrandTokenValue($chosen, ':root', '--foundation-shadow-chosen'))->toBe(FoundationThemeSettings::SHADOW_OPTIONS[$choice])
            // The dark scheme never draws a shadow, chosen or not.
            ->and(rebrandTokenValue($chosen, '.dark:root', '--foundation-shadow-chosen'))->toBe('none');
    }

    // An unknown key is not a choice, so the card style still decides.
    expect(rebrandTokenValue(rebrandTokenDeclarations(['shadow' => 'glow']), ':root', '--foundation-shadow-chosen'))->toBeNull();
});

it('maps the reading width, elevation, tracking and body font choices to CSS values', function (): void {
    $css = rebrandTokenDeclarations(['measure' => 'wide', 'shadow' => 'crisp', 'heading_tracking' => 'loose', 'body_font' => 'source-serif']);

    expect(rebrandTokenValue($css, ':root', '--capell-measure'))->toBe('80ch')
        ->and(rebrandTokenValue($css, ':root', '--capell-shadow'))->toBe(FoundationThemeSettings::SHADOW_OPTIONS['crisp'])
        ->and(rebrandTokenValue($css, ':root', '--foundation-heading-tracking'))->toBe('0.02em')
        ->and(rebrandTokenValue($css, ':root:root:root', '--theme-body-font'))->toBe('"Source Serif 4", Georgia, serif')
        ->and(rebrandTokenValue($css, '.dark:root', '--capell-shadow'))->toBe('none');

    // A body font or tracking chosen in settings outranks the type pairing, which only fills what is left empty.
    $paired = rebrandTokenDeclarations(['type_pairing' => 'grotesk', 'heading_tracking' => 'normal', 'body_font' => 'manrope']);
    expect(rebrandTokenValue($paired, ':root', '--foundation-heading-tracking'))->toBe('0em')
        ->and(rebrandTokenValue($paired, ':root:root:root', '--theme-body-font'))->toBe('"Manrope", "Inter", system-ui, sans-serif');
    expect(rebrandTokenValue(rebrandTokenDeclarations(['type_pairing' => 'grotesk']), ':root', '--foundation-heading-tracking'))->toBe('-0.04em');
});

it('falls back to the defaults for an unknown reading width, elevation, tracking or body font', function (): void {
    $css = rebrandTokenDeclarations(['measure' => '999ch;}', 'shadow' => 'glow', 'heading_tracking' => '9em', 'body_font' => 'ibm-plex-mono']);

    expect(rebrandTokenValue($css, ':root', '--capell-measure'))->toBe('68ch')
        ->and(rebrandTokenValue($css, ':root', '--capell-shadow'))->toBe(FoundationThemeSettings::SHADOW_OPTIONS['soft'])
        ->and(rebrandTokenValue($css, ':root', '--foundation-heading-tracking'))->toBe('-0.03em')
        ->and($css->where('selector', ':root:root:root')->where('property', '--theme-body-font')->all())->toBe([]);
});

it('moves untouched teal defaults to the neutral palette and keeps chosen colours', function (): void {
    $migrationName = '2026_12_07_000001_refresh_theme_foundation_neutral_palette';
    expect((new FoundationThemeSettingsMigrationProvider)->getSettingMigrations())->toContain($migrationName);

    $query = static fn () => DB::table('settings')->where('group', 'theme_foundation');
    $migrator = resolve(SettingsMigrator::class);
    foreach (['page_background_color' => '#f5f7f4', 'primary_action_color' => '#087765', 'dark_page_background_color' => '#0b1716', 'border_color' => '#123456'] as $name => $value) {
        $migrator->exists('theme_foundation.' . $name)
            ? $migrator->update('theme_foundation.' . $name, static fn (): string => $value)
            : $migrator->add('theme_foundation.' . $name, $value);
    }

    $migrator->exists('theme_foundation.type_pairing')
        ? $migrator->update('theme_foundation.type_pairing', static fn (): ?string => null)
        : $migrator->add('theme_foundation.type_pairing');
    $query()->whereIn('name', ['accent_color', 'dark_accent_color', 'display_font', 'radius', 'density'])->delete();

    $migration = require dirname(__DIR__, 2) . '/database/settings/' . $migrationName . '.php';
    throw_unless($migration instanceof SettingsMigration, RuntimeException::class);
    $migration->up();

    $payloads = $query()->pluck('payload', 'name');
    expect($payloads['page_background_color'])->toBe('"#fafaf9"')
        ->and($payloads['primary_action_color'])->toBe('"#1c1917"')
        ->and($payloads['dark_page_background_color'])->toBe('"#141312"')
        ->and($payloads['border_color'])->toBe('"#123456"')
        ->and($payloads['accent_color'])->toBe('null')
        ->and($payloads['display_font'])->toBe('"schibsted-grotesk"')
        ->and($payloads['radius'])->toBe('"soft"')
        ->and($payloads['density'])->toBe('"comfortable"');

    $migrator->update('theme_foundation.radius', static fn (): string => 'none');
    $migration->up();
    expect($query()->where('name', 'radius')->value('payload'))->toBe('"none"');

    // A site that chose a type pairing keeps the pairing's heading face.
    $migrator->update('theme_foundation.type_pairing', static fn (): string => 'editorial');
    $query()->where('name', 'display_font')->delete();
    $migration->up();
    expect($query()->where('name', 'display_font')->value('payload'))->toBe('null');
});

it('follows the colour set of the site where a footer colour is stored at an old default, and keeps a chosen one', function (): void {
    preparePublicChrome(themeMeta: ['footer_background_color' => '#edf2ee', 'footer_dark_background_color' => '#0b1716', 'footer_color' => '#123456']);
    $footer = renderPublicChromeView('footer.index');

    $tokens = ResolveFoundationThemeTokensAction::run();

    expect($footer)->toContain("--bg-color-footer: {$tokens->mutedBackground};")
        ->toContain("--bg-color-footer: {$tokens->darkSurfaceBackground};")
        ->toContain('--color-footer: rgb(18, 52, 86);')
        ->not->toContain('rgb(237, 242, 238)');
});

it('labels every filled primary control with the computed foreground, never fixed white', function (): void {
    $css = file_get_contents(dirname(__DIR__, 2) . '/resources/css/theme/theme.css');
    throw_unless(is_string($css), RuntimeException::class);

    preg_match_all('/\{[^{}]*background:\s*var\(--foundation-primary-action\);[^{}]*\}/', $css, $fills);

    expect($fills[0])->not->toBeEmpty();
    foreach ($fills[0] as $rule) {
        expect($rule)->not->toMatch('/\bcolor:\s*(white|#fff\b|#ffffff)/');
    }
});

it('publishes the ten block token names, following the rebrand settings in both schemes', function (): void {
    $css = rebrandTokenDeclarations(['accent_color' => '#B4441F', 'radius' => 'round', 'density' => 'compact']);
    $contract = [
        '--capell-surface' => 'var(--foundation-surface-bg)',
        '--capell-surface-muted' => 'var(--foundation-muted-bg)',
        '--capell-line' => 'var(--foundation-border)',
        '--capell-ink' => 'var(--foundation-heading-fg)',
        '--capell-ink-muted' => 'var(--foundation-muted-fg)',
        '--capell-accent' => 'var(--foundation-primary-action)',
        '--capell-accent-ink' => 'var(--foundation-primary-action-fg)',
        '--capell-radius' => 'var(--foundation-radius)',
        '--capell-font-display' => 'var(--theme-heading-font)',
        '--capell-density' => 'var(--foundation-density)',
    ];

    foreach ($contract as $name => $alias) {
        expect(rebrandTokenValue($css, ':root', $name))->toBe($alias);
    }

    // The aliased sources carry the rebrand, and dark mode overrides them on the same element.
    expect(rebrandTokenValue($css, ':root', '--foundation-radius'))->toBe('1rem')
        ->and(rebrandTokenValue($css, ':root', '--foundation-density'))->toBe('0.85')
        ->and(rebrandTokenValue($css, '.dark:root', '--foundation-primary-action'))->toBe('#d69884')
        ->and(rebrandTokenValue($css, '.dark:root', '--capell-accent'))->toBeNull();
});

it('keeps the accent to actions and the CTA band, and draws decoration in neutral ink', function (): void {
    $css = file_get_contents(dirname(__DIR__, 2) . '/resources/css/theme/theme.css');
    throw_unless(is_string($css), RuntimeException::class);

    $ruleFor = static function (string $selector) use ($css): string {
        preg_match('/' . preg_quote($selector, '/') . '\s*\{([^{}]*)\}/', $css, $match);

        return $match[1] ?? throw new RuntimeException("Missing rule for [{$selector}].");
    };
    $accent = '/var\(--foundation-(primary-action|accent)\)/';

    foreach (['.content-component :where(blockquote)', '.responsive-data-table__table tbody tr:hover td', '.ap-feature-item__icon', '.theme-features article:hover', '.capell-no-results__icon', '.capell-product-footer--shadow'] as $decoration) {
        expect($ruleFor($decoration))->not->toMatch($accent);
    }

    foreach (['.capell-button--primary', '.theme-cta--band', '.capell-product-footer a:focus-visible'] as $action) {
        expect($ruleFor($action))->toMatch($accent);
    }
});
