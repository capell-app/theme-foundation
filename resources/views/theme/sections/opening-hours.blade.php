@php
    $rows = array_values(array_filter(is_array($section->rows ?? null) ? $section->rows : [], fn (mixed $row): bool => is_array($row) && filled($row['day'] ?? null)));
    $notes = array_values(array_filter(is_array($section->notes ?? null) ? $section->notes : [], fn (mixed $note): bool => is_array($note) && (filled($note['title'] ?? null) || filled($note['description'] ?? null))));
    $hasRowNotes = collect($rows)->contains(fn (array $row): bool => filled($row['note'] ?? null));
    $noteHeading = filled($section->notesHeading ?? null) || filled($section->heading ?? null) ? 'h3' : 'h2';
@endphp
@if ($rows !== [] || $notes !== [] || filled($section->heading ?? null) || filled($section->summary ?? null))
    <section
        @class(['theme-opening-hours fs fs-hours', 'fs-pale' => ($section->tone ?? null) !== 'plain'])
    >
        <div
            @class(['fs-wrap', 'fs-hours__columns' => $notes !== [] && $rows !== []])
        >
            @if ($rows !== [] || filled($section->heading ?? null) || filled($section->summary ?? null))
                <div>
                    @if (filled($section->heading ?? null))
                        <h2 class="fs-heading">{{ $section->heading }}</h2>
                    @endif
                    @if (filled($section->summary ?? null))
                        <p class="fs-intro">{{ $section->summary }}</p>
                    @endif
                    @if ($rows !== [])
                        <table>
                            <thead class="sr-only">
                                <tr>
                                    <th scope="col">
                                        {{ __('capell-theme-foundation::generic.opening_day') }}
                                    </th>
                                    <th scope="col">
                                        {{ __('capell-theme-foundation::generic.opening_hours') }}
                                    </th>
                                    @if ($hasRowNotes)
                                        <th scope="col">
                                            {{ __('capell-theme-foundation::generic.opening_note') }}
                                        </th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        <th scope="row">{{ $row['day'] }}</th>
                                        <td>
                                            {{ filled($row['hours'] ?? null) ? $row['hours'] : __('capell-theme-foundation::generic.opening_closed') }}
                                        </td>
                                        @if ($hasRowNotes)
                                            <td>{{ $row['note'] ?? '' }}</td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                    @if (filled($section->note ?? null))
                        <p class="fs-text fs-hours__note">{{ $section->note }}</p>
                    @endif
                </div>
            @endif

            @if ($notes !== [])
                <div>
                    @if (filled($section->notesHeading ?? null))
                        <h2 class="fs-heading">{{ $section->notesHeading }}</h2>
                    @endif
                    <ul class="fs-bars">
                        @foreach ($notes as $note)
                            <li>
                                @if (filled($note['title'] ?? null))
                                    <{{ $noteHeading }} class="fs-subheading">
                                        {{ $note['title'] }}
                                    </{{ $noteHeading }}>
                                @endif
                                @if (filled($note['description'] ?? null))
                                    <p class="fs-text">{{ $note['description'] }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </section>
@endif
