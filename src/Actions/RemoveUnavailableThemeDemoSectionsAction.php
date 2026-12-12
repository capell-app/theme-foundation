<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions;

use Capell\Core\Facades\CapellCore;
use Capell\FoundationTheme\Support\Demo\ThemeDemoPageDefinition;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

/**
 * Drops demo sections whose providing package is not installed, so a lean install seeds no
 * search form that posts to a missing results page.
 * The section payload, its bespoke widget and the layout reference to that widget go together.
 *
 * @method static ThemeDemoPageDefinition run(ThemeDemoPageDefinition $definition)
 */
final readonly class RemoveUnavailableThemeDemoSectionsAction
{
    use AsFake;
    use AsObject;

    /** Section types that only work when the named package is installed. */
    public const array PACKAGE_BY_SECTION = [
        'search' => 'capell-app/search',
    ];

    public function handle(ThemeDemoPageDefinition $definition): ThemeDemoPageDefinition
    {
        $unavailable = $this->unavailableSectionTypes();

        if ($unavailable === []) {
            return $definition;
        }

        $removedWidgetKeys = [];
        $widgets = $definition->widgets;

        if (is_array($widgets)) {
            $widgets = array_values(array_filter(
                $widgets,
                function (array $widget) use ($unavailable, &$removedWidgetKeys): bool {
                    $args = $widget['args'] ?? [];
                    $meta = is_array($args) ? ($args[3] ?? null) : null;
                    $type = is_array($meta) ? ($meta['type'] ?? null) : null;

                    if (! is_string($type) || ! in_array($type, $unavailable, true)) {
                        return true;
                    }

                    if (is_string($args[0] ?? null)) {
                        $removedWidgetKeys[] = $args[0];
                    }

                    return false;
                },
            ));
        }

        return new ThemeDemoPageDefinition(
            surface: $definition->surface,
            name: $definition->name,
            title: $definition->title,
            slug: $definition->slug,
            content: $definition->content,
            renderData: $this->renderDataWithoutSections($definition->renderData, $unavailable),
            type: $definition->type,
            layout: $definition->layout,
            containers: $this->containersWithoutWidgets($definition->containers, $removedWidgetKeys),
            widgets: $widgets,
        );
    }

    /** @return list<string> */
    private function unavailableSectionTypes(): array
    {
        $unavailable = [];

        foreach (self::PACKAGE_BY_SECTION as $sectionType => $packageName) {
            if (! CapellCore::isPackageAvailable($packageName)) {
                $unavailable[] = $sectionType;
            }
        }

        return $unavailable;
    }

    /**
     * @param  array<string, mixed>  $renderData
     * @param  list<string>  $unavailable
     * @return array<string, mixed>
     */
    private function renderDataWithoutSections(array $renderData, array $unavailable): array
    {
        $sections = $renderData['sections'] ?? null;

        if (! is_array($sections)) {
            return $renderData;
        }

        $renderData['sections'] = array_values(array_filter(
            $sections,
            static function (mixed $section) use ($unavailable): bool {
                $type = is_array($section) ? ($section['type'] ?? null) : $section;

                return ! is_string($type) || ! in_array($type, $unavailable, true);
            },
        ));

        return $renderData;
    }

    /**
     * @param  array<string, array<string, mixed>>|null  $containers
     * @param  list<string>  $removedWidgetKeys
     * @return array<string, array<string, mixed>>|null
     */
    private function containersWithoutWidgets(?array $containers, array $removedWidgetKeys): ?array
    {
        if ($containers === null || $removedWidgetKeys === []) {
            return $containers;
        }

        foreach ($containers as $name => $container) {
            if (! is_array($container['widgets'] ?? null)) {
                continue;
            }

            $containers[$name]['widgets'] = array_values(array_filter(
                $container['widgets'],
                static fn (mixed $widget): bool => ! is_array($widget)
                    || ! in_array($widget['widget_key'] ?? null, $removedWidgetKeys, true),
            ));
        }

        return $containers;
    }
}
