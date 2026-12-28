@if (filled($section->eyebrow ?? null))
    <p class="fs-kicker">{{ $section->eyebrow }}</p>
@endif

@if (filled($section->heading ?? null))
    <{{ $headingLevel ?? 'h1' }}
        class="fs-title"
        >{{ $section->heading }}</{{ $headingLevel ?? 'h1' }}
    >
@endif

@if (filled($section->summary ?? null))
    <p class="fs-lead">{{ $section->summary }}</p>
@endif

@include('capell-theme-foundation::theme.sections.partials.actions', ['actions' => $section->actions ?? null])
