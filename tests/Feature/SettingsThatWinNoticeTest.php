<?php

declare(strict_types=1);

use Capell\Admin\Actions\PersistMissingSettingsDefaultsAction;
use Capell\Admin\Filament\Resources\Themes\Pages\ManageThemes;
use Capell\Core\Models\Theme;
use Capell\Core\ThemeStudio\Settings\ThemeStudioSettings;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\FoundationTheme\Settings\FoundationThemeSettings;
use Capell\Tests\Support\Concerns\CreatesAdminUser;
use Filament\Actions\EditAction;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(CreatesAdminUser::class);

/** @param array<string, string|null> $settings */
function themeFormWithFoundationSettings(array $settings): Testable
{
    test()->actingAsAdmin();

    PersistMissingSettingsDefaultsAction::run(FoundationThemeSettings::class);
    $foundation = resolve(FoundationThemeSettings::class);
    foreach ($settings as $name => $value) {
        $foundation->{$name} = $value;
    }

    $foundation->save();

    $theme = Theme::query()->firstWhere('key', FoundationThemeServiceProvider::THEME_KEY)
        ?? Theme::factory()->createOne(['key' => FoundationThemeServiceProvider::THEME_KEY]);

    return Livewire::test(ManageThemes::class)->mountTableAction(EditAction::class, $theme);
}

/** @param list<string> $fields */
function settingsWinLine(string $kind, array $fields): string
{
    return __('capell-theme-foundation::theme.settings_win.' . $kind, [
        'fields' => implode(', ', array_map(static fn (string $field): string => __('capell-admin::theme-editor.fields.' . $field), $fields)),
    ]);
}

it('says which fonts and colours the Foundation settings decide, with a way there', function (): void {
    // Bug caught: a font chosen in the theme form never shows, because Foundation's own setting wins and nothing says so.
    themeFormWithFoundationSettings(['display_font' => 'playfair', 'accent_color' => '#123456'])
        ->assertMountedActionModalSee(settingsWinLine('fonts', ['heading_font']))
        ->assertMountedActionModalSee(settingsWinLine('colours', ['accent_color']))
        ->assertMountedActionModalSeeHtml('settings?tab=theme_foundation');
});

it('says nothing while the Foundation settings are untouched', function (): void {
    themeFormWithFoundationSettings([])
        ->assertMountedActionModalSee(__('capell-admin::theme-editor.sections.fonts'))
        ->assertMountedActionModalDontSee(__('capell-theme-foundation::theme.settings_win.heading'));
});

it('says nothing about a heading font that was emptied in the settings, because the one of the form shows then', function (): void {
    themeFormWithFoundationSettings(['display_font' => null])
        ->assertMountedActionModalSee(__('capell-admin::theme-editor.sections.fonts'))
        ->assertMountedActionModalDontSee(__('capell-theme-foundation::theme.settings_win.heading'));
});

it('leaves out a colour that somebody chose for the theme, which wins over the setting', function (): void {
    $studio = resolve(ThemeStudioSettings::class);
    $studio->themeOverrides = [FoundationThemeServiceProvider::THEME_KEY => ['accentColor' => '#aa3311']];
    $studio->save();

    themeFormWithFoundationSettings(['accent_color' => '#123456'])
        ->assertMountedActionModalSee(__('capell-admin::theme-editor.sections.fonts'))
        ->assertMountedActionModalDontSee(__('capell-theme-foundation::theme.settings_win.heading'));
});
