<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\View\Components\Widget\Page;

use Capell\Core\Contracts\Pageable;
use Capell\Core\Models\Language;
use Capell\Core\Models\Site;
use Capell\FoundationTheme\Actions\PrepareFoundationPageWidgetDataAction;
use Capell\Frontend\Facades\Frontend;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class Pages extends AbstractPagesWidget
{
    protected static string $defaultView = 'capell-theme-foundation::components.widget.asset.pages';

    protected function mountWidget(): void
    {
        $prepared = Frontend::getFrontendData(PrepareFoundationPageWidgetDataAction::frontendDataKey($this->widget));

        if (! $prepared instanceof Collection && ! $prepared instanceof LengthAwarePaginator) {
            $page = Frontend::page();
            $language = Frontend::language();
            $site = Frontend::site();

            $prepared = $language instanceof Language && $site instanceof Site
                ? resolve(PrepareFoundationPageWidgetDataAction::class)->chosen(
                    $this->widget,
                    $site,
                    $language,
                    $page instanceof Pageable && $page instanceof Model ? $page : null,
                    $this->widget->relationLoaded('assets') ? null : $this->chosenPageIds($page),
                )
                : collect();
        }

        $this->pages = $prepared;
        $this->skipRender = $prepared->isEmpty() && config('capell-layout-builder.widget.skip_render_empty', true) === true;
    }

    /**
     * The pages chosen for this place on this page, or else the ones every page shares. Other pages, drafts and earlier
     * releases have rows for the same widget, which are not for this visitor.
     *
     * @return list<int|string>
     */
    private function chosenPageIds(mixed $page): array
    {
        $chosen = $page instanceof Model
            ? $this->widget->assets()->where(['pageable_type' => $page->getMorphClass(), 'pageable_id' => $page->getKey(), 'container' => $this->containerKey, 'occurrence' => $this->occurrence])->pluck('asset_id')->all()
            : [];

        if ($chosen === []) {
            $chosen = $this->widget->assets()->whereNull(['pageable_type', 'pageable_id'])->where('occurrence', $this->occurrence)->pluck('asset_id')->all();
        }

        return array_values(array_filter($chosen, static fn (mixed $id): bool => is_int($id) || is_string($id)));
    }
}
