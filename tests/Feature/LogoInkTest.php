<?php

declare(strict_types=1);

use Capell\Core\Enums\MediaCollectionEnum;
use Capell\Core\Models\Media;
use Capell\Core\Models\Site;
use Capell\FoundationTheme\Support\LogoInk;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('public');
});

function logoInkMedia(string $fileName, string $contents): Media
{
    $logo = Site::factory()->create()
        ->addMedia(UploadedFile::fake()->createWithContent($fileName, $contents))
        ->toMediaCollection(MediaCollectionEnum::Logo->value);
    assert($logo instanceof Media);

    return $logo;
}

function logoInkDrawing(string $shapes, string $attributes = ''): Media
{
    return logoInkMedia('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 9 9"' . $attributes . '>' . $shapes . '</svg>');
}

/** @param  list<array{int, int, int}>  $bars  from where to where, and in which colour */
function logoInkPicture(int $width, int $height, array $bars): Media
{
    $picture = imagecreatetruecolor(max(1, $width), max(1, $height));
    imagesavealpha($picture, true);
    imagefill($picture, 0, 0, (int) imagecolorallocatealpha($picture, 0, 0, 0, 127));

    foreach ($bars as [$from, $to, $colour]) {
        imagefilledrectangle($picture, $from, 0, $to, $height - 1, $colour);
    }

    ob_start();
    imagepng($picture);

    return logoInkMedia('logo.png', (string) ob_get_clean());
}

it('reads a drawing as the page shows it', function (string $shapes, string $attributes, ?bool $isLight): void {
    // Bug caught: a dark name beside a light mark, or white that the page leaves out, counted as a light logo.
    expect(LogoInk::isLight(logoInkDrawing($shapes, $attributes)))->toBe($isLight);
})->with([
    'white' => ['<path fill="#fff" d="M0 0h9v9z"/>', '', true],
    'white in a clip' => ['<clipPath id="a"><path d="M0 0h9v9z"/></clipPath><g fill="white" clip-path="url(#a)"><path d="M0 0h9v9z"/></g>', '', true],
    'white gradient' => ['<linearGradient id="a"><stop style="stop-color: #fff"/></linearGradient><path fill="url(#a)" d="M0 0h9v9z"/>', '', true],
    'dark in a white clip' => ['<clipPath id="a"><path fill="white" d="M0 0h9v9z"/></clipPath><path fill="#1c1917" d="M0 0h9v9z"/>', '', false],
    'yellow mark, name without a colour' => ['<path fill="#facc15" d="M0 0h9v9z"/><path d="M0 0h9v9z"/>', '', null],
    'white mark, name in a named colour' => ['<path fill="#fff" d="M0 0h9v9z"/><path fill="navy" d="M0 0h9v9z"/>', '', null],
    'white in a style sheet' => ['<style>.a{fill:#fff}</style><path class="a" d="M0 0h9v9z"/>', '', false],
    'white on the outer element' => ['<path d="M0 0h9v9z"/>', ' fill="#fff"', false],
]);

it('gives a large light mark beside a small dark name no verdict', function (): void {
    expect(LogoInk::isLight(logoInkPicture(220, 48, [[0, 139, 0xFACC15], [160, 199, 0x1C1917]])))->toBeNull();
});

it('leaves a picture alone that would not fit in memory', function (): void {
    // Bug caught: running out of memory ends the page, and no catch can stop that.
    $logo = logoInkPicture(2000, 2000, [[0, 1999, 0xFFFFFF]]);
    $limit = (string) ini_get('memory_limit');
    gc_mem_caches();
    ini_set('memory_limit', (string) (memory_get_usage(true) + 20_000_000));

    try {
        expect(LogoInk::isLight($logo))->toBeNull();
    } finally {
        ini_set('memory_limit', $limit);
    }
});

it('gives a drawing that is too large or broken no verdict', function (string $kind): void {
    // Bug caught: a file made to be slow to read held the page until it timed out.
    $logo = logoInkDrawing('<path fill="#fff" d="M0 0h9v9z"/>');
    Storage::disk($logo->disk)->put($logo->getPathRelativeToRoot(), match ($kind) {
        'colours without an end' => '<svg><path fill="#fff" d="M0 0h9v9z"/><!--' . str_repeat('fill:rgb(', 500_000) . '--></svg>',
        'thousands of groups in each other' => '<svg>' . str_repeat('<g fill="#fff">', 5_000) . '<path d="M0 0h9v9z"/>' . str_repeat('</g>', 5_000) . '</svg>',
        'cut off' => '<svg><path fill="#fff" d="M0',
        default => '',
    });
    $started = microtime(true);

    expect(LogoInk::isLight($logo))->toBeNull()
        ->and(microtime(true) - $started)->toBeLessThan(5.0);
})->with(['colours without an end', 'thousands of groups in each other', 'cut off', 'empty']);
