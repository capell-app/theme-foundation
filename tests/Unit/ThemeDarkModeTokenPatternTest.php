<?php

declare(strict_types=1);

test('dark-mode themes pin readable tokens inside the dark media query', function (): void {
    $packagesPath = dirname(__DIR__, 3);

    $expectations = [
        'theme-blog/resources/css/theme-blog.css' => ['--eser-ink: oklch(90% 0.015 85);', '--eser-paper: oklch(16% 0.012 265);'],
    ];

    foreach ($expectations as $relativePath => $tokens) {
        $css = file_get_contents($packagesPath . '/' . $relativePath);

        expect($css)->toContain('@media (prefers-color-scheme: dark)')
            ->and($css)->toContain('color-scheme: dark;');

        foreach ($tokens as $token) {
            expect($css)->toContain($token);
        }
    }
});

test('the business theme uses the class-driven dark-mode contract', function (): void {
    $packagesPath = dirname(__DIR__, 3);
    $themes = [
        'theme-business/resources/css/theme-business.css' => [
            'selector' => '.rco-shell',
            'darkBindings' => ['--rco-ink', '--rco-surface', '--rco-panel'],
        ],
    ];

    foreach ($themes as $relativePath => $theme) {
        $css = (string) file_get_contents($packagesPath . '/' . $relativePath);

        $selector = preg_quote('.dark ' . $theme['selector'], '/');
        $matchCount = preg_match(
            '/' . $selector . ' \{(?<body>.*?)\}/s',
            $css,
            $matches,
        );

        $darkRuleBody = preg_replace('/\s+/', ' ', trim($matches['body'] ?? ''));

        expect($matchCount)->toBe(1)
            ->and($darkRuleBody)->toContain('color-scheme: dark;')
            ->and($css)->not->toContain('@media (prefers-color-scheme: dark)');

        foreach ($theme['darkBindings'] as $binding) {
            expect($darkRuleBody)->toContain($binding);
        }
    }
});

test('theme screenshot declarations match their implemented colour schemes', function (): void {
    $packagesPath = dirname(__DIR__, 3);
    $expectedSchemes = [
        'theme-blog' => ['light', 'dark'],
        'theme-platform' => ['dark'],
    ];
    // Preset entries render a light preset over the dark-only base theme, so they capture both schemes.
    $presetEntrySchemes = [
        'platform-homepage-daylight' => ['light', 'dark'],
    ];

    foreach ($expectedSchemes as $packageDirectory => $schemes) {
        $manifestPath = $packagesPath . '/' . $packageDirectory . '/docs/screenshots.json';
        $manifest = json_decode((string) file_get_contents($manifestPath), true, flags: JSON_THROW_ON_ERROR);
        $entries = is_array($manifest) && is_array($manifest['entries'] ?? null)
            ? $manifest['entries']
            : [];

        expect($entries)->not->toBeEmpty();

        foreach ($entries as $entry) {
            $entryId = is_array($entry) && is_string($entry['id'] ?? null)
                ? $entry['id']
                : 'unknown';

            expect(is_array($entry) ? ($entry['colorSchemes'] ?? null) : null)->toBe(
                $presetEntrySchemes[$entryId] ?? $schemes,
                sprintf('%s entry %s does not declare its implemented colour schemes.', $packageDirectory, $entryId),
            );
        }
    }
});
