<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions;

use Capell\Core\Contracts\Pageable;
use Capell\Core\Models\Language;
use Capell\Core\Models\Site;
use Capell\FoundationTheme\Data\LayoutNeighborLinksData;
use Capell\Frontend\Facades\Frontend;
use Capell\Frontend\Support\Loader\PageLoader;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

final class BuildLayoutNeighborLinksDataAction
{
    use AsFake;
    use AsObject;

    /** Where the pages before and after wait, loaded before the page is drawn: a public view may not ask the database. */
    public const string PREPARED_KEY = 'foundation.page.neighbours';

    public static function neighbours(Pageable $page, Site $site, Language $language): LayoutNeighborLinksData
    {
        $prepared = Frontend::getFrontendData(self::PREPARED_KEY);

        return $prepared instanceof LayoutNeighborLinksData ? $prepared : self::load($page, $site, $language);
    }

    public static function load(Pageable $page, Site $site, Language $language): LayoutNeighborLinksData
    {
        return new LayoutNeighborLinksData(
            previousPage: PageLoader::getPreviousPage($page, $site, $language),
            nextPage: PageLoader::getNextPage($page, $site, $language),
        );
    }

    public function handle(Pageable $page, Site $site, Language $language): LayoutNeighborLinksData
    {
        if (! (bool) $page->getMeta('with_next_prev') || (bool) $page->getMeta('suppress_layout_neighbor_links')) {
            return new LayoutNeighborLinksData(previousPage: null, nextPage: null);
        }

        return self::neighbours($page, $site, $language);
    }
}
