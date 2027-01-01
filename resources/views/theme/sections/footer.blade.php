{{-- Each column holds any of: plain lines such as an address, opening times, and links. --}}
@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;
    use Capell\FoundationTheme\Support\BreakableAddress;

    $columns = [];

    foreach (is_array($section->columns ?? null) ? $section->columns : [] as $column) {
        if (! is_array($column)) {
            continue;
        }

        $column = [
            'heading' => $column['heading'] ?? null,
            'lines' => array_values(array_filter(is_array($column['lines'] ?? null) ? $column['lines'] : [], fn (mixed $line): bool => is_string($line) && trim($line) !== '')),
            'hours' => array_values(array_filter(is_array($column['hours'] ?? null) ? $column['hours'] : [], fn (mixed $row): bool => is_array($row) && filled($row['day'] ?? null))),
            'links' => array_values(array_filter(is_array($column['links'] ?? null) ? $column['links'] : [], fn (mixed $link): bool => is_array($link) && filled($link['label'] ?? null))),
        ];

        if (filled($column['heading']) || $column['lines'] !== [] || $column['hours'] !== [] || $column['links'] !== []) {
            $columns[] = $column;
        }
    }

    $legalLinks = array_values(array_filter(is_array($section->legalLinks ?? null) ? $section->legalLinks : [], fn (mixed $link): bool => is_array($link) && filled($link['label'] ?? null) && filled(PublicUrlSanitizer::sanitize($link['url'] ?? null))));
@endphp
<footer class="theme-footer fs fs-footer">
    <h2 class="sr-only">{{ __('capell-theme-foundation::generic.footer') }}</h2>
    <div class="fs-wrap">
        <div class="fs-footer__columns">
            <div>
                @if (filled($section->brandName ?? null))
                    <p class="fs-footer__brand">{{ $section->brandName }}</p>
                @endif
                @if (filled($section->summary ?? null))
                    <p class="fs-footer__about">{{ $section->summary }}</p>
                @endif
            </div>
            @foreach ($columns as $column)
                <div>
                    @if (filled($column['heading']))
                        <h3>{{ $column['heading'] }}</h3>
                    @endif
                    @foreach ($column['lines'] as $line)
                        <p>{{ $line }}</p>
                    @endforeach
                    @if ($column['hours'] !== [])
                        <dl>
                            @foreach ($column['hours'] as $row)
                                <div>
                                    <dt>{{ $row['day'] }}</dt>
                                    <dd>
                                        {{ filled($row['hours'] ?? null) ? $row['hours'] : __('capell-theme-foundation::generic.opening_closed') }}
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                    @if ($column['links'] !== [])
                        <ul>
                            @foreach ($column['links'] as $link)
                                @php
                                    $safeLinkUrl = PublicUrlSanitizer::sanitize($link['url'] ?? null);
                                @endphp
                                <li>
                                    @if (filled($safeLinkUrl))
                                        <a href="{{ $safeLinkUrl }}">
                                            <span
                                                >{{ BreakableAddress::html($link['label']) }}</span
                                            >
                                        </a>
                                    @else
                                        <span>{{ $link['label'] }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
        </div>
        @if (filled($section->legal ?? null) || $legalLinks !== [])
            <div
                class="fs-footer__base"
                data-privacy-consent-place
            >
                @if (filled($section->legal ?? null))
                    <p>{{ $section->legal }}</p>
                @endif
                @if ($legalLinks !== [])
                    <ul>
                        @foreach ($legalLinks as $link)
                            <li>
                                <a
                                    href="{{ PublicUrlSanitizer::sanitize($link['url']) }}"
                                    >{{ $link['label'] }}</a
                                >
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif
    </div>
</footer>
