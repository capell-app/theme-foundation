<?php

declare(strict_types=1);

use Capell\Core\Contracts\Media\MediaContract;
use Capell\Core\Data\ImageSourceData;
use Capell\Core\Database\Factories\MediaFactory;
use Capell\Core\Enums\ContentStructure;
use Capell\Core\Enums\MediaCollectionEnum;
use Capell\Core\Models\Page;
use Capell\Core\Models\Translation;
use Capell\FoundationTheme\Actions\BuildHeroRailItemsRenderDataAction;
use Capell\FoundationTheme\Actions\BuildPageContentRenderDataAction;
use Capell\FoundationTheme\Actions\BuildWidgetAssetRenderDataAction;
use Capell\FoundationTheme\Data\WidgetAssetRenderData;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Models\WidgetAsset;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

it('builds widget asset render data from loaded relations only', function (): void {
    $media = MediaFactory::new()->make([
        'collection_name' => MediaCollectionEnum::Image->value,
    ]);
    $translation = new Translation;
    $translation->setRawAttributes([
        'title' => 'North Star',
        'content' => '<p>Guidance copy.</p>',
        'label' => 'North Star label',
    ]);
    $linkedPage = new Page;
    $asset = new class extends Model
    {
        /** @use HasFactory<Factory<static>> */
        use HasFactory;

        protected $guarded = [];

        public function getMeta(string $key, mixed $default = null): mixed
        {
            return data_get($this->getAttribute('meta'), $key, $default);
        }
    };

    $asset->setRawAttributes([
        'meta' => [
            'icon' => 'heroicon-o-star',
            'position' => 'right',
            'social' => ['website' => 'https://example.test'],
            'tags' => ['Featured'],
        ],
    ]);
    $asset->setRelation('media', new Collection([$media]));
    $asset->setRelation('translation', $translation);
    $asset->setRelation('linkedPage', $linkedPage);

    $widgetAsset = new WidgetAsset(['asset_type' => Page::class]);
    $widgetAsset->setRelation('asset', $asset);

    DB::enableQueryLog();

    $renderData = BuildWidgetAssetRenderDataAction::run($widgetAsset);
    $image = $renderData->image;
    throw_unless($image instanceof ImageSourceData, RuntimeException::class, 'Expected resolved image source data.');

    expect($image->media)->toBe($media)
        ->and($renderData->linkedPage)->toBe($linkedPage)
        ->and($renderData->title)->toBe('North Star')
        ->and($renderData->alt)->toBe('North Star')
        ->and($renderData->content)->toBe('<p>Guidance copy.</p>')
        ->and($renderData->icon)->toBe('heroicon-o-star')
        ->and($renderData->position)->toBe('right')
        ->and($renderData->social)->toBe(['website' => 'https://example.test'])
        ->and($renderData->tags)->toBe(['Featured'])
        ->and(DB::getQueryLog())->toBe([]);

    DB::disableQueryLog();
});

it('builds page content render data from loaded relations only', function (): void {
    $page = Page::factory()->make();
    $translation = new Translation;
    $translation->setRawAttributes([
        'language_id' => 1,
        'title' => 'Loaded page title - Browser suffix',
        'content' => '<p>Loaded page content.</p>',
        'meta' => json_encode(['hero_title' => 'Loaded page title'], JSON_THROW_ON_ERROR),
    ]);

    $page->setRelation('translation', $translation);
    $image = MediaFactory::new()->make();
    $imageTranslation = new Translation;
    $imageTranslation->setRawAttributes([
        'language_id' => 1,
        'meta' => json_encode(['alt' => 'Loaded media alternative'], JSON_THROW_ON_ERROR),
    ]);
    $image->setRelation('translations', new Illuminate\Database\Eloquent\Collection([$imageTranslation]));
    $page->setRelation('image', $image);

    DB::enableQueryLog();

    $renderData = BuildPageContentRenderDataAction::run($page, ['content'], true);

    expect($renderData->title)->toBe('Loaded page title')
        ->and($renderData->content)->toBe('<p>Loaded page content.</p>')
        ->and($renderData->contentStructure)->toBe(ContentStructure::Html)
        ->and($renderData->imageAlt)->toBe('Loaded media alternative')
        ->and($renderData->hasContent)->toBeTrue()
        ->and($renderData->hasTitle)->toBeFalse()
        ->and(DB::getQueryLog())->toBe([]);

    DB::disableQueryLog();
});

it('builds hero rail items from loaded explicit hero assets only', function (): void {
    $widget = new Widget;
    $widgetAsset = heroRailWidgetAsset('widget-card', 'Widget card');
    $page = new Page;
    $pageHeroAsset = heroRailWidgetAsset('hero-card', 'Hero card');
    $pageGenericAsset = heroRailWidgetAsset('card', 'Generic card');

    $widget->setRelation('assets', new Collection([$widgetAsset]));
    $page->setRelation('assets', new Collection([$pageHeroAsset, $pageGenericAsset]));

    DB::enableQueryLog();

    $pageItems = BuildHeroRailItemsRenderDataAction::run($widget, $page, 'page');
    $mixedItems = BuildHeroRailItemsRenderDataAction::run($widget, $page, 'mixed');
    $widgetItems = BuildHeroRailItemsRenderDataAction::run($widget, $page, 'widget');
    $pageItem = $pageItems->firstOrFail();
    $mixedFirstItem = $mixedItems->firstOrFail();
    $mixedSecondItem = $mixedItems->get(1);
    $widgetItem = $widgetItems->firstOrFail();

    throw_unless($mixedSecondItem instanceof WidgetAssetRenderData, RuntimeException::class, 'Expected a second mixed hero item.');

    expect($pageItems)->toHaveCount(1)
        ->and($pageItem->caption)->toBe('Hero card')
        ->and($mixedItems)->toHaveCount(2)
        ->and($mixedFirstItem->caption)->toBe('Hero card')
        ->and($mixedSecondItem->caption)->toBe('Widget card')
        ->and($widgetItems)->toHaveCount(1)
        ->and($widgetItem->caption)->toBe('Widget card')
        ->and(DB::getQueryLog())->toBe([]);

    DB::disableQueryLog();
});

function heroRailWidgetAsset(string $role, string $caption): WidgetAsset
{
    $asset = new class extends Model
    {
        /** @use HasFactory<Factory<static>> */
        use HasFactory;

        protected $guarded = [];

        public function getMeta(string $key, mixed $default = null): mixed
        {
            return data_get($this->getAttribute('meta'), $key, $default);
        }
    };
    $asset->setRawAttributes([
        'meta' => [
            'caption' => $caption,
            'role' => $role,
        ],
    ]);

    $widgetAsset = new WidgetAsset(['asset_type' => Page::class]);
    $widgetAsset->setRelation('asset', $asset);

    return $widgetAsset;
}

it('preserves loaded page blocks and the per-page content structure override without queries', function (): void {
    $page = Page::factory()->make(['content_structure_override' => ContentStructure::Blocks->value]);
    $blocks = [['type' => 'text', 'data' => ['text' => 'Saved public content']]];
    $translation = new Translation;
    $page->setRelation('blueprint', null);
    $translation->setRawAttributes(['translatable_id' => 1, 'content' => json_encode($blocks, JSON_THROW_ON_ERROR)]);
    $translation->setRelation('translatable', $page);

    $page->setRelation('translation', $translation);
    DB::enableQueryLog();
    $data = BuildPageContentRenderDataAction::run($page, ['content'], false);
    expect($data->contentStructure)->toBe(ContentStructure::Blocks)
        ->and($data->hasContent)->toBeTrue()
        ->and($data->blocks)->toBe($blocks)
        ->and(DB::getQueryLog())->toBe([]);
    DB::disableQueryLog();
});

/** A picture from the library of a package that brings its own media model. */
function pictureFromAnotherLibrary(): MediaContract
{
    $picture = Mockery::mock(MediaContract::class);
    $picture->shouldReceive('getCustomProperty')->with('alt')->andReturn('The lighthouse at dusk');
    $picture->shouldReceive('getWidth')->andReturn(1600);
    $picture->shouldReceive('getHeight')->andReturn(900);

    return $picture;
}

it('shows a page picture chosen from the library in the page body, with its own text', function (): void {
    $picture = pictureFromAnotherLibrary();
    $page = new Page;
    $page->setRelation('translation', new Translation(['title' => 'Plan your visit']));
    $page->setRelation('image', $picture);

    $renderData = BuildPageContentRenderDataAction::run($page, ['content'], true);

    expect($renderData->image)->toBe($picture)
        ->and($renderData->imageAlt)->toBe('The lighthouse at dusk');
});

it('shows the picture a page has chosen from the library on its card, not an older upload', function (): void {
    $picture = pictureFromAnotherLibrary();
    $page = new Page;
    $page->setRelation('media', new Collection([MediaFactory::new()->make(['collection_name' => MediaCollectionEnum::Image->value])]));
    $page->setRelation('image', $picture);

    $widgetAsset = new WidgetAsset(['asset_type' => Page::class]);
    $widgetAsset->setRelation('asset', $page);

    expect(data_get(BuildWidgetAssetRenderDataAction::run($widgetAsset), 'image.media'))->toBe($picture);
});
