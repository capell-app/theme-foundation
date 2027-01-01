@php
    $formFields = is_array($section->fields ?? null) ? $section->fields : [];
    $formHandle = $section->form_handle ?? $section->formHandle ?? null;
    $formInstanceId = (string) ($section->form_instance_id ?? 'theme-contact-form');
    $fallbackMessage = (string) ($section->fallback_message ?? '');
    $fallbackLabel = (string) ($section->fallback_label ?? '');
    $fallbackUrl = (string) ($section->fallback_url ?? '');
    $formDeliveryFragmentUrl ??= null;
@endphp

{{--
    Wave 4c §D "helpful-form-hints": same presentational-only form
    scaffolding as the base `form` section, plus a per-field encouragement
    message region wired to `aria-live="polite"` so screen readers announce
    positive-reinforcement text as the visitor types (not just error
    states). The frontend runtime (data-form-hint-field contract) supplies
    the as-you-type copy; this view only renders the announcement region
    and never validates or submits anything itself.
--}}
<section
    class="theme-form theme-form--encouraging border-b border-[var(--foundation-border)] bg-[var(--theme-surface)] dark:bg-[var(--foundation-section-bg)]"
    data-form-encouraging
>
    <div class="mx-auto max-w-2xl px-4 py-12 sm:px-6 lg:py-16">
        @include('capell-theme-foundation::theme.sections.partials.form-head', ['section' => $section])

        @if (is_int($formHandle) || (is_string($formHandle) && $formHandle !== ''))
            <x-capell::form-embed
                :handle="$formHandle"
                :instance-id="$formInstanceId"
                :fallback-message="$fallbackMessage"
                :fallback-label="$fallbackLabel"
                :fallback-url="$fallbackUrl"
                :without-name="filled($section->heading ?? null)"
                :without-description="filled($section->summary ?? null)"
                class="grid gap-5"
            />
        @elseif ($formDeliveryFragmentUrl)
            {{--
                See theme.sections.form.blade.php for why the real
                @csrf-bearing <form> is delivered via this deferred-fragment
                placeholder instead of rendering synchronously into the
                cached page response.
            --}}
            <div
                data-deferred-fragment
                data-deferred-fragment-url="{{ $formDeliveryFragmentUrl }}"
                class="deferred-fragment"
            ></div>
        @endif
    </div>
</section>
