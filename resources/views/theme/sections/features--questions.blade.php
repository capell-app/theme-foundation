{{-- Questions that open to their answer without any script. --}}
@php
    $features = array_values(array_filter(is_array($section->features ?? null) ? $section->features : [], is_array(...)));
@endphp
<section
    @class(['theme-features theme-features--questions fs fs-questions', 'fs-pale' => ($section->tone ?? null) === 'pale'])
>
    <div class="fs-wrap fs-beside">
        @include('capell-theme-foundation::theme.sections.partials.section-head', ['heading' => $section->heading ?? null, 'summary' => $section->summary ?? null])

        @if ($features !== [])
            <div>
                @foreach ($features as $feature)
                    <details>
                        <summary>{{ $feature['title'] ?? '' }}</summary>
                        <p>{{ $feature['description'] ?? $feature['summary'] ?? '' }}</p>
                    </details>
                @endforeach
            </div>
        @endif
    </div>
</section>
