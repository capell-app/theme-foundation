<?php

declare(strict_types=1);

use Capell\Core\Support\Renderables\RenderableRegistry;
use Capell\LayoutBuilder\Enums\WidgetComponentEnum;
use Capell\LayoutBuilder\Enums\WidgetGeneralFieldEnum;

/** What a view reads of the widget, with the actions that prepare it. */
// Outcome: nobody is asked for a field that the page never shows.
function widgetViewSource(WidgetComponentEnum $component): ?string
{
    $blade = resolve(RenderableRegistry::class)->get('layout-widget', $component->value)->blade;
    $view = str_replace('.', '/', str_replace('capell::widget.', '', (string) $blade));
    $folder = dirname(__DIR__, 2) . '/resources/views/components/widget/';
    $file = array_find([$folder . $view . '.blade.php', $folder . $view . '/index.blade.php'], static fn (string $path): bool => is_file($path));

    if ($file === null) {
        return null;
    }

    $source = (string) file_get_contents($file);
    preg_match_all('/use (Capell\\\\FoundationTheme\\\\Actions\\\\Build\w+);/', $source, $actions);

    foreach (array_filter($actions[1], class_exists(...)) as $action) {
        $source .= file_get_contents((string) new ReflectionClass($action)->getFileName());
    }

    return $source;
}

it('asks in the form of each widget for exactly the general fields its view shows', function (WidgetComponentEnum $component): void {
    $source = widgetViewSource($component);

    if ($source === null) {
        $this->markTestSkipped('This theme has no view of its own for the widget.');
    }

    // Bug caught: a form that offers a button or a picture that never shows, or a view that shows one nobody can fill in.
    $shown = array_values(array_filter(WidgetGeneralFieldEnum::cases(), static fn (WidgetGeneralFieldEnum $field): bool => preg_match(match ($field) {
        WidgetGeneralFieldEnum::Words => '/\$widget->translation\??->(title|content)\b|\$translation = \$widget->translation;|\$headingTitle/',
        WidgetGeneralFieldEnum::Buttons => "/getMeta\\('actions'|meta\\['actions'\\]/",
        WidgetGeneralFieldEnum::Picture => '/\$widget->image\b|\(\$widget, MediaCollectionEnum::Image\b/',
    }, $source) === 1));

    expect($component->draws())->toBe($shown, $component->name);
})->with(WidgetComponentEnum::cases());
