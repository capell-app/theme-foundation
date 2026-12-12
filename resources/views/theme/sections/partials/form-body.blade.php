{{--
    The real `<form>` markup for the base `form` section's
    no-`form_handle` branch. This partial is never included from the main
    page render — theme.sections.form.blade.php renders a deferred-fragment
    placeholder instead (see FoundationSection::viewData()) so the baked
    `@csrf` token here never reaches the shared HTML cache. It is rendered
    only by FoundationSectionPublicLayoutWidgetPayloadContributor, once per
    visitor, when the browser fetches the placeholder's fragment URL.
--}}
@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;

    $safeAction = PublicUrlSanitizer::sanitize($section->action ?? '') ?? '';
@endphp
<form
    method="post"
    action="{{ $safeAction }}"
    class="grid gap-5"
>
    @csrf
    @foreach ($formFields as $field)
        @php
        $fieldType = $field['type'] ?? 'text';
        $fieldName = $field['name'] ?? 'field';
        $fieldId = 'theme-form-' . $fieldName;
        $fieldLabel = $field['label'] ?? $fieldName;
        $fieldRequired = ! empty($field['required']);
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
                    ></textarea>
                    @break
                @case ('select')
                    <select
                        id="{{ $fieldId }}"
                        name="{{ $fieldName }}"
                        @if ($fieldRequired) required @endif
                        class="rounded-[var(--foundation-radius-lg)] border border-[var(--foundation-control-border)] bg-[var(--foundation-card-bg)] px-4 py-3 text-sm text-[var(--foundation-heading-fg)] focus:border-[var(--foundation-focus-ring)] focus:ring-2 focus:ring-[var(--foundation-focus-ring)] focus:outline-none"
                    >
                        @foreach (($field['options'] ?? []) as $option)
                            <option value="{{ $option['value'] ?? $option }}">
                                {{ $option['label'] ?? $option }}
                            </option>
                        @endforeach
                    </select>
                    @break
                @case ('checkbox')
                    <label
                        for="{{ $fieldId }}"
                        class="flex items-center gap-2 text-sm text-[var(--foundation-body-fg)]"
                    >
                        <input
                            type="checkbox"
                            id="{{ $fieldId }}"
                            name="{{ $fieldName }}"
                            value="1"
                            @if ($fieldRequired) required @endif
                            class="h-4 w-4 rounded border-[var(--foundation-control-border)] text-[var(--foundation-accent)] focus:ring-[var(--foundation-focus-ring)]"
                        />
                        {{ $fieldLabel }}
                        @if ($fieldRequired)
                            <span aria-hidden="true">*</span>
                        @endif
                    </label>
                    @break
                @case ('email')
                    <input
                        type="email"
                        id="{{ $fieldId }}"
                        name="{{ $fieldName }}"
                        @if ($fieldRequired) required @endif
                        class="rounded-[var(--foundation-radius-lg)] border border-[var(--foundation-control-border)] bg-[var(--foundation-card-bg)] px-4 py-3 text-sm text-[var(--foundation-heading-fg)] focus:border-[var(--foundation-focus-ring)] focus:ring-2 focus:ring-[var(--foundation-focus-ring)] focus:outline-none"
                    />
                    @break
                @default
                    <input
                        type="text"
                        id="{{ $fieldId }}"
                        name="{{ $fieldName }}"
                        @if ($fieldRequired) required @endif
                        class="rounded-[var(--foundation-radius-lg)] border border-[var(--foundation-control-border)] bg-[var(--foundation-card-bg)] px-4 py-3 text-sm text-[var(--foundation-heading-fg)] focus:border-[var(--foundation-focus-ring)] focus:ring-2 focus:ring-[var(--foundation-focus-ring)] focus:outline-none"
                    />
            @endswitch
        </div>
    @endforeach

    <button
        type="submit"
        class="w-fit rounded-[var(--foundation-radius)] bg-[var(--foundation-primary-action)] px-6 py-3 text-sm font-medium text-[var(--foundation-primary-action-fg)] transition hover:opacity-90"
    >
        {{ $section->submitLabel ?? __('capell-theme-foundation::generic.form_submit') }}
    </button>
</form>
