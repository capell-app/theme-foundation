<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Data;

final readonly class FoundationThemeTokensData
{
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
    ) {}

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
}
