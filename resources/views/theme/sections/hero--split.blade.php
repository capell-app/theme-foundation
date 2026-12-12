@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;

    $safeMediaUrl = PublicUrlSanitizer::sanitize($section->mediaUrl ?? null);
@endphp
<section
    class="theme-hero theme-hero--split border-b border-[var(--foundation-border)] bg-[var(--theme-surface)] dark:bg-[var(--foundation-section-bg)]"
>
    <div
        class="mx-auto grid max-w-7xl items-center gap-8 px-4 py-12 sm:px-6 lg:grid-cols-[0.95fr_1.05fr] lg:py-20"
    >
        <div class="space-y-5">
            @if ($section->eyebrow)
                <p class="text-base font-semibold text-[var(--foundation-muted-fg)]">
                    {{ $section->eyebrow }}
                </p>
            @endif

            <{{ $headingLevel ?? 'h1' }}
                class="max-w-4xl text-4xl leading-tight font-(family-name:--theme-heading-font) font-semibold text-[var(--foundation-heading-fg)] sm:text-5xl lg:text-6xl"
            >
                {{ $section->heading }}
            </{{ $headingLevel ?? 'h1' }}>

            @if ($section->summary)
                <p class="max-w-2xl text-base leading-8 text-[var(--foundation-muted-fg)] sm:text-lg">{{ $section->summary }}</p>
            @endif

            @if ($section->actions !== [])
                <div class="flex flex-wrap gap-3">
                    @foreach ($section->actions as $action)
                        @php
                            $safeActionUrl = PublicUrlSanitizer::sanitize($action['url'] ?? null);
                        @endphp

                        @continue($safeActionUrl === null)

                        <a
                            href="{{ $safeActionUrl }}"
                            class="{{ ($action['style'] ?? 'primary') === 'secondary' ? 'border border-[var(--foundation-border)] text-[var(--foundation-body-fg)] hover:border-[var(--foundation-heading-fg)]' : 'bg-[var(--foundation-primary-action)] text-[var(--foundation-primary-action-fg)] hover:opacity-90' }} rounded-[var(--foundation-radius)] px-5 py-3 text-sm font-medium transition"
                        >
                            {{ $action['label'] }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($safeMediaUrl)
            <figure
                class="overflow-hidden rounded-[var(--foundation-radius-lg)] border border-[var(--foundation-border)] bg-[var(--foundation-card-bg)] shadow-sm"
            >
                <x-capell::image-source
                    :image="$safeMediaUrl"
                    alt="{{ $section->mediaAlt ?? '' }}"
                    width="1200"
                    height="750"
                    loading="eager"
                    decoding="async"
                    fetchpriority="high"
                    sizes="(min-width: 1024px) 50vw, 100vw"
                    class="aspect-[16/10] w-full object-cover"
                />
            </figure>
        @endif
    </div>
</section>
