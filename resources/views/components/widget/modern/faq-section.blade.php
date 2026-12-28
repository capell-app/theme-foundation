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
    $categories = $assetRenderDataItems
        ->map(fn (array $assetRenderDataItem): mixed => $assetRenderDataItem['renderData']->meta['category'] ?? null)
        ->filter(fn (mixed $category): bool => is_string($category) && $category !== '')
        ->filter()
        ->unique()
        ->values()
        ->toArray();

    $hasCategories = count($categories) > 0;
@endphp

<x-capell-theme-foundation::widget.wrapper
    class="capell-modern-faq-section widget-ap-faq-section"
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
                        class="text-3xl font-bold tracking-tight text-[var(--widget-ink)] md:text-4xl"
                    >
                        {{ $widget->translation->title }}
                    </h2>
                @endif

                @if ($widget->translation->content)
                    <x-capell-theme-foundation::widget.intro
                        class="mt-3 text-lg text-[var(--widget-ink-soft)]"
                        :content="$widget->translation->content"
                        :$widget
                    />
                @endif
            </div>
        @endif

        @if ($hasCategories)
            <div
                class="mx-auto mb-8 flex max-w-3xl flex-wrap justify-center gap-2"
            >
                <button
                    type="button"
                    class="faq-category-tab rounded-full px-4 py-2 text-sm font-semibold transition-all"
                    aria-pressed="true"
                    data-category="all"
                    data-faq-category-tab
                >
                    All
                </button>

                @foreach ($categories as $category)
                    <button
                        type="button"
                        class="faq-category-tab rounded-full px-4 py-2 text-sm font-semibold transition-all"
                        aria-pressed="false"
                        data-category="{{ $category }}"
                        data-faq-category-tab
                    >
                        {{ $category }}
                    </button>
                @endforeach
            </div>
        @endif

        <div class="faq-container mx-auto max-w-3xl space-y-3">
            @foreach ($assetRenderDataItems as $assetRenderDataItem)
                @php
                    $assetRenderData = $assetRenderDataItem['renderData'];
                    $category = $assetRenderData->meta['category'] ?? 'uncategorized';
                @endphp

                <details
                    class="faq-item group rounded-xl border border-[var(--foundation-border)] bg-[var(--foundation-card-bg)]"
                    data-category="{{ $category }}"
                >
                    <summary
                        class="flex cursor-pointer items-center justify-between p-5 text-base font-semibold text-[var(--foundation-heading-fg)] select-none"
                    >
                        <span> {{ $assetRenderData->title }} </span>
                        <span
                            class="ms-4 flex-shrink-0 text-xl text-[var(--foundation-muted-fg)] transition-transform group-open:rotate-45"
                        >
                            +
                        </span>
                    </summary>

                    @if ($assetRenderData->content)
                        <div
                            class="border-t border-[var(--foundation-border)] px-5 pt-4 pb-5 leading-relaxed text-[var(--foundation-body-fg)]"
                        >
                            <x-capell-theme-foundation::widget.item-text
                                :item="$assetRenderData"
                            />
                        </div>
                    @endif
                </details>
            @endforeach
        </div>
    </section>
</x-capell-theme-foundation::widget.wrapper>
