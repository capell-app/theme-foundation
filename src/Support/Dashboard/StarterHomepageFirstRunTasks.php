<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support\Dashboard;

use Capell\Admin\Actions\Pages\ResolvePageEditorProviderAction;
use Capell\Admin\Contracts\Dashboard\FirstRunTaskContributor;
use Capell\Admin\Data\Dashboard\FirstRunTaskContextData;
use Capell\Admin\Data\Dashboard\FirstRunTaskData;
use Capell\Admin\Filament\Resources\Pages\PageResource;
use Capell\Admin\Support\Pages\PageLayoutEditAccess;
use Capell\Core\Actions\FirstRun\BuildGuidedSetupSpecAction;
use Capell\Core\Actions\GetEditPageResourceUrlAction;
use Capell\Core\Actions\ResolveImageSourceDataAction;
use Capell\Core\Data\ImageSourceData;
use Capell\Core\Models\Page;
use Capell\Core\Support\Permissions\SiteAccess;
use Capell\FoundationTheme\Actions\SeedStarterHomepageAction;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\LayoutWidgetData;
use Override;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Two first steps on the home page that setup made: change the headline and swap the photo.
 *
 * Each is ticked by comparing what the page shows now with what setup put there, so saving the page for
 * another reason ticks nothing. A home page without the starter hero has neither step.
 */
final class StarterHomepageFirstRunTasks implements FirstRunTaskContributor
{
    #[Override]
    public function tasks(FirstRunTaskContextData $context): array
    {
        $home = SiteAccess::forActor($context->actor)->query(Page::class)
            ->with(['site', 'layout', 'blueprint', 'translations'])
            ->whereKey($context->homePageId)
            ->first();

        if (! $home instanceof Page || ! $this->showsStarterHero($home) || ! PageResource::canEdit($home)) {
            return [];
        }

        $hero = Widget::query()->with('media')->where('key', SeedStarterHomepageAction::HERO_KEY)->first();
        $setupHeadlines = $this->setupHeadlines($home);

        if (! $hero instanceof Widget || $setupHeadlines === []) {
            return [];
        }

        // A task goes to the words it asks for: into the visual editor where there is one.
        $url = resolve(ResolvePageEditorProviderAction::class)->editorUrl($home) ?? GetEditPageResourceUrlAction::run($home);
        $headline = $this->headline($home, $hero);
        $tasks = [$this->task('headline', $headline !== null && ! in_array($headline, $setupHeadlines, true), $url)];

        // The photo belongs to the layout, which an Author or an Editor may not change.
        if (PageLayoutEditAccess::allows($context->actor, $home, $home->layout)) {
            $tasks[] = $this->task('photo', $this->hasOwnPhoto($hero), $url);
        }

        return $tasks;
    }

    private function showsStarterHero(Page $home): bool
    {
        $widgets = data_get($home->layout?->getAttribute('containers'), 'main.widgets');

        return is_array($widgets) && array_any(
            $widgets,
            static fn (mixed $widget): bool => LayoutWidgetData::key(LayoutWidgetData::normalize($widget)) === SeedStarterHomepageAction::HERO_KEY,
        );
    }

    /**
     * The headlines nobody chose: the install's, which stays until the site is published, and guided setup's, which
     * is the site's name. None where setup has not run.
     *
     * @return list<string>
     */
    private function setupHeadlines(Page $home): array
    {
        foreach ((array) data_get($home->site?->meta, 'guided_setup.spec.pages', []) as $page) {
            if (is_array($page) && ($page['slug'] ?? null) === BuildGuidedSetupSpecAction::HOME_SLUG) {
                return array_values(array_filter([
                    $this->words($page['title'] ?? null),
                    $this->words($home->site?->name),
                    $this->words(data_get($home->site?->meta, SeedStarterHomepageAction::HEADLINE_META_KEY)),
                ], is_string(...)));
            }
        }

        return [];
    }

    /** The headline in the site's own language: the hero's, or the page's title where the hero has none. */
    private function headline(Page $home, Widget $hero): ?string
    {
        $language = $home->site?->language_id;

        return $this->words($hero->translations()->where('language_id', $language)->first()?->getAttribute('title'))
            ?? $this->words($home->translations->firstWhere('language_id', $language)?->getAttribute('title'));
    }

    private function hasOwnPhoto(Widget $hero): bool
    {
        // A source of its own is kept, empty, after its picture is taken away, so only one that gives a picture counts.
        return ResolveImageSourceDataAction::run($hero->getMeta('image_source')) instanceof ImageSourceData
            || $hero->getMedia('image')->contains(static fn (Media $media): bool => ! in_array($media->file_name, SeedStarterHomepageAction::HERO_FILE_NAMES, true));
    }

    private function words(mixed $text): ?string
    {
        $words = is_string($text) ? trim(html_entity_decode(strip_tags($text), ENT_QUOTES)) : '';

        return $words === '' ? null : $words;
    }

    private function task(string $key, bool $complete, ?string $url): FirstRunTaskData
    {
        return new FirstRunTaskData(
            key: $key,
            title: (string) __('capell-theme-foundation::starter.task_' . $key . '_title'),
            consequence: (string) __('capell-theme-foundation::starter.task_' . $key . '_consequence'),
            actionLabel: (string) __('capell-theme-foundation::starter.task_' . $key . '_action'),
            complete: $complete,
            url: $url,
        );
    }
}
