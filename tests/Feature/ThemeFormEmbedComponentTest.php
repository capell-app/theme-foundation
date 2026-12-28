<?php

declare(strict_types=1);

use Capell\FoundationTheme\Contracts\OptionalExtensionAvailability;
use Illuminate\Support\Facades\Blade;

it('renders a public-safe fallback when the optional form component is unavailable', function (): void {
    $availability = Mockery::mock(OptionalExtensionAvailability::class);
    $availability->shouldReceive('livewireComponentAvailable')
        ->once()
        ->andReturnFalse();
    $this->app->instance(OptionalExtensionAvailability::class, $availability);

    $html = Blade::render(<<<'BLADE'
        <x-capell::form-embed
            handle="contact-enquiry"
            fallback-message="Send the brief by email instead."
            fallback-label="Email the team"
            fallback-url="mailto:hello@example.test"
            class="theme-contact-form"
        />
        BLADE);

    expect($html)->toContain('class="theme-contact-form"')
        ->toContain('Send the brief by email instead.')
        ->toContain('mailto:hello@example.test')
        ->toContain('Email the team')
        ->toContain('role="note"')
        ->toContain('aria-labelledby="theme-form-fallback-title"')
        ->toContain('data-theme-form-fallback')
        ->not->toContain('capell-form-builder')
        ->not->toContain('Capell\\FormBuilder');
});

it('draws a contact section whose owner left the words for a missing form empty', function (?string $address): void {
    $availability = Mockery::mock(OptionalExtensionAvailability::class);
    $availability->shouldReceive('livewireComponentAvailable')->andReturnFalse();
    $this->app->instance(OptionalExtensionAvailability::class, $availability);

    $html = view('capell-theme-foundation::theme.sections.contact-split', [
        'section' => (object) ['heading' => 'Write to us', 'form_handle' => 'contact-enquiry', 'fallback_url' => $address],
    ])->render();

    expect($html)->toContain('Write to us');
    $address === null
        ? expect($html)->not->toContain('data-theme-form-fallback')
        : expect($html)->toContain('data-theme-form-fallback')->toContain('href="' . $address . '"');
})->with(['no address either' => null, 'an address only' => 'mailto:hello@example.test']);
