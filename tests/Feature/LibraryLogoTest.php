<?php

declare(strict_types=1);

use Capell\Core\Models\Site;
use Capell\FoundationTheme\Support\LogoInk;
use Capell\FoundationTheme\Support\SiteLogos;
use Capell\MediaLibrary\Models\CuratorMedia;
use Illuminate\Support\Facades\Storage;

require_once dirname(__DIR__, 4) . '/tests/Packages/Support/LibraryPictureSupport.php';

beforeEach(function (): void {
    Storage::fake('public');
});

function libraryLogo(string $name, string $colour): int
{
    Storage::disk('public')->put('media/' . $name . '.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 9 9"><rect width="9" height="9" fill="' . $colour . '"/></svg>');

    return pictureFromLibrary($name, ['path' => 'media/' . $name . '.svg', 'type' => 'image/svg+xml', 'ext' => 'svg']);
}

it('reads the colour of a logo from the library as it reads an uploaded one', function (string $colour, bool $light): void {
    expect(LogoInk::isLight(CuratorMedia::query()->findOrFail(libraryLogo('mark', $colour))))->toBe($light);
})->with(['white' => ['#ffffff', true], 'navy' => ['#001133', false]]);

it('gives the header the logo that the site takes from the library', function (): void {
    $site = Site::factory()->create();
    $site->update(['meta' => [...($site->meta ?? []), 'logo_id' => libraryLogo('mark', '#001133')]]);

    $logos = SiteLogos::on($site->refresh());

    expect($logos)->toHaveCount(1)
        ->and($logos[0]['media']->getUrl())->toContain('mark');
});
