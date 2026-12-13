<?php

declare(strict_types=1);

use Capell\Core\Data\VendorAssetData;
use Capell\Core\Facades\CapellCore;
use Capell\FoundationTheme\Support\Tailwind\TailwindAssetsGenerator;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;

/*
 * A host installed from the capell-app/capell aggregate keeps Frontend at
 * vendor/capell-app/capell/packages/frontend; there is no vendor/capell-app/frontend.
 * The generated Tailwind entry must import the stylesheet that exists.
 */

beforeEach(function (): void {
    $this->files = new Filesystem;
    $this->originalBasePath = base_path();
    $this->projectRoot = storage_path('framework/testing/foundation-aggregate-' . bin2hex(random_bytes(6)));
    $this->frontendRoot = $this->projectRoot . '/vendor/capell-app/capell/packages/frontend';
    $this->files->ensureDirectoryExists($this->frontendRoot . '/resources/css');
    $this->files->put($this->frontendRoot . '/resources/css/capell-frontend.css', '');
    $this->files->ensureDirectoryExists($this->projectRoot . '/resources/css/capell');

    app()->setBasePath($this->projectRoot);
    config(['capell-theme-foundation.tailwind.split_theme_css' => false]);
    CapellCore::getPackage('capell-app/frontend')->path = $this->frontendRoot;
});

afterEach(function (): void {
    app()->setBasePath($this->originalBasePath);
    $this->files->deleteDirectory($this->projectRoot);
});

it('imports Frontend stylesheets from the capell-app/capell aggregate', function (): void {
    $targetPath = $this->projectRoot . '/resources/css/capell/frontend.css';
    CapellCore::registerVendorAsset(VendorAssetData::tailwindImport('resources/css/capell-frontend.css', 'capell-app/frontend'));

    new TailwindAssetsGenerator($this->files)->generate($targetPath);

    preg_match_all('~@import "([^"]+/resources/css/capell-frontend\.css)";~', $this->files->get($targetPath), $matches);

    expect($matches[1])->not->toBeEmpty();
    foreach ($matches[1] as $import) {
        expect($import)->toContain('vendor/capell-app/capell/packages/frontend/')
            ->and(is_file(Path::join(dirname($targetPath), $import)))->toBeTrue();
    }
});
