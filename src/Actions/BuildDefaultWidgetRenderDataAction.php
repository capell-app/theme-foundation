<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions;

use Capell\Core\Contracts\Pageable;
use Capell\Core\Support\Content\PageHeading;
use Capell\FoundationTheme\Data\DefaultWidgetRenderData;
use Capell\LayoutBuilder\Models\Widget;
use Illuminate\Database\Eloquent\Model;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

/**
 * The copy and image of a default widget.
 *
 * A widget marked `meta.page_copy` (the starter homepage hero) has no copy of its own: it shows the
 * page's title and hero text, so what an author types on the page is what visitors read. Copy typed
 * into the widget itself still wins.
 */
final class BuildDefaultWidgetRenderDataAction
{
    use AsFake;
    use AsObject;

    public function handle(Widget $widget, ?Pageable $page = null): DefaultWidgetRenderData
    {
        $translation = $widget->translation;
        $title = data_get($translation, 'title');
        $content = data_get($translation, 'content');
        $heading = null;

        if ((bool) $widget->getMeta('page_copy') && $page instanceof Model) {
            $pageTranslation = $this->translation($page);

            if (blank($title)) {
                $heading = PageHeading::of($pageTranslation);
                $title = $heading->words;
            }

            // The page form hides the hero text once the hero is removed, so it must not stay on show.
            if (blank($content) && data_get($page->getAttribute('meta'), 'show_hero') !== false) {
                $content = data_get($pageTranslation, 'meta.hero');
            }
        }

        return new DefaultWidgetRenderData(
            title: is_string($title) ? $title : null,
            content: $content,
            image: ResolvePublicImageAction::run($widget, $widget->image),
            heading: $heading,
        );
    }

    private function translation(Model $model): mixed
    {
        return $model->relationLoaded('translation') ? $model->getRelation('translation') : null;
    }
}
