<?php

declare(strict_types=1);
use Illuminate\Support\Facades\View;

test('blog and platform navigation ctas render only with a label', function (string $theme): void {
    View::addNamespace('capell-theme-' . $theme, dirname(__DIR__, 3) . '/theme-' . $theme . '/resources/views');
    /** @var view-string $navigationView */
    $navigationView = implode('', ['capell-theme-', $theme, '::sections.navigation']);

    $empty = view($navigationView, ['section' => [
        'items' => [], 'ctaLabel' => '', 'ctaUrl' => '/contact',
    ]])->render();
    $labelled = view($navigationView, ['section' => [
        'items' => [], 'ctaLabel' => 'Book a demo', 'ctaUrl' => '/contact',
    ]])->render();

    expect($empty)->not->toContain('href="/contact"')
        ->and($labelled)->toContain('Book a demo', 'href="/contact"');
})->with(['blog', 'platform']);

test('theme section navigations expose the shared mobile disclosure menu', function (): void {
    require_once __DIR__ . '/../Support/ThemeNavigationAssertions.php';

    assertThemeNavigationOutcomes('platform', requireCurrentPage: false);
});

test('platform contact screenshots wait for the rendered contact hero', function (): void {
    // The capture contract must target the contact hero rather than a nonexistent form.
    /** @var array{entries: list<array{id: string, waitFor: string}>} $manifest */
    $manifest = capell_json_file_array(dirname(__DIR__, 3) . '/theme-platform/docs/screenshots.json');
    $contacts = collect($manifest['entries'])->filter(fn (array $entry): bool => str_starts_with($entry['id'], 'platform-contact'));

    expect($contacts)->not->toBeEmpty();

    foreach ($contacts as $entry) {
        expect($entry['waitFor'])->toBe('#hero');
    }
});
