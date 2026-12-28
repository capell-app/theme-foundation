<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\View\Components\Widget;

use Capell\Core\Contracts\Pageable;
use Capell\Core\Models\Contracts\Publishable;
use Capell\Core\Models\Site;
use Capell\FoundationTheme\Actions\BuildWidgetAssetRenderDataAction;
use Capell\FoundationTheme\Data\WidgetAssetRenderData;
use Capell\LayoutBuilder\Models\WidgetAsset;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection as SupportCollection;
use Override;

class Asset extends AbstractWidget
{
    protected static string $defaultView = 'capell-theme-foundation::components.widget.asset.index';

    protected function mountWidget(): void
    {
        if ($this->assets()->isEmpty() && config('capell-layout-builder.widget.skip_render_empty', true) === true) {
            $this->skipRender = true;
        }
    }

    /**
     * @return array{
     *     assets: EloquentCollection<int, WidgetAsset>,
     *     assetRenderDataItems: SupportCollection<int, array{widgetAsset: WidgetAsset, renderData: WidgetAssetRenderData}>,
     *     firstAssetRenderData: WidgetAssetRenderData|null,
     *     lastAssetRenderData: WidgetAssetRenderData|null,
     *     total: int
     * }
     */
    #[Override]
    protected function viewData(): array
    {
        $assets = $this->assets();
        $assetRenderDataItems = $this->assetRenderDataItems($assets);

        return [
            'assets' => $assets,
            'assetRenderDataItems' => $assetRenderDataItems,
            'firstAssetRenderData' => $this->renderDataFromItem($assetRenderDataItems->first()),
            'lastAssetRenderData' => $this->renderDataFromItem($assetRenderDataItems->last()),
            'total' => $assets->count(),
        ];
    }

    /**
     * @return EloquentCollection<int, WidgetAsset>
     */
    private function assets(): EloquentCollection
    {
        if (! $this->widget->relationLoaded('assets')) {
            return new EloquentCollection;
        }

        $assets = $this->widget->getRelation('assets');

        if ($assets instanceof EloquentCollection || $assets instanceof SupportCollection) {
            $widgetAssets = [];

            foreach ($assets as $asset) {
                if ($asset instanceof WidgetAsset && $this->visitorsMaySee($asset)) {
                    $widgetAssets[] = $asset;
                }
            }

            return new EloquentCollection($widgetAssets);
        }

        return new EloquentCollection;
    }

    /**
     * A widget keeps an item that is not published yet, has expired or belongs to another site. Pages are left to the
     * page listing's own rules.
     */
    private function visitorsMaySee(WidgetAsset $widgetAsset): bool
    {
        $asset = $widgetAsset->relationLoaded('asset') ? $widgetAsset->getRelation('asset') : null;

        if (! $asset instanceof Model || $asset instanceof Pageable) {
            return true;
        }

        if ($asset instanceof Publishable && ($asset->trashed() || $asset->isPending() || $asset->isExpired())) {
            return false;
        }

        $assetSiteId = $asset->getAttribute('site_id');
        $site = $this->frontendContextValue('site');

        return ! is_numeric($assetSiteId) || ! $site instanceof Site || (int) $assetSiteId === $site->id;
    }

    /**
     * @param  EloquentCollection<int, WidgetAsset>  $assets
     * @return SupportCollection<int, array{widgetAsset: WidgetAsset, renderData: WidgetAssetRenderData}>
     */
    private function assetRenderDataItems(EloquentCollection $assets): SupportCollection
    {
        return $assets
            ->map(static fn (WidgetAsset $widgetAsset): array => [
                'widgetAsset' => $widgetAsset,
                'renderData' => BuildWidgetAssetRenderDataAction::run($widgetAsset),
            ])
            ->values();
    }

    private function renderDataFromItem(mixed $item): ?WidgetAssetRenderData
    {
        if (! is_array($item)) {
            return null;
        }

        $renderData = $item['renderData'] ?? null;

        return $renderData instanceof WidgetAssetRenderData ? $renderData : null;
    }
}
