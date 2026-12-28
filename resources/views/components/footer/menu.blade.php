@props([
    'items' => null,
    'headingClass' => '',
    'menuItemClass' => 'focus:text-primary hover:text-primary text-sm leading-snug font-semibold text-[var(--color-footer-link)] xl:text-base',
    'menuSubItemClass' => 'focus:text-primary hover:text-primary text-xs leading-tight font-medium text-[var(--color-footer-muted)] xl:text-sm',
])
@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;
    use Capell\FoundationTheme\Support\BreakableAddress;
    use Illuminate\Support\Collection;

    /**
     * @var Collection<NavigationItemData> $items
     */
    $childLabels = $items
        ->flatMap(fn (mixed $item): Collection => $item->children->pluck('label'))
        ->unique()
        ->values();

    $items = $items
        ->reject(fn (mixed $item): bool => $childLabels->contains($item->label))
        ->unique(fn (mixed $item): string => $item->label . '|' . ($item->data['url'] ?? ''))
        ->values();

    $half = (int) ceil($items->count() / 2);

    /**
     * @var Collection<Collection<NavigationItemData>> $chunks
     */
    $chunks = $items->chunk($half);
@endphp

<nav
    {{ $attributes->merge(['id' => 'footer-menu', 'aria-label' => __('capell-theme-foundation::generic.footer_navigation')]) }}
>
    <div
        class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,9rem),1fr))] gap-x-6 gap-y-1"
    >
        @foreach ($chunks as $chunk)
            <ul class="flex flex-col gap-y-1">
                @foreach ($chunk as $id => $item)
                    @php
                        $safeItemUrl = PublicUrlSanitizer::sanitize($item->data['url'] ?? null) ?? '';
                    @endphp
                    <li
                        @class([
                        'nav-item',
                        'active' => $item->active,
                    ])
                    >
                        <a
                            href="{{ $safeItemUrl }}"
                            @wireNavigate
                            class="{{ $menuItemClass }}"
                        >
                            <span
                                >{{ BreakableAddress::html($item->label) }}</span
                            >
                        </a>
                        @if ($item->children->count() > 0)
                            <ul
                                class="mt-1 flex flex-col gap-y-1 border-s border-[var(--border-color-footer)] ps-3"
                            >
                                @foreach ($item->children as $child)
                                    @php
                                        $safeChildUrl = PublicUrlSanitizer::sanitize($child->data['url'] ?? null) ?? '';
                                    @endphp
                                    <li class="nav-child-item">
                                        <a
                                            href="{{ $safeChildUrl }}"
                                            @wireNavigate
                                            @class([
                                                $menuSubItemClass,
                                                'active' => $child->active,
                                            ])
                                        >
                                            <span
                                                >{{ BreakableAddress::html($child->label) }}</span
                                            >
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endforeach
    </div>
</nav>
