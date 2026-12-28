{{-- Rows that open on their date, with up to three pictures beside them. --}}
@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;
    use Illuminate\Support\Carbon;

    $listed = data_get($section, 'resolvedResults.items', data_get($section, 'items', []));
    $pictures = [];

    foreach (is_array($section->pictures ?? null) ? $section->pictures : [] as $picture) {
        $safePictureUrl = is_array($picture) ? PublicUrlSanitizer::sanitize($picture['image'] ?? null) : null;

        if (filled($safePictureUrl) && count($pictures) < 3) {
            $pictures[] = ['url' => $safePictureUrl, 'alt' => (string) ($picture['alt'] ?? '')];
        }
    }

    $archiveUrl = data_get($section, 'resolvedResults.archiveUrl');
    $rowHeading = filled($section->heading ?? null) ? 'h3' : 'h2';
@endphp
<section
    @class(['theme-content-listing theme-content-listing--dated fs fs-dated', 'fs-pale' => ($section->tone ?? null) === 'pale'])
>
    <div @class(['fs-wrap', 'fs-dated__columns' => $pictures !== []])>
        <div>
            @include('capell-theme-foundation::theme.sections.partials.section-head', [
                'heading' => $section->heading ?? null,
                'summary' => $section->summary ?? null,
                'moreUrl' => $section->moreUrl ?? $archiveUrl,
                'moreLabel' => $section->moreLabel ?? __('capell-theme-foundation::results.archive'),
            ])

            <ul class="fs-rows">
                @foreach (is_iterable($listed) ? $listed : [] as $item)
                    @php
                        $safeItemUrl = PublicUrlSanitizer::sanitize($item['url'] ?? null);
                        $date = is_string($item['date'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}/', $item['date']) === 1
                            ? rescue(fn () => Carbon::parse($item['date']), null, false)
                            : null;
                        $plainDate = $date === null ? ($item['publishedDate'] ?? $item['date'] ?? $item['type'] ?? null) : null;
                    @endphp
                    <li @class(['fs-row', 'fs-row--dated' => $date !== null])>
                        @if ($date !== null)
                            <time
                                class="fs-row__date"
                                datetime="{{ $date->toDateString() }}"
                            >
                                <span>{{ $date->translatedFormat('j') }}</span>
                                <span>{{ $date->translatedFormat('M') }}</span>
                            </time>
                        @endif
                        <div>
                            @if (filled($plainDate))
                                <p class="fs-row__when">{{ $plainDate }}</p>
                            @endif
                            <{{ $rowHeading }} class="fs-subheading">
                                @if (filled($safeItemUrl))
                                    <a
                                        href="{{ $safeItemUrl }}"
                                        >{{ $item['title'] ?? '' }}</a
                                    >
                                @else
                                    {{ $item['title'] ?? '' }}
                                @endif
                            </{{ $rowHeading }}>
                            @if (filled($item['summary'] ?? null))
                                <p class="fs-text">{{ $item['summary'] }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            @include('capell-theme-foundation::theme.sections.results-pagination', ['section' => $section])
        </div>

        @if ($pictures !== [])
            <div
                class="fs-pictures"
                data-count="{{ count($pictures) }}"
            >
                @foreach ($pictures as $picture)
                    <x-capell::image-source
                        :image="$picture['url']"
                        alt="{{ $picture['alt'] }}"
                        width="800"
                        height="600"
                        loading="{{ $secondaryImageLoading ?? 'lazy' }}"
                        decoding="async"
                        sizes="(min-width: 1024px) 40vw, 100vw"
                    />
                @endforeach
            </div>
        @endif
    </div>
</section>
