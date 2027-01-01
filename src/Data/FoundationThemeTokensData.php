<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Data;

use Capell\FoundationTheme\Actions\ResolveSafeCssColorTokenAction;

final readonly class FoundationThemeTokensData
{
    public const string PAGE_BACKGROUND = '#fafaf9';

    public const string DARK_PAGE_BACKGROUND = '#141312';

    /**
     * @param  array<int, array{name: string, value: string}>  $paletteColors
     */
    public function __construct(
        public array $paletteColors,
        public string $brandColor,
        public string $linkColor,
        public string $linkColorActive,
        public string $dividerColor,
        public string $pageBackground,
        public string $surfaceBackground,
        public string $mutedBackground,
        public string $headerBackground,
        public string $borderColor,
        public string $borderStrongColor,
        public string $cardBackground,
        public string $primaryAction,
        public string $bandBackground,
        public string $bandAlternateBackground,
        public string $bandAccentBackground,
        public string $bandBorder,
        public string $imageBorder,
        public string $darkPageBackground,
        public string $darkSurfaceBackground,
        public string $darkMutedBackground,
        public string $darkHeaderBackground,
        public string $darkBorderColor,
        public string $darkBorderStrongColor,
        public string $darkCardBackground,
        public string $darkPrimaryAction,
        public string $darkBandBackground,
        public string $darkBandAlternateBackground,
        public string $darkBandAccentBackground,
        public string $darkBandBorder,
        public string $darkImageBorder,
        public string $imageRadius,
        public string $sectionSpacing,
        public string $widgetGap,
        public string $headingSizeH1,
        public string $headingSizeH2,
        public string $headingSizeH3,
        public string $headingLineHeight,
        public string $statementSize,
        public string $headingTracking,
        public ?string $headingFontStack,
        public ?string $bodyFontStack,
        public string $motionIntensity,
        public string $motionDuration,
        public string $motionEase,
        public string $motionStagger,
        public string $motionDistance,
        public string $responsiveRepeatableLayout,
        public bool $footerShadow = false,
        public ?string $bodyTextColor = null,
        public ?string $headingTextColor = null,
        public ?string $mutedTextColor = null,
        public ?string $darkBodyTextColor = null,
        public ?string $darkHeadingTextColor = null,
        public ?string $darkMutedTextColor = null,
        public ?string $accentColor = null,
        public ?string $darkAccentColor = null,
        public ?string $displayFontStack = null,
        public string $radius = '0.625rem',
        public string $density = '1.15',
        /** Body face the editor chose, which outranks a type pairing's body face. Null leaves it to the pairing or brand profile. */
        public ?string $bodyFontChoiceStack = null,
        /** Width of a line of reading text, a CSS length in ch. */
        public string $measure = '68ch',
        /** Card elevation in the light scheme, a CSS box-shadow value. */
        public string $shadow = '0 1px 2px rgb(28 25 23 / 5%), 0 1px 1px rgb(28 25 23 / 3%)',
        /** True when a shadow is chosen in settings or a look, so the hairline card style does not drop it. */
        public bool $shadowChosen = false,
        /** True when a Foundation preset look is active, so the page shell takes the look's page colour. */
        public bool $presetLook = false,
        public string $inverseBackground = '#1c1917',
        /** True when the page belongs to another theme, which colours its own page and links. */
        public bool $anotherTheme = false,
    ) {}

    /** Text colour for a filled control: near-black or white, whichever contrasts more with the fill. */
    public static function readableForeground(string $fill): string
    {
        $luminance = self::relativeLuminance($fill);

        if ($luminance === null) {
            return '#ffffff';
        }

        $againstWhite = 1.05 / ($luminance + 0.05);
        $againstInk = ($luminance + 0.05) / (self::relativeLuminance('#1c1917') + 0.05);

        return $againstInk >= $againstWhite ? '#1c1917' : '#ffffff';
    }

    /**
     * The colour itself where it reads as text on every one of these backgrounds, else the nearest shade of it that does.
     * A colour or background in a form this cannot measure is left alone, and so is a colour no shade of which reads on all.
     */
    public static function readableText(string $color, string ...$backgrounds): string
    {
        $grounds = array_values(array_filter(array_map(self::relativeLuminance(...), $backgrounds), is_float(...)));

        if ($grounds === [] || self::rgbChannels($color) === null) {
            return $color;
        }

        // Halfway between black and white to the eye: a lighter background needs a darker colour.
        $towards = min($grounds) > 0.18 ? 0 : 255;

        foreach (range(0, 20) as $step) {
            $shade = $step === 0 ? $color : self::mix($color, $towards, $step / 20);
            $luminance = (float) self::relativeLuminance($shade);
            $contrasts = array_map(static fn (float $ground): float => (max($ground, $luminance) + 0.05) / (min($ground, $luminance) + 0.05), $grounds);

            if (min($contrasts) >= 4.5) {
                return $shade;
            }
        }

        // A dark page with white cards has no shade that reads on both, so the chosen colour stays.
        return $color;
    }

    /** Whether words of one colour can be read on the other (WCAG AA). A colour that is not a plain one counts as readable. */
    public static function canBeRead(string $words, string $background): bool
    {
        $first = self::relativeLuminance($words);
        $second = self::relativeLuminance($background);

        return $first === null || $second === null || (max($first, $second) + 0.05) / (min($first, $second) + 0.05) >= 4.5;
    }

    /** WCAG relative luminance of a #rgb, #rrggbb or rgb(r, g, b) colour, or null for any other value. */
    public static function relativeLuminance(string $hexColor): ?float
    {
        $channels = preg_match('/^rgb\(\s*(\d{1,3}),\s*(\d{1,3}),\s*(\d{1,3})\s*\)$/i', $hexColor, $rgb) === 1
            ? $rgb[1] . ' ' . $rgb[2] . ' ' . $rgb[3]
            : self::rgbChannels($hexColor);

        if ($channels === null) {
            return null;
        }

        $linear = array_map(static function (string $channel): float {
            $value = ((int) $channel) / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, explode(' ', $channels));

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }

    /** Mix a hex colour towards white by the given share (0 to 1), returning #rrggbb. */
    public static function mixWithWhite(string $hexColor, float $share): string
    {
        return self::mix($hexColor, 255, $share);
    }

    /** Space-separated RGB channels for a #rgb or #rrggbb colour, the form content typography reads. */
    public static function rgbChannels(?string $hexColor): ?string
    {
        if ($hexColor === null || preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $hexColor, $matches) !== 1) {
            return null;
        }

        $hex = strlen($matches[1]) === 3
            ? implode('', array_map(static fn (string $digit): string => $digit . $digit, str_split($matches[1])))
            : $matches[1];

        return implode(' ', array_map(static fn (string $pair): string => (string) hexdec($pair), str_split($hex, 2)));
    }

    /** Whether somebody chose the page colour. A theme with a ground of its own gives way to it, and only to it. */
    public function hasChosenPageBackground(): bool
    {
        return $this->pageBackground !== ResolveSafeCssColorTokenAction::run(self::PAGE_BACKGROUND, self::PAGE_BACKGROUND);
    }

    public function hasChosenDarkPageBackground(): bool
    {
        return $this->darkPageBackground !== ResolveSafeCssColorTokenAction::run(self::DARK_PAGE_BACKGROUND, self::DARK_PAGE_BACKGROUND);
    }

    /** Light-mode colour for buttons, focus and highlights: the chosen accent, else the palette's primary action. */
    public function lightAccent(): string
    {
        return $this->accentColor ?? $this->primaryAction;
    }

    /** Colour of links on the light page, panels and cards: the chosen accent, darkened only where it is too pale to read. */
    public function lightLink(): string
    {
        if ($this->accentColor === null || $this->anotherTheme) {
            return $this->accentColor ?? $this->linkColor;
        }

        return self::readableText($this->accentColor, $this->pageBackground, $this->surfaceBackground, $this->mutedBackground, $this->cardBackground);
    }

    /** Whether the page is too dark for the dark words that the page starts with (Tailwind's gray-800). */
    public function hasDarkPage(): bool
    {
        return ! self::canBeRead('#1f2937', $this->pageBackground);
    }

    /** A link in the accent. On a dark page where that cannot be read, it takes the lighter accent of dark mode. */
    public function linkOnPage(string $link): string
    {
        return $this->hasDarkPage() && ! self::canBeRead($link, $this->pageBackground) ? $this->darkAccent() : $link;
    }

    /** Dark-mode accent: the chosen dark accent, else the light accent lifted towards white, else the palette's. */
    public function darkAccent(): string
    {
        if ($this->darkAccentColor !== null) {
            return $this->darkAccentColor;
        }

        return $this->accentColor === null ? $this->darkPrimaryAction : self::mixWithWhite($this->accentColor, 0.45);
    }

    /** Mix a hex colour towards black (0) or white (255) by the given share, returning #rrggbb. */
    private static function mix(string $hexColor, int $towards, float $share): string
    {
        $channels = self::rgbChannels($hexColor);

        if ($channels === null) {
            return $hexColor;
        }

        return '#' . implode('', array_map(
            static fn (string $channel): string => str_pad(dechex((int) round(((int) $channel) + ($towards - (int) $channel) * $share)), 2, '0', STR_PAD_LEFT),
            explode(' ', $channels),
        ));
    }
}
