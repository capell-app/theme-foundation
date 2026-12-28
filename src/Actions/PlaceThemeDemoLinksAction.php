<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions;

use Capell\FoundationTheme\Support\Demo\ThemeDemoPageDefinition;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

/**
 * Puts the path that a site stands under before the sample's links to its own pages. A theme writes such a link as the
 * slug of the page, `/theme-blog-contact`, and need not know where the site will stand.
 *
 * @method static ThemeDemoPageDefinition run(ThemeDemoPageDefinition $definition, string $sitePath, list<string> $slugs)
 */
final readonly class PlaceThemeDemoLinksAction
{
    use AsFake;
    use AsObject;

    /** @param  list<string>  $slugs  The slugs of all pages in the sample. */
    public function handle(ThemeDemoPageDefinition $definition, string $sitePath, array $slugs): ThemeDemoPageDefinition
    {
        $sitePath = rtrim($sitePath, '/');

        if ($sitePath === '' || $slugs === []) {
            return $definition;
        }

        // The whole value, or an address between quotes in the text of a page.
        $links = '~(?<=^|["\'])/(?:' . implode('|', array_map(static fn (string $slug): string => preg_quote($slug, '~'), $slugs)) . ')(?=$|[#?"\'])~D';

        return new ThemeDemoPageDefinition(
            surface: $definition->surface,
            name: $definition->name,
            title: $definition->title,
            slug: $definition->slug,
            content: $this->placed($definition->content, $links, $sitePath),
            renderData: $this->placedIn($definition->renderData, $links, $sitePath),
            type: $definition->type,
            layout: $definition->layout,
            containers: $definition->containers === null ? null : $this->placedIn($definition->containers, $links, $sitePath),
            widgets: $definition->widgets === null ? null : $this->placedIn($definition->widgets, $links, $sitePath),
        );
    }

    /**
     * @template TStored of array<array-key, mixed>
     *
     * @param  TStored  $stored
     * @return TStored
     */
    private function placedIn(array $stored, string $links, string $sitePath): array
    {
        array_walk_recursive($stored, function (mixed &$value) use ($links, $sitePath): void {
            if (is_string($value)) {
                $value = $this->placed($value, $links, $sitePath);
            }
        });

        return $stored;
    }

    private function placed(string $text, string $links, string $sitePath): string
    {
        return preg_replace_callback($links, static fn (array $match): string => $sitePath . $match[0], $text) ?? $text;
    }
}
