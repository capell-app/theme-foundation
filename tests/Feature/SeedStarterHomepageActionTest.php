<?php

declare(strict_types=1);

use Capell\Core\Enums\LayoutEnum;
use Capell\Core\Events\CapellInstallationCompleted;
use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\Language;
use Capell\Core\Models\Layout;
use Capell\Core\Models\Page;
use Capell\Core\Models\PageUrl;
use Capell\Core\Models\Site;
use Capell\Core\Models\SiteDomain;
use Capell\Core\Models\Theme;
use Capell\Core\Models\Translation;
use Capell\Core\Support\Creator\PageCreator;
use Capell\FoundationTheme\Actions\InstallFoundationThemeLayoutDefaultsAction;
use Capell\FoundationTheme\Actions\SeedStarterHomepageAction;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\FoundationTheme\Support\AuthMenuWidget;
use Capell\LayoutBuilder\Enums\ActionLinkEnum;
use Capell\LayoutBuilder\Models\Widget;
use Capell\Tests\Fixtures\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * A fresh brochure install as the installer leaves it: one site recorded as a marketing install,
 * the Foundation Home layout (header plus page content) and the installer's welcome home page.
 *
 * @return array{0: Site, 1: Layout}
 */
function starterHomepageFreshInstall(string $suite = 'marketing'): array
{
    Storage::fake('public');
    config(['media-library.disk_name' => 'public']);

    $language = Language::factory()->english()->create();
    $site = Site::factory()
        ->language($language)
        ->theme(Theme::factory()->default()->createOne())
        ->withTranslations($language, ['title' => 'Harbour Joinery'])
        ->create(['name' => 'harbour joinery', 'status' => true, 'meta' => ['install_suite' => $suite]]);
    SiteDomain::query()->updateOrCreate(
        ['site_id' => $site->id, 'domain' => 'localhost', 'path' => null],
        ['scheme' => 'http', 'language_id' => $language->id, 'status' => true, 'default' => true],
    );

    InstallFoundationThemeLayoutDefaultsAction::run();
    resolve(PageCreator::class)->createHomePage($site, Language::query()->get());

    return [$site, Layout::query()->where('key', LayoutEnum::Home->value)->firstOrFail()];
}

it('fills an untouched brochure homepage once, keeping the header and leaving first run untouched', function (): void {
    CapellCore::forcePackageInstalled(FoundationThemeServiceProvider::$packageName);
    [$site, $layout] = starterHomepageFreshInstall();
    $header = data_get($layout->containers, 'header');

    event(new CapellInstallationCompleted);

    $layout->refresh();
    $hero = Widget::query()->where('key', SeedStarterHomepageAction::HERO_KEY)->firstOrFail();
    $closing = Widget::query()->where('key', SeedStarterHomepageAction::CALL_TO_ACTION_KEY)->firstOrFail();
    $contact = Page::query()->where('site_id', $site->getKey())->whereRelation('translation', 'title', 'Contact')->firstOrFail();

    expect(data_get($layout->containers, 'main.widgets.*.widget_key'))->toBe(SeedStarterHomepageAction::WIDGET_KEYS)
        ->and(data_get($layout->containers, 'header'))->toBe($header)
        ->and(data_get($layout->containers, 'header.widgets'))->toBe([AuthMenuWidget::block()])
        ->and($layout->getAttribute('updated_by'))->toBeNull()
        ->and(data_get($hero, 'translation.title'))->toBe('Welcome to Harbour Joinery')
        ->and($hero->getMeta('heading_size'))->toBe('h1')
        ->and($hero->getMedia('image'))->toHaveCount(1)
        ->and(Widget::query()->where('key', SeedStarterHomepageAction::STORY_KEY)->firstOrFail()->getMedia('image'))->toHaveCount(1);

    foreach ([$hero, $closing] as $widget) {
        $action = data_get($widget->getMeta('actions'), 0);
        throw_unless(is_array($action), RuntimeException::class, 'Expected the section to carry a button.');

        expect($action['type'])->toBe(ActionLinkEnum::Link->value)
            ->and($action['url'])->toBe('/contact')
            ->and(PageUrl::query()->where('pageable_type', $contact->getMorphClass())->where('pageable_id', $contact->getKey())->value('url'))->toBe('/contact');
    }

    // The seeded homepage is what a visitor opens first, so it has to render.
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toBeString()
        ->toContain('Welcome to Harbour Joinery')
        ->toContain('What we do')
        ->toContain('Let us know what you need')
        ->toContain('/contact"');

    $widgetCount = Widget::query()->count();
    $pageCount = Page::query()->count();

    expect(SeedStarterHomepageAction::run())->toBeFalse()
        ->and(Widget::query()->count())->toBe($widgetCount)
        ->and(Page::query()->count())->toBe($pageCount);
});

it('leaves a homepage alone once someone has changed it or the install is not a brochure site', function (Closure $change, string $suite): void {
    [, $layout] = starterHomepageFreshInstall($suite);
    $change($layout);
    $containers = $layout->refresh()->containers;
    $pageCount = Page::query()->count();
    $copy = Translation::query()->toBase()->orderBy('id')->get(['title', 'content', 'meta'])->all();

    expect(SeedStarterHomepageAction::run())->toBeFalse()
        ->and(Widget::query()->whereIn('key', SeedStarterHomepageAction::WIDGET_KEYS)->exists())->toBeFalse()
        ->and(Page::query()->count())->toBe($pageCount)
        ->and(Translation::query()->toBase()->orderBy('id')->get(['title', 'content', 'meta'])->all())->toEqual($copy)
        ->and($layout->refresh()->containers)->toBe($containers);
})->with([
    'a section added to the Home layout' => [function (Layout $layout): void {
        $containers = $layout->containers ?? [];
        data_set($containers, 'main.widgets.1', ['widget_key' => 'gallery']);
        $layout->forceFill(['containers' => $containers])->saveQuietly();
    }, 'marketing'],
    'the Home layout saved by a person' => [function (Layout $layout): void {
        $layout->forceFill(['updated_by' => User::factory()->create()->getKey()])->saveQuietly();
    }, 'marketing'],
    'the home page copy rewritten' => [function (): void {
        $translation = Page::query()->homePage()->firstOrFail()->translation;
        throw_unless($translation instanceof Translation, RuntimeException::class, 'Expected the home page copy.');
        $translation->update(['content' => '<p>Bespoke kitchens, made locally.</p>']);
    }, 'marketing'],
    'a blog install' => [function (): void {}, 'blog'],
    'the installer run again on a site a first install set up' => [function (): void {
        $site = Site::query()->sole();
        $site->forceFill(['meta' => [...($site->meta ?? []), 'guided_setup' => ['fresh_install_at' => now()->toIso8601String()]]])->save();
    }, 'marketing'],
    'a Contact page someone made' => [function (): void {
        resolve(PageCreator::class)->createPage([
            'name' => 'Contact',
            'translations' => ['en' => ['title' => 'Contact', 'content' => '<p>Call Sam on the workshop line.</p>', 'slug' => 'contact']],
        ], Site::query()->sole(), Language::query()->get());
    }, 'marketing'],
]);
