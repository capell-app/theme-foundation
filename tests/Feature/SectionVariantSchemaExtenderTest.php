<?php

declare(strict_types=1);

use Awcodes\Curator\CuratorServiceProvider;
use Capell\Admin\Enums\CapellPermission;
use Capell\Blog\Models\Article;
use Capell\Core\Data\PageTypeData;
use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\Blueprint;
use Capell\Core\Models\Layout;
use Capell\Core\Models\Page;
use Capell\Core\Models\Site;
use Capell\Core\Models\Theme;
use Capell\Core\Support\Packages\InstalledRuntimeLifecycle;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\Events\Models\Event;
use Capell\FoundationTheme\Actions\ResolveSectionVariantScopeAction;
use Capell\FoundationTheme\Filament\Extenders\SectionVariantSchemaExtender;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\FoundationTheme\Support\SectionVariantViewResolver;
use Capell\Frontend\Data\FrontendWork;
use Capell\Frontend\Support\Kernel\Steps\ThemeResolverStep;
use Capell\Frontend\Support\State\FrontendState;
use Capell\LayoutBuilder\Contracts\Extenders\WidgetSchemaExtender;
use Capell\LayoutBuilder\Filament\Resources\Widgets\Pages\EditWidget;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\CapellLayoutManager;
use Capell\LayoutBuilder\Support\LayoutBuilderAdminRegistrar;
use Capell\Tests\Support\Concerns\CreatesAdminUser;
use Capell\ThemeBlog\BlogThemeServiceProvider;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Livewire\Livewire;

use function Pest\Laravel\get;

use Spatie\Permission\Models\Permission;

uses(CreatesAdminUser::class);

function bootBlogSectionVariantLifecycle(): void
{
    CapellCore::forcePackageInstalled(FoundationThemeServiceProvider::$packageName);
    CapellCore::forcePackageInstalled(BlogThemeServiceProvider::$packageName);

    resolve(InstalledRuntimeLifecycle::class)->refresh(FoundationThemeServiceProvider::$packageName);

    $blogProvider = new BlogThemeServiceProvider(app());
    $blogProvider->register();
    $blogProvider->boot(resolve(ThemeRegistry::class));
}

function activateBlogTheme(): Theme
{
    Theme::query()->update(['default' => false]);

    return Theme::query()->updateOrCreate(
        ['key' => BlogThemeServiceProvider::THEME_KEY],
        [
            'name' => BlogThemeServiceProvider::definition()->name,
            'blueprint_id' => Blueprint::factory()->theme()->create()->getKey(),
            'default' => true,
            'status' => true,
        ],
    );
}

it('is tagged as a widget schema extender once the theme is installed', function (): void {
    bootBlogSectionVariantLifecycle();

    $extenders = collect(app()->tagged(WidgetSchemaExtender::TAG));

    expect($extenders->contains(fn (object $extender): bool => $extender instanceof SectionVariantSchemaExtender))
        ->toBeTrue();
});

it('appends a variant select bound to the meta state path', function (): void {
    $components = (new SectionVariantSchemaExtender)->extendDisplayComponents(Schema::make(), ['existing']);

    expect($components)->toHaveCount(2)
        ->and($components[0])->toBe('existing')
        ->and($components[1])->toBeInstanceOf(Select::class);

    $select = $components[1] ?? null;
    throw_unless($select instanceof Select, RuntimeException::class, 'Expected the section variant extender to append a Select component.');

    expect($select->getName())->toBe('variant');
});

it('offers the active theme declared variants for the edited section type', function (): void {
    bootBlogSectionVariantLifecycle();
    activateBlogTheme();

    expect(SectionVariantSchemaExtender::optionsFor('essay-index'))
        ->toBe(['default' => 'Default', 'marginalia' => 'Marginalia']);
});

it('offers nothing for a section type the active theme does not declare', function (): void {
    bootBlogSectionVariantLifecycle();
    activateBlogTheme();

    expect(SectionVariantSchemaExtender::optionsFor('proof'))->toBe([])
        ->and(SectionVariantSchemaExtender::optionsFor(null))->toBe([])
        ->and(SectionVariantSchemaExtender::optionsFor(''))->toBe([]);
});

it('offers nothing when the active theme declares no section variants', function (): void {
    bootBlogSectionVariantLifecycle();
    Theme::query()->update(['default' => false]);

    expect(SectionVariantSchemaExtender::optionsFor('essay-index'))->toBe([]);
});

it('persists the selected variant under the widget meta state path', function (): void {
    bootBlogSectionVariantLifecycle();
    activateBlogTheme();

    $this->app->register(CuratorServiceProvider::class);
    resolve(LayoutBuilderAdminRegistrar::class)->register();

    test()->actingAsAdmin();

    $permission = Permission::findOrCreate(
        CapellPermission::ManageAdvancedPresentationSettings->name(),
        'web',
    );
    auth()->user()?->givePermissionTo($permission);

    $type = Blueprint::factory()->create([
        'type' => 'widget',
        'admin' => [
            'type_configurator' => 'Widget',
            'configurator' => 'Default',
        ],
    ]);
    $widget = Widget::factory()->create([
        'blueprint_id' => $type->getKey(),
        'meta' => [
            'type' => 'essay-index',
        ],
    ]);

    Livewire::test(EditWidget::class, ['record' => $widget->getRouteKey()])
        ->assertFormFieldVisible('meta.variant')
        ->assertFormFieldExists('meta.variant', fn (Select $field): bool => $field->getOptions() === [
            'default' => 'Default',
            'marginalia' => 'Marginalia',
        ])
        ->fillForm([
            'meta' => [
                'variant' => 'marginalia',
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($widget->refresh()->meta)->toMatchArray([
        'type' => 'essay-index',
        'variant' => 'marginalia',
    ]);

    Livewire::test(EditWidget::class, ['record' => $widget->getRouteKey()])
        ->fillForm(['meta' => ['variant' => null]])
        ->call('save')->assertHasNoFormErrors();
    expect($widget->refresh()->meta['variant'] ?? null)->toBe('default');
    Livewire::test(EditWidget::class, ['record' => $widget->getRouteKey()])
        ->assertFormSet(['meta.variant' => 'default']);
    expect(SectionVariantViewResolver::resolve('capell-theme-blog', $widget->meta ?? []))
        ->toBe('essay-index');

});

it('uses the effective target theme through the real editor and renders the saved variant on its public route', function (bool $layoutOverride): void {
    require_once dirname(__DIR__, 4) . '/tests/Packages/Support/ThemeLayoutNativeSupport.php';
    [$url] = layoutNativeThemeCreatePage('blog', 'Variant context');
    bootBlogSectionVariantLifecycle();
    $page = Page::query()->where('meta->theme_demo->theme_key', 'blog')->where('meta->theme_demo->surface', 'homepage')->firstOrFail();
    $page->loadMissing(['layout.theme', 'site']);

    $globalDefinition = clone BlogThemeServiceProvider::definition();
    $globalDefinition->key = 'global-variant-context';
    $globalDefinition->frontend['sectionVariants'] = ['essay-index' => ['default', 'wide']];
    $siteDefinition = clone BlogThemeServiceProvider::definition();
    $siteDefinition->key = 'site-variant-context';
    $siteDefinition->frontend['sectionVariants'] = ['essay-index' => ['default', 'stacked']];
    resolve(ThemeRegistry::class)->register($globalDefinition);
    resolve(ThemeRegistry::class)->register($siteDefinition);

    $global = Theme::factory()->create(['key' => 'global-variant-context', 'default' => true]);
    Theme::query()->whereKeyNot($global->getKey())->update(['default' => false]);
    $siteTheme = Theme::factory()->create(['key' => $siteDefinition->key, 'default' => false]);
    $site = $page->site ?? throw new LogicException('Expected the demo page site.');
    $layout = $page->layout ?? throw new LogicException('Expected the demo page layout.');
    $site->forceFill(['theme_id' => $layoutOverride ? $siteTheme->getKey() : Theme::query()->where('key', 'blog')->sole()->getKey()])->save();
    $layout->forceFill(['theme_id' => $layoutOverride ? Theme::query()->where('key', 'blog')->sole()->getKey() : null])->save();
    $widget = Widget::query()->where('meta->type', 'essay-index')->firstOrFail();
    // The demo essays carry no margin notes; the variant only differs when the featured essay has one.
    $meta = $widget->meta ?? [];
    data_set($meta, 'items.0.marginalia', ['A note in the margin']);
    $widget->forceFill(['meta' => $meta])->save();
    $this->app->register(CuratorServiceProvider::class);
    resolve(LayoutBuilderAdminRegistrar::class)->register();
    test()->actingAsAdmin();
    auth()->user()?->givePermissionTo(Permission::findOrCreate(CapellPermission::ManageAdvancedPresentationSettings->name(), 'web'));
    Livewire::test(EditWidget::class, ['record' => $widget->getRouteKey()])
        ->assertFormFieldVisible('meta.variant')
        ->assertFormFieldExists('meta.variant', fn (Select $field): bool => array_keys($field->getOptions()) === ['default', 'marginalia'])
        ->fillForm(['meta' => ['variant' => 'marginalia']])->call('save')->assertHasNoFormErrors();
    expect($widget->refresh()->meta['variant'] ?? null)->toBe('marginalia');
    auth()->logout();
    CapellLayoutManager::clearContainerWidgets();
    get($url->full_url)->assertOk()->assertSee('eser-marginalia-note', false)
        ->assertDontSee('meta.variant')->assertDontSee('data-capell-editor');
})->with(['layout override' => true, 'site fallback' => false]);

it('offers the safe intersection for a shared widget and explains stale saved variants', function (bool $declared): void {
    bootBlogSectionVariantLifecycle();
    activateBlogTheme();
    $this->app->register(CuratorServiceProvider::class);
    resolve(LayoutBuilderAdminRegistrar::class)->register();
    test()->actingAsAdmin();
    auth()->user()?->givePermissionTo(Permission::findOrCreate(CapellPermission::ManageAdvancedPresentationSettings->name(), 'web'));
    $widget = Widget::factory()->create([
        'blueprint_id' => Blueprint::factory()->create(['type' => 'widget', 'admin' => ['type_configurator' => 'Widget', 'configurator' => 'Default']])->getKey(),
        'meta' => ['type' => 'essay-index', 'variant' => 'stale-variant'],
    ]);
    $blog = Theme::query()->where('key', 'blog')->sole();
    $other = Theme::factory()->create(['key' => 'default', 'default' => false]);
    foreach ($declared ? [$blog, $other] : [$other] as $theme) {
        Layout::factory()->create([
            'theme_id' => $theme->getKey(),
            'containers' => ['main' => ['widgets' => [['widget_key' => $widget->key, 'occurrence' => 1]]]],
        ]);
    }

    Livewire::test(EditWidget::class, ['record' => $widget->getRouteKey()])
        ->assertFormFieldVisible('meta.variant')
        ->assertFormFieldExists('meta.variant', fn (Select $field): bool => array_keys($field->getOptions()) === ['default'])
        ->assertSee(__('capell-theme-foundation::form.section_variant_shared'))
        ->assertSee(__('capell-theme-foundation::form.section_variant_stale'))
        ->fillForm(['name' => 'Shared widget with preserved variant'])->call('save')->assertHasNoFormErrors();
    expect($widget->refresh()->meta['variant'] ?? null)->toBe('stale-variant');
    expect(SectionVariantViewResolver::resolve('capell-theme-blog', $widget->meta ?? []))->toBe('essay-index');
    Livewire::test(EditWidget::class, ['record' => $widget->getRouteKey()])
        ->fillForm(['meta' => ['variant' => 'new-unsupported-variant']])
        ->call('save')->assertHasFormErrors(['meta.variant' => 'in']);
    expect($widget->refresh()->meta['variant'] ?? null)->toBe('stale-variant');
    Livewire::test(EditWidget::class, ['record' => $widget->getRouteKey()])
        ->fillForm(['meta' => ['variant' => null]])->call('save')->assertHasNoFormErrors();
    expect($widget->refresh()->meta['variant'] ?? null)->toBe('default');
    Livewire::test(EditWidget::class, ['record' => $widget->getRouteKey()])
        ->fillForm(['meta' => ['variant' => 'default']])->call('save')->assertHasNoFormErrors();
    expect($widget->refresh()->meta['variant'] ?? null)->toBe('default');
})->with(['declared intersection' => true, 'no declarations' => false]);

it('keeps the picker hidden for tracked widgets that are not declared sections', function (?string $sectionType): void {
    bootBlogSectionVariantLifecycle();
    activateBlogTheme();
    $this->app->register(CuratorServiceProvider::class);
    resolve(LayoutBuilderAdminRegistrar::class)->register();
    test()->actingAsAdmin();
    auth()->user()?->givePermissionTo(Permission::findOrCreate(CapellPermission::ManageAdvancedPresentationSettings->name(), 'web'));
    $widget = Widget::factory()->create([
        'blueprint_id' => Blueprint::factory()->create(['type' => 'widget', 'admin' => ['type_configurator' => 'Widget', 'configurator' => 'Default']])->getKey(),
        'meta' => $sectionType === null ? [] : ['type' => $sectionType],
    ]);
    Layout::factory()->create([
        'theme_id' => Theme::query()->where('key', 'blog')->sole()->getKey(),
        'containers' => ['main' => ['widgets' => [['widget_key' => $widget->key, 'occurrence' => 1]]]],
    ]);
    Livewire::test(EditWidget::class, ['record' => $widget->getRouteKey()])->assertFormFieldHidden('meta.variant');
})->with(['no section metadata' => null, 'ordinary widget type' => 'page-content']);

it('intersects every registered pageable consumer in the editor and public rendering', function (bool $event, bool $pageAsset): void {
    $consumerClass = $event ? Event::class : Article::class;
    bootBlogSectionVariantLifecycle();
    $blog = activateBlogTheme();
    // Register through Core's public extension point; production must not depend on these packages.
    CapellCore::registerPageType(new PageTypeData('variant-consumer', $consumerClass));
    Relation::morphMap(['event' => Event::class]);
    $this->artisan('migrate', [
        '--path' => dirname(__DIR__, 3) . '/events/database/migrations',
        '--realpath' => true,
    ])->assertSuccessful();

    $otherDefinition = clone BlogThemeServiceProvider::definition();
    $otherDefinition->key = 'other-variant-consumer';
    $otherDefinition->frontend['sectionVariants'] = ['essay-index' => ['default', 'stacked']];
    resolve(ThemeRegistry::class)->register($otherDefinition);
    $other = Theme::factory()->create(['key' => $otherDefinition->key, 'default' => false]);
    $widget = Widget::factory()->create([
        'blueprint_id' => Blueprint::factory()->create(['type' => 'widget', 'admin' => ['type_configurator' => 'Widget', 'configurator' => 'Default']])->getKey(),
        'meta' => ['type' => 'essay-index', 'variant' => 'marginalia', 'state' => 'active', 'heading' => 'Shared essay heading', 'items' => [['title' => 'Shared essay', 'image' => '/shared-essay.jpg', 'marginalia' => ['A note in the margin']]]],
    ]);
    // The layout's own site is deliberately different; consumers determine the frontend fallback.
    $layout = Layout::factory()->create([
        'theme_id' => null,
        'containers' => $pageAsset ? [] : ['main' => ['widgets' => [['widget_key' => $widget->key, 'occurrence' => 1]]]],
    ]);
    $page = Page::factory()->create(['layout_id' => $layout->getKey(), 'site_id' => Site::factory()->create(['theme_id' => $blog->getKey()])->getKey()]);
    $consumer = $consumerClass::factory()->create([
        'layout_id' => $layout->getKey(),
        'site_id' => Site::factory()->create(['theme_id' => $other->getKey()])->getKey(),
    ]);
    if ($pageAsset) {
        foreach ([$page, $consumer] as $owner) {
            $widget->assets()->create(['pageable_type' => $owner->getMorphClass(), 'pageable_id' => $owner->getKey(), 'asset_type' => $widget->getMorphClass(), 'asset_id' => $widget->getKey(), 'container' => 'main']);
        }
    }

    $hydratedConsumers = 0;
    $events = Page::getEventDispatcher() ?? throw new LogicException('Expected the model event dispatcher.');
    $isolatedEvents = clone $events;
    Page::setEventDispatcher($isolatedEvents);
    $listener = static function () use (&$hydratedConsumers): void {
        $hydratedConsumers++;
    };
    // Listen only around scope resolution: public rendering below may load its page normally.
    foreach ([Page::class, $consumerClass] as $class) {
        $isolatedEvents->listen('eloquent.retrieved: ' . $class, $listener);
    }
    try {
        $scope = ResolveSectionVariantScopeAction::run($widget);
        expect($scope->hasTrackedUses)->toBeTrue()
            ->and($scope->themeKeys)->toEqualCanonicalizing(['blog', $other->key])
            ->and(array_keys(SectionVariantSchemaExtender::optionsFor('essay-index', $scope->themeKeys)))->toBe(['default'])
            ->and($hydratedConsumers)->toBe(0);
    } finally {
        Page::setEventDispatcher($events);
    }

    $this->app->register(CuratorServiceProvider::class);
    resolve(LayoutBuilderAdminRegistrar::class)->register();
    test()->actingAsAdmin();
    auth()->user()?->givePermissionTo(Permission::findOrCreate(CapellPermission::ManageAdvancedPresentationSettings->name(), 'web'));
    Livewire::test(EditWidget::class, ['record' => $widget->getRouteKey()])
        ->assertFormFieldVisible('meta.variant')
        ->assertFormFieldExists('meta.variant', fn (Select $field): bool => array_keys($field->getOptions()) === ['default'])
        ->fillForm(['meta' => ['variant' => 'default']])->call('save')->assertHasNoFormErrors();
    expect($widget->refresh()->meta['variant'] ?? null)->toBe('default');
    auth()->logout();

    foreach ([$page, $consumer] as $owner) {
        $work = new FrontendWork(Request::create('/'), new FrontendState(site: $owner->site, page: $owner));
        resolve(ThemeResolverStep::class)->handle($work, static fn (FrontendWork $work): FrontendWork => $work);
        expect($work->state->theme()?->key)->toBe($owner->site->theme->key);
        // Both fixture definitions use Blog's public section views.
        $namespace = 'capell-theme-blog';
        $view = SectionVariantViewResolver::resolve($namespace, $widget->meta ?? []);
        expect($view)->toBe('essay-index');
        $viewName = $namespace . '::sections.' . $view;
        if (! view()->exists($viewName)) {
            throw new LogicException('Expected the resolved public section view to exist.');
        }

        $html = view($viewName, ['section' => $widget->meta])->render();
        expect($html)->toContain('Shared essay heading')->not->toContain('eser-marginalia')->not->toContain('meta.variant')->not->toContain('data-capell-editor');
    }
})->with(['article' => false, 'event' => true])->with(['layout reference' => false, 'page asset' => true]);

it('says which looks leave out the picture, label and link', function (string $sectionType, bool $warns): void {
    CapellCore::forcePackageInstalled(FoundationThemeServiceProvider::$packageName);
    resolve(InstalledRuntimeLifecycle::class)->refresh(FoundationThemeServiceProvider::$packageName);
    Theme::query()->update(['default' => false]);
    Theme::query()->updateOrCreate(['key' => FoundationThemeServiceProvider::THEME_KEY], ['name' => 'Foundation', 'blueprint_id' => Blueprint::factory()->theme()->create()->getKey(), 'default' => true, 'status' => true]);
    $this->app->register(CuratorServiceProvider::class);
    resolve(LayoutBuilderAdminRegistrar::class)->register();
    test()->actingAsAdmin();
    auth()->user()?->givePermissionTo(Permission::findOrCreate(CapellPermission::ManageAdvancedPresentationSettings->name(), 'web'));
    $widget = Widget::factory()->create([
        'blueprint_id' => Blueprint::factory()->create(['type' => 'widget', 'admin' => ['type_configurator' => 'Widget', 'configurator' => 'Default']])->getKey(),
        'meta' => ['type' => $sectionType],
    ]);

    $page = Livewire::test(EditWidget::class, ['record' => $widget->getRouteKey()])->assertFormFieldVisible('meta.variant');
    $warns ? $page->assertSee('picture, label or link') : $page->assertDontSee('picture, label or link');
})->with(['tiles' => ['features', true], 'quotes' => ['proof', true], 'heading' => ['hero', false]]);
