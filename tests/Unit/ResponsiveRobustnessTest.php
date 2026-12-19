<?php

declare(strict_types=1);

function responsiveRobustnessStylesheet(string $theme): string
{
    $packagesRoot = dirname(__DIR__, 3);
    $path = $packagesRoot . "/{$theme}/resources/css/{$theme}.css";

    if ($theme === 'theme-foundation') {
        $path = $packagesRoot . '/theme-foundation/resources/css/theme/theme.css';
    }

    $contents = file_get_contents($path);

    throw_unless(is_string($contents), RuntimeException::class, "Expected stylesheet at [{$path}].");

    return $contents;
}

it('protects every theme shell from unbroken submitted text', function (): void {
    $foundation = responsiveRobustnessStylesheet('theme-foundation');

    expect($foundation)->toMatch(
        '/\.site-theme-shell\s*\{[^}]*overflow-wrap:\s*break-word;/s',
    );
});
