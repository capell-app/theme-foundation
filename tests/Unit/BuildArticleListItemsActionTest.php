<?php

declare(strict_types=1);

use Capell\Core\Models\Page;
use Capell\Core\Models\Translation;
use Capell\FoundationTheme\Actions\BuildArticleListItemsAction;
use Capell\FoundationTheme\Data\ArticleListItemData;
use Illuminate\Support\Facades\DB;

/**
 * @param  array<string, mixed>  $meta
 */
function articleListPage(string $title, array $meta = []): Page
{
    $page = Page::factory()->make(['meta' => $meta]);
    $translation = new Translation;
    $translation->forceFill(['title' => $title, 'meta' => ['summary' => ' A short summary. ']]);

    return $page->setRelation('translation', $translation)
        ->setRelation('pageUrl', (object) ['full_url' => 'https://example.test/blog/article']);
}

it('drops the picture of an article that was saved without choosing one', function (): void {
    $items = BuildArticleListItemsAction::run([
        articleListPage('No picture', ['image_source' => ['type' => 'media']]),
        articleListPage('Picture', ['image_source' => ['type' => 'url', 'url' => '/images/bread.jpg']]),
    ], withImage: true, withDate: true, withSummary: true);

    expect($items)->toHaveCount(2)
        ->and($items->first()?->image)->toBeNull()
        ->and($items->last()?->image)->not->toBeNull()
        ->and($items->first()?->title)->toBe('No picture')
        ->and($items->first()?->url)->toBe('https://example.test/blog/article')
        ->and($items->first()?->summary)->toBe('A short summary.')
        ->and($items->first()?->publishedAt)->not->toBeNull();
});

it('leaves out what the widget does not show', function (): void {
    $item = BuildArticleListItemsAction::run([
        articleListPage('Picture', ['image_source' => ['type' => 'url', 'url' => '/images/bread.jpg']]),
    ], withImage: false, withDate: false, withSummary: false)->first();

    expect($item?->image)->toBeNull()
        ->and($item?->publishedAt)->toBeNull()
        ->and($item?->summary)->toBeNull();
});

it('reads loaded relations only', function (): void {
    $page = Page::factory()->withTranslations()->create()->withoutRelations();
    DB::enableQueryLog();

    $item = BuildArticleListItemsAction::run([$page], withImage: true, withDate: true, withSummary: true)->first();

    expect(DB::getQueryLog())->toBe([])
        ->and($item?->title)->toBe('')
        ->and($item?->url)->toBeNull();
    DB::disableQueryLog();
});

it('expects a title to be cut off sooner beside a picture', function (): void {
    $image = BuildArticleListItemsAction::run([
        articleListPage('Picture', ['image_source' => ['type' => 'url', 'url' => '/images/bread.jpg']]),
    ], withImage: true, withDate: false, withSummary: false)->first()?->image;

    expect(new ArticleListItemData(title: str_repeat('a', 22))->mayBeCutOff())->toBeFalse()
        ->and(new ArticleListItemData(title: str_repeat('a', 22), image: $image)->mayBeCutOff())->toBeTrue()
        ->and(new ArticleListItemData(title: str_repeat('a', 40))->mayBeCutOff())->toBeTrue()
        ->and(new ArticleListItemData(title: str_repeat('朝', 20))->mayBeCutOff())->toBeTrue();
});
