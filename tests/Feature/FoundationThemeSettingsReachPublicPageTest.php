<?php

declare(strict_types=1);

use Capell\Core\Models\PageUrl;
use Capell\FoundationTheme\Settings\FoundationThemeSettings;

use function Capell\FoundationTheme\Tests\Support\chromeElements;
use function Capell\FoundationTheme\Tests\Support\preparePublicChrome;
use function Capell\FoundationTheme\Tests\Support\renderPublicChromeView;

use Capell\Frontend\Facades\Frontend;
use Illuminate\Contracts\Console\Kernel;
use PHPUnit\Framework\Assert;
use Spatie\LaravelSettings\Migrations\SettingsMigration;
use Workbench\App\Console\Commands\PrepareFoundationScreenshotEvidenceCommand;
use Workbench\App\Providers\ScreenshotWorkbenchServiceProvider;

require_once __DIR__ . '/../Support/PublicChromeFixture.php';

it('applies saved Foundation theme settings to a public page served over HTTP', function (): void {
    $previousEnvironment = [];
    foreach (['CAPELL_SCREENSHOT_WORKBENCH' => 'true', 'CAPELL_SCREENSHOT_FIXTURE' => 'record-state', 'CAPELL_SCREENSHOT_APP_PATH' => base_path()] as $name => $value) {
        $previousEnvironment[$name] = getenv($name);
        putenv($name . '=' . $value);
    }

    try {
        new ScreenshotWorkbenchServiceProvider(app())->register();
        resolve(Kernel::class)->registerCommand(new PrepareFoundationScreenshotEvidenceCommand);
        $this->artisan('capell:theme-foundation-demo', ['--base-url' => 'http://localhost', '--force' => true])->assertSuccessful();
        $this->artisan('capell:prepare-foundation-screenshot-evidence')->assertSuccessful();
    } finally {
        foreach ($previousEnvironment as $name => $value) {
            putenv($value === false ? $name : $name . '=' . $value);
        }
    }

    foreach (glob(dirname(__DIR__, 2) . '/database/settings/*.php') ?: [] as $path) {
        $migration = require $path;
        throw_unless($migration instanceof SettingsMigration, RuntimeException::class);
        $migration->up();
    }

    app()->forgetInstance(FoundationThemeSettings::class);
    $settings = resolve(FoundationThemeSettings::class);
    $settings->page_background_color = '#ff0000';
    $settings->save();

    $pageUrl = PageUrl::query()->where('url', '/theme-default-contact')->sole();
    $html = $this->get($pageUrl->full_url)->assertOk()->getContent();
    Assert::assertIsString($html);

    // The layout head renders from the request context, after the page kernel prepared the tokens.
    expect($html)->toContain('--foundation-page-bg: rgb(255, 0, 0)')
        ->and($html)->not->toContain('--foundation-page-bg: rgb(245, 247, 244)');
});

it('applies the saved footer shadow when a render has no prepared tokens, as on a Livewire update', function (): void {
    foreach (glob(dirname(__DIR__, 2) . '/database/settings/*.php') ?: [] as $path) {
        $migration = require $path;
        throw_unless($migration instanceof SettingsMigration, RuntimeException::class);
        $migration->up();
    }

    app()->forgetInstance(FoundationThemeSettings::class);
    $settings = resolve(FoundationThemeSettings::class);
    $settings->footer_shadow = true;
    $settings->save();
    app()->forgetInstance(FoundationThemeSettings::class);

    $site = preparePublicChrome();
    expect(Frontend::getFrontendData('foundation.theme.tokens'))->toBeNull();

    $footers = chromeElements(renderPublicChromeView('footer.index', ['site' => $site]), '//footer[@id="footer"]');

    expect($footers)->toHaveCount(1)
        ->and($footers[0]->getAttribute('class'))->toContain('capell-product-footer--shadow');
});
