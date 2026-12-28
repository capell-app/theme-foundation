{{-- One person's words, set large. --}}
@php
    $quoted = array_values(array_filter(is_array($section->items ?? null) ? $section->items : [], is_array(...)));
@endphp
<section
    @class(['theme-quote fs fs-quote', 'fs-pale' => ($section->tone ?? null) === 'pale'])
>
    <div class="fs-wrap">
        @include('capell-theme-foundation::theme.sections.partials.section-head', ['heading' => $section->heading ?? null, 'summary' => $section->summary ?? null])
        @foreach ($quoted as $item)
            <figure>
                <blockquote>
                    {{ $item['quote'] ?? $item['summary'] ?? '' }}
                </blockquote>
                @if (filled($item['title'] ?? $item['name'] ?? $item['logo'] ?? null))
                    <figcaption>
                        {{ implode(', ', array_filter([$item['title'] ?? $item['name'] ?? $item['logo'], $item['metric'] ?? null], filled(...))) }}
                    </figcaption>
                @elseif (filled($item['metric'] ?? null))
                    <figcaption>{{ $item['metric'] }}</figcaption>
                @endif
            </figure>
        @endforeach
    </div>
</section>
