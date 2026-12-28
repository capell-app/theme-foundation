<?php

declare(strict_types=1);

use Capell\Core\Support\Assets\FinishedStylesheetRegistry;
use Capell\FoundationTheme\Actions\ResolveFoundationThemeTokensAction;

it('brings finished public and admin styles that go before the pair of Core', function (): void {
    $styles = dirname(__DIR__, 2) . '/publishes/styles/';
    $registry = resolve(FinishedStylesheetRegistry::class);
    $registry->register('resources/css/capell/frontend.css', __FILE__);

    expect($registry->all())->toMatchArray([
        'resources/css/capell/frontend.css' => $styles . 'frontend.css',
        'resources/css/filament/admin/theme.css' => $styles . 'admin-theme.css',
    ]);
});

it('builds the finished public styles with the palette the theme uses', function (): void {
    $script = (string) file_get_contents(dirname(__DIR__, 4) . '/scripts/build-finished-styles.mjs');
    preg_match('/const colours = \{(.+?)\n\}/s', $script, $block);
    preg_match_all("/^\s+'?([a-z-]+)'?: '([^']+)',$/m", $block[1] ?? '', $colours);

    expect(array_combine($colours[1], $colours[2]))->toEqual(
        (new ResolveFoundationThemeTokensAction)->defaultPaletteColors()->pluck('value', 'name')->all(),
    );
});

it('needs nothing beside the finished styles but files the packages publish', function (string $file): void {
    $css = (string) file_get_contents(dirname(__DIR__, 2) . '/publishes/styles/' . $file);

    expect($css)->not->toMatch('/@import|@apply|@source|@plugin/')
        ->and($css)->not->toMatch('/url\(\s*[\'"]?+(?!data:|\/vendor\/capell|#)/');
})->with(['frontend.css', 'admin-theme.css']);
