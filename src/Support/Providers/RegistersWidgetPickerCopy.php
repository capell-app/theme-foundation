<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support\Providers;

use Capell\LayoutBuilder\Support\Widgets\WidgetPickerCopyRegistry;
use Closure;
use Illuminate\Support\Facades\Lang;

trait RegistersWidgetPickerCopy
{
    /**
     * Gives a theme's widgets plain names and descriptions on the Add widget picker cards.
     *
     * Only the keys are stored. The lines are translated when a card is built, so a long-lived worker
     * follows the request's locale. A stored name is replaced only when the theme's demo content wrote
     * it ("Business Hero (home)"); a name an editor chose is kept.
     *
     * @param  array<string, string>  $componentByCopyKey  `widget_picker.<key>` in the namespace => component key
     * @param  Closure(string, string): mixed  $translate  Reads `widget_picker.<key>.<field>`; the theme passes it so the key stays visible to the language key audit
     */
    protected function registerWidgetPickerCopy(string $translationNamespace, string $generatedNamePrefix, array $componentByCopyKey, Closure $translate): void
    {
        $this->callAfterResolving(WidgetPickerCopyRegistry::class, static function (WidgetPickerCopyRegistry $registry) use ($translationNamespace, $generatedNamePrefix, $componentByCopyKey, $translate): void {
            $line = static function (string $key, string $field) use ($translate): string {
                $value = $translate($key, $field);

                return is_string($value) ? $value : '';
            };
            $pattern = '/^' . preg_quote($generatedNamePrefix, '/') . ' [A-Za-z -]+ \([^()]+\)$/';

            foreach ($componentByCopyKey as $key => $component) {
                if (! Lang::has($translationNamespace . '::widget_picker.' . $key . '.name')) {
                    continue;
                }

                $registry->register(
                    $component,
                    static fn (): string => $line($key, 'name'),
                    static fn (): string => $line($key, 'description'),
                    static fn (string $stored): bool => preg_match($pattern, $stored) === 1,
                );
            }
        });
    }
}
