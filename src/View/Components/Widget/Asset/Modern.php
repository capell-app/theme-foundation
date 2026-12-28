<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\View\Components\Widget\Asset;

use Capell\FoundationTheme\View\Components\Widget\Asset;
use Illuminate\Support\Str;
use Override;

/** Gives the modern widgets that list items those items. Each has a view of its own name. */
class Modern extends Asset
{
    /** @var list<string> */
    public const array NAMES = [
        'alternating-content',
        'card-grid',
        'faq-section',
        'feature-list',
        'image-gallery',
        'pricing-table',
        'process-steps',
        'stats-section',
        'team-members',
        'testimonials',
    ];

    #[Override]
    protected function getViewFile(): string
    {
        return $this->widget->getViewFile()
            ?? 'capell-theme-foundation::components.widget.modern.' . Str::afterLast((string) $this->widget->getComponent(), '.');
    }
}
