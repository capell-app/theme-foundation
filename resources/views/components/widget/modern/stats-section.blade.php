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
    $layout = $widget->getMeta('layout', 'horizontal');
    $responsiveGrid = '!flex snap-x [scrollbar-width:none] gap-4 !overflow-x-auto pb-3 md:!grid md:!overflow-visible md:pb-0 [&::-webkit-scrollbar]:hidden';
@endphp

<x-capell-theme-foundation::widget.wrapper
    class="capell-modern-stats-section widget-ap-stats-section"
    :$container
    :$containerKey
    :$containerWidth
    :index="$loop->index"
    :$widget
>
    <section class="px-6 py-12 md:px-12 md:py-16">
        @if ($widget->translation)
            <div class="mx-auto mb-12 max-w-2xl text-center">
                @if ($widget->translation->title)
                    <h2
                        class="mb-3 text-3xl font-bold tracking-tight text-[var(--widget-ink)] md:text-4xl"
                    >
                        {{ $widget->translation->title }}
                    </h2>
                @endif

                @if ($widget->translation->content)
                    <x-capell-theme-foundation::widget.intro
                        class="text-lg text-[var(--widget-ink-soft)]"
                        :content="$widget->translation->content"
                        :$widget
                    />
                @endif
            </div>
        @endif

        <div
            @class([
            'mx-auto',
            'grid max-w-md grid-cols-1 gap-6' => $layout === 'vertical',
            'max-w-5xl ' . $responsiveGrid . ' md:grid-cols-2 lg:grid-cols-4' => $layout !== 'vertical',
        ])
        >
            @foreach ($assetRenderDataItems as $assetRenderDataItem)
                @php
                    $assetRenderData = $assetRenderDataItem['renderData'];
                    $icon = (string) ($assetRenderData->icon ?? '');
                @endphp

                <div
                    class="min-w-full snap-start rounded-xl border border-[var(--foundation-border)] bg-[var(--foundation-card-bg)] p-6 text-center md:min-w-0 md:p-8"
                >
                    @if ($icon !== '')
                        <div
                            class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-lg bg-[var(--widget-blue-soft)] text-[var(--widget-blue)]"
                        >
                            @if (str_starts_with($icon, 'heroicon-'))
                                @svg($icon, 'h-6 w-6')
                            @else
                                <span class="text-3xl">{{ $icon }}</span>
                            @endif
                        </div>
                    @endif

                    @if ($assetRenderData->content)
                        <div
                            class="mb-1 text-3xl font-bold text-[var(--widget-green)] md:text-4xl"
                        >
                            <x-capell-theme-foundation::widget.item-text
                                :item="$assetRenderData"
                            />
                        </div>
                    @endif

                    @if ($assetRenderData->title)
                        <p class="text-sm font-medium text-[var(--foundation-muted-fg)]">{{ $assetRenderData->title }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
</x-capell-theme-foundation::widget.wrapper>
