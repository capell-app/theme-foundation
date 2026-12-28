{{--
    One item of a wide-screen menu that has pages under it: `$item` with `label`, `url`, `active` and `children`, each
    already checked by the header that prints it. A native disclosure, so it opens by mouse, touch, Enter and Space
    without a script; the script only adds Escape and closing when something else is chosen.
--}}
<details
    class="capell-submenu"
    name="capell-submenu"
    data-disclosure-menu
>
    <summary class="capell-submenu__toggle">{{ $item['label'] }}</summary>

    <ul class="capell-submenu__panel">
        @if (filled($item['url'] ?? null))
            <li>
                <a
                    href="{{ $item['url'] }}"
                    @if ($item['active'] ?? false) aria-current="page" @endif
                >
                    {{ __('capell-theme-foundation::generic.submenu_overview', ['label' => $item['label']]) }}
                </a>
            </li>
        @endif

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
