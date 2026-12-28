{{-- @blaze-standard-compiler: class-backed views also render directly through Laravel. --}}
@props([
    'assetRenderDataItems',
    'currency' => $widget->getMeta('currency', '$'),
    'billingOptions' => $widget->getMeta('billing_options', 'monthly'),
    'container',
    'containerKey',
    'containerWidth' => null,
    'loop',
    'widget',
])

<x-capell-theme-foundation::widget.wrapper
    class="capell-modern-pricing-table widget-ap-pricing-table"
    :$container
    :$containerKey
    :$containerWidth
    :index="$loop->index"
    :$widget
>
    <section class="px-6 py-12 md:px-12 md:py-16">
        @if ($widget->translation)
            {{-- prettier-ignore --}}
            <div class="mx-auto mb-12 max-w-2xl text-center">
                @if ($widget->translation->title)
                    <h2 class="text-3xl font-bold tracking-tight text-[var(--widget-ink)] md:text-4xl">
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

        @if ($billingOptions === 'both')
            <div class="mb-12 flex items-center justify-center gap-4">
                <span class="text-[var(--widget-ink)]">
                    {{ __('capell-theme-foundation::generic.pricing_monthly') }}
                </span>
                <button
                    class="billing-toggle-button relative h-8 w-14 rounded-full bg-[var(--widget-ink)] transition-colors"
                    data-billing-toggle
                >
                    <div
                        class="billing-toggle-dot absolute top-1 start-1 h-6 w-6 rounded-full bg-[var(--widget-paper)] transition-all"
                    ></div>
                </button>
                <span class="text-[var(--widget-ink)]">
                    {{ __('capell-theme-foundation::generic.pricing_annual') }}
                </span>
            </div>
        @endif

        <div
            class="pricing-grid mx-auto grid max-w-5xl grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3"
            data-billing="{{ $billingOptions === 'both' ? 'monthly' : $billingOptions }}"
            data-period-monthly="{{ __('capell-theme-foundation::generic.pricing_per_month') }}"
            data-period-annual="{{ __('capell-theme-foundation::generic.pricing_per_year') }}"
        >
            @foreach ($assetRenderDataItems as $assetRenderDataItem)
                @php
                    $assetRenderData = $assetRenderDataItem['renderData'];
                    $asset = $assetRenderData->asset;
                    $price = $asset?->getMeta('price');
                    $priceAnnual = $asset?->getMeta('price_annual', $price) ?? $price;
                    $featured = (bool) ($asset?->getMeta('featured', false) ?? false);
                    $ctaLabel = $asset?->getMeta('cta_label') ?: __('capell-theme-foundation::generic.pricing_button');
                    // Author-supplied. Blade escaping does not neutralise a `javascript:`
                    // scheme in href context, so the URL is passed through
                    // PublicUrlSanitizer, which rejects anything outside the allowed
                    // schemes; a plan without a safe URL renders no button.
                    $ctaUrl = \Capell\Core\Support\Security\PublicUrlSanitizer::sanitize(
                        $assetRenderData->meta['cta_url'] ?? null,
                    );
                    $features = $asset?->getMeta('features', []) ?? [];
                @endphp

                @if ($featured)
                    <div
                        class="pricing-plan pricing-plan--featured relative rounded-xl bg-stone-900 p-8 text-white shadow-xl md:-my-4"
                        data-price-monthly="{{ $price }}"
                        data-price-annual="{{ $priceAnnual }}"
                    >
                        <div class="absolute inset-x-0 -top-3 mx-auto w-fit">
                            <span
                                class="rounded-full bg-amber-400 px-4 py-1 text-xs font-bold text-amber-900"
                            >
                                {{ __('capell-theme-foundation::generic.pricing_featured_badge') }}
                            </span>
                        </div>

                        @if ($assetRenderData->title)
                            <h3
                                class="mb-1 text-2xl font-bold tracking-tight text-white"
                            >
                                {{ $assetRenderData->title }}
                            </h3>
                        @endif

                        @if ($assetRenderData->content)
                            <div class="mb-6 text-sm text-stone-400">
                                <x-capell-theme-foundation::widget.item-text
                                    :item="$assetRenderData"
                                />
                            </div>
                        @endif

                        @if (filled($price))
                            <div class="price-container mb-6">
                                <span
                                    class="plan-price text-4xl font-bold text-white"
                                >
                                    {{ $price !== 'Custom' ? $currency : '' }}{{ $price }}
                                </span>
                                @if ($price !== 'Custom')
                                    <span class="billing-period text-stone-400">
                                        {{ __('capell-theme-foundation::generic.pricing_per_month') }}
                                    </span>
                                @endif
                            </div>
                        @endif

                        @if (count($features) > 0)
                            <ul class="mb-8 space-y-3">
                                @foreach ($features as $feature)
                                    <li
                                        class="flex items-center gap-2 text-stone-200"
                                    >
                                        <span
                                            class="font-bold text-emerald-400"
                                        >
                                            ✓
                                        </span>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($ctaUrl)
                            <a
                                href="{{ $ctaUrl }}"
                                class="widget widget-price-button block w-full rounded-lg bg-white px-6 py-3 text-center font-semibold text-stone-900 transition-opacity hover:opacity-90"
                            >
                                {{ $ctaLabel }}
                            </a>
                        @endif
                    </div>
                @else
                    <div
                        class="pricing-plan relative rounded-xl border border-[var(--foundation-border)] bg-[var(--foundation-card-bg)] p-8"
                        data-price-monthly="{{ $price }}"
                        data-price-annual="{{ $priceAnnual }}"
                    >
                        @if ($assetRenderData->title)
                            <h3
                                class="mb-1 text-2xl font-bold tracking-tight text-[var(--foundation-heading-fg)]"
                            >
                                {{ $assetRenderData->title }}
                            </h3>
                        @endif

                        @if ($assetRenderData->content)
                            <div
                                class="mb-6 text-sm text-[var(--foundation-muted-fg)]"
                            >
                                <x-capell-theme-foundation::widget.item-text
                                    :item="$assetRenderData"
                                />
                            </div>
                        @endif

                        @if (filled($price))
                            <div class="price-container mb-6">
                                <span
                                    class="plan-price text-4xl font-bold text-[var(--foundation-heading-fg)]"
                                >
                                    {{ $price !== 'Custom' ? $currency : '' }}{{ $price }}
                                </span>
                                @if ($price !== 'Custom')
                                    <span
                                        class="billing-period text-[var(--foundation-muted-fg)]"
                                    >
                                        {{ __('capell-theme-foundation::generic.pricing_per_month') }}
                                    </span>
                                @endif
                            </div>
                        @endif

                        @if (count($features) > 0)
                            <ul class="mb-8 space-y-3">
                                @foreach ($features as $feature)
                                    <li
                                        class="flex items-center gap-2 text-[var(--foundation-body-fg)]"
                                    >
                                        <span
                                            class="font-bold text-[var(--widget-green)]"
                                        >
                                            ✓
                                        </span>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($ctaUrl)
                            <a
                                href="{{ $ctaUrl }}"
                                class="block w-full rounded-lg border border-[var(--widget-card-control)] bg-[var(--foundation-card-bg)] px-6 py-3 text-center font-semibold text-[var(--foundation-body-fg)] transition-colors hover:border-[var(--widget-green)] hover:text-[var(--widget-green)]"
                            >
                                {{ $ctaLabel }}
                            </a>
                        @endif
                    </div>
                @endif
            @endforeach
        </div>
    </section>
</x-capell-theme-foundation::widget.wrapper>
