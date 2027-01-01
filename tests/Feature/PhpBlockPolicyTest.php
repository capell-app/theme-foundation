<?php

declare(strict_types=1);

use Capell\FoundationTheme\Testing\AssertsPublicThemeOutputSafety;
use Capell\FoundationTheme\Tests\Fixtures\ThemePhpBlockBaselineCounts;
use PHPUnit\Framework\ExpectationFailedException;

uses(AssertsPublicThemeOutputSafety::class);

/*
 * Every theme package keeps the number of `@php` blocks it had when it was reviewed
 * (`ThemePhpBlockBaselineCounts::FROZEN_BASELINE_COUNTS`), or fewer. Each block is a place
 * where a public view could start to read the database or to decide things.
 */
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
            'HeadingTag',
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
