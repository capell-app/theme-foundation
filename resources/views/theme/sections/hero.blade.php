{{-- The words sit on a panel over the picture; without a picture the hero is a plain page opening. --}}
@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;

    $safeMediaUrl = PublicUrlSanitizer::sanitize($section->mediaUrl ?? null);
@endphp
@if ($safeMediaUrl === null || $safeMediaUrl === '')
    @include('capell-theme-foundation::theme.sections.hero--page', ['section' => $section])
@else
    <section class="theme-hero fs fs-hero">
        <div class="fs-wrap">
            <div class="fs-hero__frame">
                <figure class="fs-hero__picture">
                    <x-capell::image-source
                        :image="$safeMediaUrl"
                        alt="{{ $section->mediaAlt ?? '' }}"
                        width="1600"
                        height="900"
                        loading="eager"
                        decoding="async"
                        fetchpriority="high"
                        sizes="(min-width: 1280px) 1216px, 100vw"
                    />
                </figure>
                <div class="fs-hero__panel">
                    @include('capell-theme-foundation::theme.sections.partials.hero-copy', ['section' => $section])
                </div>
            </div>
            @if (filled($section->credit ?? null))
                <p class="fs-credit">
                    @include('capell-theme-foundation::theme.sections.partials.credit', ['section' => $section])
                </p>
            @endif
        </div>
    </section>
@endif
