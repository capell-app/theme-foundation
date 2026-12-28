<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Listeners;

use Capell\Core\Events\PackageInstalled;
use Capell\Core\Events\PackageUninstalled;
use Capell\Core\Facades\CapellCore;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\FoundationTheme\Support\Assets\PackagedThemePicture;
use Capell\FoundationTheme\Support\Assets\PackagedThemeStylesheet;
use Capell\FoundationTheme\Support\Tailwind\TailwindAssetsGenerator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class RunTailwindAssetsOnPackageChange
{
    public function __construct(private readonly TailwindAssetsGenerator $generator) {}

    public function handleInstalled(PackageInstalled $event): void
    {
        if (! $this->shouldRespondTo($event->package->name)) {
            return;
        }

        $this->publishFiles([
            ...PackagedThemeStylesheet::publishes(),
            ...PackagedThemePicture::publishes(),
            ...$this->demoPhotographs($event->package->name),
        ]);
        $this->generateAssets();
    }

    public function handleUninstalled(PackageUninstalled $event): void
    {
        if (! $this->shouldRespondTo($event->package->name)) {
            return;
        }

        $this->generateAssets();
    }

    /**
     * Core records the new lifecycle state before it dispatches the package event, so
     * Foundation Theme's own uninstall arrives when the package no longer counts as enabled
     * and must still regenerate the assets. Other packages' events are ignored while it is disabled.
     */
    private function shouldRespondTo(string $changedPackageName): bool
    {
        // Kept on the cached check, not Core package admission: the Tailwind build is a long
        // process, and admission would hold the lifecycle lock (blocking disable) for its whole run.
        return $changedPackageName === FoundationThemeServiceProvider::$packageName
            || CapellCore::isPackageEnabled(FoundationThemeServiceProvider::$packageName);
    }

    /**
     * The ready-made stylesheets need no build, so production gets them too. A
     * page prints the package's own copy when this folder cannot be written. The
     * pictures are for the Themes screen, which draws a plain one without them.
     *
     * @param  array<string, string>  $files
     */
    private function publishFiles(array $files): void
    {
        foreach ($files as $packaged => $public) {
            rescue(static function () use ($packaged, $public): void {
                File::ensureDirectoryExists(dirname($public));
                File::copy($packaged, $public);
            }, report: false);
        }
    }

    /**
     * The photographs of the theme's own demo. Foundation's setup publishes those of the themes that are there
     * at the time, so a theme that is added later brings its own.
     *
     * @return array<string, string>
     */
    private function demoPhotographs(string $packageName): array
    {
        $folder = '/' . Str::after($packageName, '/') . '/publishes/demo-media/';

        return array_filter(
            ServiceProvider::pathsToPublish(FoundationThemeServiceProvider::class, 'capell-theme-foundation-assets'),
            static fn (string $public, string $packaged): bool => str_contains($packaged, $folder) && is_file($packaged),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * Production releases are read-only builds, so source CSS is never patched there.
     */
    private function generateAssets(): void
    {
        if (app()->environment('production')) {
            Log::notice('Skipping Tailwind asset generation after a package change in production.');

            return;
        }

        $unwritablePath = $this->generator->unwritableOutputPath();

        if ($unwritablePath !== null) {
            Log::notice('Skipping Tailwind asset generation after a package change because an output path is not writable.', [
                'path' => $unwritablePath,
            ]);

            return;
        }

        $this->generator->generate();
    }
}
