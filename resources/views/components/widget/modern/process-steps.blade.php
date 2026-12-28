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
    class="capell-modern-process-steps widget-ap-process-steps"
    :$container
    :$containerKey
    :$containerWidth
    :index="$loop->index"
    :$widget
>
    <section class="px-6 py-11 md:px-12 md:py-14">
        @if ($widget->translation)
            <div class="mx-auto mb-8 max-w-2xl text-center md:mb-10">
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

        @if ($layout === 'horizontal')
            <div class="relative mx-auto max-w-5xl">
                <div
                    class="md:block absolute top-12 inset-x-0 hidden h-px bg-[var(--foundation-border)] capell-step-line"
                ></div>

                <div
                    class="{{ $responsiveGrid }} md:grid-cols-2 md:gap-6 lg:grid-cols-4"
                >
                    @foreach ($assetRenderDataItems as $assetRenderDataItem)
                        @php
                            $assetRenderData = $assetRenderDataItem['renderData'];
                            $icon = (string) ($assetRenderData->icon ?? ($loop->index + 1));
                        @endphp

                        <div
                            class="relative min-w-full snap-start rounded-lg border border-current/15 p-5 text-center md:min-w-0 md:border-0 md:p-0"
                        >
                            <div class="relative z-10 mx-auto mb-4 h-24 w-24">
                                <div
                                    class="flex h-24 w-24 items-center justify-center rounded-full border-2 border-[var(--foundation-border)] bg-[var(--foundation-card-bg)] text-[var(--widget-blue)] shadow-sm"
                                >
                                    @if (str_starts_with($icon, 'heroicon-'))
                                        @svg($icon, 'h-8 w-8')
                                    @else
                                        <span class="text-4xl">
                                            {{ $icon }}
                                        </span>
                                    @endif
                                </div>
                                <div
                                    class="absolute -top-1 -end-1 flex h-7 w-7 items-center justify-center rounded-full bg-stone-800 text-xs font-bold text-white"
                                >
                                    {{ $loop->index + 1 }}
                                </div>
                            </div>

                            @if ($assetRenderData->title)
                                <h3
                                    class="mb-1 text-base font-bold text-[var(--widget-ink)]"
                                >
                                    {{ $assetRenderData->title }}
                                </h3>
                            @endif

                            @if ($assetRenderData->content)
                                <div
                                    class="text-sm text-[var(--widget-ink-soft)]"
                                >
                                    <x-capell-theme-foundation::widget.item-text
                                        :item="$assetRenderData"
                                    />
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="mx-auto max-w-3xl space-y-8">
                @foreach ($assetRenderDataItems as $assetRenderDataItem)
                    @php
                        $assetRenderData = $assetRenderDataItem['renderData'];
                        $icon = (string) ($assetRenderData->icon ?? ($loop->index + 1));
                    @endphp

                    <div class="flex gap-6">
                        <div
                            class="relative flex h-16 w-16 flex-shrink-0 items-center justify-center rounded-full border-2 border-[var(--foundation-border)] bg-[var(--foundation-card-bg)] text-[var(--widget-blue)] shadow-sm"
                        >
                            @if (str_starts_with($icon, 'heroicon-'))
                                @svg($icon, 'h-6 w-6')
                            @else
                                <span class="text-2xl">{{ $icon }}</span>
                            @endif
                            <div
                                class="absolute -top-1 -end-1 flex h-6 w-6 items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white"
                            >
                                {{ $loop->index + 1 }}
                            </div>
                        </div>

                        <div class="flex-grow pt-2">
                            @if ($assetRenderData->title)
                                <h3
                                    class="mb-1 text-lg font-bold text-[var(--widget-ink)]"
                                >
                                    {{ $assetRenderData->title }}
                                </h3>
                            @endif

                            @if ($assetRenderData->content)
                                <div class="text-[var(--widget-ink-soft)]">
                                    <x-capell-theme-foundation::widget.item-text
                                        :item="$assetRenderData"
                                    />
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</x-capell-theme-foundation::widget.wrapper>
