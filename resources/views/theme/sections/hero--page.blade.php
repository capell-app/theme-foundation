{{-- The opening of an inner page: the way back, the title, a short lead and an optional wide picture. --}}
@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;

    $safeMediaUrl = PublicUrlSanitizer::sanitize($section->mediaUrl ?? null);
    $trail = [];

    foreach (is_array($section->trail ?? null) ? $section->trail : [] as $crumb) {
        $safeCrumbUrl = is_array($crumb) ? PublicUrlSanitizer::sanitize($crumb['url'] ?? null) : null;

        if (filled($safeCrumbUrl) && filled($crumb['label'] ?? null)) {
            $trail[] = ['url' => $safeCrumbUrl, 'label' => $crumb['label']];
        }
    }
@endphp
<section class="theme-hero fs fs-opening">
    <div class="fs-wrap">
        @if ($trail !== [])
            <nav
                class="fs-trail"
                aria-label="{{ __('capell-frontend::generic.breadcrumbs') }}"
            >
                <ol>
                    @foreach ($trail as $crumb)
                        <li>
                            <a
                                href="{{ $crumb['url'] }}"
                                >{{ $crumb['label'] }}</a
                            >
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

        <div class="fs-opening__copy">
            @include('capell-theme-foundation::theme.sections.partials.hero-copy', ['section' => $section])
        </div>

        @if (filled($safeMediaUrl))
            <figure class="fs-opening__picture">
                <x-capell::image-source
                    :image="$safeMediaUrl"
                    alt="{{ $section->mediaAlt ?? '' }}"
                    width="1600"
                    height="700"
                    loading="eager"
                    decoding="async"
                    fetchpriority="high"
                    sizes="(min-width: 1280px) 1216px, 100vw"
                />
                @if (filled($section->credit ?? null))
                    <figcaption class="fs-credit">
                        @include('capell-theme-foundation::theme.sections.partials.credit', ['section' => $section])
                    </figcaption>
                @endif
            </figure>
        @endif
    </div>
</section>
