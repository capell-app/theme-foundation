<?php

declare(strict_types=1);

use Capell\FoundationTheme\Testing\AssertsPublicThemeOutputSafety;
use Capell\FoundationTheme\Tests\Fixtures\ThemePhpBlockBaselineCounts;
use PHPUnit\Framework\ExpectationFailedException;

uses(AssertsPublicThemeOutputSafety::class);

/*
 * Wave 1.2 frozen baseline snapshot: `grep -ro '@php' packages/theme-<slug>/resources/views | wc -l`
 * per theme package, captured 2026-07-05. Counts may only decrease from
 * here — `AssertsPublicThemeOutputSafety::assertPhpBlockPolicy()` asserts
 * each theme's current count against its frozen baseline via
 * `assertLessThanOrEqual()`. Original sum across all 19 theme packages was
 * 402 (programme doc's verified-current-state section); Wave 4a's
 * editorial-publishing level-up (editorial, magazine, blog) raised
 * several themes' counts as designed new sections landed, moving the sum
 * to 453. Wave 4b's archive-directory level-up for showreel (cinema
 * archive signature widgets: video-preview-grid, jury-score-matrix,
 * archive-wall-index, time-capsule-browser, plus variants) raised its
 * count from 15 to 31, moving the sum to 469. Wave 4b's archive-directory
 * level-up for submissions (arcade cabinet signature widgets:
 * card-shuffle-grid, metadata-facet-wall, featured-today-banner,
 * winners-ledger-table, submission-pulse, infinite-scroll-depth-pressure,
 * plus variants) raised its count from 18 to 31, moving the sum to 482.
 * Wave 4b's archive-directory level-up for brutalist (field station
 * signature widgets: seeded irregular-index-grid stagger, archive-calendar
 * variant, time-capsule-browser, plus sibling variants) raised its count
 * from 16 to 29, moving the sum to 495. Wave 4b's archive-directory
 * level-up for awards (assay office signature widgets: conic-gradient
 * voting-status gauge + data-deadline countdown, newest-nominees carousel
 * variant, previous-winners table-to-cards compact variant,
 * nominee-heat-map, award-countdown-ticker, time-capsule-browser, plus
 * sibling variants) raised its count from 18 to 34, moving the sum to 511.
 * Wave 4c's portfolio-gallery level-up for saas (stagger
 * launch-sequence signature widgets: launch-sequence-hero, category-
 * navigation-grid, website-examples-grid, paid-templates-upsell,
 * launch-cta-sequence -- five `--sequence` sidecar variants) raised its
 * count from 16 to 24, moving the sum to 519. Wave 4c's portfolio-gallery
 * level-up for catalogue (tessellation grid signature widgets:
 * taxonomy-grid-browser, latest-designs-showcase, editor-picks-curated,
 * faq-archives-accordion, collection-cta-browse, plus sibling variants)
 * raised its count from 17 to 29, moving the sum to 531. Wave 4c's
 * portfolio-gallery level-up for portfolio (filmstrip scrubbing signature
 * widgets: filmstrip-project-showcase, discipline-carousel-browse,
 * process-notes-timeline, credits-grid-roster, next-project-cta, plus
 * sibling variants) raised its count from 17 to 36, moving the sum to 550.
 * Wave 4c's portfolio-gallery level-up for curated (lightbox reel
 * signature widgets: curation-feed-grid, lightbox-carousel-viewer,
 * best-of-views-carousel, source-metadata-credits, next-item-lightbox-cta,
 * plus sibling variants) raised its count from 16 to 24, moving the sum
 * to 558. Wave 4c's free-pair §D level-up for foundation itself
 * (pricing-value-spectrum, faq-search-discovery, changelog-stream,
 * stats-display-band, plus a "form--encouraging" helpful-form-hints
 * variant, each with sibling variants) raised its baseline from 94 to
 * 110 — the pre-existing 94 already undercounted the live tree by 6
 * (drift from earlier waves that never updated this snapshot; the true
 * pre-Wave-4c count was 100), so this entry both corrects that drift and
 * adds this wave's 10 new `@php` blocks, moving the sum to 574. Wave 4c's
 * portfolio-gallery level-up for agency (salon gallery wall signature
 * widgets: featured-portfolios-hero parallax float, filter-taxonomies-grid,
 * portfolio-grid-gallery-wall varied deterministic spans, awarded-profiles-
 * spotlight gold/silver/bronze tiers, education-upsell-cta, each a `--`
 * sidecar variant of an existing section) raised its count from 19 to 31,
 * moving the sum to 586. Wave 4c's portfolio-gallery level-up for
 * minimalist (scatter light table signature widgets: browse-panels-scatter,
 * style-type-categories-scattered, latest-showcase-organic, sponsor-space-
 * floating, random-best-of-cta, each a `--` sidecar variant of an existing
 * section, crc32-seeded rotation/offset/z-index) raised its count from 17
 * to 25, moving the sum to 594. Wave 4c's free-pair §D level-up for
 * liquid-glass (glassmorphism showcase signature widgets:
 * glass-feature-card, translucent-stat-band, layered-depth-hero,
 * refraction-grid, floating-glass-nav, each with an inline `variant`-key
 * branch rather than a sidecar view, since layout-native themes have no
 * `VariantViewSectionRenderer` seam) raised its count from 12 to 20, moving
 * the sum to 602. Wave 4c's portfolio-gallery level-up for directory
 * (roster sorting signature widgets: directory-hero-roster count-up stats,
 * role-filters-toolbar multi-select facet checkboxes, portfolio-grid-cards
 * filter target, resume-resources-sidebar, curated-lists-cta, each a `--`
 * sidecar variant of an existing section) raised its count from 19 to 35,
 * moving the sum to 618. Wave 6's new docs/KB theme, docs
 * (layout-native; seven bespoke capell.widget.docs.* widgets:
 * doc-tree-sidebar, in-article-toc-scroll-spy, search-spotlight-hero,
 * version-changelog-surfaces, api-reference-parameter-table,
 * callout-admonition-system, feedback-footer, each with an inline
 * `variant`-key branch rather than a sidecar view, since layout-native
 * themes have no `VariantViewSectionRenderer` seam, plus its header/footer
 * chrome) added a new entry at 13, moving the sum to 631. Wave 5's new local-services
 * theme, business (layout-native; eight bespoke capell.widget.business.*
 * widgets: service-area-map-grid, before-after-comparison,
 * emergency-availability-banner, quote-path-stepper,
 * accreditation-insurance-strips, review-proof-wall, pricing-guide-table,
 * team-on-the-road-cards, each with an inline `variant`-key branch rather
 * than a sidecar view, since layout-native themes have no
 * `VariantViewSectionRenderer` seam) added a new entry at 10, moving the
 * sum to 651. A follow-up fix completing submissions's missing
 * time-capsule-browser signature widget (base view + `--cabinet` sidecar
 * variant, matching the mechanic already shipped on showreel, brutalist,
 * and awards) raised its count from 31 to 35, moving the sum to 655.
 * The 2026-07-10 recursive scanner repair then corrected Foundation from
 * 110 to 114, Liquid Glass from 20 to 19, Platform from 20 to 21, and the
 * renamed Docs entry to Knowledge at 13, moving the true fleet total to
 * 659 without adding a new Blade block. The 2026-07-14 Foundation commercial
 * pass then added nine reviewed preparation-only blocks across shared chrome,
 * component states, URL sanitisation, and widget render data. That moved
 * Foundation from 116 to 125 and the current fleet baseline from 676 to 685.
 * The directory widget-parity pass then ratcheted directory DOWN from
 * 36 to 31: its generic widget shim moved to a typed resolver action, and the
 * duplicated role-filters-toolbar markup collapsed into one shared Blade
 * component. That moves the fleet baseline from 685 to 680. The 2026-08-27
 * reconciliation then recorded the already-merged URL-sanitisation and
 * theme-surface changes that had not updated this shared fixture: business
 * 10->17, curated 25->32, foundation 125->172, knowledge 13->14, and
 * showreel 32->35, moving the current fleet baseline to 745. Retiring the
 * Photography theme (PR #782 consolidated it into Brutalist, which kept the
 * approved direction as its `magazine-masthead` preset) removed that theme's
 * whole 19-block entry from the frozen snapshot, but the paired total below
 * was left at 745 — so this cross-check, not the ratchet, is what went red:
 * 745 - 19 = 726. No Blade block changed. Future changes still ratchet only
 * downward from these reconciled values. The theme cut of 2026-12-10
 * dropped the removed themes' entries (726 to 262); no kept count changed.
 * The redesigns of 2026-12-24 brought it to 256: Foundation gained eight in
 * its new sections, Blog lost ten, Platform three and Business one.
 */
it('confirms the frozen baseline snapshot sums to the programme-verified total of 256', function (): void {
    expect(array_sum(ThemePhpBlockBaselineCounts::FROZEN_BASELINE_COUNTS))->toBe(256);
});

it('keeps each theme package within its frozen @php block baseline', function (): void {
    $repositoryRoot = dirname(__DIR__, 4);

    // theme-foundation and theme-platform render
    // live-pipeline chrome (app shell, header/footer, shared components)
    // whose @php blocks legitimately call Frontend:: — the same call this
    // trait's DB-query checks already carve out as safe for that class of
    // view. theme-foundation's app.blade.php additionally checks
    // Route::has() for the frontend-authoring beacon route, and its content
    // component calls GetPageVariablesAction::run() to prep translation
    // variables — both pure, non-persisting reads, not database queries.
    // app.blade.php also calls Language::directionForCode() to resolve the
    // <html dir> attribute when no language is resolved. That static maps a
    // language tag to 'rtl'/'ltr' from an in-class constant list: no database
    // access, no container resolution, no persistence. The instance form
    // ($language->direction()) reads only an already-hydrated meta attribute.
    // ResolvePageContentStructureAction reads only attributes and a loaded blueprint.
    // ResolveListedTextAction reads a loaded translation and an answer settled while the list loaded.
    // Business's WidgetContent and ReviewScore read what the owner filled in from the widget's own
    // data (trimmed words, rows with content, a number between 0 and 5): no query, nothing is saved.
    // Every other theme keeps the base whitelist only.
    $additionalWhitelistedStaticCallPrefixesByTheme = [
        'foundation' => [
            'AssetComponentEnum',
            'Blaze',
            'BuildArticleListItemsAction',
            'BuildAssetBannerItemsAction',
            'BuildBannerImageRenderDataAction',
            'BuildHeroRailItemsRenderDataAction',
            'BuildPageContentRenderDataAction',
            'CapellLayoutManager',
            // Reads the date an owner typed for a listed item.
            'Carbon',
            'ContainerAlignmentEnum',
            'ContentStructure',
            'DefaultColorEnum',
            'Frontend',
            'GetLayoutContainerWidthAction',
            'GetPageVariablesAction',
            'GetWidgetContainerWidthAction',
            'Image',
            'Language',
            'LayoutWidgetData',
            'OpaqueWidgetReference',
            'PageChildrenComponent',
            'PageContentComponent',
            'PageLatestComponent',
            'PageSiblingsComponent',
            'PublicModelMeta',
            'PublicUrlSanitizer',
            'RenderableTypeEnum',
            'RenderHookLocation',
            'RenderHookRegistry',
            'ResolveFoundationThemeTokensAction',
            'ResolveListedTextAction',
            'ResolveLoadedLayoutContainerBackgroundImageAction',
            'ResolveLoadedWidgetBackgroundImageAction',
            'ResolvePageContentStructureAction',
            'ResolveRenderableComponentAction',
            'ResolveSafeCssColorTokenAction',
            'ResolveThemeFormEmbedDataAction',
            'ResolveWidgetBackgroundImageUrlAction',
            'ResponsiveAssetLayoutOptions',
            'ResponsiveVisibilityEnum',
            'Route',
            'SiteLogos',
            'SlotComponent',
            // Reads which header and footer the page is drawn with.
            'ThemeChrome',
            'WidgetComponentEnum',
            // Reads in the layout that is already loaded which widget comes first.
            'WidgetOpensPageAction',
        ],
        'business' => ['PublicUrlSanitizer', 'ReviewScore', 'WidgetContent'],
        'platform' => ['Frontend', 'LayoutChromeContent', 'SectionContent', 'SectionTone', 'ProductPanel', 'StageTimetable', 'BarChart'],
        'knowledge' => ['Frontend', 'LayoutChromeContent', 'PageHead', 'PageTree', 'PictureLinks'],
    ];

    foreach (ThemePhpBlockBaselineCounts::FROZEN_BASELINE_COUNTS as $themeSlug => $frozenBaselineCount) {
        $viewsDirectory = $repositoryRoot . '/packages/theme-' . $themeSlug . '/resources/views';

        $this->assertPhpBlockPolicy(
            $viewsDirectory,
            $frozenBaselineCount,
            $additionalWhitelistedStaticCallPrefixesByTheme[$themeSlug] ?? [],
        );
    }
});

it('scans blade views nested more than two directories deep', function (): void {
    $fixtureDirectory = sys_get_temp_dir() . '/capell-theme-safety-' . bin2hex(random_bytes(8));
    $nestedDirectory = $fixtureDirectory . '/components/display/deep';

    mkdir($nestedDirectory, 0777, true);
    file_put_contents($nestedDirectory . '/unsafe.blade.php', '<div data-model="should-be-detected"></div>');

    try {
        expect(function () use ($fixtureDirectory): void {
            $this->assertThemeOutputMetadataIsSafe($fixtureDirectory, 'fixture-package');
        })
            ->toThrow(ExpectationFailedException::class, 'data-model');
    } finally {
        unlink($nestedDirectory . '/unsafe.blade.php');
        rmdir($nestedDirectory);
        rmdir($fixtureDirectory . '/components/display');
        rmdir($fixtureDirectory . '/components');
        rmdir($fixtureDirectory);
    }
});
