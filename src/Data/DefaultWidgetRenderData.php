<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Data;

use Capell\Core\Contracts\Media\MediaContract;
use Capell\Core\Data\ImageSourceData;
use Spatie\LaravelData\Data;

final class DefaultWidgetRenderData extends Data
{
    public function __construct(
        public readonly ?string $title,
        public readonly mixed $content,
        public readonly MediaContract|ImageSourceData|null $image,
    ) {}
}
