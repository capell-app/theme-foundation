<?php

declare(strict_types=1);

use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\Language;
use Capell\Core\Models\PageUrl;
use Capell\Core\Models\Site;
use Capell\Core\Models\SiteDomain;
use Capell\Core\Support\Creator\PageCreator;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\FoundationTheme\Data\ThemeDemoInstallData;
use Capell\FoundationTheme\Support\Demo\FoundationDemoContent;
use Capell\FoundationTheme\Support\Demo\ThemeDemoPageInstaller;
use Illuminate\Database\UniqueConstraintViolationException;

use function Pest\Laravel\get;

require_once dirname(__DIR__, 4) . '/tests/Packages/Support/ThemeLayoutNativeSupport.php';

afterEach(function (): void {
    CapellCore::clearPackages();
    resolve(ThemeRegistry::class)->reset();
});

it('keeps the port of the address a demo is installed at', function (string $baseUrl, ?int $port): void {
    CapellCore::forcePackageInstalled('capell-app/theme-foundation');

    ThemeDemoPageInstaller::run(
        data: new ThemeDemoInstallData(siteNames: ['Demo With Port'], languageCodes: ['en'], baseUrl: $baseUrl),
        themeKey: 'default',
        themeName: 'Foundation',
        contentProvider: new FoundationDemoContent,
    );

    expect(SiteDomain::query()->whereRelation('site', 'name', 'Demo With Port')->sole()->port)->toBe($port);

    get($baseUrl . '/theme-default-contact')->assertOk();
})->with([
    'a port of its own' => ['http://demo-with-port.test:8317', 8317],
    'the usual port' => ['http://demo-with-port.test:80', null],
    'no port' => ['http://demo-with-port.test', null],
]);

it('opens the home page of the sample at the first address of a site that the demo makes', function (): void {
    CapellCore::forcePackageInstalled('capell-app/theme-foundation');
    $install = static fn (string $siteName): int => ThemeDemoPageInstaller::run(
        data: new ThemeDemoInstallData(siteNames: [$siteName], languageCodes: ['en'], baseUrl: 'http://new-demo.test/trial'),
        themeKey: 'default',
        themeName: 'Foundation',
        contentProvider: new FoundationDemoContent,
    );
    $install('New demo');
    $install('New demo');

    $address = 'http://new-demo.test' . SiteDomain::query()->whereRelation('site', 'name', 'New demo')->sole()->path;
    preg_match('~<title>[^<]+</title>~', (string) get($address . '/theme-default')->assertOk()->getContent(), $title);

    get($address)->assertOk()->assertSee($title[0] ?? 'The sample has no title', escape: false);
});

it('leaves the first address of a site that was there before', function (bool $hasHomePage): void {
    CapellCore::forcePackageInstalled('capell-app/theme-foundation');
    $language = Language::factory()->create(['code' => 'en']);
    $site = Site::factory()->language($language)->withTranslations($language, siteDomainData: ['domain' => 'own-site.test', 'scheme' => 'http', 'path' => null])->create(['name' => 'Own site']);
    $home = $hasHomePage ? resolve(PageCreator::class)->createHomePage($site, $site->languages)->getKey() : null;

    ThemeDemoPageInstaller::run(
        data: new ThemeDemoInstallData(siteNames: ['Own site'], languageCodes: ['en'], baseUrl: 'http://own-site.test'),
        themeKey: 'default',
        themeName: 'Foundation',
        contentProvider: new FoundationDemoContent,
    );

    expect(PageUrl::query()->where('site_id', $site->getKey())->where('url', '/')->pluck('pageable_id')->all())->toBe($hasHomePage ? [$home] : []);
})->with(['with a home page' => true, 'without one' => false]);

it('makes no site, and leaves the other site alone, when the address belongs to another site', function (): void {
    CapellCore::forcePackageInstalled('capell-app/theme-foundation');
    $language = Language::factory()->create(['code' => 'en']);
    $own = Site::factory()->language($language)->withTranslations($language, siteDomainData: ['domain' => 'taken.test', 'scheme' => 'http', 'path' => '/new-demo'])->create(['name' => 'Own site']);
    $before = $own->siteDomains()->sole()->getAttributes();

    expect(static fn (): int => ThemeDemoPageInstaller::run(
        data: new ThemeDemoInstallData(siteNames: ['New demo'], languageCodes: ['en'], baseUrl: 'http://taken.test'),
        themeKey: 'default',
        themeName: 'Foundation',
        contentProvider: new FoundationDemoContent,
    ))->toThrow(UniqueConstraintViolationException::class)
        ->and(Site::query()->where('name', 'New demo')->exists())->toBeFalse()
        ->and($own->siteDomains()->sole()->getAttributes())->toBe($before)
        ->and(PageUrl::query()->where('site_id', $own->getKey())->where('url', '/')->exists())->toBeFalse();
});
