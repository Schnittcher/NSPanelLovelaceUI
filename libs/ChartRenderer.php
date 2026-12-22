<?php

declare(strict_types=1);

/**
 * Diagrammkarten (Balken und Linie) aus den verdichteten Werten des Archivs.
 *
 * Das Display rechnet ganzzahlig und zeigt Achsenwerte durch 10 geteilt an. Werte werden deshalb mit 10 multipliziert und
 * bei Bedarf um eine Zehnerpotenz verschoben, die in der Achsenbeschriftung steht.
 */
trait NSPanelChartRenderer
{
    private const ARCHIVE_MODULE = '{43192F0B-135B-4CE7-A0A7-1475603F3060}';

    // Größte Textlänge, die das Display je Karte aufnimmt
    private const CHART_LENGTH = ['cardChart' => 275, 'cardLChart' => 512];

    // Höhe und Breite der Zeichenfläche in Punkten
    private const CHART_SIZE = ['eu' => [196, 345], 'us-l' => [196, 345], 'us-p' => [346, 215]];

    // Breite der Zeitachse in den Einheiten, die an das Display gehen
    private const CHART_SPAN = 300;

    private function isChart(array $card): bool
    {
        return isset(self::CHART_LENGTH[$card['cardType'] ?? '']);
    }

    /**
     * Inhalt der Diagrammkarte ohne Überschrift und Navigation. null heißt: Es gibt nichts zu zeichnen, das Display
     * würde dann durch null teilen.
     */
    private function renderChart(array $card): ?string
    {
        $points = $this->chartPoints($card);
        $bars = $card['cardType'] === 'cardChart';
        $values = array_column($points, 'value');
        if ($bars) {
            // Balken unter null kennt das Display nicht
            $values = array_map(fn (float $value) => max(0.0, $value), $values);
        }
        $top = $values === [] ? 0.0 : max(array_map('abs', $values));
        if (($bars && $top <= 0) || count($values) < ($bars ? 1 : 2)) {
            return null;
        }

        [$height, $width] = self::CHART_SIZE[$this->ReadPropertyString('model')] ?? self::CHART_SIZE['eu'];
        $exponent = $this->chartExponent($top, $bars ? $height / 10 : 100);
        $scaled = array_map(fn (float $value) => (int) round($value * 10 / 10 ** $exponent), $values);
        $ticks = $this->chartTicks($bars ? 0 : min($scaled), max($scaled), $bars ? 5 : 10);

        $color = (int) ($card['chartColor'] ?? -1);
        $label = trim((string) ($card['chartLabel'] ?? ''));
        if ($label === '') {
            $label = trim(NSPanelVariable::describe((int) $card['chartVariable'])['suffix']);
        }
        $factor = $exponent === 0 ? '' : ' x' . ($exponent > 0 ? (string) 10 ** $exponent : number_format(10 ** $exponent, -$exponent, '.', ''));
        $label = trim(mb_strcut($label, 0, 16 - strlen($factor)) . $factor);

        $result = [$color > 0 ? NSPanelFormat::rgb565($color) : NSPanelFormat::COLOR_ON, NSPanelFormat::text($label), implode(':', $ticks)];
        if ($bars) {
            foreach ($scaled as $index => $value) {
                $text = $this->chartTimeLabel($card, $points[$index]['time']);
                $result[] = $value . ($text === '' ? '' : '^' . $text);
            }
            return implode('~', $result);
        }

        $start = $points[0]['time'];
        $span = max(1, end($points)['center'] - $start);
        $position = fn (int $time) => (int) round(($time - $start) / $span * self::CHART_SPAN);
        $edge = self::CHART_SPAN - (int) round(30 * self::CHART_SPAN / $width);
        $axis = ['0'];
        foreach ($points as $point) {
            $text = $this->chartTimeLabel($card, $point['time']);
            $x = $position($point['time']);
            // Beschriftungen am Rand wären abgeschnitten
            if ($text !== '' && $x > 0 && $x <= $edge) {
                $axis[] = $x . '^' . $text;
            }
        }
        $result[] = implode('+', $axis);
        foreach ($scaled as $index => $value) {
            $result[] = $position($points[$index]['center']) . ':' . $value;
        }
        return implode('~', $result);
    }

    /**
     * Zu lange Texte würde das Display abschneiden und damit die letzten Werte verlieren, deshalb wird die Überschrift gekürzt.
     */
    private function fitChart(string $heading, string $rest, string $type): string
    {
        $free = self::CHART_LENGTH[$type] - strlen('entityUpd~' . $rest);
        return 'entityUpd~' . mb_strcut($heading, 0, max(0, $free)) . $rest;
    }

    /**
     * Hinweis statt Diagramm, als Zeile der Entitätenkarte.
     */
    private function renderChartHint(array $card): string
    {
        $variable = (int) ($card['chartVariable'] ?? 0);
        $text = match (true) {
            !$this->isChartVariable($variable)  => $this->Translate('Variable is not logged'),
            $this->chartPoints($card) === []    => $this->Translate('No values in the archive'),
            default                             => $this->Translate('Nothing to show yet')
        };
        return NSPanelFormat::entity('text', '', $this->get_icon('chart-line'), NSPanelFormat::COLOR_OFF, $text);
    }

    private function isChartVariable(int $variable): bool
    {
        $archive = $this->archiveID();
        return $archive > 0
            && NSPanelVariable::exists($variable)
            && in_array(IPS_GetVariable($variable)['VariableType'], [VARIABLETYPE_INTEGER, VARIABLETYPE_FLOAT], true)
            && AC_GetLoggingStatus($archive, $variable);
    }

    private function archiveID(): int
    {
        return IPS_GetInstanceListByModuleID(self::ARCHIVE_MODULE)[0] ?? 0;
    }

    /**
     * Werte des Zeitraums, älteste zuerst. Bei Zählern liefert das Archiv den Verbrauch je Abschnitt.
     *
     * @return array<int,array{time:int,center:int,value:float}>
     */
    private function chartPoints(array $card): array
    {
        $variable = (int) ($card['chartVariable'] ?? 0);
        if (!$this->isChartVariable($variable)) {
            return [];
        }
        $now = time();
        // Verdichtung (8 = 15 Minuten, 0 = Stunde, 1 = Tag, 3 = Monat), Beginn und Anzahl zusammengefasster Abschnitte
        [$level, $start, $group] = match ($card['chartPeriod'] ?? '') {
            'hours6'   => [8, $now - $now % 900 - 23 * 900, 1],
            'days7'    => $card['cardType'] === 'cardChart' ? [1, strtotime('today -6 days'), 1] : [0, strtotime('today -6 days'), 6],
            'days30'   => [1, strtotime('today -29 days'), 1],
            'months12' => [3, strtotime('first day of this month 00:00 -11 months'), 1],
            default    => [0, $now - (int) date('i') * 60 - (int) date('s') - 23 * 3600, 1]
        };
        $archive = $this->archiveID();
        $rows = AC_GetAggregatedValues($archive, $variable, $level, $start, 0, 0);
        $rows = is_array($rows) ? array_reverse($rows) : [];
        $counter = AC_GetAggregationType($archive, $variable) === 1;

        $points = [];
        foreach (array_chunk($rows, $group) as $chunk) {
            $duration = max(1, array_sum(array_column($chunk, 'Duration')));
            $sum = 0.0;
            foreach ($chunk as $row) {
                $sum += (float) $row['Avg'] * ($counter ? 1 : $row['Duration'] / $duration);
            }
            $time = (int) $chunk[0]['TimeStamp'];
            $points[] = ['time' => $time, 'center' => min($now, $time + intdiv((int) $duration, 2)), 'value' => $sum];
        }
        return $points;
    }

    /**
     * Zehnerpotenz, mit der der größte Wert auf die Achse passt. Werte unter 1 werden vergrößert.
     */
    private function chartExponent(float $top, float $limit): int
    {
        if ($top <= 0 || ($top >= 1 && $top <= $limit)) {
            return 0;
        }
        return max(-4, (int) ceil(log10($top / $limit)));
    }

    /**
     * Achsenteilung in runden Schritten. Sie umschließt alle Werte und reicht bei durchweg negativen Werten bis null, weil das
     * Display den Höchstwert bei null beginnt.
     *
     * @return array<int,int>
     */
    private function chartTicks(int $min, int $max, int $smallest): array
    {
        $step = $smallest;
        foreach ([10, 20, 50, 100, 200, 500] as $candidate) {
            if (($max - $min) / $step <= 5) {
                break;
            }
            $step = max($step, $candidate);
        }
        $low = (int) floor($min / $step) * $step;
        $high = max(0, $low + $step, (int) ceil($max / $step) * $step);
        return range($low, $high, $step);
    }

    /**
     * Beschriftung eines Abschnitts oder leer. US hochkant hat weniger Platz und bekommt weniger Beschriftungen.
     */
    private function chartTimeLabel(array $card, int $time): string
    {
        $narrow = $this->ReadPropertyString('model') === 'us-p';
        $hour = (int) date('G', $time);
        [$visible, $format] = match ($card['chartPeriod'] ?? '') {
            'hours6'   => [$hour % 2 === 0 && date('i', $time) === '00', 'G:i'],
            'days7'    => [$hour === 0, 'D'],
            'days30'   => [date('N', $time) === '1' && (!$narrow || (int) date('W', $time) % 2 === 0), 'j.n.'],
            'months12' => [((int) date('n', $time) - 1) % 3 === 0, 'M'],
            default    => [$hour % ($narrow ? 12 : 6) === 0, 'G:i']
        };
        return $visible ? $this->formatDate($format, $time) : '';
    }
}
