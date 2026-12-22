<?php

declare(strict_types=1);

/**
 * Reaktionen auf Eingaben am Display und die Zeitgeber der Karten.
 */
trait NSPanelActions
{
    private const CAPTION_OPEN = ['öffnen', 'offen', 'open', 'auf', 'up', 'hoch'];
    private const CAPTION_CLOSE = ['schließen', 'geschlossen', 'close', 'zu', 'ab', 'down', 'runter'];
    private const CAPTION_STOP = ['stop', 'stopp', 'halt'];
    private const CAPTION_PLAY = ['play', 'wiedergabe', 'abspielen'];
    private const CAPTION_PAUSE = ['pause', 'stop', 'stopp'];
    private const CAPTION_NEXT = ['next', 'weiter', 'nächster', 'vorwärts', 'skip'];
    private const CAPTION_PREVIOUS = ['prev', 'previous', 'zurück', 'vorheriger', 'back'];

    private function handleButton(string $name, string $action, string $value): void
    {
        if ($name === 'navPrev' || $name === 'navNext') {
            $this->navigateRelative($name === 'navNext' ? 1 : -1);
            return;
        }
        if ($name === 'navUp') {
            $this->navigateUp();
            return;
        }
        $target = $this->resolveName($name);
        if ($target === null) {
            $this->SendDebug(__FUNCTION__, 'Unbekannte Entität: ' . $name, 0);
            return;
        }
        switch ($target['kind']) {
            case 'm':
                $this->handleMedia($target, $action, $value);
                break;
            case 't':
                $this->handleClimate($target['row'], $action, $value);
                break;
            case 'a':
                $this->handleAlarm($target, $action, $value);
                break;
            case 'u':
                $this->handleUnlock($target['card'], $value);
                break;
            case 'n':
                $this->openDestination((string) ($target['row']['destination'] ?? ''));
                break;
            default:
                $this->handleEntity($target, $action, $value);
        }
    }

    private function handleEntity(array $target, string $action, string $value): void
    {
        $entity = $target['row'];
        $type = (string) ($entity['type'] ?? '');
        $variable = (int) ($entity['internalNameEntity'] ?? 0);

        if (str_starts_with($action, 'timer-')) {
            $this->handleTimer($target['name'], $entity, substr($action, 6), $value);
            return;
        }
        if (str_starts_with($action, 'mode-')) {
            $select = $type === 'fan' ? (int) ($entity['fanMode'] ?? 0) : $this->selectVariable($target)[0];
            $this->selectOption($select, $value);
            return;
        }
        switch ($action) {
            case 'button':
                $this->pressEntity($target, $type, $variable);
                break;
            case 'OnOff':
                if (NSPanelVariable::exists($variable)) {
                    $this->switchVariable($variable, NSPanelVariable::switchValue($variable, $value === '1'));
                }
                break;
            case 'number-set':
                if ($type === 'fan') {
                    $speed = (int) ($entity['fanSpeed'] ?? 0);
                    if (NSPanelVariable::exists($speed)) {
                        $this->switchVariable($speed, NSPanelVariable::fromPercent($speed, (float) $value * 100 / $this->fanSteps($speed)));
                    }
                } elseif ($type === 'number' && NSPanelVariable::exists($variable)) {
                    $this->switchVariable($variable, NSPanelVariable::cast($variable, (float) $value));
                }
                break;
            case 'brightnessSlider':
                $brightness = $this->brightnessVariable($entity);
                if ($brightness > 0) {
                    $this->switchVariable($brightness, NSPanelVariable::fromPercent($brightness, (float) $value));
                }
                break;
            case 'colorTempSlider':
                $temperature = (int) ($entity['sliderColorTempPos'] ?? 0);
                if (NSPanelVariable::exists($temperature)) {
                    $percent = $this->isKelvin($temperature) ? 100 - (float) $value : (float) $value;
                    $this->switchVariable($temperature, NSPanelVariable::fromPercent($temperature, $percent));
                }
                break;
            case 'colorWheel':
                [$x, $y, $size] = array_map('intval', array_pad(explode('|', $value), 3, '0'));
                $this->switchColor((int) ($entity['colorMode'] ?? 0), NSPanelFormat::wheelToColor($x, $y, $size));
                break;
            case 'up':
            case 'stop':
            case 'down':
                $command = $type === 'shutter' ? $this->shutterCommand($entity, $action) : null;
                if ($command !== null) {
                    $this->switchVariable($command[0], $command[1]);
                }
                break;
            case 'positionSlider':
                if (NSPanelVariable::exists($variable)) {
                    $this->switchVariable($variable, NSPanelVariable::fromPosition($variable, (float) $value, (bool) ($entity['invert'] ?? false)));
                }
                break;
            case 'tiltOpen':
            case 'tiltClose':
            case 'tiltSlider':
                $tilt = (int) ($entity['tiltVariable'] ?? 0);
                if (NSPanelVariable::exists($tilt)) {
                    $percent = ['tiltOpen' => 100.0, 'tiltClose' => 0.0][$action] ?? (float) $value;
                    $this->switchVariable($tilt, NSPanelVariable::fromPercent($tilt, $percent));
                }
                break;
            default:
                $this->SendDebug(__FUNCTION__, 'Nicht unterstützte Aktion: ' . $action, 0);
        }
    }

    private function pressEntity(array $target, string $type, int $variable): void
    {
        $entity = $target['row'];
        switch ($type) {
            case 'navigate':
                $this->openDestination((string) ($entity['destination'] ?? ''));
                return;
            case 'script':
                $this->runScript((int) ($entity['scriptID'] ?? 0), ['ENTITY' => $target['name']]);
                return;
            case 'timer':
                $this->handleTimer($target['name'], $entity, $this->timerState($target['name'])['running'] ? 'pause' : 'start', '');
                return;
            case 'shutter':
                $position = NSPanelVariable::exists($variable) ? NSPanelVariable::position($variable, (bool) ($entity['invert'] ?? false)) : 0;
                $command = $this->shutterCommand($entity, $position > 0 ? 'down' : 'up');
                if ($command !== null) {
                    $this->switchVariable($command[0], $command[1]);
                }
                return;
            case 'light':
            case 'switch':
            case 'fan':
                if (NSPanelVariable::exists($variable)) {
                    $this->switchVariable($variable, NSPanelVariable::switchValue($variable, !NSPanelVariable::isActive($variable)));
                }
                return;
            case 'button':
                if (NSPanelVariable::exists($variable)) {
                    $this->toggleVariable($variable);
                }
                return;
        }
    }

    /**
     * Ein und Aus wechseln. Bei Variablen mit Auswahlwerten folgt der nächste Wert der Liste.
     */
    private function toggleVariable(int $variable): void
    {
        $options = NSPanelVariable::describe($variable)['options'];
        if (count($options) > 0 && IPS_GetVariable($variable)['VariableType'] !== VARIABLETYPE_BOOLEAN) {
            $next = ((NSPanelVariable::optionIndex($variable, $options) ?? -1) + 1) % count($options);
            $this->switchVariable($variable, NSPanelVariable::cast($variable, $options[$next]['value']));
            return;
        }
        $this->switchVariable($variable, NSPanelVariable::switchValue($variable, !NSPanelVariable::isActive($variable)));
    }

    private function handleMedia(array $target, string $action, string $value): void
    {
        $media = $target['row'];
        if (str_starts_with($action, 'mode-')) {
            $this->selectOption((int) ($media['source'] ?? 0), $value);
            return;
        }
        $playPause = (int) ($media['playPause'] ?? 0);
        switch ($action) {
            case 'media-pause':
                $this->mediaCommand($playPause, $this->isPlaying($playPause) ? self::CAPTION_PAUSE : self::CAPTION_PLAY, !$this->isPlaying($playPause));
                break;
            case 'media-next':
                $this->mediaCommand((int) ($media['next'] ?? 0) ?: $playPause, self::CAPTION_NEXT, true);
                break;
            case 'media-back':
                $this->mediaCommand((int) ($media['previous'] ?? 0) ?: $playPause, self::CAPTION_PREVIOUS, true);
                break;
            case 'media-OnOff':
            case 'media-shuffle':
                $variable = (int) ($media[$action === 'media-OnOff' ? 'power' : 'shuffle'] ?? 0);
                if (NSPanelVariable::exists($variable)) {
                    $this->switchVariable($variable, NSPanelVariable::switchValue($variable, !NSPanelVariable::isActive($variable)));
                }
                break;
            case 'volumeSlider':
                $volume = (int) ($media['volume'] ?? 0);
                if (NSPanelVariable::exists($volume)) {
                    $this->switchVariable($volume, NSPanelVariable::fromPercent($volume, (float) $value));
                }
                break;
        }
    }

    /**
     * Sucht den passenden Auswahlwert, ohne Auswahlwerte wird nur bei Boolean geschaltet.
     */
    private function mediaCommand(int $variable, array $captions, bool $state): void
    {
        if (!NSPanelVariable::exists($variable)) {
            return;
        }
        $option = $this->findOption(NSPanelVariable::describe($variable)['options'], $captions);
        if ($option !== null) {
            $this->switchVariable($variable, NSPanelVariable::cast($variable, $option['value']));
        } elseif (IPS_GetVariable($variable)['VariableType'] === VARIABLETYPE_BOOLEAN) {
            $this->switchVariable($variable, $state);
        } else {
            $this->LogMessage(sprintf($this->Translate('Variable %d has no matching option for this button'), $variable), KL_WARNING);
        }
    }

    private function isPlaying(int $variable): bool
    {
        if (!NSPanelVariable::exists($variable)) {
            return false;
        }
        $value = GetValue($variable);
        if (is_bool($value)) {
            return $value;
        }
        $options = NSPanelVariable::describe($variable)['options'];
        $index = NSPanelVariable::optionIndex($variable, $options);
        if ($index !== null) {
            $play = $this->findOption($options, self::CAPTION_PLAY);
            return $play !== null && $play['value'] === $options[$index]['value'];
        }
        return is_string($value) && in_array(strtolower($value), ['play', 'playing'], true);
    }

    /**
     * Auswahlwert nach Beschriftung: zuerst die genaue Übereinstimmung, dann der Wortanfang.
     */
    private function findOption(array $options, array $captions): ?array
    {
        foreach ($captions as $caption) {
            foreach ($options as $option) {
                if (mb_strtolower(trim($option['caption'])) === $caption) {
                    return $option;
                }
            }
        }
        foreach ($captions as $caption) {
            foreach ($options as $option) {
                if (str_starts_with(mb_strtolower(trim($option['caption'])), $caption)) {
                    return $option;
                }
            }
        }
        return null;
    }

    /**
     * @return array{0:int,1:mixed}|null Variable und Wert für auf, stopp oder ab
     */
    private function shutterCommand(array $shutter, string $command): ?array
    {
        $variable = (int) ($shutter['internalNameEntity'] ?? 0);
        $move = (int) ($shutter['moveVariable'] ?? 0);
        $captions = ['up' => self::CAPTION_OPEN, 'down' => self::CAPTION_CLOSE, 'stop' => self::CAPTION_STOP][$command];
        $separate = NSPanelVariable::exists($move);
        $candidate = $separate ? $move : $variable;
        if (!NSPanelVariable::exists($candidate)) {
            return null;
        }
        $info = NSPanelVariable::describe($candidate);
        $option = $this->findOption($info['options'], $captions);
        if ($option !== null) {
            return [$candidate, NSPanelVariable::cast($candidate, $option['value'])];
        }
        if ($command === 'stop') {
            return null;
        }
        $up = $command === 'up';
        if ($info['type'] === VARIABLETYPE_BOOLEAN) {
            return [$candidate, $up !== (bool) ($shutter['invert'] ?? false)];
        }
        if (!NSPanelVariable::exists($variable) || !$this->hasPosition($variable)) {
            return null;
        }
        return [$variable, NSPanelVariable::fromPosition($variable, $up ? 100 : 0, (bool) ($shutter['invert'] ?? false))];
    }

    private function handleClimate(array $climate, string $action, string $value): void
    {
        if (str_starts_with($action, 'mode-')) {
            $key = self::CLIMATE_MODES[substr($action, 5)][0] ?? '';
            $this->selectOption((int) ($climate[$key] ?? 0), $value);
            return;
        }
        switch ($action) {
            case 'tempUpd':
                $this->setTemperature((int) ($climate['destTemp'] ?? 0), $value);
                break;
            case 'tempUpdHighLow':
                [$high, $low] = array_pad(explode('|', $value), 2, '');
                $this->setTemperature((int) ($climate['destTemp'] ?? 0), $high);
                $this->setTemperature((int) ($climate['destTempLow'] ?? 0), $low);
                break;
            case 'hvac_action':
                $variable = (int) ($climate['status'] ?? 0);
                $options = $this->selectableOptions($variable, (string) ($climate['supportedModes'] ?? ''));
                if (isset($options[(int) $value])) {
                    $this->switchVariable($variable, NSPanelVariable::cast($variable, $options[(int) $value]['value']));
                }
                break;
        }
    }

    private function setTemperature(int $variable, string $value): void
    {
        if (NSPanelVariable::exists($variable) && is_numeric($value)) {
            $value = NSPanelVariable::cast($variable, (float) $value / 10);
            if (GetValue($variable) !== $value) {
                $this->switchVariable($variable, $value);
            }
        }
    }

    private function handleAlarm(array $target, string $action, string $code): void
    {
        $alarm = $target['row'];
        if ($target['index'] === 1) {
            $this->openDestination((string) ($alarm['destination'] ?? ''));
            return;
        }
        $options = $this->alarmOptions($alarm);
        $disarm = $action === 'disarm';
        $index = $disarm ? 0 : (int) substr($action, 4);
        if (!isset($options[$index]) || (!$disarm && ($index === 0 || !str_starts_with($action, 'arm.')))) {
            return;
        }
        $pin = (string) $this->cards()[$target['card']]['pin'];
        if (($disarm || (bool) ($alarm['codeToArm'] ?? false)) && !$this->isPinValid($pin, $code)) {
            return;
        }
        $variable = (int) $alarm['internalNameEntity'];
        $script = (int) ($alarm['scriptID'] ?? 0);
        if ($script > 0) {
            $this->runScript($script, ['VARIABLE' => $variable, 'VALUE' => $options[$index]['value'], 'MODE' => $options[$index]['caption']]);
            return;
        }
        $this->switchVariable($variable, NSPanelVariable::cast($variable, $options[$index]['value']));
    }

    private function handleUnlock(int $index, string $code): void
    {
        $card = $this->cards()[$index];
        if ($this->isPinValid($card['pin'], $code)) {
            $this->openDestination($card['unlockDestination']);
        }
    }

    private function isPinValid(string $pin, string $code): bool
    {
        if ($pin === '' || hash_equals($pin, $code)) {
            return true;
        }
        $this->LogMessage($this->Translate('Wrong code entered on the display'), KL_WARNING);
        return false;
    }

    private function selectOption(int $variable, string $index): void
    {
        $options = array_values($this->selectableOptions($variable, ''));
        if (ctype_digit($index) && isset($options[(int) $index])) {
            $this->switchVariable($variable, NSPanelVariable::cast($variable, $options[(int) $index]['value']));
        }
    }

    private function switchColor(int $variable, int $color): void
    {
        if (!NSPanelVariable::exists($variable)) {
            return;
        }
        if (IPS_GetVariable($variable)['VariableType'] !== VARIABLETYPE_INTEGER && function_exists('RequestActionColor')) {
            if ($this->isSwitchable($variable)) {
                RequestActionColor($variable, $color);
            }
            return;
        }
        $this->switchVariable($variable, NSPanelVariable::cast($variable, $color));
    }

    private function switchVariable(int $variable, bool|int|float|string $value): void
    {
        if ($this->isSwitchable($variable)) {
            $this->SendDebug(__FUNCTION__, $variable . ' = ' . json_encode($value), 0);
            RequestAction($variable, $value);
        }
    }

    private function isSwitchable(int $variable): bool
    {
        if (HasAction($variable)) {
            return true;
        }
        $this->LogMessage(sprintf($this->Translate('Variable %d has no action and cannot be switched'), $variable), KL_WARNING);
        return false;
    }

    private function runScript(int $script, array $parameters): void
    {
        if ($script < 10000 || !IPS_ScriptExists($script)) {
            $this->LogMessage($this->Translate('The configured script does not exist'), KL_WARNING);
            return;
        }
        IPS_RunScriptEx($script, ['PANEL' => $this->InstanceID] + $parameters);
    }

    /**
     * Zustand eines Timers. Ohne laufenden Timer ist die Restzeit die eingestellte Dauer.
     *
     * @return array{running:bool,paused:bool,remaining:int}
     */
    private function timerState(string $name): array
    {
        $timer = $this->timers()[$name] ?? null;
        if ($timer === null) {
            $duration = (int) ($this->resolveName($name)['row']['duration'] ?? 0);
            return ['running' => false, 'paused' => false, 'remaining' => $this->timerDuration($duration)];
        }
        $running = $timer['end'] > 0;
        return ['running' => $running, 'paused' => !$running, 'remaining' => $running ? max(0, $timer['end'] - time()) : $timer['remaining']];
    }

    private function timerDuration(int $seconds): int
    {
        return $seconds > 0 ? min(5999, $seconds) : 300;
    }

    private function timers(): array
    {
        $timers = json_decode($this->ReadAttributeString('timers'), true);
        return is_array($timers) ? $timers : [];
    }

    private function handleTimer(string $name, array $entity, string $action, string $value): void
    {
        if (($entity['type'] ?? '') !== 'timer') {
            return;
        }
        $timers = $this->timers();
        $state = $this->timerState($name);
        switch ($action) {
            case 'start':
                $remaining = $state['remaining'];
                // Das Display schickt Stunden:Minuten:Sekunden, wenn die Zeit dort eingestellt wurde
                if (preg_match('/^(\d+):(\d+):(\d+)$/', $value, $match) === 1) {
                    $remaining = min(5999, (int) $match[1] * 3600 + (int) $match[2] * 60 + (int) $match[3]);
                }
                if ($remaining <= 0) {
                    return;
                }
                $timers[$name] = ['end' => time() + $remaining, 'remaining' => 0];
                break;
            case 'pause':
                if (!$state['running']) {
                    return;
                }
                $timers[$name] = ['end' => 0, 'remaining' => $state['remaining']];
                break;
            case 'cancel':
            case 'finish':
                unset($timers[$name]);
                break;
            default:
                return;
        }
        $this->storeTimers($timers);
        if ($action === 'finish') {
            $this->finishTimer($name, $entity);
        }
        $this->refreshView(false);
    }

    private function storeTimers(array $timers): void
    {
        $this->WriteAttributeString('timers', json_encode((object) $timers));
        $ends = array_filter(array_column($timers, 'end'));
        $this->SetTimerInterval('NSPanelTimers', $ends === [] ? 0 : max(1, min($ends) - time()) * 1000);
    }

    private function finishTimer(string $name, array $entity): void
    {
        $variable = (int) ($entity['internalNameEntity'] ?? 0);
        if (NSPanelVariable::exists($variable)) {
            $this->switchVariable($variable, NSPanelVariable::switchValue($variable, !(bool) ($entity['invert'] ?? false)));
        }
        if ((int) ($entity['scriptID'] ?? 0) > 0) {
            $this->runScript((int) $entity['scriptID'], ['ENTITY' => $name]);
        }
    }
}
