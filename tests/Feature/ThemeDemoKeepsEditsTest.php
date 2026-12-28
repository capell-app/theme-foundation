<?php

declare(strict_types=1);

use Capell\Core\Enums\LayoutEnum;
use Capell\Core\Enums\MediaCollectionEnum;
use Capell\Core\Enums\PageTypeEnum;
use Capell\Core\Models\Language;
use Capell\Core\Models\Layout;
use Capell\Core\Models\Page;
use Capell\Core\Models\Site;
use Capell\Core\Models\Theme;
use Capell\Core\Support\Creator\PageCreator;
use Capell\FoundationTheme\Console\Commands\DemoCommand;
use Capell\FoundationTheme\Contracts\ProvidesThemeDemoContent;
use Capell\FoundationTheme\Data\ThemeDemoInstallData;
use Capell\FoundationTheme\Support\Demo\FoundationDemoContent;
use Capell\FoundationTheme\Support\Demo\ThemeDemoPageDefinition;
use Capell\FoundationTheme\Support\Demo\ThemeDemoPageInstaller;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\Creator\WidgetCreator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;

/** The sample of a theme with one page of two sections, whose words a later version of the theme may change. */
function sampleDemo(string $words = 'Sample'): ProvidesThemeDemoContent
{
    return new class($words) implements ProvidesThemeDemoContent
    {
        public function __construct(private readonly string $words) {}

        /** @return array<int, ThemeDemoPageDefinition> */
        #[Override]
        public function definitions(string $themeKey, string $themeName, string $baseUrl): array
        {
            return [new ThemeDemoPageDefinition(
                surface: 'homepage',
                name: 'Sample home',
                title: $this->words . ' title',
                slug: 'sample-home',
                content: '<p>' . $this->words . ' text.</p>',
                renderData: [],
                containers: [
                    'header' => ['meta' => ['navigation' => ['items' => [['label' => $this->words . ' menu', 'url' => '/sample-home']]]], 'widgets' => []],
                    'main' => ['widgets' => [
                        ['widget_key' => 'page-content', 'occurrence' => 1],
                        ['widget_key' => 'sample-hero-1', 'occurrence' => 1],
                        ['widget_key' => 'sample-cta-1', 'occurrence' => 1],
                    ]],
                ],
                widgets: [
                    ['method' => 'pageContentWidget'],
                    ['method' => 'bespokeContentWidget', 'args' => ['sample-hero-1', 'Sample hero', 'capell.widget.page-content', ['heading' => $this->words . ' heading', 'type' => 'hero']]],
                    ['method' => 'bespokeContentWidget', 'args' => ['sample-cta-1', 'Sample call', 'capell.widget.page-content', ['heading' => $this->words . ' call', 'type' => 'cta']]],
                ],
            )];
        }
    };
}

function installSampleDemo(string $siteName, string $words = 'Sample', bool $force = false): ThemeDemoInstallData
{
    $data = new ThemeDemoInstallData([$siteName], ['en'], 'https://keeps-edits.test', force: $force);
    ThemeDemoPageInstaller::run($data, 'sample', 'Sample theme', sampleDemo($words));

    return $data;
}

function demoSection(string $key, string $siteName): Widget
{
    return Widget::query()->where('key', WidgetCreator::keyForSite($key, Site::query()->where('name', $siteName)->sole()))->sole();
}

function demoPage(string $siteName, string $surface = 'homepage'): Page
{
    return Site::query()->where('name', $siteName)->sole()->pages()->where('meta->theme_demo->surface', $surface)->sole();
}

it('keeps the edits of one site when the Foundation demo runs again for it and for another site', function (): void {
    Artisan::registerCommand(resolve(DemoCommand::class));
    $install = static fn (string $site): int => Artisan::call('capell:theme-foundation-demo', [
        '--site' => [$site], '--language' => ['en'], '--base-url' => 'https://keeps-edits.test', '--force' => true,
    ]);
    $hero = 'foundation-hero-homepage-1';
    $menu = 'foundation-navigation-homepage-1';

    expect($install('Site A'))->toBe(0)
        ->and(Artisan::output())->not->toContain('alone');
    $sampleHeading = data_get(demoSection($hero, 'Site A')->meta, 'heading');
    $sampleMenu = data_get(demoSection($menu, 'Site A')->meta, 'items.0.label');
    $sampleTitle = demoPage('Site A')->translations()->firstOrFail()->title;
    expect($sampleHeading)->toBeString()->and($sampleMenu)->toBeString();

    $edit = static function (string $key, string $field, string $words, string $site): void {
        $section = demoSection($key, $site);
        $meta = $section->meta ?? [];
        data_set($meta, $field, $words);
        $section->update(['meta' => $meta]);
    };
    $edit($hero, 'heading', 'Our own heading', 'Site A');
    $edit($menu, 'items.0.label', 'Our own label', 'Site A');
    demoPage('Site A')->translations()->sole()->update(['title' => 'Our own title']);
    Site::query()->where('name', 'Site A')->sole()->translations()->sole()->update(['title' => 'Our own name']);

    expect($install('Site A'))->toBe(0)
        ->and(Artisan::output())->toContain('Left 2 demo sections alone')->toContain('Left 1 demo page alone')
        // Nobody arranged a layout, so none may count as changed: a layout that never matches its own record is never refreshed.
        ->not->toContain('demo layout')
        ->and($install('Site B'))->toBe(0);

    expect(data_get(demoSection($hero, 'Site A')->meta, 'heading'))->toBe('Our own heading')
        ->and(data_get(demoSection($menu, 'Site A')->meta, 'items.0.label'))->toBe('Our own label')
        ->and(demoPage('Site A')->translations()->firstOrFail()->title)->toBe('Our own title')
        ->and(Site::query()->where('name', 'Site A')->sole()->translations()->firstOrFail()->title)->toBe('Our own name')
        ->and(data_get(demoSection($hero, 'Site B')->meta, 'heading'))->toBe($sampleHeading)
        ->and(data_get(demoSection($menu, 'Site B')->meta, 'items.0.label'))->toBe($sampleMenu)
        ->and(demoPage('Site B')->translations()->firstOrFail()->title)->toBe($sampleTitle);

    $edit($hero, 'heading', 'Words of B', 'Site B');

    expect(data_get(demoSection($hero, 'Site A')->meta, 'heading'))->toBe('Our own heading');
});

it('refreshes what nobody has touched, section by section', function (): void {
    installSampleDemo('Site A');
    demoSection('sample-hero-1', 'Site A')->update(['meta' => ['heading' => 'Our own heading', 'type' => 'hero']]);

    $data = installSampleDemo('Site A', 'Newer');
    $page = demoPage('Site A');

    expect(demoSection('sample-hero-1', 'Site A')->meta['heading'] ?? null)->toBe('Our own heading')
        ->and(demoSection('sample-cta-1', 'Site A')->meta['heading'] ?? null)->toBe('Newer call')
        ->and($page->translations()->firstOrFail()->title)->toBe('Newer title')
        ->and(data_get($page->layout?->containers, 'header.meta.navigation.items.0.label'))->toBe('Newer menu')
        ->and([$data->kept->sections, $data->kept->pages, $data->kept->layouts])->toBe([1, 0, 0]);
});

it('keeps a layout that somebody arranged, with its menu, and refreshes only the sections still in it', function (Closure $arrange): void {
    installSampleDemo('Site A');
    $layout = demoPage('Site A')->layout ?? throw new RuntimeException('Expected a layout.');
    $layout->update(['containers' => $arrange($layout->containers)]);
    $arranged = $layout->refresh()->containers;
    demoSection('sample-cta-1', 'Site A')->delete();

    $data = installSampleDemo('Site A', 'Newer');

    expect($layout->refresh()->containers)->toBe($arranged)
        ->and(demoSection('sample-hero-1', 'Site A')->meta['heading'] ?? null)->toBe('Newer heading')
        ->and(Widget::query()->where('key', 'like', 'sample-cta-1%')->exists())->toBeFalse()
        ->and([$data->kept->sections, $data->kept->pages, $data->kept->layouts])->toBe([0, 0, 1]);
})->with([
    'a menu label' => [static function (array $areas): array {
        Arr::set($areas, 'header.meta.navigation.items.0.label', 'Our own label');

        return $areas;
    }],
    'a section less' => [static function (array $areas): array {
        array_pop($areas['main']['widgets']);

        return $areas;
    }],
    'another order of the areas' => [static fn (array $areas): array => array_reverse($areas, true)],
]);

it('leaves the rows of an older demo to the pages that use them', function (): void {
    installSampleDemo('Site A');
    // An older demo wrote rows without a site in the key and kept no record of what it wrote.
    $page = demoPage('Site A');
    $layout = $page->layout ?? throw new RuntimeException('Expected a layout.');
    $containers = json_encode($layout->containers, JSON_THROW_ON_ERROR);

    foreach (['sample-hero-1', 'sample-cta-1'] as $key) {
        $section = demoSection($key, 'Site A');
        $containers = str_replace($section->key, $key, $containers);
        $section->update(['key' => $key, 'admin' => null]);
    }

    $layout->update(['containers' => json_decode($containers, true, flags: JSON_THROW_ON_ERROR), 'admin' => null]);
    $page->update(['admin' => null]);
    $rows = static fn (): array => Widget::query()->whereIn('key', ['sample-hero-1', 'sample-cta-1'])->orderBy('id')->get()->map->getAttributes()->all();
    $before = [$rows(), $layout->refresh()->getAttributes(), $page->refresh()->getAttributes()];

    $data = installSampleDemo('Site A', 'Newer');
    installSampleDemo('Site B', 'Newer');

    expect([$rows(), $layout->refresh()->getAttributes(), $page->refresh()->getAttributes()])->toBe($before)
        ->and($rows())->toHaveCount(2)
        ->and(Widget::query()->where('key', 'like', 'sample-%')->count())->toBe(4)
        ->and(demoSection('sample-hero-1', 'Site B')->meta['heading'] ?? null)->toBe('Newer heading')
        ->and([$data->kept->sections, $data->kept->pages, $data->kept->layouts])->toBe([2, 1, 1]);
});

it('keeps the settings of a theme, of the shared page text and of a page, also with force', function (): void {
    installSampleDemo('Site A');
    $theme = Theme::query()->where('key', 'sample')->sole();
    $theme->update(['name' => 'Our own theme', 'meta' => [...($theme->meta ?? []), 'header' => false, 'footer_color' => '#123456']]);
    $pageText = Widget::query()->where('key', 'page-content')->sole();
    $pageText->update(['name' => 'Our own page text', 'meta' => ['page_content' => ['content']]]);
    $page = demoPage('Site A');
    $page->clearMediaCollection(MediaCollectionEnum::Image->value);
    $page->clearMediaCollection(MediaCollectionEnum::SocialImage->value);
    $page->forceFill(['order' => 7])->saveQuietly();

    installSampleDemo('Site A', force: true);

    expect($theme->refresh()->name)->toBe('Our own theme')
        ->and($theme->meta)->toMatchArray(['header' => false, 'footer_color' => '#123456'])
        ->and($pageText->refresh()->name)->toBe('Our own page text')
        ->and($pageText->meta)->toBe(['page_content' => ['content']])
        ->and($page->refresh()->order)->toBe(7)
        ->and($page->media()->count())->toBe(0);
});

it('keeps an error page whose words somebody wrote before the demo came', function (): void {
    $language = Language::factory()->english()->create();
    $site = Site::factory()->withTranslations($language)->create(['name' => 'Site A', 'language_id' => $language->id]);
    $page = resolve(PageCreator::class)->createErrorPage($site);
    $page->translations()->sole()->update(['content' => '<p>Ring us and we will find it.</p>']);
    $before = $page->refresh()->getAttributes();

    ThemeDemoPageInstaller::run(new ThemeDemoInstallData(['Site A'], ['en'], 'https://keeps-edits.test'), 'foundation', 'Foundation', new FoundationDemoContent);

    expect($page->refresh()->getAttributes())->toBe($before)
        ->and($page->layout?->key)->toBe(LayoutEnum::System->value)
        ->and($page->translations()->firstOrFail()->content)->toBe('<p>Ring us and we will find it.</p>')
        ->and(Layout::query()->where('site_id', $site->id)->where('meta->theme_demo->surface', 'not-found')->exists())->toBeFalse();
});

it('says so when a page of the owner has the name of a sample page, and leaves that page alone', function (): void {
    Artisan::registerCommand(resolve(DemoCommand::class));
    $language = Language::factory()->english()->create();
    $site = Site::factory()->withTranslations($language)->create(['name' => 'Site A', 'language_id' => $language->id]);
    $name = (new FoundationDemoContent)->definitions('default', 'Foundation', 'https://keeps-edits.test')[0]->name;
    $page = resolve(PageCreator::class)->createPage(['name' => $name, 'type_key' => PageTypeEnum::Home, 'translations' => ['en' => ['title' => 'Our own page']]], $site, $site->languages);
    $before = $page->refresh()->getAttributes();

    expect(Artisan::call('capell:theme-foundation-demo', ['--site' => ['Site A'], '--language' => ['en'], '--base-url' => 'https://keeps-edits.test']))->toBe(0)
        ->and(Artisan::output())->toContain('A page of yours is already called "' . $name . '", so the sample\'s was not added.')
        ->not->toContain('demo page alone')
        ->and($page->refresh()->getAttributes())->toBe($before);
});

it('makes a layout of the sample the default one only on a site that the demo makes', function (): void {
    Site::factory()->create(['name' => 'Site A']);

    installSampleDemo('Site A');
    installSampleDemo('Site B');

    expect(demoPage('Site A')->layout?->default)->toBeFalse()
        ->and(demoPage('Site B')->layout?->default)->toBeTrue();
});

it('leaves the theme of a demo page to its site, and refreshes the page after the site changed theme', function (): void {
    installSampleDemo('Site A');
    $layout = demoPage('Site A')->layout()->sole();
    expect($layout->theme_id)->toBeNull();

    Site::query()->where('name', 'Site A')->sole()->forceFill(['theme_id' => Theme::factory()->createOne()->getKey()])->save();
    installSampleDemo('Site A', 'New', force: true);

    expect($layout->refresh())
        ->theme_id->toBeNull()
        ->name->toStartWith('New title');
});
