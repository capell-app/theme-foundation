<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Data;

use Spatie\LaravelData\Data;

/**
 * One part of a page that is edited with blocks. A text part is set like the text of any other page: `html` when it
 * is only words, and else the one text block that has settings, a heading or a picture of its own.
 */
final class PageContentPartData extends Data
{
    /** @param list<mixed> $blocks */
    public function __construct(
        public readonly bool $isText,
        public readonly ?string $html = null,
        public readonly array $blocks = [],
    ) {}
}
