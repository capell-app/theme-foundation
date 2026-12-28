<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support;

use Capell\Core\Models\Layout;
use Capell\LayoutBuilder\Support\LayoutContainerVisibility;

/**
 * The header and footer content a layout carries itself.
 *
 * Only the layouts a theme demo installs carry any. Every theme asks here
 * before it draws its header or footer: an empty answer means the page belongs
 * to a real site, whose name, logo, menus and contact details are drawn by
 * Foundation's own header and footer. A theme never fills the gap with words of
 * its own.
 */
final class LayoutChromeContent
{
    /** @return array<array-key, mixed> */
    public static function navigation(?Layout $layout): array
    {
        return self::content($layout, 'header', 'navigation');
    }

    /** @return array<array-key, mixed> */
    public static function footer(?Layout $layout): array
    {
        return self::content($layout, 'footer', 'footer');
    }

    /** @return array<array-key, mixed> */
    private static function content(?Layout $layout, string $area, string $key): array
    {
        // A container the editor hid renders nothing, its navigation or footer data included.
        $containers = LayoutContainerVisibility::visible($layout?->containers);

        // Widgets an editor placed in the area belong beside the site's own details.
        if (array_any($containers, static fn (mixed $container, int|string $name): bool => self::holdsWidgets($container, $name, $area))) {
            return [];
        }

        $content = data_get($containers, $area . '.meta.' . $key, []);

        return is_array($content) ? $content : [];
    }

    /** Any container placed in the area counts, not only the one named after it. */
    private static function holdsWidgets(mixed $container, int|string $name, string $area): bool
    {
        if (! is_array($container) || ($name !== $area && data_get($container, 'meta.area') !== $area)) {
            return false;
        }

        return array_key_exists('widgets', $container)
            ? filled($container['widgets'])
            : $container !== [] && array_is_list($container);
    }
}
