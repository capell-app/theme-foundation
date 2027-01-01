<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions;

use Capell\Core\Enums\DefaultColorEnum;
use Capell\Core\Models\Site;
use Capell\Core\Models\Theme;
use Capell\Core\ThemeStudio\Contracts\ThemeRuntimeSettings;
use Capell\Core\ThemeStudio\Data\ThemePresetData;
use Capell\Core\ThemeStudio\Preview\ThemePreviewContext;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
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

    private const array WORD_SETTINGS = ['heading_text_color', 'body_text_color', 'muted_text_color'];

    private const array CARD_SETTINGS = ['surface_background_color', 'card_background_color', 'muted_background_color', 'band_alternate_background_color'];

    /** What the form in Themes can store for a colour nobody chose. */
    private const array FORM_COLOUR_DEFAULTS = [
        'primaryColor' => '#0f766e',
        'accentColor' => '#f59e0b',
        'neutralColor' => '#111827',
        'surfaceColor' => '#ffffff',
        'foregroundColor' => '#111827',
    ];

    /**
     * @param  string|null  $presetKey  The Theme Studio preset to resolve; null reads the active preset.
     * @param  array<string, string>|null  $railValues  Values of the editor's theme rail to resolve; null reads the saved ones.
     */
    public function handle(
        ?Theme $theme = null,
        ?Site $site = null,
        ?FoundationThemeSettings $settings = null,
        bool $resolveSettings = true,
        ?string $presetKey = null,
        ?array $railValues = null,
    ): FoundationThemeTokensData {
        $theme ??= Frontend::theme();
        $site ??= Frontend::site();
        $settings ??= $resolveSettings ? $this->resolveSettings() : null;
        $headingFont = $this->chosenFont($theme, 'headingFont', $settings, 'display_font', FoundationThemeSettings::DEFAULT_DISPLAY_FONT);
        $bodyFont = $this->chosenFont($theme, 'bodyFont', $settings, 'body_font', null);
        $activePresetKey = $presetKey ?? $this->activePresetKey($theme);
        $look = FoundationPresetLooks::settingsFor($activePresetKey);
        $setByHand = $this->wordsAndCardsSetByHand($settings);
        $settings = $this->withLook($settings, $look);
        $settings = $resolveSettings ? $this->withRailColours($settings, $theme, $railValues, $setByHand) : $settings;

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
            pageBackground: $this->settingColor($settings, 'page_background_color', FoundationThemeTokensData::PAGE_BACKGROUND),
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
            darkPageBackground: $this->settingColor($settings, 'dark_page_background_color', FoundationThemeTokensData::DARK_PAGE_BACKGROUND),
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
            displayFontStack: $headingFont ?? ($settings instanceof FoundationThemeSettings && ! $this->keepsOwnHeadingFace($theme, $settings)
                ? $settings->displayFontStack()
                : null),
            radius: $settings instanceof FoundationThemeSettings
                ? $settings->radiusCssValue()
                : FoundationThemeSettings::radiusCssValueFor(null),
            density: $settings instanceof FoundationThemeSettings
                ? $settings->densityCssValue()
                : FoundationThemeSettings::densityCssValueFor(null),
            bodyFontChoiceStack: $bodyFont ?? ($settings instanceof FoundationThemeSettings ? $settings->bodyFontStack() : null),
            measure: $settings instanceof FoundationThemeSettings
                ? $settings->measureCssValue()
                : FoundationThemeSettings::measureCssValueFor(null),
            shadow: $settings instanceof FoundationThemeSettings
                ? $settings->shadowCssValue()
                : FoundationThemeSettings::shadowCssValueFor(null),
            shadowChosen: $settings instanceof FoundationThemeSettings && $settings->shadowChosen(),
            presetLook: $look !== [],
            inverseBackground: $this->inverseBackground($settings, $activePresetKey),
            anotherTheme: $this->showsAnotherTheme($theme),
        );
    }

    /**
     * The colours and fonts of the form in Themes that Foundation's own settings decide at the moment. A font set there
     * always wins over that form. A colour set there gives way once somebody chooses one for the theme.
     *
     * @return list<string>
     */
    public function decidedBySettings(Theme $theme): array
    {
        $settings = $this->resolveSettings();

        if (! $settings instanceof FoundationThemeSettings) {
            return [];
        }

        // These settings colour only the pages of Foundation itself.
        $colours = $theme->key === FoundationThemeServiceProvider::THEME_KEY
            ? array_diff_key(self::RAIL_COLOUR_SETTINGS, $this->railColours($theme))
            : [];

        // Left empty there, and without a pairing, the heading font is the one of the form.
        $fonts = $settings->displayFontStack() === null && $settings->typePairing() === null
            ? ['bodyFont' => ['body_font']]
            : ['headingFont' => ['display_font'], 'bodyFont' => ['body_font']];

        return array_keys(array_filter(
            [...$colours, ...$fonts],
            fn (array $properties): bool => array_any($properties, fn (string $property): bool => $this->isSetByHand($settings, $property)),
        ));
    }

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
     * The footer's background in the light scheme. Foundation's own look colours it with the accent while white text
     * stays easy to read on it; every other look and theme keeps the near-black footer.
     */
    private function inverseBackground(?FoundationThemeSettings $settings, ?string $presetKey): string
    {
        $accent = $settings instanceof FoundationThemeSettings ? ($settings->accent_color ?? $settings->primary_action_color) : '';
        $luminance = $presetKey === 'default' ? FoundationThemeTokensData::relativeLuminance($accent) : null;

        return $luminance !== null && 1.05 / ($luminance + 0.05) >= 7 ? $accent : '#1c1917';
    }

    /** Whether the page is drawn in another theme than Foundation. Its backgrounds are not the ones in these settings. */
    private function showsAnotherTheme(?Theme $theme): bool
    {
        try {
            $preview = resolve(ThemePreviewContext::class);
            $themeKey = ($preview->previewing ? $preview->themeKey : null) ?? $theme?->key;
        } catch (Throwable) {
            return false;
        }

        return is_string($themeKey) && $themeKey !== '' && $themeKey !== FoundationThemeServiceProvider::THEME_KEY;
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

        if ($themeKey !== FoundationThemeServiceProvider::THEME_KEY) {
            return null;
        }

        return is_string($presetKey) && $presetKey !== '' ? $presetKey : 'default';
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
     * Lay the colours someone changed in the visual editor's theme rail, or in Themes, over Foundation's own settings. Only colours
     * saved for Foundation count: the rail stores just the values that differ from the preset, so a site nobody has
     * changed there keeps its look, and clearing a colour there hands it back to Foundation's setting.
     *
     * @param  array<string, string>|null  $railValues
     * @param  list<string>  $setByHand
     */
    private function withRailColours(?FoundationThemeSettings $settings, ?Theme $theme, ?array $railValues, array $setByHand): ?FoundationThemeSettings
    {
        $colours = $this->railColours($theme, $railValues);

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

        $forWords = ['surfaceColor', 'neutralColor', 'foregroundColor'];

        if (array_intersect($forWords, array_keys($colours)) !== []) {
            $onTheRecord = $railValues === null ? array_intersect($forWords, array_keys($this->formColours($theme))) : [];
            $chosenHere = array_merge([], ...array_values(array_intersect_key(self::RAIL_COLOUR_SETTINGS, $colours)));

            // Next to colours on the theme record, words and cards have always been made readable, whoever set them.
            $values = $this->withReadableWords($values, $onTheRecord === [] ? array_values(array_diff($setByHand, $chosenHere)) : []);
        }

        return new FoundationThemeSettings($values);
    }

    /**
     * A background can be chosen on its own, and then the words of the look may fade into it. They turn light or dark
     * here, and a card or band on which they cannot be read takes the colour of the page.
     *
     * @param  array<array-key, mixed>  $values
     * @param  list<string>  $kept  settings that stay as they are
     * @return array<array-key, mixed>
     */
    private function withReadableWords(array $values, array $kept): array
    {
        $page = $values['page_background_color'] ?? null;

        if (! is_string($page)) {
            return $values;
        }

        foreach (array_diff(self::WORD_SETTINGS, $kept) as $words) {
            if (! $this->canBeRead($values[$words] ?? null, $page)) {
                $values[$words] = FoundationThemeTokensData::readableForeground($page);
            }
        }

        foreach (array_diff(self::CARD_SETTINGS, $kept) as $background) {
            if (! $this->canBeRead($values['heading_text_color'] ?? null, $values[$background] ?? null)
                || ! $this->canBeRead($values['body_text_color'] ?? null, $values[$background] ?? null)) {
                $values[$background] = $page;
            }
        }

        return $values;
    }

    private function canBeRead(mixed $words, mixed $background): bool
    {
        return ! is_string($words) || ! is_string($background) || FoundationThemeTokensData::canBeRead($words, $background);
    }

    /**
     * @param  array<string, string>|null  $railValues
     * @return array<string, string>
     */
    private function railColours(?Theme $theme, ?array $railValues = null): array
    {
        try {
            $runtime = app()->bound(ThemeRuntimeSettings::class) ? resolve(ThemeRuntimeSettings::class) : null;
            $themeKey = $theme instanceof Theme ? $theme->key : $runtime?->activeTheme();

            if ($themeKey !== FoundationThemeServiceProvider::THEME_KEY || ! $runtime instanceof ThemeRuntimeSettings) {
                return [];
            }

            $saved = $railValues ?? $runtime->themeOverrides()[$themeKey] ?? null;
        } catch (Throwable) {
            return [];
        }

        // The rail opens on the colours of the theme record and takes them over, so one it leaves out was put back.
        return [...($railValues === null ? $this->formColours($theme) : []), ...$this->validColours($saved)];
    }

    /**
     * The colours chosen in the form in Themes, which are kept on the theme record.
     *
     * @return array<string, string>
     */
    private function formColours(?Theme $theme): array
    {
        $chosen = [];

        foreach (['brand', 'surface'] as $section) {
            $chosen = [...$chosen, ...$this->validColours(data_get($theme?->meta, 'editor.' . $section))];
        }

        $chosen = array_diff_assoc($chosen, self::FORM_COLOUR_DEFAULTS);

        // Foundation colours its buttons and links with the accent, so a primary colour chosen alone goes there too, as
        // in guided setup.
        return isset($chosen['primaryColor']) ? ['accentColor' => $chosen['primaryColor'], ...$chosen] : $chosen;
    }

    /** @return array<string, string> */
    private function validColours(mixed $saved): array
    {
        $colours = [];

        foreach (array_keys(self::RAIL_COLOUR_SETTINGS) as $railKey) {
            $value = is_array($saved) ? ($saved[$railKey] ?? null) : null;

            if (is_string($value) && FoundationThemeTokensData::rgbChannels(trim($value)) !== null) {
                $colours[$railKey] = strtolower(trim($value));
            }
        }

        return $colours;
    }

    /**
     * The face chosen for this theme in guided setup, which is kept on the theme record. It stands in for Foundation's
     * default and a look's face; a face someone chose in Foundation's own settings still wins.
     */
    private function chosenFont(?Theme $theme, string $token, ?FoundationThemeSettings $settings, string $property, ?string $default): ?string
    {
        $font = $theme instanceof Theme ? data_get($theme->meta, 'editor.tokens.' . $token) : null;

        if (! is_string($font) || ! ThemeFontCatalogue::has($font)) {
            return null;
        }

        return ! $settings instanceof FoundationThemeSettings || $this->sameSetting($settings->{$property}, $default)
            ? ThemeFontCatalogue::stack($font)
            : null;
    }

    /**
     * Whether the theme being shown names its own heading face and nobody chose another in Foundation's settings. Core
     * writes that face, or the one an editor chose for the theme, so Foundation's default must not cover it.
     */
    private function keepsOwnHeadingFace(?Theme $theme, FoundationThemeSettings $settings): bool
    {
        // A theme that was never saved has no key yet.
        if (! $theme instanceof Theme
            || ! is_string($theme->key)
            || $theme->key === FoundationThemeServiceProvider::THEME_KEY
            || ! $this->sameSetting($settings->display_font, FoundationThemeSettings::DEFAULT_DISPLAY_FONT)) {
            return false;
        }

        $registry = resolve(ThemeRegistry::class);

        return $registry->has($theme->key) && array_any(
            $registry->definition($theme->key)->presets,
            static function (ThemePresetData $preset): bool {
                $face = $preset->resolvedValues()['headingFont'] ?? null;

                return is_string($face) && ThemeFontCatalogue::has($face);
            },
        );
    }

    /**
     * The colours of words and cards that somebody chose in Foundation's own settings.
     *
     * @return list<string>
     */
    private function wordsAndCardsSetByHand(?FoundationThemeSettings $settings): array
    {
        if (! $settings instanceof FoundationThemeSettings) {
            return [];
        }

        try {
            return array_values(array_filter(
                [...self::WORD_SETTINGS, ...self::CARD_SETTINGS],
                fn (string $property): bool => $this->isSetByHand($settings, $property),
            ));
        } catch (Throwable) {
            return [];
        }
    }

    private function isSetByHand(FoundationThemeSettings $settings, string $property): bool
    {
        return ! $this->sameSetting(
            $settings->{$property},
            new ReflectionProperty(FoundationThemeSettings::class, $property)->getDefaultValue(),
        );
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
