<?php

declare(strict_types=1);

use Capell\Core\ThemeStudio\Assets\ThemeTokenStore;
use Capell\Core\ThemeStudio\Data\BrandProfileData;

it('stores token css under isolated theme preset and brand keys', function (): void {
    $brand = new BrandProfileData(
        primaryColor: '#123456',
        accentColor: '#92400e',
    );

    $store = new ThemeTokenStore(storage_path('framework/testing/theme-tokens'));

    $firstPath = $store->put('corporate', 'boardroom', $brand);
    $secondPath = $store->put('platform', 'launchpad', $brand);

    expect($firstPath)->not->toBe($secondPath)
        ->and(file_exists($firstPath))->toBeTrue()
        ->and(file_get_contents($firstPath))->toContain('--theme-primary: #123456;')
        ->and(basename($firstPath))->not->toContain('corporate')
        ->and(basename($firstPath))->not->toContain('boardroom')
        ->and(basename($secondPath))->not->toContain('platform')
        ->and(basename($secondPath))->not->toContain('launchpad');
});

it('does not rewrite token css when the generated content is unchanged', function (): void {
    $brand = new BrandProfileData(
        primaryColor: '#123456',
        accentColor: '#92400e',
    );

    $store = new ThemeTokenStore(storage_path('framework/testing/theme-tokens-idempotent'));

    $path = $store->put('corporate', 'boardroom', $brand);
    touch($path, 1_000);
    clearstatcache(true, $path);
    $firstModifiedAt = filemtime($path);

    $secondPath = $store->put('corporate', 'boardroom', $brand);
    clearstatcache(true, $path);

    expect($secondPath)->toBe($path)
        ->and(filemtime($path))->toBe($firstModifiedAt);
});
