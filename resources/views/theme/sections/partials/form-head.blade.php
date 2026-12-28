{{-- The section's heading and words. A form made with the same ones says them itself, so they are not said twice. --}}
@php
    use Capell\FoundationTheme\Actions\ResolveThemeFormEmbedDataAction;

    $formIsDrawn = ResolveThemeFormEmbedDataAction::run($formHandle)->available;
    $heading = $section->heading ?? null;
    $summary = $section->summary ?? null;

    if ($formIsDrawn && $heading === ($section->form_name ?? null)) {
        $heading = null;
    }

    if ($formIsDrawn && $summary === ($section->form_description ?? null)) {
        $summary = null;
    }
@endphp
@if (filled($heading) || filled($summary))
    <div class="mb-8">
        @if (filled($heading))
            <h2
                class="text-3xl leading-tight font-(family-name:--theme-heading-font) font-semibold text-[var(--foundation-heading-fg)] sm:text-4xl"
            >
                {{ $heading }}
            </h2>
        @endif
        @if (filled($summary))
            <p class="mt-3 max-w-2xl text-base leading-7 text-[var(--foundation-muted-fg)]">
                {{ $summary }}
            </p>
        @endif
    </div>
@endif
