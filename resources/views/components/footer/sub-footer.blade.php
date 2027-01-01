@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;
    use Capell\Frontend\Actions\GetLayoutContainerWidthAction;

    $containerWidth = GetLayoutContainerWidthAction::run();
@endphp

@props([
    'items' => [],
    'siteLanguages',
])
<div
    {{ $attributes }}
    class="capell-footer-sub-footer"
>
    <div
        @class([
        'grid grid-cols-1 items-center gap-x-6 gap-y-4 py-4 md:grid-cols-2 lg:grid-cols-3 lg:py-5 xl:grid-cols-5',
        $containerWidth->getContainerClass(),
    ])
    >
        <nav
            id="sub-footer-menu"
            data-privacy-consent-place
            class="flex flex-wrap items-center justify-center gap-x-5 gap-y-2 md:justify-start lg:order-1 xl:col-span-2"
            aria-label="{{ __('capell-theme-foundation::generic.sub_footer_navigation') }}"
        >
            @foreach ($items as $id => $item)
                @php
                    $safeItemUrl = PublicUrlSanitizer::sanitize($item->data['url'] ?? null) ?? '';
                @endphp
                <a
                    href="{{ $safeItemUrl }}"
                    @wireNavigate
                    @class([
                        'nav-item hover:text-primary flex min-h-11 items-center text-sm font-medium text-[var(--color-footer-link)]',
                        'active' => $item->active,
                    ])
                >
                    @if (! empty($item->data['icon']))
                        <x-dynamic-component
                            :component="$item->active ? ($item->data['active_icon'] ?? str_replace('heroicon-o-', 'heroicon-s-', $item->data['icon'])) : $item->data['icon']"
                            @class(['h-6 w-6', 'text-primary' => $item->active])
                        />
                    @endif

                    <span
                        @class([
                        'lg:sr-only' => ! empty($item->data['hide_label']),
                    ])
                    >
                        {{ $item->label }}
                    </span>
                </a>
            @endforeach
        </nav>

        @if (count($siteLanguages) > 1)
            <div
                class="grow text-center md:text-right lg:order-3 xl:col-span-2"
            >
                <x-capell::languages
                    :languages="$siteLanguages"
                    :dark-mode="true"
                    align="right"
                    class="mx-auto"
                />
            </div>
        @endif

        @if ($slot->isNotEmpty())
            <div
                class="grow text-center text-xs leading-tight font-medium text-[var(--color-footer-muted)] md:col-span-1 lg:order-2"
            >
                {{ $slot }}
            </div>
        @endif
    </div>
</div>
