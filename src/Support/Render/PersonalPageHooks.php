<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support\Render;

use Capell\Core\Data\Rendering\RenderHookContext;
use Capell\Frontend\Enums\RenderHookLocation;
use Capell\Frontend\Support\Render\RenderHookRegistry;
use Override;

/**
 * What extensions may add to a page that belongs to one person. The menu, the header and the footer are there, as on
 * every page. Everything else stays out: visitor statistics, chat and tag scripts read the address of the page, and
 * the address of such a page is the key to somebody's booking, document or privacy request.
 *
 * @extends RenderHookRegistry<RenderHookContext>
 */
final class PersonalPageHooks extends RenderHookRegistry
{
    /** @var list<RenderHookLocation> */
    private const array ALLOWED = [
        RenderHookLocation::HeaderBefore,
        RenderHookLocation::HeaderAfter,
        RenderHookLocation::MainContent,
        RenderHookLocation::FooterBefore,
        RenderHookLocation::FooterAfter,
    ];

    /** @param  RenderHookRegistry<RenderHookContext>  $hooks */
    public function __construct(private readonly RenderHookRegistry $hooks)
    {
        parent::__construct();
    }

    #[Override]
    public function renderAll(RenderHookLocation $location, mixed $item = null, ?string $scenario = null, ?string $target = null): string
    {
        return in_array($location, self::ALLOWED, true)
            ? $this->hooks->renderAll($location, $item, $scenario, $target)
            : '';
    }
}
