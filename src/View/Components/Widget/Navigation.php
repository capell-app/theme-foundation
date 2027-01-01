<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\View\Components\Widget;

use Capell\Core\Contracts\Pageable;
use Capell\Core\Models\Language;
use Capell\Core\Models\Site;
use Capell\Core\Models\SiteDomain;
use Capell\Core\Support\Content\PageHeading;
use Capell\FoundationTheme\Support\NavigationAvailability;
use Capell\Frontend\Facades\Frontend;
use Capell\Navigation\Actions\BuildNavigationRenderModelAction;
use Capell\Navigation\Data\NavigationRenderContextData;
use Capell\Navigation\Data\NavigationRenderData;
use Capell\Navigation\Models;
use Capell\Navigation\Support\Loader\NavigationLoader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Navigation extends AbstractWidget
{
    /**
     * @var Collection<array-key, mixed>
     */
    public ?Collection $items = null;

    public ?Models\Navigation $menu = null;

    public ?NavigationRenderData $navigationRenderData = null;

    public ?string $headingContent = null;

    public mixed $headingContentStructure = null;

    public ?string $headingTitle = null;

    /** The page's heading where the title is the page's own, with the formatting it may have. */
    public ?PageHeading $pageHeading = null;

    public string $listComponent = 'capell::list';

    protected static string $defaultView = 'capell-theme-foundation::components.widget.navigation.index';

    protected function mountWidget(): void
    {
        if (! NavigationAvailability::check()) {
            $this->skipRender = true;

            return;
        }

        $menu = $this->getWidgetMenu();

        if (! $menu instanceof Models\Navigation) {
            if (config('capell-layout-builder.widget.skip_render_empty', true) === true) {
                $this->skipRender = true;
            }

            return;
        }

        $this->menu = $menu;
        $page = Frontend::page();
        $site = Frontend::site();
        $language = Frontend::language();
        $siteDomain = $site instanceof Site ? $site->siteDomain : null;

        if (! $page instanceof Pageable || ! $page instanceof Model || ! $site instanceof Site || ! $language instanceof Language || ! $siteDomain instanceof SiteDomain) {
            $this->skipRender = true;

            return;
        }

        $this->navigationRenderData = BuildNavigationRenderModelAction::run(new NavigationRenderContextData(
            navigation: $this->menu,
            page: $page,
            site: $site,
            language: $language,
            siteDomain: $siteDomain,
        ));

        $this->items = $this->navigationRenderData->items;
        $this->listComponent = $this->navigationRenderData->listComponent;
        $this->prepareHeading($page);

        $items = $this->items;

        if ($items instanceof Collection && $items->isEmpty()) {
            if (config('capell-layout-builder.widget.skip_render_empty', true) === true) {
                $this->skipRender = true;
            }

            return;
        }
    }

    private function getWidgetMenu(): ?Models\Navigation
    {
        $site = Frontend::site();
        $language = Frontend::language();

        if (! $site instanceof Site || ! $language instanceof Language) {
            return null;
        }

        if (isset($this->widget->meta['navigation_id']) && is_numeric($this->widget->meta['navigation_id'])) {
            return NavigationLoader::getNavigationById((int) $this->widget->meta['navigation_id'], $site, $language);
        }

        $reference = $this->widget->meta['navigation'] ?? null;

        if (is_string($reference)) {
            $navigation = NavigationLoader::getNavigation($reference, $site, $language);

            if ($navigation instanceof Models\Navigation) {
                return $navigation;
            }
        }

        if (is_numeric($reference)) {
            return NavigationLoader::getNavigationById((int) $reference, $site, $language);
        }

        return null;
    }

    /**
     * @param  Pageable<Model>  $page
     */
    private function prepareHeading(Pageable $page): void
    {
        $widgetRelations = $this->widget->getRelations();
        $widgetTranslation = $widgetRelations['translation'] ?? null;
        $widgetType = $widgetRelations['type'] ?? null;
        $pageRelations = $page->getRelations();
        $pageTranslation = $pageRelations['translation'] ?? null;
        $pageBlueprint = $pageRelations['blueprint'] ?? null;
        $showPageTitle = (bool) data_get($this->widgetData, 'meta.show_page_title', false);
        $showPageContent = (bool) data_get($this->widgetData, 'meta.show_page_content', false);

        if ($this->widget->getMeta(sprintf('container_options.%s.hide_title', $this->containerKey)) !== true) {
            $ownTitle = data_get($widgetTranslation, 'title');
            $this->headingTitle = $ownTitle ?: ($showPageTitle ? data_get($pageTranslation, 'title') : null);
            $this->pageHeading = $showPageTitle && ! $ownTitle ? PageHeading::ofTitle($pageTranslation) : null;
        }

        if ($this->widget->getMeta(sprintf('container_options.%s.hide_content', $this->containerKey)) !== true) {
            $widgetContent = data_get($widgetTranslation, 'content');
            $this->headingContent = $widgetContent ?: ($showPageContent ? data_get($pageTranslation, 'content') : null);
            $this->headingContentStructure = $widgetContent
                ? data_get($widgetType, 'content_structure')
                : ($showPageContent ? data_get($pageBlueprint, 'content_structure') : null);
        }
    }
}
