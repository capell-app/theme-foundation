{{-- @blaze-standard-compiler: class-backed views also render directly through Laravel. --}}
<?php

use Capell\FoundationTheme\Actions\BuildDefaultWidgetRenderDataAction;
use Capell\FoundationTheme\Actions\WidgetOpensPageAction;
use Capell\Frontend\Facades\Frontend;

$theme = Frontend::theme();

/** @var \Capell\LayoutBuilder\Models\Widget $widget */
$renderData = BuildDefaultWidgetRenderDataAction::run($widget, $widget->getMeta('page_copy') ? Frontend::page() : null);

// The first picture of the page is on the first screen. The others wait until somebody scrolls to them.
$isFirstPicture = static fn (string|int $containerKey, int $widgetIndex): bool => WidgetOpensPageAction::run(Frontend::layout(), (string) $containerKey, $widgetIndex);

?>

@props([
    'align' => $widget->getMeta('align'),
    'headingSize' => $widget->getMeta('heading_size', 'h2'),
    'colorScheme' => $widget->getMeta('color_scheme'),
    'size' => $widget->getMeta('size'),
    'style' => $widget->getMeta('style', 'row'),
    'reverseOrder' => $widget->getMeta('reverse_order'),
    'title' => $renderData->title,
    'content' => $renderData->content,
    'container',
    'loop',
    'containerKey',
    'containerWidth' => null,
    'widget',
    'widgetIndex' => null,
])

<x-capell-theme-foundation::widget.wrapper
    class="capell-widget-default widget-default"
    :container-class="
        'flex flex-col gap-x-5 gap-y-3 lg:gap-x-10 '
        . (match ($style) {
            'row' => ($reverseOrder ? 'md:flex-row-reverse' : 'md:flex-row'),
            default => null,
        })
    "
    :$container
    :$containerKey
    :$containerWidth
    :index="$loop->index"
    :$widget
>
    <div
        @class([
        '@container flex-1',
        'my-auto py-4' => $renderData->image,
    ])
    >
        @if ($content || $title)
            <x-capell::content
                class="widget-content mb-2"
                :compact="true"
                :content="$content"
                :content-type="$widget->blueprint->content_structure"
                :block-media-owner="$widget"
                :color="$colorScheme"
                :divider="$widget->getMeta('content_divider')"
                :heading-size="$headingSize"
                :muted="in_array($containerKey, $theme->secondary_containers)"
                :heading-style="$widget->getMeta('heading_style')"
                :title="$title"
                :heading="$title === $renderData->title ? $renderData->heading?->ifFormatted() : null"
                :text-align="$align"
            />
        @endif

        @if ($widget->getMeta('actions'))
            <x-capell::actions
                class="mt-4"
                :actions="$widget->getMeta('actions')"
                :align="$align ?? 'start'"
            />
        @endif
    </div>

    @if ($renderData->image)
        <div
            @class([
            match ($style) {
                'row' => 'flex-1 lg:max-w-[40%]',
                default => null,
            },
        ])
        >
            @if ($renderData->image instanceof \Capell\Core\Data\ImageSourceData)
                <x-capell::image-source
                    :image="$renderData->image"
                    :alt="strip_tags((string) $title)"
                    class="h-full w-full object-cover"
                    :fetchpriority="$isFirstPicture($containerKey, (int) ($widgetIndex ?? $loop->index)) ? 'high' : null"
                    :loading="$isFirstPicture($containerKey, (int) ($widgetIndex ?? $loop->index)) ? 'eager' : 'lazy'"
                />
            @else
                <x-capell::media
                    :media="$renderData->image"
                    class="h-full w-full object-cover"
                    :fetchpriority="$isFirstPicture($containerKey, (int) ($widgetIndex ?? $loop->index)) ? 'high' : null"
                />
            @endif
        </div>
    @endif
</x-capell-theme-foundation::widget.wrapper>
