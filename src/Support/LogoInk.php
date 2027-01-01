<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Support;

use Capell\Core\Contracts\Media\MediaContract;
use Capell\Core\Models\Media;
use Capell\FoundationTheme\Data\FoundationThemeTokensData;
use DateTimeInterface;
use DOMDocument;
use DOMElement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Reads from a logo's own colours whether it was drawn for a dark or for a light background, so that a white logo gets
 * no white plate. Each file is read once.
 */
final class LogoInk
{
    /** Darker than this is under 3:1 on a near-black header. */
    private const float LOST_ON_DARK = 0.13;

    /** Lighter than this is under 3:1 on white. */
    private const float LOST_ON_LIGHT = 0.3;

    private const int SAMPLE_WIDTH = 64;

    private const int MAX_BYTES = 8_000_000;

    /** A drawing takes many times its own size to read. */
    private const int MAX_DRAWING_BYTES = 1_000_000;

    private const int MAX_PIXELS = 16_000_000;

    /** Four for the picture, four for the file it is unpacked from, and some to spare. */
    private const int BYTES_PER_PIXEL = 10;

    /** One in this many points may be lost, such as the soft edge of a letter. */
    private const int LOST_POINTS = 20;

    /** True for a light logo, false for a dark one, null when it is both or its file cannot be read. */
    public static function isLight(MediaContract $logo): ?bool
    {
        if (! $logo instanceof Model) {
            return null;
        }

        $changedAt = $logo->getAttribute('updated_at');
        // A library numbers its pictures on its own, so its first picture is not the first upload.
        $library = $logo instanceof Media ? '' : $logo->getTable() . '.';
        $id = $logo->getKey();
        $key = sprintf('capell-theme-foundation.logo-ink.%s%d.%d', $library, is_numeric($id) ? (int) $id : 0, $changedAt instanceof DateTimeInterface ? $changedAt->getTimestamp() : 0);
        $known = Cache::get($key);

        if (! is_string($known)) {
            $known = self::read($logo);
            // A file that could not be read now may be there later, for example while it is still being copied.
            Cache::put($key, $known, $known === 'unread' ? now()->addHour() : now()->addMonth());
        }

        return match ($known) {
            'light' => true,
            'dark' => false,
            default => null,
        };
    }

    private static function read(MediaContract&Model $logo): string
    {
        try {
            $size = $logo->getAttribute('size');
            $size = is_numeric($size) ? (int) $size : 0;
            $disk = $logo->getAttribute('disk');
            $path = $logo instanceof Media ? $logo->getPathRelativeToRoot() : $logo->getPath();

            if ($size > self::MAX_BYTES || ! self::hasRoomFor($size * 2)) {
                return 'unread';
            }

            $contents = Storage::disk(is_string($disk) ? $disk : null)->get($path);
            $luminances = match (true) {
                ! is_string($contents) => [],
                strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'svg' => self::luminancesOfDrawing($contents),
                default => self::luminancesOfPicture($contents),
            };
        } catch (Throwable) {
            return 'unread';
        }

        if ($luminances === []) {
            return 'unread';
        }

        $dark = count(array_filter($luminances, static fn (float $luminance): bool => $luminance < self::LOST_ON_DARK));
        $light = count(array_filter($luminances, static fn (float $luminance): bool => $luminance > self::LOST_ON_LIGHT));

        $few = intdiv(count($luminances), self::LOST_POINTS);

        // A light mark beside a dark name is not a light logo: without a plate the name is lost on a dark header.
        return match (true) {
            $dark <= $few && $light > $few => 'light',
            $light <= $few && $dark > $few => 'dark',
            default => 'both',
        };
    }

    /** Running out of memory ends the page and cannot be caught, so the room is counted first. */
    private static function hasRoomFor(int $bytes): bool
    {
        $limit = ini_parse_quantity(ini_get('memory_limit'));

        // Memory that PHP holds but no longer uses is in pieces too small for a picture, so it counts as taken.
        return $limit <= 0 || $bytes < $limit - memory_get_usage(true);
    }

    /** @return list<float> one for each visible point of a small copy */
    private static function luminancesOfPicture(string $contents): array
    {
        $size = @getimagesizefromstring($contents);

        if ($size === false || $size[0] * $size[1] > self::MAX_PIXELS || ! self::hasRoomFor($size[0] * $size[1] * self::BYTES_PER_PIXEL) || ! function_exists('imagecreatefromstring')) {
            return [];
        }

        $picture = @imagecreatefromstring($contents);

        if ($picture === false) {
            return [];
        }

        $width = max(1, min(self::SAMPLE_WIDTH, $size[0]));
        $height = max(1, min(self::SAMPLE_WIDTH, (int) round($size[1] * $width / $size[0])));
        $sample = imagecreatetruecolor($width, $height);
        imagealphablending($sample, false);
        imagecopyresampled($sample, $picture, 0, 0, 0, 0, $width, $height, $size[0], $size[1]);
        $luminances = [];

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $point = (int) imagecolorat($sample, $x, $y);

                // GD counts from 0 for solid to 127 for clear. A thin letter is mostly clear in the small copy.
                if ((($point >> 24) & 0x7F) < 112) {
                    $luminances[] = (float) FoundationThemeTokensData::relativeLuminance(sprintf('#%06x', $point & 0xFFFFFF));
                }
            }
        }

        return $luminances;
    }

    /**
     * The page draws an SVG logo without the attributes of its outer element and without its style sheet, so neither
     * counts here.
     *
     * @return list<float> one for each colour the drawing is painted in
     */
    private static function luminancesOfDrawing(string $contents): array
    {
        if ($contents === '' || strlen($contents) > self::MAX_DRAWING_BYTES) {
            return [];
        }

        $drawing = new DOMDocument;
        $previous = libxml_use_internal_errors(true);

        try {
            $drawing->loadXML($contents, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $root = $drawing->documentElement;
        $luminances = [];

        foreach (array_keys($root instanceof DOMElement ? self::paintsWithin($root, 'black', 'none') : []) as $paint) {
            // A gradient counts by its stops, and `currentColor` is the colour of the text around the logo.
            if (in_array($paint, ['none', 'transparent', 'currentcolor'], true) || str_starts_with($paint, 'url(')) {
                continue;
            }

            $luminance = FoundationThemeTokensData::relativeLuminance(match ($paint) {
                'white' => '#ffffff',
                'black' => '#000000',
                default => $paint,
            });
            // A colour that cannot be read here may be light or dark.
            array_push($luminances, ...($luminance === null ? [0.0, 1.0] : [$luminance]));
        }

        return $luminances;
    }

    /** @return array<string, true> by colour; a shape that names none is black */
    private static function paintsWithin(DOMElement $parent, string $fill, string $stroke): array
    {
        $paints = [];

        foreach ($parent->childNodes as $node) {
            // What a clip or a mask is filled with is never seen.
            if (! $node instanceof DOMElement || in_array($node->localName, ['clipPath', 'mask', 'style'], true)) {
                continue;
            }

            $ownFill = self::paint($node, 'fill') ?? $fill;
            $ownStroke = self::paint($node, 'stroke') ?? $stroke;
            $paints += array_fill_keys(match ($node->localName) {
                'path', 'rect', 'circle', 'ellipse', 'polygon', 'polyline', 'text', 'tspan' => [$ownFill, $ownStroke],
                'line' => [$ownStroke],
                'stop' => [self::paint($node, 'stop-color') ?? 'black'],
                'image' => ['a picture'],
                default => [],
            }, true);
            $paints += self::paintsWithin($node, $ownFill, $ownStroke);
        }

        return $paints;
    }

    private static function paint(DOMElement $element, string $property): ?string
    {
        $value = preg_match('/(?:^|;)\s*' . $property . '\s*:([^;]+)/i', $element->getAttribute('style'), $style) === 1
            ? $style[1]
            : $element->getAttribute($property);
        $value = strtolower(trim($value));

        return in_array($value, ['', 'inherit'], true) ? null : $value;
    }
}
