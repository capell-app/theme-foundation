<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions;

use Capell\Core\Actions\ResolveImageSourceDataAction;
use Capell\Core\Contracts\Media\MediaContract;
use Capell\Core\Data\ImageSourceData;
use Capell\FoundationTheme\Data\ArticleListItemData;
use Capell\Frontend\Support\View\PublicModelMeta;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

/**
 * Reads loaded relations only, so the article list view never queries.
 *
 * @method static Collection<int, ArticleListItemData> run(iterable<array-key, mixed> $articles, bool $withImage, bool $withDate, bool $withSummary)
 */
final class BuildArticleListItemsAction
{
    use AsFake;
    use AsObject;

    /**
     * @param  iterable<array-key, mixed>  $articles
     * @return Collection<int, ArticleListItemData>
     */
    public function handle(iterable $articles, bool $withImage, bool $withDate, bool $withSummary): Collection
    {
        return collect([...$articles])
            ->filter(fn (mixed $article): bool => $article instanceof Model)
            ->values()
            ->map(function (Model $article) use ($withImage, $withDate, $withSummary): ArticleListItemData {
                $translation = $this->loaded($article, 'translation');
                $listedText = $withSummary ? ResolveListedTextAction::run($article, $translation) : null;
                $summary = is_object($listedText) ? trim((string) ($listedText->summary ?? '')) : '';
                $publishedAt = $withDate && method_exists($article, 'getPublishDate') ? $article->getPublishDate() : null;

                return new ArticleListItemData(
                    title: trim((string) ($translation->title ?? '')),
                    url: $this->loaded($article, 'pageUrl')->full_url ?? null,
                    summary: $summary !== '' ? $summary : null,
                    publishedAt: $publishedAt instanceof CarbonInterface ? $publishedAt : null,
                    image: $withImage ? $this->image($article) : null,
                );
            });
    }

    /**
     * An article saved without choosing a picture still stores an image source with nothing in it,
     * so only a source that resolves to a picture counts.
     */
    private function image(Model $article): ?ImageSourceData
    {
        $source = $this->loaded($article, 'image') ?? PublicModelMeta::get($article, 'image_source');
        $image = $source instanceof ImageSourceData
            ? $source
            : ResolveImageSourceDataAction::run($source, $source instanceof MediaContract ? $source : null);

        return $image?->isRenderable() === true ? $image : null;
    }

    private function loaded(Model $article, string $relation): ?object
    {
        $related = $article->relationLoaded($relation) ? $article->getRelation($relation) : null;

        return is_object($related) ? $related : null;
    }
}
