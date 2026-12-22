<?php

declare(strict_types=1);

/**
 * Aufbau der Karten und des Bildschirmschoners. Jede Methode liefert den fertigen Text für das Display.
 */
trait NSPanelCardRenderer
{
    private const WEATHER_ICONS = [
        'clear-night'     => ['weather-night', 38060],
        'cloudy'          => ['weather-cloudy', 31728],
        'exceptional'     => ['alert-circle-outline', 63878],
        'fog'             => ['weather-fog', 38066],
        'hail'            => ['weather-hail', 65535],
        'lightning'       => ['weather-lightning', 65120],
        'lightning-rainy' => ['weather-lightning-rainy', 50400],
        'partlycloudy'    => ['weather-partly-cloudy', 38066],
        'pouring'         => ['weather-pouring', 12703],
        'rainy'           => ['weather-rainy', 25375],
        'snowy'           => ['weather-snowy', 65535],
        'snowy-rainy'     => ['weather-snowy-rainy', 38079],
        'sunny'           => ['weather-sunny', 65504],
        'windy'           => ['weather-windy', 38066],
        'windy-variant'   => ['weather-windy-variant', 64495]
    ];

    // Symbol offen, Symbol geschlossen, Pfeil auf, Pfeil ab
    private const SHUTTER_ICONS = [
        'shutter' => ['window-shutter-open', 'window-shutter', 'arrow-up', 'arrow-down'],
        'blind'   => ['blinds-open', 'blinds', 'arrow-up', 'arrow-down'],
        'awning'  => ['window-open', 'window-closed', 'arrow-up', 'arrow-down'],
        'curtain' => ['curtains', 'curtains-closed', 'arrow-expand-horizontal', 'arrow-collapse-horizontal'],
        'door'    => ['door-open', 'door-closed', 'arrow-expand-horizontal', 'arrow-collapse-horizontal'],
        'garage'  => ['garage-open', 'garage', 'arrow-up', 'arrow-down'],
        'gate'    => ['gate-open', 'gate', 'arrow-expand-horizontal', 'arrow-collapse-horizontal'],
        'window'  => ['window-open', 'window-closed', 'arrow-up', 'arrow-down']
    ];

    private const ENTITY_ICONS = [
        'light'     => 'lightbulb',
        'switch'    => 'light-switch',
        'button'    => 'gesture-tap-button',
        'number'    => 'ray-vertex',
        'input_sel' => 'format-list-bulleted',
        'fan'       => 'fan',
        'timer'     => 'timer-outline',
        'navigate'  => 'gesture-tap-button',
        'script'    => 'script-text'
    ];

    // Symbol für reine Textwerte anhand der Einheit
    private const UNIT_ICONS = [
        '°C'  => 'thermometer',
        '°F'  => 'thermometer',
        '%'   => 'water-percent',
        'W'   => 'flash',
        'kW'  => 'flash',
        'Wh'  => 'flash',
        'kWh' => 'flash',
        'V'   => 'flash',
        'A'   => 'flash',
        'lx'  => 'brightness-5',
        'ppm' => 'molecule-co2',
        'hPa' => 'gauge'
    ];

    private function cardPageType(array $card): string
    {
        return match ($card['cardType']) {
            'cardUnlock'              => 'cardAlarm',
            'cardGrid'                => count($card['cardEntitiesValues']) > 6 ? 'cardGrid2' : 'cardGrid',
            'cardChart', 'cardLChart' => $this->renderChart($card) === null ? 'cardEntities' : $card['cardType'],
            default                   => $card['cardType']
        };
    }

    private function renderCard(int $index): string
    {
        $card = $this->cards()[$index];
        $head = NSPanelFormat::text($this->resolveText($card['heading'])) . '~' . $this->renderNavigation($card, $index);
        if ($this->isChart($card)) {
            $chart = $this->renderChart($card);
            if ($chart === null) {
                return 'entityUpd~' . $head . '~' . $this->renderChartHint($card);
            }
            $heading = NSPanelFormat::text($this->resolveText($card['heading']));
            return $this->fitChart($heading, substr($head, strlen($heading)) . '~' . $chart, $card['cardType']);
        }
        $body = match ($card['cardType']) {
            'cardThermo' => $this->renderClimate($card, $index),
            'cardMedia'  => $this->renderMedia($card, $index),
            'cardAlarm'  => $this->renderAlarm($card, $index),
            'cardUnlock' => $this->renderUnlock($index),
            'cardQR'     => NSPanelFormat::text($this->resolveText((string) ($card['qrCode'] ?? ''))) . $this->renderEntities($card, $index),
            default      => substr($this->renderEntities($card, $index), 1)
        };
        return 'entityUpd~' . $head . '~' . $body;
    }

    private function renderNavigation(array $card, int $index): string
    {
        $left = NSPanelFormat::emptyEntity();
        $right = NSPanelFormat::emptyEntity();
        if ($card['hidden']) {
            $left = NSPanelFormat::entity('button', 'navUp', $this->get_icon('arrow-up-bold'), NSPanelFormat::COLOR_WHITE);
        } else {
            if (str_contains($card['navigation'], 'navPrev')) {
                $left = NSPanelFormat::entity('button', 'navPrev', $this->get_icon('arrow-left-bold'), NSPanelFormat::COLOR_WHITE);
            }
            if (str_contains($card['navigation'], 'navNext')) {
                $right = NSPanelFormat::entity('button', 'navNext', $this->get_icon('arrow-right-bold'), NSPanelFormat::COLOR_WHITE);
            }
        }
        foreach ($card['navItems'] as $itemIndex => $item) {
            $item['type'] = 'navigate';
            if ($this->setting($item, 'icon') === '' && $card['hidden'] && $item['side'] === 'left') {
                $item['icon'] = 'arrow-up-bold';
            }
            $parts = $this->entityParts($item, 'n.' . $index . '.' . $itemIndex, '');
            if ($parts === null) {
                continue;
            }
            $entity = NSPanelFormat::entity('button', $parts['name'], $parts['icon'], $parts['color']);
            if ($item['side'] === 'left') {
                $left = $entity;
            } else {
                $right = $entity;
            }
        }
        return $left . '~' . $right;
    }

    private function renderEntities(array $card, int $index): string
    {
        $pageType = $this->cardPageType($card);
        $result = '';
        foreach ($card['cardEntitiesValues'] as $row => $entity) {
            $parts = $this->entityParts($entity, 'e.' . $index . '.' . $row, $pageType);
            if ($parts === null) {
                continue;
            }
            $result .= '~' . $this->joinParts($parts);
            if ($pageType === 'cardPower') {
                $result .= '~' . $this->flowSpeed($entity);
            }
        }
        return $result;
    }

    private function joinParts(array $parts): string
    {
        return NSPanelFormat::entity($parts['type'], $parts['name'], $parts['icon'], $parts['color'], $parts['display'], $parts['value']);
    }

    private function flowSpeed(array $entity): int
    {
        $variable = (int) ($entity['speedVariable'] ?? 0);
        $value = NSPanelVariable::exists($variable) ? GetValue($variable) : ($entity['speed'] ?? 0);
        return is_numeric($value) ? (int) max(-120, min(120, (float) $value)) : 0;
    }

    /**
     * Bestandteile einer Entität. null heißt: ausgeblendet.
     *
     * @return array{type:string,name:string,icon:string,color:int|string,display:string,value:string}|null
     */
    private function entityParts(array $entity, string $name, string $pageType): ?array
    {
        $type = (string) ($entity['type'] ?? 'text');
        if ($type === 'delete') {
            return ['type' => 'delete', 'name' => '', 'icon' => '', 'color' => '', 'display' => '', 'value' => ''];
        }
        $hide = (int) ($entity['hideVariable'] ?? 0);
        if (NSPanelVariable::exists($hide) && NSPanelVariable::isActive($hide)) {
            return null;
        }

        $variable = (int) ($entity['internalNameEntity'] ?? 0);
        $exists = NSPanelVariable::exists($variable);
        $display = $this->resolveText($this->setting($entity, 'DisplayNameEntity'));
        $staticText = $this->resolveText((string) ($entity['text'] ?? ''));
        $needsVariable = !in_array($type, ['timer', 'navigate', 'script'], true) && !($type === 'text' && $staticText !== '');
        if ($needsVariable && !$exists) {
            return ['type' => 'text', 'name' => $name, 'icon' => $this->get_icon('alert-circle-outline'), 'color' => NSPanelFormat::COLOR_OFF, 'display' => $display, 'value' => $this->Translate('not found')];
        }
        if ($display === '' && $exists && $type !== 'navigate') {
            $display = IPS_GetName($variable);
        }

        $active = $exists && NSPanelVariable::isActive($variable);
        $panelType = $type;
        $icon = $this->get_icon(self::ENTITY_ICONS[$type] ?? 'information-outline');
        $color = $active && $type !== 'text' ? NSPanelFormat::COLOR_ON : NSPanelFormat::COLOR_OFF;
        $value = '';
        $hasIcon = $this->setting($entity, 'icon') !== '';

        switch ($type) {
            case 'light':
                $value = $active ? '1' : '0';
                $color = $this->lightColor($entity, $active);
                break;
            case 'switch':
            case 'fan':
                $value = $active ? '1' : '0';
                break;
            case 'shutter':
                $value = $this->shutterButtons($entity);
                $icon = $this->shutterIcon($entity);
                $color = NSPanelVariable::position($variable, (bool) ($entity['invert'] ?? false)) > 0 ? NSPanelFormat::COLOR_ON : NSPanelFormat::COLOR_OFF;
                break;
            case 'number':
                $info = NSPanelVariable::describe($variable);
                $value = (int) round((float) GetValue($variable)) . '|' . (int) floor($info['min']) . '|' . (int) ceil($info['max']);
                break;
            case 'input_sel':
                $value = NSPanelVariable::formatted($variable);
                $color = $this->optionColor($variable) ?? $color;
                break;
            case 'button':
                $value = $this->Translate('Press');
                break;
            case 'script':
                $panelType = 'button';
                $value = $this->Translate('Run');
                break;
            case 'navigate':
                $panelType = 'button';
                $value = $this->Translate('Press');
                $target = $this->findCard((string) ($entity['destination'] ?? ''));
                if ($display === '' && $target !== null) {
                    $display = $this->resolveText($this->cards()[$target]['heading']);
                }
                break;
            case 'timer':
                $state = $this->timerState($name);
                $active = $state['running'];
                $color = $active ? NSPanelFormat::COLOR_ON : NSPanelFormat::COLOR_OFF;
                $value = $this->Translate($active ? 'Active' : ($state['paused'] ? 'Paused' : 'Idle'));
                break;
            default:
                $panelType = 'text';
                if ($staticText !== '') {
                    $value = $staticText;
                    break;
                }
                $value = NSPanelVariable::formatted($variable);
                $plain = NSPanelVariable::plain($variable);
                $suffix = trim(NSPanelVariable::describe($variable)['suffix']);
                $icon = $this->get_icon(self::UNIT_ICONS[$suffix] ?? 'information-outline');
                $color = $this->optionColor($variable) ?? $color;
                if (in_array($pageType, ['cardGrid', 'cardGrid2', 'status'], true)) {
                    $icon = NSPanelFormat::text($pageType === 'status' ? $value : $plain);
                }
                // Hochformat: für Zahlen ist nur Platz für vier Zeichen
                if ($pageType === 'cardEntities' && $this->ReadPropertyString('model') === 'us-p' && is_numeric(str_replace(',', '.', $plain))) {
                    $value = rtrim(substr($plain, 0, 4), ',') . ($suffix === '' ? '' : ' ' . $suffix);
                }
        }

        $iconVariable = (int) ($entity['iconVariable'] ?? 0);
        if (NSPanelVariable::exists($iconVariable)) {
            $condition = trim((string) GetValue($iconVariable));
            if (isset(self::WEATHER_ICONS[$condition])) {
                [$iconName, $color] = self::WEATHER_ICONS[$condition];
                $icon = $this->get_icon($iconName);
            } else {
                $icon = $this->get_icon($condition);
            }
        } elseif ($active && $this->setting($entity, 'iconOn') !== '') {
            $icon = $this->get_icon($this->setting($entity, 'iconOn'));
        } elseif ($hasIcon) {
            $icon = $this->get_icon($this->setting($entity, 'icon'));
        }

        $configured = (int) ($entity['color'] ?? 0);
        $configuredOn = (int) ($entity['colorOn'] ?? 0);
        if ($active && $configuredOn > 0) {
            $color = NSPanelFormat::rgb565($configuredOn);
        } elseif ($configured > 0) {
            $color = NSPanelFormat::rgb565($configured);
        }

        // Schriftgröße im Symbolbereich der Kachelkarte
        $font = ['small' => 0, 'medium-icon' => 1, 'medium' => 2, 'large' => 3][$entity['font'] ?? ''] ?? null;
        if ($font !== null && in_array($pageType, ['cardGrid', 'cardGrid2'], true)) {
            $icon .= '¬' . $font;
        }

        return ['type' => $panelType, 'name' => $name, 'icon' => $icon, 'color' => $color, 'display' => $display, 'value' => $value];
    }

    private function lightColor(array $entity, bool $active): int
    {
        if (!$active) {
            return NSPanelFormat::COLOR_OFF;
        }
        $brightnessID = $this->brightnessVariable($entity);
        $brightness = $brightnessID > 0 ? NSPanelVariable::percent($brightnessID) : 100;
        $colorID = (int) ($entity['colorMode'] ?? 0);
        $color = NSPanelVariable::exists($colorID) ? $this->readColor($colorID) : 0;
        return NSPanelFormat::rgb565(NSPanelFormat::dim($color > 0 ? $color : 0xFDD835, $brightness));
    }

    private function optionColor(int $variable): ?int
    {
        $options = NSPanelVariable::describe($variable)['options'];
        $index = NSPanelVariable::optionIndex($variable, $options);
        return $index !== null && $options[$index]['color'] > 0 ? NSPanelFormat::rgb565($options[$index]['color']) : null;
    }

    private function shutterIcon(array $entity): string
    {
        $icons = self::SHUTTER_ICONS[$entity['shutterKind'] ?? 'shutter'] ?? self::SHUTTER_ICONS['shutter'];
        $open = NSPanelVariable::position((int) $entity['internalNameEntity'], (bool) ($entity['invert'] ?? false)) > 0;
        return $this->get_icon($icons[$open ? 0 : 1]);
    }

    /**
     * Symbole und Zustände der drei Rollladentasten: auf|stopp|ab|status|status|status
     */
    private function shutterButtons(array $entity): string
    {
        $variable = (int) $entity['internalNameEntity'];
        $icons = self::SHUTTER_ICONS[$entity['shutterKind'] ?? 'shutter'] ?? self::SHUTTER_ICONS['shutter'];
        $position = NSPanelVariable::position($variable, (bool) ($entity['invert'] ?? false));
        $stop = $this->shutterCommand($entity, 'stop') !== null;
        // Eine reine Fahrvariable meldet keine Position, dann bleiben beide Richtungen bedienbar
        $known = $this->hasPosition($variable);
        return implode('|', [
            $this->get_icon($icons[2]),
            $stop ? $this->get_icon('stop') : '',
            $this->get_icon($icons[3]),
            !$known || $position < 100 ? 'enable' : 'disable',
            $stop ? 'enable' : 'disable',
            !$known || $position > 0 ? 'enable' : 'disable'
        ]);
    }

    private function hasPosition(int $variable): bool
    {
        $info = NSPanelVariable::describe($variable);
        return $info['type'] !== VARIABLETYPE_BOOLEAN && $info['type'] !== VARIABLETYPE_STRING && $info['options'] === [];
    }

    private function renderClimate(array $card, int $index): string
    {
        $climate = $card['cardThermoValues'][0] ?? [];
        $fahrenheit = $this->ReadPropertyString('tempUnit') === 'fahrenheit';
        $target = (int) ($climate['destTemp'] ?? 0);
        $current = (int) ($climate['currentTemp'] ?? 0);
        $info = NSPanelVariable::exists($target) ? NSPanelVariable::describe($target) : ['min' => 5.0, 'max' => 30.0, 'step' => 0.5];
        $limit = function (string $key, float $default) use ($climate): int
        {
            $variable = (int) ($climate[$key] ?? 0);
            return (int) round((NSPanelVariable::exists($variable) ? (float) GetValue($variable) : $default) * 10);
        };
        $step = $limit('stepTemp', $info['step']);
        $low = (int) ($climate['destTempLow'] ?? 0);

        $modeID = (int) ($climate['status'] ?? 0);
        $state = NSPanelVariable::exists($modeID) ? NSPanelVariable::formatted($modeID) : '';
        $actionID = (int) ($climate['hvacAction'] ?? 0);
        if (NSPanelVariable::exists($actionID)) {
            $state = NSPanelVariable::formatted($actionID) . ($state === '' ? '' : "\n(" . $state . ')');
        }

        $modes = [];
        foreach ($this->selectableOptions($modeID, (string) ($climate['supportedModes'] ?? '')) as $optionIndex => $option) {
            [$icon, $color] = $this->climateIcon($option['caption'] . ' ' . (is_string($option['value']) ? $option['value'] : ''));
            $isCurrent = NSPanelVariable::optionIndex($modeID, [$option]) !== null;
            $modes[] = implode('~', [$this->get_icon($icon), $option['color'] > 0 ? NSPanelFormat::rgb565($option['color']) : $color, $isCurrent ? 1 : 0, $optionIndex]);
        }

        $details = false;
        foreach (['presetMode', 'swingMode', 'fanMode'] as $key) {
            $details = $details || $this->selectableOptions((int) ($climate[$key] ?? 0), '') !== [];
        }

        return implode('~', [
            't.' . $index . '.0',
            NSPanelVariable::exists($current) ? NSPanelFormat::text(NSPanelVariable::plain($current)) . ($fahrenheit ? ' °F' : ' °C') : '',
            NSPanelVariable::exists($target) ? (int) round((float) GetValue($target) * 10) : 0,
            NSPanelFormat::text($state),
            $limit('minTemp', $info['min']),
            $limit('maxTemp', $info['max']),
            $step > 0 ? $step : 5,
            NSPanelFormat::climateModes($modes, $this->ReadPropertyString('model')),
            NSPanelFormat::text($this->Translate('Currently')),
            NSPanelFormat::text($this->Translate('State')),
            '',
            $this->get_icon($fahrenheit ? 'temperature-fahrenheit' : 'temperature-celsius'),
            NSPanelVariable::exists($low) ? (int) round((float) GetValue($low) * 10) : '',
            $details ? 0 : 1
        ]);
    }

    /**
     * Symbol und Farbe einer Betriebsart anhand ihrer Beschriftung.
     *
     * @return array{0:string,1:int}
     */
    private function climateIcon(string $caption): array
    {
        $caption = mb_strtolower($caption);
        $rules = [
            'calendar-sync'   => [['auto', 'zeitplan', 'schedule'], 1024],
            'fire'            => [['heat', 'heiz'], 64512],
            'snowflake'       => [['cool', 'kühl', 'frost'], 11487],
            'water-percent'   => [['dry', 'entfeucht', 'trock'], 60897],
            'fan'             => [['fan', 'lüft', 'vent'], 35921],
            'power'           => [['off', 'aus'], 35921],
            'home'            => [['comfort', 'komfort', 'home'], 64512],
            'leaf'            => [['eco', 'absenk', 'spar', 'standby'], 1024],
            'hand-back-right' => [['manu', 'hand'], 64512]
        ];
        foreach ($rules as $icon => [$words, $color]) {
            foreach ($words as $word) {
                if (str_contains($caption, $word)) {
                    return [$icon, $color];
                }
            }
        }
        return ['thermostat', 64512];
    }

    private function renderMedia(array $card, int $index): string
    {
        $media = $card['cardMediaValues'][0] ?? [];
        $read = function (string $key) use ($media): string
        {
            $variable = (int) ($media[$key] ?? 0);
            return NSPanelVariable::exists($variable) ? NSPanelFormat::text(NSPanelVariable::formatted($variable)) : '';
        };
        $volume = (int) ($media['volume'] ?? 0);
        $power = (int) ($media['power'] ?? 0);
        $shuffle = (int) ($media['shuffle'] ?? 0);
        $source = (int) ($media['source'] ?? 0);

        $onOff = 'disable';
        if (NSPanelVariable::exists($power)) {
            $onOff = NSPanelVariable::isActive($power) ? NSPanelFormat::rgb565(0xFF9800) : 1374;
        }
        $shuffleIcon = 'disable';
        if (NSPanelVariable::exists($shuffle)) {
            $shuffleIcon = $this->get_icon(NSPanelVariable::isActive($shuffle) ? 'shuffle' : 'shuffle-disabled');
        }

        $icon = $this->setting($media, 'icon');
        $color = (int) ($media['color'] ?? 0);
        $name = 'm.' . $index . '.0';
        $hasSource = $this->selectableOptions($source, '') !== [];
        $sourceText = $hasSource ? NSPanelVariable::formatted($source) : (string) ($media['currentSpeaker'] ?? '');
        $header = NSPanelFormat::entity(
            $hasSource ? 'media_pl' : 'text',
            $name,
            $this->get_icon($icon !== '' ? $icon : 'speaker'),
            $color > 0 ? NSPanelFormat::rgb565($color) : NSPanelFormat::COLOR_OFF,
            $sourceText
        );

        return implode('~', [
            $name,
            $read('title'),
            '',
            $read('author'),
            '',
            NSPanelVariable::exists($volume) ? NSPanelVariable::percent($volume) : 0,
            $this->get_icon($this->isPlaying((int) ($media['playPause'] ?? 0)) ? 'pause' : 'play'),
            $onOff,
            $shuffleIcon,
            $header
        ]) . $this->renderEntities($card, $index);
    }

    private function renderAlarm(array $card, int $index): string
    {
        $alarm = $card['cardAlarmValues'][0] ?? [];
        $variable = (int) ($alarm['internalNameEntity'] ?? 0);
        $options = $this->alarmOptions($alarm);
        $current = $options === [] ? null : NSPanelVariable::optionIndex($variable, $options);
        $disarmed = $current === 0;

        $icon = 'shield-off';
        $color = 0x0DA035;
        $buttons = [];
        if ($options === []) {
            $icon = 'alert-circle-outline';
            $color = 0xFFFFFF;
        } elseif ($disarmed) {
            foreach (array_slice($options, 1, null, true) as $optionIndex => $option) {
                if ($this->isSupportedMode($option, (string) ($alarm['supportedModes'] ?? ''))) {
                    $buttons[] = [$option['caption'], 'arm.' . $optionIndex];
                }
            }
        } else {
            $icon = $this->alarmIcon($current === null ? '' : $options[$current]['caption']);
            $color = 0xDF4C1E;
            $buttons[] = [$this->Translate('Disarm'), 'disarm'];
        }

        $flashing = 'disable';
        if ($this->isSet($alarm, 'pendingVariable')) {
            [$icon, $color, $flashing] = ['shield', 0xF3B300, 'enable'];
        }
        if ($this->isSet($alarm, 'triggerVariable')) {
            [$icon, $color, $flashing] = ['bell-ring', 0xDF4C1E, 'enable'];
        }
        if ($disarmed && $buttons !== [] && $flashing === 'enable') {
            $buttons = [[$this->Translate('Disarm'), 'disarm']];
        }

        $openSensors = $this->isSet($alarm, 'openSensors');
        // Maßgeblich ist die gezeigte Taste: Bei ausgelöstem Alarm kann der Status noch "unscharf" sein
        $needsCode = $card['pin'] !== '' && (($buttons[0][1] ?? '') === 'disarm' || (bool) ($alarm['codeToArm'] ?? false));
        return 'a.' . $index . '.0' . $this->codeButtons($buttons) . '~' . implode('~', [
            $this->get_icon($icon),
            NSPanelFormat::rgb565($color),
            $needsCode ? 'enable' : 'disable',
            $flashing,
            $openSensors ? $this->get_icon('progress-alert') : '',
            $openSensors ? NSPanelFormat::rgb565(0xF3B300) : '',
            $openSensors ? 'a.' . $index . '.1' : ''
        ]);
    }

    private function renderUnlock(int $index): string
    {
        return 'u.' . $index . '.0' . $this->codeButtons([[$this->Translate('Unlock'), 'cardUnlock-unlock']]) . '~'
            . implode('~', [$this->get_icon('lock'), NSPanelFormat::rgb565(0xFF0000), 'enable', 'disable', '', '', '']);
    }

    /**
     * Vier Tasten rechts neben dem Ziffernfeld, fehlende bleiben leer.
     *
     * @param array<int,array{0:string,1:string}> $buttons
     */
    private function codeButtons(array $buttons): string
    {
        $result = '';
        for ($slot = 0; $slot < 4; $slot++) {
            [$caption, $action] = $buttons[$slot] ?? ['', ''];
            $result .= '~' . NSPanelFormat::text($caption) . '~' . $action;
        }
        return $result;
    }

    /**
     * Auswahlwerte der Alarmanlage, der erste steht für "unscharf".
     */
    private function alarmOptions(array $alarm): array
    {
        $variable = (int) ($alarm['internalNameEntity'] ?? 0);
        if (!NSPanelVariable::exists($variable)) {
            return [];
        }
        $options = NSPanelVariable::describe($variable)['options'];
        if ($options === [] && IPS_GetVariable($variable)['VariableType'] === VARIABLETYPE_BOOLEAN) {
            $options = [
                ['value' => false, 'caption' => $this->Translate('Disarmed'), 'color' => -1],
                ['value' => true, 'caption' => $this->Translate('Armed'), 'color' => -1]
            ];
        }
        return $options;
    }

    private function alarmIcon(string $caption): string
    {
        $caption = mb_strtolower($caption);
        return match (true) {
            str_contains($caption, 'nacht') || str_contains($caption, 'night')                                                                              => 'weather-night',
            str_contains($caption, 'urlaub') || str_contains($caption, 'vacation')                                                                          => 'shield-airplane',
            str_contains($caption, 'anwesend') && !str_contains($caption, 'abwesend') || str_contains($caption, 'home') || str_contains($caption, 'intern') => 'shield-home',
            default                                                                                                                                         => 'shield-lock'
        };
    }

    /**
     * @return array<int,array{value:mixed,caption:string,color:int}> Schlüssel ist der Index in der Darstellung
     */
    private function selectableOptions(int $variable, string $filter): array
    {
        if (!NSPanelVariable::exists($variable)) {
            return [];
        }
        return array_filter(NSPanelVariable::describe($variable)['options'], fn (array $option) => $this->isSupportedMode($option, $filter));
    }

    /**
     * Filter "Wert oder Beschriftung, kommagetrennt". Leer heißt: alle.
     */
    private function isSupportedMode(array $option, string $filter): bool
    {
        $allowed = array_filter(array_map(fn (string $item) => mb_strtolower(trim($item)), explode(',', $filter)), fn (string $item) => $item !== '');
        $value = is_bool($option['value']) ? (string) (int) $option['value'] : (string) $option['value'];
        return $allowed === [] || in_array(mb_strtolower($option['caption']), $allowed, true) || in_array(mb_strtolower($value), $allowed, true);
    }

    private function isSet(array $row, string $key): bool
    {
        $variable = (int) ($row[$key] ?? 0);
        return NSPanelVariable::exists($variable) && NSPanelVariable::isActive($variable);
    }

    private function readColor(int $variable): int
    {
        if (IPS_GetVariable($variable)['VariableType'] === VARIABLETYPE_INTEGER) {
            return GetValueInteger($variable);
        }
        return function_exists('GetValueColor') ? (int) @GetValueColor($variable) : 0;
    }

    /**
     * Wetter- und Zusatzwerte des Bildschirmschoners.
     */
    private function renderWeather(): string
    {
        $entities = $this->readList('screensaverEntities');
        if ($entities !== []) {
            $result = [];
            foreach ($entities as $row => $entity) {
                $parts = $this->entityParts($entity, 's.0.' . $row, 'screensaver');
                if ($parts !== null) {
                    $result[] = $this->joinParts($parts);
                }
            }
            return 'weatherUpdate~' . implode('~', $result);
        }
        if (!$this->ReadPropertyBoolean('weatherActive')) {
            return '';
        }

        // Werte aus NSP_weatherUpdate: Symbol und Temperatur, danach je Tag Name, Symbol und Temperatur
        $values = json_decode($this->ReadAttributeString('weatherValues'), true);
        $values = array_map('strval', is_array($values) ? array_values($values) : []);
        if (count($values) < 2) {
            return '';
        }
        $result = [$this->weatherEntity('', $values[0], $values[1])];
        foreach (array_chunk(array_slice($values, 2), 3) as $day) {
            if (count($day) === 3) {
                $result[] = $this->weatherEntity($day[0], $day[1], $day[2]);
            }
        }
        return 'weatherUpdate~' . implode('~', $result);
    }

    private function weatherEntity(string $display, string $icon, string $value): string
    {
        [$name, $color] = self::WEATHER_ICONS[$icon] ?? [$icon, NSPanelFormat::COLOR_WHITE];
        return NSPanelFormat::entity('text', '', $this->get_icon($name), $color, $display, $value);
    }

    private function renderStatusIcons(): string
    {
        $fields = ['', '', '', '', '', ''];
        foreach ($this->readList('statusIcons') as $row => $entity) {
            $slot = ($entity['side'] ?? 'left') === 'right' ? 1 : 0;
            $parts = $this->entityParts($entity, 'i.0.' . $row, 'status');
            if ($parts === null) {
                continue;
            }
            $fields[$slot * 2] = $parts['icon'];
            $fields[$slot * 2 + 1] = $parts['color'];
            $fields[4 + $slot] = ['small' => 1, 'medium' => 2, 'medium-icon' => 3, 'large' => 4][$entity['font'] ?? ''] ?? '';
        }
        return 'statusUpdate~' . implode('~', $fields);
    }

    private function renderScreensaverColors(): string
    {
        $rows = $this->readList('screensaverColors');
        if ($rows === []) {
            return '';
        }
        $colors = array_fill(0, 16, NSPanelFormat::COLOR_WHITE);
        $colors[0] = 0;
        foreach ($rows as $row) {
            $element = (int) ($row['element'] ?? -1);
            if (isset($colors[$element]) && (int) ($row['color'] ?? -1) >= 0) {
                $colors[$element] = NSPanelFormat::rgb565((int) $row['color']);
            }
        }
        return 'color~' . implode('~', $colors);
    }
}
