<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // The footer shadow is opt-in: existing sites lose the glow until an editor turns it on.
        if (! $this->migrator->exists('theme_foundation.footer_shadow')) {
            $this->migrator->add('theme_foundation.footer_shadow', false);
        }
    }
};
