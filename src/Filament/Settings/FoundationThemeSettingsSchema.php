<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Filament\Settings;

use Capell\Admin\Filament\Contracts\HasSchema;
use Capell\Admin\Filament\Support\HelperText;
use Capell\FoundationTheme\Settings\FoundationThemeSettings;
use Capell\LayoutBuilder\Enums\ResponsiveLayoutPattern;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Override;

class FoundationThemeSettingsSchema implements HasSchema
{
    #[Override]
    public static function make(Schema $configurator): array
    {
        return [
            Section::make(self::translate('capell-theme-foundation::form.performance'))
                ->columnSpanFull()
                ->schema([
                    Grid::make(2)
                        ->schema([
                            HelperText::apply(
                                Checkbox::make('enable_lazy_loading')
                                    ->label(self::translate('capell-frontend::form.enable_lazy_loading')),
                                static fn (): string => self::translate('capell-theme-foundation::form.enable_lazy_loading_helper'),
                            ),
                            Text::make(static fn (): string => self::translate('capell-theme-foundation::form.minify_assets_helper')),
                        ]),
                ]),
            Section::make(self::translate('capell-theme-foundation::form.footer'))
                ->columnSpanFull()
                ->schema([
                    HelperText::apply(
                        Checkbox::make('footer_shadow')
                            ->label(self::translate('capell-theme-foundation::form.footer_shadow')),
                        static fn (): string => self::translate('capell-theme-foundation::form.footer_shadow_helper'),
                    ),
                ]),
            Section::make(self::translate('capell-theme-foundation::form.brand'))
                ->description(self::translate('capell-theme-foundation::form.brand_description'))
                ->columnSpanFull()
                ->schema([
                    Grid::make(3)
                        ->schema([
                            ColorPicker::make('accent_color')
                                ->label(self::translate('capell-theme-foundation::form.accent_color'))
                                ->helperText(self::translate('capell-theme-foundation::form.accent_color_helper'))
                                ->regex('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/')
                                ->nullable(),
                            ColorPicker::make('dark_accent_color')
                                ->label(self::translate('capell-theme-foundation::form.dark_accent_color'))
                                ->helperText(self::translate('capell-theme-foundation::form.dark_accent_color_helper'))
                                ->regex('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/')
                                ->nullable(),
                            Select::make('display_font')
                                ->label(self::translate('capell-theme-foundation::form.display_font'))
                                ->helperText(self::translate('capell-theme-foundation::form.display_font_helper'))
                                ->placeholder(self::translate('capell-theme-foundation::form.display_font_placeholder'))
                                ->options(array_combine(
                                    array_keys(FoundationThemeSettings::DISPLAY_FONT_OPTIONS),
                                    array_map(
                                        static fn (string $font): string => self::translate('capell-theme-foundation::form.display_font_options.' . $font),
                                        array_keys(FoundationThemeSettings::DISPLAY_FONT_OPTIONS),
                                    ),
                                ))
                                ->in(array_keys(FoundationThemeSettings::DISPLAY_FONT_OPTIONS))
                                ->nullable(),
                            Select::make('radius')
                                ->label(self::translate('capell-theme-foundation::form.radius'))
                                ->options(array_combine(
                                    array_keys(FoundationThemeSettings::RADIUS_OPTIONS),
                                    array_map(
                                        static fn (string $radius): string => self::translate('capell-theme-foundation::form.radius_options.' . $radius),
                                        array_keys(FoundationThemeSettings::RADIUS_OPTIONS),
                                    ),
                                ))
                                ->default('soft')
                                ->in(array_keys(FoundationThemeSettings::RADIUS_OPTIONS))
                                ->required(),
                            Select::make('density')
                                ->label(self::translate('capell-theme-foundation::form.density'))
                                ->helperText(self::translate('capell-theme-foundation::form.density_helper'))
                                ->options(array_combine(
                                    array_keys(FoundationThemeSettings::DENSITY_OPTIONS),
                                    array_map(
                                        static fn (string $density): string => self::translate('capell-theme-foundation::form.density_options.' . $density),
                                        array_keys(FoundationThemeSettings::DENSITY_OPTIONS),
                                    ),
                                ))
                                ->default('comfortable')
                                ->in(array_keys(FoundationThemeSettings::DENSITY_OPTIONS))
                                ->required(),
                            Select::make('body_font')
                                ->label(self::translate('capell-theme-foundation::form.body_font'))
                                ->helperText(self::translate('capell-theme-foundation::form.body_font_helper'))
                                ->placeholder(self::translate('capell-theme-foundation::form.body_font_placeholder'))
                                ->options(array_combine(
                                    array_keys(FoundationThemeSettings::bodyFontOptions()),
                                    array_map(
                                        static fn (string $choice): string => self::translate('capell-theme-foundation::form.body_font_options.' . $choice),
                                        array_keys(FoundationThemeSettings::bodyFontOptions()),
                                    ),
                                ))
                                ->in(array_keys(FoundationThemeSettings::bodyFontOptions()))
                                ->nullable(),
                            Select::make('shadow')
                                ->label(self::translate('capell-theme-foundation::form.shadow'))
                                ->helperText(self::translate('capell-theme-foundation::form.shadow_helper'))
                                ->options(array_combine(
                                    array_keys(FoundationThemeSettings::SHADOW_OPTIONS),
                                    array_map(
                                        static fn (string $choice): string => self::translate('capell-theme-foundation::form.shadow_options.' . $choice),
                                        array_keys(FoundationThemeSettings::SHADOW_OPTIONS),
                                    ),
                                ))
                                ->placeholder(self::translate('capell-theme-foundation::form.shadow_placeholder'))
                                ->in(array_keys(FoundationThemeSettings::SHADOW_OPTIONS))
                                ->nullable(),
                        ]),
                ]),
            Section::make(self::translate('capell-theme-foundation::form.design_tokens'))
                ->columnSpanFull()
                ->schema([
                    Grid::make(3)
                        ->schema([
                            ColorPicker::make('page_background_color')
                                ->label(self::translate('capell-theme-foundation::form.page_background_color'))
                                ->required(),
                            ColorPicker::make('surface_background_color')
                                ->label(self::translate('capell-theme-foundation::form.surface_background_color'))
                                ->required(),
                            ColorPicker::make('muted_background_color')
                                ->label(self::translate('capell-theme-foundation::form.muted_background_color'))
                                ->required(),
                            ColorPicker::make('header_background_color')
                                ->label(self::translate('capell-theme-foundation::form.header_background_color'))
                                ->required(),
                            ColorPicker::make('border_color')
                                ->label(self::translate('capell-theme-foundation::form.border_color'))
                                ->required(),
                            ColorPicker::make('border_strong_color')
                                ->label(self::translate('capell-theme-foundation::form.border_strong_color'))
                                ->required(),
                            ColorPicker::make('body_text_color')
                                ->label(self::translate('capell-theme-foundation::form.body_text_color'))
                                ->helperText(self::translate('capell-theme-foundation::form.text_color_helper'))
                                ->regex('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/')
                                ->nullable(),
                            ColorPicker::make('heading_text_color')
                                ->label(self::translate('capell-theme-foundation::form.heading_text_color'))
                                ->helperText(self::translate('capell-theme-foundation::form.text_color_helper'))
                                ->regex('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/')
                                ->nullable(),
                            ColorPicker::make('muted_text_color')
                                ->label(self::translate('capell-theme-foundation::form.muted_text_color'))
                                ->helperText(self::translate('capell-theme-foundation::form.text_color_helper'))
                                ->regex('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/')
                                ->nullable(),
                            ColorPicker::make('card_background_color')
                                ->label(self::translate('capell-theme-foundation::form.card_background_color'))
                                ->required(),
                            ColorPicker::make('primary_action_color')
                                ->label(self::translate('capell-theme-foundation::form.primary_action_color'))
                                ->required(),
                            ColorPicker::make('band_background_color')
                                ->label(self::translate('capell-theme-foundation::form.band_background_color'))
                                ->required(),
                            ColorPicker::make('band_alternate_background_color')
                                ->label(self::translate('capell-theme-foundation::form.band_alternate_background_color'))
                                ->required(),
                            ColorPicker::make('band_accent_background_color')
                                ->label(self::translate('capell-theme-foundation::form.band_accent_background_color'))
                                ->required(),
                            ColorPicker::make('band_border_color')
                                ->label(self::translate('capell-theme-foundation::form.band_border_color'))
                                ->required(),
                            ColorPicker::make('image_border_color')
                                ->label(self::translate('capell-theme-foundation::form.image_border_color'))
                                ->required(),
                            Select::make('image_radius')
                                ->label(self::translate('capell-theme-foundation::form.image_radius'))
                                ->options([
                                    '0rem' => self::translate('capell-theme-foundation::form.image_radius_options.none'),
                                    '0.25rem' => self::translate('capell-theme-foundation::form.image_radius_options.subtle'),
                                    '0.5rem' => self::translate('capell-theme-foundation::form.image_radius_options.soft'),
                                ])
                                ->default('0.5rem')
                                ->in(['0rem', '0.25rem', '0.5rem'])
                                ->required(),
                            Select::make('section_spacing')
                                ->label(self::translate('capell-theme-foundation::form.section_spacing'))
                                ->options([
                                    'comfortable' => self::translate('capell-theme-foundation::form.section_spacing_options.comfortable'),
                                    'relaxed' => self::translate('capell-theme-foundation::form.section_spacing_options.relaxed'),
                                    'spacious' => self::translate('capell-theme-foundation::form.section_spacing_options.spacious'),
                                ])
                                ->default('relaxed')
                                ->in(array_keys(FoundationThemeSettings::SECTION_SPACING_OPTIONS))
                                ->required(),
                            Select::make('widget_gap')
                                ->label(self::translate('capell-theme-foundation::form.widget_gap'))
                                ->options([
                                    'compact' => self::translate('capell-theme-foundation::form.widget_gap_options.compact'),
                                    'balanced' => self::translate('capell-theme-foundation::form.widget_gap_options.balanced'),
                                    'airy' => self::translate('capell-theme-foundation::form.widget_gap_options.airy'),
                                ])
                                ->default('balanced')
                                ->in(array_keys(FoundationThemeSettings::WIDGET_GAP_OPTIONS))
                                ->required(),
                            Select::make('type_pairing')
                                ->label(self::translate('capell-theme-foundation::form.type_pairing'))
                                ->helperText(self::translate('capell-theme-foundation::form.type_pairing_helper'))
                                ->placeholder(self::translate('capell-theme-foundation::form.type_pairing_placeholder'))
                                ->options(array_combine(
                                    array_keys(FoundationThemeSettings::TYPE_PAIRING_OPTIONS),
                                    array_map(
                                        static fn (string $pairing): string => self::translate('capell-theme-foundation::form.type_pairing_options.' . $pairing),
                                        array_keys(FoundationThemeSettings::TYPE_PAIRING_OPTIONS),
                                    ),
                                ))
                                ->in(array_keys(FoundationThemeSettings::TYPE_PAIRING_OPTIONS))
                                ->nullable()
                                ->live()
                                ->afterStateUpdated(static function (?string $state, Set $set): void {
                                    $pairing = FoundationThemeSettings::typePairingFor($state);

                                    if ($pairing !== null) {
                                        $set('heading_scale', $pairing['scale']);
                                    }
                                }),
                            Select::make('heading_scale')
                                ->label(self::translate('capell-theme-foundation::form.heading_scale'))
                                ->helperText(self::translate('capell-theme-foundation::form.heading_scale_helper'))
                                ->options([
                                    'compact' => self::translate('capell-theme-foundation::form.heading_scale_options.compact'),
                                    'balanced' => self::translate('capell-theme-foundation::form.heading_scale_options.balanced'),
                                    'expressive' => self::translate('capell-theme-foundation::form.heading_scale_options.expressive'),
                                ])
                                ->default('balanced')
                                ->in(array_keys(FoundationThemeSettings::HEADING_SCALE_OPTIONS))
                                ->required(),
                            Select::make('motion_intensity')
                                ->label(self::translate('capell-theme-foundation::form.motion_intensity'))
                                ->options([
                                    'none' => self::translate('capell-theme-foundation::form.motion_intensity_options.none'),
                                    'minimal' => self::translate('capell-theme-foundation::form.motion_intensity_options.minimal'),
                                    'subtle' => self::translate('capell-theme-foundation::form.motion_intensity_options.subtle'),
                                    'energetic' => self::translate('capell-theme-foundation::form.motion_intensity_options.energetic'),
                                ])
                                ->default('subtle')
                                ->in(array_keys(FoundationThemeSettings::MOTION_INTENSITY_OPTIONS))
                                ->required(),
                            Select::make('responsive_repeatable_layout')
                                ->label(self::translate('capell-theme-foundation::form.responsive_repeatable_layout'))
                                ->helperText(self::translate('capell-theme-foundation::form.responsive_repeatable_layout_helper'))
                                ->options([
                                    ResponsiveLayoutPattern::Grid->value => self::translate('capell-theme-foundation::form.responsive_repeatable_layout_options.grid'),
                                    ResponsiveLayoutPattern::Carousel->value => self::translate('capell-theme-foundation::form.responsive_repeatable_layout_options.carousel'),
                                    ResponsiveLayoutPattern::DesktopGridMobileCarousel->value => self::translate('capell-theme-foundation::form.responsive_repeatable_layout_options.desktop_grid_mobile_carousel'),
                                ])
                                ->default(ResponsiveLayoutPattern::DesktopGridMobileCarousel->value)
                                ->in(FoundationThemeSettings::RESPONSIVE_REPEATABLE_LAYOUT_OPTIONS)
                                ->required(),
                            Select::make('measure')
                                ->label(self::translate('capell-theme-foundation::form.measure'))
                                ->helperText(self::translate('capell-theme-foundation::form.measure_helper'))
                                ->options(array_combine(
                                    array_keys(FoundationThemeSettings::MEASURE_OPTIONS),
                                    array_map(
                                        static fn (string $choice): string => self::translate('capell-theme-foundation::form.measure_options.' . $choice),
                                        array_keys(FoundationThemeSettings::MEASURE_OPTIONS),
                                    ),
                                ))
                                ->in(array_keys(FoundationThemeSettings::MEASURE_OPTIONS))
                                ->default('standard')
                                ->required(),
                            Select::make('heading_tracking')
                                ->label(self::translate('capell-theme-foundation::form.heading_tracking'))
                                ->helperText(self::translate('capell-theme-foundation::form.heading_tracking_helper'))
                                ->placeholder(self::translate('capell-theme-foundation::form.heading_tracking_placeholder'))
                                ->options(array_combine(
                                    array_keys(FoundationThemeSettings::HEADING_TRACKING_OPTIONS),
                                    array_map(
                                        static fn (string $choice): string => self::translate('capell-theme-foundation::form.heading_tracking_options.' . $choice),
                                        array_keys(FoundationThemeSettings::HEADING_TRACKING_OPTIONS),
                                    ),
                                ))
                                ->in(array_keys(FoundationThemeSettings::HEADING_TRACKING_OPTIONS))
                                ->nullable(),
                        ]),
                ]),
            Section::make(self::translate('capell-theme-foundation::form.dark_design_tokens'))
                ->columnSpanFull()
                ->schema([
                    Grid::make(3)
                        ->schema([
                            ColorPicker::make('dark_page_background_color')
                                ->label(self::translate('capell-theme-foundation::form.dark_page_background_color'))
                                ->required(),
                            ColorPicker::make('dark_surface_background_color')
                                ->label(self::translate('capell-theme-foundation::form.dark_surface_background_color'))
                                ->required(),
                            ColorPicker::make('dark_muted_background_color')
                                ->label(self::translate('capell-theme-foundation::form.dark_muted_background_color'))
                                ->required(),
                            ColorPicker::make('dark_header_background_color')
                                ->label(self::translate('capell-theme-foundation::form.dark_header_background_color'))
                                ->required(),
                            ColorPicker::make('dark_border_color')
                                ->label(self::translate('capell-theme-foundation::form.dark_border_color'))
                                ->required(),
                            ColorPicker::make('dark_border_strong_color')
                                ->label(self::translate('capell-theme-foundation::form.dark_border_strong_color'))
                                ->required(),
                            ColorPicker::make('dark_body_text_color')
                                ->label(self::translate('capell-theme-foundation::form.dark_body_text_color'))
                                ->helperText(self::translate('capell-theme-foundation::form.text_color_helper'))
                                ->regex('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/')
                                ->nullable(),
                            ColorPicker::make('dark_heading_text_color')
                                ->label(self::translate('capell-theme-foundation::form.dark_heading_text_color'))
                                ->helperText(self::translate('capell-theme-foundation::form.text_color_helper'))
                                ->regex('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/')
                                ->nullable(),
                            ColorPicker::make('dark_muted_text_color')
                                ->label(self::translate('capell-theme-foundation::form.dark_muted_text_color'))
                                ->helperText(self::translate('capell-theme-foundation::form.text_color_helper'))
                                ->regex('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/')
                                ->nullable(),
                            ColorPicker::make('dark_card_background_color')
                                ->label(self::translate('capell-theme-foundation::form.dark_card_background_color'))
                                ->required(),
                            ColorPicker::make('dark_primary_action_color')
                                ->label(self::translate('capell-theme-foundation::form.dark_primary_action_color'))
                                ->required(),
                            ColorPicker::make('dark_band_background_color')
                                ->label(self::translate('capell-theme-foundation::form.dark_band_background_color'))
                                ->required(),
                            ColorPicker::make('dark_band_alternate_background_color')
                                ->label(self::translate('capell-theme-foundation::form.dark_band_alternate_background_color'))
                                ->required(),
                            ColorPicker::make('dark_band_accent_background_color')
                                ->label(self::translate('capell-theme-foundation::form.dark_band_accent_background_color'))
                                ->required(),
                            ColorPicker::make('dark_band_border_color')
                                ->label(self::translate('capell-theme-foundation::form.dark_band_border_color'))
                                ->required(),
                            ColorPicker::make('dark_image_border_color')
                                ->label(self::translate('capell-theme-foundation::form.dark_image_border_color'))
                                ->required(),
                        ]),
                ]),
        ];
    }

    private static function translate(string $key): string
    {
        return app()->bound('translator') ? __($key) : $key;
    }
}
