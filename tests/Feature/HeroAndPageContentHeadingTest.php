<?php

declare(strict_types=1);

use Capell\Core\Models\Page;
use Capell\LayoutBuilder\Enums\WidgetComponentEnum;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\CapellLayoutManager;
use Capell\Tests\Support\RenderedHtml;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;

use function Pest\Laravel\get;

require_once dirname(__DIR__, 4) . '/tests/Packages/Support/ThemeLayoutNativeSupport.php';

/**
 * The public page of a theme with a Hero, when it has one, above Page content.
 *
 * @param  array<string, mixed>  $meta  the hero words of the page
 * @param  array<string, mixed>|null  $hero  what the Hero's place on the layout says, or null for no Hero
 * @param  array<string, mixed>  $contentMeta  the same for Page content
 * @param  array<string, mixed>  $heroArea  the settings of the area that holds the Hero
 */
function heroAndContentPage(string $theme, array $meta, ?array $hero = [], array $contentMeta = [], ?string $heroTitle = null, array $heroArea = []): RenderedHtml
{
    [$pageUrl] = layoutNativeThemeCreatePage($theme, 'Heading once');
    $page = Page::query()->where('meta->theme_demo->theme_key', $theme)->where('meta->theme_demo->surface', 'homepage')->firstOrFail();
    $containers = ['main' => ['widgets' => [['widget_key' => 'page-content', 'occurrence' => 1, 'meta' => $contentMeta]]]];

    if ($hero !== null) {
        $widget = Widget::query()->where('key', 'hero')->first()
            ?? Widget::factory()->create(['key' => 'hero', 'meta' => ['component' => WidgetComponentEnum::Hero->value]]);

        if ($heroTitle !== null) {
            $widget->translations()->delete();
            $widget->translations()->create(['language_id' => $page->translations()->firstOrFail()->language_id, 'title' => $heroTitle]);
        }

        $containers = ['top' => ['meta' => $heroArea, 'widgets' => [['widget_key' => 'hero', 'occurrence' => 1, 'meta' => $hero]]], ...$containers];
    }

    $page->layout()->firstOrFail()->forceFill(['containers' => $containers])->save();
    $translation = $page->translations()->firstOrFail();
    $translation->update([
        'title' => 'Tide times',
        'content' => '<p>High water is at noon.</p>',
        'meta' => [...Arr::except($translation->meta ?? [], ['hero_title', 'hero']), ...$meta],
    ]);
    CapellLayoutManager::clearContainerWidgets();

    return new RenderedHtml((string) get($pageUrl->full_url)->assertOk()->getContent());
}

it('says the heading of a page once when a hero above the page content shows it', function (string $theme): void {
    $document = heroAndContentPage($theme, ['hero_title' => 'When to walk', 'hero' => '<p>Ask us first.</p>']);

    expect($document->count('//main//h1'))->toBe(1)
        ->and($document->count('//main//*[contains(@class, "widget-hero")]//h1[contains(., "When to walk")]'))->toBe(1)
        ->and($document->count('//main//article//p[contains(., "High water is at noon.")]'))->toBe(1);
})->with(['default', 'blog', 'business', 'knowledge', 'platform']);

it('says it once when the hero heading is the title of the page', function (): void {
    expect(heroAndContentPage('default', ['hero_title' => ':title'])->count('//main//h1[contains(., "Tide times")]'))->toBe(1);
});

it('keeps the heading in the page content when no hero shows it to everybody', function (array $meta, ?array $hero, array $contentMeta, ?string $heroTitle, string $heading): void {
    $document = heroAndContentPage('default', $meta, $hero, $contentMeta, $heroTitle);

    expect($document->count('//main//article//h1[contains(., "' . $heading . '")]'))->toBe(1)
        ->and($document->count('//main//article//p[contains(., "High water is at noon.")]'))->toBe(1);
})->with([
    'no hero' => [[], null, [], null, 'Tide times'],
    'a hero with text and no heading' => [['hero' => '<p>Ask us first.</p>'], [], [], null, 'Tide times'],
    'a hero with other words of its own' => [['hero' => '<p>Ask us first.</p>'], [], [], 'Welcome to the bay', 'Tide times'],
    'a hero that phones do not get' => [['hero_title' => 'When to walk'], ['presentation' => ['device_visibility' => 'desktop_only']], [], null, 'When to walk'],
    'Show page title is ticked on the block' => [['hero_title' => 'When to walk'], [], ['show_page_title' => true], null, 'When to walk'],
]);

it('keeps the heading in the page content when some screens do not get the area of the hero', function (string $screen): void {
    $document = heroAndContentPage('default', ['hero_title' => 'When to walk'], heroArea: ['hidden_on' => [$screen]]);

    expect($document->count('//main//article//h1[contains(., "When to walk")]'))->toBe(1);
})->with(['mobile', 'tablet', 'desktop']);

it('keeps the heading in the page content when a site draws the hero in its own way, without a heading', function (): void {
    $views = storage_path('framework/testing/own-hero-' . bin2hex(random_bytes(4)));
    File::ensureDirectoryExists($views . '/components/widget');
    File::put($views . '/components/widget/hero.blade.php', '<section class="widget-hero"><p>A hero of our own</p></section>');
    View::prependNamespace('capell-hero', $views);
    View::flushFinderCache();

    try {
        $document = heroAndContentPage('default', ['hero_title' => 'When to walk']);
    } finally {
        File::deleteDirectory($views);
        View::flushFinderCache();
    }

    expect($document->count('//main//p[contains(., "A hero of our own")]'))->toBe(1)
        ->and($document->count('//main//article//h1[contains(., "When to walk")]'))->toBe(1);
});

it('keeps the heading in the page content when the hero is left out because it failed', function (): void {
    $views = storage_path('framework/testing/failing-hero-' . bin2hex(random_bytes(4)));
    File::ensureDirectoryExists($views . '/components/hero');
    File::put($views . '/components/hero/content.blade.php', '<h1>{{ $title }}</h1>{{ ' . DB::class . '::table("sites")->count() }}');
    View::prependNamespace('capell-hero', $views);
    View::flushFinderCache();
    $environment = app()->environment();
    app()->detectEnvironment(static fn (): string => 'production');

    try {
        $document = heroAndContentPage('default', ['hero_title' => 'When to walk']);
    } finally {
        app()->detectEnvironment(static fn (): string => $environment);
        File::deleteDirectory($views);
        View::flushFinderCache();
    }

    expect($document->count('//main//h1[contains(., "When to walk")]'))->toBe(1)
        ->and($document->count('//main//article//h1[contains(., "When to walk")]'))->toBe(1);
});
