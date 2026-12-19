<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Listeners;

use Capell\Core\Events\CapellInstallationCompleted;
use Capell\Core\Facades\CapellCore;
use Capell\FoundationTheme\Actions\SeedStarterHomepageAction;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Throwable;

/**
 * Fills a new brochure site's homepage once every package has set itself up. A homepage that
 * cannot be filled must not fail the install: the site keeps the installer's welcome page.
 */
final class SeedStarterHomepageOnInstallCompleted
{
    public function handle(CapellInstallationCompleted $event): void
    {
        if (! CapellCore::isPackageInstalled(FoundationThemeServiceProvider::$packageName)) {
            return;
        }

        try {
            SeedStarterHomepageAction::run();
        } catch (Throwable $throwable) {
            report($throwable);
        }
    }
}
