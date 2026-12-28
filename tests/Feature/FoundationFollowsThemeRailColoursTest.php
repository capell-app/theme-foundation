<?php

declare(strict_types=1);

use Capell\Admin\Data\Themes\ThemeEditorStateData;
use Capell\Core\Models\Theme;
use Capell\Core\ThemeStudio\Contracts\ThemeRuntimeSettings;
use Capell\Core\ThemeStudio\Data\BrandProfileData;
use Capell\Core\ThemeStudio\Data\ThemeDefinitionData;
use Capell\Core\ThemeStudio\Data\ThemePresetData;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\FoundationTheme\Actions\ResolveFoundationThemeTokensAction;
use Capell\FoundationTheme\Data\FoundationThemeTokensData;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\FoundationTheme\Settings\FoundationThemeSettings;
use Capell\FoundationTheme\Support\Editor\FoundationThemePreviewCss;
use Capell\Frontend\Facades\Frontend;
use Capell\LayoutBuilder\Contracts\ThemePreviewCssContributor;
use Illuminate\Support\Facades\Blade;

/**
 * Colours saved in the visual editor's theme rail live in Theme Studio's per-theme overrides. Foundation follows only
 * the colours saved there, so a site nobody changed in the rail keeps the look its Foundation settings give it.
 *
 * @param  array<string, array<string, mixed>>  $overrides
 * @param  array<string, mixed>  $form  what the form in Themes keeps on the theme record
 */
function foundationRailHead(array $overrides, string $activeTheme = FoundationThemeServiceProvider::THEME_KEY, array $form = []): string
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

    $theme = (new Theme)->forceFill(['key' => FoundationThemeServiceProvider::THEME_KEY, 'meta' => ['editor' => $form]]);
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

it('gives the canvas the variables the page will have once the colours are saved', function (): void {
    // Bug caught: the canvas got other colours than the page after the save, or none.
    $chosen = ['accentColor' => '#aa3311', 'surfaceColor' => '#f0f0e0'];
    $afterTheSave = foundationRailVariables(foundationRailHead([FoundationThemeServiceProvider::THEME_KEY => $chosen]));
    foundationRailHead([]);
    $preview = collect(app()->tagged(ThemePreviewCssContributor::TAG))->first(static fn (object $contributor): bool => $contributor instanceof FoundationThemePreviewCss);
    assert($preview instanceof FoundationThemePreviewCss);
    $theme = (new Theme)->forceFill(['key' => FoundationThemeServiceProvider::THEME_KEY]);

    expect(foundationRailVariables($preview->themePreviewCss($theme, null, $chosen)))->toBe($afterTheSave)
        ->and($afterTheSave)->toHaveKey('--foundation-accent', '#aa3311')
        // Nothing here ends the style element or stands outside it.
        ->and($preview->themePreviewCss($theme, null, $chosen))->not->toContain('<')
        ->and($preview->themePreviewCss((new Theme)->forceFill(['key' => 'corporate']), null, $chosen))->toBe('');
});

it("falls back to Foundation's setting once the rail colour is cleared", function (): void {
    foundationRailHead([FoundationThemeServiceProvider::THEME_KEY => ['accentColor' => '#aa3311']]);

    expect(foundationRailVariables(foundationRailHead([FoundationThemeServiceProvider::THEME_KEY => []])))
        ->toHaveKey('--foundation-accent', '#123456')
        ->toHaveKey('--foundation-page-bg', 'rgb(254, 254, 254)');
});

it('shows a colour chosen in Themes, unless the visual editor has another', function (): void {
    $form = ['brand' => ['accentColor' => '#AA3311'], 'surface' => ['surfaceColor' => '#fdf6ec']];
    $rail = [FoundationThemeServiceProvider::THEME_KEY => ['surfaceColor' => '#f0f0e0']];

    expect(foundationRailVariables(foundationRailHead([], form: $form)))
        ->toHaveKey('--foundation-accent', '#aa3311')
        ->toHaveKey('--foundation-page-bg', 'rgb(253, 246, 236)')
        ->and(foundationRailVariables(foundationRailHead($rail, form: $form)))
        ->toHaveKey('--foundation-accent', '#aa3311')
        ->toHaveKey('--foundation-page-bg', 'rgb(240, 240, 224)');
});

it('colours buttons and links with a primary colour chosen alone in Themes', function (): void {
    $form = ThemeEditorStateData::defaults()->metaEditor();
    $form['brand'] = ['primaryColor' => '#0B5FFF', 'accentColor' => '#f59e0b'];

    expect(foundationRailVariables(foundationRailHead([], form: $form)))
        ->toHaveKey('--foundation-primary-action', '#0b5fff')
        ->toHaveKey('--color-link', '#0b5fff');
});

it('keeps words readable on a dark page colour chosen alone in Themes', function (): void {
    $form = ['surface' => ['surfaceColor' => '#101820', 'foregroundColor' => '#111827']];

    expect(foundationRailVariables(foundationRailHead([], form: $form)))
        ->toHaveKey('--foundation-page-bg', 'rgb(16, 24, 32)')
        ->toHaveKey('--foundation-card-bg', 'rgb(16, 24, 32)')
        ->toHaveKey('--foundation-heading-fg', '#ffffff')
        ->toHaveKey('--foundation-body-fg', '#ffffff')
        ->toHaveKey('--foundation-muted-fg', '#ffffff');
});

it('keeps words readable on a white page chosen for a dark look', function (): void {
    // Bug caught: white is also what the old form stored unasked, so the pale words of the look stayed on it.
    $variables = foundationRailVariables(foundationRailHead(
        [FoundationThemeServiceProvider::THEME_KEY => ['surfaceColor' => '#ffffff']],
        form: ['preset' => ['active' => 'night-stage']],
    ));

    expect(FoundationThemeTokensData::canBeRead($variables['--foundation-heading-fg'], '#ffffff'))->toBeTrue()
        ->and(FoundationThemeTokensData::canBeRead($variables['--foundation-body-fg'], '#ffffff'))->toBeTrue();
});

it('leaves words and cards set in the Foundation settings alone when the visual editor has a background', function (): void {
    // Bug caught: the update turned a grey and a card that somebody set by hand into other colours, though nobody saved anything.
    foundationRailHead([FoundationThemeServiceProvider::THEME_KEY => ['surfaceColor' => '#fdf6ec']]);
    $settings = new FoundationThemeSettings;
    $settings->muted_text_color = '#8a8f98';
    $settings->card_background_color = '#241a2b';
    $theme = (new Theme)->forceFill(['key' => FoundationThemeServiceProvider::THEME_KEY, 'meta' => []]);

    $tokens = ResolveFoundationThemeTokensAction::run(theme: $theme, settings: $settings);

    expect($tokens->pageBackground)->toBe('rgb(253, 246, 236)')
        ->and($tokens->mutedTextColor)->toBe('#8a8f98')
        ->and($tokens->cardBackground)->toBe('rgb(36, 26, 43)');
});

it('lets links and words without a colour of their own follow a dark page', function (): void {
    $dark = foundationRailHead([], form: ['surface' => ['surfaceColor' => '#101820']]);
    $link = foundationRailVariables($dark)['--color-link'] ?? '';
    $followsPage = ':root:not(.dark) body.site-app-body {';

    expect(FoundationThemeTokensData::canBeRead($link, '#101820'))->toBeTrue()
        ->and($dark)->toContain($followsPage)
        ->and(foundationRailHead([], form: ['surface' => ['surfaceColor' => '#fff7e6']]))->not->toContain($followsPage);
});

it('keeps its look when the form in Themes holds only the colours it starts with', function (): void {
    $form = ThemeEditorStateData::defaults()->metaEditor();

    expect(foundationRailVariables(foundationRailHead([], form: $form)))->toBe(foundationRailVariables(foundationRailHead([])));
});

it('shows the fonts chosen in guided setup, unless someone chose others in the Foundation settings', function (?string $display, ?string $body, string $heading, ?string $text): void {
    $settings = new FoundationThemeSettings;
    $settings->display_font = $display ?? $settings->display_font;
    $settings->body_font = $body;

    $theme = (new Theme)->forceFill([
        'key' => FoundationThemeServiceProvider::THEME_KEY,
        'meta' => ['editor' => ['preset' => ['active' => 'newsprint'], 'tokens' => ['headingFont' => 'fraunces', 'bodyFont' => 'source-sans']]],
    ]);

    $tokens = ResolveFoundationThemeTokensAction::run(theme: $theme, settings: $settings);

    expect($tokens->displayFontStack)->toContain($heading)
        ->and($tokens->bodyFontChoiceStack)->toContain($text);
})->with([
    'nothing chosen in the settings' => [null, null, 'Fraunces', 'Source Sans 3'],
    'both chosen in the settings' => ['playfair', 'inter', 'Playfair Display', 'Inter'],
]);

it('keeps its own fonts for a site that chose none, or one it does not have', function (array $tokens): void {
    $theme = (new Theme)->forceFill(['key' => FoundationThemeServiceProvider::THEME_KEY, 'meta' => ['editor' => ['tokens' => $tokens]]]);

    expect(ResolveFoundationThemeTokensAction::run(theme: $theme, settings: new FoundationThemeSettings)->displayFontStack)->toContain('Schibsted Grotesk');
})->with(['none' => [[]], 'unknown' => [['headingFont' => 'x;}body{']]]);

/*
 * Foundation's settings reach every theme built on it, and its default face is written with the strongest rule.
 */
it('leaves the heading face to a theme that names its own, unless someone chose one', function (?string $presetFont, ?string $chosen, ?string $shown): void {
    resolve(ThemeRegistry::class)->register(new ThemeDefinitionData(
        key: 'own-face',
        name: 'Own face',
        description: 'A theme built on Foundation.',
        package: 'example/own-face',
        previewImage: '/own-face.webp',
        tags: [],
        bestFit: [],
        presets: [new ThemePresetData(key: 'own-face', name: 'Own face', description: '', previewImage: '/own-face.webp', values: array_filter(['headingFont' => $presetFont]))],
    ));

    $settings = new FoundationThemeSettings;
    $settings->display_font = $chosen ?? $settings->display_font;

    $stack = ResolveFoundationThemeTokensAction::run(theme: (new Theme)->forceFill(['key' => 'own-face']), settings: $settings)->displayFontStack;

    $shown === null ? expect($stack)->toBeNull() : expect($stack)->toContain($shown);
})->with([
    'its own face' => ['sora', null, null],
    'its own face, another chosen in the settings' => ['sora', 'playfair', 'Playfair Display'],
    'no face of its own' => [null, null, 'Schibsted Grotesk'],
]);

it('sets the page in the chosen body font, and leaves a page without one alone', function (array $tokens, bool $set): void {
    app()->instance(FoundationThemeSettings::class, new FoundationThemeSettings);
    // Foundation's own look brings a body font, so this uses one that does not.
    $theme = (new Theme)->forceFill(['key' => FoundationThemeServiceProvider::THEME_KEY, 'meta' => ['editor' => ['preset' => ['active' => 'newsprint'], 'tokens' => $tokens]]]);
    Frontend::setFrontendData('foundation.theme.tokens', ResolveFoundationThemeTokensAction::run(theme: $theme));

    $used = preg_match('/body\.site-app-body\s*\{\s*font-family:\s*var\(--theme-body-font\);/', Blade::render('<x-capell::app.head.custom />')) === 1;

    expect($used)->toBe($set);
})->with(['chosen' => [['bodyFont' => 'source-sans'], true], 'not chosen' => [[], false]]);

/*
 * Core fetches the font a theme names. Foundation's own heading font wins over that one, so without this the words
 * jump when it arrives.
 */
it('fetches the heading font it shows before the page is drawn', function (?string $font, ?string $file): void {
    $settings = new FoundationThemeSettings;
    $settings->display_font = $font;

    app()->instance(FoundationThemeSettings::class, $settings);
    Frontend::setFrontendData('foundation.theme.tokens', ResolveFoundationThemeTokensAction::run(theme: (new Theme)->forceFill(['key' => 'business'])));

    preg_match_all('/<link\s[^>]*rel="preload"[^>]*href="([^"]+)"/s', Blade::render('<x-capell::app.head.custom />'), $preloads);

    expect($preloads[1])->toBe($file === null ? [] : ['/vendor/capell-theme-foundation/fonts/' . $file]);

    foreach ($preloads[1] as $path) {
        expect(file_get_contents(dirname(__DIR__, 2) . '/resources/css/fonts.css'))->toContain("url('{$path}')");
    }
})->with([
    'its default' => [FoundationThemeSettings::DEFAULT_DISPLAY_FONT, 'SchibstedGrotesk-Variable.woff2'],
    'a chosen one' => ['fraunces', 'Fraunces-Variable.woff2'],
    'the system font, which has no file' => ['system', null],
    'none' => [null, null],
]);

it('shows the colour of the look again in the editor once a colour of the theme record is reset there', function (): void {
    // Bug caught: the preview kept the old background until the theme was saved.
    foundationRailHead([]);
    $theme = (new Theme)->forceFill(['key' => FoundationThemeServiceProvider::THEME_KEY, 'meta' => ['editor' => ['surface' => ['surfaceColor' => '#fdf6ec']]]]);
    $own = (new Theme)->forceFill(['key' => FoundationThemeServiceProvider::THEME_KEY, 'meta' => []]);

    expect(ResolveFoundationThemeTokensAction::run(theme: $theme, railValues: [])->pageBackground)
        ->toBe(ResolveFoundationThemeTokensAction::run(theme: $own)->pageBackground);
});
