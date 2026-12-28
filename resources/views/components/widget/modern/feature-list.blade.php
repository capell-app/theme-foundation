{{-- @blaze-standard-compiler: class-backed views also render directly through Laravel. --}}
@props([
    'assetRenderDataItems',
    'container',
    'containerKey',
    'containerWidth' => null,
    'loop',
    'widget',
])

@php
    // The page's own layout reaches this view under the same name, so the widget's choice is read here and not as a prop.
    $layout = $widget->getMeta('layout', 'grid');
    $responsiveGrid = '!flex snap-x [scrollbar-width:none] gap-4 !overflow-x-auto pb-3 md:!grid md:!overflow-visible md:pb-0 [&::-webkit-scrollbar]:hidden';
    $responsiveItem = 'min-w-full snap-start md:min-w-0';
@endphp

<x-capell-theme-foundation::widget.wrapper
    class="capell-modern-feature-list widget-ap-feature-list"
    :$container
    :$containerKey
    :$containerWidth
    :index="$loop->index"
    :$widget
>
    <section class="ap-showcase-feature-list capell-showcase">
        <div class="capell-showcase__inner">
            @if ($widget->translation)
                <div class="capell-showcase__section-head">
                    @if ($widget->translation->title)
                        <h2
                            class="ap-feature-list-headline capell-showcase__heading"
                        >
                            {{ $widget->translation->title }}
                        </h2>
                    @endif

                    @if ($widget->translation->content)
                        <x-capell-theme-foundation::widget.intro
                            class="ap-feature-list-description capell-showcase__copy"
                            :content="$widget->translation->content"
                            :$widget
                        />
                    @endif
                </div>
            @endif

            <div
                @class([
                'ap-feature-list' => $layout === 'vertical',
                'ap-feature-grid ' . $responsiveGrid => $layout !== 'vertical',
            ])
            >
                @foreach ($assetRenderDataItems as $assetRenderDataItem)
                    @php
                        $assetRenderData = $assetRenderDataItem['renderData'];
                        $icon = (string) ($assetRenderData->icon ?? '');
                    @endphp

                    <article
                        @class([
                        'ap-feature-item layout-builder-card',
                        $responsiveItem => $layout !== 'vertical',
                    ])
                    >
                        @if ($icon !== '')
                            <span class="ap-feature-item__icon">
                                @if (str_starts_with($icon, 'heroicon-'))
                                    @svg($icon, 'h-5 w-5')
                                @else
                                    {{ $icon }}
                                @endif
                            </span>
                        @endif

                        @if ($assetRenderData->title)
                            <h3 class="ap-feature-title ap-feature-item__title">
                                {{ $assetRenderData->title }}
                            </h3>
                        @endif

                        @if ($assetRenderData->content)
                            <div
                                class="ap-feature-description ap-feature-item__description"
                            >
                                <x-capell-theme-foundation::widget.item-text
                                    :item="$assetRenderData"
                                />
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>
</x-capell-theme-foundation::widget.wrapper>
