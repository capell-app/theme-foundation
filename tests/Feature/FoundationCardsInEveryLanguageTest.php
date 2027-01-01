<?php

declare(strict_types=1);

use Capell\Admin\Enums\CapellPermission;
use Capell\Core\Enums\Permissions\RoleTemplate;
use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\Blueprint;
use Capell\Core\Models\Language;
use Capell\Core\Models\Layout;
use Capell\Core\Models\Page;
use Capell\Core\Models\Site;
use Capell\FoundationTheme\Enums\FoundationSectionWidgetComponentEnum;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\FoundationTheme\View\Components\Widget\FoundationSection;
use Capell\LayoutBuilder\Actions\MakeIndependentWidgetCopyAction;
use Capell\LayoutBuilder\Livewire\Filament\LayoutBuilder;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\CapellLayoutManager;
use Capell\LayoutBuilder\Support\Words\WordsByLanguage;
use Capell\LayoutBuilder\Tests\Fixtures\PersonOnSite;
use Capell\LayoutBuilder\Tests\Support\PutsEditorDraftLive;
use Capell\Tests\Support\Concerns\CreatesAdminUser;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(CreatesAdminUser::class);

/*
 * The cards of a section and its opening are written by whoever may edit the page's content: their pictures, and their
 * words in each language of the site.
 */

beforeEach(function (): void {
    Storage::fake('public');
    config(['permission.teams' => true]);
    resolve(PermissionRegistrar::class)->teams = true;
    CapellCore::forcePackageInstalled(FoundationThemeServiceProvider::$packageName);
    Permission::findOrCreate(CapellPermission::PublishPage->name());
    test()->actingAsAdmin();
});

afterEach(function (): void {
    CapellLayoutManager::clearContainerWidgets();
    CapellCore::clearPackages();
});

/**
 * @param  array<string, mixed>  $meta
 * @return array{Page, Widget}
 */
function cardsPage(array $meta, bool $inGerman = true): array
{
    $languages = [Language::factory()->english()->create(), Language::factory()->create(['name' => 'Deutsch', 'code' => 'de', 'default' => false])];
    $site = Site::factory()->language($languages[0])->withTranslations($inGerman ? $languages : [$languages[0]])->create();
    $component = FoundationSectionWidgetComponentEnum::fromSectionType(is_string($meta['type']) ? $meta['type'] : '');
    $widget = Widget::factory()->create([
        'key' => 'cards',
        'blueprint_id' => Blueprint::factory()->create(['type' => 'widget'])->getKey(),
        'meta' => ['component' => $component?->value, ...$meta],
    ]);
    $layout = Layout::factory()->create(['site_id' => $site->getKey(), 'containers' => ['main' => ['widgets' => [['widget_key' => 'cards', 'occurrence' => 1]]]]]);
    $page = Page::factory()->site($site)->layout($layout)->withTranslations($inGerman ? $languages : [$languages[0]])
        ->create(['visible_from' => now()->subDay(), 'visible_until' => null]);

    return [$page->refresh(), $widget];
}

function cardsPanel(Page $page): Testable
{
    app()->forgetScopedInstances();
    CapellLayoutManager::clearContainerWidgets();

    return Livewire::test(LayoutBuilder::class, [
        'siteId' => $page->site_id, 'layoutId' => $page->layout_id, 'pageId' => $page->getKey(), 'pageClass' => Page::class, 'fullScreen' => true,
    ])->call('openInspectorWidget', 'main', 0);
}

/** Where the form keeps the first row of a list. */
function firstCard(Testable $panel, string $list = 'items'): string
{
    return 'inspectorWidgetData.meta.' . $list . '.' . array_key_first((array) $panel->get('inspectorWidgetData.meta.' . $list));
}

it('lets an Editor change the picture of a card, on a copy and not on the original', function (string $type, string $list, string $words): void {
    // Bug caught: the form of a card asked what its picture shows, and had no way to change the picture.
    [$page, $original] = cardsPage(['type' => $type, 'heading' => 'Rooms', $list => [['title' => 'Hall', 'image' => '/images/hall.webp', $words => 'The hall']]]);
    $copy = MakeIndependentWidgetCopyAction::run($original, new Collection);
    $page->layout?->update(['containers' => ['main' => ['widgets' => [['widget_key' => $copy->key, 'occurrence' => 1]]]]]);
    $before = $original->refresh()->meta;
    PersonOnSite::signIn(test()->createUser(), Site::query()->sole(), RoleTemplate::Editor);

    $panel = cardsPanel($page)->assertSee(__('capell-theme-foundation::section_form.picture'));
    $panel->set(firstCard($panel, $list) . '.pictureUpload', [])
        ->set(firstCard($panel, $list) . '.pictureUpload.' . Str::uuid(), UploadedFile::fake()->image('garden.jpg', 60, 60))
        ->call('saveInspector', false, true)
        ->assertHasNoErrors();
    PutsEditorDraftLive::of($page);

    $upload = data_get($copy->refresh()->meta, $list . '.0.pictureUpload');
    $section = (fn (): array => $this->viewData())->call(new FoundationSection([], 'main', 0, (object) ['index' => 0], $copy))['section'];

    expect($upload)->toBeString()
        // Bug caught: a full address is refused on a site without https, and the card lost its picture.
        ->and(Blade::render('<x-capell::image-source :image="$image" alt="" />', ['image' => data_get($section, $list . '.0.image')]))->toContain(basename(is_string($upload) ? $upload : 'none'))
        ->and(data_get($section, $list . '.0.' . $words))->toBe('The hall')
        ->and($original->refresh()->meta)->toBe($before);
})->with([
    'cards' => ['features', 'items', 'image_alt'],
    'pictures beside a list' => ['content-listing', 'pictures', 'alt'],
]);

it('lets an Editor write a section in the other language of the site', function (): void {
    // Bug caught: German visitors read English cards, and nobody could write them in German.
    [$page, $widget] = cardsPage(['type' => 'features', 'heading' => 'Rooms for hire', 'summary' => 'By the hour.', 'items' => [
        ['title' => 'Hall', 'summary' => 'Seats eighty.', 'url' => '/hall', 'link_label' => 'Book the hall'],
        ['title' => 'Studio', 'summary' => 'Seats ten.', 'in_language' => ['fr' => ['title' => 'Atelier']]],
    ]]);
    PersonOnSite::signIn(test()->createUser(), Site::query()->sole(), RoleTemplate::Editor);

    $panel = cardsPanel($page)->assertSee('Deutsch')->assertSee(__('capell-layout-builder::generic.not_translated_yet'));
    $panel->set('inspectorWidgetData.meta.in_language.de.heading', 'Räume mieten')
        ->set(firstCard($panel) . '.in_language.de.title', 'Saal')
        ->set(firstCard($panel) . '.in_language.de.link_label', 'Saal buchen')
        ->call('saveInspector', false, true)
        ->assertHasNoErrors();
    PutsEditorDraftLive::of($page);
    $meta = (array) $widget->refresh()->meta;

    $german = WordsByLanguage::in($meta, 'de');
    $english = WordsByLanguage::in($meta, 'en');

    expect($german['heading'])->toBe('Räume mieten')
        ->and(data_get($german, 'items.0'))->toMatchArray(['title' => 'Saal', 'link_label' => 'Saal buchen', 'summary' => 'Seats eighty.', 'url' => '/hall'])
        ->and($german['summary'])->toBe('By the hour.')
        ->and($english['heading'])->toBe('Rooms for hire')
        ->and(data_get($english, 'items.0.title'))->toBe('Hall')
        ->and(json_encode([$german, $english]))->not->toContain(WordsByLanguage::KEY)
        // A language that is not on this site is kept with its row.
        ->and(data_get($meta, 'items.1.in_language.fr.title'))->toBe('Atelier');
});

it('empties a translated word again', function (): void {
    [$page, $widget] = cardsPage(['type' => 'hero', 'heading' => 'Fresh bread', 'in_language' => ['de' => ['heading' => 'Frisches Brot']]]);

    cardsPanel($page)->assertSet('inspectorWidgetData.meta.in_language.de.heading', 'Frisches Brot')
        ->set('inspectorWidgetData.meta.in_language.de.heading', '')
        ->call('saveInspector', false, true)
        ->assertHasNoErrors();
    PutsEditorDraftLive::of($page);

    expect(WordsByLanguage::in((array) $widget->refresh()->meta, 'de')['heading'])->toBe('Fresh bread');
});

it('offers no other language on a site that has one', function (): void {
    [$page] = cardsPage(['type' => 'hero', 'heading' => 'Fresh bread'], inGerman: false);

    cardsPanel($page)->assertDontSee('Deutsch');
});
