<?php

declare(strict_types=1);

/**
 * Aufbau der Detailansichten. Jede Methode liefert den fertigen Text für das Display.
 */
trait NSPanelPopupRenderer
{
    private function renderPopup(string $popup, string $name): ?string
    {
        $target = $this->resolveName($name);
        if ($target === null) {
            return null;
        }
        $row = $target['row'];
        $name = $target['name'];
        return match ($popup) {
            'popupLight'   => $this->renderLightPopup($name, $row),
            'popupShutter' => $this->renderShutterPopup($name, $row),
            'popupFan'     => $this->renderFanPopup($name, $row),
            'popupThermo'  => $this->renderClimatePopup($name, $row),
            'popupTimer'   => $this->renderTimerPopup($name, $row),
            'popupInSel'   => $this->renderSelectPopup($target),
            default        => null
        };
    }

    private function renderLightPopup(string $name, array $light): ?string
    {
        $variable = (int) ($light['internalNameEntity'] ?? 0);
        if (!NSPanelVariable::exists($variable)) {
            return null;
        }
        $active = NSPanelVariable::isActive($variable);
        $brightness = $this->brightnessVariable($light);
        $temperature = (int) ($light['sliderColorTempPos'] ?? 0);
        $color = (int) ($light['colorMode'] ?? 0);
        $effect = (int) ($light['effect'] ?? 0);
        return implode('~', [
            'entityUpdateDetail',
            $name,
            '',
            $this->lightColor($light, $active),
            $active ? 1 : 0,
            $brightness > 0 ? NSPanelVariable::percent($brightness) : 'disable',
            NSPanelVariable::exists($temperature) ? $this->warmthPercent($temperature) : 'disable',
            NSPanelVariable::exists($color) ? 'enable' : 'disable',
            $this->Translate('Color'),
            $this->Translate('Color temperature'),
            $this->Translate('Brightness'),
            $this->selectableOptions($effect, '') !== [] ? 'enable' : 'disable'
        ]);
    }

    private function renderShutterPopup(string $name, array $shutter): ?string
    {
        $variable = (int) ($shutter['internalNameEntity'] ?? 0);
        if (!NSPanelVariable::exists($variable)) {
            return null;
        }
        $known = $this->hasPosition($variable);
        $position = NSPanelVariable::position($variable, (bool) ($shutter['invert'] ?? false));
        $label = NSPanelFormat::text($this->Translate('Position'));
        $tilt = (int) ($shutter['tiltVariable'] ?? 0);
        $hasTilt = NSPanelVariable::exists($tilt);
        return implode('~', [
            'entityUpdateDetail',
            $name,
            $known ? $position : 'disable',
            $label . ': ' . NSPanelFormat::text($known ? $position . ' %' : NSPanelVariable::formatted($variable)),
            $label,
            $this->shutterIcon($shutter),
            str_replace('|', '~', $this->shutterButtons($shutter)),
            $hasTilt ? $this->Translate('Tilt position') : '',
            $hasTilt ? $this->get_icon('arrow-top-right') : '',
            '',
            $hasTilt ? $this->get_icon('arrow-bottom-left') : '',
            $hasTilt ? 'enable' : 'disable',
            'disable',
            $hasTilt ? 'enable' : 'disable',
            $hasTilt ? NSPanelVariable::percent($tilt) : 'disable'
        ]);
    }

    private function renderFanPopup(string $name, array $fan): ?string
    {
        $variable = (int) ($fan['internalNameEntity'] ?? 0);
        if (!NSPanelVariable::exists($variable)) {
            return null;
        }
        $active = NSPanelVariable::isActive($variable);
        $speed = (int) ($fan['fanSpeed'] ?? 0);
        $mode = (int) ($fan['fanMode'] ?? 0);
        $value = 0;
        $steps = 0;
        if (NSPanelVariable::exists($speed)) {
            $steps = $this->fanSteps($speed);
            $value = (int) round(NSPanelVariable::percent($speed) * $steps / 100);
        }
        $options = $this->selectableOptions($mode, '');
        return implode('~', [
            'entityUpdateDetail',
            $name,
            '',
            $active ? NSPanelFormat::COLOR_ON : NSPanelFormat::COLOR_OFF,
            $active ? 1 : 0,
            $value,
            $steps,
            $this->Translate('Speed'),
            $options === [] ? '' : NSPanelFormat::text(NSPanelVariable::formatted($mode)),
            $this->optionList($options)
        ]);
    }

    private function renderClimatePopup(string $name, array $climate): string
    {
        $icon = $this->setting($climate, 'icon');
        $color = (int) ($climate['color'] ?? 0);
        $result = implode('~', [
            'entityUpdateDetail',
            $name,
            $this->get_icon($icon !== '' ? $icon : 'thermostat'),
            $color > 0 ? NSPanelFormat::rgb565($color) : NSPanelFormat::COLOR_ON
        ]);
        foreach (self::CLIMATE_MODES as $mode => [$key, $caption]) {
            $variable = (int) ($climate[$key] ?? 0);
            $options = $this->selectableOptions($variable, '');
            if ($options !== []) {
                $result .= '~' . implode('~', [$this->Translate($caption), $mode, NSPanelFormat::text(NSPanelVariable::formatted($variable)), $this->optionList($options)]);
            }
        }
        return $result . '~';
    }

    private function renderTimerPopup(string $name, array $timer): string
    {
        $state = $this->timerState($name);
        $remaining = $state['remaining'];
        $buttons = $state['running']
            ? ['pause', 'cancel', 'finish', $this->Translate('Pause'), $this->Translate('Cancel'), $this->Translate('Finish')]
            : ['', 'start', '', '', $this->Translate('Start'), ''];
        return implode('~', [
            'entityUpdateDetail',
            $name,
            '',
            $state['running'] ? NSPanelFormat::COLOR_ON : NSPanelFormat::COLOR_OFF,
            $name,
            intdiv($remaining, 60),
            $remaining % 60,
            $state['running'] ? 0 : 1,
            ...$buttons
        ]);
    }

    /**
     * @param array{kind:string,card:int,index:int,name:string,row:array} $target
     */
    private function renderSelectPopup(array $target): ?string
    {
        [$variable, $type] = $this->selectVariable($target);
        $options = $this->selectableOptions($variable, '');
        if ($options === []) {
            return null;
        }
        return implode('~', [
            'entityUpdateDetail2',
            $target['name'],
            '',
            NSPanelFormat::COLOR_OFF,
            $type,
            NSPanelFormat::text(NSPanelVariable::formatted($variable)),
            $this->optionList($options),
            ''
        ]);
    }

    /**
     * Variable und Art der Auswahlliste, die zu einer Entität gehört.
     *
     * @param array{kind:string,card:int,index:int,name:string,row:array} $target
     *
     * @return array{0:int,1:string}
     */
    private function selectVariable(array $target): array
    {
        if ($target['kind'] === 'm') {
            return [(int) ($target['row']['source'] ?? 0), 'media_player'];
        }
        return match ($target['row']['type'] ?? '') {
            'light'     => [(int) ($target['row']['effect'] ?? 0), 'light'],
            'input_sel' => [(int) ($target['row']['internalNameEntity'] ?? 0), 'input_select'],
            default     => [0, '']
        };
    }

    /**
     * Beschriftungen für das Display, getrennt durch Fragezeichen.
     */
    private function optionList(array $options): string
    {
        return implode('?', array_map(fn (array $option) => str_replace('?', '', NSPanelFormat::text($option['caption'])), $options));
    }

    private function brightnessVariable(array $light): int
    {
        $brightness = (int) ($light['sliderBrightnessPos'] ?? 0);
        if (NSPanelVariable::exists($brightness)) {
            return $brightness;
        }
        $variable = (int) ($light['internalNameEntity'] ?? 0);
        $dimmer = NSPanelVariable::exists($variable) && in_array(IPS_GetVariable($variable)['VariableType'], [VARIABLETYPE_INTEGER, VARIABLETYPE_FLOAT], true);
        return $dimmer ? $variable : 0;
    }

    /**
     * Stellung des Farbtemperaturreglers: 0 = kalt, 100 = warm. In Kelvin ist der höchste Wert der kälteste.
     */
    private function warmthPercent(int $variable): int
    {
        $percent = NSPanelVariable::percent($variable);
        return $this->isKelvin($variable) ? 100 - $percent : $percent;
    }

    private function isKelvin(int $variable): bool
    {
        return NSPanelVariable::describe($variable)['max'] > 1000;
    }

    private function fanSteps(int $variable): int
    {
        $info = NSPanelVariable::describe($variable);
        return (int) max(1, min(100, round(($info['max'] - $info['min']) / $info['step'])));
    }
}
