<?php

declare(strict_types=1);

use Capell\FoundationTheme\Actions\HasThemeIntegrationEvidenceAction;
use Illuminate\Support\Facades\File;

it('recognises shared and theme-owned optional extension integrations', function (): void {
    $packages = dirname(__DIR__, 4) . '/packages';

    expect(HasThemeIntegrationEvidenceAction::run($packages . '/theme-business', 'capell-app/form-builder'))->toBeTrue()
        ->and(HasThemeIntegrationEvidenceAction::run($packages . '/theme-business', 'capell-app/blog'))->toBeTrue()
        ->and(HasThemeIntegrationEvidenceAction::run($packages . '/theme-business', 'capell-app/bookings'))->toBeTrue()
        ->and(HasThemeIntegrationEvidenceAction::run($packages . '/theme-blog', 'capell-app/newsletter'))->toBeTrue()
        ->and(HasThemeIntegrationEvidenceAction::run($packages . '/theme-platform', 'capell-app/newsletter'))->toBeTrue()
        ->and(HasThemeIntegrationEvidenceAction::run($packages . '/theme-platform', 'capell-app/form-builder'))->toBeTrue()
        ->and(HasThemeIntegrationEvidenceAction::run($packages . '/theme-knowledge', 'capell-app/knowledge-base'))->toBeTrue();
});

it('recognises integrations no first-party child theme currently uses', function (string $package, string $source): void {
    $themeDirectory = sys_get_temp_dir() . '/capell-theme-evidence-' . bin2hex(random_bytes(8));
    File::ensureDirectoryExists($themeDirectory . '/resources/views');
    File::put($themeDirectory . '/resources/views/section.blade.php', $source);

    try {
        expect(HasThemeIntegrationEvidenceAction::run($themeDirectory, $package))->toBeTrue();
    } finally {
        File::deleteDirectory($themeDirectory);
    }
})->with([
    'events' => ['capell-app/events', '@php EventsAvailability::class @endphp'],
    'search' => ['capell-app/search', '@php SearchAvailability::class @endphp'],
    'comments' => ['capell-app/comments', '@php CommentsAvailability::class @endphp'],
    'widget slideshow' => ['capell-app/extra-widgets', '@php WidgetSlideshowAvailability::class @endphp'],
]);

it('rejects optional extension claims without source evidence', function (): void {
    $packages = dirname(__DIR__, 4) . '/packages';

    expect(HasThemeIntegrationEvidenceAction::run($packages . '/theme-knowledge', 'capell-app/newsletter'))->toBeFalse()
        ->and(HasThemeIntegrationEvidenceAction::run($packages . '/theme-platform', 'capell-app/shopify-commerce'))->toBeFalse()
        ->and(HasThemeIntegrationEvidenceAction::run($packages . '/theme-blog', 'capell-app/form-builder'))->toBeFalse();
});
