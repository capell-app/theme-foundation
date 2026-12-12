<?php

declare(strict_types=1);

use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\FoundationTheme\Actions\ValidateThemeCatalogueEntryAction;
use Capell\FoundationTheme\Console\Commands\MakeFoundationThemeCommand;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\FoundationTheme\Providers\FoundationThemeSiteSpecServiceProvider;
use Capell\FoundationTheme\Settings\FoundationThemeSettings;

require_once __DIR__ . '/../Support/ThemeCatalogueScreenshotSurfaceGap.php';

it('declares foundation as the default theme package', function (): void {
    $manifest = themePackageManifest('theme-foundation');
    $composer = themePackageComposer('theme-foundation');

    expect($manifest['name'])->toBe('capell-app/theme-foundation')
        ->and($composer['name'])->toBe('capell-app/theme-foundation')
        ->and($manifest['manifest-version'])->toBe(3)
        ->and($manifest['kind'])->toBe('theme')
        ->and($manifest['themeKey'])->toBe('default')
        ->and($manifest['extends'])->toBeNull()
        ->and($manifest['settings'])->toBe([FoundationThemeSettings::class]);
});

it('advertises the release-facing DesignSpec producer contract', function (): void {
    $manifest = themePackageManifest('theme-foundation');

    expect($manifest['capabilities'])->toContain(
        'design-spec-v1',
        'deterministic-theme-compiler',
        'project-build-capell-theme-artifact',
    )
        ->and($manifest['description'])->toBeString()->not->toBeEmpty()
        ->and(data_get($manifest, 'marketplace.summary'))->toBeString()->not->toBeEmpty();
});

it('declares its catalogue generator without claiming the core theme command', function (): void {
    $manifest = themePackageManifest('theme-foundation');
    $contributions = $manifest['contributes'] ?? null;

    throw_unless(is_array($contributions), RuntimeException::class, 'Theme contributions must be an array.');

    $commands = collect($contributions)->where('type', 'console-command');

    expect(data_get($manifest, 'commands.makeTheme'))->toBe('capell:make-foundation-theme')
        ->and($commands->pluck('commands')->flatten()->all())->toContain('capell:make-foundation-theme')
        ->not->toContain('capell:make-theme')->not->toContain('capell:make:theme')
        ->and($commands->pluck('commandClasses')->flatten()->all())->toContain(MakeFoundationThemeCommand::class);
});

it('registers only the shipped foundation theme service provider', function (): void {
    $manifest = themePackageManifest('theme-foundation');
    $composer = themePackageComposer('theme-foundation');

    expect($manifest['providers']['runtime'])->toBe([
        FoundationThemeServiceProvider::class,
    ])
        ->and($manifest['providers']['admin'])->toBe([])
        ->and($manifest['providers']['frontend'])->toBe([])
        ->and($composer['extra']['laravel']['providers'])->toBe([
            FoundationThemeServiceProvider::class,
            FoundationThemeSiteSpecServiceProvider::class,
        ]);
});

it('declares its dynamic public route without deferred route contributions', function (): void {
    $manifest = themePackageManifest('theme-foundation');
    $contributions = $manifest['contributes'] ?? null;
    $commands = $manifest['commands'] ?? null;

    throw_unless(is_array($contributions), RuntimeException::class, 'Theme contributions must be an array.');
    throw_unless(is_array($commands), RuntimeException::class, 'Theme commands must be an array.');

    expect(collect($contributions)->where('type', 'console-command')->pluck('commands')->flatten()->all())
        ->toEqualCanonicalizing(array_values(array_filter($commands, is_string(...))))
        ->and(data_get($manifest, 'security.publicSurface.routeNames'))->toBe([
            'GET /_capell/foundation-dynamic-form/{reference} (capell-theme-foundation.dynamic-form-fragments.show)',
        ])
        ->and(data_get($manifest, 'contributionTraceability.deferredContributions'))->toBe([])
        ->and(glob(dirname(__DIR__, 2) . '/routes/*.php') ?: [])->toBe([]);
});

it('defines the Foundation Theme Studio parent contract', function (): void {
    $definition = FoundationThemeServiceProvider::definition();
    $preset = $definition->presets[0];
    $presetKeys = array_map(static fn ($definitionPreset): string => $definitionPreset->key, $definition->presets);

    expect($definition->key)->toBe('default')
        ->and($definition->package)->toBe('capell-app/theme-foundation')
        ->and($definition->extends)->toBeNull()
        ->and($definition->includedSections)->toContain('navigation')
        ->and($definition->includedSections)->toContain('hero')
        ->and($definition->includedSections)->toContain('features')
        ->and($definition->includedSections)->toContain('proof')
        ->and($definition->includedSections)->toContain('content-listing')
        ->and($definition->includedSections)->toContain('cta')
        ->and($definition->includedSections)->toContain('footer')
        ->and($presetKeys)->toBe(['default', 'newsprint', 'zine', 'gallery', 'terminal', 'edition', 'night-stage', 'studio', 'supper'])
        ->and($preset->values)->toMatchArray([
            'primaryColor' => '#1c1917',
            'accentColor' => '#44403c',
            'neutralColor' => '#78716c',
            'surfaceColor' => '#fafaf9',
            'foregroundColor' => '#1c1917',
            'headingFont' => 'inter',
            'bodyFont' => 'inter',
            'radius' => 'md',
            'cardStyle' => 'hairline',
        ])
        ->and($definition->runtime->value)->toBe('blade')
        ->and($definition->assets)->toHaveKey('css');
});

it('registers a Theme Studio definition that matches the manifest', function (): void {
    $manifest = themePackageManifest('theme-foundation');

    $registry = new ThemeRegistry;
    $registry->register(FoundationThemeServiceProvider::definition());

    $themeKey = $manifest['themeKey'] ?? null;
    $packageName = $manifest['name'] ?? null;
    $parentTheme = $manifest['extends'] ?? null;

    throw_unless(is_string($themeKey), RuntimeException::class, 'Foundation Theme key must be a string.');
    throw_unless(is_string($packageName), RuntimeException::class, 'Foundation Theme package name must be a string.');
    throw_unless(is_string($parentTheme) || $parentTheme === null, RuntimeException::class, 'Foundation Theme parent must be a string or null.');

    expect($registry->has($themeKey))->toBeTrue();

    $registered = $registry->definition($themeKey);

    expect($registered->key)->toBe($themeKey)
        ->and($registered->key)->toBe(FoundationThemeServiceProvider::THEME_KEY)
        ->and($registered->package)->toBe($packageName)
        ->and($registered->extends)->toBe($parentTheme)
        ->and($registry->has($themeKey))->toBeTrue();
});

it('declares committed marketplace screenshots', function (): void {
    $manifest = themePackageManifest('theme-foundation');
    $screenshots = data_get($manifest, 'marketplace.screenshots');

    throw_unless(is_array($screenshots), RuntimeException::class, 'Foundation Theme marketplace screenshots must be an array.');

    $paths = collect($screenshots)
        ->map(function (mixed $screenshot): string {
            throw_unless(is_array($screenshot), RuntimeException::class, 'Foundation Theme marketplace screenshot entries must be arrays.');

            $path = $screenshot['path'] ?? null;

            throw_unless(is_string($path), RuntimeException::class, 'Foundation Theme marketplace screenshot path must be a string.');

            return $path;
        })
        ->values();

    expect($paths)->toHaveCount(8)
        ->and($paths->filter(fn (string $path): bool => str_starts_with($path, 'docs/screenshots/') && str_ends_with($path, '.webp')))->toHaveCount(7)
        ->and($paths->filter(fn (string $path): bool => str_starts_with($path, 'docs/assets/marketplace/') && str_ends_with($path, '.svg')))->toHaveCount(0)
        ->and($paths)->toContain(
            'docs/screenshots/foundation-chrome-homepage.webp',
            'docs/screenshots/foundation-directory.webp',
            'docs/screenshots/foundation-detail.webp',
            'docs/screenshots/foundation-contact.webp',
            'docs/screenshots/foundation-empty.webp',
            'docs/screenshots/foundation-not-found.webp',
            'docs/screenshots/foundation-cta.webp',
        );

    foreach ($paths as $path) {
        expect(is_file(dirname(__DIR__, 2) . '/' . $path))->toBeTrue();
    }
});

it('keeps the canonical catalogue screenshot matrix light-only', function (): void {
    $screenshots = foundationThemeScreenshotsContract();
    $entries = collect(foundationThemeManifestList($screenshots, 'entries'))
        ->reject(fn (array $entry): bool => ($entry['evidenceScope'] ?? null) === 'foundation-real-chrome')
        ->values();
    $surfaces = [
        'homepage',
        'directory',
        'detail',
        'contact',
        'empty',
        'not-found',
        'cta',
    ];
    $viewports = ['desktop', 'tablet', 'mobile'];
    $routes = [
        'foundation-homepage' => '/theme-default',
        'foundation-directory' => '/theme-default-directory',
        'foundation-detail' => '/theme-default-detail',
        'foundation-contact' => '/theme-default-contact',
        'foundation-empty' => '/theme-default-empty',
        'foundation-not-found' => '/theme-default-404',
        'foundation-cta' => '/theme-default-cta',
    ];

    $expectedIds = collect($surfaces)
        ->flatMap(fn (string $surface): array => collect($viewports)
            ->map(fn (string $viewport): string => $viewport === 'desktop'
                ? "foundation-{$surface}"
                : "foundation-{$surface}-{$viewport}")
            ->all())
        ->values();

    expect($entries)->toHaveCount(21)
        ->and($entries->pluck('id')->sort()->values()->all())->toBe($expectedIds->sort()->values()->all())
        ->and($entries->pluck('colorSchemes')->unique()->values()->all())->toBe([['light']]);

    foreach ($entries as $entry) {
        $id = $entry['id'] ?? null;
        $target = $entry['target'] ?? null;
        $url = $entry['url'] ?? null;
        $screenshotPath = $entry['screenshotPath'] ?? null;

        throw_unless(is_string($id), RuntimeException::class, 'Foundation screenshot id must be a string.');
        throw_unless(is_string($target), RuntimeException::class, 'Foundation screenshot target must be a string.');
        throw_unless(is_string($url), RuntimeException::class, 'Foundation screenshot URL must be a string.');
        throw_unless(is_string($screenshotPath), RuntimeException::class, 'Foundation screenshot path must be a string.');

        $surfaceId = preg_replace('/-(tablet|mobile)$/', '', $id);
        throw_unless(is_string($surfaceId), RuntimeException::class, 'Foundation screenshot surface id must be a string.');

        expect($routes)->toHaveKey($surfaceId)
            ->and($target)->toBe($routes[$surfaceId])
            ->and($url)->toBe($routes[$surfaceId])
            ->and($url)->not->toStartWith('/screenshot-fixtures/')
            ->and($entry['waitFor'] ?? null)->toBeString()->not->toBeEmpty();

        if (in_array($surfaceId, ['foundation-contact', 'foundation-cta'], true)) {
            expect($entry['waitFor'])->toContain('#main', 'form', 'input[name="name"]', 'input[name="email"]', 'textarea[name="message"]');
        }

        if ($surfaceId === 'foundation-detail') {
            expect($entry['waitFor'])->toBe('#main article.capell-page-content');
        }

        expect(is_file(dirname(__DIR__, 2) . '/' . str_replace('packages/theme-foundation/', '', $screenshotPath)))->toBeTrue();
    }
});

it('declares separate runner-only Foundation chrome proof at desktop and mobile sizes', function (): void {
    $screenshots = foundationThemeScreenshotsContract();
    $entries = collect(foundationThemeManifestList($screenshots, 'entries'))
        ->filter(fn (array $entry): bool => ($entry['evidenceScope'] ?? null) === 'foundation-real-chrome')
        ->keyBy('id');

    expect($screenshots['generatedFor'] ?? null)->toBe('shared-capell-screenshot-runner')
        ->and($screenshots['provenancePolicy'] ?? null)->toBe('runner-only-v1')
        ->and($entries->keys()->sort()->values()->all())->toBe([
            'foundation-chrome-homepage',
            'foundation-chrome-homepage-mobile',
        ]);

    foreach ([
        'foundation-chrome-homepage' => [
            'viewport' => 'desktop',
            'light' => 'packages/theme-foundation/docs/screenshots/foundation-chrome-homepage.webp',
            'dark' => 'packages/theme-foundation/docs/screenshots/foundation-chrome-homepage-dark.webp',
        ],
        'foundation-chrome-homepage-mobile' => [
            'viewport' => 'mobile',
            'light' => 'packages/theme-foundation/docs/screenshots/foundation-chrome-homepage-mobile.webp',
            'dark' => 'packages/theme-foundation/docs/screenshots/foundation-chrome-homepage-mobile-dark.webp',
        ],
    ] as $id => $contract) {
        $entry = $entries->get($id);
        throw_unless(is_array($entry), RuntimeException::class, 'Foundation chrome screenshot entry must be an array.');

        $assertions = collect(foundationThemeManifestList($entry, 'assertions'));

        expect($entry['target'] ?? null)->toBe('/')
            ->and($entry['url'] ?? null)->toBe('/')
            ->and($entry['scenario'] ?? null)->toBe('frontend-page')
            ->and($entry['required'] ?? null)->toBeTrue()
            ->and($entry['viewport'] ?? null)->toBe($contract['viewport'])
            ->and($entry['colorSchemes'] ?? null)->toBe(['light', 'dark'])
            ->and($entry['screenshotPath'] ?? null)->toBe($contract['light'])
            ->and($entry['darkScreenshotPath'] ?? null)->toBe($contract['dark'])
            ->and($entry['waitFor'] ?? null)->toContain('#header', '.capell-product-header__brand-link :is(svg, img)', 'nav', '#main', '#footer')
            ->and($entry['assertions'] ?? null)->toBeArray()
            ->and($assertions->pluck('type')->all())
            ->toContain('visible', 'no-horizontal-overflow')
            ->and($assertions->where('type', 'no-horizontal-overflow')->pluck('selector')->all())
            ->toContain('html', '#header');
    }
});

it('declares standalone theme packages as frontend themes', function (string $packageDirectory, string $composerName, string $themeKey): void {
    $manifest = themePackageManifest($packageDirectory);
    $composer = themePackageComposer($packageDirectory);
    $requires = data_get($manifest, 'dependencies.requires');

    if (! is_array($requires)) {
        throw new RuntimeException('Theme package manifest dependencies.requires must be an array.');
    }

    $description = $manifest['description'] ?? null;
    $product = $manifest['product'] ?? null;

    throw_unless(is_string($description), RuntimeException::class, 'Theme package description must be a string.');
    throw_unless(is_array($product), RuntimeException::class, 'Theme package product metadata must be an array.');

    expect($manifest['name'])->toBe($composerName)
        ->and($composer['name'])->toBe($composerName)
        ->and($manifest['kind'])->toBe('theme')
        ->and($manifest['themeKey'])->toBe($themeKey)
        ->and($manifest['extends'] ?? null)->toBeIn([null, 'default'])
        ->and($requires)->toContain('capell-app/core')
        ->and($requires)->toContain('capell-app/frontend')
        ->and($product['group'] ?? null)->toBeIn(['Capell Essentials', 'Capell Themes'])
        ->and(mb_strtolower($description))->not->toContain('generated by capell:make-theme')->not->toContain('generated by capell:make-foundation-theme')
        ->and(mb_strtolower($description))->not->toContain('scaffold');
})->with('standalone theme packages');

dataset('standalone theme packages', function (): array {
    $packagesDirectory = foundationThemePackagesDirectory();
    $themeManifests = glob($packagesDirectory . '/theme-*/capell.json') ?: [];
    $themeManifests = array_filter(
        $themeManifests,
        fn (string $manifestPath): bool => basename(dirname($manifestPath)) !== 'theme-business-solutions',
    );

    sort($themeManifests);

    if ($themeManifests === []) {
        throw new RuntimeException("No standalone theme manifests were discovered in [{$packagesDirectory}].");
    }

    $packages = [];

    foreach ($themeManifests as $manifestPath) {
        $packageDirectory = basename(dirname($manifestPath));
        $manifest = themePackageManifest($packageDirectory);
        $themeKey = $manifest['themeKey'] ?? null;
        if (($manifest['kind'] ?? null) !== 'theme') {
            continue;
        }

        if (! is_string($themeKey)) {
            continue;
        }

        $packages[$themeKey] = [
            $packageDirectory,
            $manifest['name'],
            $themeKey,
        ];
    }

    if ($packages === []) {
        throw new RuntimeException("No standalone theme package contracts were discovered in [{$packagesDirectory}].");
    }

    return $packages;
});

it('agrees with docs/themes.json and ThemeDefinitionData for each standalone theme package', function (string $packageDirectory, string $composerName, string $themeKey): void {
    // Wave 1.4 — delegates the capell.json <-> docs/themes.json <->
    // ThemeDefinitionData <-> docs/screenshots.json cross-check to the
    // extracted ValidateThemeCatalogueEntryAction, the same Action
    // `capell:validate-themes` and `scripts/validate-themes.php` use, so this
    // suite and the command stay in lock-step from one source of truth.
    $packagesDirectory = foundationThemePackagesDirectory();

    $result = ValidateThemeCatalogueEntryAction::run($packageDirectory, $packagesDirectory);
    $violations = themeCatalogueViolationsExcludingKnownScreenshotSurfaceGap($themeKey, $result->violations);

    expect($result->themeKey)->toBe($themeKey)
        ->and($violations)->toBe([], "Theme package \"{$composerName}\" failed ValidateThemeCatalogueEntryAction: " . implode(' ', $violations));
})->with('standalone theme packages');

/**
 * @return array<string, mixed>
 */
function themePackageManifest(string $packageDirectory): array
{
    return foundationThemeManifestMap(json_decode(
        (string) file_get_contents(foundationThemePackagesDirectory() . '/' . $packageDirectory . '/capell.json'),
        true,
        flags: JSON_THROW_ON_ERROR,
    ));
}

/**
 * @return array<string, mixed>
 */
function foundationThemeScreenshotsContract(): array
{
    return foundationThemeManifestMap(json_decode(
        (string) file_get_contents(dirname(__DIR__, 2) . '/docs/screenshots.json'),
        true,
        flags: JSON_THROW_ON_ERROR,
    ));
}

/**
 * @return array<string, mixed>
 */
function themePackageComposer(string $packageDirectory): array
{
    return foundationThemeManifestMap(json_decode(
        (string) file_get_contents(foundationThemePackagesDirectory() . '/' . $packageDirectory . '/composer.json'),
        true,
        flags: JSON_THROW_ON_ERROR,
    ));
}

function foundationThemePackagesDirectory(): string
{
    $candidates = [
        dirname(__DIR__, 3),
        dirname(__DIR__, 5) . '/packages',
    ];

    foreach ($candidates as $candidate) {
        if (is_file($candidate . '/theme-foundation/capell.json')) {
            $packagesDirectory = realpath($candidate);

            if (is_string($packagesDirectory)) {
                return $packagesDirectory;
            }
        }
    }

    throw new RuntimeException('Unable to locate the Capell packages directory from the Foundation Theme test bootstrap.');
}

/**
 * @return array<string, mixed>
 */
function foundationThemeManifestMap(mixed $value): array
{
    throw_unless(is_array($value), RuntimeException::class, 'Expected Foundation Theme manifest map.');

    $map = [];

    foreach ($value as $key => $item) {
        if (is_string($key)) {
            $map[$key] = $item;
        }
    }

    return $map;
}

/**
 * @param  array<string, mixed>  $manifest
 * @return list<array<string, mixed>>
 */
function foundationThemeManifestList(array $manifest, string $key): array
{
    $items = $manifest[$key] ?? [];

    throw_unless(is_array($items), RuntimeException::class, 'Expected Foundation Theme manifest list.');

    $list = [];

    foreach ($items as $item) {
        if (is_array($item)) {
            $list[] = foundationThemeManifestMap($item);
        }
    }

    return $list;
}
