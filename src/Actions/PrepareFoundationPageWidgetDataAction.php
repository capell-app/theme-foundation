<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions;

use Capell\Core\Contracts\Pageable;
use Capell\Core\Enums\PageOrderEnum;
use Capell\Core\Models\Language;
use Capell\Core\Models\Layout;
use Capell\Core\Models\Page;
use Capell\Core\Models\Site;
use Capell\FoundationTheme\Data\ResultsListingData;
use Capell\FoundationTheme\Support\ResultsSectionContributor;
use Capell\Frontend\Data\PageListingRequestData;
use Capell\Frontend\Support\Loader\PageLoader;
use Capell\LayoutBuilder\Enums\WidgetComponentEnum;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\CapellLayoutManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;
use RuntimeException;

final class PrepareFoundationPageWidgetDataAction
{
    use AsFake;
    use AsObject;

    public function __construct(
        private readonly Request $request,
        private readonly ResultsSectionContributor $resultsSectionContributor,
    ) {}

    /** A widget can stand in several places on one page, with other pages chosen in each. */
    public static function frontendDataKey(Widget $widget): string
    {
        $chosen = self::listsChosenPages($widget) ? '.' . implode('-', self::chosenIds($widget, self::listedModel($widget))) : '';

        return 'foundation.widget.pages.' . self::widgetKey($widget) . $chosen;
    }

    /** @param callable(string, mixed): mixed $setFrontendData */
    public function handle(Site $site, Language $language, Layout $layout, Model&Pageable $page, callable $setFrontendData): void
    {
        $widgets = CapellLayoutManager::getContainerWidgets()
            ->flatten(2)
            ->filter(static fn (mixed $widget): bool => $widget instanceof Widget)
            ->unique(static fn (Widget $widget): string => self::frontendDataKey($widget));

        foreach ($widgets as $widget) {
            $results = $page instanceof Page ? $this->resultsSectionContributor->contribute($widget, $layout, $site, $language, $page) : null;

            if ($results instanceof ResultsListingData) {
                $setFrontendData('foundation.results-listing.' . self::widgetKey($widget), $results);
            }

            // An owner can give any widget this look, whatever its key.
            $component = $widget->getMetaComponent();
            $pages = match (true) {
                $widget->designKey() === 'children', $component === WidgetComponentEnum::PageChildren->value => $this->children($widget, $site, $language, $page),
                $widget->designKey() === 'latest-pages', $component === WidgetComponentEnum::PageLatest->value => $this->latest($widget, $site, $language, $page),
                $widget->designKey() === 'siblings', $component === WidgetComponentEnum::PageSiblings->value => $this->siblings($widget, $site, $language, $page),
                self::listsChosenPages($widget) => $this->chosen($widget, $site, $language, $page),
                default => null,
            };

            if ($pages !== null) {
                $setFrontendData(self::frontendDataKey($widget), $pages);
            }
        }
    }

    /** @return Collection<int, covariant mixed> */
    public function siblings(Widget $widget, Site $site, Language $language, Model&Pageable $page): Collection
    {
        if ($page->getAttribute('parent_id') === null || self::isHidden($page)) {
            return collect();
        }

        return PageLoader::list(new PageListingRequestData(
            language: $language,
            site: $site,
            page: $page,
            type: 'siblings',
            ordering: PageOrderEnum::Alphabetical,
            withChildrenCount: (bool) $widget->getMeta('with_children_count', false),
            withImage: (bool) $widget->getMeta('with_image', false),
            withParent: (bool) $widget->getMeta('with_parent', false),
            withDate: (bool) $widget->getMeta('with_date', false),
            useCache: false,
            modifyQuery: static function (Builder $query) use ($page): void {
                $query->whereKeyNot($page->getKey());
            },
        ));
    }

    /**
     * The pages somebody added to the widget, in the order they were put in unless the widget asks for another.
     *
     * @param  list<int|string>|null  $ids
     * @return Collection<int, covariant mixed>|LengthAwarePaginator<int, covariant mixed>
     */
    public function chosen(Widget $widget, Site $site, Language $language, (Model&Pageable)|null $page, ?array $ids = null): Collection|LengthAwarePaginator
    {
        $model = self::listedModel($widget);
        $ids ??= self::chosenIds($widget, $model);

        if ($ids === []) {
            return collect();
        }

        $pagination = (bool) $widget->getMeta('pagination', false);
        $limit = $widget->getMeta('limit') ?? config('capell-frontend.pagination_limit', 12);
        $order = $widget->getMeta('order');
        $order = is_string($order) ? PageOrderEnum::tryFrom($order) : null;
        $pageGroup = $widget->getMeta('page_group');

        $pages = PageLoader::list(new PageListingRequestData(
            language: $language,
            site: $site,
            page: $page,
            limit: is_numeric($limit) ? (int) $limit : 12,
            paginationPage: $pagination ? max(1, $this->request->integer('pages-card', $this->request->integer('page', 1))) : null,
            ordering: $order,
            pageGroup: is_string($pageGroup) ? $pageGroup : null,
            withChildrenCount: (bool) $widget->getMeta('with_children_count', false),
            withImage: (bool) $widget->getMeta('with_image', false),
            withPagination: $pagination,
            withParent: (bool) $widget->getMeta('with_parent', false),
            withDate: (bool) $widget->getMeta('with_date', false),
            paginationKey: 'pages-card',
            morphModel: $model,
            useCache: false,
            modifyQuery: static function (Builder $query) use ($ids): void {
                $query->whereIn($query->getModel()->getQualifiedKeyName(), $ids);
            },
        ));

        return $order === null && $pages instanceof Collection
            ? $pages->sortBy(static fn (mixed $listed): int => $listed instanceof Model ? (int) array_search($listed->getKey(), $ids, false) : 0)->values()
            : $pages;
    }

    private static function listsChosenPages(Widget $widget): bool
    {
        return $widget->getMetaComponent() === WidgetComponentEnum::Pages->value;
    }

    /** @return class-string<Pageable<Model>>|null */
    private static function listedModel(Widget $widget): ?string
    {
        $alias = $widget->getMeta('page_model');
        $model = is_string($alias) ? Relation::getMorphedModel($alias) : null;

        return is_string($model) && is_a($model, Pageable::class, true) ? $model : null;
    }

    /**
     * @param  class-string<Pageable<Model>>|null  $model
     * @return list<int|string>
     */
    private static function chosenIds(Widget $widget, ?string $model): array
    {
        $type = new ($model ?? Page::class)()->getMorphClass();
        $ids = [];

        foreach ($widget->relationLoaded('assets') ? $widget->assets : [] as $item) {
            // Other kinds of items are numbered separately, so a matching number is another record.
            if ($item->asset_type === $type && (is_int($item->asset_id) || is_string($item->asset_id))) {
                $ids[] = $item->asset_id;
            }
        }

        return $ids;
    }

    private static function isHidden(Model $page): bool
    {
        return data_get($page->getRelationValue('blueprint'), 'meta.hidden') === true;
    }

    private static function widgetKey(Widget $widget): int|string
    {
        $key = $widget->getKey();
        throw_unless(is_int($key) || is_string($key), RuntimeException::class, 'Widget must have a scalar key.');

        return $key;
    }

    /** @return Collection<int, covariant mixed> */
    private function children(Widget $widget, Site $site, Language $language, Model&Pageable $page): Collection
    {
        if (! $page->hasPageHierarchy() || self::isHidden($page)) {
            return collect();
        }

        return PageLoader::list(new PageListingRequestData(
            language: $language,
            site: $site,
            page: $page,
            type: 'children',
            ordering: PageOrderEnum::Alphabetical,
            withChildrenCount: (bool) $widget->getMeta('with_children_count', false),
            withImage: (bool) $widget->getMeta('with_image', false),
            withParent: (bool) $widget->getMeta('with_parent', false),
            withDate: (bool) $widget->getMeta('with_date', false),
            useCache: false,
        ));
    }

    private function latest(Widget $widget, Site $site, Language $language, Model&Pageable $page): mixed
    {
        $pagination = (bool) $widget->getMeta('pagination', false);
        $limit = $widget->getMeta('limit');
        $configuredLimit = config('capell-frontend.pagination_limit', 12);
        $limit = is_numeric($limit) ? (int) $limit : (is_numeric($configuredLimit) ? (int) $configuredLimit : 12);
        $pageGroup = $widget->getMeta('page_group');

        return PageLoader::list(new PageListingRequestData(
            language: $language,
            site: $site,
            page: $page,
            limit: $limit,
            paginationPage: $pagination ? max(1, $this->request->integer('latest-pages', $this->request->integer('page', 1))) : null,
            ordering: PageOrderEnum::Latest,
            pageGroup: is_string($pageGroup) ? $pageGroup : null,
            withChildrenCount: (bool) $widget->getMeta('with_children_count', false),
            withImage: (bool) $widget->getMeta('with_image', false),
            withPagination: $pagination,
            withParent: (bool) $widget->getMeta('with_parent', false),
            withDate: (bool) $widget->getMeta('with_date', false),
            paginationKey: 'latest-pages',
            morphModel: self::listedModel($widget),
            useCache: false,
            modifyQuery: static function (Builder $query) use ($page): void {
                // Pages and articles are numbered separately, so a matching number is another record.
                if ($query->getModel()->getTable() === $page->getTable()) {
                    $query->whereKeyNot($page->getKey());
                }
            },
        ));
    }
}
