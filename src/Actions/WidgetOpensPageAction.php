<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions;

use Capell\LayoutBuilder\Actions\ResolveLayoutAreaContainersAction;
use Capell\LayoutBuilder\Support\CapellLayoutManager;
use Capell\LayoutBuilder\Support\LayoutWidgetData;
use Illuminate\Database\Eloquent\Model;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

/**
 * Whether a widget is the first one visitors see in the page's main area. Its picture is on the first screen, so the
 * browser should fetch it at once. One widget of a page can be that, never two.
 */
final class WidgetOpensPageAction
{
    use AsFake;
    use AsObject;

    public function handle(?Model $layout, string $containerKey, int $widgetIndex): bool
    {
        foreach (ResolveLayoutAreaContainersAction::run($layout?->getAttribute('containers')) as $key => $container) {
            foreach (LayoutWidgetData::fromContainer($container) as $index => $widgetData) {
                $widget = CapellLayoutManager::getStoredContainerWidget(
                    (string) $key,
                    (string) LayoutWidgetData::key($widgetData),
                    LayoutWidgetData::occurrence($widgetData),
                );

                // A widget that was deleted leaves its place in the layout, and visitors see the next one first.
                if ($widget !== null) {
                    return (string) $key === $containerKey && $index === $widgetIndex;
                }
            }
        }

        return false;
    }
}
