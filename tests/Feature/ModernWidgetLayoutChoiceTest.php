<?php

declare(strict_types=1);

use Capell\LayoutBuilder\Enums\WidgetComponentEnum;

use function Pest\Laravel\get;

require_once dirname(__DIR__, 4) . '/tests/Packages/Support/PageWithWidgetSupport.php';

it('draws a widget across or down the page as its owner chose', function (WidgetComponentEnum $component, ?string $layout, string $seen, string $notSeen): void {
    [$pageUrl, $widget] = pageWithWidget();
    $widget->forceFill(['component' => $component->value, 'meta' => $layout === null ? [] : ['layout' => $layout]])->save();

    get($pageUrl->full_url)->assertOk()->assertSee('River walk')->assertSee($seen, false)->assertDontSee($notSeen, false);
})->with([
    'steps, nothing chosen' => [WidgetComponentEnum::ApProcessSteps, null, 'relative mx-auto max-w-5xl', 'mx-auto max-w-3xl space-y-8'],
    'steps across' => [WidgetComponentEnum::ApProcessSteps, 'horizontal', 'relative mx-auto max-w-5xl', 'mx-auto max-w-3xl space-y-8'],
    'steps down' => [WidgetComponentEnum::ApProcessSteps, 'vertical', 'mx-auto max-w-3xl space-y-8', 'relative mx-auto max-w-5xl'],
    'figures across' => [WidgetComponentEnum::ApStatsSection, 'horizontal', 'max-w-5xl', 'grid max-w-md grid-cols-1'],
    'figures down' => [WidgetComponentEnum::ApStatsSection, 'vertical', 'grid max-w-md grid-cols-1', 'max-w-5xl !flex'],
    'features across' => [WidgetComponentEnum::ApFeatureList, 'horizontal', 'ap-feature-grid', 'class="ap-feature-list"'],
    'features down' => [WidgetComponentEnum::ApFeatureList, 'vertical', 'class="ap-feature-list"', 'ap-feature-grid'],
]);
