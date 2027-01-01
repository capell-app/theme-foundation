<?php

declare(strict_types=1);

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
