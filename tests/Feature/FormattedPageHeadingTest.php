<?php

declare(strict_types=1);

use Capell\Core\Enums\ContentStructure;
use Capell\Core\Models\Page;
use Capell\Core\Models\Translation;
use Capell\LayoutBuilder\Support\CapellLayoutManager;
use Capell\Tests\Support\RenderedHtml;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\get;

require_once dirname(__DIR__, 4) . '/tests/Packages/Support/ThemeLayoutNativeSupport.php';

/**
 * The public page of a theme whose translation holds these words, put in the table past every check.
 *
 * @param  array<string, mixed>|null  $containers
 * @param  array<string, string>  $meta
 */
function formattedHeadingPage(string $theme, ?array $containers, array $meta): string
{
    [$pageUrl] = layoutNativeThemeCreatePage($theme, 'Formatted heading');
    $page = Page::query()->where('meta->theme_demo->theme_key', $theme)->where('meta->theme_demo->surface', 'homepage')->firstOrFail();
    $page->layout()->firstOrFail()->forceFill(['containers' => $containers])->save();
    $translation = $page->translations()->firstOrFail();
    $translation->update(['title' => 'Kitchens for life', 'meta' => Arr::except($translation->meta ?? [], ['hero_title', 'hero'])]);
    DB::table((new Translation)->getTable())->where('id', $translation->getKey())
        ->update(['meta' => json_encode([...$translation->meta ?? [], ...$meta], JSON_THROW_ON_ERROR)]);
    CapellLayoutManager::clearContainerWidgets();

    $response = get($pageUrl->full_url)->assertOk();

    return (string) $response->getContent();
}

it('shows the formatted heading in the h1 of every theme and the plain title everywhere else', function (string $theme, ?array $containers): void {
    $html = formattedHeadingPage($theme, $containers, ['title_html' => 'Kitchens <em onclick="alert(1)">for</em><br><span class="accent" style="position:fixed">life</span><script>alert("smuggled")</script>']);
    $document = new RenderedHtml($html);

    expect($document->count('//h1'))->toBe(1)
        ->and($html)->toContain('Kitchens <em>for</em><br><span class="accent">life</span>')
        // Once: the tab, the menus and the data for search engines have the plain title.
        ->and(substr_count($html, '<em>for</em>'))->toBe(1)
        ->and($document->count('//h1//em'))->toBe(1)
        ->and($document->count('//title[contains(., "Kitchens for life")]'))->toBe(1)
        ->and($html)->not->toContain('smuggled')
        ->and($html)->not->toContain('position:fixed')
        ->and($html)->not->toContain('title_html');
})->with(['default', 'blog', 'business', 'knowledge', 'platform'])->with([
    'without widgets' => [null],
    'page content widget' => [['main' => ['meta' => ['colspan' => 12], 'widgets' => [['widget_key' => 'page-content', 'occurrence' => 1]]]]],
]);

it('lets a hero heading of its own win over the title, each with its own formatting', function (): void {
    $title = ['title_html' => 'Kitchens <em>for</em> life'];
    $layout = ['main' => ['meta' => ['colspan' => 12], 'widgets' => [['widget_key' => 'page-content', 'occurrence' => 1]]]];

    expect(formattedHeadingPage('default', $layout, [...$title, 'hero_title' => 'Built to last', 'hero_title_html' => 'Built to <mark>last</mark>']))
        ->toContain('Built to <mark>last</mark>')
        ->not->toContain('Kitchens <em>for</em> life');
});

it('does not show the formatted title under a hero heading that has no formatting', function (): void {
    $html = formattedHeadingPage('default', null, ['title_html' => 'Kitchens <em>for</em> life', 'hero_title' => 'Built <to> last']);

    expect($html)->toContain('Built &lt;to&gt; last')->not->toContain('<em>for</em>');
});

it('shows the formatted title in the opening of an article in Knowledge', function (): void {
    [$pageUrl] = layoutNativeThemeCreatePage('knowledge', 'Formatted article', 'detail');
    $page = Page::query()->where('meta->theme_demo->theme_key', 'knowledge')->where('meta->theme_demo->surface', 'detail')->firstOrFail();
    $translation = $page->translations()->firstOrFail();
    $translation->update([
        'title' => 'Kitchens for life',
        'meta' => [...Arr::except($translation->meta ?? [], ['hero_title', 'hero']), 'title_html' => 'Kitchens <em>for</em> life'],
    ]);

    $document = new RenderedHtml((string) get($pageUrl->full_url)->assertOk()->getContent());

    expect($document->count('//h1'))->toBe(1)
        ->and($document->count('//h1/em[.="for"]'))->toBe(1);
});

it('shows the formatted title on a page of blocks, whether words or something else come first', function (array $blocks): void {
    // Bug caught: the title above a page's own text lost its formatting once the page was written with blocks.
    [$pageUrl] = layoutNativeThemeCreatePage('default', 'Formatted blocks');
    $page = Page::query()->where('meta->theme_demo->theme_key', 'default')->where('meta->theme_demo->surface', 'homepage')->firstOrFail();
    $page->forceFill(['content_structure_override' => ContentStructure::Blocks->value])->save();
    $page->layout()->firstOrFail()->forceFill(['containers' => ['main' => ['meta' => ['colspan' => 12], 'widgets' => [['widget_key' => 'page-content', 'occurrence' => 1]]]]])->save();
    $translation = $page->translations()->firstOrFail();
    $translation->update([
        'title' => 'Kitchens for life',
        'content' => $blocks,
        'meta' => [...Arr::except($translation->meta ?? [], ['hero_title', 'hero']), 'title_html' => 'Kitchens <em>for</em> life'],
    ]);
    CapellLayoutManager::clearContainerWidgets();

    $document = new RenderedHtml((string) get($pageUrl->full_url)->assertOk()->getContent());

    expect($document->count('//h1'))->toBe(1)->and($document->count('//h1//em[.="for"]'))->toBe(1);
})->with([
    'words first' => [[['type' => 'content', 'data' => ['content' => '<p>Made by hand</p>']]]],
    'no words' => [[['type' => 'logos', 'data' => ['title' => 'Partners', 'logos' => []]]]],
]);
