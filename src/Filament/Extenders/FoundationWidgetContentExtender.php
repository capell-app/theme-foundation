<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Filament\Extenders;

use Capell\FoundationTheme\Enums\FoundationSectionWidgetComponentEnum;
use Capell\FoundationTheme\Support\SectionPicture;
use Capell\LayoutBuilder\Contracts\Extenders\WidgetContentExtender;
use Capell\LayoutBuilder\Filament\Components\Forms\Widget\WidgetPart;
use Capell\LayoutBuilder\Filament\Components\Forms\Widget\WidgetPicture;
use Capell\LayoutBuilder\Filament\Components\Forms\Widget\WordsInOtherLanguages;
use Capell\LayoutBuilder\Filament\Components\Forms\WidgetFileUpload;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\Words\WordsByLanguage;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Override;

/**
 * What an owner fills in for a section. Every field may stay empty: the section leaves that part out. A repeater saves
 * only the keys it has a field for, so a stored key without a field of its own is kept in a hidden one.
 */
final class FoundationWidgetContentExtender implements WidgetContentExtender
{
    private const string LINK_PATTERN = '/^(?:\/(?!\/)|#|https?:\/\/|mailto:|tel:)/i';

    /** @return list<Component> */
    #[Override]
    public function contentComponents(Schema $schema, string $component): array
    {
        return match (FoundationSectionWidgetComponentEnum::tryFrom($component)) {
            FoundationSectionWidgetComponentEnum::Navigation => $this->navigation(),
            FoundationSectionWidgetComponentEnum::Hero => $this->hero(),
            FoundationSectionWidgetComponentEnum::Features => $this->features($schema),
            FoundationSectionWidgetComponentEnum::ContentListing => $this->contentListing(),
            FoundationSectionWidgetComponentEnum::ContactSplit => $this->contactSplit(),
            FoundationSectionWidgetComponentEnum::OpeningHours => $this->openingHours(),
            FoundationSectionWidgetComponentEnum::Footer => $this->footer(),
            FoundationSectionWidgetComponentEnum::Cta => [...$this->words(), $this->links('meta.actions', 'buttons')],
            FoundationSectionWidgetComponentEnum::Proof,
            FoundationSectionWidgetComponentEnum::Search,
            FoundationSectionWidgetComponentEnum::Form => $this->words(),
            default => [],
        };
    }

    /** @return list<Component> */
    private function words(): array
    {
        return [
            $this->line('meta.heading', 'heading'),
            $this->paragraph('meta.summary', 'summary'),
        ];
    }

    /** @return list<Component> */
    private function navigation(): array
    {
        return [
            $this->line('meta.brandName', 'brand_name'),
            $this->link('meta.brandUrl', 'brand_url'),
            $this->links('meta.items', 'menu_links'),
            WidgetPart::group($this->word('button_part'), [
                $this->line('meta.ctaLabel', 'button_label'),
                $this->link('meta.ctaUrl', 'button_url'),
            ]),
            WidgetPart::group($this->word('notice_part'), [
                $this->line('meta.notice', 'notice'),
                $this->line('meta.noticeLabel', 'notice_label'),
                $this->link('meta.noticeUrl', 'notice_url'),
            ]),
        ];
    }

    /** @return list<Component> */
    private function hero(): array
    {
        return [
            $this->line('meta.eyebrow', 'small_line'),
            $this->line('meta.heading', 'heading'),
            $this->paragraph('meta.summary', 'summary'),
            $this->links('meta.actions', 'buttons'),
            $this->links('meta.trail', 'trail'),
            WidgetPart::drawsGeneralPicture('mediaUrl'),
            WidgetPart::group($this->word('picture_part'), [
                $this->line('meta.mediaAlt', 'picture_alt'),
                $this->line('meta.credit', 'credit'),
                $this->link('meta.creditUrl', 'credit_url'),
                $this->line('meta.licence', 'licence'),
                $this->link('meta.licenceUrl', 'licence_url'),
            ]),
        ];
    }

    /** @return list<Component> */
    private function features(Schema $schema): array
    {
        $record = $schema->getRecord();
        $meta = $record instanceof Widget ? $record->meta : null;
        // The section draws `items` before `features`, so an empty list there would hide the one that is stored.
        $path = is_array($meta) && ! is_array($meta['items'] ?? null) && is_array($meta['features'] ?? null) ? 'meta.features' : 'meta.items';
        $rows = array_filter((array) data_get($meta, substr($path, 5)), is_array(...));
        // The words of a tile stand under either name. The field shows them under the one they have.
        $words = array_column($rows, 'description') === [] && array_column($rows, 'summary') !== [] ? 'summary' : 'description';

        return [
            $this->line('meta.heading', 'heading'),
            $this->paragraph('meta.summary', 'summary'),
            $this->rows($path, 'tiles', 'title', [
                $this->line('type', 'small_line'),
                $this->line('title', 'heading'),
                $this->paragraph($words, 'summary'),
                $this->line('link_label', 'link_label'),
                $this->link('url', 'link_url'),
                $this->picture('image_alt'),
            ]),
        ];
    }

    /** @return list<Component> */
    private function contentListing(): array
    {
        return [
            $this->line('meta.heading', 'heading'),
            $this->paragraph('meta.summary', 'summary'),
            $this->rows('meta.items', 'list_rows', 'title', [
                $this->line('title', 'heading'),
                $this->paragraph('summary', 'summary'),
                $this->link('url', 'link_url'),
            ]),
            $this->line('meta.moreLabel', 'more_label'),
            $this->link('meta.moreUrl', 'more_url'),
            $this->rows('meta.pictures', 'pictures', 'alt', [
                $this->picture('alt'),
            ]),
        ];
    }

    /** @return list<Component> */
    private function contactSplit(): array
    {
        return [
            $this->line('meta.heading', 'heading'),
            $this->paragraph('meta.summary', 'summary'),
            Repeater::make('meta.address_lines')
                ->label($this->word('address_lines'))
                ->simple(TextInput::make('line')->maxLength(255))
                ->defaultItems(0),
            $this->rows('meta.opening_rows', 'opening_rows', 'day', [
                $this->line('day', 'opening_day'),
                $this->line('hours', 'opening_hours')->helperText(__('capell-theme-foundation::section_form.opening_hours_helper')),
            ]),
            $this->line('meta.answer_time', 'answer_time')->helperText(__('capell-theme-foundation::section_form.answer_time_helper')),
        ];
    }

    /** @return list<Component> */
    private function openingHours(): array
    {
        return [
            $this->line('meta.heading', 'heading'),
            $this->paragraph('meta.summary', 'summary'),
            $this->rows('meta.rows', 'opening_rows', 'day', [
                $this->line('day', 'opening_day'),
                $this->line('hours', 'opening_hours')->helperText(__('capell-theme-foundation::section_form.opening_hours_helper')),
                $this->line('note', 'opening_note'),
            ]),
            $this->paragraph('meta.note', 'opening_footnote'),
            $this->line('meta.notesHeading', 'notes_heading'),
            $this->rows('meta.notes', 'notes', 'title', [
                $this->line('title', 'heading'),
                $this->paragraph('description', 'summary'),
            ]),
        ];
    }

    /** @return list<Component> */
    private function footer(): array
    {
        return [
            $this->line('meta.brandName', 'brand_name'),
            $this->paragraph('meta.summary', 'summary'),
            $this->rows('meta.columns', 'footer_columns', 'heading', [
                $this->line('heading', 'heading'),
                Repeater::make('lines')
                    ->label($this->word('footer_lines'))
                    ->simple(TextInput::make('line')->maxLength(255))
                    ->defaultItems(0),
                $this->rows('hours', 'opening_rows', 'day', [
                    $this->line('day', 'opening_day'),
                    $this->line('hours', 'opening_hours'),
                ]),
                $this->links('links', 'footer_links'),
            ]),
            $this->line('meta.legal', 'legal'),
            $this->links('meta.legalLinks', 'legal_links'),
        ];
    }

    private function links(string $path, string $word): Repeater
    {
        return $this->rows($path, $word, 'label', [
            $this->line('label', 'link_label'),
            $this->link('url', 'link_url'),
        ]);
    }

    /** The picture of a row, with what it shows. Its address stands behind "More". */
    private function picture(string $words): WidgetPicture
    {
        return WidgetPicture::make(
            WidgetFileUpload::make(SectionPicture::UPLOAD)
                ->label($this->word('picture'))
                ->disk(SectionPicture::DISK)
                ->directory('theme-foundation')
                ->visibility('public')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif']),
            description: [$this->line($words, 'picture_alt')],
            more: [$this->link('image', 'picture_url')],
            address: 'image',
        );
    }

    private function link(string $path, string $word): TextInput
    {
        return $this->line($path, $word)
            ->maxLength(2048)
            ->regex(self::LINK_PATTERN)
            ->validationMessages(['regex' => __('capell-theme-foundation::section_form.link_invalid')]);
    }

    private function line(string $path, string $word): TextInput
    {
        return TextInput::make($path)->label($this->word($word))->maxLength(255);
    }

    private function paragraph(string $path, string $word): Textarea
    {
        return Textarea::make($path)->label($this->word($word))->rows(3)->maxLength(1000);
    }

    /** @param  list<Component>  $fields */
    private function rows(string $path, string $word, string $titleField, array $fields): Repeater
    {
        $names = array_map(static fn (Field $field): string => $field->getName(), WidgetPart::fields($fields));

        return Repeater::make($path)
            ->label($this->word($word))
            ->schema(static function (Repeater $component) use ($fields, $names): array {
                $rows = $component->getRawState();
                $stored = [];

                foreach (is_array($rows) ? $rows : [] as $row) {
                    $stored += is_array($row) ? $row : [];
                }

                $kept = array_filter(array_diff(array_keys($stored), $names, [WordsByLanguage::KEY]), is_string(...));

                return [...WordsInOtherLanguages::offer($fields), ...array_map(static fn (string $key): Hidden => Hidden::make($key), array_values($kept))];
            })
            ->defaultItems(0)
            ->reorderable()
            ->collapsed()
            ->itemLabel(static fn (array $state): ?string => is_string($state[$titleField] ?? null) ? $state[$titleField] : null);
    }

    private function word(string $key): string
    {
        return __('capell-theme-foundation::section_form.' . $key);
    }
}
