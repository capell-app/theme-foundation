@props([
    'menuItemClass' => 'capell-product-nav-item nav-item font-heading group cursor-pointer',
    {{-- A child theme draws this same header under its own class, so only the look is its own. --}}
    'shellClass' => null,
    {{-- For a child theme whose header is dark in light mode too, whatever colours the owner chose. --}}
    'shellIsDark' => false,
])

@php
    use Capell\FoundationTheme\Actions\ResolveFoundationThemeTokensAction;
    use Capell\FoundationTheme\Actions\ResolveSafeCssColorTokenAction;
    use Capell\FoundationTheme\Data\FoundationThemeTokensData;
    use Capell\FoundationTheme\Support\SiteLogos;
    use Capell\Frontend\Actions\GetLayoutContainerWidthAction;
    use Capell\Frontend\Enums\RenderHookLocation;
    use Capell\Frontend\Facades\Frontend;
    use Capell\Frontend\Support\Render\RenderHookRegistry;

    $site = Frontend::site();
    $theme = Frontend::theme();
    $page = Frontend::page();
    $runtimeManifest = Frontend::getFrontendData('runtimeManifest');
    $usesAlpine = $runtimeManifest?->usesAlpine ?? false;
    $usesWireNavigate = $runtimeManifest?->usesWireNavigate ?? false;

    $headerBorderColor = $theme->getMeta('header_divider') ? $theme->getMeta('header_border_color') : null;
    $headerDarkBorderColor = $theme->getMeta('header_divider') ? $theme->getMeta('header_dark_border_color', $headerBorderColor) : null;
    $headerShadow = $theme->getMeta('header_shadow', 'none');
    $pageMeta = is_array($page?->meta) ? $page->meta : [];
    $showHero = ! array_key_exists('show_hero', $pageMeta) || $pageMeta['show_hero'] !== false;
    $headerOverHero = array_key_exists('header_over_hero', $pageMeta)
        ? (bool) $pageMeta['header_over_hero']
        : (bool) $theme->getMeta('header_over_hero', false);

    $containerWidth = GetLayoutContainerWidthAction::run();
    $resolveHeaderColor = static fn (mixed $value, string $fallback): string => ResolveSafeCssColorTokenAction::run($value, $fallback);
    $resolveOptionalHeaderColor = static function (mixed $value): ?string {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $resolvedValue = ResolveSafeCssColorTokenAction::run($value, 'transparent');

        return $resolvedValue === 'transparent' && strtolower(trim($value)) !== 'transparent'
            ? null
            : $resolvedValue;
    };

    $headerColor = $resolveOptionalHeaderColor($theme->getMeta('header_color'));
    $headerBackgroundColor = $resolveOptionalHeaderColor($theme->getMeta('header_background_color'));
    $mainBackgroundColor = $resolveOptionalHeaderColor($theme->getMeta('main_background_color'));
    $headerDarkColor = $resolveOptionalHeaderColor($theme->getMeta('header_dark_color'));
    $headerDarkBackgroundColor = $resolveOptionalHeaderColor($theme->getMeta('header_dark_background_color'));
    $mainDarkBackgroundColor = $resolveOptionalHeaderColor($theme->getMeta('main_dark_background_color'));

    $headerTokens = Frontend::getFrontendData('foundation.theme.tokens');
    $headerTokens = $headerTokens instanceof FoundationThemeTokensData ? $headerTokens : ResolveFoundationThemeTokensAction::run();
    $logos = filled($shellClass)
        ? SiteLogos::onThemePaper($site, (bool) $shellIsDark)
        : SiteLogos::on($site, $headerBackgroundColor ?? $headerTokens->headerBackground, $headerDarkBackgroundColor ?? $headerTokens->darkHeaderBackground);

    $navigation = trim(app(RenderHookRegistry::class)->renderAll(
        RenderHookLocation::HeaderAfter,
        ['menuItemClass' => $menuItemClass],
        scenario: 'theme-foundation-primary-navigation',
        target: 'capell::header.index',
    ));
@endphp

<style>
    :root {
        --header-height: {{ $theme->getMeta('header_height', '4.7rem') }};
        --color-header: {{ $headerColor ?? 'var(--foundation-body-fg)' }};
        --bg-color-header: {{ $headerBackgroundColor ?? 'var(--foundation-header-bg)' }};
        --bg-color-main: {{ $mainBackgroundColor ?? 'var(--foundation-page-bg)' }};
        --border-header: {{ $headerBorderColor ? $resolveHeaderColor($headerBorderColor, 'transparent') : 'transparent' }};
    }

    .dark:root {
        --color-header: {{ $headerDarkColor ?? 'var(--foundation-body-fg)' }};
        --bg-color-header: {{ $headerDarkBackgroundColor ?? 'var(--foundation-header-bg)' }};
        --bg-color-main: {{ $mainDarkBackgroundColor ?? 'var(--foundation-page-bg)' }};
        --border-header: {{ $headerDarkBorderColor ? $resolveHeaderColor($headerDarkBorderColor, 'transparent') : 'transparent' }};
    }

    /* The drop-downs follow the light or dark colours their links are drawn in. */
    #header #main-menu [role='menu'] {
        background: var(--foundation-surface-bg);
    }

    #header.has-hero:not(.header-sticky):has(.fixed, .sticky) {
        --header-bg-opacity: 0.8;
    }

    {!! SiteLogos::plateRules() !!}
</style>

{!! app(RenderHookRegistry::class)->renderAll(RenderHookLocation::HeaderBefore) !!}

@if ($usesAlpine)
    <script>
        window.capellSiteHeader = ({ scrollUp = false } = {}) => ({
            isDarkMode: document.documentElement.classList.contains('dark'),
            isNavigationOverlayOpen: false,
            scrollUp,
            isHidden: false,
            lastScrollY: 0,
            init() {
                if (this.scrollUp) {
                    this.lastScrollY = window.scrollY;
                    window.addEventListener(
                        'scroll',
                        () => {
                            const currentY = window.scrollY;
                            const delta = currentY - this.lastScrollY;
                            if (currentY <= 0) {
                                this.isHidden = false;
                            } else if (delta > 4) {
                                this.isHidden = true;
                            } else if (delta < -4) {
                                this.isHidden = false;
                            }
                            this.lastScrollY = currentY;
                        },
                        { passive: true },
                    );
                }

                this.$watch('isDarkMode', (value) => {
                    document.documentElement.classList.toggle('dark', value);
                    localStorage.theme = value ? 'dark' : 'light';
                });

                window.addEventListener('capell-navigation-menu-open-changed', (event) => {
                    this.isNavigationOverlayOpen = Boolean(event.detail?.open);
                });
            },
            toggleDarkMode() {
                this.isDarkMode = !this.isDarkMode;
            },
        });
    </script>
@endif

<header
    @if ($usesAlpine)
        x-data="window.capellSiteHeader({
                scrollUp: {{ $theme->scroll_up_header ? 'true' : 'false' }},
            })"
    @endif
    @class([
        $shellClass . ' theme-site-chrome' => filled($shellClass),
        'site-header',
        'capell-product-header transition-padding top-0 inset-x-0 z-50 flex min-h-[var(--header-height)] w-full text-[var(--color-header)] transition-transform duration-300 ease-in-out motion-reduce:transition-none xl:h-auto',
        'border-b border-[var(--border-header)]' => $headerBorderColor,
        'shadow-sm shadow-black/5 dark:shadow-black/20' => $headerShadow === 'subtle',
        'header-over-hero absolute' => $showHero && $headerOverHero && ! $theme->fixed_header && ! $theme->sticky_header && ! $theme->scroll_up_header,
        'header-sticky sticky top-0 inset-x-0 z-50' => $theme->sticky_header,
        'header-fixed fixed top-0 inset-x-0 z-50' => $theme->fixed_header,
        'header-scroll-up fixed top-0 inset-x-0 z-50' => $theme->scroll_up_header,
    ])
    id="header"
    @if ($usesAlpine)
        x-bind:class="{
            'h-screen': isNavigationOverlayOpen,
            '-translate-y-full': scrollUp && isHidden && ! isNavigationOverlayOpen,
        }"
    @endif
>
    <div
        @class([
        'capell-product-header__inner relative isolate w-full',
        $containerWidth->getContainerClass(),
    ])
        data-header-row
    >
        <div
            @class([
            'capell-product-header__brand relative',
        ])
        >
            <div
                class="max-w-[min(16rem,70vw)] min-w-0 xl:order-1 xl:w-full xl:max-w-[18rem]"
            >
                <a
                    href="{{ $site->siteDomain->url }}"
                    {{-- Only an image logo needs a label: a text logo is the link's name already. --}}
                    @if ($logos !== []) aria-label="{{ __('capell-frontend::generic.home') }}" @endif
                    @if ($usesWireNavigate) @wireNavigate @endif
                    class="capell-product-header__brand-link hover:text-primary focus:text-primary"
                >
                    @if ($logos !== [])
                        @foreach ($logos as $logo)
                            <x-capell::logo
                                :media="$logo['media']"
                                :class="trim('header-logo h-10 max-h-10 w-auto ' . $logo['class'])"
                            />
                        @endforeach
                    @else
                        <span
                            class="capell-product-header__logo-text header-logo-text"
                        >
                            {{ $site->translation->title }}
                        </span>
                    @endif
                </a>
            </div>
        </div>
        {!! $navigation !!}

        <div data-header-parts>
            <x-capell::layout.area area="header" />
        </div>

        {{-- A site without a menu has the switch too. --}}
        @if ($theme->getMeta('dark_mode_toggle') && ! str_contains($navigation, 'capell-header-scheme'))
            {{-- By name, so that view:cache can compile this view while Navigation is not installed yet. --}}
            <x-dynamic-component
                component="capell-navigation::header.scheme-switch"
                :uses-alpine="$usesAlpine"
            />
        @endif

        @if (! str_contains($navigation, 'data-header-menu'))
            <details class="capell-header-more">
                <summary
                    class="capell-product-menu-toggle"
                    aria-label="{{ __('capell-theme-foundation::generic.menu') }}"
                >
                    @svg('heroicon-m-bars-3', 'h-6 w-6')
                </summary>
                <div data-header-menu></div>
            </details>
        @endif
    </div>
</header>

@include('capell-theme-foundation::theme.partials.header-fit')
