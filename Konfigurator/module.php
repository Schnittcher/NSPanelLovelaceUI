<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/MqttTransport.php';

class Konfigurator extends IPSModuleStrict
{
    use NSPanelMqttTransport;

    private const BACKEND_MODULE = '{3B83C152-8949-3678-47D1-BA796F97A1CB}';

    public function Create(): void
    {
        //Never delete this line!
        parent::Create();

        $this->RegisterPropertyString('FullTopic', '%prefix%/%topic%');

        // Topic => Modell und Version des Displays
        $this->RegisterAttributeString('Panels', '{}');
    }

    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();

        if (!str_contains($this->ReadPropertyString('FullTopic'), '%topic%')) {
            $this->SetReceiveDataFilter('.*NSPanelNoTopic.*');
            $this->SetStatus(IS_INACTIVE);
            return;
        }
        $this->SetReceiveDataFilter('.*"Topic":"' . $this->topicPattern() . '".*');
        $this->SetStatus(IS_ACTIVE);
    }

    public function ReceiveData(string $JSONString): string
    {
        $message = $this->decodeMQTT($JSONString);
        if ($message === null || preg_match('~^' . $this->topicPattern() . '$~', $message['Topic'], $match) !== 1) {
            return '';
        }
        $payload = json_decode($message['Payload'], true);
        $event = is_array($payload) ? ($payload['CustomRecv'] ?? '') : '';
        if (!is_string($event) || preg_match('/^event,startup,(\d+)(?:,([a-z-]+))?/', $event, $startup) !== 1) {
            return '';
        }
        $this->SendDebug(__FUNCTION__, $match[1] . ': ' . $event, 0);
        $panels = $this->panels();
        $panels[$match[1]] = ['version' => (int) $startup[1], 'model' => $startup[2] ?? 'eu'];
        $this->WriteAttributeString('Panels', json_encode((object) $panels));
        $this->UpdateFormField('Configurator', 'values', json_encode($this->formValues()));
        return '';
    }

    public function GetConfigurationForm(): string
    {
        $form = json_decode((string) file_get_contents(__DIR__ . '/form.json'), true);
        foreach ($form['actions'] as &$element) {
            if (($element['name'] ?? '') === 'Configurator') {
                $element['values'] = $this->formValues();
            }
        }
        unset($element);
        return json_encode($form);
    }

    private function topicPattern(): string
    {
        $pattern = preg_quote(self::buildTopic($this->ReadPropertyString('FullTopic'), 'tele', "\x01"), '~');
        return str_replace(preg_quote("\x01", '~'), '([^/"]+)', $pattern) . '/RESULT';
    }

    /**
     * @return array<string,array{version:int,model:string}>
     */
    private function panels(): array
    {
        $panels = json_decode($this->ReadAttributeString('Panels'), true);
        return is_array($panels) ? $panels : [];
    }

    /**
     * Gemeldete Displays und Instanzen am selben MQTT-Server.
     *
     * @return array<int,array<string,mixed>>
     */
    private function formValues(): array
    {
        $server = IPS_GetInstance($this->InstanceID)['ConnectionID'];
        $existing = [];
        foreach (IPS_GetInstanceListByModuleID(self::BACKEND_MODULE) as $instanceID) {
            if (IPS_GetInstance($instanceID)['ConnectionID'] === $server) {
                $existing[trim((string) IPS_GetProperty($instanceID, 'topic'))] = $instanceID;
            }
        }

        $values = [];
        foreach ($this->panels() as $topic => $panel) {
            $topic = (string) $topic;
            $values[] = [
                'Topic'      => $topic,
                'Model'      => strtoupper($panel['model']),
                'Version'    => (string) $panel['version'],
                'instanceID' => $existing[$topic] ?? 0,
                'create'     => [
                    'moduleID'      => self::BACKEND_MODULE,
                    'name'          => 'NSPanel ' . $topic,
                    'configuration' => [
                        'topic'     => $topic,
                        'fullTopic' => $this->ReadPropertyString('FullTopic'),
                        'model'     => $panel['model']
                    ]
                ]
            ];
            unset($existing[$topic]);
        }
        foreach ($existing as $topic => $instanceID) {
            $values[] = [
                'Topic'      => (string) $topic,
                'Model'      => strtoupper((string) IPS_GetProperty($instanceID, 'model')),
                'Version'    => '',
                'instanceID' => $instanceID
            ];
        }
        return $values;
    }
}
