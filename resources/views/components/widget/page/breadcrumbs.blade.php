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
            <ol
                class="text-[var(--widget-ink-soft)] inline-flex flex-wrap items-center space-x-1 md:space-x-2"
            >
                @if ($homeUrl && $homeLabel)
                    <li class="inline-flex items-center">
                        <a
                            class="hover:text-[var(--widget-ink)] focus:text-[var(--widget-ink)] inline-flex items-center text-sm font-medium text-[var(--widget-ink-soft)]"
                            href="{{ $homeUrl }}"
                            @wireNavigate
                        >
                            @svg('heroicon-m-home', 'h-4 w-4 fill-current')
                            <span class="sr-only"> {{ $homeLabel }} </span>
                        </a>
                    </li>
                @endif

                @foreach ($ancestors as $ancestor)
                    <li>
                        <div class="flex items-center">
                            @svg('heroicon-m-chevron-right', 'me-1 h-4 w-4')
                            <a
                                class="hover:text-[var(--widget-ink)] focus:text-[var(--widget-ink)] line-clamp-1 text-sm font-medium text-[var(--widget-ink-soft)]"
                                href="{{ $ancestor->pageUrl->full_url }}"
                                title="{{ htmlspecialchars(strip_tags($ancestor->translation->label)) }}"
                                @wireNavigate
                            >
                                {{ $ancestor->translation->label }}
                            </a>
                        </div>
                    </li>
                @endforeach

                @if ($showCurrentPage)
                    <li aria-current="page">
                        <div class="flex items-center">
                            @svg('heroicon-m-chevron-right', 'me-1 h-4 w-4')
                            <span
                                class="text-sm text-[var(--widget-ink-soft)]"
                                title="{{ htmlspecialchars(strip_tags($currentPageLabel)) }}"
                            >
                                {{ $currentPageLabel }}
                            </span>
                        </div>
                    </li>
                @endif
            </ol>
        </x-capell-theme-foundation::widget.wrapper>
    </nav>
@endif
