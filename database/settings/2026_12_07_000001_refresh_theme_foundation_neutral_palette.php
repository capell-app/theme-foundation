<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Move every colour still on the teal default to the neutral stone palette; chosen colours stay.
        $updates = [
            'theme_foundation.page_background_color' => ['#f5f7f4', '#fafaf9'],
            'theme_foundation.surface_background_color' => ['#fcfffb', '#ffffff'],
            'theme_foundation.muted_background_color' => ['#edf2ee', '#f5f5f4'],
            'theme_foundation.header_background_color' => ['#fcfffb', '#fafaf9'],
            'theme_foundation.border_color' => ['#cfd9d3', '#e7e5e4'],
            'theme_foundation.border_strong_color' => ['#aebdb5', '#a8a29e'],
            'theme_foundation.card_background_color' => ['#fcfffb', '#ffffff'],
            'theme_foundation.primary_action_color' => ['#087765', '#1c1917'],
            'theme_foundation.band_background_color' => ['#f5f7f4', '#fafaf9'],
            'theme_foundation.band_alternate_background_color' => ['#edf2ee', '#f5f5f4'],
            'theme_foundation.band_accent_background_color' => ['#e0f2ec', '#f0efed'],
            'theme_foundation.band_border_color' => ['#cfd9d3', '#e7e5e4'],
            'theme_foundation.image_border_color' => ['#cfd9d3', '#e7e5e4'],
            'theme_foundation.dark_page_background_color' => ['#0b1716', '#141312'],
            'theme_foundation.dark_surface_background_color' => ['#101d1a', '#1c1a19'],
            'theme_foundation.dark_muted_background_color' => ['#172621', '#232120'],
            'theme_foundation.dark_header_background_color' => ['#0b1716', '#141312'],
            'theme_foundation.dark_border_color' => ['#31423c', '#2e2b29'],
            'theme_foundation.dark_border_strong_color' => ['#52615b', '#57534e'],
            'theme_foundation.dark_card_background_color' => ['#101d1a', '#1c1a19'],
            'theme_foundation.dark_primary_action_color' => ['#79d7c2', '#f5f5f4'],
            'theme_foundation.dark_band_background_color' => ['#0b1716', '#141312'],
            'theme_foundation.dark_band_alternate_background_color' => ['#101d1a', '#1c1a19'],
            'theme_foundation.dark_band_accent_background_color' => ['#17352e', '#232120'],
            'theme_foundation.dark_band_border_color' => ['#31423c', '#2e2b29'],
            'theme_foundation.dark_image_border_color' => ['#31423c', '#2e2b29'],
        ];

        foreach ($updates as $key => [$previousDefault, $newDefault]) {
            if (! $this->migrator->exists($key)) {
                $this->migrator->add($key, $newDefault);

                continue;
            }

            $this->migrator->update(
                $key,
                static fn (mixed $value): mixed => is_string($value) && strtolower($value) === $previousDefault ? $newDefault : $value,
            );
        }

        // The four rebrand settings. The accent starts empty so the palette decides. A site that chose a type
        // pairing keeps the pairing's heading face; every other site gets Schibsted Grotesk headings.
        $pairing = $this->migrator->exists('theme_foundation.type_pairing')
            ? DB::table($this->settingsTable())->where('group', 'theme_foundation')->where('name', 'type_pairing')->value('payload')
            : null;
        $hasPairing = is_string($pairing) && ! in_array($pairing, ['null', '""'], true);

        $additions = [
            'theme_foundation.accent_color' => null,
            'theme_foundation.dark_accent_color' => null,
            'theme_foundation.display_font' => $hasPairing ? null : 'schibsted-grotesk',
            'theme_foundation.radius' => 'soft',
            'theme_foundation.density' => 'comfortable',
        ];

        foreach ($additions as $key => $default) {
            if (! $this->migrator->exists($key)) {
                $this->migrator->add($key, $default);
            }
        }
    }

    private function settingsTable(): string
    {
        $table = config('settings.repositories.database.table');

        return is_string($table) && $table !== '' ? $table : 'settings';
    }
};
