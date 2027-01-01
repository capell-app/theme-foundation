<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Providers;

use Capell\Admin\Contracts\Dashboard\FirstRunTaskContributor;
use Capell\Admin\Contracts\Themes\ThemeEditorExtension;
use Capell\Admin\Data\Extensions\ExtensionManagementSurfaceData;
use Capell\Admin\Facades\CapellAdmin;
use Capell\Core\Actions\RegisterBlazeOptimizedViewsAction;
use Capell\Core\Contracts\Pageable;
use Capell\Core\Contracts\ProjectBuild\ProjectBuildArtifactHandler;
use Capell\Core\Contracts\Rendering\FrontendResourceContributor;
use Capell\Core\Contracts\SiteSpec\SiteSpecApplier;
use Capell\Core\Data\RenderableDefinitionData;
use Capell\Core\Data\VendorAssetData;
use Capell\Core\Enums\BlueprintGroupEnum;
use Capell\Core\Enums\FrontendRuntime;
use Capell\Core\Enums\PackageTypeEnum;
use Capell\Core\Enums\PageOrderEnum;
use Capell\Core\Enums\PresentationLoadingStrategy;
use Capell\Core\Events\CapellInstallationCompleted;
use Capell\Core\Events\PackageInstalled;
use Capell\Core\Events\PackageUninstalled;
use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\Language;
use Capell\Core\Models\Layout;
use Capell\Core\Models\Page;
use Capell\Core\Models\Site;
use Capell\Core\Models\Theme;
use Capell\Core\Support\Assets\FinishedStylesheetRegistry;
use Capell\Core\Support\Extensions\ExtensionContributionReceiptRegistry;
use Capell\Core\Support\Packages\AbstractPackageServiceProvider;
use Capell\Core\Support\Renderables\RenderableRegistry;
use Capell\Core\Support\Themes\ThemeChromeRegistry;
use Capell\Core\ThemeStudio\Data\ThemeDefinitionData;
use Capell\Core\ThemeStudio\Data\ThemePresetData;
use Capell\Core\ThemeStudio\Settings\ThemeStudioSettings;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\FoundationTheme\Actions\BuildLayoutNeighborLinksDataAction;
use Capell\FoundationTheme\Actions\PrepareFoundationPageWidgetDataAction;
use Capell\FoundationTheme\Actions\ResolveAuthMenuPayloadsAction;
use Capell\FoundationTheme\Actions\ResolveFoundationThemeTokensAction;
use Capell\FoundationTheme\Actions\ResolveResultsListingAction;
use Capell\FoundationTheme\Actions\SiteSpec\ApplyFoundationThemeSiteSpecAction;
use Capell\FoundationTheme\Console\Commands\DemoCommand;
use Capell\FoundationTheme\Console\Commands\GenerateTailwindAssetsCommand;
use Capell\FoundationTheme\Console\Commands\MakeFoundationThemeCommand;
use Capell\FoundationTheme\Console\Commands\SetupCommand;
use Capell\FoundationTheme\Console\Commands\ThemeCatalogueReportCommand;
use Capell\FoundationTheme\Console\Commands\ValidateThemesCommand;
use Capell\FoundationTheme\Contracts\OptionalExtensionAvailability;
use Capell\FoundationTheme\Contracts\ResultsListingResolver;
use Capell\FoundationTheme\Data\AuthMenuInputData;
use Capell\FoundationTheme\Data\AuthMenuRenderData;
use Capell\FoundationTheme\Data\FoundationPreparedPageData;
use Capell\FoundationTheme\Enums\FoundationSectionWidgetComponentEnum;
use Capell\FoundationTheme\Enums\FoundationThemeAssetEnum;
use Capell\FoundationTheme\Filament\AuthMenuWidget;
use Capell\FoundationTheme\Filament\Extenders\FoundationLayoutContainerSchemaExtender;
use Capell\FoundationTheme\Filament\Extenders\FoundationWidgetContentExtender;
use Capell\FoundationTheme\Filament\Extenders\SectionVariantSchemaExtender;
use Capell\FoundationTheme\Filament\Settings\FoundationThemeSettingsSchema;
use Capell\FoundationTheme\Filament\Themes\SettingsThatWinNotice;
use Capell\FoundationTheme\Listeners\RunTailwindAssetsOnPackageChange;
use Capell\FoundationTheme\Listeners\SeedStarterHomepageOnInstallCompleted;
use Capell\FoundationTheme\Listeners\TranslateThemeDescriptions;
use Capell\FoundationTheme\Livewire\Assets\Table\PageAssets;
use Capell\FoundationTheme\Livewire\Widget\Pages;
use Capell\FoundationTheme\Settings\FoundationThemeSettings;
use Capell\FoundationTheme\Support\Assets\FoundationThemeAssetContributor;
use Capell\FoundationTheme\Support\Assets\PackagedThemePicture;
use Capell\FoundationTheme\Support\Assets\PackagedThemeStylesheet;
use Capell\FoundationTheme\Support\Assets\ThemeFrontendScriptContributor;
use Capell\FoundationTheme\Support\Assets\ThemeFrontendScriptRegistry;
use Capell\FoundationTheme\Support\AuthMenuWidget as AuthMenuWidgetDefinition;
use Capell\FoundationTheme\Support\Blade\BladeDirectives;
use Capell\FoundationTheme\Support\CapellOptionalExtensionAvailability;
use Capell\FoundationTheme\Support\Dashboard\StarterHomepageFirstRunTasks;
use Capell\FoundationTheme\Support\Demo\SelfHostedDemoMedia;
use Capell\FoundationTheme\Support\DesignSpec\FoundationThemeProjectBuildArtifactHandler;
use Capell\FoundationTheme\Support\Editor\FoundationThemePreviewCss;
use Capell\FoundationTheme\Support\FoundationLayoutContainerThemePresentationProjector;
use Capell\FoundationTheme\Support\FoundationThemeRuntimeManifestContributor;
use Capell\FoundationTheme\Support\Fragments\FoundationSectionPublicLayoutWidgetPayloadContributor;
use Capell\FoundationTheme\Support\Interceptors\Themes\FoundationThemeInterceptor;
use Capell\FoundationTheme\Support\Media\CapellUrlGenerator;
use Capell\FoundationTheme\Support\Render\FoundationImageLoadingContributor;
use Capell\FoundationTheme\Support\Tailwind\TailwindAssetsGenerator;
use Capell\FoundationTheme\Support\Themes\ActivePresetSectionVariants;
use Capell\FoundationTheme\Support\Themes\FoundationPresetLooks;
use Capell\FoundationTheme\Support\Upgrade\MoveHeroEyebrowToKickerUpgradeStep;
use Capell\FoundationTheme\Support\View\FoundationThemePublicUrlViewComposer;
use Capell\FoundationTheme\Support\View\VisitorPageFrame;
use Capell\FoundationTheme\View\Components\Actions as ActionsComponent;
use Capell\FoundationTheme\View\Components\App\Body as AppBodyComponent;
use Capell\FoundationTheme\View\Components\Footer\Index as FooterIndexComponent;
use Capell\FoundationTheme\View\Components\Footer\SocialLinks as FooterSocialLinksComponent;
use Capell\FoundationTheme\View\Components\Layout\Index as LayoutIndexComponent;
use Capell\FoundationTheme\View\Components\Layout\Main as LayoutMainComponent;
use Capell\FoundationTheme\View\Components\Media\Svg;
use Capell\FoundationTheme\View\Components\NewsletterForm;
use Capell\FoundationTheme\View\Components\ThemeFormEmbed;
use Capell\FoundationTheme\View\Components\Widget\Asset\Accordion as AssetAccordionComponent;
use Capell\FoundationTheme\View\Components\Widget\Asset as AssetComponent;
use Capell\FoundationTheme\View\Components\Widget\Asset\Carousel as AssetCarouselComponent;
use Capell\FoundationTheme\View\Components\Widget\Asset\Modern as AssetModernComponent;
use Capell\FoundationTheme\View\Components\Widget\FoundationSection as FoundationSectionComponent;
use Capell\FoundationTheme\View\Components\Widget\Page\Breadcrumbs as PageBreadcrumbsComponent;
use Capell\FoundationTheme\View\Components\Widget\Page\Children as PageChildrenComponent;
use Capell\FoundationTheme\View\Components\Widget\Page\Content as PageContentComponent;
use Capell\FoundationTheme\View\Components\Widget\Page\Latest as PageLatestComponent;
use Capell\FoundationTheme\View\Components\Widget\Page\Pages as PagesComponent;
use Capell\FoundationTheme\View\Components\Widget\Page\Siblings as PageSiblingsComponent;
use Capell\FoundationTheme\View\Components\Widget\Slot as SlotComponent;
use Capell\FoundationTheme\View\Composers\HeroHeadingLevelViewComposer;
use Capell\Frontend\Contracts\AssetsRegistryInterface;
use Capell\Frontend\Contracts\FrontendComponentRegistryInterface;
use Capell\Frontend\Contracts\FrontendContextReader;
use Capell\Frontend\Contracts\FrontendOutputCacheInvalidator;
use Capell\Frontend\Contracts\FrontendRuntimeManifestContributor;
use Capell\Frontend\Data\Assets\FrontendPackageDependencyData;
use Capell\Frontend\Data\FrontendAssetData;
use Capell\Frontend\Data\FrontendContext;
use Capell\Frontend\Data\PageListingRequestData;
use Capell\Frontend\Enums\FrontendPackageDependencyType;
use Capell\Frontend\Events\FrontendContextResolved;
use Capell\Frontend\Events\FrontendRenderPreparing;
use Capell\Frontend\Support\Assets\FrontendPackageDependencyRegistry;
use Capell\Frontend\Support\Loader\PageLoader;
use Capell\Frontend\Support\Loader\SiteLoader;
use Capell\Frontend\Support\Render\PublicRenderDataContributorRegistry;
use Capell\LayoutBuilder\Contracts\Extenders\LayoutContainerSchemaExtender;
use Capell\LayoutBuilder\Contracts\Extenders\WidgetContentExtender;
use Capell\LayoutBuilder\Contracts\Extenders\WidgetSchemaExtender;
use Capell\LayoutBuilder\Contracts\LayoutContainerThemePresentationProjector;
use Capell\LayoutBuilder\Contracts\PublicLayoutWidgetPayloadContributor;
use Capell\LayoutBuilder\Contracts\ThemePreviewCssContributor;
use Capell\LayoutBuilder\Data\WidgetExtensions\WidgetExtensionCapabilitiesData;
use Capell\LayoutBuilder\Data\WidgetExtensions\WidgetExtensionDefinitionData;
use Capell\LayoutBuilder\Enums\FrontendComponentKeyEnum;
use Capell\LayoutBuilder\Enums\WidgetGeneralFieldEnum;
use Capell\LayoutBuilder\LayoutBuilderServiceProvider;
use Capell\LayoutBuilder\Support\LayoutAreas\LayoutAreaRegistry;
use Capell\LayoutBuilder\Support\WidgetExtensions\WidgetExtensionRegistrar;
use Capell\LayoutBuilder\Support\Widgets\WidgetPickerCopyRegistry;
use Illuminate\Console\Application as ConsoleApplication;
use Illuminate\Contracts\Console\Kernel as KernelContract;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Console\Kernel;
use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\View\FileViewFinder;
use Illuminate\View\View;
use Livewire\Livewire;
use Override;
use ReflectionProperty;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelSettings\Events\SettingsSaved;
use WeakMap;

final class FoundationThemeServiceProvider extends AbstractPackageServiceProvider
{
    public const string THEME_KEY = 'default';

    private const string COMPONENT_NAMESPACE = 'Capell\\FoundationTheme\\View\\Components';

    private const string SHARED_RENDERING_BOOTED = self::class . '.shared-rendering-booted';

    public static string $name = 'capell-theme-foundation';

    public static string $packageName = 'capell-app/theme-foundation';

    public static PackageTypeEnum $type = PackageTypeEnum::Theme;

    private bool $sharedRenderingBooted = false;

    public static function definition(): ThemeDefinitionData
    {
        return new ThemeDefinitionData(
            key: self::THEME_KEY,
            name: 'Foundation',
            description: 'For clubs, libraries and local groups, with opening hours, dates and notices up front.',
            package: self::$packageName,
            previewImage: '/vendor/capell/themes/foundation.webp',
            tags: ['Foundation', 'Structured', 'Default'],
            bestFit: ['Starter sites', 'Documentation', 'General publishing'],
            presets: [
                new ThemePresetData(
                    key: 'default',
                    name: 'Foundation',
                    description: 'Deep aubergine and peach on white, Schibsted Grotesk headings over Source Sans 3 and generous spacing.',
                    previewImage: '/vendor/capell/themes/foundation.webp',
                    values: [
                        'primaryColor' => '#241a2b',
                        'accentColor' => '#4a2157',
                        'neutralColor' => '#54495d',
                        'surfaceColor' => '#ffffff',
                        'foregroundColor' => '#241a2b',
                        'headingFont' => 'schibsted-grotesk',
                        'bodyFont' => 'source-sans',
                        'spacing' => 'balanced',
                        'cardStyle' => 'hairline',
                        'layoutPresentation' => 'structured',
                        'motionIntensity' => 'subtle',
                        'mediaTreatment' => 'natural',
                        'radius' => 'md',
                        'headingScale' => 'balanced',
                        'cardDensity' => 'comfortable',
                    ],
                ),
                ...FoundationPresetLooks::presets(),
            ],
            includedSections: ['navigation', 'hero', 'features', 'proof', 'content-listing', 'search', 'pagination', 'form', 'contact-split', 'opening-hours', 'cta', 'footer'],
            assets: ['css' => 'vendor/capell-theme-foundation/theme-foundation.css'],
            runtime: FrontendRuntime::Blade,
            frontend: [
                'colourUses' => ['primaryColor' => 'capell-theme-foundation::theme.primary_colour_use'],
                'sectionVariants' => [
                    'hero' => ['default', 'page', 'split', 'stacked', 'full-bleed'],
                    'features' => ['default', 'strip', 'people', 'questions'],
                    'proof' => ['default', 'quote'],
                    'content-listing' => ['default', 'dated', 'grid', 'rows', 'masonry-safe'],
                    'cta' => ['default', 'band', 'card', 'inline'],
                    'form' => ['default', 'encouraging'],
                    'pricing-value-spectrum' => ['default', 'compact'],
                    'faq-search-discovery' => ['default', 'categorised'],
                    'changelog-stream' => ['default', 'grid'],
                    'stats-display-band' => ['default', 'light'],
                ],
            ],
        );
    }

    #[Override]
    public function configurePackage(Package $package): void
    {
        $package
            ->name(self::$name)
            ->hasConfigFile()
            ->hasTranslations()
            ->hasCommands([
                DemoCommand::class,
                SetupCommand::class,
                ThemeCatalogueReportCommand::class,
                MakeFoundationThemeCommand::class,
                ValidateThemesCommand::class,
            ]);
    }

    #[Override]
    public function packageBooted(): void
    {
        $this->registerOwnViewNamespace();
        $this->bootSharedRendering();
    }

    #[Override]
    public function packageRegistered(): void
    {
        $this->app->register(ConsoleServiceProvider::class);

        // Register after all providers so this hook follows Layout Builder's own routes,
        // but still participates in activation before any dependant consumes them.
        $registerFragments = function (): void {
            $this->app->register(FoundationSharedFragmentServiceProvider::class);
        };
        if ($this->app->isBooted()) {
            $registerFragments();
        } else {
            $this->app->booting($registerFragments);
        }

        // Shared rendering must also activate when Layout Builder is installed
        // after this provider has already booted in the retained application.
        Event::listen(PackageInstalled::class, function (PackageInstalled $event): void {
            if ($event->package->name === LayoutBuilderServiceProvider::$packageName) {
                $this->bootSharedRendering();
            }
        });

        // Listened for whether or not the theme is installed yet: an install activates it part way through.
        Event::listen(CapellInstallationCompleted::class, [SeedStarterHomepageOnInstallCompleted::class, 'handle']);

        $this->app->tag([FoundationThemeProjectBuildArtifactHandler::class], ProjectBuildArtifactHandler::TAG);
        $this->app->scoped(FoundationThemeAssetContributor::class);
        $this->app->scoped(ActivePresetSectionVariants::class);
        $this->app->tag([ApplyFoundationThemeSiteSpecAction::class], SiteSpecApplier::TAG);
        $this->app->tag([StarterHomepageFirstRunTasks::class], FirstRunTaskContributor::TAG);
        $this->app->tag([SettingsThatWinNotice::class], ThemeEditorExtension::TAG);
        $this->app->tag([MoveHeroEyebrowToKickerUpgradeStep::class], MoveHeroEyebrowToKickerUpgradeStep::TAG);
        $this->app->singleton(ThemeFrontendScriptRegistry::class);
        $this->app->scoped(ThemeFrontendScriptContributor::class);
        $this->app->tag(ThemeFrontendScriptContributor::class, FrontendResourceContributor::TAG);
        $this->app->singleton(
            OptionalExtensionAvailability::class,
            CapellOptionalExtensionAvailability::class,
        );
        $this->app->scoped(ResultsListingResolver::class, ResolveResultsListingAction::class);

        $this->registerVendorNpmDependencies();
    }

    #[Override]
    protected function bootInstalledRuntime(): void
    {
        // Shared rendering must precede installed widgets on both fresh and late activation.
        $this->bootSharedRendering();
        $this->app->make(RenderableRegistry::class);

        $this->registerTailwindAssetsGenerator();
        $this->registerAssets();
        $this->registerTailwindEventListeners();
        $this->registerVendorCssJsAssets();
        $this->registerMediaUrlGenerator();
        $this->registerModelInterceptors();
        $this->registerSettingsSchemas();
        $this->registerPublicRuntimeData();
        $this->registerLayoutAreas();
        $this->registerWidgetPickerCopy();
        $this->registerAuthMenuWidgetExtension();
        $this->registerLayoutContainerSchemaExtenders();
        $this->registerWidgetSchemaExtenders();
        $this->registerLayoutContainerThemePresentationProjectors();
        $this->registerThemeChromeComponents();
        $this->registerThemeStudioDefinition();
        Event::listen(LocaleUpdated::class, [TranslateThemeDescriptions::class, 'handle']);
    }

    #[Override]
    protected function isPackageInstalled(): bool
    {
        return CapellCore::isPackageInstalled(self::$packageName);
    }

    /**
     * Other packages' views use `<x-capell-theme-foundation::...>` components, and
     * `view:cache` compiles every registered view whether or not this package is
     * installed. The package's own namespace therefore never depends on install
     * state, for anonymous and class-based components alike. View paths append on
     * every call, so each is added only when the current view services lack it.
     */
    private function registerOwnViewNamespace(): void
    {
        $views = __DIR__ . '/../../resources/views';
        $components = $views . '/components';
        $finder = $this->app->make(ViewFactory::class)->getFinder();

        $hints = $finder instanceof FileViewFinder ? $finder->getHints() : [];
        $canonicalViews = realpath($views) ?: $views;

        if (! in_array($canonicalViews, $hints['capell-theme-foundation'] ?? [], true)) {
            $finder->addNamespace('capell-theme-foundation', $views);
        }

        $this->registerAnonymousComponentPathOnce($components, 'capell-theme-foundation');
        Blade::componentNamespace(self::COMPONENT_NAMESPACE, 'capell-theme-foundation');

        // This package's views, and other packages' views, use shared `capell::`
        // components that only this package provides, so they must compile before
        // install too. Blade resolves aliases, then class namespaces, then anonymous
        // paths in registration order, so the class namespace stays with installed
        // rendering, only the three class components nothing else provides are
        // aliased here, and the anonymous fallback waits until every provider has
        // booted so any theme's own `capell` components still win.
        Blade::component(ThemeFormEmbed::class, 'capell::form-embed');
        Blade::component(FooterSocialLinksComponent::class, 'capell::footer.social-links');
        $this->registerMediaBladeComponents();
        $this->app->booted(fn () => $this->registerAnonymousComponentPathOnce($components, 'capell'));
    }

    /**
     * Blade keeps the path and the view finder keeps its hashed namespace; either can
     * be rebuilt without the other, so repair whichever half is missing.
     */
    private function registerAnonymousComponentPathOnce(string $path, string $prefix): void
    {
        foreach (Blade::getAnonymousComponentPaths() as $registered) {
            if ($registered['path'] !== $path || $registered['prefix'] !== $prefix) {
                continue;
            }

            $finder = $this->app->make(ViewFactory::class)->getFinder();
            $hints = $finder instanceof FileViewFinder ? $finder->getHints() : [];
            $canonicalPath = realpath($path) ?: $path;

            if (! in_array($canonicalPath, $hints[$registered['prefixHash']] ?? [], true)) {
                $finder->addNamespace($registered['prefixHash'], $path);
            }

            return;
        }

        Blade::anonymousComponentPath($path, $prefix);
    }

    /**
     * Shared rendering also serves an installed Layout Builder before this
     * package is installed. Completion belongs to the application, independent
     * of pre-registered namespaces or fresh provider instances. Blade aliases
     * and publish destinations can be repaired without repeating view paths,
     * composers or contributors.
     */
    private function bootSharedRendering(): void
    {
        if ($this->sharedRenderingBooted) {
            return;
        }

        if (! $this->isPackageInstalled() && (
            ! $this->app->providerIsLoaded(LayoutBuilderServiceProvider::class)
            || ! CapellCore::isPackageInstalled(LayoutBuilderServiceProvider::$packageName)
        )) {
            return;
        }

        if ($this->app->bound(self::SHARED_RENDERING_BOOTED)) {
            $this->registerBladeComponentAliases();
            $this->registerLayoutBuilderComponentAliases();
            $this->registerMediaBladeComponents();
            $this->registerPublishCommands();
            $this->sharedRenderingBooted = true;

            return;
        }

        $this->registerBladeDirectives();
        $this->registerBladeComponents();
        $this->registerPublicViewDataComposers();
        $this->registerLayoutBuilderRendering();
        $this->registerMediaBladeComponents();
        $this->registerBlazeComponents();
        $this->registerPublishCommands();
        $this->registerFrontendRuntimeManifestContributors();
        Event::listen(SettingsSaved::class, function (SettingsSaved $event): void {
            // Theme Studio settings hold the colours saved in the visual editor's theme rail, which Foundation follows.
            if (! $event->settings instanceof FoundationThemeSettings && ! $event->settings instanceof ThemeStudioSettings) {
                return;
            }

            // SettingsPage saves several groups in one transaction. Retire generated
            // HTML and edge output only once the complete settings save commits.
            DB::afterCommit(function (): void {
                if ($this->app->bound(FrontendOutputCacheInvalidator::class)) {
                    $this->app->make(FrontendOutputCacheInvalidator::class)->invalidateAll();
                }
            });
        });
        $this->registerSharedConsoleCommands();
        $this->app->instance(self::SHARED_RENDERING_BOOTED, true);
        $this->sharedRenderingBooted = true;
    }

    private function registerSharedConsoleCommands(): void
    {
        // Frontend declares the same signature, so register after all providers boot.
        $this->app->booted(function (): void {
            $this->commands([GenerateTailwindAssetsCommand::class]);

            if (! $this->app->runningInConsole() || ! $this->app->resolved(KernelContract::class)) {
                return;
            }

            $kernel = $this->app->make(KernelContract::class);
            if (! $kernel instanceof Kernel
                || ! new ReflectionProperty(Kernel::class, 'artisan')->getValue($kernel) instanceof ConsoleApplication) {
                return;
            }

            // A deferred declaration cannot replace Frontend's command in an already-built application.
            $kernel->registerCommand($this->app->make(GenerateTailwindAssetsCommand::class));
        });
    }

    private function registerTailwindAssetsGenerator(): void
    {
        $this->app->singleton(
            'capell.tailwind.generator',
            static fn ($application): TailwindAssetsGenerator => new TailwindAssetsGenerator(
                $application->make(Filesystem::class),
            ),
        );
    }

    private function registerAssets(): void
    {
        $this->app->tag(FoundationThemeAssetContributor::class, FrontendResourceContributor::TAG);

        // Register on a registry that is already bound, as installed boot always did, so the receipt keeps this
        // provider's activation context. The resolving hook then covers a registry bound later and any replacement.
        $receipts = $this->app->make(ExtensionContributionReceiptRegistry::class);
        $contexts = $receipts->activeContexts() ?: $receipts->providerContexts(self::class);

        /** @var WeakMap<AssetsRegistryInterface, true> $initialised */
        $initialised = new WeakMap;
        $register = static function (AssetsRegistryInterface $registry) use ($receipts, $contexts, $initialised): void {
            if (isset($initialised[$registry])) {
                return;
            }

            $initialised[$registry] = true;

            $receipts->withContexts($contexts, static function () use ($registry): void {
                foreach (FoundationThemeAssetEnum::cases() as $asset) {
                    $registry->registerAsset(
                        $asset->getAsset(),
                        new FrontendAssetData(component: $asset->getComponent()),
                    );
                }
            });
        };

        if ($this->app->bound(AssetsRegistryInterface::class)) {
            $register($this->app->make(AssetsRegistryInterface::class));
        }

        $this->callAfterResolving(AssetsRegistryInterface::class, $register);
    }

    private function registerBladeDirectives(): void
    {
        BladeDirectives::register();
    }

    private function registerBlazeComponents(): void
    {
        if (config('capell-theme-foundation.blaze.enabled', false) !== true) {
            return;
        }

        if ($this->app->environment('testing')) {
            return;
        }

        RegisterBlazeOptimizedViewsAction::run(__DIR__ . '/../../resources/views/components');
    }

    private function registerTailwindEventListeners(): void
    {
        Event::listen(PackageInstalled::class, [RunTailwindAssetsOnPackageChange::class, 'handleInstalled']);
        Event::listen(PackageUninstalled::class, [RunTailwindAssetsOnPackageChange::class, 'handleUninstalled']);
    }

    private function registerMediaUrlGenerator(): void
    {
        config(['media-library.url_generator' => CapellUrlGenerator::class]);
    }

    private function registerFrontendRuntimeManifestContributors(): void
    {
        $this->app->tag([FoundationThemeRuntimeManifestContributor::class], FrontendRuntimeManifestContributor::TAG);
    }

    private function registerMediaBladeComponents(): void
    {
        Blade::component(Svg::class, 'capell::media.svg');
    }

    private function registerBladeComponents(): void
    {
        $this->app->make(ViewFactory::class)->prependNamespace('capell', __DIR__ . '/../../resources/views');

        $this->registerAnonymousComponentPathOnce(__DIR__ . '/../../resources/views/components', 'capell');
        $this->registerBladeComponentAliases();
    }

    private function registerBladeComponentAliases(): void
    {
        Blade::component(AppBodyComponent::class, 'capell::app.body');
        Blade::component(FooterIndexComponent::class, 'capell::footer.index');
        Blade::component(LayoutIndexComponent::class, 'capell::layout.index');
        Blade::component(LayoutMainComponent::class, 'capell::layout.main');
        Blade::component(NewsletterForm::class, 'capell::newsletter-form');
    }

    private function registerPublicViewDataComposers(): void
    {
        ViewFacade::composer([
            'capell::widgets.auth-menu',
            'capell-theme-foundation::widgets.auth-menu',
            'capell::widget.modern.cta-section',
            'capell-theme-foundation::widget.modern.cta-section',
            'capell::components.widget.modern.cta-section',
            'capell-theme-foundation::components.widget.modern.cta-section',
            'capell::widget.modern.hero-banner',
            'capell-theme-foundation::widget.modern.hero-banner',
            'capell::components.widget.modern.hero-banner',
            'capell-theme-foundation::components.widget.modern.hero-banner',
        ], FoundationThemePublicUrlViewComposer::class);
        HeroHeadingLevelViewComposer::register();
        ViewFacade::composer('capell::visitor-page', static function (View $view): void {
            $view->with('visitorPageFrame', resolve(VisitorPageFrame::class));
        });
    }

    private function registerSettingsSchemas(): void
    {
        $this->surface()->settingsClass('theme_foundation', FoundationThemeSettings::class);
        $this->surface()->settingsSchema('theme_foundation', FoundationThemeSettingsSchema::class);
        CapellAdmin::registerExtensionManagementSurface(ExtensionManagementSurfaceData::settings(
            packageName: self::$packageName,
            label: 'capell-theme-foundation::generic.theme_foundation',
            settingsGroup: 'theme_foundation',
            icon: 'heroicon-o-swatch',
        ));
    }

    private function registerPublicRuntimeData(): void
    {
        $this->callAfterResolving(PublicRenderDataContributorRegistry::class, static function (PublicRenderDataContributorRegistry $contributors): void {
            if (! isset($contributors->all()[FoundationImageLoadingContributor::KEY])) {
                $contributors->register(new FoundationImageLoadingContributor);
            }
        });
        Event::listen(FrontendContextResolved::class, function (FrontendContextResolved $event): void {
            if ($event->context->getFrontendData('foundation.theme.tokens') === null) {
                $event->context->setFrontendData('foundation.theme.tokens', ResolveFoundationThemeTokensAction::run(
                    theme: $event->context->theme(),
                    site: $event->context->site(),
                ));
            }

            $this->preparePageRuntimeData($event);
            $this->prepareFooterRuntimeData($event);
            FoundationPreparedPageData::fromContext($event->context)?->transferTo(resolve(FrontendContextReader::class));
        });

        Event::listen(FrontendRenderPreparing::class, function (FrontendRenderPreparing $event): void {
            $this->preparePageRenderData($event);
            $this->prepareFooterRenderData($event);
        });
    }

    private function preparePageRenderData(FrontendRenderPreparing $event): void
    {
        $site = $event->renderContext->site;
        $language = $event->renderContext->language;
        $layout = $event->renderContext->layout;
        $page = $event->renderContext->page;

        if (! $site instanceof Site || ! $language instanceof Language || ! $layout instanceof Layout || ! $page instanceof Pageable || ! $page instanceof Model) {
            return;
        }

        PrepareFoundationPageWidgetDataAction::run(
            site: $site,
            language: $language,
            layout: $layout,
            page: $page,
            setFrontendData: fn (string $key, mixed $value): FrontendContextReader => $event->context->setFrontendData($key, $value),
        );

        if (! $page instanceof Page) {
            return;
        }

        // An article brings its own links to the articles before and after it.
        if ((bool) $page->getMeta('with_next_prev') && $event->context->getFrontendData('blog.article.render_data') === null) {
            $event->context->setFrontendData(
                BuildLayoutNeighborLinksDataAction::PREPARED_KEY,
                BuildLayoutNeighborLinksDataAction::load($page, $site, $language),
            );
        }

        $frontendData = $event->context->getFrontendData();
        if (! is_array($frontendData) || ! array_key_exists('foundation.page.ancestors', $frontendData)) {
            $event->context->setFrontendData(
                'foundation.page.ancestors',
                PageLoader::getPageAncestors($page, $language, $site),
            );
        }

        $frontendData = $event->context->getFrontendData();

        if (is_array($frontendData) && array_key_exists('foundation.page.home', $frontendData)) {
            return;
        }

        $event->context->setFrontendData(
            'foundation.page.home',
            PageLoader::getSiteHomePage($site, $language),
        );
    }

    private function prepareFooterRenderData(FrontendRenderPreparing $event): void
    {
        $site = $event->renderContext->site;
        $language = $event->renderContext->language;
        $page = $event->renderContext->page;
        $theme = $event->renderContext->theme;

        if (! $site instanceof Site || ! $language instanceof Language || ! $page instanceof Page || ! $theme instanceof Theme) {
            return;
        }

        $this->prepareFooterData(
            getFrontendData: fn (?string $key = null): mixed => $event->context->getFrontendData($key),
            setFrontendData: fn (string $key, mixed $value): FrontendContextReader => $event->context->setFrontendData($key, $value),
            site: $site,
            language: $language,
            page: $page,
        );
    }

    private function preparePageRuntimeData(FrontendContextResolved $event): void
    {
        $site = $event->context->site();
        $language = $event->context->language();
        $page = $event->context->page();

        if (! $site instanceof Site || ! $language instanceof Language || ! $page instanceof Page) {
            return;
        }

        $frontendData = $event->context->getFrontendData();
        if (! is_array($frontendData) || ! array_key_exists('foundation.page.ancestors', $frontendData)) {
            $event->context->setFrontendData(
                'foundation.page.ancestors',
                PageLoader::getPageAncestors($page, $language, $site),
            );
        }

        $frontendData = $event->context->getFrontendData();

        if (is_array($frontendData) && array_key_exists('foundation.page.home', $frontendData)) {
            return;
        }

        $event->context->setFrontendData(
            'foundation.page.home',
            PageLoader::getSiteHomePage($site, $language),
        );
    }

    private function prepareFooterRuntimeData(FrontendContextResolved $event): void
    {
        $site = $event->context->site();
        $language = $event->context->language();
        $page = $event->context->page();
        $theme = $event->context->theme();

        if (! $site instanceof Site || ! $language instanceof Language || ! $page instanceof Page || ! $theme instanceof Theme) {
            return;
        }

        $this->prepareFooterData(
            getFrontendData: fn (?string $key = null): mixed => $event->context->getFrontendData($key),
            setFrontendData: fn (string $key, mixed $value): FrontendContext => $event->context->setFrontendData($key, $value),
            site: $site,
            language: $language,
            page: $page,
        );
    }

    private function prepareFooterData(callable $getFrontendData, callable $setFrontendData, Site $site, Language $language, Page $page): void
    {
        $frontendData = $getFrontendData();
        $footerDataKeys = [
            'foundation.footer.contact_page',
            'foundation.footer.site_languages',
            'foundation.footer.latest_pages',
            'foundation.footer.related_sites',
        ];

        if (is_array($frontendData) && array_diff_key(array_flip($footerDataKeys), $frontendData) === []) {
            return;
        }

        $setFrontendData(
            'foundation.footer.contact_page',
            Page::getFirstPageByTypeForSite('contact', $site, $language),
        );
        $setFrontendData(
            'foundation.footer.site_languages',
            // A page made for one request, such as a booking form, has no address in another language.
            $page->exists ? SiteLoader::pageLanguages($site, $language, $page) : [],
        );
        $setFrontendData(
            'foundation.footer.latest_pages',
            PageLoader::list(new PageListingRequestData(
                language: $language,
                site: $site,
                limit: 4,
                ordering: PageOrderEnum::Latest,
                pageGroup: BlueprintGroupEnum::Default,
            )),
        );
        $setFrontendData(
            'foundation.footer.related_sites',
            SiteLoader::related($site, $language)
                ->map(function (Site $relatedSite): array {
                    $relations = $relatedSite->getRelations();
                    $siteDomain = $relations['siteDomain'] ?? null;
                    $translation = $relations['translation'] ?? null;

                    return [
                        'description' => data_get($translation, 'meta.description'),
                        'primaryColor' => $relatedSite->getThemeColor('primary'),
                        'title' => data_get($translation, 'title'),
                        'url' => data_get($siteDomain, 'full_url'),
                    ];
                })
                ->filter(fn (array $relatedSite): bool => is_string($relatedSite['url']) && $relatedSite['url'] !== '')
                ->values(),
        );
    }

    private function registerThemeChromeComponents(): void
    {
        $register = function (ThemeChromeRegistry $registry): void {
            $registry->registerHeader('capell::header.index', __('capell-admin::form.foundation_header'));
            $registry->registerFooter('capell::footer', __('capell-admin::form.foundation_footer'));
        };

        $this->callAfterResolving(ThemeChromeRegistry::class, $register);
    }

    private function registerThemeStudioDefinition(): void
    {
        $register = function (ThemeRegistry $registry): void {
            $registry->register(definition: self::definition());
        };

        $this->callAfterResolving(ThemeRegistry::class, $register);
    }

    /**
     * The Add widget window shows an icon, a plain name and one line for each section widget, not the stored
     * "Foundation Hero (homepage)" name and the shared general-purpose text.
     */
    private function registerWidgetPickerCopy(): void
    {
        $this->callAfterResolving(WidgetPickerCopyRegistry::class, static function (WidgetPickerCopyRegistry $registry): void {
            foreach (FoundationSectionWidgetComponentEnum::cases() as $component) {
                // A section keeps its own words and buttons, and only the hero has a place for the general picture.
                $registry->registerDrawn($component->value, ...$component === FoundationSectionWidgetComponentEnum::Hero ? [WidgetGeneralFieldEnum::Picture] : []);

                if (! Lang::has('capell-theme-foundation::widget_picker.' . $component->name . '.name')) {
                    continue;
                }

                $registry->registerLines(
                    $component->value,
                    static fn (string $field): mixed => trans('capell-theme-foundation::widget_picker.' . $component->name . '.' . $field),
                    $component->icon(),
                    // FoundationDemoContent names each widget "Foundation Hero (homepage)" or "Foundation Content-listing (directory)".
                    static fn (string $stored): bool => preg_match('/^Foundation [A-Za-z-]+ \([^()]+\)$/', $stored) === 1,
                    'written',
                );
            }
        });
    }

    private function registerLayoutAreas(): void
    {
        $register = function (LayoutAreaRegistry $registry): void {
            $registry->register('header', __('capell-layout-builder::generic.header_area'));
            $registry->register('footer', __('capell-layout-builder::generic.footer_area'));
        };

        $this->callAfterResolving(LayoutAreaRegistry::class, $register);
    }

    private function registerLayoutContainerSchemaExtenders(): void
    {
        // Only this registration binds the extender, so its binding key marks the tag.
        if ($this->app->bound(FoundationLayoutContainerSchemaExtender::class)) {
            return;
        }

        $this->app->singleton(FoundationLayoutContainerSchemaExtender::class);
        $this->app->tag(FoundationLayoutContainerSchemaExtender::class, LayoutContainerSchemaExtender::TAG);
    }

    private function registerWidgetSchemaExtenders(): void
    {
        // Only this registration binds the extender, so its binding key marks the tag.
        if ($this->app->bound(SectionVariantSchemaExtender::class)) {
            return;
        }

        $this->app->singleton(SectionVariantSchemaExtender::class);
        $this->app->tag(SectionVariantSchemaExtender::class, WidgetSchemaExtender::TAG);
        $this->app->tag(FoundationWidgetContentExtender::class, WidgetContentExtender::TAG);
        $this->app->tag(FoundationThemePreviewCss::class, ThemePreviewCssContributor::TAG);
    }

    private function registerLayoutContainerThemePresentationProjectors(): void
    {
        // Only this registration binds the projector, so its binding key marks the tag.
        if ($this->app->bound(FoundationLayoutContainerThemePresentationProjector::class)) {
            return;
        }

        $this->app->singleton(FoundationLayoutContainerThemePresentationProjector::class);
        $this->app->tag(
            FoundationLayoutContainerThemePresentationProjector::class,
            LayoutContainerThemePresentationProjector::TAG,
        );
    }

    private function registerModelInterceptors(): void
    {
        CapellCore::registerModelInterceptor(Theme::class, interceptorClass: FoundationThemeInterceptor::class);
    }

    private function registerVendorNpmDependencies(): void
    {
        $npmDependencies = config('capell-theme-foundation.npm_dependencies', []);

        if (! is_array($npmDependencies)) {
            return;
        }

        $dependencies = [];

        foreach ($npmDependencies as $package => $version) {
            if (! is_string($package)) {
                continue;
            }

            if ($package === '') {
                continue;
            }

            if (! is_string($version)) {
                continue;
            }

            if ($version === '') {
                continue;
            }

            $dependencies[] = new FrontendPackageDependencyData(
                name: $package,
                versionConstraint: $version,
                type: FrontendPackageDependencyType::Runtime,
                package: self::$packageName,
            );
        }

        $register = static function (FrontendPackageDependencyRegistry $registry) use ($dependencies): void {
            foreach ($dependencies as $dependency) {
                $registry->register($dependency);
            }
        };

        $this->callAfterResolving(FrontendPackageDependencyRegistry::class, $register);
    }

    private function registerVendorCssJsAssets(): void
    {
        $this->registerFinishedStyles();

        CapellCore::registerVendorAsset(
            VendorAssetData::tailwindImport('resources/css/theme-foundation.css', self::$packageName),
        );

        CapellCore::registerVendorAsset(
            VendorAssetData::tailwindSource('resources/views/**/*.blade.php', self::$packageName),
        );

        CapellCore::registerVendorAsset(
            VendorAssetData::tailwindImport('resources/css/widgets/foundation-widgets.css', self::$packageName),
        );

        CapellCore::registerVendorAsset(
            VendorAssetData::tailwindImport('swiper/css', self::$packageName),
        );

        CapellCore::registerVendorAsset(
            VendorAssetData::tailwindImport('swiper/css/autoplay', self::$packageName),
        );

        CapellCore::registerVendorAsset(
            VendorAssetData::tailwindImport('swiper/css/pagination', self::$packageName),
        );

        CapellCore::registerVendorAsset(
            VendorAssetData::tailwindImport('swiper/css/navigation', self::$packageName),
        );
    }

    /** For a site without Node.js. They cover the views of every Capell package, so they go before Core's own pair. */
    private function registerFinishedStyles(): void
    {
        $stylesheets = $this->app->make(FinishedStylesheetRegistry::class);
        $directory = dirname(__DIR__, 2) . '/publishes/styles';
        $stylesheets->register('resources/css/capell/frontend.css', $directory . '/frontend.css', priority: 10);
        $stylesheets->register('resources/css/filament/admin/theme.css', $directory . '/admin-theme.css', priority: 10);
    }

    private function registerPublishCommands(): void
    {
        $this->publishes([
            __DIR__ . '/../../publishes/build' => public_path('vendor/capell-theme-foundation'),
            __DIR__ . '/../../resources/fonts' => public_path('vendor/capell-theme-foundation/fonts'),
            ...$this->demoMediaPublishes(),
        ], 'capell-theme-foundation-assets');
        $this->publishes(PackagedThemeStylesheet::publishes(), [PackagedThemeStylesheet::PUBLISH_TAG, 'laravel-assets']);

        $this->publishes(PackagedThemePicture::publishes(), [PackagedThemePicture::PUBLISH_TAG, 'laravel-assets']);
    }

    /**
     * Self-hosted demo images: Foundation's shared pools, the pools a single
     * theme ships itself, and each installed theme's own first-screen image,
     * all served from the site's origin.
     *
     * @return array<string, string>
     */
    private function demoMediaPublishes(): array
    {
        $publishes = [];
        $target = public_path(SelfHostedDemoMedia::PUBLIC_PATH);

        if (is_dir(__DIR__ . '/../../publishes/demo-media')) {
            $publishes[__DIR__ . '/../../publishes/demo-media'] = $target;
        }

        foreach (SelfHostedDemoMedia::themePoolFiles() as $source => $relative) {
            $publishes[$source] = $target . '/' . $relative;
        }

        foreach (glob(dirname(__DIR__, 3) . '/theme-*/publishes/demo-media/*.webp') ?: [] as $source) {
            $themeKey = substr(basename(dirname($source, 3)), strlen('theme-'));

            // Foundation's folder is published above. The pages of older demos ask for its first screen
            // under the address of the other themes, so it is there too.
            if ($themeKey === 'foundation' && basename($source) !== 'first-screen.webp') {
                continue;
            }

            $publishes[$source] = basename($source) === 'first-screen.webp'
                ? $target . '/first-screen/' . $themeKey . '.webp'
                : $target . '/' . $themeKey . '/' . basename($source);
        }

        return $publishes;
    }

    private function registerLayoutBuilderRendering(): void
    {
        $this->app->make(ViewFactory::class)->addNamespace(
            'capell',
            __DIR__ . '/../../resources/views',
        );

        $this->registerAnonymousComponentPathOnce(__DIR__ . '/../../resources/views/components', 'capell');
        $this->registerLayoutBuilderComponentAliases();

        $this->registerFoundationSectionWidgetRenderables();
        $this->registerPublicLayoutWidgetPayloadContributors();

        $registerLivewireComponents = function (): void {
            Livewire::component('capell::widget.pages', Pages::class);
            Livewire::component('capell-theme-foundation::widget.pages', Pages::class);
            Livewire::component('capell-theme-foundation::assets.table.page-assets', PageAssets::class);

            if (! method_exists(Livewire::getFacadeRoot(), 'addNamespace')) {
                return;
            }

            Livewire::addNamespace(
                namespace: 'capell',
                classNamespace: 'Capell\\FoundationTheme\\Livewire',
                viewPath: __DIR__ . '/../../resources/views/livewire',
                classPath: __DIR__ . '/../Livewire',
                classViewPath: __DIR__ . '/../../resources/views/livewire',
            );

            Livewire::addNamespace(
                namespace: 'capell-theme-foundation',
                classNamespace: 'Capell\\FoundationTheme\\Livewire',
                viewPath: __DIR__ . '/../../resources/views/livewire',
                classPath: __DIR__ . '/../Livewire',
                classViewPath: __DIR__ . '/../../resources/views/livewire',
            );

        };

        if ($this->app->isBooted()) {
            $registerLivewireComponents();
        } else {
            $this->app->booted($registerLivewireComponents);
        }

        $this->callAfterResolving(FrontendComponentRegistryInterface::class, function (FrontendComponentRegistryInterface $registry): void {
            $registry
                ->register(
                    key: FrontendComponentKeyEnum::SectionWidget->value,
                    component: 'capell::section.widget',
                    props: [
                        'asset',
                        'class',
                        'color',
                        'icon',
                        'image',
                        'linkText',
                        'loop',
                        'meta',
                        'size',
                        'summary',
                        'tags',
                        'title',
                        'url',
                    ],
                )
                ->register(
                    key: FrontendComponentKeyEnum::SectionTeamMember->value,
                    component: 'capell::section.team-member',
                    props: [
                        'asset',
                        'class',
                        'color',
                        'icon',
                        'image',
                        'linkText',
                        'loop',
                        'meta',
                        'size',
                        'summary',
                        'title',
                        'url',
                    ],
                );
        });
    }

    private function registerLayoutBuilderComponentAliases(): void
    {
        Blade::componentNamespace(self::COMPONENT_NAMESPACE, 'capell');
        Blade::component(AssetComponent::class, 'capell::widget.asset');
        Blade::component(AssetAccordionComponent::class, 'capell::widget.asset.accordion');
        Blade::component(AssetComponent::class, 'capell::widget.asset.banners');
        Blade::component(AssetCarouselComponent::class, 'capell::widget.asset.carousel');
        Blade::component(AssetComponent::class, 'capell::widget.asset.features');
        Blade::component(AssetComponent::class, 'capell::widget.asset.media');
        Blade::component(AssetComponent::class, 'capell::widget.asset.testimonials');
        Blade::component(AssetComponent::class, 'capell::widget.asset.widgets');

        foreach (AssetModernComponent::NAMES as $name) {
            Blade::component(AssetModernComponent::class, 'capell::widget.modern.' . $name);
        }

        Blade::component(FoundationSectionComponent::class, 'capell-theme-foundation::widget.foundation-section');
        Blade::component(PageBreadcrumbsComponent::class, 'capell::widget.page.breadcrumbs');
        Blade::component(ActionsComponent::class, 'capell::actions');
        Blade::component(ActionsComponent::class, 'capell-theme-foundation::actions');
        Blade::component(PageContentComponent::class, 'capell-widget-page-content');
        Blade::component(PageContentComponent::class, 'capell::widget.page.content');
        Blade::component(SlotComponent::class, 'capell::widget.slot');
        Blade::component('capell-theme-foundation::components.widget.wrapper', 'capell-layout-builder::widget.wrapper');
        Blade::component(PageChildrenComponent::class, 'capell::widget.page.children');
        Blade::component(PageLatestComponent::class, 'capell::widget.page.latest');
        Blade::component(PageSiblingsComponent::class, 'capell::widget.page.siblings');
        Blade::component(PagesComponent::class, 'capell::widget.asset.pages');
    }

    private function registerFoundationSectionWidgetRenderables(): void
    {
        $this->callAfterResolving(RenderableRegistry::class, static function (RenderableRegistry $registry): void {
            foreach (FoundationSectionWidgetComponentEnum::cases() as $widgetComponent) {
                $registry->register(new RenderableDefinitionData(
                    key: $widgetComponent->value,
                    type: 'layout-widget',
                    blade: 'capell-theme-foundation::widget.foundation-section',
                ));
            }
        });
    }

    private function registerAuthMenuWidgetExtension(): void
    {
        $this->app->make(WidgetExtensionRegistrar::class)->register(new WidgetExtensionDefinitionData(
            key: AuthMenuWidgetDefinition::KEY,
            packageName: self::$packageName,
            stateVersion: 1,
            filamentWidget: AuthMenuWidget::class,
            inputData: AuthMenuInputData::class,
            renderData: AuthMenuRenderData::class,
            fallbackView: 'capell-theme-foundation::widgets.auth-menu',
            components: ['blade' => 'capell::widgets.' . AuthMenuWidgetDefinition::KEY],
            defaultResourceLoadingStrategy: PresentationLoadingStrategy::Eager,
            capabilities: new WidgetExtensionCapabilitiesData(requiresInstanceIdentity: true),
            batchPayloadResolver: ResolveAuthMenuPayloadsAction::class,
        ));
    }

    /**
     * Lets the dynamic-form-delivery route registered by
     * FoundationSharedFragmentServiceProvider serve the real, session-bound form markup for the Foundation section types
     * FoundationSection delivers dynamically — see
     * FoundationSectionPublicLayoutWidgetPayloadContributor.
     */
    private function registerPublicLayoutWidgetPayloadContributors(): void
    {
        $this->app->tag([FoundationSectionPublicLayoutWidgetPayloadContributor::class], PublicLayoutWidgetPayloadContributor::TAG);
    }
}
