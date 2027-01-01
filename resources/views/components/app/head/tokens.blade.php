<?php

use Capell\FoundationTheme\Actions\ResolveFoundationThemeTokensAction;
use Capell\FoundationTheme\Data\FoundationThemeTokensData;
use Capell\FoundationTheme\Settings\FoundationThemeSettings;
use Capell\Frontend\Facades\Frontend;

// The visual editor passes the tokens of colours that are not saved yet.
$preparedTokens = $tokens ?? Frontend::getFrontendData('foundation.theme.tokens');
$tokens = $preparedTokens instanceof FoundationThemeTokensData
    ? $preparedTokens
    : ResolveFoundationThemeTokensAction::run();

// prefers-reduced-motion always wins: force the "none" tier's static
// composition regardless of the theme's configured motionIntensity token.
$noneMotionTokens = FoundationThemeSettings::MOTION_INTENSITY_OPTIONS['none'];

$headingFontFile = FoundationThemeSettings::displayFontFileFor($tokens->displayFontStack);

// Only there when links need another shade of our accent. Another theme's page never gets it: it has an accent of its own.
$linkIsDarker = $tokens->accentColor !== null && $tokens->lightLink() !== $tokens->accentColor;

?>

@if ($headingFontFile !== null)
    <link
        rel="preload"
        as="font"
        type="font/woff2"
        crossorigin
        href="{{ $headingFontFile }}"
    />
@endif

<style>
    :root {
        @foreach ($tokens->paletteColors as $paletteColor)
        --color-{{ $paletteColor['name'] }}: {{ $paletteColor['value'] }};
        @endforeach
        --color-brand: {{ $tokens->brandColor }};
        --color-link: {{ $tokens->linkOnPage($tokens->lightLink()) }};
        --color-link-active: {{ $tokens->linkOnPage($tokens->accentColor === null ? $tokens->linkColorActive : $tokens->lightLink()) }};
        @if ($linkIsDarker)
        --foundation-link: {{ $tokens->lightLink() }};
        @endif
        --color-divider: {{ $tokens->dividerColor }};
        --foundation-page-bg: {{ $tokens->pageBackground }};
        @if ($tokens->hasChosenPageBackground())
        /* A page colour that somebody chose outranks the ground of the theme. */
        --site-light-page: {{ $tokens->pageBackground }};
        @endif
        --foundation-body-fg: {{ $tokens->bodyTextColor ?? '#44403c' }};
        --foundation-surface-bg: {{ $tokens->surfaceBackground }};
        --foundation-muted-bg: {{ $tokens->mutedBackground }};
        --foundation-section-bg: {{ $tokens->surfaceBackground }};
        --foundation-section-muted-bg: {{ $tokens->mutedBackground }};
        --foundation-heading-fg: {{ $tokens->headingTextColor ?? '#1c1917' }};
        --foundation-muted-fg: {{ $tokens->mutedTextColor ?? '#6b6560' }};
        --foundation-inverse-bg: {{ $tokens->inverseBackground }};
        --foundation-focus-ring: {{ $tokens->lightAccent() }};
        --foundation-header-bg: {{ $tokens->headerBackground }};
        --foundation-border: {{ $tokens->borderColor }};
        --foundation-border-strong: {{ $tokens->borderStrongColor }};
        /* Form control boundary: 65% of the way from the card to the body colour, which
           keeps 3:1 against the card in both schemes. */
        --foundation-control-border: color-mix(in srgb, var(--foundation-body-fg) 65%, var(--foundation-card-bg));
        --foundation-card-bg: {{ $tokens->cardBackground }};
        --foundation-primary-action: {{ $tokens->lightAccent() }};
        --foundation-primary-action-fg: {{ FoundationThemeTokensData::readableForeground($tokens->lightAccent()) }};
        --foundation-accent: {{ $tokens->lightAccent() }};
        --foundation-accent-soft: color-mix(in srgb, var(--foundation-accent) 9%, var(--foundation-page-bg));
        --foundation-band-bg: {{ $tokens->bandBackground }};
        --foundation-band-alt-bg: {{ $tokens->bandAlternateBackground }};
        --foundation-band-accent-bg: {{ $tokens->bandAccentBackground }};
        --foundation-band-accent-fg: {{ FoundationThemeTokensData::readableForeground($tokens->bandAccentBackground) }};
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
        --foundation-radius: {{ $tokens->radius }};
        --foundation-radius-lg: calc({{ $tokens->radius }} * 1.6);
        --foundation-density: {{ $tokens->density }};

        /* Public token contract for blocks and presets. Aliases resolve on :root, so .dark:root overrides carry through. */
        --capell-surface: var(--foundation-surface-bg);
        --capell-surface-muted: var(--foundation-muted-bg);
        --capell-line: var(--foundation-border);
        --capell-ink: var(--foundation-heading-fg);
        --capell-ink-muted: var(--foundation-muted-fg);
        --capell-accent: var(--foundation-primary-action);
        --capell-accent-ink: var(--foundation-primary-action-fg);
        --capell-radius: var(--foundation-radius);
        --capell-font-display: var(--theme-heading-font);
        --capell-density: var(--foundation-density);
        --capell-font-body: var(--theme-body-font);
        --capell-measure: {{ $tokens->measure }};
        --capell-shadow: {{ $tokens->shadow }};
        @if ($tokens->shadowChosen)
        --foundation-shadow-chosen: {{ $tokens->shadow }};
        @endif
        --capell-heading-tracking: var(--foundation-heading-tracking);
        --foundation-motion-duration: {{ $tokens->motionDuration }};
        --foundation-motion-ease: {{ $tokens->motionEase }};
        --foundation-motion-stagger: {{ $tokens->motionStagger }};
        --foundation-motion-distance: {{ $tokens->motionDistance }};
        @if ($tokens->presetLook || $tokens->accentColor !== null)

        /* The big opening of a page takes these when nobody chose colours for it. */
        --site-opening-paper: var(--foundation-page-bg);
        --site-opening-accent: var(--foundation-primary-action);
        --site-opening-ink: var(--foundation-heading-fg);
        @endif
    }

    @if ($tokens->headingFontStack !== null && $tokens->bodyFontStack !== null)
    /* A chosen type pairing outranks the brand profile's fonts, whichever stylesheet the head emits first. */
    :root:root {
        --theme-heading-font: {!! $tokens->headingFontStack !!};
        --theme-body-font: {!! $tokens->bodyFontStack !!};
    }
    @endif

    @if ($tokens->displayFontStack !== null)
    /* The display font setting (or Foundation's default face) sets every heading, after any pairing. */
    :root:root:root {
        --theme-heading-font: {!! $tokens->displayFontStack !!};
    }
    @endif

    @if ($tokens->bodyFontChoiceStack !== null)
    /* The body font setting sets the body face after any pairing. */
    :root:root:root {
        --theme-body-font: {!! $tokens->bodyFontChoiceStack !!};
    }

    /* The page body asks for the application's own sans face, so a chosen body face has to be named here. */
    body.site-app-body {
        font-family: var(--theme-body-font);
    }
    @endif

    /* Light text colours, chosen or default, also reach content typography, which reads RGB channels. */
    :root:root:not(.dark) {
        --color-base: {{ FoundationThemeTokensData::rgbChannels($tokens->bodyTextColor ?? '#44403c') }};
        --color-heading: {{ FoundationThemeTokensData::rgbChannels($tokens->headingTextColor ?? '#1c1917') }};
        --color-muted: {{ FoundationThemeTokensData::rgbChannels($tokens->mutedTextColor ?? '#6b6560') }};
    }

    .dark:root {
        /* Content typography consumes RGB channels, including outside the default theme wrapper. */
        --color-heading: {{ FoundationThemeTokensData::rgbChannels($tokens->darkHeadingTextColor) ?? '245 245 244' }};
        --color-base: {{ FoundationThemeTokensData::rgbChannels($tokens->darkBodyTextColor) ?? '214 211 209' }};
        --color-muted: {{ FoundationThemeTokensData::rgbChannels($tokens->darkMutedTextColor) ?? '168 162 158' }};
        --foundation-page-bg: {{ $tokens->darkPageBackground }};
        @if ($tokens->hasChosenDarkPageBackground())
        /* A dark page colour that somebody chose outranks the dark ground of the theme. */
        --site-dark-page: {{ $tokens->darkPageBackground }};
        @endif
        --foundation-body-fg: rgb(var(--color-base));
        --foundation-surface-bg: {{ $tokens->darkSurfaceBackground }};
        --foundation-muted-bg: {{ $tokens->darkMutedBackground }};
        --foundation-section-bg: {{ $tokens->darkSurfaceBackground }};
        --foundation-section-muted-bg: {{ $tokens->darkMutedBackground }};
        --foundation-heading-fg: rgb(var(--color-heading));
        --foundation-muted-fg: rgb(var(--color-muted));
        --foundation-inverse-bg: {{ $tokens->darkMutedBackground }};
        --foundation-focus-ring: {{ $tokens->darkAccent() }};
        --foundation-header-bg: {{ $tokens->darkHeaderBackground }};
        --foundation-border: {{ $tokens->darkBorderColor }};
        --foundation-border-strong: {{ $tokens->darkBorderStrongColor }};
        --foundation-card-bg: {{ $tokens->darkCardBackground }};
        --foundation-primary-action: {{ $tokens->darkAccent() }};
        --foundation-primary-action-fg: {{ FoundationThemeTokensData::readableForeground($tokens->darkAccent()) }};
        --foundation-accent: {{ $tokens->darkAccent() }};
        --color-link: {{ $tokens->darkAccent() }};
        @if ($linkIsDarker)
        --foundation-link: {{ $tokens->darkAccent() }};
        @endif
        --color-link-active: {{ $tokens->darkAccent() }};
        --foundation-band-bg: {{ $tokens->darkBandBackground }};
        --foundation-band-alt-bg: {{ $tokens->darkBandAlternateBackground }};
        --foundation-band-accent-bg: {{ $tokens->darkBandAccentBackground }};
        --foundation-band-accent-fg: {{ FoundationThemeTokensData::readableForeground($tokens->darkBandAccentBackground) }};
        --foundation-band-border: {{ $tokens->darkBandBorder }};
        --foundation-image-border: {{ $tokens->darkImageBorder }};
        /* Elevation reads poorly on dark surfaces. */
        --capell-shadow: none;
        --foundation-shadow-chosen: none;
    }
    @media (prefers-reduced-motion: reduce) {
        :root {
            --foundation-motion-duration: {{ $noneMotionTokens['duration'] }};
            --foundation-motion-ease: {{ $noneMotionTokens['ease'] }};
            --foundation-motion-stagger: {{ $noneMotionTokens['stagger'] }};
            --foundation-motion-distance: {{ $noneMotionTokens['distance'] }};
        }
    }
    @if ($tokens->presetLook)

    /* A preset look sets the page colour for both schemes, so the page shell follows it. Unlayered, so it wins over the shell's utilities. */
    body.site-app-body .foundation-page-shell {
        background-color: var(--foundation-page-bg);
    }
    @endif

    @if ($tokens->hasDarkPage())

    /* The page and the menu on phones start with dark words on white. On a dark page they follow its colours. */
    :root:not(.dark) body.site-app-body {
        color: var(--foundation-body-fg);
    }
    @media (width < 80rem) {
        :root:not(.dark) body.site-app-body .navbar {
            background-color: var(--foundation-page-bg);
        }
    }
    @endif
</style>
