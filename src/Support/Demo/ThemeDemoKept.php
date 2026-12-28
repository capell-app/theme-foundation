<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support\Demo;

/** What a theme demo left as it was, because somebody changed it or nobody can say that it is still the sample. */
final class ThemeDemoKept
{
    public int $sections = 0;

    public int $layouts = 0;

    public int $pages = 0;

    /** @var list<string> The names of pages that the owner made, which keep a sample page of the same name away. */
    public array $ownPages = [];
}
