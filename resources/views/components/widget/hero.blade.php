@props([
    'container',
    'containerKey',
    'containerWidth' => null,
    'loop',
    'widget',
])

<x-capell-theme-foundation::widget.wrapper
    class="capell-widget-hero"
    :$container
    :$containerKey
    :$containerWidth
    :index="$loop->index"
    :$widget
>
    <section
        class="mx-auto flex max-w-5xl flex-col items-start gap-5 px-6 py-12 lg:py-16"
    >
        @if (is_string($title = $widget->translation?->title) && $title !== '')
            <h2
                class="font-heading text-3xl font-semibold tracking-tight text-[var(--widget-ink)]"
            >
                {{ $title }}
            </h2>
        @endif

        @if (is_string($content = $widget->translation?->content) && $content !== '')
            <x-capell::content
                class="max-w-3xl text-lg text-[var(--widget-ink-soft)]"
                :$content
            />
        @endif

        @if ($widget->image)
            <x-capell::media
                :media="$widget->image"
                format="webp"
                size="xl"
                loading="eager"
                class="w-full rounded-lg object-cover"
            />
        @endif

        @php
            $callToActionLabel = $widget->getMeta('call_to_action_label');
            $callToActionUrl = \Capell\Core\Support\Security\PublicUrlSanitizer::sanitize(
                $widget->getMeta('call_to_action_url'),
            );
        @endphp

        @if (is_string($callToActionLabel) && $callToActionLabel !== '' && $callToActionUrl !== null)
            <a
                class="capell-widget-hero__action inline-flex rounded-md bg-[var(--widget-ink)] px-5 py-3 font-medium outline-offset-4 transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-[var(--widget-ink)] motion-reduce:transition-none"
                href="{{ $callToActionUrl }}"
            >
                {{ $callToActionLabel }}
            </a>
        @endif
    </section>
</x-capell-theme-foundation::widget.wrapper>
