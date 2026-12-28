@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;

    $safeAction = PublicUrlSanitizer::sanitize($form->action) ?? '';
@endphp
@if ($form->wired)
    <form
        method="{{ $form->method }}"
        action="{{ $safeAction }}"
        data-newsletter-form
        {{ $attributes }}
    >
        <input
            type="hidden"
            name="source"
            value="{{ $form->source }}"
        />
        @includeIf('capell-newsletter::partials.honeypot')

        {{ $slot }}
    </form>
@endif
