@props([
    'items',
    'label',
    'listId',
])

@php
    // Three rows to a slide would leave a lone article on the last one, so those lists go two by two.
    $hasPairs = $items->count() > 3 && $items->count() % 3 === 1;
@endphp

{{-- Swiping, scrolling and tabbing through the list work without JavaScript; the script only runs the buttons. --}}
<div
    wire:ignore
    data-carousel
    data-carousel-fixed-controls
    class="article-pod"
    role="group"
    aria-roledescription="{{ __('capell-theme-foundation::generic.carousel') }}"
    aria-label="{{ $label }}"
>
    <div class="article-pod__controls">
        <button
            type="button"
            data-carousel-prev
            class="article-pod__control"
            aria-controls="{{ $listId }}"
            aria-disabled="true"
            aria-label="{{ __('capell-theme-foundation::generic.previous_articles') }}"
        >
            @svg('heroicon-o-chevron-left', ['aria-hidden' => 'true'])
        </button>
        <button
            type="button"
            data-carousel-next
            class="article-pod__control"
            aria-controls="{{ $listId }}"
            aria-label="{{ __('capell-theme-foundation::generic.next_articles') }}"
        >
            @svg('heroicon-o-chevron-right', ['aria-hidden' => 'true'])
        </button>
    </div>

    <ul
        id="{{ $listId }}"
        data-carousel-track
        @class(['article-pod__list', 'article-pod__list--pairs' => $hasPairs])
        role="list"
    >
        @foreach ($items as $item)
            <li class="article-pod__item latest-articles-page-item">
                @if ($item->mayBeCutOff())
                    {{-- For sighted readers only: the link already holds the full title. --}}
                    <span
                        class="article-pod__full-title"
                        aria-hidden="true"
                        >{{ $item->title }}</span
                    >
                @endif

                <div class="article-pod__row">
                    <div class="article-pod__text">
                        <a
                            href="{{ $item->url }}"
                            class="article-pod__title"
                            data-carousel-title
                            @wireNavigate
                        >
                            {{ $item->title }}
                        </a>

                        @if ($item->publishedAt)
                            <time
                                class="article-pod__detail"
                                datetime="{{ $item->publishedAt->toW3cString() }}"
                            >
                                {{ \Capell\Core\Support\Dates\DisplayDate::write($item->publishedAt, config()->string('capell-frontend.date_format')) }}
                            </time>
                        @elseif ($item->summary)
                            <p class="article-pod__detail">
                                {{ $item->summary }}
                            </p>
                        @endif
                    </div>

                    @if ($item->image)
                        <div class="article-pod__image">
                            <x-capell::image-source
                                :image="$item->image"
                                loading="lazy"
                                alt=""
                                :width="96"
                                :height="96"
                                sizes="3rem"
                            />
                        </div>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
</div>
