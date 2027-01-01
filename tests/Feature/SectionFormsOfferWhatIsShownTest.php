<?php

declare(strict_types=1);

use Capell\Admin\Filament\Components\Forms\ImageSourcePicker;
use Capell\Admin\Filament\Components\Forms\TranslationsRepeater;
use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\Blueprint;
use Capell\Core\Models\Layout;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\FoundationTheme\Enums\FoundationSectionWidgetComponentEnum;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\FoundationTheme\View\Components\Widget\FoundationSection;
use Capell\LayoutBuilder\Livewire\Filament\LayoutBuilder;
use Capell\LayoutBuilder\Models\Widget;
use Capell\Tests\Support\Concerns\CreatesAdminUser;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Livewire\Livewire;

uses(CreatesAdminUser::class);

beforeEach(function (): void {
    CapellCore::forcePackageInstalled(FoundationThemeServiceProvider::$packageName);
    test()->actingAsAdmin();
});

afterEach(function (): void {
    CapellCore::clearPackages();
    resolve(ThemeRegistry::class)->reset();
});

/**
 * @param  array<string, mixed>  $meta
 * @return array{picture: bool, words: bool, names: list<string>}
 */
function foundationFormOffers(string $component, array $meta = []): array
{
    $widget = Widget::factory()->create([
        'key' => 'section',
        'blueprint_id' => Blueprint::factory()->create(['type' => 'widget'])->getKey(),
        'meta' => ['component' => $component, ...$meta],
    ]);
    $layout = Layout::factory()->create(['containers' => ['main' => ['widgets' => [['widget_key' => $widget->key, 'occurrence' => 1]]]]]);
    $editor = Livewire::test(LayoutBuilder::class, ['layoutId' => $layout->getKey()])->call('openInspectorWidget', 'main', 0)->instance();
    assert($editor instanceof LayoutBuilder);
    $form = $editor->getSchema('inspectorWidgetForm');
    assert($form instanceof Schema);
    $fields = $form->getFlatComponents(withHidden: true);

    return [
        'picture' => array_any($fields, static fn (mixed $field): bool => $field instanceof ImageSourcePicker),
        'words' => array_any($fields, static fn (mixed $field): bool => $field instanceof TranslationsRepeater),
        'names' => array_map(strval(...), array_keys($form->getFlatFields(withHidden: true))),
    ];
}

// Outcome: what the form of a section offers reaches the visitor.
it('offers a picture only where the section shows one, and never the words of other widgets', function (string $component): void {
    // Bug caught: the opening hours took a picture, said visitors see it now, and have no place for one.
    $offers = foundationFormOffers($component);

    expect($offers['picture'])->toBe($component === 'capell.widget.foundation.hero')
        ->and($offers['words'])->toBeFalse();
})->with(array_column(FoundationSectionWidgetComponentEnum::cases(), 'value'));

it('asks for the heading and text that the section shows', function (FoundationSectionWidgetComponentEnum $component): void {
    expect(foundationFormOffers($component->value)['names'])->toContain('meta.heading', 'meta.summary');
})->with([
    FoundationSectionWidgetComponentEnum::Cta,
    FoundationSectionWidgetComponentEnum::Proof,
    FoundationSectionWidgetComponentEnum::Search,
    FoundationSectionWidgetComponentEnum::Form,
]);

it('goes on showing a picture that was chosen where the section has no place for it', function (): void {
    expect(foundationFormOffers('capell.widget.foundation.opening-hours', ['image_source' => ['type' => 'url', 'url' => '/images/shop.jpg']])['picture'])->toBeTrue();
});

it('keeps what a row holds without a field of its own', function (): void {
    // Bug caught: leaving out the unused fields fixed the fields of a row before its stored keys were known, so a save dropped them.
    $names = foundationFormOffers('capell.widget.foundation.opening-hours', ['rows' => [['day' => 'Monday', 'hours' => '9 to 5', 'colour' => 'red']]])['names'];

    expect(array_filter($names, static fn (string $name): bool => str_ends_with($name, 'colour')))->not->toBeEmpty();
});

it('draws the picture somebody chose for the hero, in every look', function (?string $look): void {
    $widget = Widget::factory()->create(['meta' => [
        'component' => 'capell.widget.foundation.hero', 'type' => 'hero', 'heading' => 'Bread by eight', 'summary' => '', 'eyebrow' => '', 'actions' => [],
        'mediaUrl' => '/images/demo.jpg', 'mediaAlt' => 'Our shop', 'image_source' => ['type' => 'url', 'url' => '/images/shop.jpg'],
        ...$look === null ? [] : ['variant' => $look],
    ]]);
    $view = new FoundationSection([], 'main', 0, (object) ['index' => 0], $widget)->render();
    assert($view instanceof View);
    $html = $view->render();

    // Bug caught: the hero of a new site took a picture and went on showing the one of the design.
    expect($html)->toContain('/images/shop.jpg')->toContain('Our shop')->not->toContain('/images/demo.jpg');
})->with([null, 'page', 'split', 'stacked', 'full-bleed']);
