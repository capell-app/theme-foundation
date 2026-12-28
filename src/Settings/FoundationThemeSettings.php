<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Settings;

use Capell\Core\Contracts\SettingsContract;
use Capell\Core\ThemeStudio\Typography\ThemeFontCatalogue;
use Capell\FoundationTheme\Filament\Settings\FoundationThemeSettingsSchema;
use Capell\LayoutBuilder\Enums\ResponsiveLayoutPattern;
use Spatie\LaravelSettings\Settings;

class FoundationThemeSettings extends Settings implements SettingsContract
{
    public const array RESPONSIVE_REPEATABLE_LAYOUT_OPTIONS = [
        ResponsiveLayoutPattern::Grid->value,
        ResponsiveLayoutPattern::Carousel->value,
        ResponsiveLayoutPattern::DesktopGridMobileCarousel->value,
    ];

    public const array SECTION_SPACING_OPTIONS = [
        'comfortable' => 'clamp(2.75rem, 5vw, 4.75rem)',
        'relaxed' => 'clamp(3.5rem, 6vw, 6rem)',
        'spacious' => 'clamp(4.5rem, 7vw, 7.25rem)',
    ];

    public const array WIDGET_GAP_OPTIONS = [
        'compact' => 'clamp(1rem, 2vw, 1.5rem)',
        'balanced' => 'clamp(1.25rem, 2.5vw, 2rem)',
        'airy' => 'clamp(1.75rem, 3vw, 2.75rem)',
    ];

    public const array HEADING_SCALE_OPTIONS = [
        'compact' => [
            'h1' => 'clamp(2.25rem, 4.5vw, 3.25rem)',
            'h2' => 'clamp(1.625rem, 2.6vw, 2rem)',
            'h3' => '1.1875rem',
            'lineHeight' => '1.1',
            'statement' => 'clamp(1.125rem, 1.6vw, 1.25rem)',
        ],
        'balanced' => [
            'h1' => 'clamp(2.5rem, 5.5vw, 4rem)',
            'h2' => 'clamp(1.75rem, 3vw, 2.375rem)',
            'h3' => '1.3125rem',
            'lineHeight' => '1.06',
            'statement' => 'clamp(1.1875rem, 1.8vw, 1.375rem)',
        ],
        'expressive' => [
            'h1' => 'clamp(3rem, 7.5vw, 5.75rem)',
            'h2' => 'clamp(2rem, 4.2vw, 3.25rem)',
            'h3' => '1.5rem',
            'lineHeight' => '1',
            'statement' => 'clamp(1.3125rem, 2.2vw, 1.75rem)',
        ],
    ];

    /**
     * Named type pairings. Choosing one sets the heading and body faces (catalogue keys), the heading scale it was
     * designed for and its display tracking. Null keeps the brand profile's own fonts and the default tracking.
     *
     * @var array<string, array{heading: string, body: string, scale: string, tracking: string}>
     */
    public const array TYPE_PAIRING_OPTIONS = [
        'plain' => ['heading' => 'inter', 'body' => 'inter', 'scale' => 'balanced', 'tracking' => '-0.03em'],
        'grotesk' => ['heading' => 'archivo', 'body' => 'inter', 'scale' => 'expressive', 'tracking' => '-0.04em'],
        'editorial' => ['heading' => 'fraunces', 'body' => 'source-serif', 'scale' => 'expressive', 'tracking' => '-0.02em'],
        'journal' => ['heading' => 'newsreader', 'body' => 'newsreader', 'scale' => 'balanced', 'tracking' => '-0.015em'],
        'technical' => ['heading' => 'space-grotesk', 'body' => 'ibm-plex-sans', 'scale' => 'compact', 'tracking' => '-0.025em'],
        'humanist' => ['heading' => 'manrope', 'body' => 'source-sans', 'scale' => 'balanced', 'tracking' => '-0.035em'],
    ];

    /** Display tracking when no pairing is chosen: the value the Foundation headings used before pairings existed. */
    public const string DEFAULT_HEADING_TRACKING = '-0.03em';

    /** The display face Foundation uses when neither the display font setting nor a type pairing names one. */
    public const string DEFAULT_DISPLAY_FONT = 'schibsted-grotesk';

    /**
     * Display faces a site can choose for headings. Each key maps to a CSS font stack whose first family is
     * self-hosted by Foundation's font bundle, so choosing one never adds a third-party request.
     *
     * @var array<string, string>
     */
    public const array DISPLAY_FONT_OPTIONS = [
        'schibsted-grotesk' => "'Schibsted Grotesk', 'Inter', system-ui, sans-serif",
        'inter' => "'Inter', system-ui, sans-serif",
        'manrope' => "'Manrope', 'Inter', system-ui, sans-serif",
        'archivo' => "'Archivo', 'Inter', system-ui, sans-serif",
        'space-grotesk' => "'Space Grotesk', 'Inter', system-ui, sans-serif",
        'ibm-plex-sans' => "'IBM Plex Sans', 'Inter', system-ui, sans-serif",
        'fraunces' => "'Fraunces', Georgia, serif",
        'newsreader' => "'Newsreader', Georgia, serif",
        'source-serif' => "'Source Serif 4', Georgia, serif",
        'sora' => "'Sora', 'Inter', system-ui, sans-serif",
        'playfair' => "'Playfair Display', Georgia, serif",
        'ibm-plex-mono' => "'IBM Plex Mono', ui-monospace, monospace",
        'jetbrains-mono' => "'JetBrains Mono', ui-monospace, monospace",
        'system' => 'system-ui, -apple-system, sans-serif',
    ];

    /**
     * Width of a line of reading text, in characters. Blocks that set long text stop at this width.
     *
     * @var array<string, string>
     */
    public const array MEASURE_OPTIONS = [
        'narrow' => '60ch',
        'standard' => '68ch',
        'wide' => '80ch',
    ];

    /**
     * Elevation for cards and panels in the light scheme. The dark scheme never draws a shadow. Soft is the shadow
     * Foundation has always used.
     *
     * @var array<string, string>
     */
    public const array SHADOW_OPTIONS = [
        'none' => 'none',
        'soft' => '0 1px 2px rgb(28 25 23 / 5%), 0 1px 1px rgb(28 25 23 / 3%)',
        'crisp' => '0 2px 0 rgb(28 25 23 / 14%)',
    ];

    /**
     * Letter spacing for headings. Choosing none lets a type pairing, then the default, decide.
     *
     * @var array<string, string>
     */
    public const array HEADING_TRACKING_OPTIONS = [
        'tight' => '-0.03em',
        'snug' => '-0.015em',
        'normal' => '0em',
        'loose' => '0.02em',
    ];

    /**
     * Corner radius for controls, cards and panels. Large surfaces use one and a half times the value.
     *
     * @var array<string, string>
     */
    public const array RADIUS_OPTIONS = [
        'none' => '0rem',
        'subtle' => '0.375rem',
        'soft' => '0.625rem',
        'round' => '1rem',
    ];

    /**
     * Density scales the height of buttons and form controls.
     *
     * @var array<string, string>
     */
    public const array DENSITY_OPTIONS = [
        'compact' => '0.85',
        'standard' => '1',
        'comfortable' => '1.15',
    ];

    /**
     * Wave 2.3 motion-tier mapping (programme §0.6): each `motionIntensity`
     * Theme Studio value resolves to a coherent set of CSS custom-property
     * values consumed by `tokens.blade.php`. "none" keeps a static, composed
     * feel (depth/scale variance) rather than simply disabling transitions;
     * `prefers-reduced-motion: reduce` overrides every tier back to "none"
     * regardless of the configured token.
     *
     * @var array<string, array{duration: string, ease: string, stagger: string, distance: string}>
     */
    public const array MOTION_INTENSITY_OPTIONS = [
        'none' => [
            'duration' => '0.001ms',
            'ease' => 'linear',
            'stagger' => '0ms',
            'distance' => '0px',
        ],
        'minimal' => [
            'duration' => '350ms',
            'ease' => 'ease-out',
            'stagger' => '40ms',
            'distance' => '0px',
        ],
        'subtle' => [
            'duration' => '500ms',
            'ease' => 'cubic-bezier(0.22, 1, 0.36, 1)',
            'stagger' => '60ms',
            'distance' => '20px',
        ],
        'energetic' => [
            'duration' => '320ms',
            'ease' => 'cubic-bezier(0.34, 1.56, 0.64, 1)',
            'stagger' => '80ms',
            'distance' => '45px',
        ],
    ];

    public bool $enable_lazy_loading = true;

    /** Text colours stay empty to derive from the brand colour (light) or the theme's dark palette. */
    public ?string $body_text_color = null;

    public ?string $heading_text_color = null;

    public ?string $muted_text_color = null;

    public ?string $dark_body_text_color = null;

    public ?string $dark_heading_text_color = null;

    public ?string $dark_muted_text_color = null;

    /** Draws the footer's corner glow and top accent line; off by default. */
    public bool $footer_shadow = false;

    /** Retained for older settings rows; installed builds supply resource variants. */
    public bool $minify_assets = true;

    public string $page_background_color = '#fafaf9';

    public string $surface_background_color = '#ffffff';

    public string $muted_background_color = '#f5f5f4';

    public string $header_background_color = '#fafaf9';

    public string $border_color = '#e7e5e4';

    public string $border_strong_color = '#a8a29e';

    public string $card_background_color = '#ffffff';

    public string $primary_action_color = '#1c1917';

    public string $band_background_color = '#fafaf9';

    public string $band_alternate_background_color = '#f5f5f4';

    public string $band_accent_background_color = '#f0efed';

    public string $band_border_color = '#e7e5e4';

    public string $image_border_color = '#e7e5e4';

    public string $dark_page_background_color = '#141312';

    public string $dark_surface_background_color = '#1c1a19';

    public string $dark_muted_background_color = '#232120';

    public string $dark_header_background_color = '#141312';

    public string $dark_border_color = '#2e2b29';

    public string $dark_border_strong_color = '#57534e';

    public string $dark_card_background_color = '#1c1a19';

    public string $dark_primary_action_color = '#f5f5f4';

    public string $dark_band_background_color = '#141312';

    public string $dark_band_alternate_background_color = '#1c1a19';

    public string $dark_band_accent_background_color = '#232120';

    public string $dark_band_border_color = '#2e2b29';

    public string $dark_image_border_color = '#2e2b29';

    public string $image_radius = '0.5rem';

    /** One colour for buttons, links, focus and highlights in light mode. Null keeps the palette's own colours. */
    public ?string $accent_color = null;

    /** The dark-mode accent. Null lifts the light accent so it stays readable on dark surfaces. */
    public ?string $dark_accent_color = null;

    /** Heading face key from DISPLAY_FONT_OPTIONS. Null lets a type pairing, then the brand profile, decide. */
    public ?string $display_font = self::DEFAULT_DISPLAY_FONT;

    public string $radius = 'soft';

    public string $density = 'comfortable';

    /** Body face key from ThemeFontCatalogue (see bodyFontOptions). Null lets a type pairing, then the brand profile, decide. */
    public ?string $body_font = null;

    public string $measure = 'standard';

    /** Shadow key from SHADOW_OPTIONS. Null follows the card style: soft, or none for the hairline card style. */
    public ?string $shadow = null;

    /** Heading tracking key from HEADING_TRACKING_OPTIONS. Null lets a type pairing, then the default, decide. */
    public ?string $heading_tracking = null;

    public string $section_spacing = 'relaxed';

    public string $widget_gap = 'balanced';

    public string $heading_scale = 'balanced';

    public ?string $type_pairing = null;

    public string $motion_intensity = 'subtle';

    public string $responsive_repeatable_layout = ResponsiveLayoutPattern::DesktopGridMobileCarousel->value;

    public static function group(): string
    {
        return 'theme_foundation';
    }

    public static function schema(): string
    {
        return FoundationThemeSettingsSchema::class;
    }

    public static function sectionSpacingCssValueFor(?string $sectionSpacing): string
    {
        return self::SECTION_SPACING_OPTIONS[$sectionSpacing ?? 'relaxed']
            ?? self::SECTION_SPACING_OPTIONS['relaxed'];
    }

    public static function widgetGapCssValueFor(?string $widgetGap): string
    {
        return self::WIDGET_GAP_OPTIONS[$widgetGap ?? 'balanced']
            ?? self::WIDGET_GAP_OPTIONS['balanced'];
    }

    /**
     * @return array{h1: string, h2: string, h3: string, lineHeight: string, statement: string}
     */
    public static function headingScaleCssValuesFor(?string $headingScale): array
    {
        return self::HEADING_SCALE_OPTIONS[$headingScale ?? 'balanced']
            ?? self::HEADING_SCALE_OPTIONS['balanced'];
    }

    /**
     * @return array{heading: string, body: string, scale: string, tracking: string}|null
     */
    public static function typePairingFor(?string $typePairing): ?array
    {
        return $typePairing === null ? null : (self::TYPE_PAIRING_OPTIONS[$typePairing] ?? null);
    }

    public static function responsiveRepeatableLayoutKeyFor(?string $responsiveRepeatableLayout): string
    {
        return in_array($responsiveRepeatableLayout, self::RESPONSIVE_REPEATABLE_LAYOUT_OPTIONS, true)
            ? $responsiveRepeatableLayout
            : ResponsiveLayoutPattern::DesktopGridMobileCarousel->value;
    }

    /**
     * @return array{duration: string, ease: string, stagger: string, distance: string}
     */
    public static function motionIntensityCssValuesFor(?string $motionIntensity): array
    {
        return self::MOTION_INTENSITY_OPTIONS[$motionIntensity ?? 'subtle']
            ?? self::MOTION_INTENSITY_OPTIONS['subtle'];
    }

    public static function radiusCssValueFor(?string $radius): string
    {
        return self::RADIUS_OPTIONS[$radius ?? 'soft'] ?? self::RADIUS_OPTIONS['soft'];
    }

    public static function densityCssValueFor(?string $density): string
    {
        return self::DENSITY_OPTIONS[$density ?? 'comfortable'] ?? self::DENSITY_OPTIONS['comfortable'];
    }

    /**
     * The heading font stack for a chosen display font. Null (no choice, or an unknown key) leaves headings to the
     * type pairing, then the brand profile.
     */
    public static function displayFontStackFor(?string $displayFont): ?string
    {
        return $displayFont === null ? null : (self::DISPLAY_FONT_OPTIONS[$displayFont] ?? null);
    }

    /**
     * The font file behind a heading font stack, for the browser to fetch before the page is drawn. Null for the system
     * font and for a stack that is not one of Foundation's.
     */
    public static function displayFontFileFor(?string $stack): ?string
    {
        $font = array_search($stack, self::DISPLAY_FONT_OPTIONS, true);

        return match ($font) {
            false => null,
            // The only face here that Core's font list does not have.
            self::DEFAULT_DISPLAY_FONT => '/vendor/capell-theme-foundation/fonts/SchibstedGrotesk-Variable.woff2',
            default => ThemeFontCatalogue::preloadPath($font),
        };
    }

    /**
     * The faces a site can choose for body text, keyed by font catalogue key: every catalogue face that ships with
     * Foundation's font bundle or is the system font, except the mono faces, which are for code.
     *
     * @return array<string, string>
     */
    public static function bodyFontOptions(): array
    {
        $options = [];

        foreach (ThemeFontCatalogue::all() as $key => $entry) {
            if ($entry['role'] === 'mono' || ($entry['file'] === null && $entry['role'] !== 'system')) {
                continue;
            }

            $options[$key] = $entry['family'];
        }

        return $options;
    }

    /** The body font stack for a chosen face. Null (no choice, or a key bodyFontOptions does not offer) leaves body text to the type pairing, then the brand profile. */
    public static function bodyFontStackFor(?string $bodyFont): ?string
    {
        return $bodyFont !== null && array_key_exists($bodyFont, self::bodyFontOptions()) ? ThemeFontCatalogue::stack($bodyFont) : null;
    }

    public static function measureCssValueFor(?string $measure): string
    {
        return self::MEASURE_OPTIONS[$measure ?? 'standard'] ?? self::MEASURE_OPTIONS['standard'];
    }

    public static function shadowCssValueFor(?string $shadow): string
    {
        return self::SHADOW_OPTIONS[$shadow ?? 'soft'] ?? self::SHADOW_OPTIONS['soft'];
    }

    /** The chosen tracking, or null when none is chosen (or the key is unknown) so a type pairing can decide. */
    public static function headingTrackingCssValueFor(?string $headingTracking): ?string
    {
        return $headingTracking === null ? null : (self::HEADING_TRACKING_OPTIONS[$headingTracking] ?? null);
    }

    public function bodyFontStack(): ?string
    {
        return self::bodyFontStackFor($this->body_font);
    }

    public function measureCssValue(): string
    {
        return self::measureCssValueFor($this->measure);
    }

    /** True when a shadow is chosen, so the card style no longer decides it. */
    public function shadowChosen(): bool
    {
        return $this->shadow !== null && isset(self::SHADOW_OPTIONS[$this->shadow]);
    }

    public function shadowCssValue(): string
    {
        return self::shadowCssValueFor($this->shadow);
    }

    public function headingTrackingCssValue(): ?string
    {
        return self::headingTrackingCssValueFor($this->heading_tracking);
    }

    public function radiusCssValue(): string
    {
        return self::radiusCssValueFor($this->radius);
    }

    public function densityCssValue(): string
    {
        return self::densityCssValueFor($this->density);
    }

    public function displayFontStack(): ?string
    {
        return self::displayFontStackFor($this->display_font);
    }

    /**
     * @return array{heading: string, body: string, scale: string, tracking: string}|null
     */
    public function typePairing(): ?array
    {
        return self::typePairingFor($this->type_pairing);
    }

    public function sectionSpacingCssValue(): string
    {
        return self::sectionSpacingCssValueFor($this->section_spacing);
    }

    public function widgetGapCssValue(): string
    {
        return self::widgetGapCssValueFor($this->widget_gap);
    }

    /**
     * @return array{h1: string, h2: string, h3: string, lineHeight: string, statement: string}
     */
    public function headingScaleCssValues(): array
    {
        return self::headingScaleCssValuesFor($this->heading_scale);
    }

    /**
     * @return array{duration: string, ease: string, stagger: string, distance: string}
     */
    public function motionIntensityCssValues(): array
    {
        return self::motionIntensityCssValuesFor($this->motion_intensity);
    }

    public function motionIntensityKey(): string
    {
        return array_key_exists($this->motion_intensity, self::MOTION_INTENSITY_OPTIONS)
            ? $this->motion_intensity
            : 'subtle';
    }

    public function responsiveRepeatableLayoutKey(): string
    {
        return self::responsiveRepeatableLayoutKeyFor($this->responsive_repeatable_layout);
    }
}
