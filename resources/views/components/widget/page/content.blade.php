{{-- @blaze-standard-compiler: class-backed views also render directly through Laravel. --}}
@php
    use Capell\Core\Contracts\Pageable;
    use Capell\Core\Enums\ContentStructure;
    use Capell\FoundationTheme\Actions\BuildPageContentRenderDataAction;
@endphp

@props([
    'container',
    'containerKey',
    'containerWidth' => null,
    'hasPrimaryHeading' => false,
    'headingTag' => $widget->getMeta('heading_tag'),
    'headingSize' => $widget->getMeta('heading_size', 'h1'),
    'layout' => null,
    'loop',
    'pageRecord' => null,
    'pageContents' => ['title', 'content'],
    'size' => $widget->getMeta('size', 'lg'),
    'site' => null,
    'theme' => null,
    'urlParams' => null,
    'widget',
    'widgetData',
])
@php
    $nextPage ??= null;
    $previousPage ??= null;
    $configuredPageContents = $widgetData['meta']['page_content'] ?? ($widget->getMeta('page_content') ?: null);
    $pageContents = is_array($configuredPageContents) ? $configuredPageContents : $pageContents;
    $pageContents = array_values(array_filter((array) $pageContents));
    $pageContents = $pageContents === [] ? ['title', 'content'] : $pageContents;
    $page = $pageRecord;
    $secondaryContainers = $theme?->secondary_containers ?? ['sidebar'];
    $pageContentRenderData = BuildPageContentRenderDataAction::run(
        page: $page instanceof Pageable ? $page : null,
        pageContents: $pageContents,
        showPageTitle: ! (empty($widgetData['meta']['show_page_title']) && $hasPrimaryHeading),
        layout: $layout instanceof \Capell\Core\Models\Layout ? $layout : \Capell\Frontend\Facades\Frontend::layout(),
    );

    $hasContent = $pageContentRenderData->hasContent;
    $hasTitle = $pageContentRenderData->hasTitle;
    $hasNeighborLinks = $previousPage instanceof Pageable || $nextPage instanceof Pageable;

    if (! $headingTag) {
        $headingTag = ($hasPrimaryHeading ? 'h2' : 'h1');
    }
@endphp
@if ($hasContent || $hasTitle || $hasNeighborLinks)
    <x-capell-theme-foundation::widget.wrapper
        :$container
        :$containerKey
        :$containerWidth
        :index="$loop->index"
        :$widget
        class="capell-page-content widget-page-content"
        container-class="capell-standard-page mx-auto max-w-4xl"
        tag="article"
    >
        @if (in_array('content', $pageContents, true))
            @if ($pageContentRenderData->contentStructure === ContentStructure::Blocks)
                @if ($hasTitle)
                    <{{ $headingTag }} class="text-{{ $headingSize }} mb-6">
                        {{ $pageContentRenderData->title }}
                    </{{ $headingTag }}>
                @endif

                @if ($pageContentRenderData->heroText !== null)
                    <x-capell::content
                        class="mb-6"
                        :content="$pageContentRenderData->heroText"
                        :page-record="$page"
                    />
                @endif

                {{-- A library image was never drawn on a blocks page, so only a chosen upload or link appears. --}}
                @if ($pageContentRenderData->image instanceof \Capell\Core\Data\ImageSourceData)
                    <x-capell::image-source
                        :image="$pageContentRenderData->image"
                        :alt="$pageContentRenderData->imageAlt"
                        class="mb-6 h-auto w-full"
                    />
                @endif

                <x-capell-layout-builder::layout-widgets
                    :widgets="$pageContentRenderData->blocks"
                    :$layout
                    :$containerKey
                    :$page
                />
            @else
                <x-capell::content
                    class="capell-standard-page-content prose-a:text-primary prose-p:leading-8"
                    :content="$pageContentRenderData->content"
                    :content-type="$pageContentRenderData->contentStructure"
                    :divider="$widget->getMeta('content_divider')"
                    :heading-size="$headingSize"
                    :heading-tag="$headingTag"
                    :$layout
                    :muted="in_array($containerKey, $secondaryContainers)"
                    :image="$pageContentRenderData->image"
                    :image-title="$pageContentRenderData->imageAlt"
                    :lead="$pageContentRenderData->heroText"
                    :page-record="$page"
                    :site="$site"
                    :text-align="$widget->getMeta('align')"
                    :theme="$theme"
                    :title="$hasTitle ? $pageContentRenderData->title : null"
                    :url-params="$urlParams"
                    width="content"
                />
            @endif
        @endif

        @if (! empty($widget->translation?->actions))
            <x-capell::actions
                class="mt-4"
                :actions="$widget->translation?->actions"
                button_color="primary"
            />
        @endif

        @if ($hasNeighborLinks)
            <div class="clear-both">
                <nav
                    class="neighbor-links mt-10 flex divide-y divide-[var(--foundation-border)] border-t border-[var(--foundation-border)] pt-6 md:divide-x md:divide-y-0"
                    aria-label="{{ __('capell-theme-foundation::generic.page_navigation') }}"
                >
                    @if ($previousPage)
                        <x-capell::page.neighbor-link
                            :neighbor-page="$previousPage"
                            neighbor="previous"
                        />
                    @endif

                    @if ($nextPage)
                        <x-capell::page.neighbor-link
                            :neighbor-page="$nextPage"
                            neighbor="next"
                            class="ms-auto"
                        />
                    @endif
                </nav>
            </div>
        @endif
    </x-capell-theme-foundation::widget.wrapper>
@endif
