<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions;

use Capell\Core\Actions\FirstRun\ResolveGuidedSetupStateAction;
use Capell\Core\Enums\LayoutEnum;
use Capell\Core\Models\Language;
use Capell\Core\Models\Layout;
use Capell\Core\Models\Page;
use Capell\Core\Models\Site;
use Capell\Core\Models\Translation;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\Creator\TypeCreator;
use Capell\LayoutBuilder\Support\LayoutModelRegistrar;
use Capell\LayoutBuilder\Support\LayoutWidgetData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

/**
 * Gives a new brochure site a homepage worth showing: a hero with an image, then the page's own
 * content. Both show the home page's title, hero text and content, so guided setup and anybody
 * editing the page change what visitors see. Until then visitors read that the site is being
 * prepared: the page promises nothing the business has not said and links to no other page.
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

    /** A desk by a window: it suits any business, where the picture that opens this theme's own sample shows a library. */
    public const string HERO_IMAGE = 'default/proof-1.webp';

    /** What the starter picture is called in the media library: the one of today first, then the one older sites have. */
    public const array HERO_FILE_NAMES = ['desk-by-a-window.webp', 'first-screen.webp'];

    /** Where the site keeps the headline this action wrote, so the first steps can tell it from the owner's. */
    public const string HEADLINE_META_KEY = 'starter_headline';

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

        if (! $home instanceof Page || ! $site instanceof Site || Widget::query()->where('key', self::HERO_KEY)->exists()) {
            return false;
        }

        // Every capell:install fires the event. A site an earlier first install already marked is a re-run.
        if (ResolveGuidedSetupStateAction::isFreshInstall($site)) {
            return false;
        }

        DB::transaction(function () use ($home, $site, $layout): void {
            $languages = $this->languages($home);
            $this->pageCopy($home, $languages);
            $this->rememberHeadline($site, $home);
            $this->hero($languages);

            $containers = $layout->containers ?? [];

            // The installer's hero band shows the home page's own placeholder line, which the starter hero replaces.
            if ($this->isPlaceholderHeroBand($containers['hero'] ?? null)) {
                unset($containers['hero']);
            }

            data_set($containers, 'main.widgets', [
                ['widget_key' => self::HERO_KEY],
                // The hero already shows the title.
                ['widget_key' => 'page-content', 'occurrence' => 1, 'meta' => ['page_content' => ['content']]],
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

    /** @return Collection<int, Language> */
    private function languages(Page $home): Collection
    {
        return Language::query()->whereKey($home->translations->pluck('language_id')->all())->orderBy('id')->get();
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
                'content' => __('capell-theme-foundation::starter.content', [], $code),
                'meta' => [...$meta, 'hero' => __('capell-theme-foundation::starter.hero_content', [], $code)],
            ]);
        }
    }

    private function rememberHeadline(Site $site, Page $home): void
    {
        $meta = is_array($site->meta) ? $site->meta : [];
        $meta[self::HEADLINE_META_KEY] = $home->translations->firstWhere('language_id', $site->language_id)?->getAttribute('title');

        $site->forceFill(['meta' => $meta])->save();
    }

    /**
     * The hero shows the page's own copy, so its own is blank.
     *
     * @param  Collection<int, Language>  $languages
     */
    private function hero(Collection $languages): void
    {
        $widget = Widget::query()->create([
            'key' => self::HERO_KEY,
            'name' => __('capell-theme-foundation::starter.hero_name'),
            'blueprint_id' => resolve(TypeCreator::class)->defaultWidgetType()->getKey(),
            'meta' => ['page_copy' => true, 'heading_size' => 'h1', 'padding' => ['xl']],
        ]);

        foreach ($languages as $language) {
            // Public rendering needs the row even when it is blank: without one it looks the copy up again.
            $widget->translations()->create(['language_id' => $language->getKey(), 'title' => '', 'content' => '']);
        }

        $path = dirname(__DIR__, 2) . '/publishes/demo-media/' . self::HERO_IMAGE;
        // capell-security-scan: local-stream reads an image shipped in this package's publishes folder
        [$width, $height] = getimagesize($path) ?: [null, null];

        $widget->addMedia($path)
            ->preservingOriginal()
            ->usingName(__('capell-theme-foundation::starter.hero_image'))
            ->usingFileName(self::HERO_FILE_NAMES[0])
            ->withCustomProperties(array_filter(['width' => $width, 'height' => $height]))
            ->toMediaCollection('image');
    }
}
