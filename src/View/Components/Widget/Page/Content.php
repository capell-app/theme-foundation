<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\View\Components\Widget\Page;

use Capell\Core\Contracts\Pageable;
use Capell\Core\Models\Language;
use Capell\Core\Models\Site;
use Capell\FoundationTheme\Actions\BuildLayoutNeighborLinksDataAction;
use Capell\FoundationTheme\View\Components\Widget\AbstractWidget;
use Capell\Frontend\Facades\Frontend;
use Closure;
use Illuminate\Contracts\View\View;
use Override;
use Throwable;

class Content extends AbstractWidget
{
    public ?Pageable $nextPage = null;

    public ?Pageable $previousPage = null;

    protected static string $defaultView = 'capell-theme-foundation::components.widget.page.content';

    #[Override]
    public function render(array $data = []): View|string|Closure
    {
        return parent::render([
            ...$data,
            'previousPage' => $this->previousPage,
            'nextPage' => $this->nextPage,
        ]);
    }

    protected function mountWidget(): void
    {
        try {
            $page = Frontend::page();
            $language = Frontend::language();
            $site = Frontend::site();
        } catch (Throwable) {
            return;
        }

        if (! $page instanceof Pageable || ! $language instanceof Language || ! $site instanceof Site) {
            return;
        }

        if (Frontend::getFrontendData('blog.article.render_data') !== null) {
            return;
        }

        if ((bool) $page->getMeta('with_next_prev')) {
            $neighbours = BuildLayoutNeighborLinksDataAction::neighbours($page, $site, $language);
            $this->previousPage = $neighbours->previousPage;
            $this->nextPage = $neighbours->nextPage;
        }
    }
}
