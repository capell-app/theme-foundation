<?php

declare(strict_types=1);

use Capell\LayoutBuilder\Enums\WidgetComponentEnum;

use function Pest\Laravel\get;

require_once dirname(__DIR__, 4) . '/tests/Packages/Support/PageWithWidgetSupport.php';

it('opens a page whose carousel lists pages and has a heading but no text', function (): void {
    [$pageUrl, $widget] = pageWithWidget();
    $widget->forceFill(['component' => WidgetComponentEnum::AssetCarousel->value])->save();
    $widget->translations()->update(['content' => null]);

    get($pageUrl->full_url)->assertOk()->assertSee('Bench by the river')
        // One page has a picture, the other shows its title instead.
        ->assertSee('River walk')->assertSee('Forest walk');
});
