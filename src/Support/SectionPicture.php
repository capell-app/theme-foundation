<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support;

use Capell\Core\Actions\ResolveImageSourceDataAction;
use Capell\Core\Contracts\Media\MediaContract;
use Capell\FoundationTheme\Actions\ResolvePublicImageAction;
use Capell\LayoutBuilder\Models\Widget;
use Illuminate\Support\Facades\Storage;

/** The picture of a card in a section: the one somebody uploaded, or else the address that the card came with. */
final class SectionPicture
{
    public const string DISK = 'public';

    public const string UPLOAD = 'pictureUpload';

    public static function of(mixed $row): mixed
    {
        if (! is_array($row)) {
            return $row;
        }

        $upload = $row[self::UPLOAD] ?? null;
        unset($row[self::UPLOAD]);

        if (! is_string($upload) || $upload === '') {
            return $row;
        }

        return [...$row, 'image' => self::withoutSite(Storage::disk(self::DISK)->url($upload))];
    }

    /**
     * The picture somebody chose for the whole widget, in the names the hero draws: it goes before the one the
     * section came with. What it shows is typed in the section, beside it.
     *
     * @param  array<array-key, mixed>  $section
     * @return array<array-key, mixed>
     */
    public static function inHero(Widget $widget, array $section): array
    {
        $media = $widget->relationLoaded('image') ? $widget->getRelation('image') : null;
        $chosen = ResolvePublicImageAction::run($widget, $media);
        $picture = $chosen instanceof MediaContract ? ResolveImageSourceDataAction::run($chosen, $chosen) : $chosen;
        $address = $picture?->media?->getUrl() ?? $picture?->url;

        if (! is_string($address) || $address === '') {
            return $section;
        }

        return [...$section, 'mediaUrl' => self::withoutSite($address)];
    }

    /** Without the site's own address in front: a full one is not drawn on a site without https. */
    private static function withoutSite(string $address): string
    {
        $site = rtrim(url('/'), '/') . '/';

        return str_starts_with($address, $site) ? '/' . substr($address, strlen($site)) : $address;
    }
}
