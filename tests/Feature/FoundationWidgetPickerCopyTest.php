<?php

declare(strict_types=1);

use Capell\FoundationTheme\Enums\FoundationSectionWidgetComponentEnum;
use Capell\FoundationTheme\Support\Providers\RegistersWidgetPickerCopy;
use Capell\LayoutBuilder\Actions\ResolveWidgetPickerPreviewAction;
use Capell\LayoutBuilder\Data\WidgetPickerPreviewData;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\Creator\TypeCreator;
use Capell\LayoutBuilder\Support\Widgets\WidgetPickerCopyRegistry;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\ServiceProvider;

function foundationPickerCard(FoundationSectionWidgetComponentEnum $component, string $storedName): WidgetPickerPreviewData
{
    $widget = new Widget([
        'key' => 'foundation-' . $component->name,
        'name' => $storedName,
        'component' => $component->value,
        'status' => true,
    ]);
    $widget->setRelation('image', null);
    $widget->setRelation('blueprint', resolve(TypeCreator::class)->defaultWidgetType());

    return ResolveWidgetPickerPreviewAction::run($widget);
}

it('gives every Foundation section a plain name and a one-line description in the Add widget picker', function (FoundationSectionWidgetComponentEnum $component): void {
    $generic = __('capell-layout-builder::type.default_widget_description');

    // Named exactly as FoundationDemoContent names it, so "Foundation Content-listing (directory)" is covered.
    $sectionType = str($component->value)->afterLast('.')->toString();
    $card = foundationPickerCard($component, sprintf('Foundation %s (%s)', ucfirst($sectionType), 'directory'));

    // Bug caught: bespoke Foundation widgets showed the shared fallback text and an internal "Foundation X (surface)" name.
    expect($card->description)->not->toBe('')
        ->and($card->description)->not->toBe($generic)
        ->and($card->description)->not->toContain('general-purpose')
        ->and($card->name)->not->toContain('Foundation')
        ->and($card->name)->not->toContain('-')
        ->and($card->name)->toContain('(Directory)');
})->with(FoundationSectionWidgetComponentEnum::cases());

it('keeps a description an editor wrote on the widget', function (): void {
    $widget = new Widget([
        'key' => 'foundation-hero',
        'name' => 'Spring hero',
        'component' => FoundationSectionWidgetComponentEnum::Hero->value,
        'status' => true,
        'admin' => ['notes' => 'Opening banner for the spring offer.'],
    ]);
    $widget->setRelation('image', null);
    $widget->setRelation('blueprint', null);

    expect(ResolveWidgetPickerPreviewAction::run($widget)->description)->toBe('Opening banner for the spring offer.');
});

it('has copy for every widget component Foundation registers', function (): void {
    $copy = trans('capell-theme-foundation::widget_picker');

    foreach (FoundationSectionWidgetComponentEnum::cases() as $component) {
        expect($copy[$component->name]['name'] ?? null)->toBeString()
            ->and($copy[$component->name]['description'] ?? null)->toBeString();
    }
});

it('keeps the name an editor gave a Foundation widget and replaces only generated names', function (): void {
    expect(foundationPickerCard(FoundationSectionWidgetComponentEnum::Hero, 'Spring hero')->name)->toBe('Spring hero')
        ->and(foundationPickerCard(FoundationSectionWidgetComponentEnum::Hero, 'Autumn hero')->name)->toBe('Autumn hero')
        ->and(foundationPickerCard(FoundationSectionWidgetComponentEnum::Hero, 'Foundation Hero (homepage)')->name)->not->toContain('Foundation');
});

it('translates the picker copy when a card is built, so a later locale is followed', function (): void {
    $name = FoundationSectionWidgetComponentEnum::Hero->name;
    $original = app()->getLocale();
    resolve(Translator::class)->addLines(['widget_picker.' . $name . '.name' => 'Held-Banner'], 'xx', 'capell-theme-foundation');
    resolve(Translator::class)->addLines(['widget_picker.' . $name . '.name' => 'Hero banner'], 'yy', 'capell-theme-foundation');

    app()->setLocale('xx');

    $first = foundationPickerCard(FoundationSectionWidgetComponentEnum::Hero, 'Foundation Hero (homepage)')->name;
    app()->setLocale('yy');
    $second = foundationPickerCard(FoundationSectionWidgetComponentEnum::Hero, 'Foundation Hero (homepage)')->name;
    app()->setLocale($original);

    expect($first)->toStartWith('Held-Banner')->and($second)->toStartWith('Hero banner');
});

it('still takes the names of a theme from before widgets had icons', function (): void {
    $name = FoundationSectionWidgetComponentEnum::Hero->name;
    $theme = new class(app()) extends ServiceProvider
    {
        use RegistersWidgetPickerCopy;

        public function describe(string $name): void
        {
            // The four arguments the themes of release 1.0.66 pass.
            $this->registerWidgetPickerCopy('capell-theme-foundation', 'Older', [$name => 'capell.widget.older.hero'], static fn (string $key, string $field): mixed => trans('capell-theme-foundation::widget_picker.' . $key . '.' . $field));
        }
    };

    $theme->describe($name);

    expect(resolve(WidgetPickerCopyRegistry::class)->forComponent('capell.widget.older.hero'))
        ->toMatchArray(['name' => trans('capell-theme-foundation::widget_picker.' . $name . '.name'), 'icon' => null]);
});
