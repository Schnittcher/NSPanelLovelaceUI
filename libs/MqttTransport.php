<?php

declare(strict_types=1);

/**
 * MQTT-Pakete senden und lesen. Bei IPSModuleStrict ist die Payload im Datenfluss hex-kodiert, das Topic bleibt Klartext.
 */
trait NSPanelMqttTransport
{
    protected function publishMQTT(string $topic, string $payload): bool
    {
        if (!$this->HasActiveParent()) {
            $this->SendDebug(__FUNCTION__, 'Parent nicht aktiv', 0);
            return false;
        }
        $json = json_encode([
            'DataID'           => '{043EA491-0325-4ADD-8FC2-A30C8EEB4D3F}',
            'PacketType'       => 3,
            'QualityOfService' => 0,
            'Retain'           => false,
            'Topic'            => $topic,
            'Payload'          => bin2hex($payload)
        ], JSON_UNESCAPED_SLASHES);
        return @$this->SendDataToParent($json) !== false;
    }

    /**
     * @return array{Topic:string,Payload:string}|null
     */
    protected function decodeMQTT(string $json): ?array
    {
        $packet = json_decode($json, true);
        if (!is_array($packet) || !is_string($packet['Topic'] ?? null) || !is_string($packet['Payload'] ?? null)) {
            return null;
        }
        $payload = @hex2bin($packet['Payload']);
        return ['Topic' => $packet['Topic'], 'Payload' => $payload === false ? '' : $payload];
    }

    /**
     * Topic zum Tasmota-FullTopic, zum Beispiel "%prefix%/%topic%".
     */
    protected static function buildTopic(string $fullTopic, string $prefix, string $topic): string
    {
        return trim(str_replace(['%prefix%', '%topic%'], [$prefix, $topic], $fullTopic), '/');
    }
}
