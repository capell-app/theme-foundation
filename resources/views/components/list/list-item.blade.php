@props([
    'url' => null,
    'count' => null,
    'size' => null,
    'active' => false,
])

@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;

    $safeUrl = PublicUrlSanitizer::sanitize($url);
    $classes = [
        'group flex items-center justify-between gap-3',
        'text-sm @md/item:text-base' => $size === 'sm',
        'text-md lg:text-base' => $size === 'md',
        'text-lg lg:text-xl' => $size === 'lg',
        'text-secondary hover:text-primary focus:text-primary font-medium dark:text-[var(--foundation-body-fg)]' => ! $active,
        'text-primary font-semibold' => $active,
    ];
@endphp

<li
    @class([
    'capell-list-list-item',
    '@container/item list-item',
    'py-1.5' => $size === 'sm',
    'py-2' => $size !== 'sm',
    $attributes->get('class'),
])
>
    @if ($safeUrl && ! $active)
        <a
            href="{{ $safeUrl }}"
            @class([...$classes, 'hover:text-primary focus:text-primary'])
            @wireNavigate
        >
            <span class="grow"> {{ $slot }} </span>
            @if ($count)
                <span
                    class="list-item-badge group-hover:text-primary group-focus:text-primary dark:group-hover:text-primary dark:group-focus:text-primary flex items-center rounded-full bg-gray-100 px-2 py-0.5 font-light tracking-tight whitespace-nowrap text-gray-600 dark:bg-gray-800 dark:text-[var(--foundation-body-fg)]"
                >
                    {{ $count }}
                </span>
            @endif
        </a>
    @else
        <div @class($classes)>
            <span class="flex grow"> {{ $slot }} </span>
            @if ($count)
                <span
                    class="list-item-badge group-hover:text-primary group-focus:text-primary dark:group-hover:text-primary dark:group-focus:text-primary flex items-center rounded-full bg-gray-100 px-2 py-0.5 font-light tracking-tight whitespace-nowrap text-gray-600 dark:bg-gray-800 dark:text-[var(--foundation-body-fg)]"
                >
                    {{ $count }}
                </span>
            @endif
        </div>
    @endif
</li>
