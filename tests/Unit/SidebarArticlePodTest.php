<?php

declare(strict_types=1);

use Capell\Core\Models\Language;
use Capell\Core\Models\Page;
use Capell\Core\Models\Site;
use Capell\Core\Models\Theme;
use Capell\Core\Models\Translation;
use Capell\Frontend\Contracts\FrontendContextReader;
use Capell\Frontend\Data\FrontendContext;
use Capell\Frontend\Facades\Frontend;
use Capell\LayoutBuilder\Models\Widget;
use Illuminate\Support\Facades\DB;
use Livewire\Blaze\Blaze;

/**
 * @param  list<string>  $titles
 * @return array{0: DOMXPath, 1: string}
 */
function renderArticleListWidget(array $titles, string $containerKey = 'sidebar', string $widgetKey = 'latest-articles', ?string $published = null): array
{
    $articles = collect($titles)->map(function (string $title) use ($published): Page {
        $translation = new Translation;
        $translation->forceFill(['title' => $title, 'meta' => ['summary' => 'Summary']]);

        return Page::factory()->make(['meta' => ['image_source' => ['type' => 'media']]])
            ->forceFill($published === null ? [] : ['created_at' => $published])
            ->setRelation('translation', $translation)
            ->setRelation('pageUrl', (object) ['full_url' => 'https://example.test/blog/article']);
    });

    $widget = new Widget(['key' => $widgetKey, 'meta' => ['with_image' => true, 'with_date' => true]]);
    $widget->setRelation('translation', null);
    $widget->setRelation('media', collect());

    $theme = Theme::factory()->make(['meta' => ['secondary_containers' => []]]);
    $theme->setRelation('blueprint', null);

    app()->instance(FrontendContextReader::class, new FrontendContext(
        site: Site::factory()->make(),
        language: Language::factory()->make(),
        page: Page::factory()->make()->setRelation('translation', null),
        layout: null,
        theme: $theme,
        params: [],
        slug: null,
    ));
    Frontend::clearResolvedInstance(FrontendContextReader::class);

    $wasBlazeEnabled = Blaze::isEnabled();
    Blaze::disable();
    DB::enableQueryLog();

    try {
        $html = view('capell-theme-foundation::components.widget.asset.pages', [
            'widget' => $widget,
            'widgetData' => ['meta' => []],
            'container' => [],
            'containerKey' => $containerKey,
            'index' => 0,
            'loop' => (object) ['index' => 0],
            'pages' => $articles,
        ])->render();

        expect(DB::getQueryLog())->toBe([]);
    } finally {
        DB::disableQueryLog();
        if ($wasBlazeEnabled) {
            Blaze::enable();
        }
    }

    $document = new DOMDocument;
    $document->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);

    return [new DOMXPath($document), $html];
}

function articleListText(DOMXPath $xpath, string $expression): string
{
    $text = $xpath->evaluate("string({$expression})");

    return is_string($text) ? trim($text) : '';
}

it('lists sidebar articles in one carousel with named buttons', function (string $widgetKey): void {
    [$xpath, $html] = renderArticleListWidget(['One', 'Two', 'Three', 'Four', 'Five', 'Six'], widgetKey: $widgetKey);
    $listId = articleListText($xpath, '//ul[@data-carousel-track]/@id');

    expect($xpath->query('//ul[@data-carousel-track]/li'))->toHaveCount(6)
        ->and($listId)->not->toBe('')
        ->and($xpath->query("//button[@type='button'][@aria-controls='{$listId}'][@aria-label='Previous articles'][@aria-disabled='true']"))->toHaveCount(1)
        ->and($xpath->query("//button[@type='button'][@aria-controls='{$listId}'][@aria-label='Next articles']"))->toHaveCount(1)
        ->and(articleListText($xpath, '//*[@data-carousel]/@aria-label'))->toBe('Latest articles')
        ->and($xpath->query('//li//a'))->toHaveCount(6)
        ->and($xpath->query('//li//img'))->toHaveCount(0)
        ->and($html)->not->toContain('autoplay')->not->toContain('image_source')->not->toContain('capell-editor');
})->with(['latest-articles', 'popular-articles']);

it('names each link with its full title and unfolds only titles that may be cut off', function (): void {
    $long = 'Everything we learned from fifty years of baking bread on the same street';
    [$xpath] = renderArticleListWidget(['Short title', $long]);

    expect(articleListText($xpath, '//li[2]//a'))->toBe($long)
        ->and($xpath->query('//li[1]//*[@aria-hidden="true"]'))->toHaveCount(0)
        ->and(articleListText($xpath, '//li[2]//*[@aria-hidden="true"]'))->toBe($long)
        ->and($xpath->query('//input'))->toHaveCount(0);
});

it('goes two rows to a slide when three would leave one article alone', function (int $count, bool $pairs): void {
    [$xpath] = renderArticleListWidget(array_fill(0, $count, 'Title'));

    expect($xpath->query('//ul[contains(@class, "--pairs")]'))->toHaveCount($pairs ? 1 : 0);
})->with([
    'one' => [1, false],
    'three' => [3, false],
    'four' => [4, true],
    'five' => [5, false],
    'six' => [6, false],
]);

it('keeps cards outside the sidebar, without a gap for a missing picture', function (): void {
    [$xpath] = renderArticleListWidget(['One', 'Two'], containerKey: 'latest');

    expect($xpath->query('//article'))->toHaveCount(2)
        ->and($xpath->query('//*[@data-carousel]'))->toHaveCount(0)
        ->and($xpath->query('//article//a'))->toHaveCount(2);
});

it('writes the dates of an article list in the language of the page', function (string $containerKey, string $time): void {
    // Catches: "20 Dec 2026" on a German page, in the sidebar and on the cards.
    config()->set('capell-frontend.date_format', 'd M Y');
    app()->setLocale('de');

    [$xpath] = renderArticleListWidget(['Winterpause'], containerKey: $containerKey, published: '2026-12-20 09:00:00');

    expect(articleListText($xpath, $time))->toBe('20 Dez 2026')
        ->and(articleListText($xpath, $time . '/@datetime'))->toStartWith('2026-12-20T09:00:00');
})->with([
    'sidebar' => ['sidebar', '//li//time'],
    'cards' => ['latest', '//article//time'],
]);

it('takes every colour of the article lists from the theme', function (): void {
    $css = (string) preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents(__DIR__ . '/../../resources/css/widgets/article-lists.css'));

    expect($css)->toContain('var(--foundation-')
        ->not->toMatch('/#[0-9a-f]{3,8}\b|\b(?:rgb|hsl|oklch|oklab)a?\(|:\s*(?:white|black)\b/i');
});
