@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;

    $safeMoreUrl = PublicUrlSanitizer::sanitize($moreUrl ?? null);
@endphp
@if (filled($heading ?? null) || filled($summary ?? null) || (filled($safeMoreUrl) && filled($moreLabel ?? null)))
    <div class="fs-head">
        <div>
            @if (filled($heading ?? null))
                <h2 class="fs-heading">{{ $heading }}</h2>
            @endif
            @if (filled($summary ?? null))
                <p class="fs-intro">{{ $summary }}</p>
            @endif
        </div>
        @if (filled($safeMoreUrl) && filled($moreLabel ?? null))
            <a
                class="fs-more"
                href="{{ $safeMoreUrl }}"
                >{{ $moreLabel }}</a
            >
        @endif
    </div>
@endif
