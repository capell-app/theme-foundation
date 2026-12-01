<?php

use Capell\FoundationTheme\Actions\ResolveFoundationThemeTokensAction;
use Capell\FoundationTheme\Data\FoundationThemeTokensData;
use Capell\FoundationTheme\Settings\FoundationThemeSettings;
use Capell\Frontend\Facades\Frontend;

$preparedTokens = Frontend::getFrontendData('foundation.theme.tokens');
$tokens = $preparedTokens instanceof FoundationThemeTokensData
    ? $preparedTokens
    : ResolveFoundationThemeTokensAction::run();

// prefers-reduced-motion always wins: force the "none" tier's static
// composition regardless of the theme's configured motionIntensity token.
$noneMotionTokens = FoundationThemeSettings::MOTION_INTENSITY_OPTIONS['none'];

?>

<style>
    :root {
        @foreach ($tokens->paletteColors as $paletteColor)
        --color-{{ $paletteColor['name'] }}: {{ $paletteColor['value'] }};
        @endforeach
        --color-brand: {{ $tokens->brandColor }};
        --color-link: {{ $tokens->linkColor }};
        --color-link-active: {{ $tokens->linkColorActive }};
        --color-divider: {{ $tokens->dividerColor }};
        --foundation-page-bg: {{ $tokens->pageBackground }};
        --foundation-body-fg: {{ $tokens->bodyTextColor ?? 'color-mix(in srgb, var(--color-brand) 82%, #111827)' }};
        --foundation-surface-bg: {{ $tokens->surfaceBackground }};
        --foundation-muted-bg: {{ $tokens->mutedBackground }};
        --foundation-section-bg: {{ $tokens->surfaceBackground }};
        --foundation-section-muted-bg: {{ $tokens->mutedBackground }};
        --foundation-heading-fg: {{ $tokens->headingTextColor ?? 'color-mix(in srgb, var(--color-brand) 92%, #020617)' }};
        --foundation-muted-fg: {{ $tokens->mutedTextColor ?? 'color-mix(in srgb, var(--foundation-body-fg) 68%, transparent)' }};
        --foundation-inverse-bg: color-mix(in srgb, var(--color-brand) 78%, #020617);
        --foundation-focus-ring: var(--color-link-active);
        --foundation-header-bg: {{ $tokens->headerBackground }};
        --foundation-border: {{ $tokens->borderColor }};
        --foundation-border-strong: {{ $tokens->borderStrongColor }};
        /* Form control boundary: half way from the card to the body colour, which
           keeps 3:1 against the card in both schemes. */
        --foundation-control-border: color-mix(in srgb, var(--foundation-body-fg) 50%, var(--foundation-card-bg));
        --foundation-card-bg: {{ $tokens->cardBackground }};
        --foundation-primary-action: {{ $tokens->primaryAction }};
        --foundation-band-bg: {{ $tokens->bandBackground }};
        --foundation-band-alt-bg: {{ $tokens->bandAlternateBackground }};
        --foundation-band-accent-bg: {{ $tokens->bandAccentBackground }};
        --foundation-band-border: {{ $tokens->bandBorder }};
        --foundation-image-border: {{ $tokens->imageBorder }};
        --foundation-image-radius: {{ $tokens->imageRadius }};
        --foundation-section-spacing: {{ $tokens->sectionSpacing }};
        --foundation-widget-gap: {{ $tokens->widgetGap }};
        --foundation-heading-size-h1: {{ $tokens->headingSizeH1 }};
        --foundation-heading-size-h2: {{ $tokens->headingSizeH2 }};
        --foundation-heading-size-h3: {{ $tokens->headingSizeH3 }};
        --foundation-heading-line-height: {{ $tokens->headingLineHeight }};
        --foundation-heading-tracking: {{ $tokens->headingTracking }};
        --foundation-statement-size: {{ $tokens->statementSize }};
        --foundation-radius: 0.5rem;
        --foundation-motion-duration: {{ $tokens->motionDuration }};
        --foundation-motion-ease: {{ $tokens->motionEase }};
        --foundation-motion-stagger: {{ $tokens->motionStagger }};
        --foundation-motion-distance: {{ $tokens->motionDistance }};
    }

    @if ($tokens->headingFontStack !== null && $tokens->bodyFontStack !== null)
    /* A chosen type pairing outranks the brand profile's fonts, whichever stylesheet the head emits first. */
    :root:root {
        --theme-heading-font: {!! $tokens->headingFontStack !!};
        --theme-body-font: {!! $tokens->bodyFontStack !!};
    }
    @endif

    @if ($tokens->bodyTextColor !== null || $tokens->headingTextColor !== null || $tokens->mutedTextColor !== null)
    /* Chosen light text colours also reach content typography, which reads RGB channels. */
    :root:root:not(.dark) {
        @if ($tokens->bodyTextColor !== null)
        --color-base: {{ FoundationThemeTokensData::rgbChannels($tokens->bodyTextColor) }};
        @endif
        @if ($tokens->headingTextColor !== null)
        --color-heading: {{ FoundationThemeTokensData::rgbChannels($tokens->headingTextColor) }};
        @endif
        @if ($tokens->mutedTextColor !== null)
        --color-muted: {{ FoundationThemeTokensData::rgbChannels($tokens->mutedTextColor) }};
        @endif
    }
    @endif

    .dark:root {
        /* Content typography consumes RGB channels, including outside the default theme wrapper. */
        --color-heading: {{ FoundationThemeTokensData::rgbChannels($tokens->darkHeadingTextColor) ?? '248 250 252' }};
        --color-base: {{ FoundationThemeTokensData::rgbChannels($tokens->darkBodyTextColor) ?? '248 250 252' }};
        --color-muted: {{ FoundationThemeTokensData::rgbChannels($tokens->darkMutedTextColor) ?? '203 213 225' }};
        --foundation-page-bg: {{ $tokens->darkPageBackground }};
        --foundation-body-fg: rgb(var(--color-base));
        --foundation-surface-bg: {{ $tokens->darkSurfaceBackground }};
        --foundation-muted-bg: {{ $tokens->darkMutedBackground }};
        --foundation-section-bg: {{ $tokens->darkSurfaceBackground }};
        --foundation-section-muted-bg: {{ $tokens->darkMutedBackground }};
        --foundation-heading-fg: rgb(var(--color-heading));
        --foundation-muted-fg: rgb(var(--color-muted));
        --foundation-inverse-bg: {{ $tokens->darkPageBackground }};
        --foundation-focus-ring: {{ $tokens->darkPrimaryAction }};
        --foundation-header-bg: {{ $tokens->darkHeaderBackground }};
        --foundation-border: {{ $tokens->darkBorderColor }};
        --foundation-border-strong: {{ $tokens->darkBorderStrongColor }};
        --foundation-card-bg: {{ $tokens->darkCardBackground }};
        --foundation-primary-action: {{ $tokens->darkPrimaryAction }};
        --foundation-band-bg: {{ $tokens->darkBandBackground }};
        --foundation-band-alt-bg: {{ $tokens->darkBandAlternateBackground }};
        --foundation-band-accent-bg: {{ $tokens->darkBandAccentBackground }};
        --foundation-band-border: {{ $tokens->darkBandBorder }};
        --foundation-image-border: {{ $tokens->darkImageBorder }};
    }
    @media (prefers-reduced-motion: reduce) {
        :root {
            --foundation-motion-duration: {{ $noneMotionTokens['duration'] }};
            --foundation-motion-ease: {{ $noneMotionTokens['ease'] }};
            --foundation-motion-stagger: {{ $noneMotionTokens['stagger'] }};
            --foundation-motion-distance: {{ $noneMotionTokens['distance'] }};
        }
    }
</style>
