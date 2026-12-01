<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Empty text colours keep every existing site on its derived body, heading and muted text.
        foreach (['body', 'heading', 'muted'] as $role) {
            foreach (['', 'dark_'] as $scheme) {
                $key = 'theme_foundation.' . $scheme . $role . '_text_color';

                if (! $this->migrator->exists($key)) {
                    $this->migrator->add($key, null);
                }
            }
        }
    }
};
