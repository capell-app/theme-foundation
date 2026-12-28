@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;

    $safeActions = [];

    foreach (is_array($actions ?? null) ? $actions : [] as $action) {
        $safeActionUrl = is_array($action) ? PublicUrlSanitizer::sanitize($action['url'] ?? null) : null;

        if (filled($safeActionUrl) && filled($action['label'] ?? null)) {
            $safeActions[] = ['url' => $safeActionUrl, 'label' => $action['label'], 'secondary' => ($action['style'] ?? 'primary') === 'secondary'];
        }
    }
@endphp
@if ($safeActions !== [])
    <div class="fs-actions">
        @foreach ($safeActions as $action)
            <a
                href="{{ $action['url'] }}"
                @class(['fs-button', 'fs-button--line' => $action['secondary']])
                >{{ $action['label'] }}</a
            >
        @endforeach
    </div>
@endif
