@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;

    // Without the form, visitors see only what the owner wrote for that case.
    $fallbackMessage = data_get($formEmbed->widgetData, 'fallback_message');
    $safeFallbackUrl = PublicUrlSanitizer::sanitize(data_get($formEmbed->widgetData, 'fallback_url'));
@endphp
@if ($formEmbed->available)
    <div {{ $attributes }}>
        @livewire($formEmbed->componentName, ['handle' => $formEmbed->handle, 'widgetData' => $formEmbed->widgetData], key($formEmbed->instanceId))
    </div>
@elseif (filled($fallbackMessage) || $safeFallbackUrl !== null)
    <div {{ $attributes }}>
        <div
            class="theme-form-fallback"
            role="note"
            @if (filled($fallbackMessage)) aria-labelledby="{{ $formEmbed->instanceId }}-fallback-title" @endif
            data-theme-form-fallback
        >
            <div
                class="theme-form-fallback__icon"
                aria-hidden="true"
            >
                @svg('heroicon-o-envelope', 'h-5 w-5')
            </div>

            @if (filled($fallbackMessage))
                <p
                    id="{{ $formEmbed->instanceId }}-fallback-title"
                    class="theme-form-fallback__message"
                >
                    {{ $fallbackMessage }}
                </p>
            @endif

            @if ($safeFallbackUrl !== null)
                <a
                    href="{{ $safeFallbackUrl }}"
                    class="theme-form-fallback__link"
                >
                    {{ data_get($formEmbed->widgetData, 'fallback_label') ?: __('capell-theme-foundation::generic.form_contact_instead') }}
                </a>
            @endif
        </div>
    </div>
@endif
