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
use Carbon\CarbonImmutable;

/**
 * A complete general-purpose site that demonstrates Foundation without
 * exposing theme implementation language to prospective buyers.
 */
final class FoundationDemoContent implements ProvidesThemeDemoContent
{
    private const string BRAND = 'Marrowby Reading Room';

    private const string SUPPORT_EMAIL = 'hello@marrowbyreadingroom.example';

    private const string PHONE = '01632 960 147';

    /** The picture of the building is under CC BY 4.0, which asks for this credit wherever it is shown. */
    private const string HALL_CREDIT = 'Photograph: Tim Sheerman-Chase, cropped.';

    /** @var list<array{day: string, hours: string}> */
    private const array OPENING_HOURS = [
        ['day' => 'Monday', 'hours' => 'Closed'],
        ['day' => 'Tuesday', 'hours' => '10am to 5pm'],
        ['day' => 'Wednesday', 'hours' => '10am to 5pm'],
        ['day' => 'Thursday', 'hours' => '10am to 8pm'],
        ['day' => 'Friday', 'hours' => '10am to 5pm'],
        ['day' => 'Saturday', 'hours' => '10am to 4pm'],
        ['day' => 'Sunday', 'hours' => 'Closed'],
    ];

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
        $this->searchAvailable = CapellCore::isPackageAvailable(RemoveUnavailableThemeDemoSectionsAction::PACKAGE_BY_SECTION['search']);

        $definitions = [
            $this->homepage($themeKey),
            $this->directory($themeKey),
            $this->detail($themeKey),
            $this->contact($themeKey),
            $this->empty($themeKey),
            $this->notFound($themeKey),
            $this->cta($themeKey),
            $this->rooms($themeKey),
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
                    'anchor' => $occurrence === 1 ? $sectionType : sprintf('%s-%d', $sectionType, $occurrence),
                    ...$section,
                ],
            ];
        }

        return $sectionWidgets;
    }

    private function homepage(string $themeKey): ThemeDemoPageDefinition
    {
        $home = '/theme-' . $themeKey;

        return new ThemeDemoPageDefinition(
            surface: 'homepage',
            name: self::BRAND . ' Home',
            title: self::BRAND . ': library, craft studio and meeting room',
            slug: 'theme-' . $themeKey,
            content: '',
            renderData: [
                'summary' => 'A village library, craft studio and meeting room in the old schoolhouse on School Lane, open Tuesday to Saturday.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
                'sections' => [
                    [
                        'type' => 'hero',
                        'heading' => 'A library, craft studio and meeting room for Marrowby',
                        'summary' => 'Borrow a book, throw a pot or hire a room in the old schoolhouse on School Lane. Everyone is welcome, member or not.',
                        'mediaUrl' => SelfHostedDemoMedia::firstScreenUrl('foundation'),
                        'mediaAlt' => 'Wooden reading tables under tall windows, with bookshelves along one side',
                        'actions' => [
                            ['label' => 'See what is on', 'url' => $home . '-directory', 'style' => 'primary'],
                            ['label' => 'Plan a visit', 'url' => $home . '-contact', 'style' => 'secondary'],
                        ],
                    ],
                    [
                        'type' => 'features',
                        'variant' => 'strip',
                        'items' => [
                            ['title' => 'Open', 'summary' => 'Tuesday to Saturday, from 10am'],
                            ['title' => 'Find us', 'summary' => '2 School Lane, Marrowby'],
                            ['title' => 'Membership', 'summary' => '£12 a year, free for under 18s'],
                        ],
                    ],
                    $this->eventsSection($themeKey, limit: 4, pictures: [
                        ['image' => $this->picture('wheel'), 'alt' => 'Two hands shaping clay on a potter\'s wheel'],
                        ['image' => $this->picture('story'), 'alt' => 'The children\'s corner, with low shelves and round seats'],
                        ['image' => $this->picture('clay'), 'alt' => 'Hands pressing a small piece of clay on a studio table'],
                    ]),
                    $this->roomsSection($themeKey),
                    [
                        'type' => 'proof',
                        'variant' => 'quote',
                        'items' => [
                            ['quote' => 'I came in to get out of the rain and left with a library card, a pottery class and three new friends.', 'title' => 'Joan Hartley', 'metric' => 'member since 2019'],
                        ],
                    ],
                    [
                        'type' => 'content-listing',
                        'variant' => 'dated',
                        'anchor' => 'notices',
                        'heading' => 'Notices',
                        'items' => $this->notices($themeKey),
                    ],
                    $this->peopleSection('pale'),
                    $this->joinSection($themeKey),
                ],
            ],
            type: PageTypeEnum::Home,
            layout: LayoutEnum::Home,
        );
    }

    /** @return list<array{title: string, summary: string, publishedDate: string, url?: string}> */
    private function notices(string $themeKey): array
    {
        return [
            ['title' => 'What we mended at the repair café', 'summary' => 'Twelve kettles, nine lamps and one wedding dress went home working.', 'publishedDate' => $this->longDate($this->daysAgo(9)), 'url' => '/theme-' . $themeKey . '-detail'],
            ['title' => 'The kiln has been serviced', 'summary' => 'Firing starts again this week. Pots left before the service are ready to collect.', 'publishedDate' => $this->longDate($this->daysAgo(16))],
            ['title' => 'New large print shelf', 'summary' => 'Sixty titles chosen by our Thursday readers, next to the front desk.', 'publishedDate' => $this->longDate($this->daysAgo(30))],
        ];
    }

    private function directory(string $themeKey): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'directory',
            name: self::BRAND . ' What Is On',
            title: 'What is on',
            slug: 'theme-' . $themeKey . '-directory',
            content: '',
            renderData: [
                'summary' => 'Classes, clubs and repair days at Marrowby Reading Room, with dates, times and prices.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
                'sections' => [
                    [
                        'type' => 'hero',
                        'variant' => 'page',
                        'trail' => [['label' => 'Home', 'url' => '/theme-' . $themeKey]],
                        'heading' => 'What is on',
                        'summary' => 'Classes, clubs and repair days in the old schoolhouse. Turn up unless it says to book.',
                        'actions' => [],
                    ],
                    $this->eventsSection($themeKey, heading: 'Coming up', link: false),
                    $this->searchSection(
                        heading: 'Looking for something else?',
                        summary: 'Search our pages and notices.',
                        results: $this->suggestedSearchResults($themeKey),
                    ),
                    [
                        'type' => 'cta',
                        'heading' => 'Run a class with us',
                        'summary' => 'Tell us what you would like to teach and which evenings suit you. We provide the room and the kettle.',
                        'actions' => [
                            ['label' => 'Send us your idea', 'url' => '/theme-' . $themeKey . '-contact#form', 'style' => 'primary'],
                            ['label' => 'See the rooms', 'url' => '/theme-' . $themeKey . '-rooms', 'style' => 'secondary'],
                        ],
                    ],
                ],
            ],
            layout: LayoutEnum::Results,
        );
    }

    private function detail(string $themeKey): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'detail',
            name: self::BRAND . ' Notice',
            title: 'What we mended at the repair café',
            slug: 'theme-' . $themeKey . '-detail',
            content: '<p>Forty people came through the door on Saturday with something broken under one arm. By four o\'clock most of them had gone home with it working.</p>'
                . '<h2>Kettles first</h2>'
                . '<p>Twelve kettles arrived in the first hour. Nine had a worn switch, which costs less than two pounds to replace. Tom Baird showed three people how to do the next one themselves.</p>'
                . '<h2>The wedding dress</h2>'
                . '<p>Annie Lindqvist spent the afternoon on a dress from 1962 with a torn hem and four missing buttons. The owner\'s granddaughter wears it in June.</p>'
                . '<h2>What we could not mend</h2>'
                . '<p>Two televisions and a very old toaster were past saving. We took them to the recycling centre in Harfield so nobody had to carry them home.</p>'
                . '<p>The next repair café is on ' . $this->longDate($this->nextDay('Saturday', 1)) . ', from 10am to 3pm. It is free and you do not need to book.</p>',
            renderData: [
                'summary' => 'Twelve kettles, nine lamps and one wedding dress went home working from the last repair café.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
                'sections' => [
                    [
                        'type' => 'hero',
                        'variant' => 'page',
                        'trail' => [['label' => 'Home', 'url' => '/theme-' . $themeKey], ['label' => 'Notices', 'url' => '/theme-' . $themeKey . '#notices']],
                        'eyebrow' => $this->longDate($this->daysAgo(9)) . ', by Dev Mistry',
                        'heading' => 'What we mended at the repair café',
                        'summary' => 'Twelve kettles, nine lamps and one wedding dress went home working.',
                        'mediaUrl' => $this->picture('studio'),
                        'mediaAlt' => 'The craft studio, with workbenches, tools and shelves',
                        'actions' => [],
                    ],
                    [
                        'type' => 'content-listing',
                        'variant' => 'dated',
                        'anchor' => 'more-notices',
                        'heading' => 'More notices',
                        'moreUrl' => '/theme-' . $themeKey . '#notices',
                        'moreLabel' => 'All notices',
                        'items' => array_slice($this->notices($themeKey), 1),
                    ],
                    [
                        'type' => 'cta',
                        'heading' => 'Bring something to the next one',
                        'summary' => $this->longDate($this->nextDay('Saturday', 1)) . ', 10am to 3pm. Anything with a plug, a hem or a hinge.',
                        'actions' => [
                            ['label' => 'See what is on', 'url' => '/theme-' . $themeKey . '-directory', 'style' => 'primary'],
                            ['label' => 'Help on the day', 'url' => '/theme-' . $themeKey . '-contact#form', 'style' => 'secondary'],
                        ],
                    ],
                ],
            ],
        );
    }

    private function rooms(string $themeKey): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'rooms',
            name: self::BRAND . ' Rooms',
            title: 'Rooms for hire',
            slug: 'theme-' . $themeKey . '-rooms',
            content: '<h2>What is included</h2>'
                . '<p>Every booking includes tables, chairs, heating and the kitchen next door. Village groups pay half price, and the first hour is free if you are trying a room for the first time.</p>'
                . '<p>Please leave the room as you found it. The caretaker locks up at 10pm.</p>',
            renderData: [
                'summary' => 'Hire the library, craft studio or meeting room by the hour, with tables, chairs and a kitchen included.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
                'sections' => [
                    [
                        'type' => 'hero',
                        'variant' => 'page',
                        'trail' => [['label' => 'Home', 'url' => '/theme-' . $themeKey]],
                        'heading' => 'Rooms for hire',
                        'summary' => 'Three rooms by the hour, for classes, meetings and birthday parties.',
                        'actions' => [],
                    ],
                    [...$this->roomsSection($themeKey), 'heading' => 'Choose a room', 'summary' => null],
                    [
                        'type' => 'cta',
                        'heading' => 'Ask for a date',
                        'summary' => 'Tell us which room, the day and how many people. We answer within two working days.',
                        'actions' => [
                            ['label' => 'Send a message', 'url' => '/theme-' . $themeKey . '-contact#form', 'style' => 'primary'],
                            ['label' => 'Call ' . self::PHONE, 'url' => 'tel:01632960147', 'style' => 'secondary'],
                        ],
                    ],
                ],
            ],
        );
    }

    private function contact(string $themeKey): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'contact',
            name: self::BRAND . ' Visit',
            title: 'About the Reading Room and how to visit',
            slug: 'theme-' . $themeKey . '-contact',
            content: '<h2>A schoolhouse that became a library</h2>'
                . '<p>Marrowby school closed in 1987 and the building stood empty for seven years. In 1994 a group of parents reopened one classroom as a lending library with 900 donated books.</p>'
                . '<p>The second classroom became a craft studio in 2011 and the old staff room is now the meeting room. The building belongs to the village and every shift is covered by a volunteer.</p>',
            renderData: [
                'summary' => 'Opening hours, directions and what to expect at Marrowby Reading Room, in the old schoolhouse on School Lane.',
                'page_image' => 'reading-room/library-1',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
                'sections' => [
                    [
                        'type' => 'hero',
                        'variant' => 'page',
                        'trail' => [['label' => 'Home', 'url' => '/theme-' . $themeKey]],
                        'heading' => 'About the Reading Room and how to visit',
                        'summary' => 'We are in the old schoolhouse at the top of School Lane. You do not need to be a member to come in, read or join a class.',
                        'mediaUrl' => $this->picture('hall'),
                        'mediaAlt' => 'A brick hall with an outside stair and a bench by the door',
                        'credit' => self::HALL_CREDIT,
                        'creditUrl' => 'https://commons.wikimedia.org/wiki/File:The_Pottery_Studio_(Visitor_Centre_and_Gallery),_Watts_Gallery_1.jpg',
                        'licence' => 'CC BY 4.0',
                        'licenceUrl' => 'https://creativecommons.org/licenses/by/4.0/',
                        'actions' => [],
                    ],
                    [
                        'type' => 'opening-hours',
                        'heading' => 'Opening hours',
                        'rows' => self::OPENING_HOURS,
                        'note' => 'We close on bank holidays.',
                        'notesHeading' => 'Before you come',
                        'notes' => [
                            ['title' => 'Getting in', 'description' => 'The side door on School Lane is level and opens at the push of a button. There is an accessible toilet by the library.'],
                            ['title' => 'With children', 'description' => 'The children\'s corner is open all day. Under eights need an adult with them.'],
                            ['title' => 'With a dog', 'description' => 'Dogs on a lead are welcome in the library, but not in the craft studio.'],
                        ],
                    ],
                    [
                        'type' => 'features',
                        'heading' => 'How to find us',
                        'items' => [
                            ['title' => 'By bus', 'summary' => 'The 14 from Harfield stops at the end of School Lane every half hour.'],
                            ['title' => 'By car', 'summary' => 'Park at the village hall, two minutes away. It is free after 9am.'],
                            ['title' => 'By bike', 'summary' => 'There are six stands under cover beside the front door.'],
                        ],
                    ],
                    [
                        ...$this->formSection(
                            heading: 'Send us a message',
                            summary: 'We answer within two working days. You can also call ' . self::PHONE . '.',
                        ),
                        'anchor' => 'form',
                    ],
                    [
                        'type' => 'features',
                        'variant' => 'questions',
                        'tone' => 'pale',
                        'heading' => 'Common questions',
                        'items' => [
                            ['title' => 'Do I have to join to borrow a book?', 'summary' => 'Yes, but it takes two minutes at the desk. Anyone under 18 joins free.'],
                            ['title' => 'Can I bring my own lunch?', 'summary' => 'Yes. There are tables in the courtyard and a kettle in the kitchen. Please keep food away from the bookshelves.'],
                            ['title' => 'How do I become a volunteer?', 'summary' => 'Send us a message with the days you are free. New volunteers do two shifts beside someone who knows the desk.'],
                        ],
                    ],
                ],
            ],
            layout: LayoutEnum::System,
        );
    }

    private function empty(string $themeKey): ThemeDemoPageDefinition
    {
        $heading = $this->searchAvailable ? 'Nothing matches that search' : 'Nothing on this subject yet';

        return new ThemeDemoPageDefinition(
            surface: 'empty',
            name: self::BRAND . ' No Results',
            title: $heading,
            slug: 'theme-' . $themeKey . '-empty',
            content: '',
            renderData: [
                'summary' => $heading . '. See what is on, or ask at the desk.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
                'sections' => [
                    [
                        'type' => 'hero',
                        'variant' => 'page',
                        'trail' => [['label' => 'Home', 'url' => '/theme-' . $themeKey]],
                        'heading' => $heading,
                        'summary' => 'Try a shorter word, or ask us and we will point you to the right shelf.',
                        'actions' => [
                            ['label' => 'See what is on', 'url' => '/theme-' . $themeKey . '-directory', 'style' => 'primary'],
                            ['label' => 'Ask us', 'url' => '/theme-' . $themeKey . '-contact#form', 'style' => 'secondary'],
                        ],
                    ],
                    $this->searchSection(
                        heading: 'Try another search',
                        summary: 'Search by class, room or subject.',
                        results: [],
                        query: 'night classes',
                    ),
                ],
            ],
        );
    }

    private function notFound(string $themeKey): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'not-found',
            name: self::BRAND . ' 404',
            title: 'We cannot find that page',
            slug: 'theme-' . $themeKey . '-404',
            content: '',
            renderData: [
                'summary' => 'The page may have moved. See what is on or go back to the home page.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
                'sections' => [
                    [
                        'type' => 'hero',
                        'variant' => 'page',
                        'heading' => 'We cannot find that page',
                        'summary' => 'It may have moved, or the address may have a typing mistake.',
                        'actions' => [
                            ['label' => 'Go to the home page', 'url' => '/theme-' . $themeKey, 'style' => 'primary'],
                            ['label' => 'See what is on', 'url' => '/theme-' . $themeKey . '-directory', 'style' => 'secondary'],
                        ],
                    ],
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
            name: self::BRAND . ' Membership',
            title: 'Join as a member',
            slug: 'theme-' . $themeKey . '-cta',
            content: '',
            renderData: [
                'summary' => 'Membership of Marrowby Reading Room is £12 a year, and free for anyone under 18.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
                'sections' => [
                    [
                        'type' => 'hero',
                        'variant' => 'page',
                        'trail' => [['label' => 'Home', 'url' => '/theme-' . $themeKey]],
                        'heading' => 'Join as a member',
                        'summary' => 'Membership is £12 a year and free for anyone under 18. It pays for books, clay and the heating.',
                        'mediaUrl' => $this->picture('clay'),
                        'mediaAlt' => 'Hands pressing a small piece of clay on a studio table',
                        'actions' => [
                            ['label' => 'Fill in the form', 'url' => '#form', 'style' => 'primary'],
                            ['label' => 'Plan a visit first', 'url' => '/theme-' . $themeKey . '-contact', 'style' => 'secondary'],
                        ],
                    ],
                    [
                        'type' => 'features',
                        'heading' => 'What members get',
                        'items' => [
                            ['title' => 'Eight books at a time', 'summary' => 'Keep them for four weeks, and longer if nobody is waiting.'],
                            ['title' => 'Two pounds off every class', 'summary' => 'Pottery, book binding, sewing and drawing.'],
                            ['title' => 'A say in what we do', 'summary' => 'Members vote on new shelves and new classes each March.'],
                        ],
                    ],
                    [
                        ...$this->formSection(
                            heading: 'Join today',
                            summary: 'Send your name and email. Pay at the desk when you collect your card.',
                            formKey: 'foundation-membership',
                        ),
                        'anchor' => 'form',
                    ],
                    $this->peopleSection('pale'),
                ],
            ],
        );
    }

    /**
     * @param  list<array{image: string|null, alt: string}>  $pictures
     * @return array<string, mixed>
     */
    private function eventsSection(string $themeKey, string $heading = 'What is on', ?int $limit = null, array $pictures = [], bool $link = true): array
    {
        $home = '/theme-' . $themeKey;
        $events = [
            ['title' => 'Story time for under fives', 'summary' => 'Saturday, 10.30am. Free, no need to book.', 'date' => $this->nextDay('Saturday')->toDateString()],
            ['title' => 'Pottery evening', 'summary' => 'Thursday, 6pm to 8pm. £8, or £6 for members, clay included.', 'date' => $this->nextDay('Thursday', 1)->toDateString()],
            ['title' => 'Repair café', 'summary' => 'Saturday, 10am to 3pm. Bring anything with a plug, a hem or a hinge.', 'date' => $this->nextDay('Saturday', 1)->toDateString(), 'url' => $home . '-detail'],
            ['title' => 'Book group', 'summary' => 'Wednesday, 7pm. New readers welcome, even if you did not finish it.', 'date' => $this->nextDay('Wednesday', 2)->toDateString()],
            ['title' => 'Drawing for beginners', 'summary' => 'Tuesday, 2pm to 4pm. £5, paper and pencils included.', 'date' => $this->nextDay('Tuesday', 3)->toDateString()],
            ['title' => 'Village history talk', 'summary' => 'Thursday, 7pm. Free, with tea in the interval.', 'date' => $this->nextDay('Thursday', 3)->toDateString()],
        ];
        usort($events, fn (array $first, array $second): int => $first['date'] <=> $second['date']);

        return [
            'type' => 'content-listing',
            'variant' => 'dated',
            'heading' => $heading,
            'items' => $limit === null ? $events : array_slice($events, 0, $limit),
            ...($link ? ['moreUrl' => $home . '-directory', 'moreLabel' => 'All dates'] : []),
            ...($pictures === [] ? [] : ['pictures' => $pictures]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function roomsSection(string $themeKey): array
    {
        $roomsUrl = '/theme-' . $themeKey . '-rooms';

        return [
            'type' => 'features',
            'tone' => 'pale',
            'heading' => 'Rooms for hire',
            'summary' => 'Village groups pay half price.',
            'items' => [
                ['title' => 'Library', 'summary' => 'Seats 40 for a talk after 5pm. £18 an hour.', 'image' => $this->picture('library'), 'image_alt' => 'Bookshelves beside readers at a long table', 'url' => $roomsUrl, 'link_label' => 'Hire the library'],
                ['title' => 'Craft studio', 'summary' => 'Benches for 12, two wheels and a kiln. £15 an hour.', 'image' => $this->picture('studio'), 'image_alt' => 'Workbenches, tools and shelves in the craft studio', 'url' => $roomsUrl, 'link_label' => 'Hire the craft studio'],
                ['title' => 'Meeting room', 'summary' => 'A table for 8 and a screen. £10 an hour.', 'image' => $this->picture('meeting'), 'image_alt' => 'White chairs round a wooden table by the window', 'url' => $roomsUrl, 'link_label' => 'Hire the meeting room'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function peopleSection(string $tone): array
    {
        return [
            'type' => 'features',
            'variant' => 'people',
            'tone' => $tone,
            'heading' => 'Who you will meet',
            'summary' => 'Thirty volunteers keep the doors open. These four run the rooms.',
            'items' => [
                ['title' => 'Ruth Okafor', 'summary' => 'Library'],
                ['title' => 'Dev Mistry', 'summary' => 'Repair café'],
                ['title' => 'Annie Lindqvist', 'summary' => 'Craft studio'],
                ['title' => 'Tom Baird', 'summary' => 'Building and bookings'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function joinSection(string $themeKey): array
    {
        return [
            'type' => 'cta',
            'heading' => 'Become a member for £12 a year',
            'summary' => 'Borrow eight books at a time and pay less for every class. Under 18s join free.',
            'actions' => [
                ['label' => 'Join as a member', 'url' => '/theme-' . $themeKey . '-cta', 'style' => 'primary'],
                ['label' => 'Give an hour instead', 'url' => '/theme-' . $themeKey . '-contact#form', 'style' => 'secondary'],
            ],
        ];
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
            'placeholder' => 'Search the Reading Room',
            'query' => $query,
            'results' => $results,
        ];
    }

    /** @return list<array{title: string, summary: string, pageSlug: string}> */
    private function suggestedSearchResults(string $themeKey): array
    {
        return [
            ['title' => 'What we mended at the repair café', 'pageSlug' => 'theme-' . $themeKey . '-detail', 'summary' => 'Twelve kettles, nine lamps and one wedding dress.'],
            ['title' => 'Rooms for hire', 'pageSlug' => 'theme-' . $themeKey . '-rooms', 'summary' => 'Three rooms by the hour, with prices.'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formSection(string $heading, string $summary, string $formKey = 'foundation'): array
    {
        return BuildThemeDemoFormSectionAction::run(
            themeKey: $formKey,
            heading: $heading,
            summary: $summary,
            fallbackUrl: 'mailto:' . self::SUPPORT_EMAIL,
            fallbackLabel: 'Email the Reading Room',
            successMessage: 'Thank you. We have your message and will answer within two working days.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function navigation(string $themeKey): array
    {
        $home = '/theme-' . $themeKey;

        return [
            'brandName' => self::BRAND,
            'brandUrl' => $home,
            'notice' => 'Something broken? Bring it to our next repair café.',
            'noticeLabel' => 'See what is on',
            'noticeUrl' => $home . '-directory',
            'items' => [
                ['label' => 'What is on', 'url' => $home . '-directory'],
                ['label' => 'Visit', 'url' => $home . '-contact'],
                ['label' => 'Rooms for hire', 'url' => $home . '-rooms'],
                ['label' => 'Notices', 'url' => $home . '#notices'],
            ],
            'ctaLabel' => 'Join us',
            'ctaUrl' => $home . '-cta',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function footer(string $themeKey): array
    {
        $home = '/theme-' . $themeKey;

        return [
            'brandName' => self::BRAND,
            'summary' => 'A library, craft studio and meeting room run by volunteers from the village.',
            'columns' => [
                [
                    'heading' => 'Find us',
                    'lines' => ['2 School Lane', 'Marrowby', 'MB4 2RR'],
                    'links' => [
                        ['label' => 'Plan a visit', 'url' => $home . '-contact'],
                    ],
                ],
                [
                    'heading' => 'Opening hours',
                    'hours' => [
                        ['day' => 'Tuesday to Friday', 'hours' => '10am to 5pm'],
                        ['day' => 'Thursday late', 'hours' => 'until 8pm'],
                        ['day' => 'Saturday', 'hours' => '10am to 4pm'],
                        ['day' => 'Sunday and Monday', 'hours' => 'Closed'],
                    ],
                    'links' => [],
                ],
                [
                    'heading' => 'Talk to us',
                    'links' => [
                        ['label' => self::PHONE, 'url' => 'tel:01632960147'],
                        ['label' => 'Send an email', 'url' => 'mailto:' . self::SUPPORT_EMAIL],
                        ['label' => 'Send a message', 'url' => $home . '-contact#form'],
                    ],
                ],
                [
                    'heading' => 'Join in',
                    'links' => [
                        ['label' => 'What is on', 'url' => $home . '-directory'],
                        ['label' => 'Rooms for hire', 'url' => $home . '-rooms'],
                        ['label' => 'Membership', 'url' => $home . '-cta'],
                    ],
                ],
            ],
            'legal' => 'Marrowby Reading Room is run by its members.',
        ];
    }

    private function picture(string $name): ?string
    {
        return SelfHostedDemoMedia::poolUrl('reading-room', $name, 1);
    }

    /** The coming weekday, a number of weeks on, so the dates in a new demo are always ahead. */
    private function nextDay(string $weekday, int $weeks = 0): CarbonImmutable
    {
        return CarbonImmutable::today()->next($weekday)->addWeeks($weeks);
    }

    private function daysAgo(int $days): CarbonImmutable
    {
        return CarbonImmutable::today()->subDays($days);
    }

    private function longDate(CarbonImmutable $date): string
    {
        return $date->format('l j F');
    }
}
