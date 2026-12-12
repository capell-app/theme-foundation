<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support\Demo;

use Capell\Core\Enums\LayoutEnum;
use Capell\Core\Enums\PageTypeEnum;
use Capell\Core\Facades\CapellCore;
use Capell\FoundationTheme\Actions\BuildThemeDemoFormSectionAction;
use Capell\FoundationTheme\Actions\RemoveUnavailableThemeDemoSectionsAction;
use Capell\FoundationTheme\Contracts\ProvidesThemeDemoContent;
use Capell\FoundationTheme\Enums\FoundationSectionWidgetComponentEnum;
use Capell\FoundationTheme\Support\SearchSwitch;

/**
 * A complete general-purpose site that demonstrates Foundation without
 * exposing theme implementation language to prospective buyers.
 */
final class FoundationDemoContent implements ProvidesThemeDemoContent
{
    private const string BRAND = 'Field Office';

    private const string SUPPORT_EMAIL = 'hello@fieldoffice.example';

    /**
     * Search is optional. Without it the installer drops the search sections, so links and copy
     * point at the browsable collection instead of a search box that is not there.
     */
    private bool $searchAvailable = true;

    /**
     * @return array<int, ThemeDemoPageDefinition>
     */
    public function definitions(string $themeKey, string $themeName, string $baseUrl): array
    {
        $media = ThemeDemoMedia::groupedForTheme($themeKey);
        $this->searchAvailable = CapellCore::isPackageAvailable(RemoveUnavailableThemeDemoSectionsAction::PACKAGE_BY_SECTION['search']);

        $definitions = [
            $this->homepage($themeKey, $media),
            $this->directory($themeKey, $media),
            $this->detail($themeKey, $media),
            $this->contact($themeKey),
            $this->empty($themeKey),
            $this->notFound($themeKey),
            $this->cta($themeKey),
            $this->walkThrough($themeKey),
        ];

        return array_map(
            $this->withLayoutBuilderComposition(...),
            $definitions,
        );
    }

    private function withLayoutBuilderComposition(ThemeDemoPageDefinition $definition): ThemeDemoPageDefinition
    {
        $sectionWidgets = $this->sectionWidgets($definition);
        $containerWidgets = [];
        $pageContentInserted = false;

        foreach ($sectionWidgets as $sectionWidget) {
            $containerWidgets[] = [
                'widget_key' => $sectionWidget['key'],
                'occurrence' => 1,
            ];

            if ($sectionWidget['type'] === 'hero') {
                $containerWidgets[] = $this->pageContentWidgetReference(afterHero: true);
                $pageContentInserted = true;
            }
        }

        if (! $pageContentInserted) {
            $contentPosition = ($sectionWidgets[0]['type'] ?? null) === 'navigation' ? 1 : 0;
            array_splice($containerWidgets, $contentPosition, 0, [$this->pageContentWidgetReference(afterHero: false)]);
        }

        $widgets = [['method' => 'pageContentWidget']];

        foreach ($sectionWidgets as $sectionWidget) {
            $widgets[] = [
                'method' => 'bespokeContentWidget',
                'args' => [
                    $sectionWidget['key'],
                    $sectionWidget['name'],
                    $sectionWidget['component'],
                    $sectionWidget['meta'],
                ],
            ];
        }

        return new ThemeDemoPageDefinition(
            surface: $definition->surface,
            name: $definition->name,
            title: $definition->title,
            slug: $definition->slug,
            content: $definition->content,
            renderData: $definition->renderData,
            type: $definition->type,
            layout: $definition->layout,
            containers: ['main' => ['widgets' => $containerWidgets]],
            widgets: $widgets,
        );
    }

    /**
     * Keep the portable page copy after Foundation's hero, which owns the page title,
     * and show the title only when no hero precedes it.
     *
     * @return array{widget_key: string, occurrence: int, meta: array{page_content: list<string>}}
     */
    private function pageContentWidgetReference(bool $afterHero): array
    {
        return [
            'widget_key' => 'page-content',
            'occurrence' => 1,
            'meta' => ['page_content' => $afterHero ? ['content'] : ['title', 'content']],
        ];
    }

    /**
     * @return list<array{type: string, key: string, name: string, component: string, meta: array<string, mixed>}>
     */
    private function sectionWidgets(ThemeDemoPageDefinition $definition): array
    {
        $sectionWidgets = [];
        $occurrences = [];
        $sections = $definition->sections();

        if (is_array($navigation = $definition->renderData['navigation'] ?? null)) {
            array_unshift($sections, ['type' => 'navigation', ...$navigation]);
        }

        if (is_array($footer = $definition->renderData['footer'] ?? null)) {
            $sections[] = ['type' => 'footer', ...$footer];
        }

        foreach ($sections as $section) {
            $sectionType = $section['type'] ?? null;

            if (! is_string($sectionType)) {
                continue;
            }

            $component = FoundationSectionWidgetComponentEnum::fromSectionType($sectionType);

            if (! $component instanceof FoundationSectionWidgetComponentEnum) {
                continue;
            }

            $occurrences[$sectionType] = ($occurrences[$sectionType] ?? 0) + 1;
            $occurrence = $occurrences[$sectionType];

            $sectionWidgets[] = [
                'type' => $sectionType,
                'key' => sprintf('foundation-%s-%s-%d', $sectionType, $definition->surface, $occurrence),
                'name' => sprintf('Foundation %s (%s)', ucfirst($sectionType), $definition->surface),
                'component' => $component->value,
                'meta' => [
                    ...$section,
                    'anchor' => $occurrence === 1 ? $sectionType : sprintf('%s-%d', $sectionType, $occurrence),
                ],
            ];
        }

        return $sectionWidgets;
    }

    /**
     * @param  array{hero: list<string>, listing: list<string>, detail: list<string>, proof: list<string>, contact: list<string>, cta: list<string>}  $media
     */
    private function homepage(string $themeKey, array $media): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'homepage',
            name: self::BRAND . ' Home',
            title: self::BRAND . ' | Practical places, plainly made',
            slug: 'theme-' . $themeKey,
            content: $this->prose(
                'Practical places, plainly made',
                'We help small organisations turn overlooked spaces into useful, welcoming places.',
            ),
            renderData: [
                'summary' => 'Field Office is a small research and design practice for community spaces, shared workshops, and useful public rooms.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
                'sections' => [
                    $this->heroSection(
                        eyebrow: 'Research and spatial practice',
                        heading: 'Practical places, plainly made',
                        summary: 'We help small organisations understand a place, agree what matters, and make the next useful change.',
                        primaryLabel: 'Start a conversation',
                        primaryUrl: 'theme-' . $themeKey . '-contact',
                        secondaryLabel: 'Explore our field notes',
                        secondaryUrl: '#content-listing',
                        primaryIsPath: true,
                    ),
                    $this->featuresSection(
                        heading: 'What we work on',
                        summary: 'Focused support for teams making shared places work harder and feel better.',
                    ),
                    $this->searchSection(
                        heading: 'Find a useful field note',
                        summary: 'Search our practical notes on briefs, walk-throughs, workshops, and handovers.',
                        results: $this->suggestedSearchResults($themeKey),
                    ),
                    $this->contentListingSection(
                        heading: 'Notes from the field',
                        summary: 'Short, practical guidance drawn from the questions we hear most often.',
                        media: $media,
                        themeKey: $themeKey,
                    ),
                    $this->proofSection(
                        heading: 'A clear way of working',
                        summary: 'Enough structure to keep a project moving, without turning it into a process exercise.',
                    ),
                    $this->paginationSection(
                        currentPage: 1,
                        totalPages: 1,
                    ),
                    $this->ctaSection(
                        heading: 'Have a place with potential?',
                        summary: 'Tell us what is changing, who the place is for, and what needs to work better.',
                        primaryLabel: 'Tell us about it',
                        primaryUrl: 'theme-' . $themeKey . '-contact',
                        secondaryLabel: 'See how we work',
                        secondaryUrl: '#proof',
                        primaryIsPath: true,
                    ),
                ],
            ],
            type: PageTypeEnum::Home,
            layout: LayoutEnum::Home,
        );
    }

    /**
     * @param  array{hero: list<string>, listing: list<string>, detail: list<string>, proof: list<string>, contact: list<string>, cta: list<string>}  $media
     */
    private function directory(string $themeKey, array $media): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'directory',
            name: self::BRAND . ' Field Notes',
            title: 'Field notes | ' . self::BRAND,
            slug: 'theme-' . $themeKey . '-directory',
            content: $this->prose(
                'Useful notes for shared places',
                'Browse practical guidance for planning, testing, adapting, and caring for community spaces.',
            ),
            renderData: [
                'summary' => $this->searchAvailable
                    ? 'A searchable collection of practical notes for teams responsible for shared spaces.'
                    : 'A collection of practical notes for teams responsible for shared spaces.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
                'sections' => [
                    $this->heroSection(
                        eyebrow: 'Field notes',
                        heading: 'Useful notes for shared places',
                        summary: $this->searchAvailable
                            ? 'Search by topic or browse the complete collection, from the first walk-through to a useful handover.'
                            : 'Browse the complete collection, from the first walk-through to a useful handover.',
                        primaryLabel: $this->searchAvailable ? 'Search the notes' : 'Browse the notes',
                        primaryUrl: $this->searchAvailable ? '#search' : '#content-listing',
                        secondaryLabel: 'Discuss a project',
                        secondaryUrl: 'theme-' . $themeKey . '-contact',
                        secondaryIsPath: true,
                    ),
                    $this->searchSection(
                        heading: 'Search the field notes',
                        summary: 'Try a place type, project stage, or practical question.',
                        results: $this->suggestedSearchResults($themeKey),
                    ),
                    $this->contentListingSection(
                        heading: 'All field notes',
                        summary: 'The newest notes appear first. Every note is written to be used, shared, and adapted.',
                        media: $media,
                        themeKey: $themeKey,
                    ),
                    $this->paginationSection(
                        currentPage: 1,
                        totalPages: 1,
                    ),
                    $this->ctaSection(
                        heading: 'Need a note we have not written?',
                        summary: 'Send us the question. If a useful answer already exists, we will point you to it.',
                        primaryLabel: $this->searchAvailable ? 'Search the notes' : 'Browse the notes',
                        primaryUrl: $this->searchAvailable ? '#search' : '#content-listing',
                        secondaryLabel: 'Ask Field Office',
                        secondaryUrl: 'theme-' . $themeKey . '-contact',
                        secondaryIsPath: true,
                    ),
                ],
            ],
            layout: LayoutEnum::Results,
        );
    }

    /**
     * @param  array{hero: list<string>, listing: list<string>, detail: list<string>, proof: list<string>, contact: list<string>, cta: list<string>}  $media
     */
    private function detail(string $themeKey, array $media): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'detail',
            name: self::BRAND . ' Field Note',
            title: 'A practical brief for a shared workshop | ' . self::BRAND,
            slug: 'theme-' . $themeKey . '-detail',
            content: $this->prose(
                'A practical brief for a shared workshop',
                'Start with the people, activities, constraints, and decisions the space needs to support.',
            ),
            renderData: [
                'summary' => 'A short guide to writing a workshop brief that helps a team make useful decisions without fixing the answer too early.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
                'sections' => [
                    $this->heroSection(
                        eyebrow: 'Field note',
                        heading: 'A practical brief for a shared workshop',
                        summary: 'A useful brief names the decisions ahead, the people involved, and the evidence the team still needs.',
                        primaryLabel: 'Discuss your brief',
                        primaryUrl: '#form',
                        secondaryLabel: 'Back to all field notes',
                        secondaryUrl: 'theme-' . $themeKey . '-directory',
                        secondaryIsPath: true,
                        media: $media,
                        mediaKey: 'detail',
                        mediaAlt: 'A shared worktable prepared for a planning session',
                    ),
                    $this->featuresSection(
                        heading: 'Three things the brief should make clear',
                        summary: 'Keep it short enough to use and specific enough to guide the next decision.',
                    ),
                    $this->formSection(
                        heading: 'Bring us your working brief',
                        summary: 'Share the project stage and the decision that feels hardest to make next.',
                    ),
                    $this->ctaSection(
                        heading: 'Keep exploring the field notes',
                        summary: 'Find practical guidance for site visits, workshops, prototypes, and handovers.',
                        primaryLabel: 'Browse all field notes',
                        primaryUrl: 'theme-' . $themeKey . '-directory',
                        secondaryLabel: $this->searchAvailable ? 'Search the collection' : 'Ask Field Office',
                        secondaryUrl: $this->searchAvailable ? 'theme-' . $themeKey . '-directory#search' : 'theme-' . $themeKey . '-contact',
                        primaryIsPath: true,
                        secondaryIsPath: true,
                    ),
                ],
            ],
        );
    }

    private function walkThrough(string $themeKey): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'walk-through',
            name: self::BRAND . ' Walk-through',
            title: 'Planning a useful first walk-through',
            slug: 'theme-' . $themeKey . '-walk-through',
            content: '<p>Walk the route with someone who opens the building and someone visiting for the first time. Ask each person where they stop, what they carry, and which signs they rely on.</p>'
                . '<p>Mark those stops on a floor plan. Before leaving, agree which observation to check on the next visit and who will follow it up.</p>',
            renderData: [
                'summary' => 'Prompts for looking, listening, and recording what matters on a site visit.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
            ],
        );
    }

    private function contact(string $themeKey): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'contact',
            name: self::BRAND . ' Contact',
            title: 'Tell us about the place | ' . self::BRAND,
            slug: 'theme-' . $themeKey . '-contact',
            content: $this->prose(
                'Tell us about the place',
                'Share what is changing, who uses the space, and what needs to work better.',
            ),
            renderData: [
                'summary' => 'A simple first conversation for teams considering a new brief, a workshop, or a small spatial change.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
                'sections' => [
                    $this->heroSection(
                        eyebrow: 'Project enquiries',
                        heading: 'Tell us about the place',
                        summary: 'Use the form below or write to ' . self::SUPPORT_EMAIL . '. A short, unfinished outline is enough to begin.',
                        primaryLabel: 'Start the enquiry',
                        primaryUrl: '#form',
                        secondaryLabel: 'Write by email',
                        secondaryUrl: 'mailto:' . self::SUPPORT_EMAIL,
                    ),
                    $this->formSection(
                        heading: 'Start with what you know',
                        summary: 'Tell us about the place, the people involved, and the next decision ahead.',
                    ),
                    $this->featuresSection(
                        heading: 'What happens next',
                        summary: 'A calm first step, with no requirement for a finished brief.',
                    ),
                    $this->ctaSection(
                        heading: 'Looking for practical guidance first?',
                        summary: 'The field notes cover many of the questions that come up before a project begins.',
                        primaryLabel: $this->searchAvailable ? 'Search the field notes' : 'Browse the field notes',
                        primaryUrl: 'theme-' . $themeKey . '-directory' . ($this->searchAvailable ? '#search' : ''),
                        secondaryLabel: $this->searchAvailable ? 'Browse all notes' : 'Back to the homepage',
                        secondaryUrl: 'theme-' . $themeKey . ($this->searchAvailable ? '-directory' : ''),
                        primaryIsPath: true,
                        secondaryIsPath: true,
                    ),
                ],
            ],
            layout: LayoutEnum::System,
        );
    }

    private function empty(string $themeKey): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'empty',
            name: self::BRAND . ' No Results',
            title: $this->emptyHeading() . ' | ' . self::BRAND,
            slug: 'theme-' . $themeKey . '-empty',
            content: $this->prose(
                $this->emptyHeading(),
                $this->searchAvailable
                    ? 'Try a broader topic, clear the search, or send us the question directly.'
                    : 'Browse the complete collection, or send us the question directly.',
            ),
            renderData: [
                'summary' => $this->emptyHeading() . '. ' . ($this->searchAvailable
                    ? 'Try a broader topic or browse the complete collection.'
                    : 'Browse the complete collection or send us the question.'),
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
                'sections' => [
                    $this->heroSection(
                        eyebrow: $this->searchAvailable ? 'Search results' : 'Field notes',
                        heading: $this->emptyHeading(),
                        summary: $this->searchAvailable
                            ? 'Try a place type, a project stage, or a broader practical question.'
                            : 'This topic has no notes yet. The complete collection covers briefs, walk-throughs, workshops, and handovers.',
                        primaryLabel: 'Browse all field notes',
                        primaryUrl: 'theme-' . $themeKey . '-directory',
                        secondaryLabel: 'Back to the homepage',
                        secondaryUrl: 'theme-' . $themeKey,
                        primaryIsPath: true,
                        secondaryIsPath: true,
                    ),
                    $this->searchSection(
                        heading: 'Try another search',
                        summary: 'Search by place, activity, project stage, or decision.',
                        results: [],
                        query: 'night shifts',
                    ),
                    $this->ctaSection(
                        heading: 'Still looking for an answer?',
                        summary: 'Send us the question. We will share a useful starting point if we have one.',
                        primaryLabel: 'Ask Field Office',
                        primaryUrl: 'theme-' . $themeKey . '-contact',
                        secondaryLabel: 'Browse all notes',
                        secondaryUrl: 'theme-' . $themeKey . '-directory',
                        primaryIsPath: true,
                        secondaryIsPath: true,
                    ),
                ],
            ],
        );
    }

    private function emptyHeading(): string
    {
        return $this->searchAvailable ? 'No field notes match that search' : 'No field notes on this topic yet';
    }

    private function notFound(string $themeKey): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'not-found',
            name: self::BRAND . ' 404',
            title: 'That page could not be found | ' . self::BRAND,
            slug: 'theme-' . $themeKey . '-404',
            content: $this->prose(
                'That page could not be found',
                $this->searchAvailable
                    ? 'The link may be out of date. Search the field notes or return to the homepage.'
                    : 'The link may be out of date. Browse the field notes or return to the homepage.',
            ),
            renderData: [
                'summary' => $this->searchAvailable
                    ? 'That page may have moved. Search the field notes or return to a familiar starting point.'
                    : 'That page may have moved. Browse the field notes or return to a familiar starting point.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
                'sections' => [
                    $this->heroSection(
                        eyebrow: '404',
                        heading: 'That page could not be found',
                        summary: $this->searchAvailable
                            ? 'The link may be out of date. Search the field notes or head back to the homepage.'
                            : 'The link may be out of date. Browse the field notes or head back to the homepage.',
                        primaryLabel: $this->searchAvailable ? 'Search the field notes' : 'Browse the field notes',
                        primaryUrl: 'theme-' . $themeKey . '-directory' . ($this->searchAvailable ? '#search' : ''),
                        secondaryLabel: 'Back to the homepage',
                        secondaryUrl: 'theme-' . $themeKey,
                        primaryIsPath: true,
                        secondaryIsPath: true,
                    ),
                    $this->ctaSection(
                        heading: 'Find your way back',
                        summary: 'Browse the complete collection or tell us what you were hoping to find.',
                        primaryLabel: 'Browse all field notes',
                        primaryUrl: 'theme-' . $themeKey . '-directory',
                        secondaryLabel: 'Ask Field Office',
                        secondaryUrl: 'theme-' . $themeKey . '-contact',
                        primaryIsPath: true,
                        secondaryIsPath: true,
                    ),
                ],
            ],
            type: PageTypeEnum::NotFound,
            layout: LayoutEnum::System,
        );
    }

    private function cta(string $themeKey): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'cta',
            name: self::BRAND . ' Start A Project',
            title: 'Start with a site conversation | ' . self::BRAND,
            slug: 'theme-' . $themeKey . '-cta',
            content: $this->prose(
                'Start with a site conversation',
                'Bring the context, the people involved, and the decision that needs to become clearer.',
            ),
            renderData: [
                'summary' => 'A focused first step for organisations planning a shared space, workshop, or practical change.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
                'sections' => [
                    $this->heroSection(
                        eyebrow: 'Start a project',
                        heading: 'Start with a site conversation',
                        summary: 'We begin with the place as it is, the people who use it, and the next decision that matters.',
                        primaryLabel: 'Tell us about the place',
                        primaryUrl: '#form',
                        secondaryLabel: 'Read the field notes',
                        secondaryUrl: 'theme-' . $themeKey . '-directory',
                        secondaryIsPath: true,
                    ),
                    $this->featuresSection(
                        heading: 'A useful first phase',
                        summary: 'Clear outputs that help a team agree what to do next.',
                    ),
                    $this->formSection(
                        heading: 'Tell us what is changing',
                        summary: 'An outline is enough. Share the place, the people, and the decision ahead.',
                    ),
                    $this->ctaSection(
                        heading: 'Prefer to explore first?',
                        summary: 'Browse practical notes from earlier site visits, workshops, and handovers.',
                        primaryLabel: 'Browse all field notes',
                        primaryUrl: 'theme-' . $themeKey . '-directory',
                        secondaryLabel: $this->searchAvailable ? 'Search the notes' : 'Ask Field Office',
                        secondaryUrl: $this->searchAvailable ? 'theme-' . $themeKey . '-directory#search' : 'theme-' . $themeKey . '-contact',
                        primaryIsPath: true,
                        secondaryIsPath: true,
                    ),
                ],
            ],
        );
    }

    /**
     * @param  array{hero: list<string>, listing: list<string>, detail: list<string>, proof: list<string>, contact: list<string>, cta: list<string>}  $media
     * @return array<string, mixed>
     */
    private function heroSection(
        string $eyebrow,
        string $heading,
        string $summary,
        string $primaryLabel,
        string $primaryUrl,
        string $secondaryLabel,
        string $secondaryUrl,
        bool $primaryIsPath = false,
        bool $secondaryIsPath = false,
        ?array $media = null,
        ?string $mediaKey = null,
        ?string $mediaAlt = null,
    ): array {
        $section = [
            'type' => 'hero',
            'eyebrow' => $eyebrow,
            'heading' => $heading,
            'summary' => $summary,
            'actions' => [
                ['label' => $primaryLabel, 'url' => $primaryIsPath ? '/' . $primaryUrl : $primaryUrl, 'style' => 'primary'],
                ['label' => $secondaryLabel, 'url' => $secondaryIsPath ? '/' . $secondaryUrl : $secondaryUrl, 'style' => 'secondary'],
            ],
        ];

        if (is_array($media) && is_string($mediaKey)) {
            $section['mediaUrl'] = $media[$mediaKey][0] ?? $media['hero'][0];
            $section['mediaAlt'] = $mediaAlt;
        }

        return $section;
    }

    /**
     * @param  list<array{title: string, summary: string, pageSlug: string}>  $results
     * @return array<string, mixed>
     */
    private function searchSection(string $heading, string $summary, array $results, string $query = ''): array
    {
        return [
            'type' => 'search',
            'heading' => $heading,
            'summary' => $summary,
            'action' => resolve(SearchSwitch::class)->resultsUrl(),
            'placeholder' => 'Search field notes and projects',
            'query' => $query,
            'results' => $results,
        ];
    }

    /** @return list<array{title: string, summary: string, pageSlug: string}> */
    private function suggestedSearchResults(string $themeKey): array
    {
        return [
            ['title' => 'A practical brief for a shared workshop', 'pageSlug' => 'theme-' . $themeKey . '-detail', 'summary' => 'Frame the people, activities, constraints, and decisions before fixing the answer.'],
            ['title' => 'Planning a useful first walk-through', 'pageSlug' => 'theme-' . $themeKey . '-walk-through', 'summary' => 'A short set of prompts for looking, listening, and recording what matters.'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function paginationSection(int $currentPage, int $totalPages): array
    {
        return [
            'type' => 'pagination',
            'heading' => 'More field notes',
            'summary' => 'Page ' . $currentPage . ' of ' . $totalPages . '.',
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'baseUrl' => '/field-notes',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formSection(string $heading, string $summary): array
    {
        return BuildThemeDemoFormSectionAction::run(
            themeKey: 'foundation',
            heading: $heading,
            summary: $summary,
            fallbackUrl: 'mailto:' . self::SUPPORT_EMAIL,
            fallbackLabel: 'Email Field Office',
            successMessage: 'Thanks — Field Office has received your enquiry.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function featuresSection(string $heading, string $summary): array
    {
        return [
            'type' => 'features',
            'heading' => $heading,
            'summary' => $summary,
            'items' => [
                ['title' => 'Understand the place', 'summary' => 'Walk, listen, map what is already useful, and notice where everyday activity gets harder than it should.'],
                ['title' => 'Make decisions together', 'summary' => 'Turn competing needs into a brief that gives the team a clear way to choose.'],
                ['title' => 'Test the smallest useful change', 'summary' => 'Use drawings, mock-ups, and short trials before committing time and budget too early.'],
            ],
        ];
    }

    /**
     * @param  array{hero: list<string>, listing: list<string>, detail: list<string>, proof: list<string>, contact: list<string>, cta: list<string>}  $media
     * @return array<string, mixed>
     */
    private function contentListingSection(string $heading, string $summary, array $media, string $themeKey): array
    {
        $images = array_values(array_unique(array_merge($media['listing'], $media['proof'])));

        $entries = [
            // Only the first note has a demo page; the others render as cards without a link.
            ['title' => 'A practical brief for a shared workshop', 'summary' => 'Start with the people, activities, constraints, and decisions the room needs to support.', 'url' => '/theme-' . $themeKey . '-detail'],
            ['title' => 'Planning a useful first walk-through', 'summary' => 'A compact set of prompts for looking, listening, and recording what matters.'],
            ['title' => 'Questions to ask before the brief', 'summary' => 'Surface assumptions early and give every stakeholder a clearer role in the next decision.'],
        ];

        $items = [];

        foreach ($entries as $index => $entry) {
            $items[] = [
                ...$entry,
                'image' => $images[$index % max(count($images), 1)] ?? null,
                'imageAlt' => $entry['title'],
            ];
        }

        return [
            'type' => 'content-listing',
            'heading' => $heading,
            'summary' => $summary,
            'items' => $items,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function proofSection(string $heading, string $summary): array
    {
        return [
            'type' => 'proof',
            'heading' => $heading,
            'summary' => $summary,
            'items' => [
                ['title' => 'An open brief', 'summary' => 'A short working document that records what matters without pretending every answer is known.'],
                ['title' => 'A visible decision trail', 'summary' => 'Simple records help new voices join the work and keep earlier choices understandable.'],
                ['title' => 'A practical handover', 'summary' => 'The people caring for the place receive useful drawings, priorities, and next steps.'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function ctaSection(
        string $heading,
        string $summary,
        string $primaryLabel,
        string $primaryUrl,
        string $secondaryLabel,
        string $secondaryUrl,
        bool $primaryIsPath = false,
        bool $secondaryIsPath = false,
    ): array {
        return [
            'type' => 'cta',
            'heading' => $heading,
            'summary' => $summary,
            'actions' => [
                ['label' => $primaryLabel, 'url' => $primaryIsPath ? '/' . $primaryUrl : $primaryUrl, 'style' => 'primary'],
                ['label' => $secondaryLabel, 'url' => $secondaryIsPath ? '/' . $secondaryUrl : $secondaryUrl, 'style' => 'secondary'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function navigation(string $themeKey): array
    {
        $homeUrl = '/theme-' . $themeKey;

        return [
            'brandName' => self::BRAND,
            'items' => [
                ['label' => 'Work', 'url' => $homeUrl . '#features'],
                ['label' => 'Field notes', 'url' => $homeUrl . '-directory'],
                ['label' => 'Approach', 'url' => $homeUrl . '#proof'],
                ['label' => 'Contact', 'url' => $homeUrl . '-contact'],
            ],
            'ctaLabel' => 'Start a project',
            'ctaUrl' => $homeUrl . '-contact',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function footer(string $themeKey): array
    {
        $homeUrl = '/theme-' . $themeKey;

        return [
            'brandName' => self::BRAND,
            'summary' => 'Research and practical design support for community spaces, shared workshops, and useful public rooms.',
            'columns' => [
                [
                    'heading' => 'Explore',
                    'links' => [
                        ['label' => 'How we work', 'url' => $homeUrl . '#proof'],
                        ['label' => 'Field notes', 'url' => $homeUrl . '-directory'],
                    ],
                ],
                [
                    'heading' => 'Contact',
                    'links' => [
                        ['label' => 'Start a conversation', 'url' => 'mailto:' . self::SUPPORT_EMAIL],
                        ['label' => self::SUPPORT_EMAIL, 'url' => 'mailto:' . self::SUPPORT_EMAIL],
                    ],
                ],
            ],
        ];
    }

    private function prose(string $heading, string $summary): string
    {
        return sprintf('<h2>%s</h2><p>%s</p>', e($heading), e($summary));
    }
}
