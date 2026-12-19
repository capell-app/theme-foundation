<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Every site keeps the body font, reading width, elevation and heading tracking it already renders with.
        foreach ([
            'theme_foundation.body_font' => null,
            'theme_foundation.measure' => 'standard',
            'theme_foundation.shadow' => null,
            'theme_foundation.heading_tracking' => null,
        ] as $name => $default) {
            if (! $this->migrator->exists($name)) {
                $this->migrator->add($name, $default);
            }
        }
    }
};
