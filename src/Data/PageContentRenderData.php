<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Data;

use Capell\Core\Enums\ContentStructure;
use Capell\Core\Support\Content\PageHeading;
use Spatie\LaravelData\Data;

final class PageContentRenderData extends Data
{
    /**
     * @param  array<int|string, mixed>  $blocks
     * @param  list<PageContentPartData>  $parts  the blocks in reading order, with neighbouring text joined
     */
    public function __construct(
        public readonly mixed $image,
        public readonly ?string $imageAlt,
        public readonly ?string $content,
        public readonly ?ContentStructure $contentStructure,
        public readonly bool $hasContent,
        public readonly bool $hasTitle,
        public readonly ?string $title,
        public readonly array $blocks = [],
        public readonly ?string $heroText = null,
        public readonly array $parts = [],
        /** The same heading with the formatting it may have, for the h1. The title above stays plain. */
        public readonly ?PageHeading $heading = null,
    ) {}

    /** The place of the first part that holds the page's own text, which the page's title and picture belong to. */
    public function firstTextPart(): ?int
    {
        return array_find_key($this->parts, static fn (PageContentPartData $part): bool => $part->isText);
    }
}
