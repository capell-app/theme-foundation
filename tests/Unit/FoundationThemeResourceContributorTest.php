<?php

declare(strict_types=1);

use Capell\Core\Data\Rendering\Assets\FrontendResourceContributionData;
use Capell\Core\Data\Rendering\FrontendResourceContextData;
use Capell\Core\Data\Rendering\FrontendRuntimeManifestData;
use Capell\Core\Enums\Rendering\FrontendResourceKind;
use Capell\Core\Enums\Rendering\RenderingStrategyEnum;
use Capell\Core\Models\Theme;
use Capell\Core\ThemeStudio\Data\ThemeDefinitionData;
use Capell\Core\ThemeStudio\Preview\ThemePreviewContext;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\FoundationTheme\Support\Assets\FoundationThemeAssetContributor;
use Capell\FoundationTheme\Support\Tailwind\TailwindAssetsGenerator;
use Capell\Frontend\Data\Assets\PublicResourceSourceData;
use Capell\Frontend\Data\Assets\ViteResourceSourceData;
use Capell\Tests\Support\OwnedTestbenchSkeleton;
use Capell\ThemeBlog\BlogThemeServiceProvider;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    OwnedTestbenchSkeleton::useStorageProject(app());
});

it('contributes typed application CSS and conditional Foundation runtime resources', function (): void {
    $runtime = FrontendRuntimeManifestData::forRenderingStrategy(RenderingStrategyEnum::BladeOnly);
    $context = new FrontendResourceContextData(null, null, null, null, null, $runtime);
    $resources = resolve(FoundationThemeAssetContributor::class)->resources($context);

    expect($resources)->toHaveCount(1)
        ->and($resources[0]->resource->kind)->toBe(FrontendResourceKind::Style)
        ->and($resources[0]->resource->source)->toBeInstanceOf(ViteResourceSourceData::class);

    $runtime->usesIslands = true;
    $resources = resolve(FoundationThemeAssetContributor::class)->resources($context);

    expect($resources)->toHaveCount(2)
        ->and($resources[1]->resource->handle)->toBe('capell-app/theme-foundation:runtime')
        ->and($resources[1]->resource->kind)->toBe(FrontendResourceKind::ModuleScript);
});

it('loads the Foundation script on a plain page of a theme that says it needs it', function (bool $previewing): void {
    resolve(ThemeRegistry::class)->register(new ThemeDefinitionData(
        key: 'with-script',
        name: 'With script',
        description: '',
        package: 'capell-app/theme-foundation',
        previewImage: '',
        tags: [],
        bestFit: [],
        presets: [],
        frontend: ['runtime' => ['uses_foundation_script' => true]],
        extends: 'default',
    ));
    $theme = Theme::factory()->create(['key' => $previewing ? 'default' : 'with-script']);

    if ($previewing) {
        app()->instance(ThemePreviewContext::class, new ThemePreviewContext(themeKey: 'with-script', presetKey: 'default', previewing: true));
    }

    $handles = fn (Theme $theme): array => collect(resolve(FoundationThemeAssetContributor::class)->resources(new FrontendResourceContextData(
        null,
        null,
        null,
        null,
        $theme,
        FrontendRuntimeManifestData::forRenderingStrategy(RenderingStrategyEnum::BladeOnly),
    )))->pluck('resource.handle')->all();

    expect($handles($theme))->toContain('capell-app/theme-foundation:runtime');

    // The owner of a site can still switch it off for their theme.
    $theme->meta = ['frontend_runtime' => ['uses_foundation_script' => false]];
    expect($handles($theme))->not->toContain('capell-app/theme-foundation:runtime');
})->with(['the live theme' => false, 'a theme in preview' => true]);

it('honours a theme opt out from the Foundation stylesheet', function (): void {
    $theme = Theme::factory()->create([
        'meta' => [
            'frontend_runtime' => [
                'uses_foundation_theme_css' => false,
            ],
        ],
    ]);
    $context = new FrontendResourceContextData(
        null,
        null,
        null,
        null,
        $theme,
        FrontendRuntimeManifestData::forRenderingStrategy(RenderingStrategyEnum::BladeOnly),
    );

    $resources = resolve(FoundationThemeAssetContributor::class)->resources($context);

    expect(collect($resources)->pluck('resource.handle')->all())
        ->not->toContain('capell-app/theme-foundation:frontend-style');
});

it('contributes the active split theme stylesheet', function (): void {
    $filesystem = resolve(Filesystem::class);
    $directory = storage_path('framework/testing/capell-theme-foundation-split-' . uniqid());
    $filesystem->ensureDirectoryExists($directory);
    $filesystem->put($directory . '/blog.css', '.blog {}');

    config()->set('capell-theme-foundation.tailwind.split_theme_css', true);
    config()->set('capell-theme-foundation.tailwind.theme_css_output_directory', $directory);

    try {
        $theme = Theme::factory()->create(['key' => 'blog']);
        $context = new FrontendResourceContextData(
            null,
            null,
            null,
            null,
            $theme,
            FrontendRuntimeManifestData::forRenderingStrategy(RenderingStrategyEnum::BladeOnly),
        );
        $resources = resolve(FoundationThemeAssetContributor::class)->resources($context);

        expect(collect($resources)->pluck('resource.handle')->all())
            ->toContain('capell-app/theme-foundation:theme-blog');
    } finally {
        $filesystem->deleteDirectory($directory);
    }
});

it('uses the current preview stylesheet when the contributor outlives a synthetic request', function (): void {
    $filesystem = resolve(Filesystem::class);
    $directory = storage_path('framework/testing/capell-theme-foundation-preview-' . uniqid());
    $filesystem->ensureDirectoryExists($directory);
    $filesystem->put($directory . '/platform.css', '.platform {}');
    $filesystem->put($directory . '/blog.css', '.blog {}');

    config()->set('capell-theme-foundation.tailwind.split_theme_css', true);
    config()->set('capell-theme-foundation.tailwind.theme_css_output_directory', $directory);

    app()->instance(ThemePreviewContext::class, new ThemePreviewContext(
        themeKey: 'default',
        presetKey: 'default',
        previewing: true,
    ));
    $contributor = resolve(FoundationThemeAssetContributor::class);

    app()->instance(ThemePreviewContext::class, new ThemePreviewContext(
        themeKey: 'platform',
        presetKey: 'platform',
        previewing: true,
    ));

    try {
        $theme = Theme::factory()->create(['key' => 'blog']);
        $context = new FrontendResourceContextData(
            null,
            null,
            null,
            null,
            $theme,
            FrontendRuntimeManifestData::forRenderingStrategy(RenderingStrategyEnum::BladeOnly),
        );
        $resources = $contributor->resources($context);

        expect(collect($resources)->pluck('resource.handle')->all())
            ->toContain('capell-app/theme-foundation:theme-platform')
            ->not->toContain('capell-app/theme-foundation:theme-blog');
    } finally {
        $filesystem->deleteDirectory($directory);
    }
});

it('omits an active split theme stylesheet that has not been generated', function (): void {
    config()->set('capell-theme-foundation.tailwind.split_theme_css', true);
    config()->set(
        'capell-theme-foundation.tailwind.theme_css_output_directory',
        storage_path('framework/testing/capell-theme-foundation-missing-' . uniqid()),
    );
    $theme = Theme::factory()->create(['key' => 'not-generated']);
    $context = new FrontendResourceContextData(
        null,
        null,
        null,
        null,
        $theme,
        FrontendRuntimeManifestData::forRenderingStrategy(RenderingStrategyEnum::BladeOnly),
    );
    $resources = resolve(FoundationThemeAssetContributor::class)->resources($context);

    expect(collect($resources)->pluck('resource.handle')->all())
        ->not->toContain('capell-app/theme-foundation:theme-not-generated');
});

it('keeps a previously generated split stylesheet live during a rollback transition', function (): void {
    $filesystem = resolve(Filesystem::class);
    $directory = storage_path('framework/testing/capell-theme-foundation-rollback-' . uniqid());
    $frontendPath = $directory . '/frontend.css';
    $relativeFrontendPath = str_replace(base_path() . '/', '', $frontendPath);

    $filesystem->ensureDirectoryExists($directory);
    $filesystem->put($frontendPath, '@import "tailwindcss";' . PHP_EOL);
    $filesystem->put($directory . '/blog.css', '.blog {}');

    config()->set('capell-theme-foundation.tailwind.split_theme_css', false);
    config()->set('capell-theme-foundation.tailwind.output_css', $relativeFrontendPath);
    config()->set('capell-theme-foundation.tailwind.theme_css_output_directory', $directory);

    try {
        $theme = Theme::factory()->create(['key' => 'blog']);
        $context = new FrontendResourceContextData(
            null,
            null,
            null,
            null,
            $theme,
            FrontendRuntimeManifestData::forRenderingStrategy(RenderingStrategyEnum::BladeOnly),
        );
        $contributor = resolve(FoundationThemeAssetContributor::class);

        expect(collect($contributor->resources($context))->pluck('resource.handle')->all())
            ->toContain('capell-app/theme-foundation:theme-blog');

        $filesystem->put(
            $frontendPath,
            '/* ' . TailwindAssetsGenerator::COMBINED_GENERATION_MARKER . ' */' . PHP_EOL
                . '@import "tailwindcss";' . PHP_EOL,
        );

        expect(collect($contributor->resources($context))->pluck('resource.handle')->all())
            ->not->toContain('capell-app/theme-foundation:theme-blog');
    } finally {
        $filesystem->deleteDirectory($directory);
    }
});

it('recognizes an unmarked legacy combined bundle during rollback', function (): void {
    $filesystem = resolve(Filesystem::class);
    $directory = storage_path('framework/testing/capell-theme-foundation-rollback-legacy-' . uniqid());
    $frontendPath = $directory . '/frontend.css';
    $relativeFrontendPath = str_replace(base_path() . '/', '', $frontendPath);

    $filesystem->ensureDirectoryExists($directory);
    $filesystem->put(
        $frontendPath,
        '@import "resources/css/theme-foundation.css";' . PHP_EOL
            . '@import "resources/css/theme-blog.css";' . PHP_EOL,
    );
    $filesystem->put($directory . '/blog.css', '.blog {}');

    config()->set('capell-theme-foundation.tailwind.split_theme_css', false);
    config()->set('capell-theme-foundation.tailwind.output_css', $relativeFrontendPath);
    config()->set('capell-theme-foundation.tailwind.theme_css_output_directory', $directory);

    try {
        $theme = Theme::factory()->create(['key' => 'blog']);
        $context = new FrontendResourceContextData(
            null,
            null,
            null,
            null,
            $theme,
            FrontendRuntimeManifestData::forRenderingStrategy(RenderingStrategyEnum::BladeOnly),
        );

        expect(collect(resolve(FoundationThemeAssetContributor::class)->resources($context))
            ->pluck('resource.handle')->all())
            ->not->toContain('capell-app/theme-foundation:theme-blog');
    } finally {
        $filesystem->deleteDirectory($directory);
    }
});

it('keeps split output for an unmarked legacy split bundle with Foundation CSS only', function (): void {
    $filesystem = resolve(Filesystem::class);
    $directory = storage_path('framework/testing/capell-theme-foundation-rollback-foundation-' . uniqid());
    $frontendPath = $directory . '/frontend.css';
    $relativeFrontendPath = str_replace(base_path() . '/', '', $frontendPath);

    $filesystem->ensureDirectoryExists($directory);
    $filesystem->put($frontendPath, '@import "resources/css/theme-foundation.css";' . PHP_EOL);
    $filesystem->put($directory . '/blog.css', '.blog {}');

    config()->set('capell-theme-foundation.tailwind.split_theme_css', false);
    config()->set('capell-theme-foundation.tailwind.output_css', $relativeFrontendPath);
    config()->set('capell-theme-foundation.tailwind.theme_css_output_directory', $directory);

    try {
        $theme = Theme::factory()->create(['key' => 'blog']);
        $context = new FrontendResourceContextData(
            null,
            null,
            null,
            null,
            $theme,
            FrontendRuntimeManifestData::forRenderingStrategy(RenderingStrategyEnum::BladeOnly),
        );

        expect(collect(resolve(FoundationThemeAssetContributor::class)->resources($context))
            ->pluck('resource.handle')->all())
            ->toContain('capell-app/theme-foundation:theme-blog');
    } finally {
        $filesystem->deleteDirectory($directory);
    }
});

/** @return list<string> file paths and inline styles, in page order */
function themeResourceSources(Theme $theme): array
{
    $context = new FrontendResourceContextData(
        null,
        null,
        null,
        null,
        $theme,
        FrontendRuntimeManifestData::forRenderingStrategy(RenderingStrategyEnum::BladeOnly),
    );

    return array_map(
        static fn (FrontendResourceContributionData $contribution): string => match (true) {
            $contribution->resource->source instanceof ViteResourceSourceData => $contribution->resource->source->entry,
            $contribution->resource->source instanceof PublicResourceSourceData => $contribution->resource->source->path,
            default => 'inline ' . $contribution->resource->handle,
        },
        array_values(resolve(FoundationThemeAssetContributor::class)->resources($context)),
    );
}

describe('a theme applied on top of the site\'s first theme', function (): void {
    beforeEach(function (): void {
        resolve(ThemeRegistry::class)->register(BlogThemeServiceProvider::definition());
        File::ensureDirectoryExists(public_path('build'));
        $this->manifest = public_path('build/manifest.json');
        $this->originalManifest = File::exists($this->manifest) ? File::get($this->manifest) : null;
        $this->published = public_path('vendor/capell/themes/blog.css');
        File::delete($this->published);
        File::put($this->manifest, json_encode(['resources/css/app.css' => ['file' => 'assets/app.css', 'isEntry' => true]], JSON_THROW_ON_ERROR));
        Theme::factory()->create(['key' => 'default', 'meta' => ['assets' => ['resources/css/app.css', 'resources/js/never-built.js']]]);
        $this->theme = Theme::factory()->create(['key' => 'blog', 'meta' => []]);
    });

    afterEach(function (): void {
        File::delete($this->published);
        $original = $this->originalManifest;
        is_string($original) ? File::put($this->manifest, $original) : File::delete($this->manifest);
    });

    it('keeps the project stylesheet and leaves out a file that was never built', function (): void {
        // Bug caught: the applied theme's row names no files, so the project's own stylesheet was dropped.
        expect(themeResourceSources($this->theme))
            ->toContain('resources/css/app.css')
            ->not->toContain('resources/js/never-built.js');
    });

    it('does not link the project stylesheet twice when the theme names it as well', function (): void {
        $this->theme->forceFill(['meta' => ['assets' => ['resources/css/app.css']]])->save();

        expect(themeResourceSources($this->theme))->not->toContain('resources/css/app.css');
    });

    it('prints the packaged styles until they are published, then links them', function (): void {
        // Bug caught: production does not build the theme's styles, so its header and footer had none.
        expect(themeResourceSources($this->theme))->toContain('inline capell-app/theme-foundation:theme-blog');

        File::ensureDirectoryExists(dirname((string) $this->published));
        File::put($this->published, '.blog {}');

        expect(themeResourceSources($this->theme))
            ->toContain('vendor/capell/themes/blog.css')
            ->not->toContain('inline capell-app/theme-foundation:theme-blog');
    });
});
