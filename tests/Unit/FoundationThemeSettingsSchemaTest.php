<?php

declare(strict_types=1);

use Capell\Core\ThemeStudio\Typography\ThemeFontCatalogue;
use Capell\FoundationTheme\Filament\Settings\FoundationThemeSettingsSchema;
use Capell\FoundationTheme\Settings\FoundationThemeSettings;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Component as LivewireComponent;
use PHPUnit\Framework\Assert;

it('attaches the translated heading scale helper to the live settings field', function (): void {
    $livewire = new class extends LivewireComponent implements HasSchemas
    {
        use InteractsWithSchemas;
    };
    $schema = Schema::make($livewire);
    /** @var array<int, Htmlable|string> $settingsComponents */
    $settingsComponents = FoundationThemeSettingsSchema::make($schema);
    $schema->components($settingsComponents);

    $schemaComponents = array_values(array_filter(
        $schema->getComponents(withHidden: true),
        static fn (mixed $component): bool => $component instanceof Component,
    ));
    $headingScale = collect(flattenFoundationThemeSettingsComponents($schemaComponents))
        ->first(static fn (Component $component): bool => method_exists($component, 'getName')
            && $component->getName() === 'heading_scale');

    Assert::assertInstanceOf(Component::class, $headingScale);

    expect(foundationThemeHelperText($headingScale))
        ->toBe('Controls the relative sizes and line heights of h1, h2 and h3 headings in the Foundation theme.');
});

it('offers the body font, reading width, elevation and heading tracking with every catalogue choice in plain words', function (): void {
    $livewire = new class extends LivewireComponent implements HasSchemas
    {
        use InteractsWithSchemas;
    };
    $schema = Schema::make($livewire);
    /** @var array<int, Htmlable|string> $settingsComponents */
    $settingsComponents = FoundationThemeSettingsSchema::make($schema);
    $schema->components($settingsComponents);

    $fields = collect(flattenFoundationThemeSettingsComponents(array_values(array_filter(
        $schema->getComponents(withHidden: true),
        static fn (mixed $component): bool => $component instanceof Component,
    ))))->filter(static fn (Component $component): bool => $component instanceof Field)->keyBy(static fn (Field $field): string => $field->getName());

    $expected = [
        'body_font' => FoundationThemeSettings::bodyFontOptions(),
        'measure' => FoundationThemeSettings::MEASURE_OPTIONS,
        'shadow' => FoundationThemeSettings::SHADOW_OPTIONS,
        'heading_tracking' => FoundationThemeSettings::HEADING_TRACKING_OPTIONS,
    ];

    foreach ($expected as $name => $options) {
        $field = $fields->get($name);
        Assert::assertInstanceOf(Select::class, $field, "{$name} has no select");

        expect(array_keys($field->getOptions()))->toEqualCanonicalizing(array_keys($options))
            ->and($field->getOptions())->each->not->toStartWith('capell-theme-foundation::')
            ->and(foundationThemeHelperText($field))->not->toBeEmpty()->not->toStartWith('capell-theme-foundation::');
    }

    // Body type is offered from the font catalogue, never as a code face, and every key is a real catalogue entry.
    foreach (array_keys(FoundationThemeSettings::bodyFontOptions()) as $key) {
        expect(ThemeFontCatalogue::has($key))->toBeTrue()
            ->and(ThemeFontCatalogue::role($key))->not->toBe('mono');
    }
    expect(array_values(FoundationThemeSettings::MEASURE_OPTIONS))->each->toMatch('/^(6\d|7\d|80)ch$/');
});

/**
 * @param  array<int, Component>  $components
 * @return list<Component>
 */
function flattenFoundationThemeSettingsComponents(array $components): array
{
    $flattened = [];

    foreach ($components as $component) {
        $flattened[] = $component;

        foreach ($component->getChildSchemas(withHidden: true) as $childSchema) {
            $childComponents = array_values(array_filter(
                $childSchema->getComponents(withHidden: true),
                static fn (mixed $childComponent): bool => $childComponent instanceof Component,
            ));

            array_push($flattened, ...flattenFoundationThemeSettingsComponents($childComponents));
        }
    }

    return $flattened;
}

function foundationThemeHelperText(Component $component): string
{
    $belowContent = $component->getChildComponents('below_content');

    Assert::assertCount(1, $belowContent);
    Assert::assertInstanceOf(Text::class, $belowContent[0]);

    $content = $belowContent[0]->getContent();
    Assert::assertIsString($content);

    return $content;
}

it('offers an image loading control and build guidance without an editable minification switch', function (): void {
    $livewire = new class extends LivewireComponent implements HasSchemas
    {
        use InteractsWithSchemas;
    };
    $schema = Schema::make($livewire);
    $schema->components(array_map(static function (mixed $component): Htmlable|string {
        throw_unless($component instanceof Htmlable || is_string($component), RuntimeException::class, 'Expected a valid settings component.');

        return $component;
    }, FoundationThemeSettingsSchema::make($schema)));

    $components = flattenFoundationThemeSettingsComponents(array_values(array_filter($schema->getComponents(withHidden: true), static fn (mixed $component): bool => $component instanceof Component)));
    $fields = collect($components)->filter(static fn (Component $component): bool => $component instanceof Field);
    $names = $fields->map(static fn (Field $field): string => $field->getName())->all();
    expect($names)->toContain('enable_lazy_loading')->toContain('footer_shadow')->not->toContain('minify_assets');
    foreach (['body_text_color', 'heading_text_color', 'muted_text_color', 'dark_body_text_color', 'dark_heading_text_color', 'dark_muted_text_color'] as $textColor) {
        expect($names)->toContain($textColor);
    }
    expect(collect($components)->filter(static fn (Component $component): bool => $component instanceof Text)->isNotEmpty())->toBeTrue();
});

it('offers every type pairing as the first typography control, ahead of the scale it sets', function (): void {
    $livewire = new class extends LivewireComponent implements HasSchemas
    {
        use InteractsWithSchemas;
    };
    $schema = Schema::make($livewire);
    /** @var array<int, Htmlable|string> $settingsComponents */
    $settingsComponents = FoundationThemeSettingsSchema::make($schema);
    $schema->components($settingsComponents);

    $fields = collect(flattenFoundationThemeSettingsComponents(array_values(array_filter(
        $schema->getComponents(withHidden: true),
        static fn (mixed $component): bool => $component instanceof Component,
    ))))->filter(static fn (Component $component): bool => $component instanceof Field)->values();
    $names = $fields->map(static fn (Field $field): string => $field->getName())->all();
    $pairing = $fields->first(static fn (Field $field): bool => $field->getName() === 'type_pairing');

    Assert::assertInstanceOf(Select::class, $pairing);

    expect(array_search('type_pairing', $names, true))->toBe(array_search('heading_scale', $names, true) - 1)
        ->and(array_keys($pairing->getOptions()))->toEqualCanonicalizing(array_keys(FoundationThemeSettings::TYPE_PAIRING_OPTIONS))
        ->and($pairing->getOptions())->each->not->toStartWith('capell-theme-foundation::');
});
