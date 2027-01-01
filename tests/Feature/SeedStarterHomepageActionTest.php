<?php

declare(strict_types=1);

use Capell\Admin\Actions\Dashboard\ResolveFirstRunStateAction;
use Capell\Admin\Data\Dashboard\FirstRunTaskData;
use Capell\Core\Actions\FirstRun\CompleteGuidedSetupAction;
use Capell\Core\Actions\FirstRun\MarkFreshInstallSitesAction;
use Capell\Core\Actions\SetupPageUrlsAction;
use Capell\Core\Data\FirstRun\GuidedSetupInputData;
use Capell\Core\Enums\ContentStructure;
use Capell\Core\Enums\LayoutEnum;
use Capell\Core\Events\CapellInstallationCompleted;
use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\Language;
use Capell\Core\Models\Layout;
use Capell\Core\Models\Page;
use Capell\Core\Models\Site;
use Capell\Core\Models\SiteDomain;
use Capell\Core\Models\Theme;
use Capell\Core\Models\Translation;
use Capell\Core\Support\Creator\PageCreator;
use Capell\Core\Support\Publishing\PublishSentinel;
use Capell\FoundationTheme\Actions\InstallFoundationThemeLayoutDefaultsAction;
use Capell\FoundationTheme\Actions\SeedStarterHomepageAction;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\FoundationTheme\Support\AuthMenuWidget;
use Capell\Hero\Actions\InstallHeroLayoutDefaultsAction;
use Capell\Hero\Health\HeroHealthCheck;
use Capell\LayoutBuilder\Filament\Resources\Pages\Pages\VisualEditorPage;
use Capell\LayoutBuilder\Livewire\Filament\LayoutBuilder;
use Capell\LayoutBuilder\Models\Widget;
use Capell\Tests\Fixtures\Models\User;
use Capell\Tests\Support\Concerns\CreatesAdminUser;
use Capell\Tests\Support\RenderedHtml;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(CreatesAdminUser::class);

afterEach(function (): void {
    $registrar = resolve(PermissionRegistrar::class);
    $registrar->setPermissionsTeamId(null);
    $registrar->teams = false;
    $registrar->forgetCachedPermissions();
    config(['permission.teams' => false]);
});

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
        ->create(['name' => 'Harbour Joinery', 'status' => true, 'meta' => ['install_suite' => $suite]]);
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

    expect(data_get($layout->containers, 'main.widgets.*.widget_key'))->toBe([SeedStarterHomepageAction::HERO_KEY, 'page-content'])
        ->and(data_get($layout->containers, 'header'))->toBe($header)
        ->and(data_get($layout->containers, 'header.widgets'))->toBe([AuthMenuWidget::block()])
        ->and($layout->getAttribute('updated_by'))->toBeNull()
        ->and(Page::query()->homePage()->firstOrFail()->translation?->title)->toBe('Welcome to Harbour Joinery')
        ->and($hero->getMeta('heading_size'))->toBe('h1')
        ->and($hero->getMedia('image'))->toHaveCount(1)
        // Only the home page: a page that needs the owner's own words is never put live for them.
        ->and(Page::query()->where('site_id', $site->getKey())->count())->toBe(1);

    // The Hero doctor check has to accept what the seeder wrote, or a fresh starter install reports a false failure.
    expect((new HeroHealthCheck)->homeLayoutDefaultsCheck()->passed)->toBeTrue();

    // The seeded homepage is what a visitor opens first, so it has to render.
    $main = starterHomepageMain((string) $this->get('/')->assertOk()->getContent());

    // The installer's placeholder hero band is gone, so the site-named welcome shows once, in one hero.
    expect(substr_count($main, 'Welcome to Harbour Joinery'))->toBe(1)
        ->and(substr_count($main, 'hero-page-content'))->toBe(0)
        ->and(data_get($layout->containers, 'hero'))->toBeNull()
        ->and($main)->toContain('This website is being prepared.')->not->toContain('<a ');

    $widgetCount = Widget::query()->count();

    expect(SeedStarterHomepageAction::run())->toBeFalse()
        ->and(Widget::query()->count())->toBe($widgetCount);
});

it('leaves a homepage alone once someone has changed it or the install is not a brochure site', function (Closure $change, string $suite): void {
    [, $layout] = starterHomepageFreshInstall($suite);
    $change($layout);
    $containers = $layout->refresh()->containers;
    $pageCount = Page::query()->count();
    $copy = Translation::query()->toBase()->orderBy('id')->get(['title', 'content', 'meta'])->all();

    expect(SeedStarterHomepageAction::run())->toBeFalse()
        ->and(Widget::query()->where('key', SeedStarterHomepageAction::HERO_KEY)->exists())->toBeFalse()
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
]);

function starterHomepageSeeded(): Page
{
    CapellCore::forcePackageInstalled(FoundationThemeServiceProvider::$packageName);
    starterHomepageFreshInstall();
    event(new CapellInstallationCompleted);

    return Page::query()->homePage()->firstOrFail();
}

/** An ordinary page of the starter site, for what a visitor sees away from the home page. */
function starterHomepageContactPage(): Page
{
    $site = Site::query()->sole();
    $page = resolve(PageCreator::class)->createPage([
        'name' => 'Contact',
        'translations' => ['en' => ['title' => 'Contact', 'content' => '<p>Call Sam on the workshop line.</p>', 'slug' => 'contact']],
    ], $site, Language::query()->get());
    throw_unless($page instanceof Page, RuntimeException::class, 'Expected the Contact page.');
    SetupPageUrlsAction::run($page);

    return $page->refresh();
}

function starterHomepageMain(string $html): string
{
    preg_match('/<main\b.*<\/main>/s', $html, $main);

    return $main[0] ?? '';
}

it('fetches the picture at the top of the home page at once, and the ones below when somebody scrolls to them', function (string $component): void {
    // Bug caught: the photo of the first screen was fetched last, after the fonts, so visitors saw a hole beside the words.
    $home = starterHomepageSeeded();
    $top = Widget::query()->where('key', SeedStarterHomepageAction::HERO_KEY)->sole();
    $top->update(['meta' => [...$top->meta ?? [], 'component' => $component]]);

    // The same widget again below it, also with a heading of the page's size.
    $below = $top->replicate(['uuid']);
    $below->forceFill(['key' => 'second-hero', 'name' => 'Second hero'])->save();
    $below->translations()->create(['language_id' => $home->translations()->sole()->language_id, 'title' => 'Our work', 'content' => '']);
    $below->addMedia(UploadedFile::fake()->image('below.jpg', 1200, 800))->toMediaCollection('image');

    $layout = Layout::query()->where('key', LayoutEnum::Home->value)->sole();
    $containers = $layout->containers ?? [];
    data_set($containers, 'main.widgets', [['widget_key' => 'deleted-widget'], ...Arr::array($containers, 'main.widgets'), ['widget_key' => 'second-hero']]);
    data_set($containers, 'more', ['widgets' => [['widget_key' => 'second-hero', 'occurrence' => 2]]]);
    $layout->forceFill(['containers' => $containers])->save();

    $page = new RenderedHtml((string) $this->get('/')->assertOk()->getContent());

    expect($page->count('//main//img'))->toBe(3)
        ->and($page->count('//main//img[@fetchpriority="high"][@loading="eager"]'))->toBe(1)
        ->and($page->count('(//main//img)[1][@fetchpriority="high"]'))->toBe(1)
        ->and($page->count('//main//img[@loading="lazy"][not(@fetchpriority)]'))->toBe(2);
})->with(['the default widget' => 'capell.widget.default', 'the banner image' => 'capell.widget.banner-image']);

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
        ->not->toContain('being prepared')
        ->not->toContain('come back another time');
});

// scripts/verify-postgresql.sh runs this test on PostgreSQL too: keep it to opening the two screens.
it('opens a new site for a visitor and in the visual editor', function (): void {
    $home = starterHomepageSeeded();

    expect(starterHomepageMain((string) $this->get('/')->assertOk()->getContent()))->toContain('Welcome to Harbour Joinery');

    test()->actingAsAdmin();
    $this->get(VisualEditorPage::getUrl(['record' => $home]))->assertOk();
    $containers = Livewire::test(LayoutBuilder::class, ['layout' => $home->layout, 'page' => $home, 'fullScreen' => true])
        ->assertOk()
        ->get('containers');

    expect($containers)->toHaveKey('main');
});

it('opens a new site with a picture that suits any business, not the one of the sample library', function (): void {
    starterHomepageSeeded();
    $picture = Widget::query()->where('key', SeedStarterHomepageAction::HERO_KEY)->firstOrFail()->getFirstMedia('image');
    $library = dirname(__DIR__, 2) . '/publishes/demo-media/first-screen.webp';

    expect($picture)->not->toBeNull()
        ->and(hash_file('sha256', (string) $picture?->getPath()))->not->toBe(hash_file('sha256', $library))
        ->and($picture?->name)->toBe(__('capell-theme-foundation::starter.hero_image'))
        ->and(starterHomepageMain((string) $this->get('/')->assertOk()->getContent()))->toContain('desk-by-a-window');
});

it('keeps copy an author typed into the starter hero itself', function (): void {
    $home = starterHomepageSeeded();
    Widget::query()->where('key', SeedStarterHomepageAction::HERO_KEY)->firstOrFail()->translations()
        ->where('language_id', $home->translation?->language_id)->firstOrFail()
        ->update(['title' => 'Typed on the canvas']);

    expect(starterHomepageMain((string) $this->get('/')->assertOk()->getContent()))
        ->toContain('Typed on the canvas')
        ->toContain('This website is being prepared.')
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
        ->not->toContain('desk-by-a-window')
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
    $contact = starterHomepageContactPage();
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
        ->not->toContain('desk-by-a-window');
})->with([
    'upload' => [['type' => 'upload', 'path' => null]],
    'link' => [['type' => 'url', 'url' => null]],
]);

it('shows the page image on a page edited with blocks', function (): void {
    starterHomepageSeeded();
    $contact = starterHomepageContactPage();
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
    $contact = starterHomepageContactPage();
    $contact->addMedia(dirname(__DIR__, 2) . '/publishes/demo-media/first-screen.webp')->preservingOriginal()->toMediaCollection('image');
    $contact->forceFill(['content_structure_override' => ContentStructure::Blocks->value])->save();
    $translation = $contact->translation;
    throw_unless($translation instanceof Translation, RuntimeException::class, 'Expected the Contact page copy.');
    $translation->forceFill(['content' => json_encode([['type' => 'title', 'data' => ['title' => 'Saved block title']]], JSON_THROW_ON_ERROR)])->save();

    expect(starterHomepageMain((string) $this->get('/contact')->assertOk()->getContent()))
        ->toContain('Saved block title')
        ->not->toContain('first-screen');
});

it('ticks Change the headline and Swap the photo only when the home page shows other ones', function (): void {
    // Bug caught: saving the page for any reason ticks both steps, or a real change ticks neither.
    CapellCore::forcePackageInstalled(FoundationThemeServiceProvider::$packageName);
    [$site] = starterHomepageFreshInstall();
    event(new CapellInstallationCompleted);
    $this->actingAsAdmin();
    $home = Page::query()->homePage()->firstOrFail();
    $states = static fn (): array => collect(ResolveFirstRunStateAction::run(auth()->user())->tasks)
        ->whereIn('key', ['headline', 'photo'])
        ->mapWithKeys(static fn (FirstRunTaskData $task): array => [$task->key => $task->complete])
        ->all();
    $home->forceFill(['visible_from' => PublishSentinel::draftValue()])->saveQuietly();

    // Before setup there is no headline of setup's to compare with.
    expect($states())->toBe([]);

    $title = $home->translations()->firstOrFail();
    $site->refresh();
    $site->forceFill(['meta' => [...$site->meta ?? [], 'guided_setup' => [
        'completed_at' => now()->toIso8601String(),
        'spec' => ['pages' => [['slug' => 'home', 'title' => $title->title]]],
    ]]])->save();
    expect($states())->toBe(['headline' => false, 'photo' => false]);

    $title->update(['content' => '<p>Doors and windows, made to measure.</p>']);
    expect($states())->toBe(['headline' => false, 'photo' => false]);

    $title->update(['title' => 'Joinery made on the harbour']);
    expect($states())->toBe(['headline' => true, 'photo' => false]);

    $hero = Widget::query()->where('key', SeedStarterHomepageAction::HERO_KEY)->firstOrFail();
    $hero->clearMediaCollection('image');
    $hero->forceFill(['meta' => [...($hero->meta ?? []), 'image_source' => ['type' => 'upload', 'path' => null]]])->save();
    expect($states()['photo'])->toBeFalse();

    $hero->forceFill(['meta' => [...($hero->meta ?? []), 'image_source' => ['type' => 'url', 'url' => 'https://images.unsplash.com/workshop.jpg']]])->save();
    expect($states()['photo'])->toBeTrue();

    $hero->forceFill(['meta' => collect($hero->meta)->except('image_source')->all()])->save();
    expect($states()['photo'])->toBeFalse();

    $hero->addMedia(UploadedFile::fake()->image('workshop.jpg'))->toMediaCollection('image');
    expect($states())->toBe(['headline' => true, 'photo' => true]);
});

/** A starter site whose owner finished guided setup and has not published the site yet. */
function starterHomepageAfterGuidedSetup(): Page
{
    CapellCore::forcePackageInstalled(FoundationThemeServiceProvider::$packageName);
    [$site] = starterHomepageFreshInstall();
    event(new CapellInstallationCompleted);
    MarkFreshInstallSitesAction::run();
    CompleteGuidedSetupAction::run(new GuidedSetupInputData(presetKey: 'service-business', siteName: 'Harbour & Sons'), $site->refresh());

    return Page::query()->homePage()->firstOrFail();
}

/** @return array<string, bool> */
function starterHomepageSteps(): array
{
    return collect(ResolveFirstRunStateAction::run(auth()->user())->tasks)
        ->whereIn('key', ['headline', 'photo'])
        ->mapWithKeys(static fn (FirstRunTaskData $task): array => [$task->key => $task->complete])
        ->all();
}

it('leaves Swap the photo to do on a site that still has the starter picture of before', function (): void {
    starterHomepageAfterGuidedSetup();
    $this->actingAsAdmin();
    $hero = Widget::query()->where('key', SeedStarterHomepageAction::HERO_KEY)->firstOrFail();
    $hero->clearMediaCollection('image');
    $hero->addMedia(dirname(__DIR__, 2) . '/publishes/demo-media/first-screen.webp')->preservingOriginal()->toMediaCollection('image');

    expect(starterHomepageSteps()['photo'])->toBeFalse();
});

it('leaves Change the headline to do between guided setup and publishing', function (): void {
    // Bug caught: the home page keeps the install's headline until the site is published, and the step was ticked for it.
    $title = starterHomepageAfterGuidedSetup()->translations()->firstOrFail();
    $this->actingAsAdmin();

    expect($title->title)->toBe('Welcome to Harbour Joinery')
        ->and(starterHomepageSteps())->toBe(['headline' => false, 'photo' => false]);

    // The visual editor keeps the owner's headline on the hero.
    $hero = Widget::query()->where('key', SeedStarterHomepageAction::HERO_KEY)->firstOrFail();
    $hero->translations()->where('language_id', $title->language_id)->firstOrFail()->update(['title' => 'Joinery made on the harbour']);
    expect(starterHomepageSteps())->toBe(['headline' => true, 'photo' => false]);
});

it('does not ask for the photo of somebody who may not change the layout', function (): void {
    // Bug caught: an Editor is sent to the page form to swap a photo that only the layout editor can change.
    $home = starterHomepageAfterGuidedSetup();
    $registrar = resolve(PermissionRegistrar::class);
    config(['permission.teams' => true]);
    $registrar->teams = true;
    $role = Role::findOrCreate('starter-page-editor', 'web');

    foreach (['View:Page', 'ViewAny:Page', 'Update:Page'] as $permission) {
        $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }

    $editor = $this->createUser();
    $editor->assignRoleForSite(Site::query()->findOrFail($home->site_id), 'starter-page-editor');

    $registrar->setPermissionsTeamId($home->site_id);
    $this->actingAs($editor);

    expect(starterHomepageSteps())->toBe(['headline' => false]);
});
