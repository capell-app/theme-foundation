<?php

declare(strict_types=1);

use Capell\ContentSections\Models\Section;
use Capell\Core\Enums\MediaCollectionEnum;
use Capell\Core\Models\Language;
use Capell\Core\Models\Media;
use Capell\Core\Models\Page;
use Capell\LayoutBuilder\Actions\InstallLayoutBuilderWidgetCatalogAction;
use Capell\LayoutBuilder\Enums\WidgetComponentEnum;
use Capell\LayoutBuilder\Enums\WidgetGeneralFieldEnum;
use Capell\LayoutBuilder\Enums\WidgetSourceEnum;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\Canvas\LayoutCanvasDraftStore;
use Capell\LayoutBuilder\Support\CapellLayoutManager;
use Capell\Tests\Support\Concerns\CreatesAdminUser;
use Capell\Tests\Support\Concerns\WithoutCampaignStudio;
use Illuminate\Support\Collection;

use function Pest\Laravel\get;

require_once dirname(__DIR__, 4) . '/tests/Packages/Support/ThemeLayoutNativeSupport.php';

uses(CreatesAdminUser::class, WithoutCampaignStudio::class);

afterEach(function (): void {
    CapellLayoutManager::clearContainerWidgets();
});

/** What "Add content" makes: a piece of content of its own, published. */
function quinceCard(Language $language): Section
{
    $card = Section::factory()->create(['name' => 'Quince page', 'visible_from' => now()->subDay(), 'visible_until' => null]);
    $card->translations()->updateOrCreate(['language_id' => $language->id], ['title' => 'Quince page', 'content' => '<p>Quince card text</p>']);

    return $card;
}

// Outcome: a widget that lists something, with something to list, is on the whole page as a visitor gets it: with its
// own words, and without a query in the view, which ends the page here and leaves the widget out on a live site.
it('shows a visitor what the widget lists, under the words typed in it', function (string $key, string $place): void {
    [$pageUrl] = layoutNativeThemeCreatePage('default', 'Lists');
    $page = Page::query()->where('meta->theme_demo->surface', 'homepage')->firstOrFail();
    $language = Language::query()->findOrFail($pageUrl->language_id);
    InstallLayoutBuilderWidgetCatalogAction::run(new Collection([$language]), extraWidgets: true);

    $near = static function (array $attributes) use ($page, $language): Page {
        $listed = Page::factory()->site($page->site)->withTranslations($language)->create(['visible_from' => now()->subDay(), ...$attributes]);
        $listed->translations()->update(['title' => 'Quince page']);

        return $listed;
    };

    $widget = Widget::query()->where('key', $key)->firstOrFail();
    $widget->translations()->updateOrCreate(['language_id' => $language->id], ['title' => 'Quince heading', 'content' => '<p>Quince sentence</p>']);

    if ($place === 'below the page') {
        $near(['parent_id' => $page->id]);
    } elseif ($place === 'beside the page') {
        $parent = Page::factory()->site($page->site)->withTranslations($language)->create(['visible_from' => now()->subDay()]);
        $near(['parent_id' => $parent->id]);
        $page->forceFill(['parent_id' => $parent->id])->saveQuietly();
    } else {
        $listed = $place === 'a card written here' ? quinceCard($language) : $near([]);
        $widget->assets()->create([
            'asset_type' => $listed->getMorphClass(),
            'asset_id' => $listed->getKey(),
            'order' => 1,
            ...($place === 'chosen for this page' ? ['pageable_type' => $page->getMorphClass(), 'pageable_id' => $page->getKey(), 'container' => 'main', 'occurrence' => 1] : []),
        ]);
    }

    $page->layout()->firstOrFail()->forceFill(['containers' => ['main' => ['meta' => ['colspan' => 12], 'widgets' => [['widget_key' => $key, 'occurrence' => 1]]]]])->save();
    CapellLayoutManager::clearContainerWidgets();

    $drawsPicture = in_array(WidgetGeneralFieldEnum::Picture, WidgetComponentEnum::tryFrom((string) $widget->getMetaComponent())?->draws() ?? [], true);

    if ($drawsPicture) {
        Media::factory()->collection(MediaCollectionEnum::Image)->create(['model_type' => $widget->getMorphClass(), 'model_id' => $widget->getKey(), 'file_name' => 'quince-picture.jpg']);
    }

    $response = get($pageUrl->full_url)->assertOk()->assertSee('Quince page')->assertSee('Quince heading')->assertSee('Quince sentence');
    expect(substr_count((string) $response->getContent(), 'Quince heading'))->toBe(1);

    if ($drawsPicture) {
        $response->assertSee('quince-picture');
    }
})->with([
    'children' => ['children', 'below the page'],
    'siblings' => ['siblings', 'beside the page'],
    'latest pages' => ['latest-pages', 'chosen in the widget'],
    'page cards' => ['pages-card', 'chosen in the widget'],
    'page cards of one page' => ['pages-card', 'chosen for this page'],
    'gallery' => ['gallery', 'chosen in the widget'],
    'assets' => ['assets-widget', 'chosen in the widget'],
    'any items' => ['assets', 'chosen in the widget'],
    'questions' => ['assets-accordion', 'chosen in the widget'],
    'features' => ['asset-features', 'chosen in the widget'],
    'testimonials' => ['asset-testimonials', 'chosen in the widget'],
    'slides' => ['media-carousel', 'chosen in the widget'],
    // A card is drawn by another renderer than a page, in place of the widget's own view.
    'gallery of cards' => ['gallery', 'a card written here'],
    'any items of cards' => ['assets', 'a card written here'],
    'assets of cards' => ['assets-widget', 'a card written here'],
    'questions of cards' => ['assets-accordion', 'a card written here'],
    'features of cards' => ['asset-features', 'a card written here'],
    'testimonials of cards' => ['asset-testimonials', 'a card written here'],
    'slides of cards' => ['media-carousel', 'a card written here'],
]);

// Outcome: a widget that comes later and holds cards is read as a visitor too, or this names it.
it('reads every widget that holds cards', function (): void {
    [$pageUrl] = layoutNativeThemeCreatePage('default', 'Lists');
    InstallLayoutBuilderWidgetCatalogAction::run(new Collection([Language::query()->findOrFail($pageUrl->language_id)]), extraWidgets: true);

    $holdCards = Widget::query()->with('blueprint')->get()->filter(static function (Widget $widget): bool {
        $component = WidgetComponentEnum::tryFrom((string) $widget->getMetaComponent());

        return $component?->source() === WidgetSourceEnum::Chosen
            && in_array(WidgetGeneralFieldEnum::Words, $component->draws(), true)
            && ! in_array($component, [WidgetComponentEnum::Navigation, WidgetComponentEnum::Pages], true);
    })->pluck('key')->sort()->values()->all();

    expect($holdCards)->toBe(['asset-features', 'asset-testimonials', 'assets', 'assets-accordion', 'assets-widget', 'gallery', 'media-carousel']);
});

it('draws in the editor what somebody has just put in a widget, before it is saved', function (string $key): void {
    $this->actingAsAdmin();
    [$pageUrl] = layoutNativeThemeCreatePage('default', 'Lists');
    $page = Page::query()->where('meta->theme_demo->surface', 'homepage')->firstOrFail();
    $language = Language::query()->findOrFail($pageUrl->language_id);
    InstallLayoutBuilderWidgetCatalogAction::run(new Collection([$language]), extraWidgets: true);
    $listed = Page::factory()->site($page->site)->withTranslations($language)->create(['visible_from' => now()->subDay()]);
    $listed->translations()->update(['title' => 'Quince page']);
    $containers = ['main' => ['meta' => ['colspan' => 12], 'widgets' => [['widget_key' => $key, 'occurrence' => 1]]]];
    $page->layout()->firstOrFail()->forceFill(['containers' => $containers])->save();

    $drafts = resolve(LayoutCanvasDraftStore::class);
    $token = $drafts->newToken();
    $drafts->put($token, auth()->id() ?? 0, $page->id, (int) $page->layout_id, $containers, ['main' => [[[
        'widget_id' => Widget::query()->where('key', $key)->firstOrFail()->id,
        'asset_type' => 'page', 'asset_id' => $listed->id, 'meta' => [], 'order' => 1, 'occurrence' => 1,
        'pageable_type' => $page->getMorphClass(), 'pageable_id' => $page->id, 'container' => 'main',
    ]]]]);

    get(route('capell-layout-builder.canvas', ['token' => $token]))->assertOk()->assertSee('Quince page');
    get($pageUrl->full_url)->assertOk()->assertDontSee('Quince page');
})->with(['pages-card', 'assets-widget', 'asset-features']);
