<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions;

use Capell\Core\Actions\ResolveImageSourceDataAction;
use Capell\Core\Contracts\Media\MediaContract;
use Capell\Core\Data\ImageSourceData;
use Capell\Core\Enums\ImageSourceType;
use Illuminate\Database\Eloquent\Model;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

/**
 * The image an editor chose for a page or widget. An uploaded file or a web address is stored in
 * `meta.image_source`, not as a media record, and replaces the media relation while it is the
 * chosen source.
 * The caller passes the media image it has loaded.
 */
final class ResolvePublicImageAction
{
    use AsFake;
    use AsObject;

    public function handle(Model $model, mixed $media): MediaContract|ImageSourceData|null
    {
        $media = $media instanceof MediaContract ? $media : null;
        $source = data_get($model->getAttribute('meta'), 'image_source');

        if (! is_array($source)) {
            return $media;
        }

        $image = ResolveImageSourceDataAction::run($source, $media);
        $chosen = $source['type'] ?? $source['source'] ?? null;
        $type = is_string($chosen) ? ImageSourceType::tryFrom($chosen) : null;

        // An empty upload or link is an image the author removed, so the media image stays hidden.
        if ($type === ImageSourceType::Upload || $type === ImageSourceType::Url) {
            return $image;
        }

        return $image->media ?? $image ?? $media;
    }
}
