<?php

declare(strict_types=1);

use Capell\Core\Actions\InstallPackageAction;
use Capell\Core\Actions\RuntimeRefresh\RefreshInstalledPackageRuntimeAction;
use Capell\Core\Data\ImageSourceData;
use Capell\Core\Data\VendorAssetData;
use Capell\Core\Enums\ImageSourceType;
use Capell\Core\Enums\VendorAssetEnum;
use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\Site;
use Capell\Core\Models\SiteDomain;
use Capell\Core\Models\Translation;
use Capell\Core\Support\Themes\ThemeChromeRegistry;
use Capell\Core\ThemeStudio\Data\BrandProfileData;
use Capell\FoundationTheme\Actions\SetupFoundationThemePackageAction;
use Capell\FoundationTheme\Data\WidgetAssetRenderData;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;

use function Capell\FoundationTheme\Tests\Support\chromeElements;
use function Capell\FoundationTheme\Tests\Support\preparePublicChrome;
use function Capell\FoundationTheme\Tests\Support\renderPublicChromeView;

use Capell\FoundationTheme\View\Components\Footer\SocialLinks;
use Capell\FoundationTheme\View\Components\Widget\Asset;
use Capell\Frontend\Enums\RenderHookLocation;
use Capell\Frontend\Facades\Frontend;
use Capell\Frontend\Support\Render\RenderHookRegistry;
use Capell\LayoutBuilder\Models\Widget;
use Capell\Socials\Contracts\SocialProfilesResolver;
use Capell\Tests\Support\CssDeclarations;
use Capell\Tests\Support\InstalledRuntimeParity;
use Capell\Tests\Support\InstalledRuntimeState;
use Capell\Tests\Support\InstalledRuntimeTestCase;
use Capell\Tests\Support\RenderedDocument;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\ComponentAttributeBag;
use Livewire\Blaze\Blaze;

require_once __DIR__ . '/../Support/PublicChromeFixture.php';
require_once __DIR__ . '/../Support/WidgetViewFixture.php';

it('opens a content picture large when a visitor chooses it', function (): void {
    preparePublicChrome();

    $html = renderPublicChromeView('content', [
        'title' => 'Our workshop',
        'content' => '<p>Come and see.</p>',
        'image' => new ImageSourceData(ImageSourceType::Url, '/images/workshop.jpg'),
    ]);

    expect(chromeElements($html, '//img[@data-lightbox="/images/workshop.jpg"][@role="button"]'))->toHaveCount(1);
});

// Outcome: a visitor's first page loads little script; the built files are what the browser gets.
it('sends the page scripts that a plain page can do without only on demand', function (): void {
    $build = dirname(__DIR__, 2) . '/publishes/build/';
    /** @var array<string, array{file: string, imports?: list<string>, dynamicImports?: list<string>}> $manifest */
    $manifest = capell_json_file_array($build . 'manifest.json');
    $entry = $manifest['resources/js/capell-frontend.js'];
    $onDemand = $entry['dynamicImports'] ?? [];
    $first = (string) file_get_contents($build . $entry['file']);

    expect($onDemand)->toContain('resources/js/utilities/lightbox.js', 'resources/js/widgets/widget/carousel.js', 'resources/js/widgets/widget/auth-menu-refresh.js')
        ->and($entry['imports'] ?? [])->toBe([])
        // The size every visitor pays on their first page.
        ->and(strlen((string) gzencode($first, 9)))->toBeLessThanOrEqual(5_000);

    foreach ($onDemand as $source) {
        expect($first)->toContain(basename($manifest[$source]['file']));
    }

    // The tooltips of the admin panel are no part of a public page.
    foreach ($manifest as $asset) {
        expect((string) file_get_contents($build . $asset['file']))->not->toMatch('/tippy|floating-ui/i');
    }
});

it('puts the whole script build on the site when the theme is set up', function (): void {
    $public = sys_get_temp_dir() . '/foundation-setup-' . bin2hex(random_bytes(6));
    $groups = ServiceProvider::$publishGroups;
    ServiceProvider::$publishGroups['capell-theme-foundation-assets'] = array_map(
        static fn (string $target): string => str_replace(public_path(), $public, $target),
        $groups['capell-theme-foundation-assets'],
    );

    try {
        SetupFoundationThemePackageAction::run(CapellCore::getPackage(FoundationThemeServiceProvider::$packageName));

        /** @var array<string, array{file: string, imports?: list<string>, dynamicImports?: list<string>}> $manifest */
        $manifest = capell_json_file_array($public . '/vendor/capell-theme-foundation/manifest.json');
        expect($manifest)->toHaveKey('resources/js/capell-frontend.js');

        foreach ($manifest as $asset) {
            expect($public . '/vendor/capell-theme-foundation/' . $asset['file'])->toBeFile();
        }
    } finally {
        ServiceProvider::$publishGroups = $groups;
        File::deleteDirectory($public);
    }
});

it('leaves out the header or footer that a theme switches off', function (array $meta, int $headers, int $footers): void {
    preparePublicChrome(themeMeta: $meta);

    $html = renderPublicChromeView('layout.index', ['slot' => '']);

    expect(chromeElements($html, '//header'))->toHaveCount($headers)
        ->and(chromeElements($html, '//footer'))->toHaveCount($footers)
        ->and(chromeElements($html, '//main'))->toHaveCount(1);
})->with([
    'nothing chosen' => [[], 1, 1],
    'no header' => [['header' => false], 0, 1],
    'no footer' => [['footer' => false], 1, 0],
]);

it('shows in its header what a menu package adds, in the colour chosen for the header', function (): void {
    preparePublicChrome(themeMeta: ['header_color' => '#123456']);
    resolve(RenderHookRegistry::class)->register(
        RenderHookLocation::HeaderAfter,
        static fn (): string => '<nav id="menu-of-a-package">Menu</nav>',
        scenario: 'theme-foundation-primary-navigation',
        target: 'capell::header.index',
    );

    $html = renderPublicChromeView('header.index');

    expect(chromeElements($html, '//header//nav[@id="menu-of-a-package"]'))->toHaveCount(1)
        ->and($html)->toMatch('/--color-header:\s*(#123456|rgb\(18, 52, 86\))/');
});

it('leaves the clicks of its widgets to the page script', function (string $view, string $button): void {
    $item = static fn (string $title): array => ['renderData' => new WidgetAssetRenderData(
        asset: null,
        image: null,
        linkedPage: null,
        translation: null,
        meta: ['category' => 'Delivery'],
        alt: '',
        actions: [],
        accent: null,
        caption: null,
        content: null,
        contentStructure: null,
        cropPreset: null,
        headingSize: null,
        headingWeight: null,
        hasTranslations: false,
        icon: null,
        linkText: null,
        linkUrl: null,
        position: null,
        role: null,
        social: [],
        status: null,
        tags: [],
        textAlign: null,
        title: $title,
    )];
    $html = renderPublicChromeView('widget.modern.' . $view, [
        'widget' => foundationWidgetViewFixture(['billing_options' => 'both', 'display_mode' => 'carousel']),
        'assets' => new Collection,
        'assetRenderDataItems' => collect([$item('First'), $item('Second')]),
        'container' => [],
        'containerKey' => 'main',
        'containerWidth' => null,
        'loop' => (object) ['index' => 0, 'first' => true, 'last' => true],
    ]);

    // A strict content security policy refuses scripts and handlers inside the page.
    expect(chromeElements($html, $button))->not->toBeEmpty()
        ->and(chromeElements($html, '//script | //*[@onclick]'))->toBeEmpty();
})->with([
    'questions' => ['faq-section', '//button[@data-category="Delivery"]'],
    'prices' => ['pricing-table', '//button[@data-billing-toggle]'],
    'testimonials' => ['testimonials', '//button[@data-carousel-direction="1"]'],
]);

// Outcome: a script or an unsafe link typed into a hero never reaches a visitor; the hero is drawn and looked at here
it('renders hero content and links through public safety boundaries', function (): void {
    $widget = new Widget(['key' => 'hero', 'meta' => [
        'container' => 'full', 'call_to_action_label' => 'Read the guide', 'call_to_action_url' => '/guide',
    ]]);
    $widget->setRelation('blueprint', null);
    $widget->setRelation('media', collect());
    $widget->setRelation('translation', new Translation([
        'title' => 'A public hero', 'content' => '<p>Helpful <strong>copy</strong>.</p><script>alert(1)</script>',
    ]));
    $render = static fn (): string => view()->file(dirname(__DIR__, 2) . '/resources/views/components/widget/hero.blade.php', [
        'widget' => $widget, 'container' => null, 'containerKey' => 'main', 'containerWidth' => null,
        'loop' => (object) ['index' => 0],
    ])->render();
    $connection = DB::connection();
    $wasLogging = $connection->logging();
    $connection->enableQueryLog();
    $queriesBefore = count($connection->getQueryLog());
    $wasBlazeEnabled = Blaze::isEnabled();
    Blaze::disable();
    try {
        $document = new RenderedDocument($render());
        expect($document->elements('//h2[normalize-space(.)="A public hero"]'))->toHaveCount(1)
            ->and($document->elements('//strong[normalize-space(.)="copy"]'))->toHaveCount(1)
            ->and($document->elements('//script'))->toBeEmpty()
            ->and($document->elements('//a[@href="/guide"][normalize-space(.)="Read the guide"]'))->toHaveCount(1);
        $widget->meta = ['container' => 'full', 'call_to_action_label' => 'Read the guide', 'call_to_action_url' => 'javascript:alert(1)'];
        $hostile = new RenderedDocument($render());
        expect($hostile->elements('//a'))->toBeEmpty()
            ->and(count($connection->getQueryLog()))->toBe($queriesBefore);
    } finally {
        if ($wasBlazeEnabled) {
            Blaze::enable();
        }

        if (! $wasLogging) {
            $connection->disableQueryLog();
        }
    }
});
// Outcome: a public page never runs a query for each card or question it shows.
it('keeps public asset widget blade on preloaded relations', function (): void {
    $viewDirectory = dirname(__DIR__, 2) . '/resources/views/components/widget';
    $viewFiles = [
        $viewDirectory . '/asset/pages.blade.php',
        $viewDirectory . '/modern/faq-section.blade.php',
        $viewDirectory . '/modern/feature-list.blade.php',
        $viewDirectory . '/modern/pricing-table.blade.php',
        $viewDirectory . '/modern/process-steps.blade.php',
        $viewDirectory . '/modern/stats-section.blade.php',
        $viewDirectory . '/modern/testimonials.blade.php',
    ];

    foreach ($viewFiles as $viewFile) {
        $view = file_get_contents($viewFile);

        throw_unless(is_string($view), RuntimeException::class, sprintf('Expected %s to be readable.', $viewFile));

        expect($view)
            ->not->toContain('loadParent(')
            ->not->toContain('$widgetAsset->asset->translation')
            ->not->toContain('$widgetAsset->asset->getMeta')
            ->not->toContain('$asset->translation?->');
    }
});

// Outcome: every social link in the footer has a name a screen reader can say, and an unsafe one is left out
it('gives every footer social link an accessible fallback name and drops unsafe destinations', function (): void {
    $component = new SocialLinks([
        ['url' => 'https://example.test/profile', 'title' => 'Named profile'],
        ['url' => 'https://network.test/profile', 'type' => 'network'],
        ['url' => 'https://fallback.test/profile'],
        ['url' => 'javascript:alert(1)', 'title' => 'Unsafe profile'],
    ]);
    $wasBlazeEnabled = Blaze::isEnabled();
    Blaze::disable();
    try {
        $html = view()->file(dirname(__DIR__, 2) . '/resources/views/components/footer/social-links.blade.php', [
            'links' => $component->links,
        ])->render();
    } finally {
        if ($wasBlazeEnabled) {
            Blaze::enable();
        }
    }

    $document = new RenderedDocument($html);
    expect($document->elements('//a'))->toHaveCount(3);
    foreach (['example.test' => 'Named profile', 'network.test' => 'network', 'fallback.test' => 'fallback.test'] as $host => $label) {
        $link = $document->element('//a[@href="https://' . $host . '/profile"]');
        expect($link->getAttribute('aria-label'))->toBe($label)
            ->and($link->getAttribute('target'))->toBe('_blank')
            ->and(explode(' ', $link->getAttribute('rel')))->toContain('noopener');
    }
});
// Outcome: a site keeps its own social links in the footer until an extension that is switched on brings others
it('draws the links of the site until an extension that is on hands over its own', function (): void {
    InstalledRuntimeState::run(static function (): void {
        InstalledRuntimeTestCase::boot(InstalledRuntimeParity::manifest('theme-foundation'), true, sourceRoot: dirname(__DIR__, 2));
        $site = new Site(['name' => 'Studio', 'meta' => ['social_links' => [
            ['url' => 'https://network.test/studio', 'title' => 'Studio profile'],
        ]]]);
        $site->setRelation('siteDomain', new SiteDomain(['domain' => 'studio.test', 'scheme' => 'https']));
        Blade::component(SocialLinks::class, 'capell::footer.social-links');
        $wasBlazeEnabled = Blaze::isEnabled();
        Blaze::disable();
        $resolver = SocialProfilesResolver::class;
        try {
            $render = static fn (): string => view()->file(dirname(__DIR__, 2) . '/resources/views/components/footer/site-info.blade.php', [
                'site' => $site, 'contactPage' => null,
            ])->render();
            $legacy = new RenderedDocument($render());
            expect($legacy->elements('//a[@href="https://network.test/studio"][@aria-label="Studio profile"]'))->toHaveCount(1);

            // Composer has the files of Socials, but nobody has added it.
            app()->instance($resolver, new stdClass);
            expect(new RenderedDocument($render())->elements('//a[@href="https://network.test/studio"]'))->toHaveCount(1);

            Frontend::setFrontendData('site.social_links', [['url' => 'https://network.test/shown', 'title' => 'Shown']]);
            $managed = new RenderedDocument($render());
            expect($managed->elements('//a[@href="https://network.test/studio"]'))->toBeEmpty()
                ->and($managed->elements('//a[@href="https://network.test/shown"]'))->toHaveCount(1);

            Frontend::setFrontendData('site.social_links', []);
            expect(new RenderedDocument($render())->elements('//a[contains(@href, "network.test")]'))->toBeEmpty();
        } finally {
            app()->forgetInstance($resolver);
            if ($wasBlazeEnabled) {
                Blaze::enable();
            }
        }
    });
});

it('keeps runtime asset registrations behind the installed package guard', function (): void {
    InstalledRuntimeState::run(static function (): void {
        $app = InstalledRuntimeTestCase::boot(InstalledRuntimeParity::manifest('theme-foundation'), false, sourceRoot: dirname(__DIR__, 2));
        $assets = static fn (VendorAssetEnum $type): array => CapellCore::getVendorAssetsForType($type)
            ->filter(static fn (VendorAssetData $asset): bool => $asset->packageName === FoundationThemeServiceProvider::$packageName)
            ->map(static fn (VendorAssetData $asset): string => $asset->value)
            ->sort()->values()->all();

        expect($assets(VendorAssetEnum::TailwindImport))->toBe([])
            ->and($assets(VendorAssetEnum::TailwindSource))->toBe([]);

        $package = CapellCore::getPackage(FoundationThemeServiceProvider::$packageName);
        InstalledRuntimeTestCase::prepareLateInstallMigrations($app);
        InstallPackageAction::run($package);
        $imports = [
            'resources/css/theme-foundation.css',
            'resources/css/widgets/foundation-widgets.css',
            'swiper/css',
            'swiper/css/autoplay',
            'swiper/css/navigation',
            'swiper/css/pagination',
        ];
        expect($assets(VendorAssetEnum::TailwindImport))->toBe($imports)
            ->and($assets(VendorAssetEnum::TailwindSource))->toBe(['resources/views/**/*.blade.php']);

        RefreshInstalledPackageRuntimeAction::run($package);
        RefreshInstalledPackageRuntimeAction::run($package);
        expect($assets(VendorAssetEnum::TailwindImport))->toBe($imports)
            ->and($assets(VendorAssetEnum::TailwindSource))->toBe(['resources/views/**/*.blade.php']);
    });
});

it('registers foundation chrome components for admin selection', function (): void {
    InstalledRuntimeState::run(static function (): void {
        InstalledRuntimeTestCase::boot(InstalledRuntimeParity::manifest('theme-foundation'), true, sourceRoot: dirname(__DIR__, 2));
        $registry = resolve(ThemeChromeRegistry::class);

        expect($registry->headerOptions())->toHaveKey('capell::header.index', __('capell-admin::form.foundation_header'))
            ->and($registry->footerOptions())->toHaveKey('capell::footer', __('capell-admin::form.foundation_footer'));
    });
});

// Outcome: somebody using the keyboard can jump over the menu to the text of the page
it('renders the shared theme page with a matching skip link target and main landmark', function (): void {
    $brand = new BrandProfileData;
    $html = view()->file(dirname(__DIR__, 2) . '/resources/views/theme/page.blade.php', [
        'brand' => $brand, 'content' => '<h1>Public page</h1>',
        'chromeHeader' => '<header>Public navigation</header>', 'chromeFooter' => '<footer>Public footer</footer>',
    ])->render();
    $document = new RenderedDocument($html);
    $main = $document->element('//main');
    expect($main->getAttribute('id'))->toBe('main-content');
    $skip = $document->element('//a[@href="#' . $main->getAttribute('id') . '"]');
    expect(trim($skip->textContent))->toBe(__('capell-frontend::generic.skip_to_content'))
        ->and($document->elements('//main/h1[normalize-space(.)="Public page"]'))->toHaveCount(1)
        ->and($document->elements('//main/preceding-sibling::header'))->toHaveCount(1)
        ->and($document->elements('//main/following-sibling::footer'))->toHaveCount(1);
    $status = $document->element('//*[@role="status"]');
    expect($status->getAttribute('id'))->toBe('theme-status')
        ->and($status->getAttribute('aria-live'))->toBe('polite')
        ->and($status->getAttribute('aria-atomic'))->toBe('true');
    $shell = $document->element('//main/parent::div');
    expect(explode(' ', $shell->getAttribute('class')))->toContain('site-theme-shell');
    $styles = [];
    foreach (explode(';', $shell->getAttribute('style')) as $declaration) {
        [$name, $value] = explode(':', $declaration, 2);
        $styles[trim($name)] = trim($value);
    }

    expect($styles)->toMatchArray($brand->tokens());
});
// Outcome: every name a developer needs to change a child theme stands in the guide
it('documents the stable child theme override surface', function (): void {
    $definition = FoundationThemeServiceProvider::definition();
    $tokens = view()->file(dirname(__DIR__, 2) . '/resources/views/components/app/head/tokens.blade.php')->render();
    $documents = [
        dirname(__DIR__, 2) . '/README.md',
        dirname(__DIR__, 2) . '/docs/overview.md',
    ];

    foreach ($documents as $path) {
        $document = (string) file_get_contents($path);
        // The override documentation must name the public sections and extension surfaces customers can use.
        foreach ($definition->includedSections as $section) {
            expect($document)->toContain('`' . $section . '`');
        }

        foreach (['capell::theme.page', 'capell::layout.area', 'capell::media.svg', '--foundation-page-bg', '--foundation-section-spacing', '--foundation-widget-gap', 'header'] as $surface) {
            expect($document)->toContain('`' . $surface . '`');
        }

        expect($document)->toContain("extends: '" . $definition->key . "'")
            ->toContain('Child Theme Override Contract');
        // The public override instructions must warn against exposing editor controls or metadata.
        expect($document)->toContain('authoring metadata')->toContain('controls');
    }

    $document = new RenderedDocument($tokens);
    $style = $document->element('//style')->textContent;
    // These published custom properties are the documented child-theme override boundary.
    foreach (['--foundation-page-bg', '--foundation-section-spacing', '--foundation-widget-gap'] as $token) {
        expect($style)->toMatch('/' . preg_quote($token, '/') . '\\s*:\\s*[^;]+;/');
    }
});
it('shows the links of the shared menu from a wide screen on, and folds them away below it', function (): void {
    $rules = collect(CssDeclarations::fromFile(dirname(__DIR__, 2) . '/resources/css/theme/chrome.css'));
    $value = static fn (string $selector, string $property, ?string $context = null): mixed => $rules
        ->filter(static fn (array $rule): bool => $rule['selector'] === $selector
            && $rule['property'] === $property
            && $rule['contexts'] === ($context === null ? [] : [$context]))
        ->last()['value'] ?? null;
    $wide = '@media (min-width: 1200px)';

    expect($value('.theme-chrome-nav__links', 'display'))->toBe('none')
        ->and($value('.theme-chrome-nav__links', 'display', $wide))->toBe('flex')
        ->and($value('.theme-chrome-nav__mobile', 'display', $wide))->toBe('none')
        ->and($value('.theme-chrome-nav__mobile:not([open]) .theme-chrome-nav__mobile-panel', 'display'))->toBe('none')
        // Small screens get an opaque bar: blur behind a bar makes phones stutter.
        ->and($value('.theme-chrome-nav', 'backdrop-filter', '@media (max-width: 767px)'))->toBe('none')
        ->and($value('.theme-chrome-nav', 'background', '@media (max-width: 767px)'))->toStartWith('var(--theme-surface');
});

it('renders shared navigation disclosure for menu items or a complete cta', function (): void {
    $renderNavigation = static fn (array $items, ?string $ctaLabel, ?string $ctaUrl): string => view('capell-theme-foundation::theme.chrome.navigation', [
        'section' => (object) [
            'brandName' => 'Capell',
            'items' => $items,
            'ctaLabel' => $ctaLabel,
            'ctaUrl' => $ctaUrl,
        ],
    ])->render();

    $items = array_map(
        static fn (int $index): array => [
            'label' => "Item {$index}",
            'url' => "/item-{$index}",
            'active' => $index === 1,
        ],
        range(1, 7),
    );

    $itemsAndCta = $renderNavigation($items, 'Contact', '/contact');
    $ctaOnly = $renderNavigation([], 'Contact', '/contact');
    $empty = $renderNavigation([], null, null);

    expect($itemsAndCta)->toContain('theme-chrome-nav__mobile')
        ->and(substr_count($itemsAndCta, 'theme-chrome-nav__mobile-cta'))->toBe(1)
        ->and(substr_count($itemsAndCta, 'aria-current="page"'))->toBe(2)
        ->and(substr_count($itemsAndCta, 'id="theme-chrome-navigation-panel"'))->toBe(1)
        ->and($itemsAndCta)->not->toContain('id="main-content"')
        ->and($ctaOnly)->toContain('theme-chrome-nav__mobile')
        ->and($ctaOnly)->toContain('theme-chrome-nav__mobile-cta')
        ->and($ctaOnly)->toContain('href="/contact"')
        ->and($empty)->not->toContain('theme-chrome-nav__mobile')
        ->and($empty)->not->toContain('theme-chrome-nav__cta');
});

it('renders the shared child-theme mobile menu closed with complete links only', function (): void {
    $html = view('capell-theme-foundation::theme.partials.mobile-navigation', [
        'links' => [
            ['label' => 'Current page', 'url' => '/current', 'active' => true],
            ['label' => 'Missing destination'],
            ['url' => '/missing-label'],
        ],
        'ctaLabel' => 'Contact',
        'ctaUrl' => '/contact',
        'menuId' => 'primary navigation',
    ])->render();

    expect($html)
        ->toContain('class="capell-mobile-nav"')
        ->toContain('aria-controls="primary-navigation"')
        ->toContain('id="primary-navigation"')
        ->toContain('aria-current="page"')
        ->toContain('href="/current"')
        ->toContain('href="/contact"')
        ->not->toContain('open>')
        ->not->toContain('Missing destination')
        ->not->toContain('/missing-label');
});

it('owns the product showcase styling for modern homepage widgets', function (): void {
    require_once __DIR__ . '/../Support/WidgetViewFixture.php';

    $widget = foundationWidgetViewFixture();
    $widget->setRelation('translation', new Translation(['title' => 'Distinctive showcase headline', 'content' => '<p>Prepared showcase description.</p>']));

    $wasBlazeEnabled = Blaze::isEnabled();
    Blaze::disable();
    try {
        $cta = view('capell-theme-foundation::components.widget.modern.cta-section', [
            'widget' => $widget, 'container' => [], 'containerKey' => 'main', 'containerWidth' => null,
            'loop' => (object) ['index' => 0], 'attributes' => new ComponentAttributeBag,
        ])->render();
    } finally {
        if ($wasBlazeEnabled) {
            Blaze::enable();
        }
    }

    $document = new RenderedDocument($cta);
    config(['capell-layout-builder.widget.skip_render_empty' => false]);
    $renderWidget = static function (string $name, Widget $widget): RenderedDocument {
        $widget->view_file = 'capell-theme-foundation::components.widget.modern.' . $name;
        $component = new Asset(
            container: [],
            containerKey: 'main',
            widgetIndex: 0,
            loop: (object) ['index' => 0],
            widget: $widget,
        );
        $view = $component->render(['attributes' => new ComponentAttributeBag, 'containerWidth' => null]);
        throw_unless($view instanceof View, RuntimeException::class);

        return new RenderedDocument($view->render());
    };
    Blaze::disable();
    try {
        $emptyHero = $renderWidget('hero-banner', foundationWidgetViewFixture(count: 0));
        $showcase = foundationWidgetViewFixture();
        foreach (foundationWidgetAssets($showcase) as $asset) {
            $record = $asset->getRelation('asset');
            throw_unless($record instanceof Model, RuntimeException::class);
            $record->setAttribute('meta', ['icon' => 'Accessible feature', 'link_url' => '/showcase', 'link_text' => 'Explore item']);
        }

        $cardGrid = $renderWidget('card-grid', $showcase);
        $featureList = $renderWidget('feature-list', $showcase);
        $gallery = $renderWidget('image-gallery', $showcase);
    } finally {
        if ($wasBlazeEnabled) {
            Blaze::enable();
        }
    }

    expect($emptyHero->elements('//*[contains(@class, "ap-hero__inner")]'))->toHaveCount(1)
        // The side panel lists the items somebody added, so there is none without them.
        ->and($emptyHero->elements('//*[contains(@class, "ap-hero__product")]'))->toHaveCount(0)
        ->and($cardGrid->elements('//a[contains(@class, "ap-card__link") and @href="/showcase"]'))->toHaveCount(2)
        ->and($featureList->elements('//span[contains(@class, "ap-feature-item__icon") and normalize-space(.)="Accessible feature"]'))->toHaveCount(2)
        ->and($document->elements('//h2[normalize-space(.)="Distinctive showcase headline"]'))->toHaveCount(1)
        ->and($document->elements('//p[normalize-space(.)="Prepared showcase description."]'))->toHaveCount(1)
        // The block's own words are its only paragraph.
        ->and($document->elements('//section[contains(@class, "ap-showcase-cta")]//p'))->toHaveCount(1)
        ->and($gallery->elements('//figcaption[contains(@class, "ap-gallery-caption")]'))->toHaveCount(2);
});
