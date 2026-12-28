<?php

declare(strict_types=1);

use Capell\Core\Models\Language;
use Capell\Core\Models\Layout;
use Capell\Core\Models\Page;
use Capell\Core\Models\Site;
use Capell\Core\Models\Theme;
use Capell\FoundationTheme\Actions\BuildAssetBannerItemsAction;
use Capell\FoundationTheme\Actions\BuildWidgetAssetRenderDataAction;
use Capell\Frontend\Contracts\FrontendContextReader;
use Capell\Frontend\Data\FrontendContext;
use Capell\Frontend\Data\PageListingRequestData;
use Capell\Frontend\Facades\Frontend;
use Capell\Frontend\Support\Loader\PageLoader;
use Capell\LayoutBuilder\Enums\WidgetComponentEnum;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Models\WidgetAsset;
use Illuminate\Support\Facades\DB;
use Livewire\Blaze\Blaze;

beforeEach(function (): void {
    $language = Language::factory()->createOne();
    Site::factory()->language($language)->withTranslations($language)->createOne();
});

function hiddenListedPage(bool $hidden, string $title, ?string $typed = null): Page
{
    $layout = Layout::factory()->site(Site::query()->sole())->create(['containers' => [
        'body' => ['meta' => ['hidden' => $hidden], 'widgets' => [['widget_key' => 'page-content', 'occurrence' => 1]]],
        'aside' => ['widgets' => [['widget_key' => 'banner', 'occurrence' => 1]]],
    ]]);

    return Page::factory()->site(Site::query()->sole())->layout($layout)->published()
        ->withTranslations(Language::query()->sole(), [
            'title' => $title,
            'content' => '<p>Text of ' . $title . '</p>',
            'meta' => array_filter(['summary' => $typed]),
        ])
        ->create();
}

it('leaves hidden page text out of a list of pages', function (string $widgetKey, array $meta, string $containerKey = 'main'): void {
    $site = Site::query()->sole();
    $language = Language::query()->sole();
    hiddenListedPage(true, 'Hidden');
    hiddenListedPage(true, 'Typed', 'Somebody typed this');
    hiddenListedPage(false, 'Shown');
    $widget = new Widget(['key' => $widgetKey, 'meta' => ['with_summary' => true, ...$meta]]);
    $widget->setRelation('translation', null);
    $widget->setRelation('media', collect());

    $theme = Theme::factory()->make(['meta' => ['secondary_containers' => []]]);
    $theme->setRelation('blueprint', null);

    $current = Page::factory()->make();
    $current->setRelation('translation', null);

    app()->instance(FrontendContextReader::class, new FrontendContext(
        site: $site,
        language: $language,
        page: $current,
        layout: null,
        theme: $theme,
        params: [],
        slug: null,
    ));
    Frontend::clearResolvedInstance(FrontendContextReader::class);

    $pages = PageLoader::list(new PageListingRequestData(language: $language, site: $site));
    DB::flushQueryLog();
    DB::enableQueryLog();
    $wasBlazeEnabled = Blaze::isEnabled();
    Blaze::disable();

    try {
        $html = view('capell-theme-foundation::components.widget.asset.pages', [
            'widget' => $widget,
            'widgetData' => ['meta' => []],
            'container' => [],
            'containerKey' => $containerKey,
            'containerWidth' => null,
            'index' => 0,
            'loop' => (object) ['index' => 0],
            'pages' => $pages,
        ])->render();
    } finally {
        if ($wasBlazeEnabled) {
            Blaze::enable();
        }
    }

    expect(DB::getQueryLog())->toBe([]);
    expect($html)->toContain('Hidden')->not->toContain('Text of Hidden')
        ->toContain('Somebody typed this')->not->toContain('Text of Typed')
        ->toContain('Text of Shown');
})->with([
    'articles' => ['latest-articles', []],
    'articles in the sidebar' => ['latest-articles', [], 'sidebar'],
    'cards' => ['latest-pages', []],
    'tiles' => ['children', ['component_item' => 'capell.asset.tile']],
]);

it('leaves hidden page text out of cards and banners made from a picked page', function (bool $hidden): void {
    $page = hiddenListedPage($hidden, 'Picked')->load(['translation', 'layout', 'pageUrl']);
    $widgetAsset = new WidgetAsset(['asset_type' => $page->getMorphClass()]);
    $widgetAsset->setRelation('asset', $page);

    $widget = new Widget(['key' => 'cards', 'meta' => []])->setRelation('assets', collect([$widgetAsset]));

    $card = BuildWidgetAssetRenderDataAction::run($widgetAsset);
    $banner = BuildAssetBannerItemsAction::run($widget)->sole();

    expect([$card->title, $banner->title])->toBe(['Picked', 'Picked'])
        ->and([$card->content, $banner->content])->toBe($hidden ? [null, null] : ['<p>Text of Picked</p>', '<p>Text of Picked</p>']);

    $widgetAsset->meta = ['content' => 'Written for this card'];
    expect(BuildWidgetAssetRenderDataAction::run($widgetAsset)->content)->toBe('Written for this card');
})->with(['hidden' => true, 'shown' => false]);

it('leaves the text out of cards and banners when the key its layout holds has no widget any more', function (): void {
    Widget::factory()->create(['key' => 'banner']);
    $widget = Widget::factory()->create(['key' => 'our-text', 'component' => WidgetComponentEnum::PageContent->value]);
    $page = hiddenListedPage(false, 'Picked');
    $page->layout?->update(['containers' => [
        'body' => ['widgets' => [['widget_key' => 'our-text', 'occurrence' => 1]]],
        'aside' => ['widgets' => [['widget_key' => 'banner', 'occurrence' => 1]]],
    ]]);
    $contents = static function () use ($page): array {
        app()->forgetScopedInstances();
        $widgetAsset = new WidgetAsset(['asset_type' => $page->getMorphClass()])->setRelation('asset', $page->fresh(['translation', 'layout', 'pageUrl']));

        return [
            BuildWidgetAssetRenderDataAction::run($widgetAsset)->content,
            BuildAssetBannerItemsAction::run(new Widget(['key' => 'cards', 'meta' => []])->setRelation('assets', collect([$widgetAsset])))->sole()->content,
        ];
    };

    expect($contents())->toBe(['<p>Text of Picked</p>', '<p>Text of Picked</p>']);
    $widget->update(['key' => 'renamed-text']);
    expect($contents())->toBe([null, null]);
    $widget->update(['key' => 'our-text']);
    expect($contents())->toBe(['<p>Text of Picked</p>', '<p>Text of Picked</p>']);
    $widget->forceDelete();
    expect($contents())->toBe([null, null]);
});
