<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support\Demo;

trait InteractsWithThemeDemoProfile
{
    private function profileOption(): ?string
    {
        $profile = $this->option('profile');

        return is_string($profile) && trim($profile) !== '' ? trim($profile) : null;
    }

    /** Says what the demo did not write over. */
    private function tellWhatWasKept(ThemeDemoKept $kept): void
    {
        foreach ($kept->ownPages as $name) {
            $this->info((string) __('capell-theme-foundation::demo.own_page', ['page' => $name]));
        }

        foreach (['sections' => $kept->sections, 'pages' => $kept->pages, 'layouts' => $kept->layouts] as $kind => $count) {
            if ($count > 0) {
                $this->info(trans_choice('capell-theme-foundation::demo.kept_' . $kind, $count, ['count' => $count]));
            }
        }
    }
}
