@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;

    $safeArchiveUrl = PublicUrlSanitizer::sanitize(data_get($section, 'resolvedResults.archiveUrl'));
@endphp
<section
    class="theme-content-listing theme-content-listing--rows border-b border-[var(--foundation-border)] bg-[var(--theme-surface)] dark:bg-[var(--foundation-section-bg)]"
>
    <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:py-16">
        <div class="mb-8">
            <h2
                class="text-3xl leading-tight font-(family-name:--theme-heading-font) font-semibold text-[var(--foundation-heading-fg)] sm:text-4xl"
            >
                {{ $section->heading }}
            </h2>
            @if ($section->summary)
                <p class="mt-3 max-w-2xl text-base leading-7 text-[var(--foundation-muted-fg)]">{{ $section->summary }}</p>
            @endif
        </div>

        @if (filled($safeArchiveUrl))
            <a
                href="{{ $safeArchiveUrl }}"
                class="mb-8 inline-flex min-h-11 items-center font-semibold text-[var(--foundation-body-fg)] underline underline-offset-4"
            >
                {{ __('capell-theme-foundation::results.archive') }}
            </a>
        @endif

        <div class="divide-y divide-[var(--foundation-border)]">
            @foreach (data_get($section, 'resolvedResults.items', data_get($section, 'items', [])) as $item)
                @php
                    $safeItemUrl = PublicUrlSanitizer::sanitize($item['url'] ?? null);
                    $safeItemImage = PublicUrlSanitizer::sanitize($item['image'] ?? null);
                @endphp
                <{{ $safeItemUrl ? 'a' : 'span' }}
                    @if ($safeItemUrl) href="{{ $safeItemUrl }}" @endif
                    class="group flex items-center gap-5 py-5 transition first:pt-0 last:pb-0"
                >
                    @if (! empty($safeItemImage))
                        <x-capell::image-source
                            :image="$safeItemImage"
                            alt=""
                            width="160"
                            height="120"
                            loading="{{ $secondaryImageLoading ?? 'lazy' }}"
                            decoding="async"
                            sizes="160px"
                            class="aspect-[4/3] w-28 shrink-0 rounded-[var(--foundation-radius-lg)] object-cover sm:w-40"
                        />
                    @endif

                    <span class="block min-w-0 flex-1">
                        @if (filled($item['type'] ?? $item['publishedDate'] ?? null))
                            <span
                                class="text-xs font-medium text-[var(--foundation-muted-fg)]"
                            >
                                {{ $item['type'] ?? $item['publishedDate'] ?? '' }}
                            </span>
                        @endif
                        <span
                            class="mt-1 block text-lg font-semibold text-[var(--foundation-heading-fg)] group-hover:underline"
                        >
                            {{ $item['title'] }}
                        </span>
                        @if (! empty($item['summary']))
                            <span
                                class="mt-1 block text-base leading-7 text-[var(--foundation-muted-fg)]"
                            >
                                {{ $item['summary'] }}
                            </span>
                        @endif
                    </span>
                </{{ $safeItemUrl ? 'a' : 'span' }}>
            @endforeach
        </div>
        @include('capell-theme-foundation::theme.sections.results-pagination', ['section' => $section])
    </div>
</section>
