@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;

    $features = array_values(array_filter(is_array($section->features ?? null) ? $section->features : [], is_array(...)));
    $tileHeading = filled($section->heading ?? null) ? 'h3' : 'h2';
@endphp
<section
    @class(['theme-features fs fs-features', 'fs-pale' => ($section->tone ?? null) === 'pale'])
>
    <div class="fs-wrap">
        @include('capell-theme-foundation::theme.sections.partials.section-head', ['heading' => $section->heading ?? null, 'summary' => $section->summary ?? null])

        @if ($features !== [])
            <div
                class="fs-grid"
                data-remainder="{{ count($features) === 1 ? 'only' : count($features) % 3 }}"
            >
                @foreach ($features as $feature)
                    @php
                        $safeFeatureImage = PublicUrlSanitizer::sanitize($feature['image'] ?? null);
                        $safeFeatureUrl = PublicUrlSanitizer::sanitize($feature['url'] ?? null);
                    @endphp
                    <div
                        @class(['fs-tile', 'fs-tile--words' => blank($safeFeatureImage)])
                    >
                        @if (filled($safeFeatureImage))
                            <x-capell-block-library::picture-link
                                :url="filled($feature['link_label'] ?? null) ? $safeFeatureUrl : null"
                            >
                                <x-capell::image-source
                                    :image="$safeFeatureImage"
                                    alt="{{ $feature['image_alt'] ?? $feature['title'] ?? '' }}"
                                    width="800"
                                    height="600"
                                    loading="{{ $secondaryImageLoading ?? 'lazy' }}"
                                    decoding="async"
                                    sizes="(min-width: 768px) 33vw, 100vw"
                                />
                            </x-capell-block-library::picture-link>
                        @endif
                        @if (filled($feature['type'] ?? null))
                            <p class="fs-kicker">{{ $feature['type'] }}</p>
                        @endif
                        @if (filled($feature['title'] ?? null))
                            <{{ $tileHeading }} class="fs-subheading">
                                {{ $feature['title'] }}
                            </{{ $tileHeading }}>
                        @endif
                        @if (filled($feature['description'] ?? $feature['summary'] ?? null))
                            <p class="fs-text">{{ $feature['description'] ?? $feature['summary'] }}</p>
                        @endif
                        @if (filled($safeFeatureUrl) && filled($feature['link_label'] ?? null))
                            <a
                                class="fs-more"
                                href="{{ $safeFeatureUrl }}"
                                >{{ $feature['link_label'] }}</a
                            >
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
