{{-- @blaze-standard-compiler: class-backed views also render directly through Laravel. --}}
@props([
    'assetRenderDataItems',
    'columns' => $widget->getMeta('columns', 2),
    'displayMode' => $widget->getMeta('display_mode', 'grid'),
    'container',
    'containerKey',
    'containerWidth' => null,
    'loop',
    'widget',
])

@php
    $gridClasses = [
        1 => 'mx-auto max-w-2xl grid-cols-1',
        2 => 'grid-cols-1 md:grid-cols-2',
        3 => 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3',
    ];

    $gridClass = $gridClasses[(int) $columns] ?? $gridClasses[2];
    $responsiveGrid = '!flex snap-x [scrollbar-width:none] gap-4 !overflow-x-auto pb-3 md:!grid md:!overflow-visible md:pb-0 [&::-webkit-scrollbar]:hidden';
@endphp

<x-capell-theme-foundation::widget.wrapper
    class="capell-modern-testimonials widget-ap-testimonials"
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
                        class="mb-4 text-3xl font-bold tracking-tight text-[var(--widget-ink)] md:text-4xl"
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

        @if ($displayMode === 'carousel')
            <div
                class="layout-builder-testimonials-carousel relative mx-auto max-w-2xl"
            >
                <div class="relative overflow-hidden rounded-2xl">
                    <div
                        class="carousel-container flex transition-transform duration-300 ease-in-out"
                    >
                        @foreach ($assetRenderDataItems as $assetRenderDataItem)
                            @php
                                $assetRenderData = $assetRenderDataItem['renderData'];
                                $icon = $assetRenderData->icon;
                                $role = $assetRenderData->position;
                            @endphp

                            <div class="carousel-slide min-w-full">
                                <div
                                    class="h-full rounded-xl border border-[var(--foundation-border)] bg-[var(--foundation-card-bg)] p-8"
                                >
                                    <div
                                        aria-hidden="true"
                                        class="mb-4 font-serif text-5xl leading-none text-[var(--widget-quote-mark)]"
                                    >
                                        &ldquo;
                                    </div>

                                    @if ($assetRenderData->content)
                                        <blockquote class="mb-6">
                                            <div
                                                class="text-lg leading-relaxed text-[var(--foundation-body-fg)] italic"
                                            >
                                                <x-capell-theme-foundation::widget.item-text
                                                    :item="$assetRenderData"
                                                />
                                            </div>
                                        </blockquote>
                                    @endif

                                    <div
                                        class="flex items-center gap-4 border-t border-[var(--foundation-border)] pt-6"
                                    >
                                        @if ($icon)
                                            <div
                                                class="flex h-11 w-11 items-center justify-center rounded-lg bg-[var(--widget-blue-soft)] text-[var(--widget-blue)]"
                                            >
                                                @if (str_starts_with((string) $icon, 'heroicon-'))
                                                    @svg($icon, 'h-5 w-5')
                                                @else
                                                    <span class="text-3xl">
                                                        {{ $icon }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endif

                                        <div>
                                            @if ($assetRenderData->title)
                                                <p class="font-bold text-[var(--foundation-heading-fg)]">{{ $assetRenderData->title }}</p>
                                            @endif

                                            @if ($role)
                                                <p class="text-sm text-[var(--foundation-muted-fg)]">{{ $role }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if ($assetRenderDataItems->count() > 1)
                    <button
                        class="carousel-prev absolute top-1/2 start-0 -translate-x-12 rtl:translate-x-12 -translate-y-1/2 text-2xl text-[var(--widget-ink-soft)] hover:text-[var(--widget-ink)]"
                        data-carousel-direction="-1"
                    >
                        ←
                    </button>
                    <button
                        class="carousel-next absolute top-1/2 end-0 translate-x-12 rtl:-translate-x-12 -translate-y-1/2 text-2xl text-[var(--widget-ink-soft)] hover:text-[var(--widget-ink)]"
                        data-carousel-direction="1"
                    >
                        →
                    </button>

                    <div class="mt-6 flex justify-center gap-2">
                        @for ($dotIndex = 0; $dotIndex < $assetRenderDataItems->count(); $dotIndex++)
                            <button
                                class="carousel-dot {{ $dotIndex === 0 ? 'is-active' : '' }} h-2.5 w-2.5 rounded-full transition-all"
                                data-carousel-slide="{{ $dotIndex }}"
                            ></button>
                        @endfor
                    </div>
                @endif
            </div>
        @else
            <div class="{{ $responsiveGrid }} {{ $gridClass }}">
                @foreach ($assetRenderDataItems as $assetRenderDataItem)
                    @php
                        $assetRenderData = $assetRenderDataItem['renderData'];
                        $icon = $assetRenderData->icon;
                        $role = $assetRenderData->position;
                    @endphp

                    <div
                        class="min-w-full snap-start rounded-xl border border-[var(--foundation-border)] bg-[var(--foundation-card-bg)] p-6 md:min-w-0 md:p-8"
                    >
                        <div
                            aria-hidden="true"
                            class="mb-4 font-serif text-5xl leading-none text-[var(--widget-quote-mark)]"
                        >
                            &ldquo;
                        </div>

                        @if ($assetRenderData->content)
                            <blockquote class="mb-6">
                                <div
                                    class="text-lg leading-relaxed text-[var(--foundation-body-fg)] italic"
                                >
                                    <x-capell-theme-foundation::widget.item-text
                                        :item="$assetRenderData"
                                    />
                                </div>
                            </blockquote>
                        @endif

                        <div
                            class="flex items-center gap-4 border-t border-[var(--foundation-border)] pt-6"
                        >
                            @if ($icon)
                                <div
                                    class="flex h-11 w-11 items-center justify-center rounded-lg bg-[var(--widget-blue-soft)] text-[var(--widget-blue)]"
                                >
                                    @if (str_starts_with((string) $icon, 'heroicon-'))
                                        @svg($icon, 'h-5 w-5')
                                    @else
                                        <span class="text-3xl">
                                            {{ $icon }}
                                        </span>
                                    @endif
                                </div>
                            @endif

                            <div>
                                @if ($assetRenderData->title)
                                    <p class="font-bold text-[var(--foundation-heading-fg)]">{{ $assetRenderData->title }}</p>
                                @endif

                                @if ($role)
                                    <p class="text-sm text-[var(--foundation-muted-fg)]">{{ $role }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</x-capell-theme-foundation::widget.wrapper>
