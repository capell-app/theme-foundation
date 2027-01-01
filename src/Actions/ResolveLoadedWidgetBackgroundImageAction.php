<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions;

use Capell\Core\Contracts\Media\MediaContract;
use Capell\Core\Enums\MediaCollectionEnum;
use Capell\Core\Models\Media;
use Capell\LayoutBuilder\Models\Widget;
use Illuminate\Support\Collection;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

final class ResolveLoadedWidgetBackgroundImageAction
{
    use AsFake;
    use AsObject;

    public function handle(Widget $widget): ?MediaContract
    {
        // The widget answers itself which picture it has: it may come from the library and not from an upload.
        $picture = $widget->relationLoaded('backgroundImage') ? $widget->getRelation('backgroundImage') : null;

        if ($picture instanceof MediaContract) {
            return $picture;
        }

        if (! $widget->relationLoaded('media')) {
            return null;
        }

        $media = $widget->getRelation('media');

        if (! $media instanceof Collection) {
            return null;
        }

        $match = $media->first(
            static fn (mixed $media): bool => $media instanceof Media
                && $media->collection_name === MediaCollectionEnum::BackgroundImage->value,
        );

        return $match instanceof Media ? $match : null;
    }
}
