<?php

declare(strict_types=1);

use Capell\FoundationTheme\Actions\ResolveFoundationThemeTokensAction;
use Capell\FoundationTheme\Support\Editor\StandardThemeEditorSchema;

it('keeps foundation motion defaults intact when no setting is supplied', function (): void {
    $tokens = ResolveFoundationThemeTokensAction::run(resolveSettings: false);

    expect($tokens->motionIntensity)->toBe('subtle')
        ->and($tokens->motionDuration)->toBe('500ms')
        ->and($tokens->motionEase)->toBe('cubic-bezier(0.22, 1, 0.36, 1)')
        ->and($tokens->motionStagger)->toBe('60ms')
        ->and($tokens->motionDistance)->toBe('20px');
});

it('adds optional motion and media controls without changing the base shared schema', function (): void {
    $base = StandardThemeEditorSchema::definition();
    $extended = StandardThemeEditorSchema::withMotionAndMediaControls();

    expect($extended['groups'])
        ->toHaveKey('motion')
        ->toHaveKey('media')
        ->and($extended['groups']['motion'])->toBe(['motionIntensity'])
        ->and($extended['groups']['media'])->toContain('mediaTreatment');

    foreach ($base['groups'] as $groupName => $groupTokens) {
        foreach ($groupTokens as $tokenKey) {
            expect($extended['groups'][$groupName])->toContain($tokenKey);
        }
    }

    foreach (array_keys($base['tokens']) as $tokenKey) {
        expect($extended['tokens'])->toHaveKey($tokenKey);
        expect($extended['tokens'][$tokenKey])->toEqual($base['tokens'][$tokenKey]);
    }

    expect($extended['tokens'])
        ->toHaveKey('motionIntensity')
        ->toHaveKey('mediaTreatment');
});
