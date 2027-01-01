<?php

declare(strict_types=1);

use Capell\Core\Contracts\Rendering\RenderHookExtensionInterface;
use Capell\Core\Data\Rendering\RenderHookContext;
use Capell\Core\Models\Language;
use Capell\Core\Models\Page;
use Capell\Core\Models\Site;
use Capell\Frontend\Enums\RenderHookLocation;
use Capell\Frontend\Support\Render\FrontendHookRegistrar;
use Capell\Frontend\Support\Render\RenderHookRegistry;
use Capell\HtmlCache\Support\Cache\HtmlCacheStore;
use Capell\Tests\Support\Concerns\TestingFrontend;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\get;

uses(TestingFrontend::class);

beforeEach(function (): void {
    // An address with a token of one person in it, as an email from an extension links to.
    Route::middleware('web')->get('/visitor-page-probe/{token}', static fn (): string => Blade::render(<<<'BLADE'
        @extendsFirst(['capell::visitor-page', 'an-extension::layouts.plain'])
        @section('visitor_title', 'Lessons & <b>reviews')
        @section('visitor_content')
            <h1>Lessons &amp; reviews</h1>
            <form method="post"><label>Name <input name="name" /></label><button type="submit">Send</button></form>
        @endsection
        BLADE));
});

function siteInTwoLanguages(): void
{
    $english = Language::factory()->createOne(['name' => 'English', 'default' => true]);
    $french = Language::factory()->createOne(['name' => 'Français', 'default' => false]);
    $languages = Language::query()->whereKey([$english->id, $french->id])->get();
    $site = Site::factory()->language($english)->withTranslations($languages, siteDomainData: ['domain' => 'localhost', 'scheme' => 'http', 'path' => null])->createOne();
    Page::factory()->site($site)->withTranslations($languages, ['title' => 'Opening hours'])->createOne();
}

function hookThatPrints(RenderHookLocation $location, string $words): void
{
    resolve(FrontendHookRegistrar::class)->contribute(
        location: $location,
        extension: new readonly class($words) implements RenderHookExtensionInterface
        {
            public function __construct(private string $words) {}

            public function render(RenderHookContext $context): string
            {
                return '<p>' . $this->words . '</p>';
            }
        },
        owner: 'tests/visitor-page',
        key: 'visitor-page-' . $location->value,
    );
}

it('draws the page of an extension inside the theme of the site, for one person and never stored', function (): void {
    siteInTwoLanguages();
    Storage::fake('page_cache');
    app()->forgetInstance(HtmlCacheStore::class);
    config()->set(['capell-html-cache.enabled' => true, 'capell-html-cache.write_enabled' => true, 'capell.disable_cache' => false]);

    $html = (string) get('http://localhost/visitor-page-probe/token-of-one-person')->assertOk()->getContent();

    expect($html)->toContain('foundation-page-shell')->toContain('id="main"')
        ->and(substr_count($html, '<header'))->toBeGreaterThan(0)
        ->and(substr_count($html, '<footer'))->toBeGreaterThan(0)
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and(substr_count($html, '<main'))->toBe(1)
        ->and($html)->toMatch('~<title>\s*Lessons &amp; (&lt;b&gt;)?reviews\s*</title>~')
        ->toMatch('~<meta\s+name="robots"\s+content="noindex, ?nofollow"~')
        ->toMatch('~<meta\s+name="referrer"\s+content="no-referrer"~')
        // The fields and buttons take the colours of the theme from this class.
        ->toContain('layout-widget-guest')
        ->not->toContain('<b>reviews')->not->toContain('&amp;amp;')
        ->not->toContain('rel="canonical"')->not->toContain('token-of-one-person')
        ->not->toContain('data-edit')->not->toContain('/admin')
        ->and(Storage::disk('page_cache')->allFiles())->toBe([]);
});

it('keeps code that reads the address away from a page whose address is somebody’s own', function (): void {
    siteInTwoLanguages();
    hookThatPrints(RenderHookLocation::HeaderAfter, 'Closed on Monday');

    foreach ([RenderHookLocation::HeadOpen, RenderHookLocation::HeadClose, RenderHookLocation::BodyStart, RenderHookLocation::BodyEnd] as $location) {
        hookThatPrints($location, 'Counts visitors');
    }

    $registry = resolve(RenderHookRegistry::class);

    expect((string) get('http://localhost/visitor-page-probe/token-of-one-person')->assertOk()->getContent())
        ->toContain('Closed on Monday')->not->toContain('Counts visitors')
        // Bug caught: Core's own counter of visits was still on the page.
        ->not->toContain('_capell\/activity')->not->toContain('_capell/activity')
        // Every other page still has them.
        ->and(resolve(RenderHookRegistry::class))->toBe($registry);
});

it('still shows the page at an address that belongs to no site', function (): void {
    $html = (string) get('http://localhost/visitor-page-probe/token-of-one-person')->assertOk()->getContent();

    expect($html)->toContain('Lessons &amp; reviews')->toContain('name="name"')->toMatch('~<meta\s+name="robots"\s+content="noindex, ?nofollow"~')
        ->not->toContain('foundation-page-shell');
});

it('shows the plain page when Theme Foundation is there but not switched on', function (): void {
    // Bug caught: the view was found, the service that draws the theme was not, and the visitor got a server error.
    resolve('view')->getDispatcher()->forget('composing: capell::visitor-page');

    expect((string) get('http://localhost/visitor-page-probe/token-of-one-person')->assertOk()->getContent())
        ->toContain('Lessons &amp; reviews')->not->toContain('foundation-page-shell');
});
