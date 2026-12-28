<?php

declare(strict_types=1);

use Capell\Core\Database\Factories\MediaFactory;
use Capell\LayoutBuilder\Enums\ResponsiveLayoutPattern;
use Capell\LayoutBuilder\Enums\WidgetComponentEnum;
use Capell\LayoutBuilder\Support\WidgetSwitches;
use Capell\Tests\Support\RenderedDocument;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Blade;
use Livewire\Blaze\Blaze;

require_once __DIR__ . '/../Support/WidgetViewFixture.php';

it('says about a widget with nothing stored what its page does', function (WidgetComponentEnum $component, string $alias, ?string $view = null): void {
    // Bug caught: the theme draws testimonials as a plain list, and the editor showed Loop on while the page had it off.
    $widget = foundationWidgetViewFixture([
        'component' => $component->value,
        'responsive_layout_pattern' => ResponsiveLayoutPattern::Carousel->value,
        ...($view === null ? [] : ['view_file' => $view]),
    ]);

    foreach (foundationWidgetAssets($widget) as $index => $asset) {
        $asset->meta = ['title' => 'Prepared asset ' . ($index + 1)];
        $asset->setRelation('media', new Collection([MediaFactory::new()->make([
            'id' => 101 + $index, 'file_name' => 'prepared-image.jpg', 'mime_type' => 'image/jpeg',
            'custom_properties' => ['width' => 600, 'height' => 400],
        ])]));
    }

    $wasBlazeEnabled = Blaze::isEnabled();
    Blaze::disable();

    try {
        $page = new RenderedDocument(Blade::render(
            '<x-' . $alias . ' :widget="$widget" :container="[]" container-key="main" :widget-index="0" :loop="$loop" />',
            ['widget' => $widget, 'loop' => (object) ['index' => 0, 'first' => true, 'last' => true]],
        ));
    } finally {
        if ($wasBlazeEnabled) {
            Blaze::enable();
        }
    }

    $carousel = $page->elements('//*[@data-carousel]')[0];
    $drawn = [];

    foreach (['arrows' => 'navigation', 'auto_play' => 'autoplay', 'drag' => 'drag', 'loop' => 'loop', 'pagination' => 'pagination', 'rewind' => 'rewind'] as $switch => $attribute) {
        $drawn['carousel_' . $switch] = $carousel->getAttribute('data-carousel-' . $attribute) === '1';
    }

    $shown = array_intersect_key(WidgetSwitches::whileUnset($widget), $drawn) + array_fill_keys(array_keys($drawn), false);
    ksort($shown);

    expect($shown)->toBe($drawn);
})->with([
    'a plain list' => [WidgetComponentEnum::Assets, 'capell::widget.asset'],
    'a carousel' => [WidgetComponentEnum::AssetCarousel, 'capell::widget.asset.carousel'],
    'testimonials' => [WidgetComponentEnum::AssetTestimonials, 'capell::widget.asset.testimonials'],
    'features' => [WidgetComponentEnum::AssetFeatures, 'capell::widget.asset.features'],
    'a list of widgets' => [WidgetComponentEnum::AssetWidget, 'capell::widget.asset.widgets'],
    'testimonials that name the carousel as their view' => [WidgetComponentEnum::AssetTestimonials, 'capell::widget.asset.testimonials', 'capell-theme-foundation::components.widget.asset.carousel'],
]);
