<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Settings;

use Capell\Core\Contracts\SettingsContract;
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
            'h1' => 'clamp(2.5rem, 6vw, 4.5rem)',
            'h2' => 'clamp(1.75rem, 3.5vw, 2.5rem)',
            'h3' => '1.25rem',
            'lineHeight' => '1.05',
            'statement' => 'clamp(1.25rem, 2vw, 1.5rem)',
        ],
        'balanced' => [
            'h1' => 'clamp(3rem, 8vw, 6rem)',
            'h2' => 'clamp(2rem, 4.5vw, 3.25rem)',
            'h3' => '1.375rem',
            'lineHeight' => '1.0',
            'statement' => 'clamp(1.375rem, 2.4vw, 1.75rem)',
        ],
        'expressive' => [
            'h1' => 'clamp(3.5rem, 10vw, 8rem)',
            'h2' => 'clamp(2.25rem, 5.5vw, 4rem)',
            'h3' => '1.5rem',
            'lineHeight' => '0.95',
            'statement' => 'clamp(1.5rem, 2.8vw, 2.25rem)',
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
    public const string DEFAULT_HEADING_TRACKING = '-0.035em';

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

    public string $page_background_color = '#f5f7f4';

    public string $surface_background_color = '#fcfffb';

    public string $muted_background_color = '#edf2ee';

    public string $header_background_color = '#fcfffb';

    public string $border_color = '#cfd9d3';

    public string $border_strong_color = '#aebdb5';

    public string $card_background_color = '#fcfffb';

    public string $primary_action_color = '#087765';

    public string $band_background_color = '#f5f7f4';

    public string $band_alternate_background_color = '#edf2ee';

    public string $band_accent_background_color = '#e0f2ec';

    public string $band_border_color = '#cfd9d3';

    public string $image_border_color = '#cfd9d3';

    public string $dark_page_background_color = '#0b1716';

    public string $dark_surface_background_color = '#101d1a';

    public string $dark_muted_background_color = '#172621';

    public string $dark_header_background_color = '#0b1716';

    public string $dark_border_color = '#31423c';

    public string $dark_border_strong_color = '#52615b';

    public string $dark_card_background_color = '#101d1a';

    public string $dark_primary_action_color = '#79d7c2';

    public string $dark_band_background_color = '#0b1716';

    public string $dark_band_alternate_background_color = '#101d1a';

    public string $dark_band_accent_background_color = '#17352e';

    public string $dark_band_border_color = '#31423c';

    public string $dark_image_border_color = '#31423c';

    public string $image_radius = '0.5rem';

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
