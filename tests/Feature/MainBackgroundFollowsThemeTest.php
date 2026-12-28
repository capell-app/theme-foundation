<?php

declare(strict_types=1);

use Capell\Core\Models\Theme;
use Illuminate\Support\Facades\Cache;

use function Pest\Laravel\get;

require_once __DIR__ . '/../../../../tests/Packages/Support/ThemeLayoutNativeSupport.php';

/** @return list<string> */
function mainBackgroundColours(string $html): array
{
    preg_match_all('/--bg-color-main:\s*([^;]+);/', $html, $matches);

    return array_map(trim(...), $matches[1]);
}

it('paints the page behind the content in the theme page colour until another is chosen', function (): void {
    // A site's cache writes a copy. The test one hands back the same object, with the theme it was read with.
    config(['cache.stores.array.serialize' => true]);
    Cache::forgetDriver('array');

    [$pageUrl] = layoutNativeThemeCreatePage('default', 'Page colour');

    expect(mainBackgroundColours((string) get($pageUrl->full_url)->assertOk()->getContent()))
        ->toBe(['var(--foundation-page-bg)', 'var(--foundation-page-bg)']);

    $theme = Theme::query()->where('key', 'default')->firstOrFail();
    $theme->forceFill(['meta' => [...($theme->meta ?? []), 'main_background_color' => '#fafafa', 'main_dark_background_color' => '#101010']])->save();

    expect(mainBackgroundColours((string) get($pageUrl->full_url)->assertOk()->getContent()))
        ->toBe(['rgb(250, 250, 250)', 'rgb(16, 16, 16)']);
});
