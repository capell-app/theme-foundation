<?php

declare(strict_types=1);

use Capell\Core\Models\Theme;
use Capell\FoundationTheme\Actions\ResolveFoundationThemeTokensAction;
use Capell\FoundationTheme\Data\FoundationThemeTokensData;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\FoundationTheme\Settings\FoundationThemeSettings;
use Capell\Frontend\Facades\Frontend;
use Capell\Tests\Support\CssDeclarations;
use Illuminate\Support\Facades\Blade;

const FOUNDATION_PUBLIC_TOKENS = [
    '--capell-surface', '--capell-surface-muted', '--capell-line', '--capell-ink', '--capell-ink-muted',
    '--capell-accent', '--capell-accent-ink', '--capell-radius', '--capell-font-display', '--capell-density',
    '--capell-font-body', '--capell-measure', '--capell-shadow', '--capell-heading-tracking',
];

const FOUNDATION_LOOK_PRESETS = [
    'newsprint' => 'Newsprint',
    'zine' => 'Zine',
    'gallery' => 'Gallery',
    'terminal' => 'Terminal',
    'edition' => 'Edition',
    'night-stage' => 'Night stage',
    'studio' => 'Studio',
    'supper' => 'Supper',
];

/**
 * Renders the head tokens for resolved tokens and returns every custom property as the browser would compute it on
 * the root element in the given scheme, with var() references followed.
 *
 * @return array<string, string>
 */
function foundationSchemeProperties(FoundationThemeTokensData $tokens, string $scheme): array
{
    Frontend::setFrontendData('foundation.theme.tokens', $tokens);
    preg_match('/<style>(.*?)<\/style>/s', Blade::render('<x-capell::app.head.tokens />'), $matches);
    $declarations = CssDeclarations::parse(preg_replace('/\/\*.*?\*\//s', '', $matches[1] ?? '') ?? '');
    $selectors = $scheme === 'dark'
        ? [':root', ':root:root', ':root:root:root', '.dark:root']
        : [':root', ':root:root', ':root:root:root', ':root:root:not(.dark)'];

    $properties = [];
    foreach ($selectors as $selector) {
        foreach ($declarations as $declaration) {
            if ($declaration['selector'] === $selector && $declaration['contexts'] === []) {
                $properties[$declaration['property']] = trim($declaration['value']);
            }
        }
    }

    // The brand profile, not Foundation's head tokens, supplies the body face a look or setting does not name.
    $properties['--theme-body-font'] ??= "'Inter', system-ui, sans-serif";

    $resolve = static function (string $value) use (&$resolve, $properties): string {
        return (string) preg_replace_callback(
            '/var\((--[\w-]+)\)/',
            static fn (array $match): string => $resolve($properties[$match[1]] ?? 'initial'),
            $value,
        );
    };

    return array_map($resolve, $properties);
}

/** @return array{0: int, 1: int, 2: int} */
function foundationLookChannels(string $colour): array
{
    $colour = strtolower(trim($colour));

    if (preg_match('/^rgb\((\d+)[ ,]+(\d+)[ ,]+(\d+)\)$/', $colour, $rgb) === 1) {
        return [(int) $rgb[1], (int) $rgb[2], (int) $rgb[3]];
    }

    if (preg_match('/^#([0-9a-f]{6})$/', $colour, $hex) === 1) {
        return [(int) hexdec(substr($hex[1], 0, 2)), (int) hexdec(substr($hex[1], 2, 2)), (int) hexdec(substr($hex[1], 4, 2))];
    }

    throw new RuntimeException("Cannot measure the colour [{$colour}].");
}

function foundationLookContrast(string $text, string $surface): float
{
    $luminance = static function (string $colour): float {
        $linear = array_map(
            static fn (int $channel): float => ($value = $channel / 255) <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4,
            foundationLookChannels($colour),
        );

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    };

    $levels = [$luminance($text), $luminance($surface)];

    return (max($levels) + 0.05) / (min($levels) + 0.05);
}

it('registers the eight looks as Foundation Theme Studio presets', function (): void {
    $presets = collect(FoundationThemeServiceProvider::definition()->presets);

    expect($presets->pluck('name', 'key')->except('default')->all())->toBe(FOUNDATION_LOOK_PRESETS)
        ->and($presets->pluck('description')->filter(fn (mixed $description): bool => ! is_string($description) || trim($description) === '')->all())->toBe([]);
});

it('sets all fourteen public tokens in light and dark for every look, away from the default where the look needs it', function (string $presetKey, string $scheme): void {
    $defaults = new FoundationThemeSettings(foundationLookSettingDefaults());
    $default = foundationSchemeProperties(ResolveFoundationThemeTokensAction::run(settings: $defaults, presetKey: 'default'), $scheme);
    $look = foundationSchemeProperties(ResolveFoundationThemeTokensAction::run(resolveSettings: false, presetKey: $presetKey), $scheme);

    foreach (FOUNDATION_PUBLIC_TOKENS as $token) {
        expect($look[$token] ?? '')->not->toBe('', "{$token} is empty")->not->toContain('initial');
    }

    // Every look repaints the colours and the display face in both schemes.
    foreach (['--capell-surface', '--capell-surface-muted', '--capell-line', '--capell-ink', '--capell-ink-muted', '--capell-accent', '--capell-font-display'] as $token) {
        expect(strtolower($look[$token]))->not->toBe(strtolower($default[$token]), "{$presetKey} {$scheme} keeps the default {$token}");
    }

    // Square looks drop the corner radius; dense looks tighten controls.
    if (in_array($presetKey, ['newsprint', 'zine', 'terminal', 'edition'], true)) {
        expect($look['--capell-radius'])->toBe('0rem');
    }

    if (in_array($presetKey, ['newsprint', 'zine', 'terminal'], true)) {
        expect($look['--capell-density'])->toBe(FoundationThemeSettings::DENSITY_OPTIONS['compact']);
    }

    if ($presetKey === 'terminal') {
        expect($look['--capell-font-display'])->toContain('monospace');
    }

    // Elevation reads poorly on dark surfaces, so no look carries a shadow into the dark scheme.
    if ($scheme === 'dark') {
        expect($look['--capell-shadow'])->toBe('none');
    }
})->with(array_keys(FOUNDATION_LOOK_PRESETS))->with(['light', 'dark']);

it('sets reading width, elevation and heading tracking only for the looks that need them', function (): void {
    $light = static fn (string $presetKey): array => foundationSchemeProperties(ResolveFoundationThemeTokensAction::run(resolveSettings: false, presetKey: $presetKey), 'light');

    expect($light('zine')['--capell-shadow'])->toBe(FoundationThemeSettings::SHADOW_OPTIONS['crisp'])
        ->and($light('terminal')['--capell-shadow'])->toBe('none')
        ->and($light('terminal')['--capell-heading-tracking'])->toBe('0em')
        ->and($light('edition')['--capell-measure'])->toBe(FoundationThemeSettings::MEASURE_OPTIONS['narrow'])
        ->and($light('edition')['--capell-font-body'])->toContain('Newsreader')
        ->and($light('studio')['--capell-measure'])->toBe(FoundationThemeSettings::MEASURE_OPTIONS['standard'])
        ->and($light('studio')['--capell-shadow'])->toBe(FoundationThemeSettings::SHADOW_OPTIONS['soft']);
});

it('meets every contrast pair Foundation declares for every look in both schemes', function (string $presetKey, string $scheme): void {
    $document = foundationThemeJsonObjectDocument((string) file_get_contents(dirname(__DIR__, 2) . '/contrast-pairs.json'));
    $properties = foundationSchemeProperties(ResolveFoundationThemeTokensAction::run(resolveSettings: false, presetKey: $presetKey), $scheme);
    $failures = [];

    foreach (foundationThemeJsonList($document['pairs'] ?? null) as $entry) {
        $pair = foundationThemeJsonObject($entry);
        $use = is_string($pair['use'] ?? null) ? $pair['use'] : '';
        $text = is_string($pair['text'] ?? null) ? $pair['text'] : '';
        $surface = is_string($pair['surface'] ?? null) ? $pair['surface'] : '';
        $minimum = is_int($pair['minimum'] ?? null) || is_float($pair['minimum'] ?? null) ? (float) $pair['minimum'] : 4.5;
        $ratio = foundationLookContrast($properties[$text] ?? 'initial', $properties[$surface] ?? 'initial');

        if ($ratio < $minimum) {
            $failures[] = sprintf('%s: %.2f:1, needs %s:1', $use, $ratio, $minimum);
        }
    }

    expect($failures)->toBe([]);
})->with(array_keys(FOUNDATION_LOOK_PRESETS))->with(['light', 'dark']);

it('applies the look chosen on the Foundation theme record and keeps the accent pair the editor changed', function (): void {
    $theme = (new Theme)->forceFill([
        'key' => FoundationThemeServiceProvider::THEME_KEY,
        'meta' => ['editor' => ['preset' => ['active' => 'night-stage']]],
    ]);
    $settings = new FoundationThemeSettings([
        ...foundationLookSettingDefaults(),
        'accent_color' => '#0b5cad',
    ]);

    $tokens = ResolveFoundationThemeTokensAction::run(theme: $theme, settings: $settings);

    expect($tokens->pageBackground)->toBe('rgb(19, 13, 33)')
        ->and($tokens->darkPageBackground)->toBe('rgb(11, 7, 20)')
        ->and($tokens->accentColor)->toBe('#0b5cad')
        ->and($tokens->darkAccentColor)->toBeNull()
        ->and($tokens->presetLook)->toBeTrue();
});

it('gives a site that chose no other look the default colours', function (): void {
    $tokens = ResolveFoundationThemeTokensAction::run(
        theme: (new Theme)->forceFill(['key' => FoundationThemeServiceProvider::THEME_KEY, 'meta' => []]),
        settings: new FoundationThemeSettings(foundationLookSettingDefaults()),
        presetKey: 'default',
    );

    expect($tokens->presetLook)->toBeTrue()
        ->and($tokens->pageBackground)->toBe('rgb(255, 255, 255)')
        ->and($tokens->darkPageBackground)->toBe('rgb(23, 17, 28)')
        ->and($tokens->accentColor)->toBe('#4a2157')
        ->and($tokens->darkAccentColor)->toBe('#f6b99a')
        ->and($tokens->inverseBackground)->toBe('#4a2157');
});

it('keeps a colour the owner set over the default look', function (): void {
    $tokens = ResolveFoundationThemeTokensAction::run(
        theme: (new Theme)->forceFill(['key' => FoundationThemeServiceProvider::THEME_KEY, 'meta' => []]),
        settings: new FoundationThemeSettings([...foundationLookSettingDefaults(), 'accent_color' => '#0b5cad']),
    );

    expect($tokens->accentColor)->toBe('#0b5cad')->and($tokens->darkAccentColor)->toBeNull();
});

it('leaves another theme on its own settings even when its preset shares a look name', function (): void {
    $theme = (new Theme)->forceFill(['key' => 'portfolio', 'meta' => ['editor' => ['preset' => ['active' => 'studio']]]]);

    expect(ResolveFoundationThemeTokensAction::run(theme: $theme, resolveSettings: false)->pageBackground)->toBe('rgb(250, 250, 249)');
});

/** @return array<string, mixed> */
function foundationLookSettingDefaults(): array
{
    $defaults = [];

    foreach ((new ReflectionClass(FoundationThemeSettings::class))->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
        if (! $property->isStatic() && $property->hasDefaultValue()) {
            $defaults[$property->getName()] = $property->getDefaultValue();
        }
    }

    return $defaults;
}
