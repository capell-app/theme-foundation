<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Filament\Themes;

use Capell\Admin\Contracts\Themes\ThemeEditorExtension;
use Capell\Admin\Data\Themes\ThemeEditorContextData;
use Capell\Admin\Data\Themes\ThemeEditorStateData;
use Capell\Admin\Filament\Pages\SettingsPage;
use Capell\Core\Models\Theme;
use Capell\FoundationTheme\Actions\ResolveFoundationThemeTokensAction;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Filament\Actions\Action;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Illuminate\Support\Str;
use Override;

/**
 * Says in the theme form which of its fonts and colours come from Foundation's own settings, which visitors see
 * whatever the form shows.
 */
final class SettingsThatWinNotice implements ThemeEditorExtension
{
    private const array FONTS = ['headingFont', 'bodyFont'];

    #[Override]
    public function supports(ThemeEditorContextData $context): bool
    {
        // The fonts reach every theme that is built on Foundation.
        return in_array(
            FoundationThemeServiceProvider::THEME_KEY,
            [$context->themeKey, $context->definition?->extends],
            true,
        );
    }

    /** @return array<int, Section> */
    #[Override]
    public function editorSections(ThemeEditorContextData $context): array
    {
        $decided = $context->theme instanceof Theme
            ? ResolveFoundationThemeTokensAction::make()->decidedBySettings($context->theme)
            : [];

        if ($decided === []) {
            return [];
        }

        return [
            Section::make(__('capell-theme-foundation::theme.settings_win.heading'))
                ->icon('heroicon-o-information-circle')
                ->compact()
                // It is about the fields below, so it stands above them.
                ->columnOrder(['default' => -1])
                ->schema([
                    ...$this->line('fonts', array_intersect($decided, self::FONTS)),
                    ...$this->line('colours', array_diff($decided, self::FONTS)),
                    Action::make('openFoundationSettings')
                        ->label(__('capell-theme-foundation::theme.settings_win.link'))
                        ->link()
                        ->url(fn (): string => SettingsPage::getUrl(['tab' => 'theme_foundation']))
                        ->openUrlInNewTab()
                        ->visible(fn (): bool => SettingsPage::canAccess()),
                ]),
        ];
    }

    /** @return array<string, mixed> */
    #[Override]
    public function samplePreviewContent(ThemeEditorContextData $context): array
    {
        return [];
    }

    #[Override]
    public function previewComponent(ThemeEditorContextData $context): ?string
    {
        return null;
    }

    /** @return array<string, string> */
    #[Override]
    public function cssVariables(ThemeEditorStateData $state, ThemeEditorContextData $context): array
    {
        return [];
    }

    /** @return array<string, string> */
    #[Override]
    public function dataAttributes(ThemeEditorStateData $state, ThemeEditorContextData $context): array
    {
        return [];
    }

    /**
     * @param  array<int, string>  $keys
     * @return list<Text>
     */
    private function line(string $kind, array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        $fields = array_map(
            static fn (string $key): string => (string) __('capell-admin::theme-editor.fields.' . Str::snake($key)),
            $keys,
        );

        return [Text::make((string) __('capell-theme-foundation::theme.settings_win.' . $kind, ['fields' => implode(', ', $fields)]))];
    }
}
