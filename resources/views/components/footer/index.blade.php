{{-- @blaze-standard-compiler: class-backed views also render directly through Laravel. --}}
@php
    use Capell\FoundationTheme\Actions\ResolveFoundationThemeTokensAction;
    use Capell\FoundationTheme\Actions\ResolveSafeCssColorTokenAction;
    use Capell\FoundationTheme\Data\FoundationThemeTokensData;
    use Capell\FoundationTheme\Support\SiteLogos;
    use Capell\FoundationTheme\View\Components\Footer\Index as FooterComponent;
    use Capell\Frontend\Actions\RenderHtmlContentAction;
    use Capell\Frontend\Facades\Frontend;

    if (! isset($hasFooterMenu)) {
        foreach (get_object_vars(new FooterComponent) as $footerVariable => $footerValue) {
            ${$footerVariable} = $footerValue;
        }
    }

    $theme ??= Frontend::theme();
    $footerTokens = Frontend::getFrontendData('foundation.theme.tokens');
    $footerColors = $footerTokens instanceof FoundationThemeTokensData ? $footerTokens : ResolveFoundationThemeTokensAction::run();
    $footerShadow = $footerColors->footerShadow;
    // Every new theme stores the neutral footer colours, and earlier ones the teal ones. Nobody chose those, so the footer
    // follows the colour set of the site.
    $legacyFooterDefaults = ['#edf2ee', '#cfd9d3', '#244c43', '#0b1716', '#31423c', '#dceae5', '#f5f5f4', '#e7e5e4', '#44403c', '#1c1a19', '#2e2b29', '#d6d3d1'];
    $resolveFooterColor = static function (string $key, string $fallback) use ($theme, $legacyFooterDefaults): string {
        $stored = $theme?->getMeta($key) ?? $fallback;
        $stored = is_string($stored) && in_array(strtolower(trim($stored)), $legacyFooterDefaults, true) ? $fallback : $stored;

        return ResolveSafeCssColorTokenAction::run($stored, $fallback);
    };
    $logos = filled($shellClass ?? null)
        ? SiteLogos::onThemePaper($site, (bool) ($shellIsDark ?? false))
        : SiteLogos::on($site, $resolveFooterColor('footer_background_color', $footerColors->mutedBackground), $resolveFooterColor('footer_dark_background_color', $footerColors->darkSurfaceBackground));
@endphp

<style>
    :root {
        --color-footer: {{ $resolveFooterColor('footer_color', $footerColors->bodyTextColor ?? '#44403c') }};
        --color-footer-heading: var(--color-footer);
        --color-footer-muted: color-mix(in srgb, var(--color-footer), var(--bg-color-footer) 14%);
        --color-footer-link: var(--color-footer);
        --bg-color-footer: {{ $resolveFooterColor('footer_background_color', $footerColors->mutedBackground) }};
        --bg-color-footer-panel: color-mix(in srgb, var(--bg-color-footer), var(--color-footer) 4%);
        --bg-color-footer-muted: color-mix(in srgb, var(--bg-color-footer), var(--color-footer) 7%);
        --border-color-footer: {{ $resolveFooterColor('footer_border_color', $footerColors->borderColor) }};
    }

    .dark:root {
        --color-footer: {{ $resolveFooterColor('footer_dark_color', $footerColors->darkBodyTextColor ?? '#d6d3d1') }};
        --color-footer-heading: color-mix(in srgb, var(--color-footer), #ffffff 10%);
        --color-footer-muted: color-mix(in srgb, var(--color-footer), var(--bg-color-footer) 24%);
        --color-footer-link: color-mix(in srgb, var(--color-footer), #ffffff 6%);
        --bg-color-footer: {{ $resolveFooterColor('footer_dark_background_color', $footerColors->darkSurfaceBackground) }};
        --bg-color-footer-panel: color-mix(in srgb, var(--bg-color-footer), #ffffff 5%);
        --bg-color-footer-muted: color-mix(in srgb, var(--bg-color-footer), #ffffff 8%);
        --border-color-footer: {{ $resolveFooterColor('footer_dark_border_color', $footerColors->darkBorderColor) }};
    }

    {!! SiteLogos::plateRules() !!}
</style>

<button
    type="button"
    class="capell-scroll-top site-scroll-top scroll-top sticky bottom-0 start-full z-999 hidden h-11 w-11 -translate-x-6 rtl:translate-x-6 items-center justify-center rounded-t-lg transition motion-reduce:transition-none"
    aria-label="{{ __('capell-theme-foundation::generic.scroll_to_top') }}"
    title="{{ __('capell-theme-foundation::generic.scroll_to_top') }}"
    onclick="
        window.scrollTo({
            top: 0,
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        })
    "
>
    @svg('heroicon-o-chevron-up', 'h-6 w-6', ['aria-hidden' => 'true'])
</button>
<footer
    id="footer"
    @class([
        ($shellClass ?? null) . ' theme-site-chrome' => filled($shellClass ?? null),
        'capell-product-footer z-0 bg-[var(--bg-color-footer)] text-sm text-[var(--color-footer)]',
        'capell-product-footer--shadow' => $footerShadow,
        'border-t border-[var(--border-color-footer)]' => $footerDividerColor,
    ])
>
    <h2 class="sr-only">{{ __('capell-theme-foundation::generic.footer') }}</h2>

    <div
        @class([
        'capell-product-footer__inner @container flex-wrap',
        'py-6 lg:py-7' => $footerSpacing === 'compact',
        'py-8 lg:py-10' => $footerSpacing === 'default' && ! $hasFooterPrimaryContent,
        'py-10 lg:py-12' => $footerSpacing === 'default' && $hasFooterPrimaryContent,
        'py-12 lg:py-14' => $footerSpacing === 'comfortable' && ! $hasFooterPrimaryContent,
        'py-14 lg:py-16' => $footerSpacing === 'comfortable' && $hasFooterPrimaryContent,
        $containerWidth->getContainerClass(),
    ])
    >
        <div
            @class([
            'capell-product-footer__primary px-0 py-0',
            'flex justify-center' => ! $hasFooterPrimaryContent,
            'grid gap-x-10 gap-y-10 lg:grid-cols-12' => $hasFooterPrimaryContent,
        ])
        >
            <x-capell::footer.site-info
                :$site
                :$contactPage
                :$logos
                @class([
                    'max-w-xl text-center' => ! $hasFooterPrimaryContent,
                    'order-1 text-start lg:col-span-4 lg:pe-8 xl:col-span-3' => $hasFooterPrimaryContent,
                ])
            />

            @if ($hasFooterPrimaryContent)
                <div
                    class="capell-product-footer__content order-2 lg:col-span-8 xl:col-span-9"
                >
                    <div class="capell-product-footer__blocks">
                        @if ($hasFooterMenu)
                            <x-capell::footer.menu
                                :$headingClass
                                :items="$footerMenuItems"
                            />
                        @endif

                        @if ($hasLatestFooterPages)
                            <x-capell::footer.latest-pages
                                :$headingClass
                                :pages="$latestFooterPages"
                                :linked-pages="$latestFooterPageLinks"
                            />
                        @endif

                        {!! $footerRenderHooks !!}
                    </div>
                </div>
            @endif
        </div>

        <x-capell::layout.area area="footer" />
    </div>

    @if ($relatedSites->isNotEmpty())
        <div
            @class([
            '@container pb-8 lg:pb-10',
            $containerWidth->getContainerClass(),
        ])
        >
            <x-capell::footer.related-sites :$relatedSites />
        </div>
    @endif

    @if ($subFooterMenuItems?->isNotEmpty() || filled($footerCopy) || count($siteLanguages) > 1)
        <div class="bg-[var(--bg-color-footer-muted)]">
            <x-capell::footer.sub-footer
                :items="$subFooterMenuItems"
                :$siteLanguages
                class="sub-footer"
            >
                @if (filled($footerCopy))
                    {{
                        RenderHtmlContentAction::run(Lang::get($footerCopy, [
                            'name' => e($footerName),
                            'year' => date('Y'),
                        ]))
                    }}
                @endif
            </x-capell::footer.sub-footer>
        </div>
    @endif
</footer>

@include('capell::partials.svg-sprite')
