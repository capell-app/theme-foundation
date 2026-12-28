<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support\Assets;

use Capell\Core\Contracts\Rendering\FrontendResourceContributor;
use Capell\Core\Data\Rendering\Assets\FrontendResourceContributionData;
use Capell\Core\Data\Rendering\Assets\FrontendResourceData;
use Capell\Core\Data\Rendering\FrontendResourceContextData;
use Capell\Core\Models\Theme;
use Capell\Core\ThemeStudio\Preview\ThemePreviewContext;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\FoundationTheme\Support\Tailwind\TailwindAssetsGenerator;
use Capell\Frontend\Data\Assets\PublicResourceSourceData;
use Capell\Frontend\Data\Assets\ViteResourceSourceData;
use Capell\Frontend\Support\Assets\ThemeMetaAssetContributor;
use Capell\Frontend\Support\Assets\ViteManifestReader;
use Illuminate\Foundation\Vite;
use Symfony\Component\Filesystem\Path;

final class FoundationThemeAssetContributor implements FrontendResourceContributor
{
    public function __construct(
        private readonly ThemeMetaAssetContributor $themeRowAssets,
        private readonly ViteManifestReader $manifests,
        private readonly Vite $vite,
    ) {}

    public function resources(FrontendResourceContextData $context): array
    {
        $resources = [];
        $buildDirectory = $this->frontendBuildDirectory($context);

        if ($this->shouldLoadFrontendCss($context)) {
            $resources[] = FrontendResourceData::style(
                handle: 'capell-app/theme-foundation:frontend-style',
                package: FoundationThemeServiceProvider::$packageName,
                source: new ViteResourceSourceData($this->frontendCssPath(), $buildDirectory),
                criticalCssEligible: true,
            );
        }

        $themeCss = $this->themeCssResource($context, $buildDirectory);

        if ($themeCss instanceof FrontendResourceData) {
            $resources[] = $themeCss;
        }

        if ($this->shouldLoadRuntimeJavaScript($context)) {
            $resources[] = FrontendResourceData::moduleScript(
                handle: 'capell-app/theme-foundation:runtime',
                package: FoundationThemeServiceProvider::$packageName,
                source: new ViteResourceSourceData('resources/js/capell-frontend.js', 'vendor/capell-theme-foundation'),
            );
        }

        return [
            ...$this->projectResources($context),
            ...array_map(
                static fn (FrontendResourceData $resource): FrontendResourceContributionData => new FrontendResourceContributionData($resource),
                $resources,
            ),
        ];
    }

    /**
     * The project's own stylesheet and scripts.
     *
     * The installer names them on the site's first theme. A theme that extends
     * it is stored without them, so without this the owner loses their own
     * styles the moment they apply another theme.
     *
     * @return list<FrontendResourceContributionData>
     */
    private function projectResources(FrontendResourceContextData $context): array
    {
        $themeKey = $this->activeThemeKey($context);
        $registry = resolve(ThemeRegistry::class);
        $parentKey = $themeKey !== null && $registry->has($themeKey) ? $registry->definition($themeKey)->extends : null;

        if ($parentKey === null || $context->theme?->key === $parentKey) {
            return [];
        }

        $parent = Theme::query()->where('key', $parentKey)->first();

        if (! $parent instanceof Theme) {
            return [];
        }

        $linked = array_map(
            static fn (FrontendResourceContributionData $contribution): string => $contribution->resource->handle,
            $this->themeRowAssets->resources($context),
        );
        $inherited = $this->themeRowAssets->resources(new FrontendResourceContextData(
            page: $context->page,
            site: $context->site,
            language: $context->language,
            layout: $context->layout,
            theme: $parent,
            runtime: $context->runtime,
        ));

        return array_values(array_filter(
            $inherited,
            fn (FrontendResourceContributionData $contribution): bool => ! in_array($contribution->resource->handle, $linked, true)
                && $this->isServable($contribution->resource),
        ));
    }

    /** One missing file would cost the page every stylesheet, so only link what is there. */
    private function isServable(FrontendResourceData $resource): bool
    {
        return match (true) {
            $resource->source instanceof ViteResourceSourceData => $this->isBuilt($resource->source),
            $resource->source instanceof PublicResourceSourceData => is_file(public_path(strtok($resource->source->path, '?#') ?: '')),
            default => true,
        };
    }

    private function isBuilt(ViteResourceSourceData $source): bool
    {
        if ($this->vite->isRunningHot()) {
            return true;
        }

        $manifestPath = public_path(trim($source->buildDirectory, '/') . '/manifest.json');
        $manifest = is_file($manifestPath) ? $this->manifests->read($manifestPath) : null;

        return is_array($manifest) && isset($manifest[$source->entry]);
    }

    private function frontendCssPath(): string
    {
        $path = config('capell-theme-foundation.tailwind.output_css', 'resources/css/capell/frontend.css');

        return is_string($path) && $path !== '' ? $path : 'resources/css/capell/frontend.css';
    }

    private function frontendBuildDirectory(FrontendResourceContextData $context): string
    {
        $buildDirectory = $context->theme?->getMeta('assets_path', 'build');

        return is_string($buildDirectory) && $buildDirectory !== '' ? $buildDirectory : 'build';
    }

    private function shouldLoadFrontendCss(FrontendResourceContextData $context): bool
    {
        $value = data_get($context->theme?->meta, 'frontend_runtime.uses_foundation_theme_css');

        return is_bool($value) ? $value : true;
    }

    private function shouldLoadRuntimeJavaScript(FrontendResourceContextData $context): bool
    {
        return $context->runtime->usesIslands
            || $context->runtime->usesLivewire
            || ($context->runtime->modules['theme-foundation-runtime'] ?? false)
            || $this->themeUsesFoundationScript($context);
    }

    /** A theme that extends Foundation says so in its definition, as with `uses_alpine`; a site's own theme settings win. */
    private function themeUsesFoundationScript(FrontendResourceContextData $context): bool
    {
        $setting = data_get($context->theme?->meta, 'frontend_runtime.uses_foundation_script');

        if (is_bool($setting)) {
            return $setting;
        }

        $themeKey = $this->activeThemeKey($context);
        $registry = resolve(ThemeRegistry::class);

        return $themeKey !== null
            && $registry->has($themeKey)
            && data_get($registry->definition($themeKey)->frontend, 'runtime.uses_foundation_script') === true;
    }

    private function themeCssResource(FrontendResourceContextData $context, string $buildDirectory): ?FrontendResourceData
    {
        $themeKey = $this->activeThemeKey($context);

        if (! is_string($themeKey) || $themeKey === '' || $themeKey === 'default') {
            return null;
        }

        if (! config('capell-theme-foundation.tailwind.split_theme_css', true)
            && ! $this->shouldUseSplitRollbackFallback()) {
            return null;
        }

        $directory = config('capell-theme-foundation.tailwind.theme_css_output_directory', 'resources/css/capell/themes');
        $directory = is_string($directory) && $directory !== '' ? $directory : 'resources/css/capell/themes';

        $projectSource = $this->projectRelativeThemeCssSource($directory, $themeKey);
        $built = $projectSource === null ? null : new ViteResourceSourceData($projectSource, $buildDirectory);
        $handle = 'capell-app/theme-foundation:theme-' . $themeKey;

        if ($built instanceof ViteResourceSourceData && $this->isBuilt($built)) {
            return FrontendResourceData::style(
                handle: $handle,
                package: FoundationThemeServiceProvider::$packageName,
                source: $built,
                criticalCssEligible: true,
            );
        }

        return $this->packagedThemeCss($themeKey, $handle);
    }

    /** The project has not built this theme's styles, as on every production site that has just added it. */
    private function packagedThemeCss(string $themeKey, string $handle): ?FrontendResourceData
    {
        $publicPath = PackagedThemeStylesheet::publicPath($themeKey);

        if (is_file(public_path($publicPath))) {
            return FrontendResourceData::style(
                handle: $handle,
                package: FoundationThemeServiceProvider::$packageName,
                source: new PublicResourceSourceData($publicPath),
                criticalCssEligible: true,
            );
        }

        $contents = PackagedThemeStylesheet::contents($themeKey);

        return $contents === null ? null : FrontendResourceData::inlineStyle(
            handle: $handle,
            package: FoundationThemeServiceProvider::$packageName,
            content: $contents,
        );
    }

    private function shouldUseSplitRollbackFallback(): bool
    {
        $path = $this->absoluteFrontendCssPath();

        if ($path === null) {
            // A missing source cannot prove that the combined bundle was
            // regenerated. Keep the previously generated split asset live.
            return true;
        }

        // capell-security-scan: local-stream reads a built theme asset manifest in the public build directory
        $contents = @file_get_contents($path);

        if (! is_string($contents)) {
            return true;
        }

        if (str_contains($contents, TailwindAssetsGenerator::COMBINED_GENERATION_MARKER)) {
            return false;
        }

        // Pre-marker combined bundles retained conditioned child-theme imports;
        // do not emit a second per-theme stylesheet alongside those imports.
        preg_match_all('/@import\s+"([^"]+)"/', $contents, $matches);

        foreach ($matches[1] as $import) {
            if (basename($import) !== 'theme-foundation.css'
                && str_starts_with(basename($import), 'theme-')
                && str_ends_with($import, '.css')) {
                return false;
            }
        }

        return true;
    }

    private function absoluteFrontendCssPath(): ?string
    {
        $path = $this->frontendCssPath();

        $absolutePath = Path::isAbsolute($path)
            ? Path::canonicalize($path)
            : (str_starts_with($path, 'resources/')
                ? Path::canonicalize(resource_path(substr($path, strlen('resources/'))))
                : Path::canonicalize(base_path($path)));

        return is_file($absolutePath) ? $absolutePath : null;
    }

    private function activeThemeKey(FrontendResourceContextData $context): ?string
    {
        $previewContext = resolve(ThemePreviewContext::class);

        if ($previewContext->previewing
            && is_string($previewContext->themeKey)
            && $previewContext->themeKey !== '') {
            return $previewContext->themeKey;
        }

        return $context->theme?->key;
    }

    private function projectRelativeThemeCssSource(string $directory, string $themeKey): ?string
    {
        $projectPath = Path::canonicalize(base_path());
        $realProjectPath = realpath($projectPath);

        if ($realProjectPath === false) {
            return null;
        }

        $realProjectPath = Path::canonicalize($realProjectPath);
        $directoryPath = Path::isAbsolute($directory)
            ? Path::canonicalize($directory)
            : Path::makeAbsolute($directory, $projectPath);
        $realDirectoryPath = realpath($directoryPath);

        if ($realDirectoryPath === false) {
            return null;
        }

        $realDirectoryPath = Path::canonicalize($realDirectoryPath);

        if (! Path::isBasePath($projectPath, $directoryPath)
            || ! Path::isBasePath($realProjectPath, $realDirectoryPath)) {
            return null;
        }

        $sourcePath = Path::canonicalize($directoryPath . '/' . $themeKey . '.css');
        $realSourcePath = realpath($sourcePath);

        if (! Path::isBasePath($directoryPath, $sourcePath)
            || $realSourcePath === false
            || ! is_file($realSourcePath)) {
            return null;
        }

        $realSourcePath = Path::canonicalize($realSourcePath);

        if (! Path::isBasePath($realDirectoryPath, $realSourcePath)) {
            return null;
        }

        return str_replace('\\', '/', Path::makeRelative($sourcePath, $projectPath));
    }
}
