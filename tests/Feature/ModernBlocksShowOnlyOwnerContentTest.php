<?php

declare(strict_types=1);

use Capell\Core\Models\Translation;
use Capell\FoundationTheme\Actions\BuildWidgetAssetRenderDataAction;
use Capell\LayoutBuilder\Models\WidgetAsset;
use Dom\HTMLDocument;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Livewire\Blaze\Blaze;

require_once __DIR__ . '/../Support/WidgetViewFixture.php';

/** @param  array<string, mixed>  $itemMeta */
function modernBlock(string $view, int $items = 0, array $itemMeta = []): HTMLDocument
{
    $widget = foundationWidgetViewFixture(['billing_options' => 'both'], $items);
    $widget->setRelation('translation', new Translation(['title' => 'Owner title', 'content' => '<p>Owner copy</p>']));
    $wasBlazeEnabled = Blaze::isEnabled();
    Blaze::disable();

    try {
        /** @var view-string $viewName */
        $viewName = implode('', ['capell-theme-foundation::components.widget.modern.', $view]);
        $html = view($viewName, [
            'widget' => $widget,
            'assets' => new Collection,
            'assetRenderDataItems' => foundationWidgetAssets($widget)
                ->each(static function (WidgetAsset $asset) use ($itemMeta): void {
                    $asset->setAttribute('meta', $itemMeta);
                    $item = $asset->getRelation('asset');
                    assert($item instanceof Model);
                    $item->setAttribute('meta', $itemMeta);
                })
                ->map(static fn (WidgetAsset $asset): array => ['renderData' => BuildWidgetAssetRenderDataAction::run($asset)])
                ->pipe(static fn (Illuminate\Support\Collection $items) => $view === 'faq-section' ? $items : $items->all()),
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

    return HTMLDocument::createFromString('<!doctype html><body>' . $html, LIBXML_NOERROR);
}

it('adds no words of its own to a block the owner filled in', function (string $view): void {
    $text = trim((string) preg_replace('/\s+/u', ' ', (string) modernBlock($view)->body?->textContent));

    expect($text)->toBe('Owner title Owner copy');
})->with(['hero-banner', 'cta-section', 'alternating-content', 'faq-section', 'feature-list', 'process-steps', 'stats-section', 'team-members', 'testimonials']);

it('prints no price, saving or status the owner did not give', function (): void {
    $prices = modernBlock('pricing-table', 1)->body;
    $hero = modernBlock('hero-banner', 1)->body;

    expect($prices?->querySelectorAll('.pricing-plan'))->toHaveCount(1)
        ->and($prices?->querySelector('.plan-price'))->toBeNull()
        ->and($prices?->textContent)->not->toContain('%')
        ->and($hero?->querySelectorAll('.ap-hero__rail'))->toHaveCount(1)
        ->and($hero?->querySelector('.ap-hero__rail-status'))->toBeNull();
});

it('gives the words beside a price in the language of the page', function (): void {
    app()->setLocale('de');
    $prices = modernBlock('pricing-table', 1, ['price' => '49', 'cta_url' => '/kontakt'])->body;
    $grid = $prices?->querySelector('.pricing-grid');

    expect(trim((string) $prices?->querySelector('.billing-period')?->textContent))->toBe('/Monat')
        ->and($grid?->getAttribute('data-period-monthly'))->toBe('/Monat')
        ->and($grid?->getAttribute('data-period-annual'))->toBe('/Jahr')
        ->and($prices?->textContent)->toContain('Jetzt starten')->not->toContain('/month')->not->toContain('Get Started');
});

it('shows visitors no note for the owner in an empty section', function (string $section): void {
    /** @var view-string $view */
    $view = implode('', ['capell-theme-foundation::theme.sections.', $section]);
    $html = view($view, ['section' => (object) ['heading' => 'Owner title']])->render();
    $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags($html)));

    // The compact price list has its title beside the slider, and no slider without prices.
    expect($text)->toContain($section === 'pricing-value-spectrum--compact' ? '' : 'Owner title')->not->toContain('configured')->not->toContain('generic.');
})->with([
    'changelog-stream', 'changelog-stream--grid', 'faq-search-discovery', 'faq-search-discovery--categorised',
    'pricing-value-spectrum', 'pricing-value-spectrum--compact', 'stats-display-band', 'stats-display-band--light',
]);

it('shows a search box over questions, and none when there are no questions', function (string $section): void {
    /** @var view-string $view */
    $view = implode('', ['capell-theme-foundation::theme.sections.', $section]);
    $html = static fn (array $items): string => view($view, ['section' => (object) ['heading' => 'Owner title', 'items' => $items]])->render();

    expect($html([['question' => 'Do you deliver?', 'answer' => 'Yes.']]))->toContain('type="search"')
        ->and($html([]))->not->toContain('type="search"');
})->with(['faq-search-discovery', 'faq-search-discovery--categorised']);

it('has no note for the owner among the words of its public views', function (string $locale): void {
    $words = require dirname(__DIR__, 2) . '/resources/lang/' . $locale . '/generic.php';

    expect(implode("\n", array_filter($words, is_string(...))))->not->toMatch('/\bconfigured\b|\bkonfiguriert\b/i');
})->with(['en', 'de']);
