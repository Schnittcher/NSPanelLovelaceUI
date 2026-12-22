<?php

declare(strict_types=1);

/**
 * Reine Umrechnungen und Textbausteine für das Displayprotokoll von NSPanel Lovelace UI (TFT-Version 55).
 */
final class NSPanelFormat
{
    public const COLOR_ON = 65222;
    public const COLOR_OFF = 17299;
    public const COLOR_WHITE = 65535;

    /**
     * Farbe 0xRRGGBB in das RGB565-Format des Displays umrechnen.
     */
    public static function rgb565(int $color): int
    {
        return ((($color >> 16) & 0xFF) >> 3) << 11 | ((($color >> 8) & 0xFF) >> 2) << 5 | (($color & 0xFF) >> 3);
    }

    /**
     * Farbe abdunkeln. Das untere Viertel bleibt ausgespart, damit die Farbe erkennbar bleibt.
     */
    public static function dim(int $color, int $percent): int
    {
        $factor = (70 + 185 * max(0, min(100, $percent)) / 100) / 255;
        $red = (int) ((($color >> 16) & 0xFF) * $factor);
        $green = (int) ((($color >> 8) & 0xFF) * $factor);
        $blue = (int) (($color & 0xFF) * $factor);
        return $red << 16 | $green << 8 | $blue;
    }

    /**
     * Die Tilde trennt die Felder des Protokolls und darf in Texten nicht vorkommen.
     */
    public static function text(string $text): string
    {
        return str_replace(['~', "\r\n", "\n"], ['-', "\n", "\r\n"], $text);
    }

    public static function entity(string $type, string $name = '', string $icon = '', int|string $color = '', string $display = '', string $value = ''): string
    {
        return implode('~', [$type, $name, $icon, $color, self::text($display), self::text($value)]);
    }

    public static function emptyEntity(): string
    {
        return self::entity('delete');
    }

    public static function scale(float $value, float $sourceMin, float $sourceMax, float $targetMin, float $targetMax): float
    {
        if ($sourceMax === $sourceMin) {
            return $targetMin;
        }
        return ($value - $sourceMin) / ($sourceMax - $sourceMin) * ($targetMax - $targetMin) + $targetMin;
    }

    /**
     * Position auf dem Farbkreis (x, y, Durchmesser) in eine Farbe 0xRRGGBB umrechnen.
     */
    public static function wheelToColor(int $x, int $y, int $size): int
    {
        if ($size <= 0) {
            return 0xFFFFFF;
        }
        $radius = $size / 2;
        $dx = ($x - $radius) / $radius;
        $dy = ($radius - $y) / $radius;
        $saturation = sqrt($dx * $dx + $dy * $dy);
        if ($saturation > 1) {
            $saturation = 0;
        }
        $hue = fmod(rad2deg(atan2($dy, $dx)) + 360, 360) / 60;
        $channel = function (int $offset) use ($hue, $saturation): int
        {
            $k = fmod($offset + $hue, 6);
            return (int) round(255 * (1 - $saturation * max(0, min($k, 4 - $k, 1))));
        };
        return $channel(5) << 16 | $channel(3) << 8 | $channel(1);
    }

    /**
     * Anordnung der Betriebsarten auf der Klimakarte. Auf EU und US quer werden wenige Schaltflächen mittig verteilt.
     *
     * @param array<int,string> $modes je Betriebsart "icon~farbe~status~name"
     */
    public static function climateModes(array $modes, string $model): string
    {
        $modes = array_slice(array_values($modes), 0, 8);
        $positions = [
            1 => [1],
            2 => [2, 5],
            3 => [2, 4, 6],
            4 => [1, 3, 5, 7]
        ];
        $target = $model === 'us-p' ? array_keys($modes) : ($positions[count($modes)] ?? array_keys($modes));
        $slots = array_fill(0, 8, '~~~');
        foreach ($modes as $index => $mode) {
            $slots[$target[$index]] = $mode;
        }
        return implode('~', $slots);
    }
}
