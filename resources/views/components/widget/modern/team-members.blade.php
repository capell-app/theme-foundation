{{-- @blaze-standard-compiler: class-backed views also render directly through Laravel. --}}
@props([
    'assetRenderDataItems',
    'columns' => $widget->getMeta('columns', 3),
    'container',
    'containerKey',
    'containerWidth' => null,
    'loop',
    'widget',
])

@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;

    $gridClasses = [
        2 => 'grid-cols-1 md:grid-cols-2',
        3 => 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3',
        4 => 'grid-cols-1 md:grid-cols-2 lg:grid-cols-4',
    ];

    $gridClass = $gridClasses[(int) $columns] ?? $gridClasses[3];
    $responsiveGrid = '!flex snap-x [scrollbar-width:none] gap-4 !overflow-x-auto pb-3 md:!grid md:!overflow-visible md:pb-0 [&::-webkit-scrollbar]:hidden';

    $socialIcons = [
        'twitter' => '𝕏',
        'linkedin' => 'in',
        'github' => 'GH',
        'website' => 'Web',
        'email' => 'Email',
    ];
@endphp

<x-capell-theme-foundation::widget.wrapper
    class="capell-modern-team-members widget-ap-team-members"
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

        <div class="{{ $responsiveGrid }} {{ $gridClass }}">
            @foreach ($assetRenderDataItems as $assetRenderDataItem)
                @php
                    $assetRenderData = $assetRenderDataItem['renderData'];
                    $role = $assetRenderData->position;
                    $tags = $assetRenderData->tags;
                    $social = $assetRenderData->social;
                    $media = $assetRenderData->image?->media;
                    $icon = $assetRenderData->icon;
                @endphp

                <div
                    class="min-w-full snap-start rounded-xl border border-[var(--foundation-border)] bg-[var(--foundation-card-bg)] p-6 text-center md:min-w-0"
                >
                    @if ($media)
                        <div
                            class="mx-auto mb-4 h-20 w-20 overflow-hidden rounded-full"
                        >
                            <x-capell::image-source
                                :image="$media->getFullUrl()"
                                alt="{{ $assetRenderData->title }}"
                                class="h-full w-full object-cover"
                            />
                        </div>
                    @elseif ($icon)
                        <div
                            class="mx-auto mb-4 flex h-20 w-20 items-center justify-center rounded-lg bg-[var(--widget-green-soft)] text-[var(--widget-green)]"
                        >
                            @if (str_starts_with((string) $icon, 'heroicon-'))
                                @svg($icon, 'h-10 w-10')
                            @else
                                <span class="text-4xl">{{ $icon }}</span>
                            @endif
                        </div>
                    @endif

                    @if ($assetRenderData->title)
                        <h3
                            class="mb-1 text-lg font-bold tracking-tight text-[var(--foundation-heading-fg)]"
                        >
                            {{ $assetRenderData->title }}
                        </h3>
                    @endif

                    @if ($role)
                        <p class="mb-3 text-sm font-semibold tracking-wide text-[var(--widget-green)] uppercase">{{ $role }}</p>
                    @endif

                    @if ($assetRenderData->content)
                        <div
                            class="mb-4 text-sm leading-relaxed text-[var(--foundation-muted-fg)]"
                        >
                            <x-capell-theme-foundation::widget.item-text
                                :item="$assetRenderData"
                            />
                        </div>
                    @endif

                    @if (count($tags) > 0)
                        <div class="mb-4 flex flex-wrap justify-center gap-2">
                            @foreach ($tags as $tag)
                                <span
                                    class="rounded-md bg-[var(--widget-green-soft)] px-3 py-1 text-xs font-semibold text-[var(--widget-green)]"
                                >
                                    {{ $tag }}
                                </span>
                            @endforeach
                        </div>
                    @endif

                    @if (count($social) > 0)
                        <div
                            class="flex justify-center gap-3 border-t border-[var(--foundation-border)] pt-4"
                        >
                            @foreach ($social as $platform => $url)
                                @php
                                    $safeSocialUrl = PublicUrlSanitizer::sanitize($url);
                                @endphp
                                @if ($safeSocialUrl !== null && isset($socialIcons[$platform]))
                                    <a
                                        href="{{ $safeSocialUrl }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        title="{{ ucfirst($platform) }}"
                                        class="text-sm font-semibold text-[var(--foundation-muted-fg)] transition-colors hover:text-[var(--widget-green)]"
                                    >
                                        {{ $socialIcons[$platform] }}
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
</x-capell-theme-foundation::widget.wrapper>
