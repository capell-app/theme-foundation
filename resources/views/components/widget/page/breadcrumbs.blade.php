{{-- @blaze-standard-compiler: class-backed views also render directly through Laravel. --}}
@props([
    'ancestors' => null,
    'container',
    'containerKey',
    'containerWidth' => null,
    'currentPageLabel' => '',
    'homeLabel' => null,
    'homeUrl' => null,
    'loop',
    'page' => null,
    'showCurrentPage' => false,
    'widget',
])

@if ($page && $ancestors)
    <nav
        class="capell-page-breadcrumbs breadcrumbs my-4"
        aria-label="{{ __('capell-frontend::generic.breadcrumbs') }}"
    >
        <x-capell-theme-foundation::widget.wrapper
            :$container
            :$containerKey
            :$containerWidth
            :index="$loop->index"
            :margin="[]"
            :$widget
            container-class="flex"
        >
            <ol class="text-[var(--widget-ink-soft)] text-sm leading-6">
                @if ($homeUrl && $homeLabel)
                    <li class="inline">
                        <a
                            class="hover:text-[var(--widget-ink)] focus:text-[var(--widget-ink)] text-sm font-medium text-[var(--widget-ink-soft)]"
                            href="{{ $homeUrl }}"
                            @wireNavigate
                        >
                            @svg('heroicon-m-home', 'inline h-4 w-4 fill-current align-text-bottom')
                            <span class="sr-only"> {{ $homeLabel }} </span>
                        </a>
                    </li>
                @endif

                @foreach ($ancestors as $ancestor)
                    {{-- Running text, so that a long name goes on beside the house and not under it. --}}
                    <li class="inline">
                        @svg('heroicon-m-chevron-right', 'mx-1 inline h-4 w-4 align-text-bottom')
                        <a
                            class="hover:text-[var(--widget-ink)] focus:text-[var(--widget-ink)] text-sm font-medium text-[var(--widget-ink-soft)]"
                            href="{{ $ancestor->pageUrl->full_url }}"
                            title="{{ htmlspecialchars(strip_tags($ancestor->translation->label)) }}"
                            @wireNavigate
                        >
                            {{ $ancestor->translation->label }}
                        </a>
                    </li>
                @endforeach

                @if ($showCurrentPage)
                    <li
                        class="inline"
                        aria-current="page"
                    >
                        @svg('heroicon-m-chevron-right', 'mx-1 inline h-4 w-4 align-text-bottom')
                        <span
                            class="text-sm text-[var(--widget-ink-soft)]"
                            title="{{ htmlspecialchars(strip_tags($currentPageLabel)) }}"
                        >
                            {{ $currentPageLabel }}
                        </span>
                    </li>
                @endif
            </ol>
        </x-capell-theme-foundation::widget.wrapper>
    </nav>
@endif
