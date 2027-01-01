{{-- @blaze-standard-compiler: class-backed views also render directly through Laravel. --}}
@php
    use Capell\Core\Support\Content\PageHeading;
    use Capell\Frontend\Facades\Frontend;
    use Capell\LayoutBuilder\Actions\ResolvePageContentStructureAction;

    $page = Frontend::page();
    $theme = Frontend::theme();
@endphp

@props([
    'assetRenderDataItems',
    'assets',
    'carouselAlign' => $widget->getMeta('carousel_align', 'center'),
    'carouselArrows' => (bool) $widget->getMeta('carousel_arrows', true),
    'carouselAutoPlay' => (bool) $widget->getMeta('carousel_auto_play', true),
    'carouselAutoDelay' => (int) $widget->getMeta('carousel_auto_delay', 5000),
    'carouselButtonClass' => 'hover:bg-primary focus:bg-primary pointer-events-auto bg-white/80 shadow-md transition hover:text-white focus:text-white disabled:pointer-events-none disabled:opacity-50',
    'carouselDisableOnInteraction' => (bool) $widget->getMeta('carousel_disable_on_interaction', true),
    'carouselDrag' => (bool) $widget->getMeta('carousel_drag', true),
    'carouselEffect' => $widget->getMeta('carousel_effect', 'slide'),
    'carouselFade' => (bool) $widget->getMeta('carousel_fade', false),
    'carouselLoop' => (bool) $widget->getMeta('carousel_loop', true),
    'carouselPagination' => (bool) $widget->getMeta('carousel_pagination', false),
    'carouselPauseOnHover' => (bool) $widget->getMeta('carousel_pause_on_hover', true),
    'carouselRewind' => (bool) $widget->getMeta('carousel_rewind', false),
    'carouselSpeed' => (int) $widget->getMeta('carousel_speed', 300),
    'carouselTouch' => $widget->getMeta('carousel_touch'),
    'carouselWheel' => (bool) $widget->getMeta('carousel_wheel', true),
    'color' => $widget->getMeta('color', 'dark'),
    'container',
    'containerKey',
    'containerWidth' => null,
    'showPageContent' => $widgetData['meta']['show_page_content'] ?? false,
    'showPageTitle' => $widgetData['meta']['show_page_title'] ?? false,
    'loop',
    'rounded' => (bool) $theme->getMeta('rounded_images'),
    'total' => null,
    'widget',
])
@php
    $total ??= $assets->count();
    $carouselId = sprintf('carousel-%s-%s', $widget->id ?? $widget->key, $loop->index);
    $carouselEffect = $carouselFade ? 'fade' : $carouselEffect;
@endphp

@if ($assets->isNotEmpty() || ! config('capell-layout-builder.widget.skip_render_empty', true))
    <x-capell-theme-foundation::widget.wrapper
        class="capell-asset-carousel widget-media-carousel"
        :$container
        :$containerKey
        :$containerWidth
        :index="$loop->index"
        :$widget
    >
        @if (($widget->translation && ($widget->translation->title || $widget->translation->content))
             || ($showPageTitle && $page->translation->title)
             || ($showPageContent && $page->translation->content))
            <div class="container mb-8">
                <x-capell::content
                    :compact="true"
                    :content="$widget->translation?->content ?: ($showPageContent ? $page->translation->content : null)"
                    :content-type="$widget->translation?->content ? $widget->blueprint->content_structure : ($showPageContent ? ResolvePageContentStructureAction::run($page) : null)"
                    :block-media-owner="$widget->translation?->content ? $widget : $page"
                    :divider="$widget->getMeta('content_divider')"
                    :color="$color"
                    :muted="in_array($containerKey, $theme->secondary_containers)"
                    :title="$widget->translation->title ?? ($showPageTitle ? $page->translation->title : null)"
                    :heading="$showPageTitle && ! isset($widget->translation->title) ? PageHeading::ofTitle($page->translation)->ifFormatted() : null"
                    :text-align="$widget->getMeta('align')"
                    :heading-size="$widget->getMeta('heading_size')"
                    :heading-style="$widget->getMeta('heading_style')"
                    :heading-tag="$showPageTitle ? 'h1' : $widget->getMeta('heading_size')"
                />
            </div>
        @endif

        <div
            wire:ignore
            data-auto="{{ (int) $carouselAutoPlay }}"
            data-carousel="1"
            data-carousel-align="{{ $carouselAlign }}"
            data-carousel-autoplay="{{ (int) $carouselAutoPlay }}"
            data-carousel-autoplay-delay="{{ $carouselAutoDelay }}"
            data-carousel-disable-on-interaction="{{ (int) $carouselDisableOnInteraction }}"
            data-carousel-drag="{{ (int) $carouselDrag }}"
            data-carousel-effect="{{ $carouselEffect }}"
            data-carousel-id="{{ $carouselId }}"
            data-loop="{{ (int) $carouselLoop }}"
            data-delay="{{ $carouselAutoDelay }}"
            data-align="{{ $carouselAlign }}"
            data-drag="{{ (int) $carouselDrag }}"
            data-carousel-loop="{{ (int) $carouselLoop }}"
            data-carousel-navigation="{{ (int) $carouselArrows }}"
            data-carousel-pagination="{{ (int) $carouselPagination }}"
            data-carousel-pause-on-hover="{{ (int) $carouselPauseOnHover }}"
            data-carousel-rewind="{{ (int) $carouselRewind }}"
            data-carousel-speed="{{ $carouselSpeed }}"
            data-carousel-watch-overflow="1"
            data-carousel-wheel="{{ (int) $carouselWheel }}"
            data-wheel="{{ (int) $carouselWheel }}"
            data-fade="{{ (int) $carouselFade }}"
            @if ($carouselTouch !== null)
                data-carousel-touch="{{ (int) $carouselTouch }}"
            @endif
            data-carousel-breakpoints='{
            "992": {
                "slidesPerView": "auto",
                "spaceBetween": 36
            },
            "768": {
                "slidesPerView": "auto",
                "spaceBetween": 24
            },
            "320": {
                "slidesPerView": 1,
                "spaceBetween": 0
            }
        }'
            data-breakpoint='{
            "992": {
                "slidesPerView": "auto",
                "spaceBetween": 36
            },
            "768": {
                "slidesPerView": "auto",
                "spaceBetween": 24
            },
            "320": {
                "slidesPerView": 1,
                "spaceBetween": 0
            }
        }'
            @class(['relative py-10', 'swiper' => $total > 1])
            style="--swiper-navigation-sides-offset: 0"
        >
            <div class="swiper-wrapper w-full">
                @foreach ($assetRenderDataItems as $assetRenderDataItem)
                    {{-- format-ignore-start --}}
                @php
                    $widgetAsset = $assetRenderDataItem['widgetAsset'];
                    $assetRenderData = $assetRenderDataItem['renderData'];
                    $imageSource = $assetRenderData->image;
                    $media = $imageSource?->media;

                    if (! $media && ! $assetRenderData->title) {
                        continue;
                    }

                    $width = 400;
                    $height = 400;
                    $imageWidth = $imageSource?->width ?? $media?->getCustomProperty('width');
                    $imageHeight = $imageSource?->height ?? $media?->getCustomProperty('height');

                    // A file that is gone or is no photograph has no size to read; the page still opens.
                    if ($media && Str::startsWith($media->mime_type, 'image/') && (! $imageWidth || ! $imageHeight) && is_file($media->getPath())) {
                        [$fileWidth, $fileHeight] = @getimagesize($media->getPath()) ?: [1, 1];
                        $height = (int) floor($width * ($fileHeight / max(1, $fileWidth)));
                    }
                @endphp
                {{-- format-ignore-end --}}
                    <div
                        @class([
                            'swiper-slide widget-media-item group relative h-64 overflow-hidden text-center text-white',
                            'rounded-lg' => $rounded,
                        ])
                        @if ($media)
                            role="button"
                            tabindex="0"
                            onkeydown="
                                if (event.key === 'Enter' || event.key === ' ') {
                                    event.preventDefault()
                                    this.querySelector(
                                        '[data-lightbox], .lightbox',
                                    )?.click()
                                }
                            "
                        @endif
                    >
                        @if (! $media)
                            {{-- No picture was chosen for this item, so its title is the slide. --}}
                            <div
                                class="flex h-64 items-center justify-center rounded-lg bg-gray-600 px-4 text-lg font-medium break-words text-white"
                            >
                                {{ $assetRenderData->title }}
                            </div>
                        @else
                            <x-capell::media
                                :class="'swiper-slide-img object-cover h-64 mx-auto bg-gray-50 transition-transform duration-300 group-hover:scale-105 group-focus:scale-105' . ($theme->withDarkMode ? ' dark:bg-gray-900' : '')"
                                :$loop
                                :media="$media"
                                :alt="$assetRenderData->alt"
                                :width="$width"
                                :height="$height"
                                sizes="(min-width: 1024px) 20rem, (min-width: 640px) 33vw, 80vw"
                                lightbox="true"
                                rounded="true"
                            />
                        @endif
                        @if ($media && $assetRenderData->title)
                            <div
                                class="pointer-events-none absolute inset-x-0 bottom-0 flex translate-y-full transform items-center justify-center bg-gray-900/75 px-2 py-4 text-sm leading-none leading-tight font-medium break-words text-white opacity-0 transition-all duration-300 group-hover:translate-y-0 group-hover:opacity-100 group-focus:translate-y-0 group-focus:opacity-100"
                            >
                                {{ $assetRenderData->title }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($total > 1)
                <div
                    data-carousel-controls="{{ $carouselId }}"
                    class="swiper-controls pointer-events-none absolute inset-0 z-50 flex items-center justify-between"
                >
                    @if ($carouselArrows)
                        <button
                            aria-label="{{ __('capell-frontend::generic.previous') }}"
                            @class([
                                'swiper-button-prev rounded-e-md h-[60px] w-[50px] -mt-[30px]',
                                $carouselButtonClass,
                            ])
                        ></button>
                        <button
                            aria-label="{{ __('capell-frontend::generic.next') }}"
                            @class([
                                'swiper-button-next rounded-s-md h-[60px] w-[50px] -mt-[30px]',
                                $carouselButtonClass,
                            ])
                        ></button>
                    @endif

                    @if ($carouselPagination)
                        <div
                            class="swiper-pagination pointer-events-auto absolute inset-x-0 bottom-2 mx-auto flex w-fit justify-center pt-4 select-none"
                            wire:ignore
                        ></div>
                    @endif
                </div>
            @endif
        </div>
    </x-capell-theme-foundation::widget.wrapper>
@endif
