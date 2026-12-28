<?php

declare(strict_types=1);

use Capell\Core\Models\Blueprint;
use Capell\Core\Models\Page;
use Capell\LayoutBuilder\Enums\WidgetComponentEnum;
use Dom\HTMLDocument;

use function Pest\Laravel\get;

require_once dirname(__DIR__, 4) . '/tests/Packages/Support/PageWithWidgetSupport.php';

it('links to the page before and the page after when the page type asks for it', function (): void {
    [, $widget, $first] = pageWithWidget();
    $widget->forceFill(['component' => WidgetComponentEnum::PageContent->value])->save();
    $home = Page::query()->where('meta->theme_demo->surface', 'homepage')->firstOrFail();
    $type = Blueprint::factory()->page()->create(['meta' => ['with_next_prev' => true]]);
    $site = $first->site()->firstOrFail();
    $last = Page::factory()->site($site)->withTranslations($site->language, ['title' => 'Hill walk'])->create(['name' => 'Hill walk']);
    $middle = Page::query()->where('name', 'Forest walk')->firstOrFail();

    foreach ([$first, $middle, $last] as $order => $page) {
        $page->forceFill(['blueprint_id' => $type->getKey(), 'layout_id' => $home->layout_id, 'order' => $order])->save();
    }

    $html = (string) get((string) $middle->refresh()->pageUrl?->full_url)->assertOk()->getContent();
    $links = HTMLDocument::createFromString($html, LIBXML_NOERROR);

    expect($links->querySelectorAll('.neighbor-link')->length)->toBe(2)
        ->and($links->querySelector('.neighbor-link-prev')?->textContent)->toContain('River walk')
        ->and($links->querySelector('.neighbor-link-next')?->textContent)->toContain('Hill walk');
});
