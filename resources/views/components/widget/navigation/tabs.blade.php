@props([
    'container' => '',
    'containerKey',
    'containerWidth' => null,
    'items' => collect(),
    'loop',
    'widget',
])
@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;
@endphp
@if ($items->isNotEmpty() || ! config('capell-layout-builder.widget.skip_render_empty', true))
    <x-capell-theme-foundation::widget.wrapper
        class="capell-navigation-tabs widget-navigation-tabs"
        :$container
        :$containerKey
        :$containerWidth
        :index="$loop->index"
        :$widget
    >
        <ul
            class="tab-items mt-10 mb-4 flex flex-col flex-wrap items-center gap-4 border-b border-[var(--foundation-border)] px-2 text-center text-sm font-medium text-[var(--widget-ink-soft)] md:flex-row"
        >
            @foreach ($items as $item)
                @php
                    $safeItemUrl = PublicUrlSanitizer::sanitize($item->data['url'] ?? null);
                @endphp
                <li class="tab-item -mb-px">
                    @if ($safeItemUrl)
                        <a
                            href="{{ $safeItemUrl }}"
                            @class([
                                'hover:bg-[var(--foundation-primary-action)] inline-block rounded-t border-b-2 border-transparent px-4 py-3 hover:text-[var(--foundation-primary-action-fg)]',
                                'border-b-[var(--foundation-accent)] text-[var(--widget-ink)]' => $item->active,
                            ])
                            @wireNavigate
                        >
                            {{ $item->label }}
                        </a>
                    @else
                        <span
                            @class([
                                'inline-block rounded-t border-b-2 border-transparent px-4 py-3',
                                'border-b-[var(--foundation-accent)] text-[var(--widget-ink)]' => $item->active,
                            ])
                        >
                            {{ $item->label }}
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>
    </x-capell-theme-foundation::widget.wrapper>
@endif
