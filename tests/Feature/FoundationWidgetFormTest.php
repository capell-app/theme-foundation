<?php

declare(strict_types=1);

use Capell\Core\Models\Blueprint;
use Capell\Core\Models\Layout;
use Capell\FoundationTheme\Enums\FoundationSectionWidgetComponentEnum;
use Capell\LayoutBuilder\Livewire\Filament\LayoutBuilder;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Testing\WidgetFormRules;
use Capell\Tests\Support\Concerns\CreatesAdminUser;
use Livewire\Livewire;

uses(CreatesAdminUser::class);

beforeEach(function (): void {
    test()->actingAsAdmin();
});

it('shows at most six fields of a section at first, and no name twice', function (FoundationSectionWidgetComponentEnum $component): void {
    $widget = Widget::factory()->create([
        'key' => 'section',
        'blueprint_id' => Blueprint::factory()->create(['type' => 'widget'])->getKey(),
        'meta' => ['component' => $component->value, 'heading' => 'Heading'],
    ]);
    $layout = Layout::factory()->create(['containers' => ['main' => ['widgets' => [['widget_key' => $widget->key, 'occurrence' => 1]]]]]);
    $editor = Livewire::test(LayoutBuilder::class, ['layoutId' => $layout->getKey()])->call('openInspectorWidget', 'main', 0);

    // Bug caught: a section with so many fields at once that nobody finds the words among them.
    expect(WidgetFormRules::broken($editor->instance()))->toBe([]);
})->with(FoundationSectionWidgetComponentEnum::cases());
