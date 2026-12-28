@props([
    'title' => $widget->translation?->title,
    'content' => $widget->translation?->content,
    'primaryButtonText' => $widget->getMeta('primary_button_text'),
    'primaryButtonUrl' => $widget->getMeta('primary_button_url'),
    'safePrimaryButtonUrl' => null,
    'secondaryButtonText' => $widget->getMeta('secondary_button_text'),
    'secondaryButtonUrl' => $widget->getMeta('secondary_button_url'),
    'safeSecondaryButtonUrl' => null,
    'container',
    'containerKey',
    'containerWidth' => null,
    'loop',
    'widget',
])
<x-capell-theme-foundation::widget.wrapper
    class="capell-modern-cta-section widget-ap-cta-section"
    :$container
    :$containerKey
    :$containerWidth
    :index="$loop->index"
    :$widget
>
    <section class="ap-showcase-cta capell-showcase">
        <div class="capell-showcase__inner">
            <div class="capell-showcase__section-head mb-0">
                @if ($title)
                    <h2 class="ap-cta-headline capell-showcase__heading">
                        {{ $title }}
                    </h2>
                @endif

                @if ($content)
                    <x-capell-theme-foundation::widget.intro
                        class="ap-cta-description capell-showcase__copy"
                        :content="$content"
                        :$widget
                    />
                @endif

                @if (($primaryButtonText && $safePrimaryButtonUrl) || ($secondaryButtonText && $safeSecondaryButtonUrl))
                    <div class="flex flex-wrap gap-3 pt-2">
                        @if ($primaryButtonText && $safePrimaryButtonUrl)
                            <a
                                href="{{ $safePrimaryButtonUrl }}"
                                class="ap-showcase-button ap-showcase-button--primary ap-cta-primary-btn"
                            >
                                <span>{{ $primaryButtonText }}</span>
                                @svg('heroicon-o-arrow-right', 'h-4 w-4')
                            </a>
                        @endif

                        @if ($secondaryButtonText && $safeSecondaryButtonUrl)
                            <a
                                href="{{ $safeSecondaryButtonUrl }}"
                                class="ap-showcase-button ap-showcase-button--secondary ap-cta-secondary-btn"
                            >
                                <span>{{ $secondaryButtonText }}</span>
                                @svg('heroicon-o-code-bracket-square', 'h-4 w-4')
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </section>
</x-capell-theme-foundation::widget.wrapper>
