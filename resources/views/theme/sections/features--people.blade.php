{{-- Names with their initials, so a team needs no portraits. --}}
@php
    $features = array_values(array_filter(is_array($section->features ?? null) ? $section->features : [], is_array(...)));
@endphp
<section
    @class(['theme-features theme-features--people fs fs-people', 'fs-pale' => ($section->tone ?? null) === 'pale'])
>
    <div class="fs-wrap fs-beside">
        @include('capell-theme-foundation::theme.sections.partials.section-head', ['heading' => $section->heading ?? null, 'summary' => $section->summary ?? null])

        @if ($features !== [])
            <ul class="fs-people__list">
                @foreach ($features as $feature)
                    @php
                        $personName = trim((string) ($feature['title'] ?? ''));
                        $initials = collect(preg_split('/\s+/u', $personName) ?: [])
                            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)));
                    @endphp
                    <li>
                        @if ($personName !== '')
                            <span
                                class="fs-people__initials"
                                aria-hidden="true"
                                >{{ $initials->count() > 1 ? $initials->first() . $initials->last() : $initials->first() }}</span
                            >
                        @endif
                        <span>
                            <span
                                class="fs-people__name"
                                >{{ $personName }}</span
                            >
                            @if (filled($feature['description'] ?? $feature['summary'] ?? null))
                                <span
                                    class="fs-people__role"
                                    >{{ $feature['description'] ?? $feature['summary'] }}</span
                                >
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
