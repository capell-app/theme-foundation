{{--
    The real `<form>` markup for the `form--encouraging`
    variant's no-`form_handle` branch. Never included from the main page
    render — theme.sections.form--encouraging.blade.php renders a
    deferred-fragment placeholder instead (see FoundationSection::viewData())
    so the baked `@csrf` token here never reaches the shared HTML cache. It
    is rendered only by FoundationSectionPublicLayoutWidgetPayloadContributor,
    once per visitor, when the browser fetches the placeholder's fragment
    URL.

    (`form--encouraging` is not yet reachable through FoundationSection's
    SECTION_VIEWS map, so this partial is
    prepared, matching the base `form` treatment, for when that wiring lands.)
--}}
@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;

    $safeAction = PublicUrlSanitizer::sanitize($section->action ?? '') ?? '';
@endphp
<form
    method="post"
    action="{{ $safeAction }}"
    class="grid gap-5"
    novalidate
>
    @csrf
    @foreach ($formFields as $field)
        @php
            $fieldType = $field['type'] ?? 'text';
            $fieldName = $field['name'] ?? 'field';
            $fieldId = 'theme-form-encouraging-' . $fieldName;
            $fieldLabel = $field['label'] ?? $fieldName;
            $fieldRequired = ! empty($field['required']);
            $fieldHint = $field['encouragement'] ?? null;
        @endphp

        <div class="grid gap-2">
            @if ($fieldType !== 'checkbox')
                <label
                    for="{{ $fieldId }}"
                    class="text-sm font-semibold text-[var(--foundation-body-fg)]"
                >
                    {{ $fieldLabel }}
                    @if ($fieldRequired)
                        <span aria-hidden="true">*</span>
                    @endif
                </label>
            @endif

            @switch ($fieldType)
                @case ('textarea')
                    <textarea
                        id="{{ $fieldId }}"
                        name="{{ $fieldName }}"
                        rows="5"
                        @if ($fieldRequired) required @endif
                        class="rounded-[var(--foundation-radius-lg)] border border-[var(--foundation-control-border)] bg-[var(--foundation-card-bg)] px-4 py-3 text-sm text-[var(--foundation-heading-fg)] focus:border-[var(--foundation-focus-ring)] focus:ring-2 focus:ring-[var(--foundation-focus-ring)] focus:outline-none"
                        data-form-hint-field
                        data-form-hint-encouragement="{{ $fieldHint }}"
                    ></textarea>
                    @break
                @case ('email')
                    <input
                        type="email"
                        id="{{ $fieldId }}"
                        name="{{ $fieldName }}"
                        @if ($fieldRequired) required @endif
                        class="rounded-[var(--foundation-radius-lg)] border border-[var(--foundation-control-border)] bg-[var(--foundation-card-bg)] px-4 py-3 text-sm text-[var(--foundation-heading-fg)] focus:border-[var(--foundation-focus-ring)] focus:ring-2 focus:ring-[var(--foundation-focus-ring)] focus:outline-none"
                        data-form-hint-field
                        data-form-hint-encouragement="{{ $fieldHint }}"
                    />
                    @break
                @default
                    <input
                        type="text"
                        id="{{ $fieldId }}"
                        name="{{ $fieldName }}"
                        @if ($fieldRequired) required @endif
                        class="rounded-[var(--foundation-radius-lg)] border border-[var(--foundation-control-border)] bg-[var(--foundation-card-bg)] px-4 py-3 text-sm text-[var(--foundation-heading-fg)] focus:border-[var(--foundation-focus-ring)] focus:ring-2 focus:ring-[var(--foundation-focus-ring)] focus:outline-none"
                        data-form-hint-field
                        data-form-hint-encouragement="{{ $fieldHint }}"
                    />
            @endswitch

            <p
                class="form-hint-message text-xs text-emerald-700"
                role="status"
                aria-live="polite"
                data-form-hint-message
                data-form-hint-message-for="{{ $fieldId }}"
            ></p>
        </div>
    @endforeach

    <button
        type="submit"
        class="w-fit rounded-[var(--foundation-radius)] bg-[var(--foundation-primary-action)] px-6 py-3 text-sm font-medium text-[var(--foundation-primary-action-fg)] transition hover:opacity-90"
    >
        {{ $section->submitLabel ?? __('capell-theme-foundation::generic.form_submit') }}
    </button>
</form>
