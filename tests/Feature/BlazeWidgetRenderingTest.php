<?php

declare(strict_types=1);

use Capell\Core\Actions\RegisterBlazeOptimizedViewsAction;
use Capell\Core\Models\Language;
use Capell\Core\Models\Page;
use Capell\LayoutBuilder\Enums\WidgetComponentEnum;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\CapellLayoutManager;
use Capell\Navigation\Enums\NavigationHandle;
use Capell\Navigation\Enums\NavigationItemType;
use Capell\Navigation\Models\Navigation;
use Livewire\Blaze\Blaze;

use function Pest\Laravel\get;

require_once dirname(__DIR__, 4) . '/tests/Packages/Support/ThemeLayoutNativeSupport.php';

it('shows each widget on a page while the Foundation views are compiled by Blaze', function (WidgetComponentEnum $component): void {
    config()->set('capell-layout-builder.widget.skip_render_empty', false);
    // The provider makes this call when CAPELL_FOUNDATION_THEME_BLAZE_ENABLED is on, except in tests.
    RegisterBlazeOptimizedViewsAction::run((string) realpath(dirname(__DIR__, 2) . '/resources/views/components'));
    expect(Blaze::isEnabled())->toBeTrue();

    [$pageUrl] = layoutNativeThemeCreatePage('default', 'Blaze widgets');
    $page = Page::query()->where('meta->theme_demo->surface', 'homepage')->firstOrFail();
    $site = $page->site()->firstOrFail();
    Navigation::factory()->site($site)->language(Language::query()->findOrFail($site->language_id))
        ->items([['type' => NavigationItemType::Link->value, 'data' => ['label' => 'River walks', 'url' => 'https://example.com']]])
        ->create(['key' => NavigationHandle::Main->value]);
    $widget = Widget::factory()->create([
        'key' => 'blaze-widget', 'component' => $component->value, 'meta' => ['navigation' => NavigationHandle::Main->value],
    ]);
    $widget->translations()->create([
        'language_id' => $site->language_id,
        'title' => 'Bench by the river',
        'content' => '<p>Seats four people.</p>',
    ]);
    $page->layout()->firstOrFail()->forceFill(['containers' => [
        'main' => ['meta' => ['colspan' => 12], 'widgets' => [['widget_key' => $widget->key, 'occurrence' => 1]]],
    ]])->save();
    CapellLayoutManager::clearContainerWidgets();

    get($pageUrl->full_url)->assertOk()
        ->assertSee('Bench by the river')
        ->assertDontSee('$__blaze', false);
})->with([
    'assets' => WidgetComponentEnum::Assets,
    'accordion' => WidgetComponentEnum::AssetAccordion,
    'carousel' => WidgetComponentEnum::AssetCarousel,
    'latest pages' => WidgetComponentEnum::PageLatest,
    'navigation' => WidgetComponentEnum::Navigation,
    'default' => WidgetComponentEnum::Default,
]);
