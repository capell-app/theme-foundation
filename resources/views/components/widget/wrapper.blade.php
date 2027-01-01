@php
    use Capell\Core\Enums\ContainerWidthEnum;
    use Capell\Core\Enums\DefaultColorEnum;
    use Capell\FoundationTheme\Actions\ResolveWidgetBackgroundImageUrlAction;
    use Capell\FoundationTheme\Actions\ResolveLoadedWidgetBackgroundImageAction;
    use Capell\FoundationTheme\Actions\ResolveSafeCssColorTokenAction;
    use Capell\Frontend\Facades\Frontend;
    use Capell\LayoutBuilder\Actions\GetWidgetContainerWidthAction;
    use Illuminate\Support\Arr;

    $theme = Frontend::theme();
@endphp

@props([
    'backgroundAttachment' => $widget->getMeta('background_attachment'),
    'backgroundColor' => $widget->getMeta('background_color'),
    'backgroundImage' => ResolveLoadedWidgetBackgroundImageAction::run($widget),
    'backgroundRepeat' => $widget->getMeta('background_repeat', 'no-repeat'),
    'backgroundOverlay' => (bool) $widget->getMeta('background_overlay'),
    'backgroundPosition' => $widget->getMeta('background_position', 'center'),
    'backgroundSize' => $widget->getMeta('background_size', 'cover'),
    'class' => '',
    'container',
    'containerKey',
    'containerClass' => '',
    'containerWidth' => GetWidgetContainerWidthAction::run($widget),
    'index',
    'margin' => Arr::wrap($widget->getMeta('margin')),
    'padding' => Arr::wrap($widget->getMeta('padding')),
    'tag' => 'section',
    'widget',
    'widget' => null,
])
@php
    // DefaultColorEnum::cases() yields enum instances, so a strict in_array()
    // against the string meta value never matched and every author-supplied
    // colour reached the style attribute unvalidated. Compare against the
    // backing values, and resolve anything free-form through the shared colour
    // sanitiser so a value carrying `;` cannot append further declarations.
    $isDefaultColor = in_array($backgroundColor, array_column(DefaultColorEnum::cases(), 'value'), true);
    $safeBackgroundColor = $backgroundColor && ! $isDefaultColor
        ? ResolveSafeCssColorTokenAction::run($backgroundColor, 'transparent')
        : null;

    if ($widget->getMeta('container') !== null || ! $containerWidth instanceof ContainerWidthEnum) {
        $containerWidth = GetWidgetContainerWidthAction::run($widget);
    }

    $backgroundImageUrl = $backgroundImage?->getAvailableFullUrl(['large'])
        ?? ResolveWidgetBackgroundImageUrlAction::run($widget);

    // Per-widget values travel as custom properties; the classes below read them.
    $widgetBackgroundStyle = implode(' ', array_filter([
        $safeBackgroundColor ? '--widget-background-color: ' . $safeBackgroundColor . ';' : null,
        // A file name may hold what ends an address in CSS.
        $backgroundImageUrl ? '--widget-background-image: url(' . strtr($backgroundImageUrl, [' ' => '%20', '(' => '%28', ')' => '%29', '"' => '%22', "'" => '%27', ';' => '%3B']) . ');' : null,
    ]));
@endphp

@aware([
    'containerColspan' => null,
])

<{{ $tag }}
    id="widget-{{ substr(hash('sha256', $containerKey . '-' . $widget->key . "-{$index}"), 0, 16) }}"
    {{
        $attributes->class([
            '@container widget widget-' . $widget->designKey(),
            $class => $class !== 'widget-' . $widget->designKey(),
            $containerClass => $containerWidth === ContainerWidthEnum::Full,
            'w-full' => $containerColspan === 12,
            'py-4' => in_array('sm', $padding, true),
            'pt-4' => in_array('t-sm', $padding, true),
            'pb-4' => in_array('b-sm', $padding, true),
            'py-8' => in_array('md', $padding, true),
            'pt-8' => in_array('t-md', $padding, true),
            'pb-8' => in_array('b-md', $padding, true),
            'py-10' => in_array('lg', $padding, true),
            'pt-10' => in_array('t-lg', $padding, true),
            'pb-10' => in_array('b-lg', $padding, true),
            'pt-20' => in_array('t-xl', $padding, true),
            'pb-20' => in_array('b-xl', $padding, true),
            'py-20' => in_array('xl', $padding, true),
            'my-4' => in_array('sm', $margin, true),
            'mt-4' => in_array('t-sm', $margin, true),
            'mb-4' => in_array('b-sm', $margin, true),
            'my-6' => in_array('md', $margin, true),
            'mt-6' => in_array('t-md', $margin, true),
            'mb-6' => in_array('b-md', $margin, true),
            'my-10' => in_array('lg', $margin, true),
            'mt-10' => in_array('t-lg', $margin, true),
            'mb-10' => in_array('b-lg', $margin, true),
            'my-20' => in_array('xl', $margin, true),
            'mt-20' => in_array('t-xl', $margin, true),
            'mb-20' => in_array('b-xl', $margin, true),
            'bg-black' => $backgroundColor === DefaultColorEnum::Black->value,
            'bg-dark-gray' => $backgroundColor === DefaultColorEnum::DarkGray->value,
            'bg-danger' => $backgroundColor === DefaultColorEnum::Danger->value,
            'bg-info' => $backgroundColor === DefaultColorEnum::Info->value,
            'bg-light-gray' => $backgroundColor === DefaultColorEnum::LightGray->value,
            'bg-primary' => $backgroundColor === DefaultColorEnum::Primary->value,
            'bg-secondary' => $backgroundColor === DefaultColorEnum::Secondary->value,
            'bg-success' => $backgroundColor === DefaultColorEnum::Success->value,
            'bg-warning' => $backgroundColor === DefaultColorEnum::Warning->value,
            'bg-white' => $backgroundColor === DefaultColorEnum::White->value,
            'dark:bg-gray-600' => $backgroundColor === DefaultColorEnum::LightGray->value && $theme->withDarkMode,
            'bg-center' => $backgroundPosition === 'center' && $backgroundImageUrl,
            'bg-top' => $backgroundPosition === 'top' && $backgroundImageUrl,
            'bg-bottom' => $backgroundPosition === 'bottom' && $backgroundImageUrl,
            'bg-left' => $backgroundPosition === 'left' && $backgroundImageUrl,
            'bg-right' => $backgroundPosition === 'right' && $backgroundImageUrl,
            'bg-cover' => $backgroundSize === 'cover' && $backgroundImageUrl,
            'bg-contain' => $backgroundSize === 'contain' && $backgroundImageUrl,
            'bg-repeat' => $backgroundRepeat === 'repeat' && $backgroundImageUrl,
            'bg-repeat-x' => $backgroundRepeat === 'repeat-x' && $backgroundImageUrl,
            'bg-repeat-y' => $backgroundRepeat === 'repeat-y' && $backgroundImageUrl,
            'bg-no-repeat' => $backgroundRepeat === 'no-repeat' && $backgroundImageUrl,
            'bg-fixed' => $backgroundAttachment === 'fixed' && $backgroundImageUrl,
            'bg-scroll' => $backgroundAttachment === 'scroll' && $backgroundImageUrl,
            'relative overflow-hidden' => $backgroundOverlay,
            'bg-(--widget-background-color)' => $safeBackgroundColor,
            'bg-(image:--widget-background-image)' => $backgroundImageUrl,
        ])
    }}
    @if ($safeBackgroundColor || $backgroundImageUrl)
        style="{{ $widgetBackgroundStyle }}"
    @endif
>
    @if ($backgroundOverlay)
        <div
            class="capell-widget-wrapper absolute inset-0 z-0 bg-black/40 shadow-[inset_0_0_8rem_4rem_rgba(0,0,0,0.7)]"
        ></div>
    @endif

    @if ($containerWidth !== ContainerWidthEnum::Full)
        <div
            @class([
            $containerWidth->getContainerClass(),
            $containerClass ?: '' => $containerClass,
        ])
        >
            {{ $slot }}
        </div>
    @else
        {{ $slot }}
    @endif
</{{ $tag }}>
