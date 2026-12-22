<?php

declare(strict_types=1);

/**
 * Einheitlicher Blick auf Symcon-Variablen: Wertebereich, Auswahlwerte und Einheit kommen aus der Darstellung
 * (ab Symcon 8) oder, bei der Darstellung "Legacy Profil", aus dem Variablenprofil.
 */
final class NSPanelVariable
{
    private const LEGACY = '{4153A8D4-5C33-C65F-C1F3-7B61AAF99B1C}';
    private const SHUTTER = '{6075FC22-69AF-B110-3749-C24138883082}';
    private const PLAYBACK = '{2F0FF5B0-FC86-117B-DDAA-2D2D33C3F8AC}';

    public static function exists(int $id): bool
    {
        return $id >= 10000 && IPS_VariableExists($id);
    }

    /**
     * @return array{type:int,min:float,max:float,step:float,digits:int,prefix:string,suffix:string,options:array<int,array{value:mixed,caption:string,color:int}>,profile:string,presentation:string,open:float,closed:float}
     */
    public static function describe(int $id): array
    {
        $type = IPS_GetVariable($id)['VariableType'];
        $result = [
            'type'         => $type,
            'min'          => 0.0,
            'max'          => $type === VARIABLETYPE_BOOLEAN ? 1.0 : 100.0,
            'step'         => 1.0,
            'digits'       => $type === VARIABLETYPE_FLOAT ? 1 : 0,
            'prefix'       => '',
            'suffix'       => '',
            'options'      => [],
            'profile'      => '',
            'presentation' => '',
            'open'         => 100.0,
            'closed'       => 0.0
        ];
        $presentation = IPS_GetVariablePresentation($id);
        $result['presentation'] = strtoupper((string) ($presentation['PRESENTATION'] ?? ''));

        if ($result['presentation'] === self::LEGACY) {
            return self::describeProfile($result, (string) ($presentation['PROFILE'] ?? ''));
        }

        if ($result['presentation'] === self::PLAYBACK) {
            $result['options'] = self::profileOptions('~PlaybackPreviousNext');
            return $result;
        }

        if (is_numeric($presentation['MIN'] ?? null) && is_numeric($presentation['MAX'] ?? null) && $presentation['MAX'] > $presentation['MIN']) {
            $result['min'] = (float) $presentation['MIN'];
            $result['max'] = (float) $presentation['MAX'];
        }
        if (is_numeric($presentation['STEP_SIZE'] ?? null) && $presentation['STEP_SIZE'] > 0) {
            $result['step'] = (float) $presentation['STEP_SIZE'];
        }
        if (is_numeric($presentation['DIGITS'] ?? null)) {
            $result['digits'] = (int) $presentation['DIGITS'];
        }
        $result['prefix'] = (string) ($presentation['PREFIX'] ?? '');
        $result['suffix'] = (string) ($presentation['SUFFIX'] ?? '');

        $options = $presentation['OPTIONS'] ?? '[]';
        $options = is_string($options) ? json_decode($options, true) : $options;
        foreach (is_array($options) ? $options : [] as $option) {
            if (!is_array($option) || !array_key_exists('Value', $option)) {
                continue;
            }
            $color = (int) ($option['Color'] ?? (($option['ColorActive'] ?? false) ? ($option['ColorValue'] ?? -1) : -1));
            $result['options'][] = ['value' => $option['Value'], 'caption' => (string) ($option['Caption'] ?? ''), 'color' => $color];
        }

        if ($result['presentation'] === self::SHUTTER) {
            $result['open'] = (float) ($presentation['OPEN_OUTSIDE_VALUE'] ?? 0);
            $result['closed'] = (float) ($presentation['CLOSE_INSIDE_VALUE'] ?? 100);
            $result['min'] = min($result['open'], $result['closed']);
            $result['max'] = max($result['open'], $result['closed']);
        } else {
            $result['open'] = $result['max'];
            $result['closed'] = $result['min'];
        }
        return $result;
    }

    /**
     * Wert als Prozent zwischen Minimum und Maximum.
     */
    public static function percent(int $id): int
    {
        $info = self::describe($id);
        return self::isReversed($info) ? self::toPercent($id, $info['max'], $info['min']) : self::toPercent($id, $info['min'], $info['max']);
    }

    /**
     * Prozentwert in den Wertebereich der Variable umrechnen und auf die Schrittweite runden.
     */
    public static function fromPercent(int $id, float $percent): bool|int|float|string
    {
        $info = self::describe($id);
        return self::isReversed($info) ? self::inRange($id, $percent, $info['max'], $info['min']) : self::inRange($id, $percent, $info['min'], $info['max']);
    }

    /**
     * Rollladenposition, 100 = offen. $invert dreht die Richtung um.
     */
    public static function position(int $id, bool $invert): int
    {
        $info = self::describe($id);
        [$closed, $open] = $invert ? [$info['open'], $info['closed']] : [$info['closed'], $info['open']];
        return self::toPercent($id, $closed, $open);
    }

    public static function fromPosition(int $id, float $percent, bool $invert): bool|int|float|string
    {
        $info = self::describe($id);
        [$closed, $open] = $invert ? [$info['open'], $info['closed']] : [$info['closed'], $info['open']];
        return self::inRange($id, $percent, $closed, $open);
    }

    public static function isActive(int $id): bool
    {
        $value = GetValue($id);
        if (is_bool($value)) {
            return $value;
        }
        if (is_string($value)) {
            return !in_array(strtolower(trim($value)), ['', '0', 'false', 'off', 'aus', 'not_home', 'closed'], true);
        }
        $info = self::describe($id);
        return self::isReversed($info) ? (float) $value < $info['max'] : (float) $value > $info['min'];
    }

    /**
     * Wert für Ein oder Aus, passend zum Typ der Variable.
     */
    public static function switchValue(int $id, bool $on): bool|int|float|string
    {
        return self::fromPercent($id, $on ? 100 : 0);
    }

    /**
     * Wert in den Typ der Variable umwandeln.
     */
    public static function cast(int $id, mixed $value): bool|int|float|string
    {
        return match (IPS_GetVariable($id)['VariableType']) {
            VARIABLETYPE_BOOLEAN => (bool) $value,
            VARIABLETYPE_INTEGER => (int) round((float) $value),
            VARIABLETYPE_FLOAT   => (float) $value,
            default              => (string) $value
        };
    }

    /**
     * Index des aktuellen Werts in den Auswahlwerten, null ohne Treffer.
     *
     * @param array<int,array{value:mixed,caption:string,color:int}> $options
     */
    public static function optionIndex(int $id, array $options): ?int
    {
        $value = GetValue($id);
        foreach ($options as $index => $option) {
            if (self::cast($id, $option['value']) === $value) {
                return $index;
            }
        }
        return null;
    }

    public static function formatted(int $id): string
    {
        return trim((string) @GetValueFormatted($id));
    }

    /**
     * Zahlenwert ohne Einheit, für den Symbolbereich der Kachelkarte.
     */
    public static function plain(int $id): string
    {
        $value = GetValue($id);
        if (is_int($value) || is_float($value)) {
            $info = self::describe($id);
            if ($info['options'] === []) {
                return number_format((float) $value, max(0, $info['digits']), ',', '');
            }
        }
        return self::formatted($id);
    }

    /**
     * Umgekehrte Profile wie ~Intensity.100.Reversed zählen rückwärts. Die Richtung von Rollläden regeln open und closed.
     */
    private static function isReversed(array $info): bool
    {
        return str_ends_with($info['profile'], '.Reversed') && !str_starts_with($info['profile'], '~Shutter');
    }

    private static function describeProfile(array $result, string $name): array
    {
        $result['profile'] = $name;
        if ($name === '' || !IPS_VariableProfileExists($name)) {
            return $result;
        }
        $profile = IPS_GetVariableProfile($name);
        if ($profile['MaxValue'] > $profile['MinValue']) {
            $result['min'] = (float) $profile['MinValue'];
            $result['max'] = (float) $profile['MaxValue'];
        }
        if ($profile['StepSize'] > 0) {
            $result['step'] = (float) $profile['StepSize'];
        }
        $result['digits'] = (int) $profile['Digits'];
        $result['prefix'] = $profile['Prefix'];
        $result['suffix'] = $profile['Suffix'];
        $result['options'] = self::profileOptions($name);

        // ~Shutter: 0 = offen, 100 = geschlossen. Die umgekehrten Profile und alle übrigen: Maximum = offen
        $openAtMinimum = str_starts_with($name, '~Shutter') && !str_ends_with($name, '.Reversed') && $result['type'] !== VARIABLETYPE_BOOLEAN;
        $result['open'] = $openAtMinimum ? $result['min'] : $result['max'];
        $result['closed'] = $openAtMinimum ? $result['max'] : $result['min'];
        return $result;
    }

    private static function profileOptions(string $name): array
    {
        $options = [];
        foreach (IPS_GetVariableProfile($name)['Associations'] as $association) {
            $options[] = ['value' => $association['Value'], 'caption' => $association['Name'], 'color' => (int) $association['Color']];
        }
        return $options;
    }

    private static function toPercent(int $id, float $from, float $to): int
    {
        $value = GetValue($id);
        if (!is_numeric($value) && !is_bool($value)) {
            return 0;
        }
        return (int) round(max(0, min(100, NSPanelFormat::scale((float) $value, $from, $to, 0, 100))));
    }

    private static function inRange(int $id, float $percent, float $from, float $to): bool|int|float|string
    {
        $value = NSPanelFormat::scale(max(0, min(100, $percent)), 0, 100, $from, $to);
        $info = self::describe($id);
        if ($info['type'] === VARIABLETYPE_BOOLEAN) {
            return $value >= 0.5;
        }
        $value = $info['min'] + round(($value - $info['min']) / $info['step']) * $info['step'];
        return self::cast($id, round(min($info['max'], $value), 6));
    }
}
