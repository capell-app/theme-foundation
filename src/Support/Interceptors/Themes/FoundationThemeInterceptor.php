<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support\Interceptors\Themes;

use Capell\Core\Contracts\ModelInterceptors\ThemeInterceptorInterface;
use Capell\Core\Enums\DefaultColorEnum;
use Capell\Core\Models\Theme;

final class FoundationThemeInterceptor implements ThemeInterceptorInterface
{
    public function beforeCreate(array $data): array
    {
        if (! isset($data['meta'])) {
            $data['meta'] = [];
        }

        $data['meta'] = array_merge([
            // FrontendResourceContributor owns the shared and split Vite
            // stylesheets. Metadata assets are reserved for explicit public
            // files and must not duplicate or bypass that resource plan.
            'assets' => [],
            'assets_path' => 'build',
            'header_divider' => false,
            'header_over_hero' => false,
            'header_border_color' => DefaultColorEnum::LightGray->getColor(),
            'header_shadow' => 'none',
            'footer_background_color' => '#f5f5f4',
            'footer_divider' => true,
            'footer_border_color' => '#e7e5e4',
            'footer_color' => '#44403c',
            'footer_dark_background_color' => '#1c1a19',
            'footer_dark_border_color' => '#2e2b29',
            'footer_dark_color' => '#d6d3d1',
            'footer_spacing' => 'default',
            'sticky_header' => true,
            'dark_mode_toggle' => true,
            'content_divider' => 'below_heading',
        ], $data['meta']);

        return $data;
    }

    public function afterCreated(Theme $theme, array $data): void {}
}
