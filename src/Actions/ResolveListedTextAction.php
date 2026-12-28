<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions;

use Capell\Core\Actions\PublicRead\ResolvePublicPageTextAction;
use Capell\Core\Contracts\Pageable;
use Capell\Core\Models\Translation;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

/**
 * Returns what holds the content and summary a widget may print for something it lists.
 *
 * A page's own text stays out while its layout hides it. Anything else prints its translation.
 *
 * @method static mixed run(mixed $item, mixed $translation)
 */
final class ResolveListedTextAction
{
    use AsFake;
    use AsObject;

    public function handle(mixed $item, mixed $translation): mixed
    {
        return $item instanceof Pageable && $translation instanceof Translation
            ? ResolvePublicPageTextAction::run($item, $translation)
            : $translation;
    }
}
