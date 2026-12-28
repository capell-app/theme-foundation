{{-- On a phone the main action stays in the bar beside the menu. --}}
@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;

    $safeCtaUrl = PublicUrlSanitizer::sanitize($section->ctaUrl ?? null);
    $safeNoticeUrl = PublicUrlSanitizer::sanitize($section->noticeUrl ?? null);
    $safeBrandUrl = PublicUrlSanitizer::sanitize($section->brandUrl ?? null);
    $menuItems = [];

    foreach (is_array($section->items ?? null) ? $section->items : [] as $item) {
        if (is_array($item) && filled($item['label'] ?? null)) {
            $itemUrl = PublicUrlSanitizer::sanitize($item['url'] ?? null);
            $menuItems[] = [
                'label' => $item['label'],
                'url' => $itemUrl,
                'current' => filled($itemUrl) && ! str_contains($itemUrl, '#') && isset($currentPath) && trim((string) parse_url($itemUrl, PHP_URL_PATH), '/') === trim((string) $currentPath, '/'),
            ];
        }
    }
@endphp
@if (filled($section->notice ?? null))
    <div class="fs fs-notice">
        <div class="fs-wrap">
            <p>{{ $section->notice }}</p>
            @if (filled($safeNoticeUrl) && filled($section->noticeLabel ?? null))
                <a href="{{ $safeNoticeUrl }}">{{ $section->noticeLabel }}</a>
            @endif
        </div>
    </div>
@endif
<nav
    class="theme-navigation fs fs-nav"
    aria-label="{{ __('capell-theme-foundation::generic.main_navigation') }}"
>
    <div class="fs-wrap">
        <a
            class="fs-nav__brand"
            href="{{ filled($safeBrandUrl) ? $safeBrandUrl : '/' }}"
            >{{ $section->brandName }}</a
        >

        <div class="fs-nav__links">
            @foreach ($menuItems as $item)
                @if (filled($item['url']))
                    <a
                        href="{{ $item['url'] }}"
                        @if ($item['current']) aria-current="page" @endif
                        >{{ $item['label'] }}</a
                    >
                @else
                    <span>{{ $item['label'] }}</span>
                @endif
            @endforeach
        </div>

        @if (filled($section->ctaLabel ?? null) && filled($safeCtaUrl))
            <a
                class="fs-button"
                href="{{ $safeCtaUrl }}"
                >{{ $section->ctaLabel }}</a
            >
        @endif

        @if ($menuItems !== [])
            <details class="fs-nav__menu">
                <summary>
                    {{ __('capell-theme-foundation::generic.menu') }}
                </summary>
                <div>
                    @foreach ($menuItems as $item)
                        @if (filled($item['url']))
                            <a
                                href="{{ $item['url'] }}"
                                @if ($item['current']) aria-current="page" @endif
                                >{{ $item['label'] }}</a
                            >
                        @else
                            <span>{{ $item['label'] }}</span>
                        @endif
                    @endforeach
                </div>
            </details>
        @endif
    </div>
</nav>
<span
    id="main-content"
    tabindex="-1"
></span>
