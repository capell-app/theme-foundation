<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\View\Components\Widget\Page;

use Capell\Core\Contracts\Pageable;
use Capell\Core\Models\Language;
use Capell\Core\Models\Site;
use Capell\FoundationTheme\Actions\PrepareFoundationPageWidgetDataAction;
use Capell\Frontend\Facades\Frontend;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Siblings extends AbstractPagesWidget
{
    protected static string $defaultView = 'capell-theme-foundation::components.widget.asset.pages';

    protected function mountWidget(): void
    {
        $prepared = Frontend::getFrontendData(PrepareFoundationPageWidgetDataAction::frontendDataKey($this->widget));

        if (! $prepared instanceof Collection) {
            $page = Frontend::page();
            $language = Frontend::language();
            $site = Frontend::site();

            $prepared = $page instanceof Pageable && $page instanceof Model && $language instanceof Language && $site instanceof Site
                ? resolve(PrepareFoundationPageWidgetDataAction::class)->siblings($this->widget, $site, $language, $page)
                : collect();
        }

        $this->pages = $prepared;
        $this->skipRender = $prepared->isEmpty();
    }
}
