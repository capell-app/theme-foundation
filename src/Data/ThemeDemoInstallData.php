<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Data;

use Capell\FoundationTheme\Support\Demo\ThemeDemoKept;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Data;

final class ThemeDemoInstallData extends Data
{
    /** @var array<int, string> */
    public readonly array $siteNames;

    /** @var array<int, string> */
    public readonly array $languageCodes;

    public readonly string $baseUrl;

    public readonly ?string $profile;

    /** Counted by the installer, for the command to tell. */
    #[Computed]
    public readonly ThemeDemoKept $kept;

    /**
     * @param  array<int, string>  $siteNames
     * @param  array<int, string>  $languageCodes
     */
    public function __construct(
        array $siteNames,
        array $languageCodes,
        string $baseUrl,
        public readonly bool $force = false,
        ?string $profile = null,
    ) {
        $this->siteNames = $this->normalizeStrings($siteNames);
        $this->languageCodes = array_map(
            strtolower(...),
            $this->normalizeStrings($languageCodes),
        );
        $this->baseUrl = rtrim(trim($baseUrl), '/');
        $this->profile = $profile === null || trim($profile) === '' ? null : trim($profile);
        $this->kept = new ThemeDemoKept;
    }

    /**
     * @param  array<int, string>  $values
     * @return array<int, string>
     */
    private function normalizeStrings(array $values): array
    {
        return array_values(array_filter(
            array_map(
                trim(...),
                $values,
            ),
            static fn (string $value): bool => $value !== '',
        ));
    }
}
