<?php

declare(strict_types=1);

use Capell\FoundationTheme\Data\ThemeDemoInstallData;
use Capell\FoundationTheme\Support\Demo\ThemeDemoMedia;

it('normalizes theme demo install data', function (): void {
    $data = new ThemeDemoInstallData(
        siteNames: ['Demo Site', ''],
        languageCodes: ['en', 'cy'],
        baseUrl: 'https://demo.test/',
        force: true,
        profile: ' after-hours ',
    );

    expect($data->siteNames)->toBe(['Demo Site'])
        ->and($data->languageCodes)->toBe(['en', 'cy'])
        ->and($data->baseUrl)->toBe('https://demo.test')
        ->and($data->force)->toBeTrue();

    expect($data->profile)->toBe('after-hours');
});

it('provides public safe demo media urls', function (): void {
    $urls = ThemeDemoMedia::forTheme('commerce');

    expect($urls)->not->toBeEmpty();

    foreach ($urls as $url) {
        expect($url)
            ->toStartWith('/vendor/capell-theme-foundation/demo-media/')
            ->not->toContain('admin')
            ->not->toContain('signed')
            ->not->toContain('filament');
    }
});

it('resolves every first-party non-foundation theme to a deliberate media pool', function (): void {
    $defaultMedia = ThemeDemoMedia::groupedForTheme('default');
    $themeKeys = ['blog', 'business', 'knowledge', 'platform'];

    foreach ($themeKeys as $themeKey) {
        expect(ThemeDemoMedia::groupedForTheme($themeKey))
            ->not->toBe($defaultMedia, "Theme [{$themeKey}] must not inherit Foundation's default media pool.");
    }
});

it('does not retain a media alias for the retired Photography theme', function (): void {
    expect(ThemeDemoMedia::groupedForTheme('photography'))
        ->toBe(ThemeDemoMedia::groupedForTheme('default'));
});

it('keeps local service proof media relevant to plumbing and electrical work', function (): void {
    $businessMedia = ThemeDemoMedia::groupedForTheme('business');

    expect($businessMedia['detail'])
        ->toHaveCount(2)
        ->and($businessMedia['detail'][0])->toBe(themeDemoInstallMediaUrl('local-services/detail-1.webp'))
        ->and($businessMedia['detail'][1])->toBe(themeDemoInstallMediaUrl('local-services/detail-2.webp'))
        ->and($businessMedia['proof'])
        ->toHaveCount(3)
        ->and($businessMedia['proof'][0])->toBe(themeDemoInstallMediaUrl('local-services/proof-1.webp'))
        ->and($businessMedia['proof'][1])->toBe(themeDemoInstallMediaUrl('local-services/proof-2.webp'));
});

function themeDemoInstallMediaUrl(string $path): string
{
    return '/vendor/capell-theme-foundation/demo-media/' . $path;
}
