<?php

declare(strict_types=1);

use Capell\Core\Contracts\Themes\ThemePreviewRendererInterface;
use Capell\Core\Enums\ContentStructure;
use Capell\Core\Models\Page;
use Capell\Core\Models\PageUrl;
use Capell\Frontend\Actions\GenerateStaticPageArtifactsAction;
use Capell\HtmlCache\Support\Cache\HtmlCacheStore;
use Capell\LayoutBuilder\Enums\LayoutWidgetTarget;
use Capell\LayoutBuilder\Exceptions\ContentBlockNotShownException;
use Capell\LayoutBuilder\Support\CapellLayoutManager;
use Capell\LayoutBuilder\Support\LayoutWidgets\LayoutWidgetRegistry;
use Capell\LayoutBuilder\Support\WidgetExtensions\WidgetExtensionRegistry;
use Capell\LayoutBuilder\Tests\Fixtures\WidgetExtensions\ExampleWidgetExtensionDefinition;
use Capell\LayoutBuilder\Tests\Fixtures\WidgetExtensions\FailingUntilToldPayloadResolver;
use Capell\Tests\Support\Concerns\WithoutCampaignStudio;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\get;

use Symfony\Component\HttpFoundation\Response;

require_once dirname(__DIR__, 4) . '/tests/Packages/Support/ThemeLayoutNativeSupport.php';
require_once dirname(__DIR__, 4) . '/tests/Packages/Support/PublicOutputSafety.php';

uses(WithoutCampaignStudio::class);

beforeEach(function (): void {
    View::addNamespace('faulty-block', __DIR__ . '/../Fixtures/faulty-blocks');
    foreach (['half-way', 'reads-database', 'ends-the-page'] as $type) {
        resolve(LayoutWidgetRegistry::class)->register($type, LayoutWidgetTarget::FrontendBlade, 'faulty-block::' . $type);
    }

    resolve(LayoutWidgetRegistry::class)->register('words-title', LayoutWidgetTarget::FrontendBlade, 'capell-layout-builder::layout-widgets.title');
    $this->originalEnvironment = app()->environment();
    useTheCacheOfANewSite();
});

afterEach(function (): void {
    app()->detectEnvironment(fn (): string => $this->originalEnvironment);
});

/**
 * @param  list<mixed>  $blocks
 * @return array{PageUrl, Page}
 */
function pageWithBlocks(array $blocks, bool $pageContentWidget = false): array
{
    [$pageUrl] = layoutNativeThemeCreatePage('default', 'Faulty block');
    $page = Page::query()->where('meta->theme_demo->surface', 'homepage')->firstOrFail();
    $page->forceFill(['content_structure_override' => ContentStructure::Blocks->value])->save();
    $page->translations()->firstOrFail()->forceFill(['content' => json_encode($blocks, JSON_THROW_ON_ERROR)])->save();
    $layout = $page->layout ?? throw new LogicException('Expected a layout.');
    $layout->forceFill(['containers' => $pageContentWidget
        ? ['main' => ['meta' => ['colspan' => 12], 'widgets' => [['widget_key' => 'page-content', 'occurrence' => 1]]]]
        : null])->save();
    CapellLayoutManager::clearContainerWidgets();

    return [$pageUrl, $page];
}

/** @param list<mixed> $blocks */
function saveBlocks(Page $page, array $blocks): void
{
    $page->translations()->firstOrFail()->update(['content' => json_encode($blocks, JSON_THROW_ON_ERROR)]);
}

/** @return list<mixed> the faulty block between two that work */
function surrounded(mixed $faulty): array
{
    return [
        ['type' => 'hero', 'data' => ['title' => 'Words before the fault']],
        $faulty,
        ['type' => 'title', 'data' => ['title' => 'Words after the fault']],
    ];
}

/** A new Laravel site caches in the database, where each look in the cache is a query, and a query in a view ends the page. */
function useTheCacheOfANewSite(): void
{
    foreach (['cache' => 'value', 'cache_locks' => 'owner'] as $name => $holds) {
        Schema::dropIfExists($name);
        Schema::create($name, static function (Blueprint $table) use ($holds): void {
            $table->string('key')->primary();
            $table->mediumText($holds);
            $table->bigInteger('expiration')->index();
        });
    }

    config(['cache.default' => 'database']);
    Cache::clearResolvedInstance('cache');
    app()->forgetInstance('cache');
    app()->forgetInstance('cache.store');
}

function withStoredPages(): void
{
    Storage::fake('page_cache');
    // The store keeps the disk that it was made with.
    app()->forgetInstance(HtmlCacheStore::class);
    config(['capell-html-cache.enabled' => true, 'capell-html-cache.write_enabled' => true, 'capell-html-cache.request_coalescing.enabled' => false]);
}

/** @return list<string> */
function storedPagesWithFaultyBlock(): array
{
    return array_values(array_filter(Storage::disk('page_cache')->allFiles(), static fn (string $path): bool => str_ends_with($path, '.html')));
}

/**
 * The page without the values that differ from one request to the next.
 *
 * @param  TestResponse<Response>  $response
 */
function settledHtml(TestResponse $response): string
{
    $html = (string) $response->getContent();

    return (string) preg_replace(['/\s+/', '/capell-block-[a-z-]*\d+/', '/nonce="[^"]*"/'], [' ', '', ''], $html);
}

/** @return array<string, array{mixed, string}> the faulty block and the type that the report names */
function faultyBlocks(): array
{
    return [
        'a block nobody knows' => [['type' => 'removed-package-block', 'data' => ['heading' => 'private-typed-words']], 'removed-package-block'],
        'a block without data' => [['type' => 'image'], 'image'],
        'a block with damaged data' => [['type' => 'title', 'data' => 'private-typed-words'], 'title'],
        'a catalogue block without data' => [['type' => 'hero'], 'hero'],
        'a block without a type' => [['data' => ['title' => 'private-typed-words']], ''],
        'a block whose view fails half-way' => [['type' => 'half-way', 'data' => ['heading' => 'private-typed-words']], 'half-way'],
        'a block whose view reads the database' => [['type' => 'reads-database', 'data' => []], 'reads-database'],
        'a block whose words are damaged' => [['type' => 'words-title', 'data' => ['title' => ['private-typed-words']]], 'words-title'],
    ];
}

it('leaves a faulty block out, keeps everything round it and reports it once', function (bool $pageContentWidget): void {
    config(['capell-frontend.public_view_query_guard.enabled' => true, 'capell-frontend.public_view_query_guard.mode' => 'exception']);
    $working = [surrounded(null)[0], surrounded(null)[2]];
    [$pageUrl, $page] = pageWithBlocks($working, $pageContentWidget);
    app()->detectEnvironment(fn (): string => 'production');
    $whole = settledHtml(get($pageUrl->full_url)->assertOk());

    foreach (faultyBlocks() as $name => [$faulty, $blockType]) {
        Exceptions::fake();
        saveBlocks($page, surrounded($faulty));
        $response = get($pageUrl->full_url);
        get($pageUrl->full_url)->assertOk();

        expect($response->getStatusCode())->toBe(200, $name)
            ->and(settledHtml($response))->toBe($whole, $name)
            ->and($response->headers->get('Cache-Control'))->toBe('no-store, private', $name);
        assertCapellPublicOutputIsSafe($response, $name);
        Exceptions::assertReportedCount(1);
        Exceptions::assertReported(static fn (ContentBlockNotShownException $exception): bool => $exception->context() === [
            'page_type' => $page->getMorphClass(),
            'page_id' => $page->getKey(),
            'block_type' => $blockType,
        ] && ! str_contains($exception->getMessage(), 'private-typed-words'));
    }

    // Content that is not a list of blocks at all, and entries that are no blocks.
    foreach ([['private-typed-words'], [null, 7, true], [['type' => ['title'], 'data' => []]], [[[]]]] as $damaged) {
        saveBlocks($page, [...$working, ...$damaged]);
        expect(settledHtml(get($pageUrl->full_url)->assertOk()))->toBe($whole);
    }
})->with(['main area' => false, 'page content widget' => true]);

it('shows the block again as soon as it works, because the page was not stored without it', function (): void {
    Exceptions::fake();
    withStoredPages();
    [$pageUrl] = pageWithBlocks(surrounded(['type' => 'half-way', 'data' => []]));
    app()->detectEnvironment(fn (): string => 'production');

    foreach (range(1, 2) as $visit) {
        get($pageUrl->full_url)->assertOk()->assertDontSee('Block that works again')->assertHeader('Cache-Control', 'no-store, private');
    }

    expect(storedPagesWithFaultyBlock())->toBe([]);

    config(['testing.faulty_block_works' => true]);
    get($pageUrl->full_url)->assertOk()->assertSee('Block that works again')->assertSee('Half drawn words')->assertHeader('X-Frontend-Cache', 'MISS');
    expect(storedPagesWithFaultyBlock())->toHaveCount(1);
    get($pageUrl->full_url)->assertOk()->assertSee('Block that works again')->assertHeader('X-Frontend-Cache', 'HIT');
});

it('withdraws an exported page while one of its blocks is missing', function (): void {
    Exceptions::fake();
    $artifactRoot = storage_path('framework/testing/faulty-block-' . Str::uuid());
    config(['capell-frontend.static_artifacts_path' => $artifactRoot, 'testing.faulty_block_works' => true]);
    [$pageUrl, $page] = pageWithBlocks(surrounded(['type' => 'half-way', 'data' => []]));
    app()->detectEnvironment(fn (): string => 'production');

    try {
        $file = data_get(GenerateStaticPageArtifactsAction::run($page->site_id, [$pageUrl->url]), 'artifacts.0.file');
        throw_unless(is_string($file), LogicException::class);
        expect(File::get($artifactRoot . '/' . $file))->toContain('Block that works again');

        config(['testing.faulty_block_works' => false]);
        GenerateStaticPageArtifactsAction::run($page->site_id, [$pageUrl->url]);
        expect(is_file($artifactRoot . '/' . $file))->toBeFalse();
    } finally {
        File::deleteDirectory($artifactRoot);
    }
});

it('names the missing block to the person who previews the page, and not to visitors', function (): void {
    Exceptions::fake();
    [$pageUrl, $page] = pageWithBlocks([]);
    app()->detectEnvironment(fn (): string => 'production');

    foreach ([
        'Cards' => ['type' => 'cards', 'data' => ['items' => [['title' => 'private-typed-words']]]],
        'Live Poll Removed' => ['type' => 'live-poll-removed', 'data' => []],
        'Half Way' => ['type' => 'half-way', 'data' => []],
        'Unknown block' => 'private-typed-words',
    ] as $name => $faulty) {
        saveBlocks($page, surrounded($faulty));
        $notice = __('capell-layout-builder::message.block_not_shown', ['block' => $name]);
        get($pageUrl->full_url)->assertOk()->assertDontSee($notice);

        $shown = Page::query()->with(['site.theme', 'site.language', 'layout', 'translations.language'])->whereKey($page->getKey())->firstOrFail();
        $site = $shown->site ?? throw new LogicException('Expected a site.');
        $preview = resolve(ThemePreviewRendererInterface::class)->render($site->theme ?? throw new LogicException('Expected a theme.'), $site, $shown);
        expect($preview->getStatusCode())->toBe(200)
            ->and(html_entity_decode((string) $preview->getContent(), ENT_QUOTES | ENT_HTML5))->toContain($notice, 'Words before the fault', 'Words after the fault')
            ->not->toContain('private-fault-reason')->not->toContain('private-typed-words');
    }
});

it('keeps the page when the view or the data of an extension block fails', function (bool $dataWorks): void {
    Exceptions::fake();
    withStoredPages();
    config(['testing.block_data_works' => $dataWorks]);
    resolve(WidgetExtensionRegistry::class)->register(ExampleWidgetExtensionDefinition::make(
        fallbackView: 'faulty-block::components.half-way',
        batchPayloadResolver: FailingUntilToldPayloadResolver::class,
    ));
    [$pageUrl, $page] = pageWithBlocks(surrounded(['type' => 'capell-app.slideshow', 'data' => ['title' => 'private-typed-words', '__capell' => ['instance_id' => (string) Str::uuid(), 'state_version' => 2]]]));

    get($pageUrl->full_url)->assertOk()
        ->assertSeeInOrder(['Words before the fault', 'Words after the fault', '</html>'], false)
        ->assertDontSee('private-fault-reason')->assertDontSee('Half drawn words')->assertDontSee('halfDrawn', false);
    get($pageUrl->full_url)->assertOk();

    expect(storedPagesWithFaultyBlock())->toBe([]);
    Exceptions::assertReportedCount(1);
    Exceptions::assertReported(static fn (ContentBlockNotShownException $exception): bool => $exception->context()['block_type'] === 'capell-app.slideshow'
        && $exception->context()['page_id'] === $page->getKey());
})->with(['its view fails' => true, 'its data fails' => false]);

it('shows an extension block again once its data can be prepared, without anybody changing the page', function (): void {
    Exceptions::fake();
    config(['capell-frontend.public_render_data_cache' => true, 'testing.faulty_block_works' => true]);
    resolve(WidgetExtensionRegistry::class)->register(ExampleWidgetExtensionDefinition::make(
        fallbackView: 'faulty-block::components.half-way',
        batchPayloadResolver: FailingUntilToldPayloadResolver::class,
    ));
    [$pageUrl] = pageWithBlocks(surrounded(['type' => 'capell-app.slideshow', 'data' => ['title' => 'Slides', '__capell' => ['instance_id' => (string) Str::uuid(), 'state_version' => 2]]]));

    get($pageUrl->full_url)->assertOk()->assertDontSee('Block that works again');
    config(['testing.block_data_works' => true]);
    get($pageUrl->full_url)->assertOk();
    $this->travel(2)->minutes();
    get($pageUrl->full_url)->assertOk()->assertSee('Block that works again');
});

it('lets a block end the page on purpose, and stores no such answer', function (Closure $end, int $status, bool $nested): void {
    Exceptions::fake();
    withStoredPages();
    Route::get('/sign-in', static fn (): string => 'Sign in')->name('login');
    config(['testing.page_ends_with' => $end, 'testing.page_ends_in_a_nested_view' => $nested]);
    [$pageUrl] = pageWithBlocks(surrounded(['type' => 'ends-the-page', 'data' => []]));
    app()->detectEnvironment(fn (): string => 'production');

    foreach (range(1, 2) as $visit) {
        $response = get($pageUrl->full_url);
        expect($response->getStatusCode())->toBe($status)
            ->and((string) $response->getContent())->not->toContain('Words before the fault')->not->toContain('Words after the fault');
    }

    expect(storedPagesWithFaultyBlock())->toBe([]);
    Exceptions::assertNotReported(ContentBlockNotShownException::class);
})->with([
    'refused' => [fn (): never => abort(403), 403],
    'not allowed' => [fn (): never => throw new AuthorizationException, 403],
    'sent to sign in' => [fn (): never => throw new HttpResponseException(redirect('/sign-in')), 302],
    'not signed in' => [fn (): never => throw new AuthenticationException, 302],
    'not found' => [fn (): never => abort(404), 404],
])->with(['in its view' => false, 'in a view inside its view' => true]);

it('lets an extension block end the page on purpose', function (): void {
    Exceptions::fake();
    withStoredPages();
    config(['testing.page_ends_with' => fn (): never => abort(403), 'testing.block_data_works' => true]);
    resolve(WidgetExtensionRegistry::class)->register(ExampleWidgetExtensionDefinition::make(
        fallbackView: 'faulty-block::components.ends-the-page',
        batchPayloadResolver: FailingUntilToldPayloadResolver::class,
    ));
    [$pageUrl] = pageWithBlocks(surrounded(['type' => 'capell-app.slideshow', 'data' => ['title' => 'Slides', '__capell' => ['instance_id' => (string) Str::uuid(), 'state_version' => 2]]]));

    get($pageUrl->full_url)->assertForbidden()->assertDontSee('Words before the fault');
    expect(storedPagesWithFaultyBlock())->toBe([]);
});

it('leaves out a block that fails with a server error', function (): void {
    Exceptions::fake();
    config(['testing.page_ends_with' => fn (): never => abort(503)]);
    [$pageUrl] = pageWithBlocks(surrounded(['type' => 'ends-the-page', 'data' => []]));
    app()->detectEnvironment(fn (): string => 'production');

    get($pageUrl->full_url)->assertOk()->assertSee('Words before the fault')->assertSee('Words after the fault');
});

it('stays loud in tests and local development', function (string $environment): void {
    [$pageUrl] = pageWithBlocks(surrounded(['type' => 'removed-package-block', 'data' => []]));
    app()->detectEnvironment(fn (): string => $environment);

    $response = get($pageUrl->full_url);

    expect($response->getStatusCode())->toBe(500)
        ->and((string) $response->exception?->getMessage())->toContain("Widget component for type 'removed-package-block' not found.");
})->with(['testing', 'local']);
