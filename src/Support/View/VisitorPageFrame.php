<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support\View;

use Capell\Core\Data\Rendering\FrontendResourceContextData;
use Capell\Core\Data\Rendering\FrontendRuntimeManifestData;
use Capell\Core\Enums\BlueprintSubjectEnum;
use Capell\Core\Models\Blueprint;
use Capell\Core\Models\Language;
use Capell\Core\Models\Layout;
use Capell\Core\Models\Page;
use Capell\Core\Models\Site;
use Capell\Core\Models\Theme;
use Capell\FoundationTheme\Support\Render\PersonalPageHooks;
use Capell\Frontend\Actions\CollectFrontendResourceContributionsAction;
use Capell\Frontend\Actions\CollectSelectedFrontendResourceHintsAction;
use Capell\Frontend\Actions\ResolveFrontendResourcePlanAction;
use Capell\Frontend\Actions\ResolveFrontendRuntimeAction;
use Capell\Frontend\Actions\ResolveLayoutFileAction;
use Capell\Frontend\Contracts\FrontendResourcePlanRenderer;
use Capell\Frontend\Data\Assets\FrontendResourcePlanData;
use Capell\Frontend\Data\FrontendWork;
use Capell\Frontend\Support\Cache\PrivateFrontendResponse;
use Capell\Frontend\Support\Kernel\FrontendKernel;
use Capell\Frontend\Support\Kernel\FrontendKernelSteps;
use Capell\Frontend\Support\Kernel\Steps\PageResolveStep;
use Capell\Frontend\Support\Render\RenderHookRegistry;
use Capell\Frontend\Support\State\FrontendState;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * Draws a page of an extension that no CMS page stands behind, such as a booking form or a confirmation from an email,
 * inside the site's own theme. The theme gets a page that is never saved and has no address it could print.
 */
final readonly class VisitorPageFrame
{
    public function __construct(
        private Container $container,
        private FrontendState $state,
        private Factory $views,
    ) {}

    /** The whole document. The view that extends `capell::visitor-page` has already filled its sections. */
    public function draw(string $title): string
    {
        /** @var Request $request */
        $request = $this->container->make('request');
        PrivateFrontendResponse::mark($request);

        return $this->state->preserving(function () use ($request, $title): string {
            try {
                $shell = $this->shell($request, $title);
            } catch (Throwable $throwable) {
                // What the visitor came to do matters more than how the page looks.
                report($throwable);
                $shell = null;
            }

            if ($shell === null) {
                return $this->views->make('capell::visitor-page.plain')->render();
            }

            $hooks = $this->container->make(RenderHookRegistry::class);
            $this->container->instance(RenderHookRegistry::class, new PersonalPageHooks($hooks));

            try {
                return $this->views->make('capell::visitor-page.themed', [
                    'layoutView' => ResolveLayoutFileAction::run($shell['layout']),
                    'shell' => $shell,
                    'title' => new HtmlString($title),
                ])->render();
            } finally {
                $this->container->instance(RenderHookRegistry::class, $hooks);
            }
        });
    }

    /**
     * What the theme's outer view needs, or nothing when no site or theme answers at this address.
     *
     * @return array{language: Language, layout: Layout, pageRecord: Page, site: Site, theme: Theme, livewireEnabled: bool, runtimeManifest: FrontendRuntimeManifestData, resourcePlan: FrontendResourcePlanData}|null
     */
    private function shell(Request $request, string $title): ?array
    {
        $blueprint = Blueprint::query()->where('type', BlueprintSubjectEnum::Page)->orderByDesc('default')->first();

        if (! $blueprint instanceof Blueprint) {
            return null;
        }

        $this->state->reset();

        new FrontendKernel($this->container->make(Pipeline::class), $this->steps($this->page($title, $blueprint)), $this->state)->bootstrap($request);

        $site = $this->state->site();
        $language = $this->state->language();
        $theme = $this->state->theme();
        $layout = $this->state->layout();
        $page = $this->state->page();

        if (! $site instanceof Site || ! $language instanceof Language || ! $theme instanceof Theme || ! $layout instanceof Layout || ! $page instanceof Page) {
            return null;
        }

        // The scripts of the header, such as the menu on a phone, come with the runtime of the theme.
        $runtimeManifest = ResolveFrontendRuntimeAction::run($this->state)->runtimeManifest;
        $context = new FrontendResourceContextData(page: $page, site: $site, language: $language, layout: $layout, theme: $theme, runtime: $runtimeManifest);
        $resourcePlan = ResolveFrontendResourcePlanAction::run(
            CollectFrontendResourceContributionsAction::run($context),
            CollectSelectedFrontendResourceHintsAction::run($context, []),
        );
        $this->state->setFrontendData('runtimeManifest', $runtimeManifest)
            ->setFrontendData('resourcePlan', $resourcePlan)
            ->setFrontendData('renderedFrontendResources', $this->container->make(FrontendResourcePlanRenderer::class)->render($resourcePlan, $context));

        return [
            'language' => $language,
            'layout' => $layout,
            'pageRecord' => $page,
            'site' => $site,
            'theme' => $theme,
            'livewireEnabled' => $runtimeManifest->usesLivewire,
            'runtimeManifest' => $runtimeManifest,
            'resourcePlan' => $resourcePlan,
        ];
    }

    private function page(string $title, Blueprint $blueprint): Page
    {
        $page = new Page(['name' => $title, 'meta' => ['robots' => ['noindex', 'nofollow']]]);
        // Core's counter of visits reads the address too. The blueprint of this one page says not to send it.
        $blueprint->meta = [...(array) $blueprint->meta, 'disable_visit_logs' => true];
        $page->setRelation('blueprint', $blueprint)
            ->setRelation('translation', null)
            ->setRelation('translations', $page->newCollection())
            ->setRelation('pageUrl', null)
            ->setRelation('pageUrls', $page->newCollection());

        return $page;
    }

    /**
     * The steps of every public page, with this page in place of the one Core would look for at the address.
     *
     * @return list<callable|string>
     */
    private function steps(Page $page): array
    {
        return array_map(
            static fn (callable|string $step): callable|string => $step === PageResolveStep::class
                ? static function (FrontendWork $work, Closure $next) use ($page): mixed {
                    $site = $work->state->site();
                    // The layout a site marks as its own default comes before the one every site shares.
                    $layout = $site?->layouts()->default()->enabled()->ordered()->first()
                        ?? Layout::query()->where('key', config('capell-frontend.default_layout', 'default'))->first()
                        ?? Layout::query()->enabled()->ordered()->first();

                    if (! $layout instanceof Layout) {
                        return $work;
                    }

                    // The layout keeps its header and footer. Its widgets show a page's content, and there is no page.
                    $layout = clone $layout;
                    $layout->setAttribute('containers', []);
                    $work->state->withPage($page->setRelation('layout', $layout))->withLayout($layout)->markAsError(false);

                    return $next($work);
                }
            : $step,
            array_values(FrontendKernelSteps::configured()),
        );
    }
}
