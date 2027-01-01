<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Data;

use Capell\Core\Contracts\Media\MediaContract;
use Capell\Core\Data\ImageSourceData;
use Capell\Core\Support\Content\PageHeading;
use Spatie\LaravelData\Data;

final class DefaultWidgetRenderData extends Data
{
    public function __construct(
        public readonly ?string $title,
        public readonly mixed $content,
        public readonly MediaContract|ImageSourceData|null $image,
        /** The page's heading where the title is the page's own, with the formatting it may have. */
        public readonly ?PageHeading $heading = null,
    ) {}
}
