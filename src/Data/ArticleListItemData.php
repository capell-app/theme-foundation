<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Data;

use Capell\Core\Data\ImageSourceData;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Data;

final class ArticleListItemData extends Data
{
    /** Widest titles that fit on one line in the narrowest sidebar; a Chinese or Japanese character counts as two. */
    private const int SINGLE_LINE_TITLE_LENGTH = 26;

    private const int SINGLE_LINE_TITLE_LENGTH_BESIDE_IMAGE = 18;

    public function __construct(
        public readonly string $title,
        public readonly ?string $url = null,
        public readonly ?string $summary = null,
        public readonly ?CarbonInterface $publishedAt = null,
        public readonly ?ImageSourceData $image = null,
    ) {}

    public function mayBeCutOff(): bool
    {
        $limit = $this->image instanceof ImageSourceData
            ? self::SINGLE_LINE_TITLE_LENGTH_BESIDE_IMAGE
            : self::SINGLE_LINE_TITLE_LENGTH;

        return mb_strwidth($this->title) > $limit;
    }
}
