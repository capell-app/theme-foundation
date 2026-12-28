<?php

declare(strict_types=1);

use Capell\FoundationTheme\Actions\ResolveFoundationThemeTokensAction;
use Capell\FoundationTheme\Settings\FoundationThemeSettings;
use Capell\FoundationTheme\Settings\FoundationThemeSettingsMigrationProvider;
use Capell\Frontend\Facades\Frontend;
use Capell\Tests\Support\CssDeclarations;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;
use Spatie\LaravelSettings\Migrations\SettingsMigrator;

/**
 * @param  array<string, string|null>  $colors
 * @return Collection<int, array{selector: string, contexts: list<string>, property: string, value: string, important: bool}>
 */
function textColorTokenDeclarations(array $colors): Collection
{
    $settings = new FoundationThemeSettings;
    foreach ($colors as $property => $value) {
        $settings->{$property} = $value;
    }

    Frontend::setFrontendData('foundation.theme.tokens', ResolveFoundationThemeTokensAction::run(settings: $settings, resolveSettings: false));
    $html = Blade::render('<x-capell::app.head.tokens />');
    preg_match('/<style>(.*?)<\/style>/s', $html, $matches);

    return collect(CssDeclarations::parse(preg_replace('/\/\*.*?\*\//s', '', $matches[1] ?? '') ?? ''));
}

/** @param Collection<int, array{selector: string, contexts: list<string>, property: string, value: string, important: bool}> $declarations */
function textColorValue(Collection $declarations, string $selector, string $property): ?string
{
    $value = $declarations->where('selector', $selector)->where('property', $property)->pluck('value')->last();

    return is_string($value) ? $value : null;
}

it('applies chosen light and dark text colours to the theme and to content typography', function (): void {
    $css = textColorTokenDeclarations([
        'body_text_color' => '#112233',
        'heading_text_color' => '#0A0B0C',
        'muted_text_color' => '#667788',
        'dark_body_text_color' => '#eeeeee',
        'dark_heading_text_color' => '#fff',
        'dark_muted_text_color' => '#aabbcc',
    ]);

    expect(textColorValue($css, ':root', '--foundation-body-fg'))->toBe('#112233')
        ->and(textColorValue($css, ':root', '--foundation-heading-fg'))->toBe('#0a0b0c')
        ->and(textColorValue($css, ':root', '--foundation-muted-fg'))->toBe('#667788')
        ->and(textColorValue($css, ':root:root:not(.dark)', '--color-base'))->toBe('17 34 51')
        ->and(textColorValue($css, ':root:root:not(.dark)', '--color-heading'))->toBe('10 11 12')
        ->and(textColorValue($css, ':root:root:not(.dark)', '--color-muted'))->toBe('102 119 136')
        ->and(textColorValue($css, '.dark:root', '--color-base'))->toBe('238 238 238')
        ->and(textColorValue($css, '.dark:root', '--color-heading'))->toBe('255 255 255')
        ->and(textColorValue($css, '.dark:root', '--color-muted'))->toBe('170 187 204');
});

it('keeps the default text colours when none are chosen or a value is not a hex colour', function (array $colors): void {
    $css = textColorTokenDeclarations($colors);

    expect(textColorValue($css, ':root', '--foundation-body-fg'))->toBe('#44403c')
        ->and(textColorValue($css, ':root', '--foundation-heading-fg'))->toBe('#1c1917')
        ->and(textColorValue($css, ':root:root:not(.dark)', '--color-base'))->toBe('68 64 60')
        ->and(textColorValue($css, ':root:root:not(.dark)', '--color-heading'))->toBe('28 25 23')
        ->and(textColorValue($css, '.dark:root', '--color-heading'))->toBe('245 245 244')
        ->and(textColorValue($css, '.dark:root', '--color-base'))->toBe('214 211 209')
        ->and(textColorValue($css, '.dark:root', '--color-muted'))->toBe('168 162 158');
})->with([
    'nothing chosen' => [[]],
    'unsafe or non-hex values' => [[
        'body_text_color' => 'red;}body{display:none',
        'heading_text_color' => 'var(--color-brand)',
        'muted_text_color' => '',
        'dark_heading_text_color' => '#12345',
    ]],
]);

it('keeps dark body text at its default when only the dark heading colour is chosen', function (): void {
    $css = textColorTokenDeclarations(['dark_heading_text_color' => '#fbbf24']);

    expect(textColorValue($css, '.dark:root', '--color-heading'))->toBe('251 191 36')
        ->and(textColorValue($css, '.dark:root', '--color-base'))->toBe('214 211 209');
});

it('adds the text colour settings empty without overwriting saved choices', function (): void {
    $migrationName = '2026_12_01_000001_add_theme_foundation_text_colors';
    expect((new FoundationThemeSettingsMigrationProvider)->getSettingMigrations())->toContain($migrationName);

    $names = ['body_text_color', 'heading_text_color', 'muted_text_color', 'dark_body_text_color', 'dark_heading_text_color', 'dark_muted_text_color'];
    $query = static fn () => DB::table('settings')->where('group', 'theme_foundation')->whereIn('name', $names);
    $query()->delete();
    $migration = require dirname(__DIR__, 2) . '/database/settings/' . $migrationName . '.php';
    throw_unless($migration instanceof SettingsMigration, RuntimeException::class);

    $migration->up();
    expect($query()->pluck('payload', 'name')->all())->toEqual(array_fill_keys($names, 'null'));

    app(SettingsMigrator::class)->update('theme_foundation.heading_text_color', static fn (): string => '#123456');
    $migration->up();
    expect($query()->where('name', 'heading_text_color')->value('payload'))->toBe('"#123456"')
        ->and($query()->count())->toBe(6);
});

it('puts readable words on whatever colour the owner gives the accent band', function (?string $light, ?string $dark, string $lightWords, string $darkWords): void {
    $css = textColorTokenDeclarations(['band_accent_background_color' => $light, 'dark_band_accent_background_color' => $dark]);

    expect(textColorValue($css, ':root', '--foundation-band-accent-fg'))->toBe($lightWords)
        ->and(textColorValue($css, '.dark:root', '--foundation-band-accent-fg'))->toBe($darkWords);
})->with([
    'dark by day, light by night' => ['#1c1917', '#f6b99a', '#ffffff', '#1c1917'],
    'light by day, dark by night' => ['#f6b99a', '#4a2157', '#1c1917', '#ffffff'],
]);
