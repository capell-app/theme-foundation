<?php

declare(strict_types=1);

use Capell\Core\Data\UpgradeContext;
use Capell\Core\Models\Page;
use Capell\Core\Models\Site;
use Capell\Core\Support\Database\RuntimeSchemaState;
use Capell\Core\Support\TableName;
use Capell\FoundationTheme\Actions\MoveStoredHeroEyebrowToKickerAction;
use Capell\FoundationTheme\Support\Upgrade\MoveHeroEyebrowToKickerUpgradeStep;
use Capell\LayoutBuilder\Models\Widget;
use Illuminate\Support\Facades\Schema;

/*
 * Bug caught: the Platform hero stopped reading the `eyebrow` field, so a label an owner saved there vanished from the page.
 */
it('keeps a hero label saved under the old field, once', function (): void {
    $stored = Widget::factory()->create([
        'key' => 'owner-hero',
        'component' => 'capell.widget.platform.hero',
        'meta' => ['type' => 'hero', 'heading' => 'Owner headline', 'eyebrow' => 'Owner label'],
    ]);
    $alreadyLabelled = Widget::factory()->create([
        'key' => 'labelled-hero',
        'component' => 'capell.widget.platform.hero',
        'meta' => ['type' => 'hero', 'heading' => 'Owner headline', 'kicker' => 'Chosen label', 'eyebrow' => 'Old label'],
    ]);
    $otherTheme = Widget::factory()->create([
        'key' => 'other-theme-hero',
        'component' => 'capell.widget.business.hero',
        'meta' => ['type' => 'hero', 'heading' => 'Owner headline', 'eyebrow' => 'Stays put'],
    ]);
    $page = Page::factory()->site(Site::factory()->create())->create([
        'meta' => ['theme_demo' => ['theme_key' => 'platform', 'render_data' => ['sections' => [
            ['type' => 'hero', 'heading' => 'Owner headline', 'eyebrow' => 'Page label'],
            ['type' => 'proof', 'eyebrow' => 'Not a hero'],
        ]]]],
    ]);
    $step = resolve(MoveHeroEyebrowToKickerUpgradeStep::class);
    $context = new UpgradeContext(composerVersions: [], ledgerVersions: [], appliedStepIds: []);

    expect($step->shouldRun($context))->toBeTrue()
        ->and($step->run($context))->toBeTrue();

    $sections = data_get($page->refresh()->meta, 'theme_demo.render_data.sections');

    expect($stored->refresh()->meta)->toBe(['type' => 'hero', 'heading' => 'Owner headline', 'kicker' => 'Owner label'])
        ->and($alreadyLabelled->refresh()->meta)->toBe(['type' => 'hero', 'heading' => 'Owner headline', 'kicker' => 'Chosen label'])
        ->and($otherTheme->refresh()->meta)->toBe(['type' => 'hero', 'heading' => 'Owner headline', 'eyebrow' => 'Stays put'])
        ->and($sections)->toBe([
            ['type' => 'hero', 'heading' => 'Owner headline', 'kicker' => 'Page label'],
            ['type' => 'proof', 'eyebrow' => 'Not a hero'],
        ])
        ->and(MoveStoredHeroEyebrowToKickerAction::run())->toBe(0);
});

it('leaves the stored label alone on a dry run', function (): void {
    $stored = Widget::factory()->create([
        'key' => 'dry-run-hero',
        'component' => 'capell.widget.platform.hero',
        'meta' => ['type' => 'hero', 'eyebrow' => 'Owner label'],
    ]);

    resolve(MoveHeroEyebrowToKickerUpgradeStep::class)->run(
        new UpgradeContext(composerVersions: [], ledgerVersions: [], appliedStepIds: [], dryRun: true),
    );

    expect($stored->refresh()->meta)->toBe(['type' => 'hero', 'eyebrow' => 'Owner label']);
});

/*
 * Bug caught: an upgrade asks each step whether it has work before the new tables are made, and this one read a table that was not there yet.
 */
it('has nothing to do while the widgets table is still to be made', function (): void {
    Schema::rename(TableName::resolve('widgets'), 'widgets_still_to_come');
    resolve(RuntimeSchemaState::class)->flush();

    try {
        expect(resolve(MoveHeroEyebrowToKickerUpgradeStep::class)->shouldRun(
            new UpgradeContext(composerVersions: [], ledgerVersions: [], appliedStepIds: []),
        ))->toBeFalse();
    } finally {
        Schema::rename('widgets_still_to_come', TableName::resolve('widgets'));
        resolve(RuntimeSchemaState::class)->flush();
    }
});
