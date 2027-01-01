<?php

declare(strict_types=1);

use Capell\Core\Facades\CapellCore;
use Capell\FoundationTheme\Support\Demo\FoundationDemoContent;
use Capell\FoundationTheme\Support\SearchSwitch;
use Illuminate\Support\Arr;

it('has no opinion when the Search package is not installed', function (): void {
    CapellCore::shouldReceive('isPackageAvailable')->with('capell-app/search')->andReturn(false);
    $switch = new SearchSwitch;

    expect($switch->enabled())->toBeTrue()
        ->and($switch->blocksAction('/search'))->toBeFalse()
        ->and($switch->resultsUrl())->toBe('/search');
});

it('follows the Search package when it is installed', function (): void {
    config(['capell-search.enabled' => false, 'capell-search.route_path' => 'find']);
    app()->forgetScopedInstances();
    $switch = resolve(SearchSwitch::class);

    expect($switch->enabled())->toBeFalse()
        ->and($switch->resultsUrl())->toBe('/find')
        ->and($switch->blocksAction('/find?q=a'))->toBeTrue()
        ->and($switch->blocksAction('/field-notes'))->toBeFalse()
        ->and($switch->blocksAction('#latest-designs'))->toBeFalse();

    config(['capell-search.enabled' => true]);
    app()->forgetScopedInstances();

    expect($switch->blocksAction('/find'))->toBeFalse();
});

it('seeds demo search forms from the configured results path', function (): void {
    config(['capell-search.route_path' => 'find']);

    $pages = (new FoundationDemoContent)->definitions('foundation', 'Foundation', 'https://example.test');
    $addresses = collect(Arr::dot(array_map(static fn (object $page): array => get_object_vars($page), $pages)))
        ->filter(static fn (mixed $value, string $key): bool => str_ends_with($key, 'action') && is_string($value))
        ->unique()
        ->values()
        ->all();

    expect($addresses)->toContain('/find')->not->toContain('/search');
});
