{{-- Short facts side by side: a small label with the fact below it. A title on its own is the fact. --}}
@php
    $features = array_values(array_filter(is_array($section->features ?? null) ? $section->features : [], is_array(...)));
    $facts = array_map(static fn (array $feature): mixed => $feature['description'] ?? $feature['summary'] ?? null, $features);
@endphp
<section class="theme-features theme-features--strip fs fs-strip">
    <div class="fs-wrap">
        @include('capell-theme-foundation::theme.sections.partials.section-head', ['heading' => $section->heading ?? null, 'summary' => $section->summary ?? null])

        @if ($features !== [])
            <ul
                class="fs-grid"
                data-remainder="{{ count($features) === 1 ? 'only' : count($features) % 3 }}"
            >
                @foreach ($features as $feature)
                    <li>
                        @if (filled($feature['title'] ?? null))
                            <span
                                class="{{ filled($facts[$loop->index]) ? 'fs-strip__label' : 'fs-strip__value' }}"
                                >{{ $feature['title'] }}</span
                            >
                        @endif
                        @if (filled($facts[$loop->index]))
                            <span
                                class="fs-strip__value"
                                >{{ $facts[$loop->index] }}</span
                            >
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
