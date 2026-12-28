{{-- Who made the picture. A licence such as CC BY asks for the source, the licence and any change to be named. --}}
@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;

    $safeCreditUrl = PublicUrlSanitizer::sanitize($section->creditUrl ?? null);
    $safeLicenceUrl = PublicUrlSanitizer::sanitize($section->licenceUrl ?? null);
@endphp
@if (filled($safeCreditUrl))
    <a href="{{ $safeCreditUrl }}">{{ $section->credit }}</a>
@else
    {{ $section->credit }}
@endif
@if (filled($section->licence ?? null))
    @if (filled($safeLicenceUrl))
        <a href="{{ $safeLicenceUrl }}">{{ $section->licence }}</a>
    @else
        {{ $section->licence }}
    @endif
@endif
