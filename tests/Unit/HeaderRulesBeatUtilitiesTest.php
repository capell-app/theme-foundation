<?php

declare(strict_types=1);

/*
 * A site's own Tailwind build loads after the theme, in the same layer. There a utility on an element beats a theme
 * rule of the same strength, so a theme rule needs a stronger selector wherever both set the same property.
 */
it('keeps the space and colour of the header and footer whatever stylesheet a site loads last', function (string $view, string $class, string $property, string $utilities): void {
    $resources = dirname(__DIR__, 2) . '/resources';
    $source = (string) file_get_contents("{$resources}/views/components/{$view}/index.blade.php");
    $css = (string) preg_replace('~/\*.*?\*/~s', '', (string) file_get_contents("{$resources}/css/theme/theme.css"));

    preg_match_all('/[\'"](' . $class . '(?:\s[^\'"]*)?)[\'"]/', $source, $lists);
    $clashes = array_filter(explode(' ', implode(' ', $lists[1])), static fn (string $name): bool => preg_match($utilities, $name) === 1);

    // The container width adds a side padding of its own to both inner rows.
    if ($property === 'padding-inline' && str_ends_with($class, '__inner')) {
        $clashes[] = 'px-[6%]';
    }

    preg_match_all('/([^{};]*\.' . $class . ')\s*\{([^{}]*)\}/', $css, $rules, PREG_SET_ORDER);
    $weak = array_filter($rules, static fn (array $rule): bool => trim($rule[1]) === '.' . $class
        && preg_match('/(?:^|[;\s])' . $property . ':/', $rule[2]) === 1);

    expect($lists[1])->not->toBeEmpty()
        ->and($clashes === [] || $weak === [])->toBeTrue('Beaten by: ' . implode(' ', $clashes));
})->with([
    'header row, sides' => ['header', 'capell-product-header__inner', 'padding-inline', '/^(?:max-\w+:|\w+:)?p[xse]?-/'],
    'site name, colour' => ['header', 'capell-product-header__brand-link', 'color', '/^text-(?!\[?\d|xs|sm|lg|xl)/'],
    'footer row, sides' => ['footer', 'capell-product-footer__inner', 'padding-inline', '/^(?:max-\w+:|\w+:)?p[xse]?-/'],
    'footer first part, sides' => ['footer', 'capell-product-footer__primary', 'padding-inline', '/^(?:max-\w+:|\w+:)?p[xse]?-/'],
]);

it('leaves the colour of the site name to the header and the footer', function (string $view): void {
    $source = (string) file_get_contents(dirname(__DIR__, 2) . "/resources/views/components/{$view}.blade.php");

    expect($source)->toContain('logo-text')->not->toMatch('/\btext-brand\b/');
})->with(['header/index', 'footer/site-info']);
