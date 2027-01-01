<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions;

use Capell\FoundationTheme\Data\PageContentPartData;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

/**
 * Tells the text of a page that is edited with blocks from its other blocks. A theme styles a page's text, its lists
 * and the picture beside it only where they stand directly in the page's text, so plain text keeps that place. Then a
 * page looks the same after "Edit with blocks" as before it.
 *
 * @method static list<PageContentPartData> run(array<int|string, mixed> $blocks)
 */
final class SplitPageBlocksAction
{
    use AsFake;
    use AsObject;

    private const string TEXT_BLOCK = 'content';

    /** What the block editor keeps about any block, which says nothing about how it looks. */
    private const array IDENTITY_KEYS = ['instance_id', 'state_version'];

    /**
     * @param  array<int|string, mixed>  $blocks
     * @return list<PageContentPartData>
     */
    public function handle(array $blocks): array
    {
        $parts = [];
        $words = [];
        $others = [];

        foreach ($blocks as $block) {
            $isText = is_array($block) && ($block['type'] ?? null) === self::TEXT_BLOCK && is_array($block['data'] ?? null);

            if (! $isText) {
                $parts = [...$parts, ...$this->text($words)];
                $words = [];
                $others[] = $block;

                continue;
            }

            $parts = [...$parts, ...$this->others($others)];
            $others = [];
            $html = $this->plainWords($block['data']);

            if ($html === null) {
                $parts = [...$parts, ...$this->text($words), new PageContentPartData(isText: true, blocks: [$block])];
                $words = [];

                continue;
            }

            if (trim($html) !== '') {
                $words[] = $html;
            }
        }

        return [...$parts, ...$this->text($words), ...$this->others($others)];
    }

    /**
     * @param  list<string>  $words
     * @return list<PageContentPartData>
     */
    private function text(array $words): array
    {
        return $words === [] ? [] : [new PageContentPartData(isText: true, html: implode("\n", $words))];
    }

    /**
     * @param  list<mixed>  $blocks
     * @return list<PageContentPartData>
     */
    private function others(array $blocks): array
    {
        return $blocks === [] ? [] : [new PageContentPartData(isText: false, blocks: $blocks)];
    }

    /**
     * The words of a block that holds nothing else, or null for a block with settings, a heading or a picture.
     *
     * @param  array<array-key, mixed>  $data
     */
    private function plainWords(array $data): ?string
    {
        $words = $data['content'] ?? '';

        // A block added in the editor says where its picture stands, also while it has none.
        if (blank($data['media'] ?? null)) {
            unset($data['media'], $data['mediaAlign'], $data['mediaOrdering']);
        }

        $kept = is_array($data['__capell'] ?? null) ? array_diff_key($data['__capell'], array_flip(self::IDENTITY_KEYS)) : [];
        unset($data['content'], $data['__capell']);

        return is_string($words) && $this->isBlank($data) && $this->isBlank($kept) ? $words : null;
    }

    private function isBlank(mixed $value): bool
    {
        return is_array($value) ? array_all($value, $this->isBlank(...)) : blank($value);
    }
}
