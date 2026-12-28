<?php

declare(strict_types=1);

use Capell\Core\Models\Language;
use Capell\Core\Models\Page;
use Capell\Core\Models\PageUrl;
use Capell\Core\Models\Site;
use Capell\FoundationTheme\Support\LanguageFlag;

use function Capell\FoundationTheme\Tests\Support\preparePublicChrome;

use Capell\FoundationTheme\View\Components\Footer\Index as FooterComponent;
use Capell\Tests\Support\Concerns\TestingFrontend;
use Illuminate\Support\Str;

use function Pest\Laravel\get;

use PHPUnit\Framework\Assert;

require_once __DIR__ . '/../Support/PublicChromeFixture.php';

uses(TestingFrontend::class);

/** The address of a page that is written in two languages. */
function footerPageInTwoLanguages(): PageUrl
{
    $english = Language::factory()->createOne(['name' => 'English', 'default' => true, 'flag' => 'gb']);
    $french = Language::factory()->createOne(['name' => 'Français', 'default' => false, 'flag' => 'fr']);
    $languages = Language::query()->whereKey([$english->id, $french->id])->get();
    $site = Site::factory()->language($english)->withTranslations($languages)->createOne();
    $page = Page::factory()->site($site)->withTranslations($languages, ['title' => 'Opening hours'])->createOne();

    return $page->pageUrls()->where('language_id', $english->id)->sole();
}

function footerOf(string $url): string
{
    $html = get($url)->assertOk()->getContent();
    Assert::assertIsString($html);

    return Str::between($html, '<footer', '</footer>');
}

it('offers the other languages of a page in the footer', function (): void {
    $address = footerPageInTwoLanguages();
    $french = PageUrl::query()->where('pageable_id', $address->pageable_id)->where('pageable_type', $address->pageable_type)
        ->whereKeyNot($address->id)->sole();

    expect(footerOf($address->full_url))->toContain('Français')->toContain('href="' . $french->full_url . '"');
});

it('shows a flag only when its file is on the site', function (): void {
    $public = sys_get_temp_dir() . '/capell-footer-flags-' . bin2hex(random_bytes(6));
    mkdir($public . '/vendor/blade-country-flags', recursive: true);
    touch($public . '/vendor/blade-country-flags/4x3-fr.svg');
    app()->usePublicPath($public);

    expect(LanguageFlag::url('fr'))->toEndWith('/vendor/blade-country-flags/4x3-fr.svg')
        ->and(LanguageFlag::url('gb'))->toBeNull()
        ->and(LanguageFlag::url(null))->toBeNull()
        ->and(LanguageFlag::url('../fr'))->toBeNull();
});

it('takes a prepared list as an array and as a collection', function (string $name, string $property): void {
    foreach ([[['id' => 2]], collect([['id' => 2]])] as $list) {
        preparePublicChrome(frontendData: ['foundation.footer.' . $name => $list]);

        expect(new FooterComponent()->{$property})->toHaveCount(1);
    }
})->with([['site_languages', 'siteLanguages'], ['related_sites', 'relatedSites']]);
