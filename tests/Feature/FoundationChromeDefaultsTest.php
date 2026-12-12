<?php

declare(strict_types=1);

use Capell\FoundationTheme\Actions\ResolveFoundationThemeTokensAction;
use Capell\FoundationTheme\Settings\FoundationThemeSettings;
use Capell\FoundationTheme\Settings\FoundationThemeSettingsMigrationProvider;

use function Capell\FoundationTheme\Tests\Support\chromeElements;
use function Capell\FoundationTheme\Tests\Support\preparePublicChrome;
use function Capell\FoundationTheme\Tests\Support\renderPublicChromeView;

use Capell\Tests\Support\CssDeclarations;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;
use Spatie\LaravelSettings\Migrations\SettingsMigrator;

require_once __DIR__ . '/../Support/PublicChromeFixture.php';

/** @return Collection<int, array{selector: string, contexts: list<string>, property: string, value: string, important: bool}> */
function foundationThemeCss(): Collection
{
    return collect(CssDeclarations::fromFile(dirname(__DIR__, 2) . '/resources/css/theme/theme.css'));
}

function renderedFooterClasses(?bool $footerShadow): string
{
    $frontendData = [];
    if ($footerShadow !== null) {
        $settings = new FoundationThemeSettings;
        $settings->footer_shadow = $footerShadow;
        $frontendData['foundation.theme.tokens'] = ResolveFoundationThemeTokensAction::run(settings: $settings, resolveSettings: false);
    }

    $site = preparePublicChrome(frontendData: $frontendData);
    $footers = chromeElements(renderPublicChromeView('footer.index', ['site' => $site]), '//footer[@id="footer"]');
    expect($footers)->toHaveCount(1);

    return $footers[0]->getAttribute('class');
}

it('renders the footer without its shadow unless the theme setting turns it on', function (): void {
    expect(renderedFooterClasses(null))->toContain('capell-product-footer')->not->toContain('capell-product-footer--shadow')
        ->and(renderedFooterClasses(false))->not->toContain('capell-product-footer--shadow')
        ->and(renderedFooterClasses(true))->toContain('capell-product-footer--shadow')
        ->and((new FoundationThemeSettings)->footer_shadow)->toBeFalse();
});

it('draws the footer glow and accent line only for the shadow modifier', function (): void {
    $css = foundationThemeCss();
    $plainBackground = $css->where('selector', '.capell-product-footer')->where('property', 'background')->pluck('value')->implode(' ');

    expect($plainBackground)->not->toContain('gradient')
        ->and($css->where('selector', '.capell-product-footer::before')->all())->toBe([])
        ->and($css->where('selector', '.capell-product-footer--shadow')->where('property', 'background')->pluck('value')->implode(' '))->toContain('radial-gradient')
        ->and($css->where('selector', '.capell-product-footer--shadow::before')->where('property', 'content')->all())->not->toBe([]);
});

it('adds the footer shadow setting switched off without overwriting a saved choice', function (): void {
    $migrationName = '2026_11_30_233000_add_theme_foundation_footer_shadow';
    expect((new FoundationThemeSettingsMigrationProvider)->getSettingMigrations())->toContain($migrationName);

    $query = static fn () => DB::table('settings')->where('group', 'theme_foundation')->where('name', 'footer_shadow');
    $query()->delete();
    $migration = require dirname(__DIR__, 2) . '/database/settings/' . $migrationName . '.php';
    throw_unless($migration instanceof SettingsMigration, RuntimeException::class);

    $migration->up();
    expect($query()->value('payload'))->toBe('false');

    app(SettingsMigrator::class)->update('theme_foundation.footer_shadow', static fn (): bool => true);
    $migration->up();
    expect($query()->value('payload'))->toBe('true')
        ->and($query()->count())->toBe(1);
});

it('shows a site without a logo as its name alone, wrapped to at most two lines', function (): void {
    $title = 'The Northumberland Heritage Railway Preservation Society';
    $site = preparePublicChrome(title: $title);
    $html = renderPublicChromeView('header.index', ['site' => $site]);
    $brandLinks = chromeElements($html, '//a[contains(concat(" ", normalize-space(@class), " "), " capell-product-header__brand-link ")]');

    expect($brandLinks)->toHaveCount(1)
        ->and(trim($brandLinks[0]->textContent))->toBe($title)
        // A label that replaces the visible name stops voice control matching what is on screen.
        ->and($brandLinks[0]->hasAttribute('aria-label'))->toBeFalse()
        ->and(chromeElements($html, '//a[contains(@class, "capell-product-header__brand-link")]//*[self::img or self::svg]'))->toBe([]);

    $css = foundationThemeCss();
    $logoText = $css->where('selector', '.capell-product-header__logo-text')->pluck('value', 'property');

    // A pseudo-element on the name text is how the placeholder square was drawn.
    expect($css->filter(static fn (array $declaration): bool => str_starts_with($declaration['selector'], '.capell-product-header__logo-text:'))->all())->toBe([])
        ->and($logoText->get('white-space'))->toBe('normal')
        ->and($logoText->get('line-clamp'))->toBe('2')
        ->and($logoText->get('-webkit-line-clamp'))->toBe('2')
        ->and($logoText->get('overflow-wrap'))->toBe('break-word');

    // A one-word name must never break mid-word ("Fieldnot es"): the brand column keeps at least its longest word.
    expect($css->where('selector', '.capell-product-header__brand')->pluck('value', 'property')->get('min-width'))->toBe('min-content');
});
