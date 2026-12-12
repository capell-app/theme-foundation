<?php

declare(strict_types=1);

use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\Layout;
use Capell\Core\Models\Page;
use Capell\Core\Support\PackageRegistry\CapellPackageRegistry;
use Capell\Tests\Support\RenderedDocument;

require_once dirname(__DIR__, 4) . '/tests/Packages/Support/ThemeLayoutNativeSupport.php';

/** Reports the named packages as not available and defers every other answer to the real check. */
function foundationDemoWithoutPackages(string ...$absent): void
{
    $registry = resolve(CapellPackageRegistry::class);

    CapellCore::partialMock()
        ->shouldReceive('isPackageAvailable')
        ->andReturnUsing(static fn (string $name): bool => ! in_array($name, $absent, true) && $registry->isPackageAvailable($name));
}

afterEach(function (): void {
    CapellCore::clearPackages();
});

it('seeds every Foundation demo page without a search section or search link when Search is not installed', function (string $surface, int $status): void {
    foundationDemoWithoutPackages('capell-app/search');

    [$pageUrl] = layoutNativeThemeCreatePage('default', 'Lean Foundation', $surface);
    $html = (string) $this->get($pageUrl->full_url)->assertStatus($status)->getContent();
    $document = new RenderedDocument($html);

    expect($document->elements('//section[contains(@class, "theme-search")]'))->toBeEmpty()
        ->and($document->elements('//form[@role="search"]'))->toBeEmpty()
        ->and($document->elements('//a[contains(@href, "#search")]'))->toBeEmpty()
        ->and($html)->not->toContain('No field notes match that search')
        ->and($document->elements('//main//h1[normalize-space(.) != ""]'))->toHaveCount(1)
        ->and($document->elements('//section[contains(@class, "theme-cta")]'))->not->toBeEmpty();

    $layout = Page::query()->where('meta->theme_demo->surface', $surface)->sole()->layout;
    expect($layout)->toBeInstanceOf(Layout::class)
        ->and(json_encode($layout?->containers, JSON_THROW_ON_ERROR))->not->toContain('foundation-search-');
})->with([
    'homepage' => ['homepage', 200],
    'directory' => ['directory', 200],
    'detail' => ['detail', 200],
    'contact' => ['contact', 200],
    'empty' => ['empty', 200],
    'not found' => ['not-found', 404],
    'call to action' => ['cta', 200],
]);

it('keeps the field notes listing on the homepage and directory when Search is not installed', function (string $surface): void {
    foundationDemoWithoutPackages('capell-app/search');

    [$pageUrl] = layoutNativeThemeCreatePage('default', 'Lean Listing', $surface);
    $document = new RenderedDocument((string) $this->get($pageUrl->full_url)->assertOk()->getContent());

    expect($document->elements('//section[contains(@class, "theme-content-listing")]'))->not->toBeEmpty()
        ->and($document->elements('//a[@href="#content-listing"]'))->not->toBeEmpty();
})->with(['homepage', 'directory']);

it('seeds the search section and its links when Search is installed', function (): void {
    [$pageUrl] = layoutNativeThemeCreatePage('default', 'Full Foundation', 'directory');
    $document = new RenderedDocument((string) $this->get($pageUrl->full_url)->assertOk()->getContent());

    expect($document->elements('//section[contains(@class, "theme-search")]//form[@role="search"]'))->toHaveCount(1)
        ->and($document->elements('//a[@href="#search"]'))->not->toBeEmpty();
});
