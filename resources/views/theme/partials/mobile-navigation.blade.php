@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;

    $safeMobileLink = static fn (mixed $link): array => [
        'label' => data_get($link, 'label', data_get($link, 'title')),
        'url' => PublicUrlSanitizer::sanitize(data_get($link, 'url', data_get($link, 'href'))),
        'active' => (bool) data_get($link, 'active', false),
    ];
    $isMobileLink = static fn (array $link): bool => filled($link['label']) && filled($link['url']);
    $mobileLinks = collect($links ?? [])
        ->map(static fn (mixed $link): array => [
            ...$safeMobileLink($link),
            'children' => collect(data_get($link, 'children'))->map($safeMobileLink)->filter($isMobileLink)->values(),
        ])
        ->filter(static fn (array $link): bool => $isMobileLink($link) || (filled($link['label']) && $link['children']->isNotEmpty()))
        ->values();
    $mobileCtaLabel = $ctaLabel ?? null;
    $mobileCtaUrl = PublicUrlSanitizer::sanitize($ctaUrl ?? null);
    $mobileMenuId = preg_replace(
        '/[^A-Za-z0-9_-]+/',
        '-',
        (string) ($menuId ?? 'capell-mobile-navigation-panel'),
    ) ?: 'capell-mobile-navigation-panel';
    $hasMobileCta = filled($mobileCtaLabel) && filled($mobileCtaUrl);
@endphp

@if ($mobileLinks->isNotEmpty() || $hasMobileCta)
    <details
        class="capell-mobile-nav"
        data-disclosure-menu
    >
        <summary
            class="capell-mobile-nav__toggle"
            aria-controls="{{ $mobileMenuId }}"
        >
            <span>
                {{ $menuLabel ?? __('capell-theme-foundation::generic.menu') }}
            </span>
        </summary>

        <nav
            id="{{ $mobileMenuId }}"
            class="capell-mobile-nav__panel"
            data-header-menu
            aria-label="{{ __('capell-theme-foundation::generic.mobile_navigation') }}"
        >
            @foreach ($mobileLinks as $link)
                @if ($link['children']->isNotEmpty())
                    <div class="capell-mobile-nav__item">
                        @if (filled($link['url']))
                            <a
                                class="capell-mobile-nav__name"
                                href="{{ $link['url'] }}"
                                @if ($link['active']) aria-current="page" @endif
                            >
                                {{ $link['label'] }}
                            </a>
                        @endif

                        <details class="capell-mobile-nav__group">
                            <summary
                                class="capell-mobile-nav__group-toggle"
                                @if (filled($link['url'])) aria-label="{{ __('capell-theme-foundation::generic.submenu_more', ['label' => $link['label']]) }}" @endif
                            >
                                {{ filled($link['url']) ? '' : $link['label'] }}
                            </summary>

                            @foreach ($link['children'] as $child)
                                <a
                                    href="{{ $child['url'] }}"
                                    @if ($child['active']) aria-current="page" @endif
                                >
                                    {{ $child['label'] }}
                                </a>
                            @endforeach
                        </details>
                    </div>
                @else
                    <a
                        href="{{ $link['url'] }}"
                        @if ($link['active']) aria-current="page" @endif
                    >
                        {{ $link['label'] }}
                    </a>
                @endif
            @endforeach

            @if ($hasMobileCta)
                <a
                    class="capell-mobile-nav__cta"
                    href="{{ $mobileCtaUrl }}"
                >
                    {{ $mobileCtaLabel }}
                </a>
            @endif
        </nav>
    </details>
@endif
