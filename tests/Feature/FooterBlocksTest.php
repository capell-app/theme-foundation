<?php

declare(strict_types=1);

use Capell\Core\Models\Language;
use Capell\Core\Models\Layout;
use Capell\Core\Models\Site;
use Capell\Core\Models\Theme;
use Capell\Frontend\Enums\RenderHookLocation;
use Capell\Frontend\Support\Render\RenderHookRegistry;
use Capell\Frontend\Support\State\FrontendState;
use Illuminate\Support\Facades\Blade;
use Livewire\Blaze\Blaze;

it('puts every footer block in one grid that shares the width', function (): void {
    Blade::anonymousComponentPath(__DIR__ . '/../../resources/views/components', 'capell');

    $language = Language::factory()->english()->create();
    $theme = Theme::factory()->defaultMeta()->create();
    $site = Site::factory()->language($language)->theme($theme)->withTranslations($language, ['title' => 'Footer Site'])->create();
    $site->load('translation');

    $layout = Layout::factory()->site($site)->create(['admin' => []]);
    resolve(FrontendState::class)->withLanguage($language)->withSite($site)->withTheme($theme)->withLayout($layout);

    $registry = new RenderHookRegistry;
    $registry->register(RenderHookLocation::Footer, fn (): string => '<div>Opening hours</div>');
    $registry->register(RenderHookLocation::Footer, fn (): string => '<div>Find us</div>');

    app()->instance(RenderHookRegistry::class, $registry);

    $wasBlazeEnabled = Blaze::isEnabled();
    Blaze::disable();

    try {
        $html = view('capell::components.footer.index')->render();
    } finally {
        if ($wasBlazeEnabled) {
            Blaze::enable();
        }
    }

    $document = new DOMDocument;
    @$document->loadHTML('<!DOCTYPE html>' . $html);
    $blocks = new DOMXPath($document)->query('//div[contains(@class, "capell-product-footer__blocks")]/*');

    expect($blocks)->toHaveCount(2);
});

it('leaves the width of a footer block to the grid', function (string $view): void {
    $contents = file_get_contents(__DIR__ . '/../../resources/views/components/footer/' . $view . '.blade.php');

    // A width or span on one block squeezes it inside its own column.
    expect($contents)->not->toMatch('/\bw-\[\d+%\]|\bcol-span-2 *"/');
})->with(['index', 'latest-pages', 'menu']);

it('outlines footer tags instead of filling them', function (): void {
    $css = (string) file_get_contents(__DIR__ . '/../../resources/css/theme/theme.css');

    expect(preg_match('/\.capell-product-footer \.tag-item:not\(:hover, :focus\) \{([^}]*)\}/', $css, $rule))->toBe(1)
        ->and($rule[1] ?? '')->toContain('background: none')
        ->and($rule[1] ?? '')->toContain('var(--border-color-footer)');
});
