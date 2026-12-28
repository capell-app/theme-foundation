@php
    // A row that was added in the editor and left empty holds nothing to show.
    $addressLines = array_values(array_filter(is_array($section->address_lines ?? null) ? $section->address_lines : [], fn (mixed $line): bool => is_scalar($line) && trim((string) $line) !== ''));
    $openingRows = array_values(array_filter(is_array($section->opening_rows ?? null) ? $section->opening_rows : [], fn (mixed $row): bool => is_array($row) && filled($row['day'] ?? null)));
    $answerTime = is_string($section->answer_time ?? null) ? trim($section->answer_time) : '';
    $factHeading = filled($section->heading ?? null) ? 'h3' : 'h2';
    // An address on its own needs no heading; beside other facts each one says what it is.
    $namesAddress = $openingRows !== [] || $answerTime !== '';
    $formHandle = $section->form_handle ?? null;
    $formInstanceId = (string) ($section->form_instance_id ?? 'theme-contact-form');
    $formDeliveryFragmentUrl ??= null;
    $safeFallbackUrl = \Capell\Core\Support\Security\PublicUrlSanitizer::sanitize($section->fallback_url ?? null);
@endphp

<section
    class="theme-contact-split border-b border-[var(--foundation-border)] bg-[var(--theme-surface)] dark:bg-[var(--foundation-section-bg)]"
>
    <div
        class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 lg:grid-cols-[minmax(0,1.4fr)_minmax(18rem,0.6fr)] lg:py-16"
    >
        <div>
            @if (filled($section->heading ?? null))
                <h2
                    class="text-4xl leading-tight font-(family-name:--theme-heading-font) font-semibold text-[var(--foundation-heading-fg)] sm:text-5xl"
                >
                    {{ $section->heading }}
                </h2>
            @endif
            @if (! empty($section->summary))
                <p class="mt-4 max-w-2xl text-base leading-7 text-[var(--foundation-muted-fg)]">{{ $section->summary }}</p>
            @endif

            <div class="mt-8">
                @if (is_string($formHandle) && $formHandle !== '')
                    <x-capell::form-embed
                        :handle="$formHandle"
                        :instance-id="$formInstanceId"
                        :fallback-message="$section->fallback_message ?? null"
                        :fallback-label="$section->fallback_label ?? null"
                        :fallback-url="$section->fallback_url ?? null"
                    />
                @elseif ($formDeliveryFragmentUrl)
                    {{--
                        See theme.sections.form.blade.php for why
                        the real @csrf-bearing <form> is delivered via this
                        deferred-fragment placeholder instead of rendering
                        synchronously into the cached page response.
                    --}}
                    <div
                        data-deferred-fragment
                        data-deferred-fragment-url="{{ $formDeliveryFragmentUrl }}"
                        class="deferred-fragment"
                    ></div>
                @elseif (filled($safeFallbackUrl))
                    <a
                        href="{{ $safeFallbackUrl }}"
                        class="theme-form-fallback__link"
                    >
                        {{ $section->fallback_label ?? __('capell-theme-foundation::generic.form_contact_instead') }}
                    </a>
                @endif
            </div>
        </div>

        <aside class="grid content-start gap-5">
            @if ($addressLines !== [])
                <address
                    class="rounded-[var(--foundation-radius-lg)] border border-[var(--foundation-border)] bg-[var(--foundation-card-bg)] p-6 text-base leading-7 text-[var(--foundation-muted-fg)] not-italic"
                >
                    @if ($namesAddress)
                        <{{ $factHeading }}
                            class="theme-contact-split__fact mb-2 text-xl leading-tight font-(family-name:--theme-heading-font) font-semibold text-[var(--foundation-heading-fg)]"
                        >
                            {{ __('capell-theme-foundation::generic.contact_address') }}
                        </{{ $factHeading }}>
                    @endif
                    @foreach ($addressLines as $line)
                        <div>{{ $line }}</div>
                    @endforeach
                </address>
            @endif
            @if ($openingRows !== [])
                <div
                    class="rounded-[var(--foundation-radius-lg)] border border-[var(--foundation-border)] bg-[var(--foundation-card-bg)] p-6 text-base leading-7 text-[var(--foundation-muted-fg)]"
                >
                    <{{ $factHeading }}
                        class="theme-contact-split__fact mb-2 text-xl leading-tight font-(family-name:--theme-heading-font) font-semibold text-[var(--foundation-heading-fg)]"
                    >
                        {{ __('capell-theme-foundation::generic.opening_hours') }}
                    </{{ $factHeading }}>
                    <dl class="grid gap-2">
                        @foreach ($openingRows as $row)
                            <div class="flex flex-wrap justify-between gap-x-4">
                                <dt>{{ $row['day'] }}</dt>
                                <dd>
                                    {{ filled($row['hours'] ?? null) ? $row['hours'] : __('capell-theme-foundation::generic.opening_closed') }}
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif
            @if ($answerTime !== '')
                <div
                    class="rounded-[var(--foundation-radius-lg)] border border-[var(--foundation-border)] bg-[var(--foundation-card-bg)] p-6 text-base leading-7 text-[var(--foundation-muted-fg)]"
                >
                    <{{ $factHeading }}
                        class="theme-contact-split__fact mb-2 text-xl leading-tight font-(family-name:--theme-heading-font) font-semibold text-[var(--foundation-heading-fg)]"
                    >
                        {{ __('capell-theme-foundation::generic.contact_answer_time') }}
                    </{{ $factHeading }}>
                    <p>{{ $answerTime }}</p>
                </div>
            @endif
            <x-capell-theme-foundation::display.map-link
                :latitude="$section->latitude ?? null"
                :longitude="$section->longitude ?? null"
                :label="$section->map_label ?? null"
            />
        </aside>
    </div>
</section>
