<section class="theme-cta theme-cta--inline fs fs-join">
    <div class="fs-wrap fs-join__row">
        <div>
            @if (filled($section->heading ?? null))
                <h2 class="fs-heading">{{ $section->heading }}</h2>
            @endif
            @if (filled($section->summary ?? null))
                <p class="fs-intro">{{ $section->summary }}</p>
            @endif
        </div>
        @include('capell-theme-foundation::theme.sections.partials.actions', ['actions' => $section->actions ?? null])
    </div>
</section>
