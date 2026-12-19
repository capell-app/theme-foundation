<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions;

use Capell\Core\Enums\DefaultColorEnum;
use Capell\Core\Models\Site;
use Capell\Core\Models\Theme;
use Capell\Core\ThemeStudio\Contracts\ThemeRuntimeSettings;
use Capell\Core\ThemeStudio\Preview\ThemePreviewContext;
use Capell\Core\ThemeStudio\Typography\ThemeFontCatalogue;
use Capell\FoundationTheme\Data\FoundationThemeTokensData;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\FoundationTheme\Settings\FoundationThemeSettings;
use Capell\FoundationTheme\Support\Themes\FoundationPresetLooks;
use Capell\Frontend\Facades\Frontend;
use Illuminate\Support\Collection;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;
use ReflectionClass;
use ReflectionProperty;
use Throwable;

final class ResolveFoundationThemeTokensAction
{
    use AsFake;
    use AsObject;

    /** Settings a look sets for both schemes that stay a pair: an editor's choice for one scheme keeps the look off the other. */
    private const array PAIRED_LOOK_SETTINGS = ['accent_color', 'primary_action_color'];

    /**
     * Foundation's light-scheme settings for each colour the visual editor's theme rail edits, matching how
     * FoundationPresetLooks fills the rail from a look. A colour saved in the rail outranks these settings.
     */
    private const array RAIL_COLOUR_SETTINGS = [
        'primaryColor' => ['primary_action_color'],
        'accentColor' => ['accent_color'],
        'neutralColor' => ['muted_text_color'],
        'surfaceColor' => ['page_background_color', 'header_background_color', 'band_background_color'],
        'foregroundColor' => ['heading_text_color', 'body_text_color'],
    ];

    /**
     * @param  string|null  $presetKey  The Theme Studio preset to resolve; null reads the active preset.
     */
    public function handle(
        ?Theme $theme = null,
        ?Site $site = null,
        ?FoundationThemeSettings $settings = null,
        bool $resolveSettings = true,
        ?string $presetKey = null,
    ): FoundationThemeTokensData {
        $theme ??= Frontend::theme();
        $site ??= Frontend::site();
        $settings ??= $resolveSettings ? $this->resolveSettings() : null;
        $look = FoundationPresetLooks::settingsFor($presetKey ?? $this->activePresetKey($theme));
        $settings = $this->withLook($settings, $look);
        $settings = $resolveSettings ? $this->withRailColours($settings, $theme) : $settings;

        $brandColorMeta = $site instanceof Site ? $site->getMeta('brand_color') : null;
        $linkColorMeta = $theme instanceof Theme ? $theme->getMeta('link_color') : null;
        $linkColorActiveMeta = $theme instanceof Theme ? $theme->getMeta('link_color_active') : null;
        $dividerColorMeta = $theme instanceof Theme ? $theme->getMeta('divider_color') : null;

        $headingScale = $settings instanceof FoundationThemeSettings
            ? $settings->headingScaleCssValues()
            : FoundationThemeSettings::headingScaleCssValuesFor(null);

        $typePairing = $settings instanceof FoundationThemeSettings ? $settings->typePairing() : null;

        $motionIntensityKey = $settings instanceof FoundationThemeSettings
            ? $settings->motionIntensityKey()
            : 'subtle';

        $motion = $settings instanceof FoundationThemeSettings
            ? $settings->motionIntensityCssValues()
            : FoundationThemeSettings::motionIntensityCssValuesFor(null);

        return new FoundationThemeTokensData(
            paletteColors: $this->paletteColors($theme)->values()->all(),
            brandColor: $this->safeColor($brandColorMeta, '#1c1917'),
            linkColor: $this->safeColor($linkColorMeta, '#1c1917'),
            linkColorActive: $this->safeColor($linkColorActiveMeta, $this->resolveColorToken($linkColorMeta, '#44403c')),
            dividerColor: $this->safeColor($dividerColorMeta, '#e7e5e4'),
            pageBackground: $this->settingColor($settings, 'page_background_color', '#fafaf9'),
            surfaceBackground: $this->settingColor($settings, 'surface_background_color', '#ffffff'),
            mutedBackground: $this->settingColor($settings, 'muted_background_color', '#f5f5f4'),
            headerBackground: $this->settingColor($settings, 'header_background_color', '#fafaf9'),
            borderColor: $this->settingColor($settings, 'border_color', '#e7e5e4'),
            borderStrongColor: $this->settingColor($settings, 'border_strong_color', '#a8a29e'),
            cardBackground: $this->settingColor($settings, 'card_background_color', '#ffffff'),
            primaryAction: $this->settingColor($settings, 'primary_action_color', '#1c1917'),
            bandBackground: $this->settingColor($settings, 'band_background_color', '#fafaf9'),
            bandAlternateBackground: $this->settingColor($settings, 'band_alternate_background_color', '#f5f5f4'),
            bandAccentBackground: $this->settingColor($settings, 'band_accent_background_color', '#f0efed'),
            bandBorder: $this->settingColor($settings, 'band_border_color', '#e7e5e4'),
            imageBorder: $this->settingColor($settings, 'image_border_color', '#e7e5e4'),
            darkPageBackground: $this->settingColor($settings, 'dark_page_background_color', '#141312'),
            darkSurfaceBackground: $this->settingColor($settings, 'dark_surface_background_color', '#1c1a19'),
            darkMutedBackground: $this->settingColor($settings, 'dark_muted_background_color', '#232120'),
            darkHeaderBackground: $this->settingColor($settings, 'dark_header_background_color', '#141312'),
            darkBorderColor: $this->settingColor($settings, 'dark_border_color', '#2e2b29'),
            darkBorderStrongColor: $this->settingColor($settings, 'dark_border_strong_color', '#57534e'),
            darkCardBackground: $this->settingColor($settings, 'dark_card_background_color', '#1c1a19'),
            darkPrimaryAction: $this->settingColor($settings, 'dark_primary_action_color', '#f5f5f4'),
            darkBandBackground: $this->settingColor($settings, 'dark_band_background_color', '#141312'),
            darkBandAlternateBackground: $this->settingColor($settings, 'dark_band_alternate_background_color', '#1c1a19'),
            darkBandAccentBackground: $this->settingColor($settings, 'dark_band_accent_background_color', '#232120'),
            darkBandBorder: $this->settingColor($settings, 'dark_band_border_color', '#2e2b29'),
            darkImageBorder: $this->settingColor($settings, 'dark_image_border_color', '#2e2b29'),
            imageRadius: $settings instanceof FoundationThemeSettings && in_array($settings->image_radius, ['0rem', '0.25rem', '0.5rem'], true)
                ? $settings->image_radius
                : '0.5rem',
            sectionSpacing: $settings instanceof FoundationThemeSettings
                ? $settings->sectionSpacingCssValue()
                : FoundationThemeSettings::sectionSpacingCssValueFor(null),
            widgetGap: $settings instanceof FoundationThemeSettings
                ? $settings->widgetGapCssValue()
                : FoundationThemeSettings::widgetGapCssValueFor(null),
            headingSizeH1: $headingScale['h1'],
            headingSizeH2: $headingScale['h2'],
            headingSizeH3: $headingScale['h3'],
            headingLineHeight: $headingScale['lineHeight'],
            statementSize: $headingScale['statement'],
            headingTracking: ($settings instanceof FoundationThemeSettings ? $settings->headingTrackingCssValue() : null)
                ?? $typePairing['tracking']
                ?? FoundationThemeSettings::DEFAULT_HEADING_TRACKING,
            headingFontStack: $typePairing === null ? null : ThemeFontCatalogue::stack($typePairing['heading']),
            bodyFontStack: $typePairing === null ? null : ThemeFontCatalogue::stack($typePairing['body']),
            motionIntensity: $motionIntensityKey,
            motionDuration: $motion['duration'],
            motionEase: $motion['ease'],
            motionStagger: $motion['stagger'],
            motionDistance: $motion['distance'],
            responsiveRepeatableLayout: $settings instanceof FoundationThemeSettings
                ? $settings->responsiveRepeatableLayoutKey()
                : FoundationThemeSettings::responsiveRepeatableLayoutKeyFor(null),
            footerShadow: $settings instanceof FoundationThemeSettings && $settings->footer_shadow,
            bodyTextColor: $this->optionalTextColor($settings, 'body_text_color'),
            headingTextColor: $this->optionalTextColor($settings, 'heading_text_color'),
            mutedTextColor: $this->optionalTextColor($settings, 'muted_text_color'),
            darkBodyTextColor: $this->optionalTextColor($settings, 'dark_body_text_color'),
            darkHeadingTextColor: $this->optionalTextColor($settings, 'dark_heading_text_color'),
            darkMutedTextColor: $this->optionalTextColor($settings, 'dark_muted_text_color'),
            accentColor: $this->optionalTextColor($settings, 'accent_color'),
            darkAccentColor: $this->optionalTextColor($settings, 'dark_accent_color'),
            displayFontStack: $settings instanceof FoundationThemeSettings
                ? $settings->displayFontStack()
                : null,
            radius: $settings instanceof FoundationThemeSettings
                ? $settings->radiusCssValue()
                : FoundationThemeSettings::radiusCssValueFor(null),
            density: $settings instanceof FoundationThemeSettings
                ? $settings->densityCssValue()
                : FoundationThemeSettings::densityCssValueFor(null),
            bodyFontChoiceStack: $settings instanceof FoundationThemeSettings ? $settings->bodyFontStack() : null,
            measure: $settings instanceof FoundationThemeSettings
                ? $settings->measureCssValue()
                : FoundationThemeSettings::measureCssValueFor(null),
            shadow: $settings instanceof FoundationThemeSettings
                ? $settings->shadowCssValue()
                : FoundationThemeSettings::shadowCssValueFor(null),
            shadowChosen: $settings instanceof FoundationThemeSettings && $settings->shadowChosen(),
            presetLook: $look !== [],
        );
    }

    /**
     * @return Collection<int, array{name: string, value: string}>
     */
    /**
     * @return Collection<int, array{name: string, value: string}>
     */
    public function defaultPaletteColors(): Collection
    {
        return $this->paletteColors(null)->values();
    }

    /**
     * @return Collection<string, array{name: string, value: string}>
     */
    public function paletteColors(?Theme $theme): Collection
    {
        return collect(DefaultColorEnum::getKeyValues())
            ->merge($theme instanceof Theme && is_array($theme->colors) ? $theme->colors : [])
            ->map(function (mixed $value, string $name): ?array {
                if (! is_string($value) || preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]*$/', $name) !== 1) {
                    return null;
                }

                $convertedValue = ResolveSafeCssColorTokenAction::run($value, '');

                if ($convertedValue === '') {
                    return null;
                }

                return ['name' => $name, 'value' => $convertedValue];
            })
            ->filter();
    }

    /**
     * The Theme Studio preset in use when Foundation is the theme being rendered: the preset being previewed, else the
     * theme record's chosen preset, else the Theme Studio active preset. Null for any other theme.
     */
    private function activePresetKey(?Theme $theme): ?string
    {
        try {
            $runtime = app()->bound(ThemeRuntimeSettings::class) ? resolve(ThemeRuntimeSettings::class) : null;
            $runtimeTheme = $runtime?->activeTheme();
            $themeKey = $theme instanceof Theme ? $theme->key : $runtimeTheme;
            $preview = resolve(ThemePreviewContext::class);

            if ($preview->previewing && is_string($preview->presetKey) && $preview->presetKey !== '') {
                $themeKey = $preview->themeKey ?? $themeKey;
                $presetKey = $preview->presetKey;
            } else {
                $presetKey = $theme instanceof Theme ? data_get($theme->meta, 'editor.preset.active') : null;

                if ((! is_string($presetKey) || $presetKey === '') && $runtime instanceof ThemeRuntimeSettings && $runtimeTheme === $themeKey) {
                    $presetKey = $runtime->activePreset();
                }
            }
        } catch (Throwable) {
            return null;
        }

        return $themeKey === FoundationThemeServiceProvider::THEME_KEY && is_string($presetKey) ? $presetKey : null;
    }

    /**
     * Apply a preset look to every setting still at its default, so a setting the editor changed keeps their value.
     * With no saved settings the look applies over Foundation's defaults.
     *
     * @param  array<string, string>  $look
     */
    private function withLook(?FoundationThemeSettings $settings, array $look): ?FoundationThemeSettings
    {
        if ($look === []) {
            return $settings;
        }

        try {
            $values = $settings instanceof FoundationThemeSettings ? $settings->toArray() : [];
        } catch (Throwable) {
            $values = [];
        }

        $editorChanged = function (string $property) use ($values): bool {
            if (! property_exists(FoundationThemeSettings::class, $property)) {
                return false;
            }

            $default = new ReflectionProperty(FoundationThemeSettings::class, $property)->getDefaultValue();

            return array_key_exists($property, $values) && ! $this->sameSetting($values[$property], $default);
        };

        foreach ($look as $property => $value) {
            if (! property_exists(FoundationThemeSettings::class, $property) || $editorChanged($property)) {
                continue;
            }

            // An accent the editor chose for one scheme keeps its own partner, derived from it, rather than the look's.
            $partner = str_starts_with($property, 'dark_') ? substr($property, 5) : 'dark_' . $property;

            if (in_array(str_replace('dark_', '', $property), self::PAIRED_LOOK_SETTINGS, true) && $editorChanged($partner)) {
                continue;
            }

            $values[$property] = $value;
        }

        foreach (new ReflectionClass(FoundationThemeSettings::class)->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if (! $property->isStatic() && $property->hasDefaultValue() && ! array_key_exists($property->getName(), $values)) {
                $values[$property->getName()] = $property->getDefaultValue();
            }
        }

        return new FoundationThemeSettings($values);
    }

    /**
     * Lay the colours someone changed in the visual editor's theme rail over Foundation's own settings. Only colours
     * saved for Foundation count: the rail stores just the values that differ from the preset, so a site nobody has
     * changed there keeps its look, and clearing a colour there hands it back to Foundation's setting.
     */
    private function withRailColours(?FoundationThemeSettings $settings, ?Theme $theme): ?FoundationThemeSettings
    {
        $colours = $this->railColours($theme);

        if ($colours === []) {
            return $settings;
        }

        try {
            $values = $settings instanceof FoundationThemeSettings ? $settings->toArray() : [];
        } catch (Throwable) {
            $values = [];
        }

        foreach (new ReflectionClass(FoundationThemeSettings::class)->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if (! $property->isStatic() && $property->hasDefaultValue() && ! array_key_exists($property->getName(), $values)) {
                $values[$property->getName()] = $property->getDefaultValue();
            }
        }

        foreach ($colours as $railKey => $colour) {
            foreach (self::RAIL_COLOUR_SETTINGS[$railKey] as $property) {
                $values[$property] = $colour;
            }
        }

        return new FoundationThemeSettings($values);
    }

    /**
     * @return array<string, string>
     */
    private function railColours(?Theme $theme): array
    {
        try {
            $runtime = app()->bound(ThemeRuntimeSettings::class) ? resolve(ThemeRuntimeSettings::class) : null;
            $themeKey = $theme instanceof Theme ? $theme->key : $runtime?->activeTheme();

            if ($themeKey !== FoundationThemeServiceProvider::THEME_KEY || ! $runtime instanceof ThemeRuntimeSettings) {
                return [];
            }

            $saved = $runtime->themeOverrides()[$themeKey] ?? null;
        } catch (Throwable) {
            return [];
        }

        if (! is_array($saved)) {
            return [];
        }

        $colours = [];

        foreach (array_keys(self::RAIL_COLOUR_SETTINGS) as $railKey) {
            $value = $saved[$railKey] ?? null;

            if (is_string($value) && FoundationThemeTokensData::rgbChannels(trim($value)) !== null) {
                $colours[$railKey] = strtolower(trim($value));
            }
        }

        return $colours;
    }

    private function sameSetting(mixed $current, mixed $default): bool
    {
        if (is_string($current) && is_string($default)) {
            return strtolower(trim($current)) === strtolower(trim($default));
        }

        return $current === $default;
    }

    private function resolveSettings(): ?FoundationThemeSettings
    {
        try {
            $settings = resolve(FoundationThemeSettings::class);
            // Settings load lazily; load them here so a missing or unmigrated group falls back to defaults.
            $settings->toArray();

            return $settings;
        } catch (Throwable) {
            return null;
        }
    }

    private function resolveColorToken(mixed $value, string $fallback): string
    {
        return is_string($value) && $value !== '' ? $value : $fallback;
    }

    private function safeColor(mixed $value, string $fallback): string
    {
        return ResolveSafeCssColorTokenAction::run($this->resolveColorToken($value, $fallback), $fallback);
    }

    /** An empty or non-hex optional colour keeps the derived default; content typography needs RGB channels. */
    private function optionalTextColor(?FoundationThemeSettings $settings, string $property): ?string
    {
        $value = $settings instanceof FoundationThemeSettings ? $settings->{$property} : null;

        return is_string($value) && FoundationThemeTokensData::rgbChannels(trim($value)) !== null ? strtolower(trim($value)) : null;
    }

    private function settingColor(?FoundationThemeSettings $settings, string $property, string $fallback): string
    {
        $value = $settings instanceof FoundationThemeSettings ? $settings->{$property} : null;

        try {
            return $this->safeColor($value, $fallback);
        } catch (Throwable) {
            return ResolveSafeCssColorTokenAction::run($fallback, $fallback);
        }
    }
}
