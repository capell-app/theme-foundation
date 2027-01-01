{{-- The block's own heading and words. Where it has none, the form below says its name and its description. --}}
@php
    $heading = $section->heading ?? null;
    $summary = $section->summary ?? null;
@endphp
@if (filled($heading) || filled($summary))
    <div class="mb-8">
        @if (filled($heading))
            <h2
                class="text-3xl leading-tight font-(family-name:--theme-heading-font) font-semibold text-[var(--foundation-heading-fg)] sm:text-4xl"
            >
                {{ $heading }}
            </h2>
        @endif
        @if (filled($summary))
            <p class="mt-3 max-w-2xl text-base leading-7 text-[var(--foundation-muted-fg)]">
                {{ $summary }}
            </p>
        @endif
    </div>
@endif
