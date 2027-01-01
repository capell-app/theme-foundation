<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\View\Components\Widget;

use Capell\Core\Support\Security\PublicUrlSanitizer;
use Capell\FoundationTheme\Actions\ResolveFoundationImageLoadingAction;
use Capell\FoundationTheme\Actions\ResolveFoundationSectionAnchorAction;
use Capell\FoundationTheme\Data\FoundationImageLoadingData;
use Capell\FoundationTheme\Support\SectionPicture;
use Capell\Frontend\Data\PublicPageRenderData;
use Capell\Frontend\Facades\Frontend;
use Capell\Frontend\Support\Render\PublicRenderDataScope;
use Capell\LayoutBuilder\Actions\Fragments\BuildLayoutBuilderFragmentReferenceAction;
use Illuminate\Support\Fluent;
use Override;

final class FoundationSection extends AbstractWidget
{
    /** @var array<string, string> */
    private const array SECTION_VIEWS = [
        'navigation' => 'capell-theme-foundation::theme.sections.navigation',
        'hero' => 'capell-theme-foundation::theme.sections.hero',
        'features' => 'capell-theme-foundation::theme.sections.features',
        'proof' => 'capell-theme-foundation::theme.sections.proof',
        'content-listing' => 'capell-theme-foundation::theme.sections.content-listing',
        'search' => 'capell-theme-foundation::theme.sections.search',
        'pagination' => 'capell-theme-foundation::theme.sections.pagination',
        'form' => 'capell-theme-foundation::theme.sections.form',
        'contact-split' => 'capell-theme-foundation::theme.sections.contact-split',
        'opening-hours' => 'capell-theme-foundation::theme.sections.opening-hours',
        'cta' => 'capell-theme-foundation::theme.sections.cta',
        'footer' => 'capell-theme-foundation::theme.sections.footer',
    ];

    /**
     * Section types whose "no form_handle configured" branch renders a raw,
     * session-bound `@csrf` `<form>`. Rendered synchronously as part of the
     * ordinary page response, that form has no delivery-mode veto stopping
     * it reaching the shared full-page HTML cache, so
     * these section types are delivered dynamically instead: viewData()
     * exposes a deferred-fragment placeholder URL, and
     * FoundationSectionPublicLayoutWidgetPayloadContributor renders the real
     * form — with a fresh, per-visitor token — when that fragment URL is
     * fetched.
     *
     * @var list<string>
     */
    private const array DYNAMIC_FORM_DELIVERY_SECTION_TYPES = ['form', 'contact-split'];

    /** @var list<string> */
    private const array ANCHORABLE_SECTION_TYPES = [
        'features',
        'proof',
        'content-listing',
        'search',
        'pagination',
        'form',
        'contact-split',
        'opening-hours',
        'cta',
    ];

    protected static string $defaultView = 'capell-theme-foundation::components.widget.foundation-section';

    /**
     * @return array{
     *     anchorable: bool,
     *     sectionAnchor: string,
     *     section: Fluent<array-key, mixed>,
     *     sectionType: string,
     *     searchSiteUrl: string|null,
     *     secondaryImageLoading: string,
     *     sectionView: string|null,
     *     currentPath: string|null,
     *     formDeliveryFragmentUrl: string|null
     * }
     */
    #[Override]
    protected function viewData(): array
    {
        $sectionMeta = is_array($this->widget->meta) ? $this->widget->meta : [];
        // A picture that was uploaded for a card goes before the address the card came with.
        foreach (['items', 'features', 'pictures'] as $list) {
            if (is_array($sectionMeta[$list] ?? null)) {
                $sectionMeta[$list] = array_map(static fn (mixed $row): mixed => SectionPicture::of($row), $sectionMeta[$list]);
            }
        }

        $sectionType = is_string($sectionMeta['type'] ?? null) ? $sectionMeta['type'] : '';

        if ($sectionType === 'hero') {
            $sectionMeta = SectionPicture::inHero($this->widget, $sectionMeta);
        }

        if ($sectionType === 'features' && is_array($sectionMeta['items'] ?? null)) {
            $sectionMeta['features'] = $sectionMeta['items'];
        }

        $sectionAnchor = ResolveFoundationSectionAnchorAction::run(
            sectionType: $sectionType,
            configuredAnchor: is_string($sectionMeta['anchor'] ?? null) ? $sectionMeta['anchor'] : null,
            containerKey: $this->containerKey,
            widgetKey: (string) $this->widget->key,
            widgetIndex: $this->widgetIndex,
            occurrence: $this->occurrence,
        );
        $formHandle = $sectionMeta['form_handle'] ?? ($sectionType === 'form' ? ($sectionMeta['formHandle'] ?? null) : null);
        $usesFormEmbed = (is_string($formHandle) && $formHandle !== '')
            || ($sectionType === 'form' && is_int($formHandle));

        $site = $sectionType === 'search' ? Frontend::site() : null;

        return [
            'searchSiteUrl' => $site?->relationLoaded('siteDomain') ? $site->siteDomain?->full_url : null,
            'anchorable' => in_array($sectionType, self::ANCHORABLE_SECTION_TYPES, true),
            'sectionAnchor' => $sectionAnchor,
            'section' => new Fluent($sectionMeta),
            'sectionType' => $sectionType,
            'secondaryImageLoading' => $this->secondaryImageLoading(),
            'sectionView' => $this->sectionView($sectionType, $sectionMeta),
            'currentPath' => $sectionType === 'navigation' ? request()->path() : null,
            'formDeliveryFragmentUrl' => $usesFormEmbed || ! $this->hasFormAction($sectionMeta)
                ? null
                : $this->resolveFormDeliveryFragmentUrl($sectionType),
        ];
    }

    /**
     * The view for the presentation someone chose, or the section's own view when there is no such presentation.
     * A single quote always takes the large quote, because one card in a grid of two leaves half the row empty.
     *
     * @param  array<array-key, mixed>  $sectionMeta
     */
    private function sectionView(string $sectionType, array $sectionMeta): ?string
    {
        $view = self::SECTION_VIEWS[$sectionType] ?? null;

        if ($view === null) {
            return null;
        }

        $variant = $sectionMeta['variant'] ?? null;

        // The large quote has no place for a picture, so a lone item that carries one keeps the card that shows it.
        $loneItem = is_array($sectionMeta['items'] ?? null) && count($sectionMeta['items']) === 1 ? reset($sectionMeta['items']) : null;

        if ($sectionType === 'proof' && ! is_string($variant) && is_array($loneItem) && blank($loneItem['image'] ?? null)) {
            $variant = 'quote';
        }

        if (! is_string($variant) || preg_match('/^[a-z][a-z0-9-]*$/', $variant) !== 1 || ! view()->exists($view . '--' . $variant)) {
            return $view;
        }

        return $view . '--' . $variant;
    }

    /**
     * A form without an address to send to cannot be submitted, so it is never
     * delivered. Preparing its fragment anyway made the whole page fail.
     *
     * @param  array<array-key, mixed>  $sectionMeta
     */
    private function hasFormAction(array $sectionMeta): bool
    {
        $action = $sectionMeta['action'] ?? null;

        return is_string($action) && filled(PublicUrlSanitizer::sanitize($action));
    }

    private function secondaryImageLoading(): string
    {
        $scope = PublicRenderDataScope::current();
        if ($scope instanceof PublicPageRenderData) {
            return FoundationImageLoadingData::fromRenderData($scope)?->secondaryImageLoading() ?? 'lazy';
        }

        return ResolveFoundationImageLoadingAction::run();
    }

    /**
     * Computes the deferred-fragment placeholder URL for a section type that
     * needs dynamic form delivery. Returns null for every other section type
     * and — as a fail-closed default — when the current render context
     * cannot produce a fragment reference (e.g. no resolved page/site;
     * BuildLayoutBuilderFragmentReferenceAction requires the full frontend
     * context that is always present during a real page render). The Blade
     * views only consume this value without a configured form embed. Match
     * their handle branches before calling this method: preparing an unused
     * fragment reference queries and versions the widget during public Blade
     * rendering, which the public view query guard rejects.
     *
     * Reuses the same reference format layout-builder's own
     * PresentationDeliveryMode::LazyFragment mechanism uses, but the URL
     * points at theme-foundation's own dynamic-form-delivery route rather
     * than the shared `/_fragments/{reference}` route — see
     * FoundationSharedFragmentServiceProvider::registerDynamicFormFragmentRoute() for
     * why a session-bound CSRF token cannot safely be served from the shared
     * route.
     */
    private function resolveFormDeliveryFragmentUrl(string $sectionType): ?string
    {
        if (! in_array($sectionType, self::DYNAMIC_FORM_DELIVERY_SECTION_TYPES, true)) {
            return null;
        }

        $reference = BuildLayoutBuilderFragmentReferenceAction::run($this->containerKey, $this->occurrence, $this->widget);

        if (! is_string($reference) || $reference === '') {
            return null;
        }

        return route('capell-theme-foundation.dynamic-form-fragments.show', ['reference' => $reference], absolute: false);
    }
}
