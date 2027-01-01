{{-- @blaze-standard-compiler: class-backed views also render directly through Laravel. --}}
@php
    use Capell\Core\Actions\ResolveRenderableComponentAction;
    use Capell\Core\Enums\AssetComponentEnum;
    use Capell\Core\Enums\RenderableTypeEnum;
    use Capell\Core\Facades\CapellCore;
    use Capell\Core\Support\Content\PageHeading;
    use Capell\Core\Support\Security\PublicHtmlSanitizer;
    use Capell\FoundationTheme\Actions\BuildArticleListItemsAction;
    use Capell\FoundationTheme\Actions\ResolveListedTextAction;
    use Capell\Frontend\Facades\Frontend;
    use Capell\LayoutBuilder\Actions\ResolvePageContentStructureAction;

    $language = Frontend::language();
    $page = Frontend::page();
    $theme = Frontend::theme();
@endphp

@props([
    'assets' => collect(),
    'columns' => $container['meta']['override_columns'] ?? $widget->getMeta('columns', 3),
    'componentItem' => $widget->getMeta('component_item', AssetComponentEnum::Card->value),
    'container',
    'containerKey',
    'containerWidth' => null,
    'index',
    'loop',
    'showPageContent' => $widgetData['meta']['show_page_content'] ?? false,
    'showPageTitle' => $widgetData['meta']['show_page_title'] ?? false,
    'size' => $widget->getMeta('size', $containerKey === 'sidebar' ? 'sm' : null),
    'spacing' => $widget->getMeta('spacing', $containerKey === 'sidebar' ? 'md' : 'lg'),
    'widget',
    'withChildCount' => (bool) $widget->getMeta('with_child_count'),
    'withDate' => (bool) $widget->getMeta('with_date'),
    'withImage' => (bool) $widget->getMeta('with_image'),
    'withParent' => (bool) $widget->getMeta('with_parent'),
    'withSummary' => (bool) $widget->getMeta('with_summary'),
])
@php
    $pages ??= $assets
        ->map(fn (object $widgetAsset): ?object => method_exists($widgetAsset, 'getRelations') ? ($widgetAsset->getRelations()['asset'] ?? null) : null)
        ->filter()
        ->values();
    $isArticleListWidget = in_array($widget->designKey(), ['latest-articles', 'popular-articles'], true);
    $isArticlePod = $isArticleListWidget && $containerKey === 'sidebar' && $pages->isNotEmpty();
    $articleItems = $isArticleListWidget
        ? BuildArticleListItemsAction::run($pages, withImage: $withImage, withDate: $withDate, withSummary: $withSummary)
        : collect();
    $currentPageRelations = method_exists($page, 'getRelations') ? $page->getRelations() : [];
    $currentPageTranslation = $currentPageRelations['translation'] ?? null;

    if ($componentItem === 'capell::list.item') {
        $componentItem = AssetComponentEnum::Card->value;
    }

    $componentItem = ResolveRenderableComponentAction::run(RenderableTypeEnum::Asset, $componentItem);
@endphp

<div class="capell-asset-pages contents">
    @if ($pages->isNotEmpty() || ! config('capell-layout-builder.widget.skip_render_empty', true))
        <x-capell-theme-foundation::widget.wrapper
            :class="$isArticlePod ? 'widget-article-pod' : 'widget-pages'"
            :container-class="$isArticlePod ? '' : 'space-y-4'"
            :$container
            :$containerKey
            :$containerWidth
            :index="$loop->index"
            :$widget
        >
            @php
                $showTitle = $widget->getMeta("container_options.{$containerKey}.hide_title") !== true
                    && ($widget->translation?->title || ($showPageTitle && $currentPageTranslation?->title));
                $showContent = $widget->getMeta("container_options.{$containerKey}.hide_content") !== true
                    && ($widget->translation?->content || ($showPageContent && $currentPageTranslation?->content));
            @endphp

            @if ($showTitle || $showContent)
                <x-capell::content
                    class="widget-content"
                    :compact="true"
                    :content="$showContent ? ($widget->translation?->content ?: ($showPageContent ? $currentPageTranslation?->content : null)) : null"
                    :content-type="$widget->translation?->content ? $widget->blueprint->content_structure : ($showPageContent ? ResolvePageContentStructureAction::run($page) : null)"
                    :block-media-owner="$widget->translation?->content ? $widget : $page"
                    :divider="$widget->getMeta('content_divider')"
                    :muted="in_array($containerKey, $theme->secondary_containers)"
                    :text-align="$widget->getMeta('align')"
                    :title="$showTitle ? ($widget->translation?->title ?: ($showPageTitle ? $currentPageTranslation?->title : null)) : null"
                    :heading="$showPageTitle && ! $widget->translation?->title ? PageHeading::ofTitle($currentPageTranslation)->ifFormatted() : null"
                    :heading-style="$widget->getMeta('heading_style')"
                    :heading-tag="$showPageTitle ? 'h1' : $widget->getMeta('heading_tag', 'h2')"
                />
            @endif

            @if (! $pages || $pages->isEmpty())
                <x-capell::no-results>
                    {!! resolve(PublicHtmlSanitizer::class)->sanitize((string) ($widget->translation?->getMeta('no_results') ?: __('capell-layout-builder::generic.no_pages_found'))) !!}
                </x-capell::no-results>
            @elseif ($isArticlePod)
                <x-capell-theme-foundation::widget.asset.article-pod
                    :items="$articleItems"
                    :label="$widget->translation?->title ?: __('capell-theme-foundation::generic.latest_articles')"
                    :list-id="'article-pod-' . $widget->key . '-' . $loop->index"
                />
            @else
                <div
                    @class([
                    'grid',
                    ...($isArticleListWidget && $columns <= 1
                    ? [
                        'divide-y divide-[var(--foundation-border)]',
                    ]
                    : ($containerKey === 'sidebar' && (! $columns && $columns !== 0)
                    ? [
                        'divide-y divide-[var(--foundation-border)] [&>*:not(:first-child)]:pt-4 [&>*:not(:last-child)]:pb-4',
                    ]
                    : [
                        '[&>*:not(:first-child)]:pt-2 [&>*:not(:last-child)]:pb-2' => $spacing === 'sm' && (! $columns && $columns !== 0),
                        '[&>*:not(:first-child)]:pt-4 [&>*:not(:last-child)]:pb-4' => $spacing === 'lg' && (! $columns && $columns !== 0),
                        '[&>*:not(:first-child)]:pt-6 [&>*:not(:last-child)]:pb-6' => $spacing === 'md' && (! $columns && $columns !== 0),
                        'gap-2 @lg:gap-x-4 @lg:gap-y-4' => $spacing === 'sm' && $columns,
                        'gap-6 @lg:gap-x-8 @lg:gap-y-8' => $spacing === 'md' && $columns,
                        'gap-8 @lg:gap-x-10 @lg:gap-y-10' => $spacing === 'lg' && $columns,
                        '@3xl:grid-cols-2' => $columns > 1 && count($pages) >= 2,
                        '@8xl:grid-cols-3' => $columns > 2 && count($pages) >= 3,
                    ])),
                ])
                >
                    @if ($isArticleListWidget)
                        @foreach ($articleItems as $articleItem)
                            <article
                                @class([
                                'latest-articles-page-item group/latest grid min-w-0 content-start gap-3',
                                // Cards beside each other are spaced by the grid gap: padding that only the first
                                // card drops would push the others down.
                                'py-4 first:pt-0 last:pb-0 @3xl:py-5' => $columns <= 1,
                            ])
                            >
                                @if ($articleItem->image)
                                    <x-capell-block-library::picture-link
                                        :url="$articleItem->url"
                                        navigate
                                        class="aspect-[16/8] min-w-0 overflow-hidden rounded-md bg-[var(--foundation-muted-bg)]"
                                    >
                                        <x-capell::image-source
                                            :image="$articleItem->image"
                                            loading="lazy"
                                            :alt="$articleItem->title"
                                            :width="320"
                                            :height="240"
                                            sizes="(min-width: 1024px) 18rem, 92vw"
                                            class="h-full w-full object-cover object-center transition duration-500 group-hover/latest:scale-[1.04]"
                                        />
                                    </x-capell-block-library::picture-link>
                                @endif

                                <div class="flex min-w-0 flex-col gap-2">
                                    <a
                                        href="{{ $articleItem->url }}"
                                        title="{{ $articleItem->title }}"
                                        class="hover:text-[var(--foundation-accent)] focus:text-[var(--foundation-accent)] line-clamp-3 text-[0.95rem] leading-snug font-semibold text-[var(--widget-ink)] no-underline transition after:!hidden after:!content-none"
                                        @wireNavigate
                                    >
                                        {{ $articleItem->title }}
                                    </a>

                                    @if ($articleItem->summary)
                                        <p
                                            class="line-clamp-2 text-sm leading-6 text-[var(--widget-ink-soft)]"
                                        >
                                            {{ $articleItem->summary }}
                                        </p>
                                    @endif

                                    @if ($articleItem->publishedAt)
                                        <time
                                            class="pt-1 text-xs text-[var(--widget-ink-soft)]"
                                            datetime="{{ $articleItem->publishedAt->toW3cString() }}"
                                        >
                                            {{ \Capell\Core\Support\Dates\DisplayDate::write($articleItem->publishedAt, config()->string('capell-frontend.date_format')) }}
                                        </time>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    @else
                        @foreach ($pages as $item)
                            @php
                                $itemRelations = method_exists($item, 'getRelations') ? $item->getRelations() : [];
                                $itemImage = $withImage ? ($itemRelations['image'] ?? null) : null;
                                $itemPageUrl = $itemRelations['pageUrl'] ?? null;
                                $itemParent = $withParent ? ($itemRelations['parent'] ?? null) : null;
                                $itemTranslation = $itemRelations['translation'] ?? null;
                                $itemSummary = $withSummary ? ResolveListedTextAction::run($item, $itemTranslation)?->summary : null;
                            @endphp

                            <x-dynamic-component
                                :component="$componentItem"
                                :class="$widget->key . '-page-item'"
                                :$container
                                :$containerKey
                                :count="$withChildCount ? $item->children_count : null"
                                :icon="(bool) $widget->getMeta('icon')"
                                :image="$itemImage"
                                :$loop
                                :parent="$itemParent"
                                :publish-date="$withDate ? $item->getPublishDate() : null"
                                :$size
                                :summary="$itemSummary"
                                :title="$itemTranslation?->title"
                                :url="$itemPageUrl?->full_url"
                                :$withSummary
                            />
                        @endforeach
                    @endif
                </div>

                @if (method_exists($pages, 'total'))
                    <x-capell::pagination :results="$pages" />
                @endif
            @endif
        </x-capell-theme-foundation::widget.wrapper>
    @endif
</div>
