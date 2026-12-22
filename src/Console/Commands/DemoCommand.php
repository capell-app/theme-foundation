<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Console\Commands;

use Capell\FoundationTheme\Actions\InstallFoundationThemeDemoAction;
use Capell\FoundationTheme\Data\ThemeDemoInstallData;
use Capell\FoundationTheme\Support\Demo\InteractsWithThemeDemoProfile;
use Illuminate\Console\Command;
use Override;
use Stringable;

final class DemoCommand extends Command
{
    use InteractsWithThemeDemoProfile;

    protected $signature = 'capell:theme-foundation-demo
        {--site=*}
        {--language=* : Language code(s) to seed. Defaults to the existing default language or en.}
        {--base-url= : Base URL used for seeded demo links. Defaults to app.url.}
        {--sites= : Comma-separated demo site names for package lifecycle dispatch.}
        {--languages= : Comma-separated language codes for package lifecycle dispatch.}
        {--url= : Base URL for package lifecycle dispatch.}
        {--initial-installation : Set by the installer on a first install: sample pages stay out of the new site.}
        {--force}
        {--profile= : Theme Studio preset key to apply}';

    protected $description = 'Install Foundation theme demo pages.';

    #[Override]
    public function getHelp(): string
    {
        return parent::getHelp() ?: __('capell-theme-foundation::demo.foundation_help');
    }

    public function handle(): int
    {
        // A first install must not publish the theme's sample pages into the user's own site. Anyone who wants them
        // runs this command without the installer's flag (the demo kit, the screenshot tooling, a disposable site).
        if ($this->option('initial-installation') === true) {
            $this->info(__('capell-theme-foundation::demo.skipped_on_install'));

            return self::SUCCESS;
        }

        $result = InstallFoundationThemeDemoAction::run(new ThemeDemoInstallData(
            siteNames: $this->stringOptions('site', 'sites'),
            languageCodes: $this->stringOptions('language', 'languages'),
            baseUrl: $this->baseUrl(),
            force: (bool) $this->option('force'),
            profile: $this->profileOption(),
        ));

        $this->info('Foundation theme demo pages installed.');

        return $result;
    }

    /**
     * @return array<int, string>
     */
    private function stringOptions(string $name, string $csvName): array
    {
        $options = $this->option($name);
        $csv = $this->option($csvName);

        $options = [
            ...(is_array($options) ? $options : []),
            ...(is_array($csv) ? $csv : (is_string($csv) ? explode(',', $csv) : [])),
        ];

        return array_values(array_filter(
            array_map(
                static fn (mixed $value): string => is_scalar($value) || $value instanceof Stringable
                    ? trim((string) $value)
                    : '',
                $options,
            ),
            static fn (string $value): bool => $value !== '',
        ));
    }

    private function baseUrl(): string
    {
        foreach (['base-url', 'url'] as $name) {
            $baseUrl = $this->option($name);

            if (is_string($baseUrl) && trim($baseUrl) !== '') {
                return trim($baseUrl);
            }
        }

        $configuredUrl = config('app.url', 'http://localhost');

        return is_string($configuredUrl) && trim($configuredUrl) !== ''
            ? trim($configuredUrl)
            : 'http://localhost';
    }
}
