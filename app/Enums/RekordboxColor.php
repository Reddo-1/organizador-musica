<?php

namespace App\Enums;

/** The eight track colours of rekordbox, written in its XML as Colour="0xRRGGBB". */
enum RekordboxColor: string
{
    case Pink = 'pink';
    case Red = 'red';
    case Orange = 'orange';
    case Yellow = 'yellow';
    case Green = 'green';
    case Aqua = 'aqua';
    case Blue = 'blue';
    case Purple = 'purple';

    public function label(): string
    {
        return match ($this) {
            self::Pink => 'Rosa',
            self::Red => 'Rojo',
            self::Orange => 'Naranja',
            self::Yellow => 'Amarillo',
            self::Green => 'Verde',
            self::Aqua => 'Turquesa',
            self::Blue => 'Azul',
            self::Purple => 'Morado',
        };
    }

    public function hex(): string
    {
        return match ($this) {
            self::Pink => '#FF007F',
            self::Red => '#FF0000',
            self::Orange => '#FFA500',
            self::Yellow => '#FFFF00',
            self::Green => '#00FF00',
            self::Aqua => '#25FDE9',
            self::Blue => '#0000FF',
            self::Purple => '#660099',
        };
    }

    /** The colour of a "0xRRGGBB" value; one that is not among the eight takes the closest. */
    public static function fromXml(?string $value): ?self
    {
        if (! preg_match('/^(?:0x|#)?([0-9a-f]{6})$/i', trim((string) $value), $match)) {
            return null;
        }

        $rgb = sscanf($match[1], '%2x%2x%2x');
        $closest = null;
        $best = PHP_INT_MAX;

        foreach (self::cases() as $color) {
            $other = sscanf(substr($color->hex(), 1), '%2x%2x%2x');
            $distance = ($rgb[0] - $other[0]) ** 2 + ($rgb[1] - $other[1]) ** 2 + ($rgb[2] - $other[2]) ** 2;

            if ($distance < $best) {
                [$closest, $best] = [$color, $distance];
            }
        }

        return $closest;
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return array_combine(array_column(self::cases(), 'value'), array_map(fn (self $color): string => $color->label(), self::cases()));
    }
}
