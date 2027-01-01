{{--
    One item of a wide-screen menu that has pages under it: `$item` with `label`, `url`, `active` and `children`, each
    already checked by the header that prints it. Its name is the link to its own page, and the arrow beside it opens the
    list. An item without a page is only the arrow with its name. A native disclosure, so it opens by mouse, touch, Enter
    and Space without a script; the script only adds Escape and closing when something else is chosen.
--}}
<div class="capell-submenu-item">
    @if (filled($item['url'] ?? null))
        <a
            class="capell-submenu__name"
            href="{{ $item['url'] }}"
            @if ($item['active'] ?? false) aria-current="page" @endif
        >
            {{ $item['label'] }}
        </a>
    @endif

    <details
        class="capell-submenu"
        name="capell-submenu"
        data-disclosure-menu
    >
        <summary
            class="capell-submenu__toggle"
            @if (filled($item['url'] ?? null)) aria-label="{{ __('capell-theme-foundation::generic.submenu_more', ['label' => $item['label']]) }}" @endif
        >
            {{ filled($item['url'] ?? null) ? '' : $item['label'] }}
        </summary>

        <ul class="capell-submenu__panel">
            @foreach ($item['children'] as $child)
                <li>
                    <a
                        href="{{ $child['url'] }}"
                        @if ($child['active'] ?? false) aria-current="page" @endif
                    >
                        {{ $child['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </details>
</div>
