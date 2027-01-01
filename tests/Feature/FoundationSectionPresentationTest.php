<?php

declare(strict_types=1);

use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\Blueprint;
use Capell\Core\Models\Layout;
use Capell\Core\Models\Page;
use Capell\Core\Models\Site;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\FoundationTheme\Enums\FoundationSectionWidgetComponentEnum;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\FoundationTheme\View\Components\Widget\FoundationSection;
use Capell\LayoutBuilder\Livewire\Filament\LayoutBuilder;
use Capell\LayoutBuilder\Models\Widget;
use Capell\Tests\Support\Concerns\CreatesAdminUser;
use Capell\Tests\Support\RenderedDocument;
use Illuminate\Support\Fluent;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(CreatesAdminUser::class);

beforeEach(function (): void {
    CapellCore::forcePackageInstalled(FoundationThemeServiceProvider::$packageName);
});

afterEach(function (): void {
    CapellCore::clearPackages();
    resolve(ThemeRegistry::class)->reset();
});

/**
 * @param  array<string, mixed>  $meta
 */
function foundationSectionView(array $meta): ?string
{
    $method = new ReflectionMethod(FoundationSection::class, 'sectionView');
    $section = new ReflectionClass(FoundationSection::class)->newInstanceWithoutConstructor();
    $view = $method->invoke($section, is_string($meta['type'] ?? null) ? $meta['type'] : '', $meta);

    return is_string($view) ? $view : null;
}

/**
 * @param  array<string, mixed>  $meta
 */
function foundationSectionHtml(array $meta): string
{
    $view = foundationSectionView($meta);
    throw_unless($view !== null && view()->exists($view), RuntimeException::class, 'No view for this section.');

    if (($meta['type'] ?? null) === 'features') {
        $meta['features'] = $meta['items'] ?? $meta['features'] ?? [];
    }

    return html_entity_decode(view()->make($view, ['section' => new Fluent($meta)])->render(), ENT_QUOTES | ENT_HTML5);
}

it('still shows every word, picture and link of a section made before', function (array $meta, array $expected): void {
    $html = foundationSectionHtml($meta);

    foreach ($expected as $text) {
        expect($html)->toContain($text);
    }
})->with([
    'hero with a picture' => [
        ['type' => 'hero', 'eyebrow' => 'Village bakery', 'heading' => 'Bread by eight', 'summary' => 'Baked on the High Street.', 'mediaUrl' => '/images/oven.webp', 'mediaAlt' => 'The oven', 'actions' => [['label' => 'Order', 'url' => '/order', 'style' => 'primary'], ['label' => 'Find us', 'url' => '/visit', 'style' => 'secondary']]],
        ['Village bakery', 'Bread by eight', 'Baked on the High Street.', '/images/oven.webp', 'The oven', 'href="/order"', 'Order', 'href="/visit"', 'Find us'],
    ],
    'hero without a picture' => [
        ['type' => 'hero', 'eyebrow' => 'Village bakery', 'heading' => 'Bread by eight', 'summary' => 'Baked here.', 'actions' => [['label' => 'Order', 'url' => '/order']]],
        ['Village bakery', 'Bread by eight', 'Baked here.', 'href="/order"'],
    ],
    'features' => [
        ['type' => 'features', 'heading' => 'What we do', 'summary' => 'Three things.', 'items' => [['type' => 'Daily', 'title' => 'Loaves', 'summary' => 'White and brown.', 'image' => '/images/loaf.webp', 'image_alt' => 'A loaf'], ['title' => 'Cakes', 'description' => 'To order.']]],
        ['What we do', 'Three things.', 'Daily', 'Loaves', 'White and brown.', '/images/loaf.webp', 'A loaf', 'Cakes', 'To order.'],
    ],
    'one quote' => [
        ['type' => 'proof', 'heading' => 'Kind words', 'summary' => 'From a regular.', 'items' => [['quote' => 'Best crust in town.', 'title' => 'Ann Bell', 'metric' => 'since 2004']]],
        ['Kind words', 'From a regular.', 'Best crust in town.', 'Ann Bell', 'since 2004'],
    ],
    'one quote with a picture' => [
        ['type' => 'proof', 'heading' => 'Kind words', 'summary' => '', 'items' => [['quote' => 'Best crust in town.', 'title' => 'Ann Bell', 'image' => '/images/ann.webp']]],
        ['Kind words', 'Best crust in town.', 'Ann Bell', '/images/ann.webp'],
    ],
    'footer column with only a heading' => [
        ['type' => 'footer', 'brandName' => 'Bell Bakery', 'columns' => [['heading' => 'Opening soon', 'links' => []]]],
        ['Bell Bakery', 'Opening soon'],
    ],
    'call to action' => [
        ['type' => 'cta', 'heading' => 'Order today', 'summary' => 'Before noon.', 'actions' => [['label' => 'Order', 'url' => '/order'], ['label' => 'Call', 'url' => 'tel:01632960001', 'style' => 'secondary']]],
        ['Order today', 'Before noon.', 'href="/order"', 'href="tel:01632960001"'],
    ],
    'navigation' => [
        ['type' => 'navigation', 'brandName' => 'Bell Bakery', 'items' => [['label' => 'Bread', 'url' => '/bread'], ['label' => 'Visit', 'url' => '/visit']], 'ctaLabel' => 'Order', 'ctaUrl' => '/order'],
        ['Bell Bakery', 'href="/bread"', 'Bread', 'href="/visit"', 'Visit', 'href="/order"', 'Order'],
    ],
    'footer' => [
        ['type' => 'footer', 'brandName' => 'Bell Bakery', 'summary' => 'Since 1952.', 'columns' => [['heading' => 'Shop', 'links' => [['label' => 'Bread', 'url' => '/bread'], ['label' => 'No link', 'url' => '']]]]],
        ['Bell Bakery', 'Since 1952.', 'Shop', 'href="/bread"', 'No link'],
    ],
]);

it('uses the presentation someone chose and falls back when there is no such presentation', function (): void {
    expect(foundationSectionView(['type' => 'features', 'variant' => 'strip']))->toBe('capell-theme-foundation::theme.sections.features--strip')
        ->and(foundationSectionView(['type' => 'features', 'variant' => 'gone']))->toBe('capell-theme-foundation::theme.sections.features')
        ->and(foundationSectionView(['type' => 'features', 'variant' => '../footer']))->toBe('capell-theme-foundation::theme.sections.features')
        ->and(foundationSectionView(['type' => 'proof', 'items' => [['quote' => 'One']]]))->toBe('capell-theme-foundation::theme.sections.proof--quote')
        ->and(foundationSectionView(['type' => 'proof', 'items' => [['quote' => 'One', 'image' => '/images/ann.webp']]]))->toBe('capell-theme-foundation::theme.sections.proof')
        ->and(foundationSectionView(['type' => 'proof', 'items' => [['quote' => 'One'], ['quote' => 'Two']]]))->toBe('capell-theme-foundation::theme.sections.proof');
});

it('offers only presentations that have a view', function (): void {
    $variants = FoundationThemeServiceProvider::definition()->frontend['sectionVariants'] ?? [];

    foreach (['hero', 'features', 'proof', 'content-listing', 'cta'] as $type) {
        foreach (is_array($variants) && is_array($variants[$type] ?? null) ? $variants[$type] : [] as $variant) {
            throw_unless(is_string($variant), RuntimeException::class, 'A presentation is named by a word.');
            expect(view()->exists('capell-theme-foundation::theme.sections.' . $type . ($variant === 'default' ? '' : '--' . $variant)))->toBeTrue("{$type} {$variant}");
        }
    }
});

it('leaves out every part an owner has not filled in', function (array $meta): void {
    $html = foundationSectionHtml($meta);

    expect($html)->not->toContain('<img')
        ->not->toMatch('/<(h1|h2|h3|p|ul|ol|dl|table|figure|figcaption|time)\b[^>]*>\s*<\/\1>/');
})->with([
    'hero' => [['type' => 'hero', 'heading' => 'Bread by eight']],
    'features' => [['type' => 'features', 'items' => [['title' => 'Loaves']]]],
    'strip' => [['type' => 'features', 'variant' => 'strip', 'items' => [['title' => 'Open']]]],
    'people' => [['type' => 'features', 'variant' => 'people', 'items' => [['title' => 'Ann']]]],
    'dated rows' => [['type' => 'content-listing', 'variant' => 'dated', 'items' => [['title' => 'Open day', 'date' => 'soon']]]],
    'quote' => [['type' => 'proof', 'items' => [['quote' => 'Best crust in town.']]]],
    'opening hours' => [['type' => 'opening-hours', 'rows' => [['day' => 'Monday'], ['hours' => '9am']], 'notes' => [[]]]],
    'call to action' => [['type' => 'cta', 'heading' => 'Order today']],
    'footer' => [['type' => 'footer', 'brandName' => 'Bell Bakery', 'columns' => [['heading' => 'Empty', 'links' => []], ['heading' => 'Find us', 'lines' => ['2 High Street', '']]]]],
]);

it('shows a title without a value as the fact, not as a label for nothing', function (): void {
    $html = foundationSectionHtml(['type' => 'features', 'variant' => 'strip', 'items' => [
        ['title' => 'Free parking'],
        ['title' => 'Open', 'summary' => 'From 10am'],
    ]]);

    expect($html)->toMatch('/class="fs-strip__value"\s*>Free parking</')
        ->toMatch('/class="fs-strip__label"\s*>Open</')
        ->toMatch('/class="fs-strip__value"\s*>From 10am</');
});

it('shows opening hours as a table with a closed day in words', function (): void {
    $html = foundationSectionHtml(['type' => 'opening-hours', 'heading' => 'Opening hours', 'rows' => [
        ['day' => 'Monday', 'hours' => ''],
        ['day' => 'Tuesday', 'hours' => '9am to 5pm', 'note' => 'Late in summer'],
    ]]);

    expect($html)->toContain('<th scope="row">Monday</th>')->toContain('Closed')->toContain('9am to 5pm')->toContain('Late in summer');
});

it('draws nothing for opening hours without any words', function (): void {
    expect(trim(foundationSectionHtml(['type' => 'opening-hours'])))->toBe('');
});

it('opens a dated row on its day and month, and keeps a date it cannot read as words', function (): void {
    $html = foundationSectionHtml(['type' => 'content-listing', 'variant' => 'dated', 'items' => [
        ['title' => 'Open day', 'date' => '2027-01-09'],
        ['title' => 'Notice', 'publishedDate' => '18 November'],
    ]]);

    expect($html)->toContain('datetime="2027-01-09"')->toContain('<span>9</span>')->toContain('<span>Jan</span>')->toContain('18 November');
});

it('puts an address, opening times and links in footer columns', function (): void {
    $html = foundationSectionHtml(['type' => 'footer', 'brandName' => 'Bell Bakery', 'legal' => 'Registered charity', 'legalLinks' => [['label' => 'Privacy', 'url' => '/privacy'], ['label' => 'Bad', 'url' => 'javascript:alert(1)']], 'columns' => [
        ['heading' => 'Find us', 'lines' => ['2 High Street', 'Marrowby']],
        ['heading' => 'Open', 'hours' => [['day' => 'Monday', 'hours' => '']]],
    ]]);

    expect($html)->toContain('2 High Street')->toContain('Marrowby')->toContain('<dt>Monday</dt>')->toContain('Closed')
        ->toContain('Registered charity')->toContain('href="/privacy"')->not->toContain('javascript:');
});

/**
 * A stored section, opened in the page editor.
 *
 * @param  array<string, mixed>  $meta
 * @return array{Testable, Widget}
 */
function foundationOpenedSection(FoundationSectionWidgetComponentEnum $component, array $meta): array
{
    test()->actingAsAdmin();
    $site = Site::factory()->create();
    $widget = Widget::factory()->create([
        'key' => 'section',
        'blueprint_id' => Blueprint::factory()->create(['type' => 'widget'])->getKey(),
        'component' => $component->value,
        'meta' => ['component' => $component->value, ...$meta],
    ]);
    $layout = Layout::factory()->site($site)->create(['containers' => ['main' => ['widgets' => [['widget_key' => 'section', 'occurrence' => 1]]]]]);
    $page = Page::factory()->create(['site_id' => $site->getKey(), 'layout_id' => $layout->getKey()]);
    $editor = Livewire::test(LayoutBuilder::class, ['layoutId' => $layout->getKey(), 'siteId' => $site->getKey(), 'pageId' => $page->getKey(), 'pageClass' => Page::class])
        ->call('openInspectorWidget', 'main', 0);

    return [$editor, $widget];
}

/** Whether every stored value is still in what was saved. A form may add empty fields. */
function foundationStillHolds(mixed $saved, mixed $stored): bool
{
    if (! is_array($stored)) {
        return $saved === $stored;
    }

    $saved = is_array($saved) ? (array_is_list($stored) ? array_values($saved) : $saved) : [];

    return array_all($stored, static fn (mixed $value, int|string $key): bool => array_key_exists($key, $saved) && foundationStillHolds($saved[$key], $value));
}

it('lets an owner change a section without losing what it held', function (string $type, array $meta, string $field): void {
    $component = FoundationSectionWidgetComponentEnum::fromSectionType($type);
    throw_if(! $component instanceof FoundationSectionWidgetComponentEnum, RuntimeException::class, 'No such section.');
    $meta = ['type' => $type, 'anchor' => 'here', ...$meta];

    [$editor, $widget] = foundationOpenedSection($component, $meta);
    $editor->set('inspectorWidgetData.meta.' . $field, 'Run by the Bell family')
        ->call('saveInspectorWidget')
        ->assertHasNoErrors();

    $saved = $widget->refresh()->meta;

    expect(data_get($saved, $field))->toBe('Run by the Bell family')
        ->and(foundationStillHolds($saved, $meta))->toBeTrue();
})->with([
    'footer, with keys the editor has no field for' => ['footer', ['brandName' => 'Bell Bakery', 'columns' => [
        ['heading' => 'Find us', 'lines' => ['2 High Street', 'Marrowby'], 'hours' => [['day' => 'Monday', 'hours' => 'Closed', 'note' => 'Holiday']], 'links' => [['label' => 'Map', 'url' => '/map', 'icon' => 'pin']], 'tone' => 'pale'],
        ['heading' => 'Shop', 'links' => [['label' => 'Bread', 'url' => '/bread', 'rel' => ['nofollow']]]],
    ]], 'legal'],
    'header' => ['navigation', ['brandName' => 'Bell Bakery', 'items' => [['label' => 'Bread', 'url' => '/bread', 'icon' => 'loaf']], 'ctaLabel' => 'Order', 'ctaUrl' => '/order', 'noticeLabel' => 'See more', 'noticeUrl' => '/news'], 'notice'],
    'opening' => ['hero', ['heading' => 'Fresh bread', 'actions' => [['label' => 'Order', 'url' => '/order', 'style' => 'secondary']], 'mediaUrl' => 'https://example.test/bread.jpg', 'trail' => [['label' => 'Home', 'url' => '/']]], 'credit'],
    'tiles' => ['features', ['items' => [['title' => 'Bread', 'summary' => 'Every day.', 'image' => 'https://example.test/bread.jpg', 'url' => '/bread', 'link_label' => 'See the bread']]], 'heading'],
    'tiles under their older name' => ['features', ['features' => [['title' => 'Bread', 'description' => 'Every day.', 'icon' => 'loaf']]], 'heading'],
    'list' => ['content-listing', ['variant' => 'dated', 'items' => [['title' => 'Open day', 'date' => '2026-05-02', 'url' => '/open-day']], 'pictures' => [['image' => 'https://example.test/bread.jpg', 'alt' => 'Bread']]], 'heading'],
    'contact' => ['contact-split', ['heading' => 'Write to us', 'form_handle' => 'contact', 'address_lines' => ['2 High Street', 'Marrowby'], 'opening_rows' => [['day' => 'Monday', 'hours' => '8 to 5']], 'latitude' => 55.1], 'answer_time'],
]);

it('shows the address, hours and answer time that an owner filled in, and nothing for an empty one', function (): void {
    $plain = foundationSectionHtml(['type' => 'contact-split', 'heading' => 'Write to us', 'address_lines' => ['2 High Street'], 'opening_rows' => [['day' => '', 'hours' => '8 to 5']], 'answer_time' => ' ']);
    $full = foundationSectionHtml(['type' => 'contact-split', 'heading' => 'Write to us', 'address_lines' => ['2 High Street'], 'opening_rows' => [['day' => 'Monday', 'hours' => '8 to 5'], ['day' => 'Sunday']], 'answer_time' => 'Within a day <b>']);

    [$plain, $full] = [new RenderedDocument($plain), new RenderedDocument($full)];

    expect($plain->elements('//aside//h3'))->toBeEmpty()
        ->and($plain->elements('//aside/*'))->toHaveCount(1)
        ->and($full->elements('//aside//h3'))->toHaveCount(3)
        ->and($full->elements('//aside//dt[.="Monday"]/following-sibling::dd[normalize-space(.)="8 to 5"]'))->toHaveCount(1)
        ->and($full->elements('//aside//dt[.="Sunday"]/following-sibling::dd[normalize-space(.)="Closed"]'))->toHaveCount(1)
        ->and($full->elements('//aside//p[contains(., "Within a day")]'))->toHaveCount(1);
});

it('shows no box for an address row that an owner added and left empty', function (): void {
    // Bug caught: "Add" in the editor and nothing typed left an empty box beside the form.
    $empty = new RenderedDocument(foundationSectionHtml(['type' => 'contact-split', 'heading' => 'Write to us', 'address_lines' => [null, ' ']]));
    $one = new RenderedDocument(foundationSectionHtml(['type' => 'contact-split', 'heading' => 'Write to us', 'address_lines' => ['2 High Street', null, '']]));

    expect($empty->elements('//aside/*'))->toBeEmpty()
        ->and($one->elements('//aside/address/div'))->toHaveCount(1);
});

it('keeps headings in order when a section has no heading of its own', function (array $meta): void {
    expect(foundationSectionHtml($meta))->toContain('<h2 class="fs-subheading">')->not->toContain('<h3')
        ->and(foundationSectionHtml([...$meta, 'heading' => 'What is on']))->toContain('<h3 class="fs-subheading">');
})->with([
    'dated rows' => [['type' => 'content-listing', 'variant' => 'dated', 'items' => [['title' => 'Open day']]]],
    'tiles' => [['type' => 'features', 'items' => [['title' => 'Loaves']]]],
    'notes beside opening hours' => [['type' => 'opening-hours', 'notes' => [['title' => 'Getting in']]]],
]);

it('links a picture credit to its source and its licence', function (?string $variant): void {
    $html = foundationSectionHtml(['type' => 'hero', 'variant' => $variant, 'heading' => 'Visit', 'mediaUrl' => '/images/hall.webp', 'credit' => 'Photograph: Ann Bell, cropped.', 'creditUrl' => 'https://example.com/hall', 'licence' => 'CC BY 4.0', 'licenceUrl' => 'https://creativecommons.org/licenses/by/4.0/']);

    expect($html)->toContain('<a href="https://example.com/hall">Photograph: Ann Bell, cropped.</a>')
        ->toContain('<a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>');
})->with([null, 'page']);

it('says one heading and one text with a form: those of the block, and the ones of the form only where the block has none', function (?string $variant, array $words): void {
    CapellCore::forcePackageInstalled('capell-app/form-builder');
    $html = foundationSectionHtml(['type' => 'form', 'variant' => $variant, 'form_handle' => 'foundation-enquiry', 'form_name' => 'Send us a message', 'form_description' => 'We answer soon.', ...$words]);

    // Bug caught: a heading somebody typed stood above the name of the form, so visitors read two.
    foreach (['heading' => 'withoutName', 'summary' => 'withoutDescription'] as $word => $leftOut) {
        $isSaid = filled($words[$word] ?? null);
        expect($html)->toContain('"' . $leftOut . '":' . ($isSaid ? 'true' : 'false'));

        if ($isSaid) {
            expect(substr_count($html, '>' . PHP_EOL . '                ' . $words[$word]))->toBe(1);
        }
    }
})->with([null, 'encouraging'])->with([
    'nothing of its own' => [[]],
    'a new heading' => [['heading' => 'Write to us']],
    'a new text' => [['summary' => 'Ask us anything.']],
    'both' => [['heading' => 'Write to us', 'summary' => 'Ask us anything.']],
    'the words of the form' => [['heading' => 'Send us a message', 'summary' => 'We answer soon.']],
    'boxes emptied again' => [['heading' => '', 'summary' => '']],
]);

it('says the words of a block when there is no form to draw', function (): void {
    expect(foundationSectionHtml(['type' => 'form', 'heading' => 'Write to us', 'summary' => 'Ask us anything.']))
        ->toContain('Write to us')->toContain('Ask us anything.');
});
