<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support\Themes;

use Capell\Core\ThemeStudio\Data\ThemePresetData;

/**
 * The looks Foundation offers as Theme Studio presets beyond its default.
 *
 * Theme Studio presets carry brand values, which never reach Foundation's own
 * colour, radius, density or display font settings, and brand values have no
 * dark scheme. Each look here is therefore written as Foundation settings for
 * both schemes. ResolveFoundationThemeTokensAction applies the active look to
 * every setting the editor has left at its default, so a setting the editor
 * changed still wins over the look.
 *
 * A look also sets the body font, reading width, elevation or heading tracking when its character needs it;
 * the others keep Foundation's defaults. A scheme lists its page, surface, muted surface, line, strong line, accent
 * band, heading ink, body ink, muted ink and accent. The header, cards, bands,
 * image borders and primary action repeat those colours.
 */
final class FoundationPresetLooks
{
    private const string PREVIEW_IMAGE = '/vendor/capell/themes/foundation.webp';

    /** Foundation's own look, used when no other look is chosen. The default preset lists its brand values itself. */
    private const string DEFAULT_KEY = 'default';

    private const array DEFAULT_LOOK = [
        'light' => [
            'page' => '#ffffff', 'surface' => '#ffffff', 'muted' => '#f6f2f7', 'line' => '#ddd6e0', 'lineStrong' => '#766c80', 'bandAccent' => '#f6b99a',
            'ink' => '#241a2b', 'body' => '#241a2b', 'inkMuted' => '#54495d', 'accent' => '#4a2157',
        ],
        'dark' => [
            'page' => '#17111c', 'surface' => '#17111c', 'muted' => '#241a2b', 'line' => '#3a2f45', 'lineStrong' => '#7d6f8a', 'bandAccent' => '#4a2157',
            'ink' => '#f7f0fa', 'body' => '#e6dcea', 'inkMuted' => '#bfb1c7', 'accent' => '#f6b99a',
        ],
        'settings' => ['body_font' => 'source-sans'],
    ];

    /**
     * @var array<string, array{
     *     name: string,
     *     description: string,
     *     light: array<string, string>,
     *     dark: array<string, string>,
     *     settings: array<string, string>,
     *     brand: array<string, string>
     * }>
     */
    private const array LOOKS = [
        'newsprint' => [
            'name' => 'Newsprint',
            'description' => 'Newsroom red and slate blue on warm newsprint, Sora headlines, square corners and tight spacing.',
            'light' => [
                'page' => '#faf7f1', 'surface' => '#fffdf8', 'muted' => '#f1ece2', 'line' => '#ddd5c7', 'lineStrong' => '#8f8677', 'bandAccent' => '#ebe4d7',
                'ink' => '#17140f', 'body' => '#2e2a24', 'inkMuted' => '#3b4a5e', 'accent' => '#b3261e',
            ],
            'dark' => [
                'page' => '#12110e', 'surface' => '#1a1814', 'muted' => '#221f1a', 'line' => '#34302a', 'lineStrong' => '#6b6458', 'bandAccent' => '#28241e',
                'ink' => '#f6f1e7', 'body' => '#ddd5c7', 'inkMuted' => '#a7bad1', 'accent' => '#ff7f73',
            ],
            'settings' => ['display_font' => 'sora', 'radius' => 'none', 'image_radius' => '0rem', 'density' => 'compact', 'heading_scale' => 'compact'],
            'brand' => ['headingFont' => 'sora', 'bodyFont' => 'inter', 'spacing' => 'compact', 'cardStyle' => 'bordered', 'radius' => 'none', 'headingScale' => 'compact', 'cardDensity' => 'compact'],
        ],
        'zine' => [
            'name' => 'Zine',
            'description' => 'Black ink on off-white paper, heavy Archivo capitals, hard black rules and square corners.',
            'light' => [
                'page' => '#f4f3ef', 'surface' => '#fbfaf6', 'muted' => '#e9e7df', 'line' => '#0a0a0a', 'lineStrong' => '#0a0a0a', 'bandAccent' => '#e2dfd4',
                'ink' => '#0a0a0a', 'body' => '#1f1f1f', 'inkMuted' => '#454545', 'accent' => '#c42200',
            ],
            'dark' => [
                'page' => '#0d0d0c', 'surface' => '#151514', 'muted' => '#1e1e1c', 'line' => '#f2f0e8', 'lineStrong' => '#f2f0e8', 'bandAccent' => '#262624',
                'ink' => '#f2f0e8', 'body' => '#dcdad2', 'inkMuted' => '#a8a7a0', 'accent' => '#ff6a4d',
            ],
            'settings' => ['display_font' => 'archivo', 'radius' => 'none', 'image_radius' => '0rem', 'density' => 'compact', 'shadow' => 'crisp'],
            'brand' => ['headingFont' => 'archivo', 'bodyFont' => 'inter', 'spacing' => 'balanced', 'cardStyle' => 'flat', 'radius' => 'none', 'headingScale' => 'balanced', 'cardDensity' => 'compact'],
        ],
        'gallery' => [
            'name' => 'Gallery',
            'description' => 'Warm gallery greys, a quiet sage accent, Inter headings and generous spacing.',
            'light' => [
                'page' => '#f3f3f0', 'surface' => '#fafaf8', 'muted' => '#ebebe6', 'line' => '#dcdcd5', 'lineStrong' => '#9a9a92', 'bandAccent' => '#e5e4de',
                'ink' => '#252525', 'body' => '#333330', 'inkMuted' => '#595954', 'accent' => '#56634f',
            ],
            'dark' => [
                'page' => '#161615', 'surface' => '#1d1d1b', 'muted' => '#252523', 'line' => '#33332f', 'lineStrong' => '#6a6a63', 'bandAccent' => '#2a2a27',
                'ink' => '#ecece8', 'body' => '#d0d0ca', 'inkMuted' => '#a3a39b', 'accent' => '#a9b8a3',
            ],
            'settings' => ['display_font' => 'inter', 'radius' => 'soft', 'density' => 'comfortable', 'section_spacing' => 'spacious', 'widget_gap' => 'airy'],
            'brand' => ['headingFont' => 'inter', 'bodyFont' => 'inter', 'spacing' => 'airy', 'cardStyle' => 'hairline', 'radius' => 'md', 'headingScale' => 'balanced', 'cardDensity' => 'spacious'],
        ],
        'terminal' => [
            'name' => 'Terminal',
            'description' => 'IBM Plex Mono headings, hairline rules, square corners and a phosphor green accent.',
            'light' => [
                'page' => '#f4f5f2', 'surface' => '#fbfcfa', 'muted' => '#eceee9', 'line' => '#cfd4cc', 'lineStrong' => '#8a9187', 'bandAccent' => '#e4e8e1',
                'ink' => '#0f1a12', 'body' => '#26302a', 'inkMuted' => '#4c574f', 'accent' => '#1b7339',
            ],
            'dark' => [
                'page' => '#0e1210', 'surface' => '#141a16', 'muted' => '#1b221d', 'line' => '#2a332c', 'lineStrong' => '#56635a', 'bandAccent' => '#202822',
                'ink' => '#e6f2e8', 'body' => '#c8d6cb', 'inkMuted' => '#93a597', 'accent' => '#5fd38a',
            ],
            'settings' => ['display_font' => 'ibm-plex-mono', 'radius' => 'none', 'image_radius' => '0rem', 'density' => 'compact', 'heading_scale' => 'compact', 'shadow' => 'none', 'heading_tracking' => 'normal'],
            'brand' => ['headingFont' => 'ibm-plex-mono', 'bodyFont' => 'inter', 'spacing' => 'compact', 'cardStyle' => 'bordered', 'radius' => 'none', 'headingScale' => 'compact', 'cardDensity' => 'compact'],
        ],
        'edition' => [
            'name' => 'Edition',
            'description' => 'Cream paper, vermilion details and large, tightly set Source Serif headings.',
            'light' => [
                'page' => '#f5efe3', 'surface' => '#fbf7ee', 'muted' => '#ede5d5', 'line' => '#dcd2bf', 'lineStrong' => '#8f8473', 'bandAccent' => '#e7dfcc',
                'ink' => '#211e1a', 'body' => '#3a342d', 'inkMuted' => '#585046', 'accent' => '#a43826',
            ],
            'dark' => [
                'page' => '#15130f', 'surface' => '#1d1a15', 'muted' => '#25211b', 'line' => '#383229', 'lineStrong' => '#6e6556', 'bandAccent' => '#2b261f',
                'ink' => '#f5efe3', 'body' => '#ddd3c1', 'inkMuted' => '#ab9f8c', 'accent' => '#ec8a77',
            ],
            'settings' => ['display_font' => 'source-serif', 'radius' => 'none', 'image_radius' => '0rem', 'density' => 'standard', 'heading_scale' => 'expressive', 'body_font' => 'newsreader', 'measure' => 'narrow'],
            'brand' => ['headingFont' => 'source-serif', 'bodyFont' => 'newsreader', 'spacing' => 'balanced', 'cardStyle' => 'flat', 'radius' => 'none', 'headingScale' => 'expressive', 'cardDensity' => 'comfortable'],
        ],
        'night-stage' => [
            'name' => 'Night stage',
            'description' => 'Deep purple surfaces, a hot pink accent and bold Sora headings, dark in both colour schemes.',
            'light' => [
                'page' => '#130d21', 'surface' => '#1b1430', 'muted' => '#241b3d', 'line' => '#3a2d5c', 'lineStrong' => '#6f5d9e', 'bandAccent' => '#2a1f47',
                'ink' => '#fbf7ff', 'body' => '#e4dcf2', 'inkMuted' => '#b4a8cc', 'accent' => '#ff3868',
            ],
            'dark' => [
                'page' => '#0b0714', 'surface' => '#130d21', 'muted' => '#1b1430', 'line' => '#2f2450', 'lineStrong' => '#5f4f8c', 'bandAccent' => '#211838',
                'ink' => '#fbf7ff', 'body' => '#e4dcf2', 'inkMuted' => '#b4a8cc', 'accent' => '#ff5c84',
            ],
            'settings' => ['display_font' => 'sora', 'radius' => 'soft', 'density' => 'comfortable', 'heading_scale' => 'expressive'],
            'brand' => ['headingFont' => 'sora', 'bodyFont' => 'inter', 'spacing' => 'balanced', 'cardStyle' => 'bordered', 'radius' => 'md', 'headingScale' => 'expressive', 'cardDensity' => 'spacious'],
        ],
        'studio' => [
            'name' => 'Studio',
            'description' => 'Black canvas, large white Manrope headings and a bright blue accent, dark in both colour schemes.',
            'light' => [
                'page' => '#0d0d0d', 'surface' => '#141414', 'muted' => '#1c1c1c', 'line' => '#2b2b2b', 'lineStrong' => '#5c5c5c', 'bandAccent' => '#222222',
                'ink' => '#ffffff', 'body' => '#d9d9d6', 'inkMuted' => '#a3a39f', 'accent' => '#6f9bff',
            ],
            'dark' => [
                'page' => '#050505', 'surface' => '#0d0d0d', 'muted' => '#161616', 'line' => '#262626', 'lineStrong' => '#575757', 'bandAccent' => '#1a1a1a',
                'ink' => '#ffffff', 'body' => '#d9d9d6', 'inkMuted' => '#a3a39f', 'accent' => '#8db0ff',
            ],
            'settings' => ['display_font' => 'manrope', 'radius' => 'subtle', 'density' => 'standard', 'heading_scale' => 'expressive'],
            'brand' => ['headingFont' => 'manrope', 'bodyFont' => 'inter', 'spacing' => 'balanced', 'cardStyle' => 'bordered', 'radius' => 'sm', 'headingScale' => 'expressive', 'cardDensity' => 'spacious'],
        ],
        'supper' => [
            'name' => 'Supper',
            'description' => 'Warm charcoal, candlelight amber and high-contrast Playfair headings, dark in both colour schemes.',
            'light' => [
                'page' => '#171310', 'surface' => '#1f1a16', 'muted' => '#28221d', 'line' => '#3b322b', 'lineStrong' => '#6e6156', 'bandAccent' => '#2e2620',
                'ink' => '#f5eee3', 'body' => '#e3d8c8', 'inkMuted' => '#b5a795', 'accent' => '#d99a45',
            ],
            'dark' => [
                'page' => '#0f0c0a', 'surface' => '#171310', 'muted' => '#1f1a16', 'line' => '#322a24', 'lineStrong' => '#64574c', 'bandAccent' => '#251f1a',
                'ink' => '#f5eee3', 'body' => '#e3d8c8', 'inkMuted' => '#b5a795', 'accent' => '#e3ac5f',
            ],
            'settings' => ['display_font' => 'playfair', 'radius' => 'subtle', 'density' => 'comfortable', 'heading_scale' => 'expressive'],
            'brand' => ['headingFont' => 'playfair', 'bodyFont' => 'inter', 'spacing' => 'airy', 'cardStyle' => 'flat', 'radius' => 'sm', 'headingScale' => 'expressive', 'cardDensity' => 'spacious'],
        ],
    ];

    /**
     * Foundation setting for each scheme colour; the dark setting adds a `dark_` prefix.
     *
     * @var array<string, list<string>>
     */
    private const array SCHEME_SETTINGS = [
        'page' => ['page_background_color', 'header_background_color', 'band_background_color'],
        'surface' => ['surface_background_color', 'card_background_color'],
        'muted' => ['muted_background_color', 'band_alternate_background_color'],
        'line' => ['border_color', 'band_border_color', 'image_border_color'],
        'lineStrong' => ['border_strong_color'],
        'bandAccent' => ['band_accent_background_color'],
        'ink' => ['heading_text_color'],
        'body' => ['body_text_color'],
        'inkMuted' => ['muted_text_color'],
        'accent' => ['accent_color', 'primary_action_color'],
    ];

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::LOOKS);
    }

    /** @return list<ThemePresetData> */
    public static function presets(): array
    {
        $presets = [];

        foreach (self::LOOKS as $key => $look) {
            $light = $look['light'];

            $presets[] = new ThemePresetData(
                key: $key,
                name: $look['name'],
                description: $look['description'],
                previewImage: self::PREVIEW_IMAGE,
                values: [
                    'primaryColor' => $light['ink'],
                    'accentColor' => $light['accent'],
                    'neutralColor' => $light['inkMuted'],
                    'surfaceColor' => $light['page'],
                    'foregroundColor' => $light['ink'],
                    'layoutPresentation' => 'structured',
                    'motionIntensity' => 'subtle',
                    'mediaTreatment' => 'natural',
                    ...$look['brand'],
                ],
            );
        }

        return $presets;
    }

    /**
     * The Foundation settings a look sets, keyed by setting name. Empty for an unknown key.
     *
     * @return array<string, string>
     */
    public static function settingsFor(?string $presetKey): array
    {
        if ($presetKey === self::DEFAULT_KEY) {
            return self::settingsFrom(self::DEFAULT_LOOK['settings'], self::DEFAULT_LOOK['light'], self::DEFAULT_LOOK['dark']);
        }

        $look = self::LOOKS[$presetKey ?? ''] ?? null;

        return $look === null ? [] : self::settingsFrom($look['settings'], $look['light'], $look['dark']);
    }

    /**
     * @param  array<string, string>  $settings
     * @param  array<string, string>  $light
     * @param  array<string, string>  $dark
     * @return array<string, string>
     */
    private static function settingsFrom(array $settings, array $light, array $dark): array
    {
        foreach (self::SCHEME_SETTINGS as $colour => $properties) {
            foreach ($properties as $property) {
                $settings[$property] = strtolower($light[$colour]);
                $settings['dark_' . $property] = strtolower($dark[$colour]);
            }
        }

        return $settings;
    }
}
