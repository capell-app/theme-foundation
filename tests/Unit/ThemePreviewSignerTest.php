<?php

declare(strict_types=1);

use Capell\Core\ThemeStudio\Preview\ThemePreviewSigner;

it('creates a preview context from a signed theme token', function (): void {
    $signer = new ThemePreviewSigner(secretKey: 'theme-secret');
    $token = $signer->generate(themeKey: 'platform', presetKey: 'signal');
    $context = $signer->contextFromToken($token);

    expect($context->previewing)->toBeTrue()
        ->and($context->themeKey)->toBe('platform')
        ->and($context->presetKey)->toBe('signal');
});

it('rejects tampered preview tokens', function (): void {
    $signer = new ThemePreviewSigner(secretKey: 'theme-secret');
    $token = $signer->generate(themeKey: 'platform', presetKey: 'signal') . 'tampered';

    expect($signer->contextFromToken($token)->previewing)->toBeFalse();
});
