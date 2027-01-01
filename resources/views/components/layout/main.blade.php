{{-- @blaze-standard-compiler: this class-backed view is rendered by Laravel, not invoked as a Blaze function. --}}
@php
    use Capell\Core\Contracts\Pageable;
    use Capell\Core\Enums\ContentStructure;
    use Capell\Core\Support\Security\PublicUrlSanitizer;
    use Capell\FoundationTheme\Actions\BuildPageContentRenderDataAction;
    use Capell\FoundationTheme\Actions\ResolveSafeCssColorTokenAction;
    use Capell\Frontend\Actions\GetLayoutContainerWidthAction;
    use Capell\Frontend\Data\MainContentRenderHookData;
    use Capell\Frontend\Enums\RenderHookLocation;
    use Capell\Frontend\Facades\Frontend;
    use Capell\Frontend\Support\Render\RenderHookRegistry;

    $layoutNeighborLinks ??= null;
    $themeModel ??= Frontend::theme();
    $previousPage ??= $layoutNeighborLinks?->previousPage;
    $nextPage ??= $layoutNeighborLinks?->nextPage;
    $finalCta ??= $page->getMeta('final_cta');
    $safeFinalCtaUrl = is_array($finalCta) ? PublicUrlSanitizer::sanitize($finalCta['url'] ?? null) : null;
    $pageContentRenderData ??= BuildPageContentRenderDataAction::run(
        page: $page,
        pageContents: ['title', 'content'],
        showPageTitle: true,
        layout: $layout,
    );
    $themeData = is_array($theme) ? $theme : [];
    $isError = Frontend::isError();
    $contentContainerClass = GetLayoutContainerWidthAction::run()->getContainerClass();

    $mainContentHookData = new MainContentRenderHookData(
        layout: $layout,
        page: $page,
        pageSlot: $pageSlot,
        theme: $themeData,
        containerClass: $containerClass,
        mainClass: $mainClass,
        mainContainerClass: $mainContainerClass,
        layoutNeighborLinks: $layoutNeighborLinks,
        publicRenderData: $publicRenderData ?? null,
    );

    $mainContentHookOutput = app(RenderHookRegistry::class)->renderAll(
        RenderHookLocation::MainContent,
        $mainContentHookData,
        scenario: 'frontend-main-layout',
        target: 'capell::layout.main',
    );

    // Without a chosen colour the page follows the theme's own page colour, as the header does.
    $resolveMainBackgroundColor = static function (string $key) use ($themeModel): string {
        $color = ResolveSafeCssColorTokenAction::run($themeModel->getMeta($key), 'transparent');

        return $color === 'transparent' ? 'var(--foundation-page-bg)' : $color;
    };
@endphp

<style>
    :root,
    .capell-layout-main {
        --bg-color-main: {{ $resolveMainBackgroundColor('main_background_color') }};
    }

    .dark:root,
    .dark .capell-layout-main {
        --bg-color-main: {{ $resolveMainBackgroundColor('main_dark_background_color') }};
    }
</style>

<main
    id="main"
    @class([
        'capell-layout-main',
        'relative z-0 flex min-h-full flex-1 flex-col overflow-x-clip bg-[var(--bg-color-main)] lg:!min-h-0',
        $themeData['meta']['main_class'] ?? '',
        $mainClass ?? '',
    ])
>
    {{-- format-ignore-start --}}
    @if ($isError)
        <div class="capell-error-page mx-auto w-full max-w-7xl px-4 sm:px-6">
    @endif
    <div @class([
        'grow',
        $mainContainerClass => (bool) $mainContainerClass,
    ])>
        @if ($mainContentHookOutput !== '')
            {!! $mainContentHookOutput !!}
        @else
            {{-- Page content without layout containers shares the header and footer container so all three align. --}}
            <div @class([
                'capell-layout-main__content w-full',
                $contentContainerClass => ! $isError,
            ])>
                <x-capell::content
                    class="py-10"
                    :content="$pageContentRenderData->contentStructure === ContentStructure::Blocks ? $pageContentRenderData->blocks : ($pageContentRenderData->content ?? '')"
                    :content-type="$pageContentRenderData->contentStructure"
                    :title="$pageContentRenderData->title ?? ''"
                    :heading="$pageContentRenderData->heading?->ifFormatted()"
                    :lead="$pageContentRenderData->heroText"
                    heading-tag="h1"
                />
            </div>
        @endif

        @if ($pageSlot && ! $mainContentHookData->slotRendered)
            {{ $pageSlot }}
            @php
                $mainContentHookData->slotRendered = true;
            @endphp
        @endif

        @if (! $mainContentHookData->pageContentWidgetRendered && ($previousPage instanceof Pageable || $nextPage instanceof Pageable))
            <nav
                class="capell-neighbor-links-mobile px-6 pb-12"
                aria-label="{{ __('capell-theme-foundation::generic.page_navigation') }}"
            >
                <div class="neighbor-links">
                    @if ($previousPage)
                        <x-capell::page.neighbor-link
                            :neighbor-page="$previousPage"
                            neighbor="previous"
                        />
                    @endif

                    @if ($nextPage)
                        <x-capell::page.neighbor-link
                            :neighbor-page="$nextPage"
                            neighbor="next"
                        />
                    @endif
                </div>
            </nav>
        @endif

        @if (is_array($finalCta) && filled($finalCta['title'] ?? null))
            <section class="capell-final-cta mx-auto mb-12 mt-4 max-w-7xl px-6">
                <div class="capell-final-cta-panel">
                    <div>
                        @if (filled($finalCta['kicker'] ?? null))
                            <p class="capell-section-kicker">
                                {{ $finalCta['kicker'] }}
                            </p>
                        @endif

                        <h2>{{ $finalCta['title'] }}</h2>

                        @if (filled($finalCta['summary'] ?? null))
                            <p>{{ $finalCta['summary'] }}</p>
                        @endif
                    </div>

                    @if (filled($safeFinalCtaUrl) && filled($finalCta['label'] ?? null))
                        <a
                            href="{{ $safeFinalCtaUrl }}"
                            class="capell-final-cta-link"
                            @wireNavigate
                        >
                            {{ $finalCta['label'] }}
                        </a>
                    @endif
                </div>
            </section>
        @endif
    </div>

    {{-- Layout-native pages render the recovery hooks straight after the page content, before the footer. --}}
    @if ($isError)
        {{-- A layout that rendered the recovery hooks after its page content records it in frontend data. --}}
        @unless (Frontend::getFrontendData('layout-builder.error-recovery-rendered') === true)
            <div class="capell-error-recovery">
                {!! app(RenderHookRegistry::class)->renderAll(
                    RenderHookLocation::AfterContent,
                    $mainContentHookData,
                    scenario: 'frontend-main-layout',
                    target: 'capell::layout.main',
                ) !!}
            </div>
        @endunless
        </div>
    @else
        {!! app(RenderHookRegistry::class)->renderAll(
            RenderHookLocation::AfterContent,
            $mainContentHookData,
            scenario: 'frontend-main-layout',
            target: 'capell::layout.main',
        ) !!}
    @endif
    {{-- format-ignore-end --}}
</main>
