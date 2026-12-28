<?php

declare(strict_types=1);

use Capell\Core\Facades\CapellCore;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\FoundationTheme\Contracts\ProvidesThemeDemoContent;
use Capell\FoundationTheme\Support\Demo\ThemeDemoPageDefinition;
use Capell\Frontend\Enums\RenderHookLocation;
use Capell\Frontend\Facades\Frontend;
use Capell\Frontend\Support\Render\RenderHookRegistry;
use Capell\Socials\Data\PreparedSocialSiteData;
use Capell\Socials\Support\SocialsFrontendRuntimeManifestContributor;
use Livewire\Blaze\Blaze;

use function Pest\Laravel\get;

require_once __DIR__ . '/../../../../tests/Packages/Support/ThemeLayoutNativeSupport.php';

// Class-backed layout and widget views must render content through Laravel,
// while Blaze remains enabled for eligible anonymous components. Registering
// those views as Blaze functions silently drops content; disabling Blaze during
// a nested render instead pollutes the cache used by later enabled renders.

it('renders real layout-builder widget content in the main landmark for a layout-native theme', function (string $themeKey): void {
    expect(Blaze::isEnabled())->toBeTrue();

    $registry = resolve(ThemeRegistry::class);
    $registry->reset();

    [$pageUrl, $pageTitle] = layoutNativeThemeCreatePage($themeKey, 'Main Content Regression');

    resolve(RenderHookRegistry::class)->registerCallable(
        location: RenderHookLocation::AfterContent,
        extension: static fn (): string => '<aside data-after-content-hook="visible">Recovery suggestions</aside>',
        scenario: 'frontend-main-layout',
        target: 'capell::layout.main',
    );

    expect($registry->has($themeKey))->toBeTrue();

    // The headings come from the sample itself, so a new look or new words need no change here.
    $sample = resolve(layoutNativeDemoContentClass($themeKey));
    assert($sample instanceof ProvidesThemeDemoContent);
    $homepage = collect($sample->definitions($themeKey, $themeKey, 'https://sample.test'))->firstWhere('surface', 'homepage');
    assert($homepage instanceof ThemeDemoPageDefinition);
    $headings = array_values(array_filter(array_column($homepage->sections(), 'heading'), is_string(...)));
    expect(count($headings))->toBeGreaterThan(1);
    [$firstSection, $secondSection] = $headings;

    $response = get($pageUrl->full_url);

    $response->assertOk();
    expect(Blaze::isEnabled())->toBeTrue();

    $preparedSocials = Frontend::getFrontendData(SocialsFrontendRuntimeManifestContributor::RENDER_DATA_KEY);

    expect($preparedSocials)
        ->toBeInstanceOf(PreparedSocialSiteData::class)
        ->and(serialize($preparedSocials))->not->toContain('SocialNetworkRegistry');

    $html = $response->getContent();

    if ($html === false) {
        throw new RuntimeException('Expected the response to contain HTML.');
    }

    expect($html)->toBeString();

    if ($html === '') {
        throw new RuntimeException('Expected the layout-native page to render HTML.');
    }

    expect($html)
        ->toContain('id="main"')
        ->toContain('data-after-content-hook="visible"')
        ->toContain(e($pageTitle))
        ->toContain(e($firstSection))
        ->toContain(e($secondSection))
        ->not->toContain('data-capell-editor')->not->toContain('signed-editor')->not->toContain('$__blaze');

    get($pageUrl->full_url)->assertOk()
        ->assertSee($firstSection)
        ->assertSee($secondSection);
    expect(Blaze::isEnabled())->toBeTrue();

    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);

    expect($xpath->query('//main//h1'))->toHaveCount(1);

    $registry->reset();
    CapellCore::clearPackages();
})->with([
    'Foundation' => ['default'],
    'Platform' => ['platform'],
]);
