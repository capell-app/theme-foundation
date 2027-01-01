<?php

declare(strict_types=1);

use Capell\Core\Enums\AssetComponentEnum;
use Capell\Core\Enums\AssetEnum;
use Capell\Core\Models\Page;
use Capell\FoundationTheme\Data\LayoutNeighborLinksData;
use Capell\FoundationTheme\Enums\FoundationThemeAssetEnum;
use Capell\FoundationTheme\Health\FoundationThemeHealthCheck;
use Capell\FoundationTheme\Support\View\FoundationThemeViewName;

it('knows when neighboring page links should render', function (): void {
    expect(new LayoutNeighborLinksData(null, null)->shouldRender())->toBeFalse();

    $page = Page::factory()->create();

    expect(new LayoutNeighborLinksData($page, null)->shouldRender())->toBeTrue()
        ->and(new LayoutNeighborLinksData(null, $page)->shouldRender())->toBeTrue();
});

it('defines foundation theme metadata and canonical view names', function (): void {
    expect(FoundationThemeHealthCheck::compatibleCapellApiVersion())->toBe('^1.0')
        ->and(FoundationThemeAssetEnum::Page->getAsset())->toBe(AssetEnum::Page)
        ->and(FoundationThemeAssetEnum::Page->getComponent())->toBe(AssetComponentEnum::Page->value)
        ->and(FoundationThemeViewName::canonical('capell-layout-builder::components.widget.hero'))->toBe('capell-theme-foundation::components.widget.hero')
        ->and(FoundationThemeViewName::canonical('capell-layout-builder::layout.main'))->toBe('capell-theme-foundation::components.layout.main')
        ->and(FoundationThemeViewName::canonical('components.actions.buttons'))->toBe('capell-theme-foundation::components.actions.buttons')
        ->and(FoundationThemeViewName::canonical('custom-package::view'))->toBe('custom-package::view');
});

it('resolves a registered legacy view alias and rejects a missing widget view', function (): void {
    expect(FoundationThemeViewName::resolve('components.widget.default'))
        ->toBe('capell-theme-foundation::components.widget.default');

    expect(fn (): string => FoundationThemeViewName::resolve('custom-package::missing-widget'))
        ->toThrow(InvalidArgumentException::class, 'View [custom-package::missing-widget] not found.');
});
