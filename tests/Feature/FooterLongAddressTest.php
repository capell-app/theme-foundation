<?php

declare(strict_types=1);

use Capell\FoundationTheme\Support\BreakableAddress;
use Illuminate\Support\Facades\Blade;
use Livewire\Blaze\Blaze;

it('lets an address go onto the next line after an @, a dot or a slash, and leaves words alone', function (mixed $text, string $html): void {
    expect((string) BreakableAddress::html($text))->toBe($html);
})->with([
    'email' => ['hello@marrowbyreadingroom.example', 'hello@<wbr>marrowbyreadingroom.<wbr>example'],
    'web address' => ['www.example.org/visit', 'www.<wbr>example.<wbr>org/<wbr>visit'],
    'words' => ['Oban and Penrith depots.', 'Oban and Penrith depots.'],
    'one word' => ['Contact', 'Contact'],
    'markup' => ['<b>@x.example', '&lt;b&gt;@<wbr>x.<wbr>example'],
    'nothing' => [null, ''],
]);

it('writes the places to break into the addresses of the footer menu', function (): void {
    Blade::anonymousComponentPath(__DIR__ . '/../../resources/views/components', 'capell');
    $link = static fn (string $label, array $children = []): object => (object) [
        'label' => $label,
        'active' => false,
        'data' => ['url' => '/contact'],
        'children' => collect($children),
    ];

    // Catches: an email address in the menu ran off a phone's screen.
    $wasBlazeEnabled = Blaze::isEnabled();
    Blaze::disable();

    try {
        $html = view('capell::components.footer.menu', [
            'items' => collect([$link('www.example.org'), $link('Contact', [$link('hello@marrowbyreadingroom.example')])]),
        ])->render();
    } finally {
        if ($wasBlazeEnabled) {
            Blaze::enable();
        }
    }

    expect($html)->toContain('>hello@<wbr>marrowbyreadingroom.<wbr>example</span')
        ->toContain('>www.<wbr>example.<wbr>org</span');
});

it('writes the places to break into the links of the footer section', function (): void {
    $html = view('capell-theme-foundation::theme.sections.footer', [
        'section' => (object) ['columns' => [['heading' => 'Contact', 'links' => [['label' => 'hello@marrowbyreadingroom.example', 'url' => 'mailto:hello@marrowbyreadingroom.example']]]]],
    ])->render();

    // Catches: on a phone the address ran into the column beside it.
    expect($html)->toContain('>hello@<wbr>marrowbyreadingroom.<wbr>example</span')
        ->toContain('href="mailto:hello@marrowbyreadingroom.example"');
});
