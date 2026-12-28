<?php

declare(strict_types=1);

use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\FoundationTheme\Support\Demo\SelfHostedDemoMedia;
use Capell\FoundationTheme\Support\Demo\ThemeDemoMedia;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;

beforeEach(function (): void {
    $this->packages = sys_get_temp_dir() . '/capell-demo-media-' . uniqid('', true);

    $record = function (string $package, string $id, string $file): void {
        $directory = $this->packages . '/' . $package;
        File::ensureDirectoryExists(dirname($directory . '/' . $file));
        File::put($directory . '/' . $file, 'webp');
        File::put($directory . '/demo-assets.json', json_encode(['assets' => [['id' => $id, 'file' => $file]]], JSON_THROW_ON_ERROR));
    };

    $record('theme-foundation', 'pool/knowledge/listing-1', 'publishes/demo-media/knowledge/listing-1.webp');
    $record('theme-blog', 'first-screen/blog', 'publishes/demo-media/first-screen.webp');
    $record('theme-knowledge', 'first-screen/knowledge', 'publishes/demo-media/first-screen.webp');

    SelfHostedDemoMedia::usePackagesDirectory($this->packages);
});

afterEach(function (): void {
    SelfHostedDemoMedia::usePackagesDirectory(null);
    File::deleteDirectory($this->packages);
});

it('serves recorded pool images and first screens from the site origin', function (): void {
    expect(SelfHostedDemoMedia::poolUrl('knowledge', 'listing', 1))
        ->toBe('/vendor/capell-theme-foundation/demo-media/knowledge/listing-1.webp')
        ->and(SelfHostedDemoMedia::firstScreenUrl('blog'))
        ->toBe('/vendor/capell-theme-foundation/demo-media/first-screen/blog.webp');
});

it('resolves nothing for unrecorded slots or recorded files that do not ship', function (): void {
    File::delete($this->packages . '/theme-knowledge/publishes/demo-media/first-screen.webp');
    SelfHostedDemoMedia::usePackagesDirectory($this->packages);

    expect(SelfHostedDemoMedia::poolUrl('knowledge', 'listing', 2))->toBeNull()
        ->and(SelfHostedDemoMedia::firstScreenUrl('knowledge'))->toBeNull()
        ->and(SelfHostedDemoMedia::firstScreenUrl('platform'))->toBeNull();
});

it('opens themes that share a pool on their own first screen and swaps recorded pool images', function (): void {
    $blog = ThemeDemoMedia::groupedForTheme('blog');
    $knowledge = ThemeDemoMedia::groupedForTheme('knowledge');
    $selfHostedListing = '/vendor/capell-theme-foundation/demo-media/knowledge/listing-1.webp';

    expect($blog['hero'])->toBe(['/vendor/capell-theme-foundation/demo-media/first-screen/blog.webp'])
        ->and($knowledge['hero'])->not->toBe($blog['hero'])
        ->and($blog['listing'][0])->toBe($selfHostedListing)
        ->and(ThemeDemoMedia::distinctPool('blog')[0])->toBe($blog['hero'][0]);
});

it('serves a pool a theme ships itself at the URL Foundation would use', function (): void {
    $file = $this->packages . '/theme-business/publishes/demo-media/local-services/proof-1.webp';
    File::ensureDirectoryExists(dirname($file));
    File::put($file, 'webp');
    File::put($this->packages . '/theme-business/demo-assets.json', json_encode(['assets' => [
        ['id' => 'pool/local-services/proof-1', 'file' => 'publishes/demo-media/local-services/proof-1.webp'],
        // A pool slot outside its own path could overwrite another published image.
        ['id' => 'pool/local-services/proof-2', 'file' => 'publishes/demo-media/first-screen.webp'],
    ]], JSON_THROW_ON_ERROR));
    SelfHostedDemoMedia::usePackagesDirectory($this->packages);

    expect(SelfHostedDemoMedia::poolUrl('local-services', 'proof', 1))
        ->toBe('/vendor/capell-theme-foundation/demo-media/local-services/proof-1.webp')
        ->and(SelfHostedDemoMedia::poolUrl('local-services', 'proof', 2))->toBeNull()
        ->and(SelfHostedDemoMedia::pools()['local-services']['proof'] ?? null)
        ->toBe(['/vendor/capell-theme-foundation/demo-media/local-services/proof-1.webp'])
        ->and(SelfHostedDemoMedia::themePoolFiles())
        ->toBe([$this->packages . '/theme-business/publishes/demo-media/local-services/proof-1.webp' => 'local-services/proof-1.webp']);
});

it('publishes the pools themes ship beside Foundation demo media', function (): void {
    $paths = ServiceProvider::pathsToPublish(FoundationThemeServiceProvider::class, 'capell-theme-foundation-assets');
    $target = public_path(SelfHostedDemoMedia::PUBLIC_PATH);
    $published = [];

    foreach ($paths as $source => $destination) {
        if (preg_match('#/(theme-[a-z-]+)/publishes/demo-media/([a-z-]+/[a-z]+-\d+\.webp)$#', $source, $match) === 1) {
            $published[$match[1] . ':' . $match[2]] = $destination;
        }
    }

    expect($published)->toMatchArray([
        'theme-business:local-services/proof-1.webp' => $target . '/local-services/proof-1.webp',
    ]);
});

it('keeps a pool slot Foundation records when a theme records it too', function (): void {
    $file = $this->packages . '/theme-rogue/publishes/demo-media/knowledge/listing-1.webp';
    File::ensureDirectoryExists(dirname($file));
    File::put($file, 'rogue');
    File::put($this->packages . '/theme-rogue/demo-assets.json', json_encode(['assets' => [
        ['id' => 'pool/knowledge/listing-1', 'file' => 'publishes/demo-media/knowledge/listing-1.webp'],
    ]], JSON_THROW_ON_ERROR));
    SelfHostedDemoMedia::usePackagesDirectory($this->packages);

    expect(SelfHostedDemoMedia::themePoolFiles())->toBe([]);
});

it('publishes the photograph at the top of each sample home page where the page asks for it', function (string $theme, string $address): void {
    $isPublished = static function (string $url): bool {
        $file = public_path(ltrim($url, '/'));

        foreach (ServiceProvider::pathsToPublish(FoundationThemeServiceProvider::class, 'capell-theme-foundation-assets') as $source => $target) {
            if ($target === $file || (str_starts_with($file, $target . '/') && is_file($source . substr($file, strlen($target))))) {
                return true;
            }
        }

        return false;
    };

    SelfHostedDemoMedia::usePackagesDirectory(null);

    expect($isPublished($address))->toBeTrue()
        ->and($isPublished((string) SelfHostedDemoMedia::firstScreenUrl($theme)))->toBeTrue()
        ->and($isPublished('/vendor/capell-theme-foundation/demo-media/first-screen/nobody.webp'))->toBeFalse();
})->with([
    'Foundation, and a demo of it from an earlier release' => ['foundation', '/vendor/capell-theme-foundation/demo-media/first-screen/foundation.webp'],
    'Blog' => ['blog', '/vendor/capell-theme-foundation/demo-media/first-screen/blog.webp'],
]);
