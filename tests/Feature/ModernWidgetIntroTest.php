<?php

declare(strict_types=1);

use Capell\Core\Models\Translation;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Blaze\Blaze;

require_once __DIR__ . '/../Support/WidgetViewFixture.php';

it('keeps the links and paragraphs of the text under a widget title', function (string $view): void {
    $widget = foundationWidgetViewFixture();
    $widget->setRelation('translation', new Translation([
        'title' => 'Plain title',
        'content' => '<p>Read <a href="/opening-hours">our hours</a> first.</p><p>Then come along.</p><script>alert(2)</script>',
    ]));

    $wasBlazeEnabled = Blaze::isEnabled();
    Blaze::disable();

    try {
        /** @var view-string $viewName */
        $viewName = implode('', ['capell-theme-foundation::components.widget.modern.', $view]);
        $html = view($viewName, [
            'widget' => $widget,
            'assets' => new Collection,
            'assetRenderDataItems' => collect(),
            'container' => [],
            'containerKey' => 'main',
            'containerWidth' => null,
            'loop' => (object) ['index' => 0, 'first' => true, 'last' => true],
        ])->render();
    } finally {
        if ($wasBlazeEnabled) {
            Blaze::enable();
        }
    }

    expect($html)->toContain('<a href="/opening-hours">our hours</a>')
        ->toContain('<p>Then come along.</p>')
        // A paragraph inside a paragraph would be torn apart by the browser.
        ->not->toMatch('/<p\b[^>]*>(?:(?!<\/p>).)*<(?:p|div)\b/s')
        ->not->toContain('<script>alert(2)');
})->with([
    'alternating-content', 'card-grid', 'cta-section', 'faq-section', 'feature-list', 'hero-banner', 'image-gallery',
    'pricing-table', 'process-steps', 'stats-section', 'team-members', 'testimonials',
]);
