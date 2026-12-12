<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions\DesignSpec;

use Capell\FoundationTheme\Data\DesignSpec\DesignSpecColorModeData;
use Capell\FoundationTheme\Data\DesignSpec\DesignSpecData;
use LogicException;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

/** @method static string run(DesignSpecData $specification) */
final class RenderFoundationDesignTokensAction
{
    use AsFake;
    use AsObject;

    /** Public token contract: density is a unitless multiplier blocks scale spacing by. */
    public const array DENSITY_VALUES = ['compact' => '0.85', 'comfortable' => '1', 'spacious' => '1.15'];

    /** Public token contract: radius is a length blocks use directly. */
    public const array RADIUS_VALUES = ['none' => '0rem', 'small' => '0.375rem', 'medium' => '0.625rem', 'large' => '1rem'];

    public function handle(DesignSpecData $specification): string
    {
        return ":root{\n" . $this->colorTokens($specification->palette->light)
            . "  --capell-container:{$specification->layout->container};\n"
            . "  --capell-density:{$this->contractValue(self::DENSITY_VALUES, $specification->layout->density)};\n"
            . "  --capell-spacing:{$specification->layout->spacing};\n"
            . "  --capell-radius:{$this->contractValue(self::RADIUS_VALUES, $specification->layout->radius)};\n"
            . "}\n.dark{\n" . $this->colorTokens($specification->palette->dark) . "}\n";
    }

    /** @param array<string, string> $values */
    private function contractValue(array $values, string $choice): string
    {
        return $values[$choice] ?? throw new LogicException("Unknown DesignSpec layout choice [{$choice}].");
    }

    private function colorTokens(DesignSpecColorModeData $colors): string
    {
        $tokens = get_object_vars($colors);
        ksort($tokens, SORT_STRING);

        $output = '';
        foreach ($tokens as $name => $value) {
            if (! is_string($name) || ! is_string($value)) {
                throw new LogicException('DesignSpec color tokens must be strings.');
            }

            $output .= "  --capell-color-{$name}:{$value};\n";
        }

        return $output;
    }
}
