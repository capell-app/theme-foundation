@php
    use Capell\Core\Models\Language;
    use Capell\FoundationTheme\Actions\ResolveFoundationThemeTokensAction;
    use Capell\FoundationTheme\Data\FoundationThemeTokensData;
    use Capell\Frontend\Data\Assets\RenderedFrontendResourcesData;
    use Capell\Frontend\Enums\RenderHookLocation;
    use Capell\Frontend\Facades\Frontend;
    use Capell\Frontend\Support\Render\RenderHookRegistry;
    use Capell\Frontend\Support\Security\JsonLdScriptSanitizer;
    use Capell\Frontend\Support\Security\PublicLivewireScripts;

    $preparedThemeTokens = Frontend::getFrontendData('foundation.theme.tokens');
    $themeTokens = $preparedThemeTokens instanceof FoundationThemeTokensData
        ? $preparedThemeTokens
        : ResolveFoundationThemeTokensAction::run();

    $site = Frontend::site();
    $siteMeta = $site?->meta ?? [];
    $metaSchema = data_get($siteMeta, 'meta_schema');
    $customMetaSchema = data_get($siteMeta, 'custom_meta_schema');
    $language = Frontend::language();
    $languageCode = $language?->code ?: app()->getLocale();
    $textDirection = $language?->direction() ?? Language::directionForCode((string) $languageCode);
    $runtimeManifest ??= null;
    $usesLivewire = $runtimeManifest?->usesLivewire ?? ($livewireEnabled ?? false);

    $bodyClass ??= null;
    $renderedFrontendResources = Frontend::getFrontendData('renderedFrontendResources');
@endphp

<!DOCTYPE html>
<html
    class="h-full"
    lang="{{ str_replace('_', '-', (string) $languageCode) }}"
    dir="{{ $textDirection }}"
    data-carousel-label-carousel="{{ __('capell-theme-foundation::generic.carousel') }}"
    data-carousel-label-go-to-slide="{{ __('capell-theme-foundation::generic.carousel_go_to_slide') }}"
    data-carousel-label-next-slide="{{ __('capell-theme-foundation::generic.next_slide') }}"
    data-carousel-label-pause="{{ __('capell-theme-foundation::generic.pause_carousel') }}"
    data-carousel-label-play="{{ __('capell-theme-foundation::generic.play_carousel') }}"
    data-carousel-label-previous-slide="{{ __('capell-theme-foundation::generic.previous_slide') }}"
    data-carousel-label-slide="{{ __('capell-theme-foundation::generic.carousel_slide') }}"
    data-motion-intensity="{{ $themeTokens->motionIntensity }}"
>
    <x-capell::app.head
        :livewire-enabled="$usesLivewire"
        :runtime-manifest="$runtimeManifest"
        :asset-manifest="$assetManifest ?? null"
    />

    <body
        @class([
        'site-app-body',
        'layout-' . $layout->key,
        $layout->getMeta('body_class'),
        $theme->getMeta('body_class'),
        $bodyClass ?? 'min-h-screen min-w-[320px] overflow-x-clip font-sans leading-normal font-normal text-gray-800 antialiased dark:bg-gray-950 dark:text-gray-100',
    ])
    >
        {{ $slot }}

        @if ($renderedFrontendResources instanceof RenderedFrontendResourcesData)
            {!! $renderedFrontendResources->bodyEndHtml !!}

            @if ($renderedFrontendResources->lazyRuntimePayload !== [])
                <script
                    type="application/json"
                    data-capell-widget-assets
                >
                    {!! json_encode($renderedFrontendResources->lazyRuntimePayload, JSON_THROW_ON_ERROR) !!}
                </script>
            @endif
        @endif

        {!! app(RenderHookRegistry::class)->renderAll(RenderHookLocation::BodyEnd) !!}

        @stack('scripts')

        @yield('scripts')

        @if ($usesLivewire)
            {{-- Frontend renders the runtime tag with an empty CSRF token, so the shared HTML cache can store the page. An older Frontend keeps the stock tag. --}}
            @if (class_exists(PublicLivewireScripts::class))
                {!! PublicLivewireScripts::render() !!}
            @else
                @livewireScripts
            @endif
        @endif

        @if ($metaSchema)
            @foreach ($metaSchema as $schema)
                <x-dynamic-component :component="$schema" />
            @endforeach
        @endif

        @if ($customMetaSchema)
            <script type="application/ld+json">
                {!! JsonLdScriptSanitizer::sanitize((string) $customMetaSchema) !!}
            </script>
        @endif
    </body>
</html>
