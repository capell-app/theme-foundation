<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions;

use Capell\Core\Contracts\Media\MediaContract;
use Capell\Core\Contracts\Pageable;
use Capell\Core\Data\ImageSourceData;
use Capell\Core\Enums\ContentStructure;
use Capell\Core\Models\Layout;
use Capell\Core\Models\Media;
use Capell\Core\Support\Content\PageHeading;
use Capell\FoundationTheme\Data\PageContentRenderData;
use Capell\Frontend\Facades\Frontend;
use Capell\LayoutBuilder\Actions\ResolvePageContentStructureAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

final class BuildPageContentRenderDataAction
{
    use AsFake;
    use AsObject;

    /**
     * The blocks a page still holds after it was switched to HTML, which the model gives as the stored text. A visitor
     * would read them as code.
     *
     * @return list<mixed>|null
     */
    public static function storedBlocks(mixed $content): ?array
    {
        $blocks = is_string($content) && preg_match('/^\s*\[\s*[{\]]/', $content) === 1 ? json_decode($content, true) : null;

        return is_array($blocks) && array_all($blocks, static fn (mixed $block): bool => is_array($block) && is_string($block['type'] ?? null))
            ? array_values($blocks)
            : null;
    }

    /**
     * @param  array<int, string>  $pageContents
     */
    public function handle(?Pageable $page, array $pageContents, bool $showPageTitle, ?Layout $layout = null): PageContentRenderData
    {
        $translation = $page instanceof Model ? $this->loadedRelation($page, 'translation') : null;
        $image = $page instanceof Model ? ResolvePublicImageAction::run($page, $this->loadedRelation($page, 'image')) : null;
        $imageTranslations = $image instanceof Media && $image->relationLoaded('translations')
            ? $image->getRelation('translations')
            : null;
        $imageTranslation = $imageTranslations instanceof Collection
            ? $imageTranslations->firstWhere('language_id', data_get($translation, 'language_id'))
            : null;
        $imageAlt = data_get($imageTranslation, 'meta.alt');
        $content = data_get($translation, 'content');
        $title = data_get($translation, 'title');
        $heading = PageHeading::of($translation);
        // "Edit with blocks" and "Edit as HTML" leave what is stored as it is until the page is saved, so what is
        // stored says how to draw it.
        $content = self::storedBlocks($content) ?? $content;
        $contentStructure = match (true) {
            is_string($content) => ContentStructure::Html,
            is_array($content) => ContentStructure::Blocks,
            default => ResolvePageContentStructureAction::run($page) ?? ContentStructure::Html,
        };
        $blocks = is_array($content) ? $content : [];

        // A picture from a package's own library keeps its words on its own row.
        if ($image instanceof MediaContract && ! $image instanceof Media) {
            $imageAlt = $image->getCustomProperty('alt');
        }

        // An uploaded file or web address has no alt text of its own, and the title may not be drawn.
        if ($image instanceof ImageSourceData) {
            $imageAlt = $title;
        }

        $hasTitle = in_array('title', $pageContents, true) && $showPageTitle;

        return new PageContentRenderData(
            image: $image,
            imageAlt: is_string($imageAlt) && $imageAlt !== '' ? $imageAlt : null,
            content: is_string($content) ? $content : null,
            contentStructure: $contentStructure,
            hasContent: in_array('content', $pageContents, true) && (
                (is_string($content) && $content !== '')
                || $blocks !== []
            ),
            hasTitle: $hasTitle,
            title: $heading->words ?? (is_string($title) ? $title : null),
            blocks: $blocks,
            heroText: $hasTitle ? $this->heroText($page, $translation, $content, $layout) : null,
            parts: SplitPageBlocksAction::run($blocks),
            heading: $heading,
        );
    }

    /**
     * The page form's hero text, shown under the title when no hero widget on the layout is there
     * to show it.
     */
    private function heroText(?Pageable $page, mixed $translation, mixed $content, ?Layout $layout): ?string
    {
        $heroText = data_get($translation, 'meta.hero');

        if (! $page instanceof Model || ! is_string($heroText) || trim(strip_tags($heroText)) === '') {
            return null;
        }

        // The page form hides the hero text once the hero is removed.
        if (data_get($page->getAttribute('meta'), 'show_hero') === false) {
            return null;
        }

        if ($this->isInstallerLine($heroText, $translation)
            || (is_string($content) && trim(strip_tags($content)) === trim(strip_tags($heroText)))) {
            return null;
        }

        foreach ($layout->widgets ?? [] as $widgetKey) {
            if (str_contains((string) $widgetKey, 'hero')) {
                return null;
            }
        }

        return $heroText;
    }

    /**
     * The placeholder hero text the installers store, which nobody wrote, so it is never shown.
     *
     * Core gives every new home page one plain "Welcome to <site>" paragraph, in English for every
     * language. Guided setup later renames the site and title but keeps it, so the name in it
     * proves nothing: any such line that reads as a bare name counts. Longer copy, with sentence
     * punctuation or formatting, is an author's.
     */
    private function isInstallerLine(string $heroText, mixed $translation): bool
    {
        $plain = static fn (mixed $text): string => is_string($text)
            ? mb_strtolower(trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5)))
            : '';

        // Layout Builder's hero setup.
        if ($plain($heroText) === 'shape this page around your content, navigation, and publishing workflow.') {
            return true;
        }

        if (data_get($translation, 'meta.slug') !== '/'
            || preg_match('~\A\s*<p>\s*welcome to\s+([^<]+)</p>\s*\z~iu', $heroText, $matches) !== 1) {
            return false;
        }

        $name = $plain($matches[1]);
        $site = Frontend::site();

        // A site name with punctuation is still recognised while the title or site carries it.
        return preg_match('/[.!?,;:](\s|$)/u', $name) !== 1 || in_array($name, [
            $plain(data_get($translation, 'title')),
            $plain($site?->name),
            $plain($site instanceof Model ? data_get($this->loadedRelation($site, 'translation'), 'title') : null),
        ], true);
    }

    private function loadedRelation(Model $model, string $relation): mixed
    {
        if (! $model->relationLoaded($relation)) {
            return null;
        }

        return $model->getRelation($relation);
    }
}
