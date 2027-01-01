<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support\Providers;

use Capell\LayoutBuilder\Enums\WidgetGeneralFieldEnum;
use Capell\LayoutBuilder\Support\Widgets\WidgetPickerCopyRegistry;
use Closure;
use Illuminate\Support\Facades\Lang;

trait RegistersWidgetPickerCopy
{
    /**
     * Gives a theme's widgets an icon, a plain name, one line and search words in the Add widget window.
     *
     * Only the keys are stored. The lines are translated when a card is built, so a long-lived worker
     * follows the request's locale. A stored name is replaced only when the theme's demo content wrote
     * it ("Business Hero (home)"); a name an editor chose is kept.
     *
     * @param  array<string, string>  $componentByCopyKey  `widget_picker.<key>` in the namespace => component key
     * @param  Closure(string, string): mixed  $translate  Reads `widget_picker.<key>.<field>`; the theme passes it so the key stays visible to the language key audit
     * @param  array<string, string>  $icons  `widget_picker.<key>` in the namespace => icon; last, so a theme and a Foundation of different releases still fit
     * @param  array<string, list<WidgetGeneralFieldEnum>>|null  $draws  component key => the fields of every widget (words, buttons, picture) that its view shows; a component that is not named shows none. Null says nothing, and the form keeps them all
     */
    protected function registerWidgetPickerCopy(string $translationNamespace, string $generatedNamePrefix, array $componentByCopyKey, Closure $translate, array $icons = [], ?array $draws = null): void
    {
        $this->callAfterResolving(WidgetPickerCopyRegistry::class, static function (WidgetPickerCopyRegistry $registry) use ($translationNamespace, $generatedNamePrefix, $componentByCopyKey, $icons, $draws, $translate): void {
            $line = static function (string $key, string $field) use ($translate): string {
                $value = $translate($key, $field);

                // A theme from before widgets had search words gives the key back, which every search would find.
                return is_string($value) && ! str_ends_with($value, '.' . $key . '.' . $field) ? $value : '';
            };
            $pattern = '/^' . preg_quote($generatedNamePrefix, '/') . ' [A-Za-z -]+ \([^()]+\)$/';

            foreach ($componentByCopyKey as $key => $component) {
                if ($draws !== null) {
                    $registry->registerDrawn($component, ...$draws[$component] ?? []);
                }

                if (! Lang::has($translationNamespace . '::widget_picker.' . $key . '.name')) {
                    continue;
                }

                $registry->register(
                    $component,
                    static fn (): string => $line($key, 'name'),
                    static fn (): string => $line($key, 'description'),
                    static fn (string $stored): bool => preg_match($pattern, $stored) === 1,
                    $icons[$key] ?? null,
                    static fn (): string => $line($key, 'words'),
                    // Every section of a theme shows the words, pictures and rows that are typed into it.
                    'written',
                );
            }
        });
    }
}
