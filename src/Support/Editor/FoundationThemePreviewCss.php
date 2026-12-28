<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support\Editor;

use Capell\Core\Models\Site;
use Capell\Core\Models\Theme;
use Capell\FoundationTheme\Actions\ResolveFoundationThemeTokensAction;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\LayoutBuilder\Contracts\ThemePreviewCssContributor;
use Override;

/** Foundation's buttons, bands and text take their colours from its own variables, so the canvas needs those too. */
final class FoundationThemePreviewCss implements ThemePreviewCssContributor
{
    #[Override]
    public function themePreviewCss(Theme $theme, ?Site $site, array $values): string
    {
        if ($theme->key !== FoundationThemeServiceProvider::THEME_KEY) {
            return '';
        }

        // The page's own head writes these rules, so both always say the same.
        $head = view('capell-theme-foundation::components.app.head.tokens', [
            'tokens' => ResolveFoundationThemeTokensAction::run(theme: $theme, site: $site, railValues: $values),
        ])->render();

        return preg_match('/<style>(.*)<\/style>/s', $head, $found) === 1 ? $found[1] : '';
    }
}
