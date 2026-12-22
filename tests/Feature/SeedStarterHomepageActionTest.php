<?php

declare(strict_types=1);

use Capell\Core\Enums\ContentStructure;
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
use Capell\Hero\Actions\InstallHeroLayoutDefaultsAction;
use Capell\Hero\Health\HeroHealthCheck;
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

    // A real install runs Layout Builder's hero setup too, which puts a hero band above the page content.
    InstallHeroLayoutDefaultsAction::run();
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

    expect(data_get($layout->containers, 'main.widgets.*.widget_key'))->toBe([
        SeedStarterHomepageAction::HERO_KEY,
        'page-content',
        SeedStarterHomepageAction::STORY_KEY,
        SeedStarterHomepageAction::CALL_TO_ACTION_KEY,
    ])
        ->and(data_get($layout->containers, 'header'))->toBe($header)
        ->and(data_get($layout->containers, 'header.widgets'))->toBe([AuthMenuWidget::block()])
        ->and($layout->getAttribute('updated_by'))->toBeNull()
        ->and(data_get($contact->translation, 'meta.description'))->toBeString()->not->toBeEmpty()
        ->and(Page::query()->homePage()->firstOrFail()->translation?->title)->toBe('Welcome to Harbour Joinery')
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

    // The Hero doctor check has to accept what the seeder wrote, or a fresh starter install reports a false failure.
    expect((new HeroHealthCheck)->homeLayoutDefaultsCheck()->passed)->toBeTrue();

    // The seeded homepage is what a visitor opens first, so it has to render.
    $html = (string) $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('Welcome to Harbour Joinery')
        ->toContain('What we do')
        ->toContain('Let us know what you need')
        ->toContain('/contact"');

    // The installer's placeholder hero band is gone, so the site-named welcome shows once, in one hero.
    preg_match('/<main\b.*<\/main>/s', $html, $main);
    $titles = Widget::query()->whereIn('key', SeedStarterHomepageAction::WIDGET_KEYS)->with('translations')->get()->pluck('translations')->flatten()->pluck('title');

    expect(substr_count($main[0] ?? '', 'Welcome to Harbour Joinery'))->toBe(1)
        ->and(substr_count($main[0] ?? '', 'hero-page-content'))->toBe(0)
        ->and(data_get($layout->containers, 'hero'))->toBeNull()
        ->and($titles->duplicates()->all())->toBe([]);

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

function starterHomepageSeeded(): Page
{
    CapellCore::forcePackageInstalled(FoundationThemeServiceProvider::$packageName);
    starterHomepageFreshInstall();
    event(new CapellInstallationCompleted);

    return Page::query()->homePage()->firstOrFail();
}

function starterHomepageMain(string $html): string
{
    preg_match('/<main\b.*<\/main>/s', $html, $main);

    return $main[0] ?? '';
}

it('shows visitors what an author types in the home page fields', function (): void {
    $home = starterHomepageSeeded();
    $translation = $home->translation;
    throw_unless($translation instanceof Translation, RuntimeException::class, 'Expected the home page copy.');

    $translation->update([
        'title' => 'Oak kitchens',
        'content' => '<p>Fitted within a week.</p>',
        'meta' => [...(is_array($translation->meta) ? $translation->meta : []), 'hero' => '<p>Made to measure.</p>'],
    ]);

    expect(starterHomepageMain((string) $this->get('/')->assertOk()->getContent()))
        ->toContain('Oak kitchens')
        ->toContain('Made to measure.')
        ->toContain('Fitted within a week.')
        ->not->toContain('What we do')
        ->not->toContain('Friendly, reliable help');
});

it('keeps copy an author typed into the starter hero itself', function (): void {
    $home = starterHomepageSeeded();
    Widget::query()->where('key', SeedStarterHomepageAction::HERO_KEY)->firstOrFail()->translations()
        ->where('language_id', $home->translation?->language_id)->firstOrFail()
        ->update(['title' => 'Typed on the canvas']);

    expect(starterHomepageMain((string) $this->get('/')->assertOk()->getContent()))
        ->toContain('Typed on the canvas')
        ->toContain('Friendly, reliable help')
        ->not->toContain('Welcome to Harbour Joinery');
});

it('shows the images an author chose for the page and the hero, with no editing state', function (array $pageSource, array $heroSource, string $pageImage, string $heroImage): void {
    $home = starterHomepageSeeded();
    $home->forceFill(['meta' => [...($home->meta ?? []), 'image_source' => $pageSource]])->save();
    $hero = Widget::query()->where('key', SeedStarterHomepageAction::HERO_KEY)->firstOrFail();
    $hero->forceFill(['meta' => [...($hero->meta ?? []), 'image_source' => $heroSource]])->save();

    $html = (string) $this->get('/')->assertOk()->getContent();

    expect(starterHomepageMain($html))
        ->toContain($pageImage)
        ->toContain($heroImage)
        ->not->toContain('first-screen')
        ->and($html)
        ->not->toContain('image_source')
        ->not->toContain('page_copy')
        ->not->toContain('data-capell-editor')
        ->not->toContain('wire:snapshot');
})->with([
    'uploaded files' => [
        ['type' => 'upload', 'path' => 'capell/image-sources/shopfront.jpg'],
        ['type' => 'upload', 'path' => 'capell/image-sources/workshop.jpg'],
        '/capell/image-sources/shopfront.jpg',
        '/capell/image-sources/workshop.jpg',
    ],
    'pasted links' => [
        ['type' => 'url', 'url' => 'https://images.unsplash.com/shopfront.jpg'],
        ['type' => 'url', 'url' => 'https://images.unsplash.com/workshop.jpg'],
        'https://images.unsplash.com/shopfront.jpg',
        'https://images.unsplash.com/workshop.jpg',
    ],
]);

it('shows the hero text typed on an ordinary page, until the hero is removed', function (): void {
    starterHomepageSeeded();
    $contact = Page::query()->where('name', 'Contact')->firstOrFail();
    $translation = $contact->translation;
    throw_unless($translation instanceof Translation, RuntimeException::class, 'Expected the Contact page copy.');
    $translation->update(['meta' => [...(is_array($translation->meta) ? $translation->meta : []), 'hero' => '<p>Baking since 1987.</p>']]);

    expect(substr_count(starterHomepageMain((string) $this->get('/contact')->assertOk()->getContent()), 'Baking since 1987.'))->toBe(1);

    $contact->forceFill(['meta' => [...($contact->meta ?? []), 'show_hero' => false]])->save();

    expect((string) $this->get('/contact')->assertOk()->getContent())->not->toContain('Baking since 1987.');
});

it('leaves the hero text to the hero band where a layout has one', function (): void {
    CapellCore::forcePackageInstalled(FoundationThemeServiceProvider::$packageName);
    starterHomepageFreshInstall();
    $translation = Page::query()->homePage()->firstOrFail()->translation;
    throw_unless($translation instanceof Translation, RuntimeException::class, 'Expected the home page copy.');
    $translation->update(['meta' => [...(is_array($translation->meta) ? $translation->meta : []), 'hero' => '<p>Baking since 1987.</p>']]);

    expect(substr_count(starterHomepageMain((string) $this->get('/')->assertOk()->getContent()), 'Baking since 1987.'))->toBe(1);
});

/** A home page without a hero widget, holding this title, hero text and edited content. */
function starterHomepageWithoutHero(string $hero, ?string $title = null, ?string $siteName = null): void
{
    CapellCore::forcePackageInstalled(FoundationThemeServiceProvider::$packageName);
    [$site, $layout] = starterHomepageFreshInstall();
    $layout->forceFill(['containers' => ['main' => ['widgets' => [['widget_key' => 'page-content']]]]])->saveQuietly();

    if ($siteName !== null) {
        $site->update(['name' => $siteName]);
        $site->translations()->firstOrFail()->update(['title' => $siteName]);
    }

    $translation = Page::query()->homePage()->firstOrFail()->translation;
    throw_unless($translation instanceof Translation, RuntimeException::class, 'Expected the home page copy.');
    $translation->update([
        'title' => $title ?? $translation->title,
        'content' => '<p>Bespoke kitchens.</p>',
        'meta' => [...(is_array($translation->meta) ? $translation->meta : []), 'hero' => $hero],
    ]);
}

it('never shows installer placeholder hero text', function (string $hero, ?string $title, ?string $siteName): void {
    starterHomepageWithoutHero($hero, $title, $siteName);

    expect(starterHomepageMain((string) $this->get('/')->assertOk()->getContent()))
        ->toContain('Bespoke kitchens.')
        ->not->toContain(strip_tags($hero));
})->with([
    'as installed' => ['<p>Welcome to Harbour Joinery</p>', null, null],
    'title changed' => ['<p>Welcome to Harbour Joinery</p>', 'Oak kitchens', null],
    'title, site name and content changed by guided setup' => ['<p>Welcome to Capell</p>', 'Oak kitchens', 'Oak and Sons'],
    'a punctuated name the site still carries' => ['<p>Welcome to Dr. Smith</p>', null, 'Dr. Smith'],
    'the hero setup line' => ['<p>Shape this page around your content, navigation, and publishing workflow.</p>', null, null],
]);

it('shows longer hero text an author wrote with the same opening words', function (string $hero, string $shown): void {
    starterHomepageWithoutHero($hero);

    expect(starterHomepageMain((string) $this->get('/')->assertOk()->getContent()))->toContain($shown);
})->with([
    'a sentence' => ['<p>Welcome to our bakery, open every day.</p>', 'open every day.'],
    'formatted' => ['<p>Welcome to the <strong>oak workshop</strong></p>', '<strong>oak workshop</strong>'],
    'two paragraphs' => ['<p>Welcome to the workshop</p><p>Open daily</p>', 'Open daily'],
]);

it('shows no image once the uploaded or linked one is removed', function (array $source): void {
    starterHomepageSeeded();
    $hero = Widget::query()->where('key', SeedStarterHomepageAction::HERO_KEY)->firstOrFail();
    $hero->forceFill(['meta' => [...($hero->meta ?? []), 'image_source' => $source]])->save();

    expect(starterHomepageMain((string) $this->get('/')->assertOk()->getContent()))
        ->toContain('Welcome to Harbour Joinery')
        ->not->toContain('first-screen');
})->with([
    'upload' => [['type' => 'upload', 'path' => null]],
    'link' => [['type' => 'url', 'url' => null]],
]);

it('shows the page image on a page edited with blocks', function (): void {
    starterHomepageSeeded();
    $contact = Page::query()->where('name', 'Contact')->firstOrFail();
    $contact->forceFill([
        'content_structure_override' => ContentStructure::Blocks->value,
        'meta' => [...($contact->meta ?? []), 'image_source' => ['type' => 'upload', 'path' => 'capell/image-sources/counter.jpg']],
    ])->save();
    $translation = $contact->translation;
    throw_unless($translation instanceof Translation, RuntimeException::class, 'Expected the Contact page copy.');
    $translation->forceFill(['content' => json_encode([['type' => 'title', 'data' => ['title' => 'Saved block title']]], JSON_THROW_ON_ERROR)])->save();

    expect(starterHomepageMain((string) $this->get('/contact')->assertOk()->getContent()))
        ->toContain('Saved block title')
        ->toContain('/capell/image-sources/counter.jpg');
});

it('keeps a library image off a blocks page that never drew it', function (): void {
    starterHomepageSeeded();
    $contact = Page::query()->where('name', 'Contact')->firstOrFail();
    $contact->addMedia(dirname(__DIR__, 2) . '/publishes/demo-media/first-screen.webp')->preservingOriginal()->toMediaCollection('image');
    $contact->forceFill(['content_structure_override' => ContentStructure::Blocks->value])->save();
    $translation = $contact->translation;
    throw_unless($translation instanceof Translation, RuntimeException::class, 'Expected the Contact page copy.');
    $translation->forceFill(['content' => json_encode([['type' => 'title', 'data' => ['title' => 'Saved block title']]], JSON_THROW_ON_ERROR)])->save();

    expect(starterHomepageMain((string) $this->get('/contact')->assertOk()->getContent()))
        ->toContain('Saved block title')
        ->not->toContain('first-screen');
});
