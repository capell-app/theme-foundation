<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions;

use Capell\Core\Actions\FirstRun\ResolveGuidedSetupStateAction;
use Capell\Core\Actions\SetupPageUrlsAction;
use Capell\Core\Enums\LayoutEnum;
use Capell\Core\Models\Language;
use Capell\Core\Models\Layout;
use Capell\Core\Models\Page;
use Capell\Core\Models\PageUrl;
use Capell\Core\Models\Site;
use Capell\Core\Models\Translation;
use Capell\Core\Support\Creator\PageCreator;
use Capell\LayoutBuilder\Enums\ActionLinkEnum;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\Creator\TypeCreator;
use Capell\LayoutBuilder\Support\LayoutModelRegistrar;
use Capell\LayoutBuilder\Support\LayoutWidgetData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;
use RuntimeException;

/**
 * Gives a new brochure site a homepage worth showing: a hero with an image and a button, a short
 * "what we do" section, an image beside a few lines of copy and a closing call to action. The hero
 * shows the home page's title and hero text and "what we do" is the page's content, so editing the
 * page changes what visitors see; the rest are ordinary widgets the visual editor edits. The buttons
 * lead to a Contact page made alongside, so every link on the page works. The copy is plain
 * placeholder text a small business rewrites.
 *
 * It runs once, when an install finishes, and only on a home page nobody has touched: a single
 * brochure site, on its first install, whose home page still shows the installer's welcome line
 * and whose Home layout still holds only the page content. Demo content, a second site, an edited home page or a
 * layout a person has saved all leave it alone, and so does a homepage it has already filled.
 */
final class SeedStarterHomepageAction
{
    use AsFake;
    use AsObject;

    public const string SITE_TYPE = 'marketing';

    public const string HERO_KEY = 'starter-hero';

    public const string STORY_KEY = 'starter-story';

    public const string CALL_TO_ACTION_KEY = 'starter-call-to-action';

    public const array WIDGET_KEYS = [self::HERO_KEY, self::STORY_KEY, self::CALL_TO_ACTION_KEY];

    private const string HERO_IMAGE = 'first-screen.webp';

    private const string STORY_IMAGE = 'default/detail-1.webp';

    /** Whether the homepage was filled. */
    public function handle(): bool
    {
        LayoutModelRegistrar::register();

        $layout = Layout::query()->where('key', LayoutEnum::Home->value)->first();

        if (! $layout instanceof Layout || ! $this->layoutIsUntouched($layout)) {
            return false;
        }

        $home = $this->placeholderHome($layout);

        $site = $home?->site;

        if (! $home instanceof Page || ! $site instanceof Site || Widget::query()->whereIn('key', self::WIDGET_KEYS)->exists()) {
            return false;
        }

        // Every capell:install fires the event. A site an earlier first install already marked is a re-run, and a
        // Contact page that already exists is someone's own: the starter page never takes it over.
        if (ResolveGuidedSetupStateAction::isFreshInstall($site) || $this->hasContactPage($site)) {
            return false;
        }

        DB::transaction(function () use ($home, $layout, $site): void {
            $languages = $this->languages($home);
            $contact = $this->contactPage($site, $languages);
            // A plain link: a page link looks its address up while the page renders, which public rendering refuses.
            $contactUrl = PageUrl::query()
                ->where('pageable_type', $contact->getMorphClass())
                ->where('pageable_id', $contact->id)
                ->value('url');
            $contactAction = [
                'type' => ActionLinkEnum::Link->value,
                'url' => is_string($contactUrl) && $contactUrl !== '' ? $contactUrl : '/contact',
            ];

            $this->pageCopy($home, $languages);
            $this->widget(self::HERO_KEY, 'hero', $languages, [
                'page_copy' => true,
                'heading_size' => 'h1',
                'padding' => ['xl'],
                'actions' => [[...$contactAction, 'label' => __('capell-theme-foundation::starter.hero_button')]],
            ], self::HERO_IMAGE);
            $this->widget(self::STORY_KEY, 'story', $languages, ['padding' => ['lg'], 'reverse_order' => true], self::STORY_IMAGE);
            $this->widget(self::CALL_TO_ACTION_KEY, 'call_to_action', $languages, [
                'align' => 'center',
                'padding' => ['xl'],
                'background_color' => 'light-gray',
                'actions' => [[...$contactAction, 'label' => __('capell-theme-foundation::starter.call_to_action_button')]],
            ]);

            $containers = $layout->containers ?? [];

            // The installer's hero band shows the home page's own placeholder line, which the starter hero replaces.
            if ($this->isPlaceholderHeroBand($containers['hero'] ?? null)) {
                unset($containers['hero']);
            }

            data_set($containers, 'main.widgets', [
                ['widget_key' => self::HERO_KEY],
                // The hero already shows the title.
                ['widget_key' => 'page-content', 'occurrence' => 1, 'meta' => ['page_content' => ['content']]],
                ['widget_key' => self::STORY_KEY],
                ['widget_key' => self::CALL_TO_ACTION_KEY],
            ]);

            // An installer write names no one, so first run still treats the homepage as untouched.
            $layout->stopUserstamping();
            $layout->forceFill(['containers' => $containers])->save();
            $layout->startUserstamping();
        });

        return true;
    }

    /** The Home layout as the installer left it: only the page content in its main area, never saved by a person. */
    private function layoutIsUntouched(Layout $layout): bool
    {
        $containers = $layout->containers;

        if (! is_array($containers) || ! is_array($containers['main'] ?? null) || $layout->getAttribute('updated_by') !== null) {
            return false;
        }

        $widgets = $containers['main']['widgets'] ?? null;

        return is_array($widgets)
            && count($widgets) === 1
            && LayoutWidgetData::key(LayoutWidgetData::normalize(reset($widgets))) === 'page-content';
    }

    /** The hero container Layout Builder's setup adds: nothing but its default hero widget, never rearranged. */
    private function isPlaceholderHeroBand(mixed $container): bool
    {
        $widgets = is_array($container) ? ($container['widgets'] ?? null) : null;

        return is_array($widgets)
            && count($widgets) === 1
            && LayoutWidgetData::key(LayoutWidgetData::normalize(reset($widgets))) === 'hero';
    }

    /**
     * The one home page on the Home layout, when it belongs to a brochure site and still carries
     * the installer's welcome line in every language.
     */
    private function placeholderHome(Layout $layout): ?Page
    {
        $pages = Page::query()->where('layout_id', $layout->getKey())->with(['site', 'translations'])->limit(2)->get();

        if ($pages->count() !== 1) {
            return null;
        }

        $home = $pages->first();

        if (! $home instanceof Page
            || ! Page::query()->whereKey($home->getKey())->homePage()->exists()
            || ! $home->site instanceof Site
            || data_get($home->site->meta, 'install_suite') !== self::SITE_TYPE
            || $home->translations->isEmpty()) {
            return null;
        }

        foreach ($home->translations as $translation) {
            if (! $translation instanceof Translation
                || $translation->content !== sprintf('<p>Welcome to %s</p>', $translation->title)) {
                return null;
            }
        }

        return $home;
    }

    private function hasContactPage(Site $site): bool
    {
        return Page::withTrashed()->where('site_id', $site->id)->where('name', __('capell-theme-foundation::starter.contact_title'))->exists()
            || PageUrl::query()->where('site_id', $site->id)->where('url', '/contact')->exists();
    }

    /** @return Collection<int, Language> */
    private function languages(Page $home): Collection
    {
        return Language::query()->whereKey($home->translations->pluck('language_id')->all())->orderBy('id')->get();
    }

    /** @param  Collection<int, Language>  $languages */
    private function contactPage(Site $site, Collection $languages): Page
    {
        $translations = [];

        foreach ($languages as $language) {
            $translations[$language->code] = [
                'title' => __('capell-theme-foundation::starter.contact_title', [], $language->code),
                'content' => __('capell-theme-foundation::starter.contact_content', [], $language->code),
                'slug' => 'contact',
                'meta' => ['description' => __('capell-theme-foundation::starter.contact_meta_description', [], $language->code)],
            ];
        }

        $page = resolve(PageCreator::class)->createPage([
            'name' => __('capell-theme-foundation::starter.contact_title'),
            'translations' => $translations,
        ], $site, $languages);

        throw_unless($page instanceof Page, RuntimeException::class, 'The starter Contact page did not resolve to a Capell page.');

        SetupPageUrlsAction::run($page);

        return $page;
    }

    /**
     * The starter copy goes on the home page itself, in the fields an author edits.
     *
     * @param  Collection<int, Language>  $languages
     */
    private function pageCopy(Page $home, Collection $languages): void
    {
        foreach ($home->translations as $translation) {
            if (! $translation instanceof Translation) {
                continue;
            }

            $code = $languages->firstWhere('id', $translation->language_id)?->code;
            $meta = is_array($translation->meta) ? $translation->meta : [];
            $translation->update([
                'title' => __('capell-theme-foundation::starter.hero_title', ['site' => $translation->title], $code),
                'content' => '<h2>' . e(__('capell-theme-foundation::starter.services_title', [], $code)) . '</h2>'
                    . __('capell-theme-foundation::starter.services_content', [], $code),
                'meta' => [...$meta, 'hero' => __('capell-theme-foundation::starter.hero_content', [], $code)],
            ]);
        }
    }

    /**
     * A widget marked `page_copy` gets blank copy of its own.
     *
     * @param  Collection<int, Language>  $languages
     * @param  array<string, mixed>  $meta
     */
    private function widget(string $key, string $copy, Collection $languages, array $meta, ?string $image = null): Widget
    {
        $widget = Widget::query()->create([
            'key' => $key,
            'name' => __('capell-theme-foundation::starter.' . $copy . '_name'),
            'blueprint_id' => resolve(TypeCreator::class)->defaultWidgetType()->getKey(),
            'meta' => $meta,
        ]);

        $pageCopy = ($meta['page_copy'] ?? false) === true;

        foreach ($languages as $language) {
            $widget->translations()->create([
                'language_id' => $language->getKey(),
                // Public rendering needs the row even when it is blank: without one it looks the copy up again.
                'title' => $pageCopy ? '' : __('capell-theme-foundation::starter.' . $copy . '_title', [], $language->code),
                'content' => $pageCopy ? '' : __('capell-theme-foundation::starter.' . $copy . '_content', [], $language->code),
            ]);
        }

        if ($image !== null) {
            $path = dirname(__DIR__, 2) . '/publishes/demo-media/' . $image;
            // capell-security-scan: local-stream reads an image shipped in this package's publishes folder
            [$width, $height] = getimagesize($path) ?: [null, null];

            $widget->addMedia($path)
                ->preservingOriginal()
                ->withCustomProperties(array_filter(['width' => $width, 'height' => $height]))
                ->toMediaCollection('image');
        }

        return $widget;
    }
}
