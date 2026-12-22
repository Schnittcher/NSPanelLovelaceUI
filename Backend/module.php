<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/PanelFormat.php';
require_once __DIR__ . '/../libs/PanelVariable.php';
require_once __DIR__ . '/../libs/MqttTransport.php';
require_once __DIR__ . '/../libs/icon-mapping.php';
require_once __DIR__ . '/../libs/CardRenderer.php';
require_once __DIR__ . '/../libs/ChartRenderer.php';
require_once __DIR__ . '/../libs/PopupRenderer.php';
require_once __DIR__ . '/../libs/PanelActions.php';

class Backend extends IPSModuleStrict
{
    use Icons;
    use NSPanelMqttTransport;
    use NSPanelCardRenderer;
    use NSPanelChartRenderer;
    use NSPanelPopupRenderer;
    use NSPanelActions;

    // Passende Displaysoftware zu diesem Modul
    private const DISPLAY_VERSION = 55;
    private const DISPLAY_RELEASE = 'v4.8.11';
    private const DISPLAY_URL = 'http://nspanel.pky.eu/lovelace-ui/github/nspanel';
    private const UPDATE_POPUP = 'updateDisplayNoYes';

    private const LOCATION_CONTROL = '{45E97A63-F870-408A-B259-2933F7EABF74}';

    // Betriebsart am Display => Feld der Klimakarte und Überschrift
    private const CLIMATE_MODES = [
        'preset_modes' => ['presetMode', 'Preset'],
        'swing_modes'  => ['swingMode', 'Swing'],
        'fan_modes'    => ['fanMode', 'Fan mode']
    ];

    // Auswahlfelder, deren Einträge die vorhandenen Karten sind
    private const DESTINATION_FIELDS = ['destination', 'unlockDestination', 'defaultCard', 'TestCard'];

    // Entitätsfelder, die es nur auf bestimmten Karten gibt
    private const ENTITY_CARD_FIELDS = [
        'font'          => ['cardGrid'],
        'speed'         => ['cardPower'],
        'speedVariable' => ['cardPower']
    ];

    // Felder der Listen, die eine Variable enthalten. Farben und Skripte gehören nicht dazu.
    private const VARIABLE_FIELDS = [
        'internalNameEntity', 'sliderBrightnessPos', 'sliderColorTempPos', 'colorMode', 'hideVariable', 'effect', 'moveVariable',
        'tiltVariable', 'iconVariable', 'fanSpeed', 'fanMode', 'speedVariable', 'currentTemp', 'destTemp', 'destTempLow', 'status',
        'hvacAction', 'minTemp', 'maxTemp', 'stepTemp', 'presetMode', 'swingMode', 'title', 'author', 'volume', 'playPause', 'previous',
        'next', 'power', 'shuffle', 'source', 'pendingVariable', 'triggerVariable', 'openSensors'
    ];

    private const BRIGHTNESS_VARIABLES = ['standbyBrightnessVariable', 'activeBrightnessVariable', 'sleepTrackingVariable', 'sleepOverrideVariable'];

    // Felder im Kartendialog, die nur bei bestimmten Kartentypen sichtbar sind
    private const CARD_FIELDS = [
        'pin'                => ['cardAlarm', 'cardUnlock'],
        'unlockDestination'  => ['cardUnlock'],
        'qrCode'             => ['cardQR'],
        'cardEntitiesValues' => ['cardEntities', 'cardGrid', 'cardMedia', 'cardQR', 'cardPower'],
        'cardThermoValues'   => ['cardThermo'],
        'cardMediaValues'    => ['cardMedia'],
        'cardAlarmValues'    => ['cardAlarm'],
        'chartVariable'      => ['cardChart', 'cardLChart'],
        'chartPeriod'        => ['cardChart', 'cardLChart'],
        'chartLabel'         => ['cardChart', 'cardLChart'],
        'chartColor'         => ['cardChart', 'cardLChart']
    ];

    // Felder im Entitätsdialog, die nur bei bestimmten Typen sichtbar sind
    private const ENTITY_FIELDS = [
        'internalNameEntity'  => ['light', 'switch', 'shutter', 'fan', 'button', 'number', 'input_sel', 'text', 'timer'],
        'text'                => ['text'],
        'iconVariable'        => ['text'],
        'sliderBrightnessPos' => ['light'],
        'sliderColorTempPos'  => ['light'],
        'colorMode'           => ['light'],
        'effect'              => ['light'],
        'moveVariable'        => ['shutter'],
        'tiltVariable'        => ['shutter'],
        'shutterKind'         => ['shutter'],
        'invert'              => ['shutter', 'timer'],
        'fanSpeed'            => ['fan'],
        'fanMode'             => ['fan'],
        'duration'            => ['timer'],
        'destination'         => ['navigate'],
        'scriptID'            => ['script', 'timer'],
        'iconOnRow'           => ['light', 'switch', 'fan', 'button', 'timer', 'text', 'shutter', 'number'],
        'colorOn'             => ['light', 'switch', 'fan', 'button', 'timer', 'text', 'shutter', 'number']
    ];

    public function Create(): void
    {
        //Never delete this line!
        parent::Create();

        $this->RegisterPropertyString('topic', 'nspanel');
        $this->RegisterPropertyString('fullTopic', '%prefix%/%topic%');
        $this->RegisterPropertyString('model', 'eu');
        $this->RegisterPropertyString('tempUnit', 'celsius');

        $this->RegisterPropertyString('listCards', '{}');
        $this->RegisterPropertyString('defaultCard', '');

        $this->RegisterPropertyBoolean('screensaver', true);
        $this->RegisterPropertyString('screensaverType', 'screensaver');
        $this->RegisterPropertyInteger('screensaverTimeout', 20);
        $this->RegisterPropertyBoolean('doubleTapToUnlock', false);
        $this->RegisterPropertyBoolean('weatherActive', false);
        $this->RegisterPropertyString('screensaverEntities', '[]');
        $this->RegisterPropertyString('statusIcons', '[]');
        $this->RegisterPropertyString('screensaverColors', '[]');

        $this->RegisterPropertyString('timeFormat', 'H:i');
        $this->RegisterPropertyString('dateFormat', 'd.m.Y');
        $this->RegisterPropertyString('timeAdditional', '');
        $this->RegisterPropertyString('dateAdditional', '');

        $this->RegisterPropertyInteger('standbyBrightness', 10);
        $this->RegisterPropertyInteger('activeBrightness', 100);
        $this->RegisterPropertyInteger('standbyBrightnessVariable', 0);
        $this->RegisterPropertyInteger('activeBrightnessVariable', 0);
        $this->RegisterPropertyString('brightnessSchedule', '[]');
        $this->RegisterPropertyInteger('sleepTrackingVariable', 0);
        $this->RegisterPropertyInteger('sleepOverrideVariable', 0);
        $this->RegisterPropertyInteger('sleepOverrideBrightness', 0);
        $this->RegisterPropertyInteger('backgroundColor', 6371);
        $this->RegisterPropertyBoolean('experimentalSliders', false);

        $this->RegisterPropertyString('button1Function', 'none');
        $this->RegisterPropertyInteger('button1Variable', 0);
        $this->RegisterPropertyString('button2Function', 'none');
        $this->RegisterPropertyInteger('button2Variable', 0);

        $this->RegisterPropertyInteger('notificationScript', 0);
        $this->RegisterPropertyString('updateMode', 'auto-notify');
        $this->RegisterPropertyString('displayURL', '');

        $this->RegisterAttributeInteger('activeCardEntitie', 0);
        $this->RegisterAttributeBoolean('activeScreensaver', true);
        $this->RegisterAttributeString('activePopup', '');
        $this->RegisterAttributeString('weatherValues', '[]');
        $this->RegisterAttributeString('timers', '{}');
        $this->RegisterAttributeInteger('panelVersion', 0);
        $this->RegisterAttributeString('panelModel', '');

        $this->RegisterTimer('NSPanelUpdateDate', 0, 'NSP_setDateTime($_IPS[\'TARGET\']);');
        $this->RegisterTimer('NSPanelTimers', 0, 'NSP_UpdateTimers($_IPS[\'TARGET\']);');
    }

    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();

        $this->RegisterMessage(0, IPS_KERNELSTARTED);
        $topic = trim($this->ReadPropertyString('topic'));
        if ($topic === '') {
            $this->SetReceiveDataFilter('.*NSPanelNoTopic.*');
            $this->SetTimerInterval('NSPanelUpdateDate', 0);
            $this->SetStatus(IS_INACTIVE);
            return;
        }
        $this->SetReceiveDataFilter($this->receiveFilter($topic));
        $this->SetStatus(IS_ACTIVE);

        if (IPS_GetKernelRunlevel() !== KR_READY) {
            return;
        }
        $this->startUp();
    }

    public function GetConfigurationForm(): string
    {
        $form = $this->loadForm();
        $this->applyDestinations($form['elements']);
        $this->applyDestinations($form['actions']);
        foreach ([1, 2] as $button) {
            $this->updateElement($form['elements'], 'button' . $button . 'Variable', ['visible' => $this->ReadPropertyString('button' . $button . 'Function') === 'toggle']);
        }
        $this->updateElement($form['elements'], 'sleepOverrideBrightness', ['visible' => $this->ReadPropertyInteger('sleepOverrideVariable') >= 10000]);
        $this->updateElement($form['elements'], 'screensaverColors', ['visible' => $this->ReadPropertyString('screensaverType') === 'screensaver']);
        $this->replaceListForm($form['elements'], 'listCards', "return json_decode(NSP_UICardForm(\$id, \$listCards['cardType'] ?? 'cardEntities'), true);");
        $version = $this->ReadAttributeInteger('panelVersion');
        $this->updateElement($form['actions'], 'DisplayVersion', [
            'caption' => $version > 0
                ? sprintf($this->Translate('Display version %1$d (%2$s), required version %3$d'), $version, $this->ReadAttributeString('panelModel'), self::DISPLAY_VERSION)
                : $this->Translate('The display has not reported yet')
        ]);
        return json_encode($form);
    }

    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        if ($Message === IPS_KERNELSTARTED) {
            $this->ApplyChanges();
            return;
        }
        if ($Message !== VM_UPDATE || !$Data[1]) {
            return;
        }
        foreach (self::BRIGHTNESS_VARIABLES as $property) {
            if ($this->ReadPropertyInteger($property) === $SenderID) {
                $this->sendBrightness(false);
            }
        }
        $visible = json_decode($this->GetBuffer('VisibleVariables'), true);
        if (is_array($visible) && in_array($SenderID, $visible, true)) {
            $this->refreshView(false);
        }
    }

    public function ReceiveData(string $JSONString): string
    {
        $message = $this->decodeMQTT($JSONString);
        $topic = trim($this->ReadPropertyString('topic'));
        if ($message === null || $topic === '') {
            return '';
        }
        $fullTopic = $this->ReadPropertyString('fullTopic');
        $fromTele = $message['Topic'] === self::buildTopic($fullTopic, 'tele', $topic) . '/RESULT';
        $fromStat = $message['Topic'] === self::buildTopic($fullTopic, 'stat', $topic) . '/RESULT';
        $payload = json_decode($message['Payload'], true);
        if (!is_array($payload) || (!$fromTele && !$fromStat)) {
            return '';
        }
        if (is_string($payload['CustomRecv'] ?? null)) {
            $this->handleEvent($payload['CustomRecv']);
            return '';
        }
        foreach ([1, 2] as $button) {
            if (($payload['Button' . $button]['Action'] ?? '') === 'SINGLE') {
                $this->handleHardwareButton($button);
            }
        }
        return '';
    }

    /**
     * Sendet einen Befehl unverändert an das Display.
     */
    public function CustomSend(string $payload): void
    {
        $this->SendDebug(__FUNCTION__, $payload, 0);
        $this->sendCommand('CustomSend', $payload);
    }

    /**
     * Zeigt die Karte mit der angegebenen Position, die erste Karte ist 0.
     */
    public function entityUpd(int $page): void
    {
        $this->showCard($page);
    }

    /**
     * Öffnet eine Detailansicht, zum Beispiel popupLight, für eine Entität der aktiven Karte.
     */
    public function entityUpdateDetail(string $popupTyp, string $internalNameEntity): void
    {
        $payload = $this->renderPopup($popupTyp, $internalNameEntity);
        if ($payload === null) {
            $this->SendDebug(__FUNCTION__, 'Keine Detailansicht für ' . $popupTyp . ' / ' . $internalNameEntity, 0);
            return;
        }
        $this->WriteAttributeString('activePopup', json_encode(['popupTyp' => $popupTyp, 'internalNameEntity' => $internalNameEntity]));
        $this->WriteAttributeBoolean('activeScreensaver', false);
        $this->SetBuffer('VisibleVariables', json_encode($this->cardVariables($this->activeCard())));
        $this->SetBuffer('LastPayload', $payload);
        $this->CustomSend($payload);
    }

    public function setDateTime(): void
    {
        $this->SetTimerInterval('NSPanelUpdateDate', (60 - (int) date('s')) * 1000 + 200);
        $this->sendDateTime();
        $this->sendBrightness(false);
        if ((int) date('i') % 5 === 0) {
            $this->refreshChart();
        }
    }

    /**
     * Wetterwerte für den Bildschirmschoner: Symbol und Temperatur für heute, danach je Tag Name, Symbol und Temperatur.
     */
    public function weatherUpdate(array $values): void
    {
        $this->WriteAttributeString('weatherValues', json_encode(array_values($values)));
        if ($this->ReadAttributeBoolean('activeScreensaver')) {
            $this->refreshView(true);
        }
    }

    /**
     * Öffnet eine Karte über ihren Schlüssel oder ihre Überschrift.
     */
    public function OpenCard(string $Key): bool
    {
        $index = $this->findCard($Key);
        if ($index === null) {
            return false;
        }
        $this->navigateTo($index);
        return true;
    }

    /**
     * Zeigt eine Meldung mit bis zu zwei Schaltflächen. Leere Beschriftungen blenden die Schaltfläche aus.
     */
    public function ShowNotification(string $ID, string $Heading, string $Text, string $Button1, string $Button2, int $Timeout): bool
    {
        return $this->ShowNotificationEx($ID, json_encode([
            'heading' => $Heading,
            'text'    => $Text,
            'button1' => $Button1,
            'button2' => $Button2,
            'timeout' => $Timeout
        ]));
    }

    /**
     * Wie ShowNotification, mit zusätzlichen Angaben als JSON: headingColor, textColor, button1Color, button2Color (0xRRGGBB),
     * font (0 bis 5), icon und iconColor.
     */
    public function ShowNotificationEx(string $ID, string $Options): bool
    {
        $options = json_decode($Options, true);
        if (!is_array($options)) {
            return false;
        }
        $color = fn (string $key, int $default): int => NSPanelFormat::rgb565((int) ($options[$key] ?? $default));
        $text = fn (string $key): string => NSPanelFormat::text($this->resolveText((string) ($options[$key] ?? '')));
        $fields = [
            'entityUpdateDetail',
            NSPanelFormat::text($ID),
            $text('heading'),
            $color('headingColor', 0xFFFFFF),
            $text('button1'),
            $color('button1Color', 0xFFFFFF),
            $text('button2'),
            $color('button2Color', 0xFFFFFF),
            $text('text'),
            $color('textColor', 0xFFFFFF),
            max(0, (int) ($options['timeout'] ?? 0))
        ];
        if (isset($options['font']) || isset($options['icon'])) {
            $icon = (string) ($options['icon'] ?? '');
            array_push($fields, (int) ($options['font'] ?? 0), $icon === '' ? '' : $this->get_icon($icon), $color('iconColor', 0xFFFFFF));
        }
        $payload = implode('~', $fields);
        $this->WriteAttributeString('activePopup', json_encode(['popupTyp' => 'popupNotify', 'internalNameEntity' => $ID]));
        $this->WriteAttributeBoolean('activeScreensaver', false);
        $this->SetBuffer('VisibleVariables', '[]');
        $this->SetBuffer('LastPayload', $payload);
        $this->CustomSend('pageType~popupNotify');
        $this->CustomSend($payload);
        return $this->HasActiveParent();
    }

    /**
     * Zeigt einen Hinweis auf dem Bildschirmschoner. Zwei leere Texte entfernen ihn wieder.
     */
    public function ShowScreensaverNotification(string $Heading, string $Text): void
    {
        $this->SetBuffer('ScreensaverNotification', json_encode([$Heading, $Text]));
        if ($this->ReadAttributeBoolean('activeScreensaver')) {
            $this->sendScreensaverNotification();
        }
    }

    public function CloseNotification(): void
    {
        if (($this->activePopup()['popupTyp'] ?? '') === 'popupNotify') {
            $this->CustomSend('exitPopup');
        }
    }

    /**
     * Tonfolge des Summers in der Schreibweise des Tasmota-Befehls Buzzer, zum Beispiel "2,3,4".
     */
    public function Buzzer(string $Parameters): void
    {
        $this->sendCommand('Buzzer', $Parameters);
    }

    /**
     * Startet die Aktualisierung der Displaysoftware.
     */
    public function UpdateDisplay(): bool
    {
        $url = trim($this->ReadPropertyString('displayURL'));
        if ($url === '') {
            $model = $this->ReadPropertyString('model');
            $url = self::DISPLAY_URL . ($model === 'eu' ? '' : '-' . $model) . '-' . self::DISPLAY_RELEASE . '.tft';
        }
        $this->LogMessage($this->Translate('Display update started') . ': ' . $url, KL_NOTIFY);
        return $this->sendCommand('FlashNextion', $url);
    }

    public function UpdateTimers(): void
    {
        $timers = $this->timers();
        $finished = array_filter($timers, fn (array $timer) => $timer['end'] > 0 && $timer['end'] <= time());
        $this->storeTimers(array_diff_key($timers, $finished));
        foreach (array_keys($finished) as $name) {
            $target = $this->resolveName((string) $name);
            if ($target !== null) {
                $this->finishTimer((string) $name, $target['row']);
            }
        }
        if ($finished !== []) {
            $this->refreshView(false);
        }
    }

    /**
     * Dialog einer Karte, nur mit den Feldern des Kartentyps.
     */
    public function UICardForm(string $Type): string
    {
        $form = $this->loadForm();
        $dialog = $this->findElement($form['elements'], 'listCards')['form'] ?? [];
        foreach (self::CARD_FIELDS as $field => $types) {
            $this->updateElement($dialog, $field, ['visible' => in_array($Type, $types, true)]);
        }
        $this->applyDestinations($dialog);
        // Der Kartentyp kommt aus dem offenen Dialog, sonst gilt der beim Öffnen
        $card = $Type === 'cardGrid' || $Type === 'cardPower' ? $Type : 'cardEntities';
        $this->replaceListForm($dialog, 'cardEntitiesValues', "return json_decode(NSP_UIEntityForm(\$id, \$cardEntitiesValues['type'] ?? 'light', \$cardType ?? '" . $card . "'), true);");
        return json_encode($dialog);
    }

    public function UICardType(string $Type): void
    {
        foreach (self::CARD_FIELDS as $field => $types) {
            $this->UpdateFormField($field, 'visible', in_array($Type, $types, true));
        }
    }

    /**
     * Dialog einer Entität, nur mit den Feldern des Typs und der Karte.
     */
    public function UIEntityForm(string $Type, string $CardType): string
    {
        $form = $this->loadForm();
        $cards = $this->findElement($form['elements'], 'listCards')['form'] ?? [];
        $dialog = $this->findElement($cards, 'cardEntitiesValues')['form'] ?? [];
        foreach (self::ENTITY_FIELDS as $field => $types) {
            $this->updateElement($dialog, $field, ['visible' => in_array($Type, $types, true)]);
        }
        foreach (self::ENTITY_CARD_FIELDS as $field => $types) {
            $this->updateElement($dialog, $field, ['visible' => in_array($CardType, $types, true)]);
        }
        $this->applyDestinations($dialog);
        return json_encode($dialog);
    }

    public function UIEntityType(string $Type): void
    {
        foreach (self::ENTITY_FIELDS as $field => $types) {
            $this->UpdateFormField($field, 'visible', in_array($Type, $types, true));
        }
    }

    public function UIShowField(string $Field, bool $Visible): void
    {
        $this->UpdateFormField($Field, 'visible', $Visible);
    }

    public function UITestNotification(): void
    {
        $this->ShowNotification('test', $this->Translate('Test'), $this->Translate('This is a test notification.'), $this->Translate('No'), $this->Translate('Yes'), 30);
    }

    /**
     * Sucht Symbole zum eingegebenen Begriff und zeigt die Treffer neben dem Symbolfeld.
     */
    public function UISearchIcons(string $Field, string $Term): void
    {
        $term = strtolower(str_replace(' ', '-', trim($Term)));
        $names = $term === '' ? [] : array_filter(array_keys(self::ICONS), fn (string $name) => str_contains($name, $term));
        // Namen, die mit dem Begriff beginnen, zuerst
        usort($names, fn (string $a, string $b) => [!str_starts_with($a, $term), $a] <=> [!str_starts_with($b, $term), $b]);
        $names = array_slice($names, 0, 100);
        $options = [['caption' => $this->Translate($names === [] ? 'No matches' : 'Please select'), 'value' => '']];
        foreach ($names as $name) {
            $options[] = ['caption' => $name, 'value' => $name];
        }
        $this->UpdateFormField($Field . 'Choice', 'options', json_encode($options));
        $this->UpdateFormField($Field . 'Choice', 'value', '');
        $this->UpdateFormField($Field . 'Choice', 'visible', true);
    }

    public function UIApplyIcon(string $Field, string $Name): void
    {
        if ($Name !== '') {
            $this->UpdateFormField($Field, 'value', $Name);
        }
    }

    private function startUp(): void
    {
        $this->watchVariables();

        // Timer entfernter Entitäten verwerfen, laufende behalten
        $timers = array_filter($this->timers(), fn (string $name) => ($this->resolveName($name)['row']['type'] ?? '') === 'timer', ARRAY_FILTER_USE_KEY);
        $this->storeTimers($timers);

        if (!isset($this->cards()[$this->ReadAttributeInteger('activeCardEntitie')])) {
            $this->WriteAttributeInteger('activeCardEntitie', 0);
        }
        $this->SetBuffer('History', '[]');
        $this->SetBuffer('LastBrightness', '');
        $this->setDateTime();
        $this->sendTimeout();
        $this->refreshView(true);
    }

    private function receiveFilter(string $topic): string
    {
        $pattern = preg_quote(self::buildTopic($this->ReadPropertyString('fullTopic'), "\x01", $topic), '~');
        return '.*"Topic":"' . str_replace(preg_quote("\x01", '~'), '(tele|stat)', $pattern) . '/RESULT".*';
    }

    private function sendCommand(string $command, string $payload): bool
    {
        $topic = trim($this->ReadPropertyString('topic'));
        if ($topic === '') {
            return false;
        }
        return $this->publishMQTT(self::buildTopic($this->ReadPropertyString('fullTopic'), 'cmnd', $topic) . '/' . $command, $payload);
    }

    private function handleEvent(string $event): void
    {
        $parts = explode(',', $event, 5);
        // Codes der Alarm- und Entsperrkarte bleiben aus dem Debug heraus
        $isCode = preg_match('/^event,buttonPress2,[au]\./', $event) === 1;
        $this->SendDebug(__FUNCTION__, $isCode ? implode(',', array_slice($parts, 0, 4)) . ',***' : $event, 0);
        if ($parts[0] !== 'event') {
            return;
        }
        switch ($parts[1] ?? '') {
            case 'startup':
                $this->handleStartup((int) ($parts[2] ?? 0), trim($parts[3] ?? ''));
                break;
            case 'sleepReached':
                if ($this->ReadPropertyBoolean('screensaver')) {
                    $this->showScreensaver();
                }
                break;
            case 'renderCurrentPage':
                $this->sendContent();
                break;
            case 'pageOpenDetail':
                $this->entityUpdateDetail($parts[2] ?? '', $parts[3] ?? '');
                break;
            case 'buttonPress2':
                $name = $parts[2] ?? '';
                $action = $parts[3] ?? '';
                $value = $parts[4] ?? '';
                if ($action === 'bExit') {
                    $this->handleExit($name, $value);
                } elseif ($action === 'notifyAction') {
                    $this->handleNotification($name, $value);
                } elseif (!str_starts_with($name, 'screensaver')) {
                    $this->handleButton($name, $action, $value);
                }
                break;
        }
    }

    private function handleStartup(int $version, string $model): void
    {
        $this->WriteAttributeInteger('panelVersion', $version);
        $this->WriteAttributeString('panelModel', $model);
        $this->WriteAttributeString('activePopup', '');
        $this->SetBuffer('History', '[]');
        $this->SetBuffer('LastBrightness', '');

        $this->sendDateTime();
        $index = $this->findCard($this->ReadPropertyString('defaultCard')) ?? 0;
        $this->WriteAttributeInteger('activeCardEntitie', $index);
        if ($this->ReadPropertyBoolean('screensaver')) {
            $this->showScreensaver();
        } else {
            $this->showCard($index);
        }
        $this->sendTimeout();
        $this->sendBrightness(true);
        $this->checkDisplayVersion($version, $model);
    }

    /**
     * Passt die Displaysoftware nicht, wird je nach Einstellung gefragt oder einmalig aktualisiert.
     */
    private function checkDisplayVersion(int $version, string $model): void
    {
        $mode = $this->ReadPropertyString('updateMode');
        $wrongModel = $model !== '' && $model !== $this->ReadPropertyString('model');
        if ($version >= self::DISPLAY_VERSION && !$wrongModel) {
            $this->SetBuffer('UpdateAttempted', '');
            return;
        }
        $this->LogMessage(sprintf(
            $this->Translate('Display version %1$d (%2$s) does not match, required is version %3$d (%4$s)'),
            $version,
            $model,
            self::DISPLAY_VERSION,
            $this->ReadPropertyString('model')
        ), KL_WARNING);
        // Vor Version 16 kennt das Display keine Meldungen, nach einem Versuch wird nicht erneut gestartet
        if ($mode === 'manual' || $version < 16 || $this->GetBuffer('UpdateAttempted') !== '') {
            return;
        }
        $this->SetBuffer('UpdateAttempted', '1');
        if ($mode === 'auto' && !$wrongModel) {
            $this->UpdateDisplay();
            return;
        }
        $this->ShowNotification(
            self::UPDATE_POPUP,
            $this->Translate('Display update available'),
            sprintf($this->Translate('Installed version: %1$d, required version: %2$d. Update now?'), $version, self::DISPLAY_VERSION),
            $this->Translate('No'),
            $this->Translate('Yes'),
            0
        );
    }

    private function handleExit(string $name, string $value): void
    {
        if (str_starts_with($name, 'screensaver')) {
            if ($value === '1' && $this->ReadPropertyBoolean('doubleTapToUnlock')) {
                return;
            }
            $default = $this->findCard($this->ReadPropertyString('defaultCard'));
            $this->SetBuffer('History', '[]');
            $this->showCard($default ?? $this->ReadAttributeInteger('activeCardEntitie'));
            return;
        }
        $this->showCard($this->ReadAttributeInteger('activeCardEntitie'));
    }

    private function handleNotification(string $id, string $answer): void
    {
        $confirmed = $answer === 'yes';
        $this->showCard($this->ReadAttributeInteger('activeCardEntitie'));
        if ($id === self::UPDATE_POPUP) {
            if ($confirmed) {
                $this->UpdateDisplay();
            }
            return;
        }
        $script = $this->ReadPropertyInteger('notificationScript');
        if ($script > 0) {
            $this->runScript($script, ['ID' => $id, 'BUTTON' => $confirmed ? 2 : 1]);
        }
    }

    private function handleHardwareButton(int $button): void
    {
        switch ($this->ReadPropertyString('button' . $button . 'Function')) {
            case 'prev':
                $this->navigateRelative(-1);
                break;
            case 'next':
                $this->navigateRelative(1);
                break;
            case 'home':
                $this->navigateTo($this->findCard($this->ReadPropertyString('defaultCard')) ?? 0);
                break;
            case 'toggle':
                $variable = $this->ReadPropertyInteger('button' . $button . 'Variable');
                if (NSPanelVariable::exists($variable)) {
                    $this->toggleVariable($variable);
                }
                break;
        }
    }

    /**
     * Karten mit allen Feldern, fehlende Angaben älterer Konfigurationen sind ergänzt.
     *
     * @return array<int,array<string,mixed>>
     */
    private function cards(): array
    {
        $cards = [];
        foreach ($this->readList('listCards') as $card) {
            $card += [
                'heading'    => '', 'cardType' => 'cardEntities', 'navigation' => '', 'key' => '', 'hidden' => false,
                'pin'        => '', 'unlockDestination' => '', 'qrCode' => ''
            ];
            foreach (['navItems', 'cardEntitiesValues', 'cardThermoValues', 'cardMediaValues', 'cardAlarmValues'] as $list) {
                $rows = $card[$list] ?? [];
                // Der Dialog kann verschachtelte Listen als Text ablegen
                $rows = is_string($rows) ? json_decode($rows, true) : $rows;
                $card[$list] = is_array($rows) ? array_values($rows) : [];
            }
            foreach ($card['navItems'] as $index => $item) {
                $card['navItems'][$index] = $item + ['side' => 'left', 'destination' => ''];
            }
            $cards[] = $card;
        }
        return $cards;
    }

    private function readList(string $property): array
    {
        $rows = json_decode($this->ReadPropertyString($property), true);
        return is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
    }

    /**
     * Texteinstellung einer Zeile. "-" war früher die Vorgabe für "nicht gesetzt".
     */
    private function setting(array $row, string $key): string
    {
        $value = trim((string) ($row[$key] ?? ''));
        return $value === '-' ? '' : $value;
    }

    private function activeCard(): array
    {
        return $this->cards()[$this->ReadAttributeInteger('activeCardEntitie')] ?? [];
    }

    private function findCard(string $key): ?int
    {
        $key = trim($key);
        if ($key === '') {
            return null;
        }
        $cards = $this->cards();
        foreach (['key', 'heading'] as $field) {
            foreach ($cards as $index => $card) {
                if (trim((string) $card[$field]) === $key) {
                    return $index;
                }
            }
        }
        return null;
    }

    /**
     * Name einer Entität am Display auflösen: Art, Karte und Zeile, zum Beispiel "e.0.3". Reine Zahlen sind Variablen der aktiven Karte.
     *
     * @return array{kind:string,card:int,index:int,name:string,row:array}|null
     */
    private function resolveName(string $name): ?array
    {
        $cards = $this->cards();
        if (ctype_digit($name)) {
            $card = $this->ReadAttributeInteger('activeCardEntitie');
            foreach (['e' => 'cardEntitiesValues', 'm' => 'cardMediaValues', 't' => 'cardThermoValues'] as $kind => $list) {
                foreach ($cards[$card][$list] ?? [] as $index => $row) {
                    if ((int) ($row['internalNameEntity'] ?? 0) === (int) $name) {
                        return ['kind' => $kind, 'card' => $card, 'index' => $index, 'name' => $kind . '.' . $card . '.' . $index, 'row' => $row];
                    }
                }
            }
            return null;
        }
        if (preg_match('/^([emtaunsi])\.(\d+)\.(\d+)$/', $name, $match) !== 1) {
            return null;
        }
        [$kind, $card, $index] = [$match[1], (int) $match[2], (int) $match[3]];
        $row = match ($kind) {
            's'     => $this->readList('screensaverEntities')[$index] ?? null,
            'i'     => $this->readList('statusIcons')[$index] ?? null,
            'e'     => $cards[$card]['cardEntitiesValues'][$index] ?? null,
            'n'     => $cards[$card]['navItems'][$index] ?? null,
            'm'     => $cards[$card]['cardMediaValues'][0] ?? null,
            't'     => $cards[$card]['cardThermoValues'][0] ?? null,
            'a'     => $cards[$card]['cardAlarmValues'][0] ?? null,
            default => ($cards[$card]['cardType'] ?? '') === 'cardUnlock' ? [] : null
        };
        return $row === null ? null : ['kind' => $kind, 'card' => $card, 'index' => $index, 'name' => $name, 'row' => $row];
    }

    private function navigateTo(int $index): void
    {
        $history = json_decode($this->GetBuffer('History'), true);
        $history = is_array($history) ? $history : [];
        $active = $this->ReadAttributeInteger('activeCardEntitie');
        if ($active !== $index) {
            $history[] = $active;
            $this->SetBuffer('History', json_encode(array_slice($history, -20)));
        }
        $this->showCard($index);
    }

    private function navigateUp(): void
    {
        $history = json_decode($this->GetBuffer('History'), true);
        $previous = is_array($history) ? array_pop($history) : null;
        $this->SetBuffer('History', json_encode($history ?? []));
        $this->showCard($previous ?? $this->findCard($this->ReadPropertyString('defaultCard')) ?? 0);
    }

    /**
     * Vor- und Zurückblättern in der Reihenfolge der Liste, versteckte Karten werden übersprungen.
     */
    private function navigateRelative(int $direction): void
    {
        $cards = $this->cards();
        $count = count($cards);
        $index = $this->ReadAttributeInteger('activeCardEntitie');
        for ($step = 0; $step < $count; $step++) {
            $index = ($index + $direction + $count) % $count;
            if (!$cards[$index]['hidden']) {
                $this->SetBuffer('History', '[]');
                $this->showCard($index);
                return;
            }
        }
    }

    private function openDestination(string $key): void
    {
        if (!$this->OpenCard($key)) {
            $this->LogMessage(sprintf($this->Translate('Card "%s" does not exist'), $key), KL_WARNING);
        }
    }

    private function showCard(int $index): void
    {
        $cards = $this->cards();
        if (!isset($cards[$index])) {
            $this->SendDebug(__FUNCTION__, 'Karte ' . $index . ' ist nicht vorhanden', 0);
            return;
        }
        $this->WriteAttributeInteger('activeCardEntitie', $index);
        $this->WriteAttributeBoolean('activeScreensaver', false);
        $this->WriteAttributeString('activePopup', '');
        $this->SetBuffer('VisibleVariables', json_encode($this->cardVariables($cards[$index])));
        $this->CustomSend('pageType~' . $this->cardPageType($cards[$index]));
        $this->sendContent();
    }

    private function showScreensaver(): void
    {
        $this->WriteAttributeBoolean('activeScreensaver', true);
        $this->WriteAttributeString('activePopup', '');
        $rows = array_merge($this->readList('screensaverEntities'), $this->readList('statusIcons'));
        $this->SetBuffer('VisibleVariables', json_encode($this->collectVariables($rows)));
        $this->CustomSend('pageType~' . $this->ReadPropertyString('screensaverType'));
        $this->sendContent();
    }

    /**
     * Inhalt der sichtbaren Ansicht senden, ohne die Seite neu aufzubauen.
     */
    private function sendContent(): void
    {
        $this->SetBuffer('LastPayload', '');
        $this->refreshView(false);
        if ($this->ReadAttributeBoolean('activeScreensaver')) {
            $this->sendScreensaverNotification();
        }
    }

    /**
     * Sichtbare Ansicht aktualisieren. Gesendet wird nur bei geändertem Inhalt, das Display flackert sonst.
     */
    private function refreshView(bool $rebuild): void
    {
        if ($rebuild) {
            if ($this->ReadAttributeBoolean('activeScreensaver')) {
                $this->showScreensaver();
            } elseif ($this->activePopup() === []) {
                $this->showCard($this->ReadAttributeInteger('activeCardEntitie'));
            }
            return;
        }
        $popup = $this->activePopup();
        if ($this->ReadAttributeBoolean('activeScreensaver')) {
            $payload = $this->renderScreensaver();
        } elseif (($popup['popupTyp'] ?? '') === 'popupNotify') {
            return;
        } elseif ($popup !== []) {
            $payload = $this->renderPopup($popup['popupTyp'], $popup['internalNameEntity']) ?? '';
        } else {
            if ($this->isChart($this->activeCard()) && $this->GetBuffer('LastPayload') !== '') {
                // Das Display würde das neue Diagramm über das alte zeichnen, siehe refreshChart()
                return;
            }
            $index = $this->ReadAttributeInteger('activeCardEntitie');
            $payload = isset($this->cards()[$index]) ? $this->renderCard($index) : '';
        }
        if ($payload === '' || $payload === $this->GetBuffer('LastPayload')) {
            return;
        }
        $this->SetBuffer('LastPayload', $payload);
        foreach (explode("\x00", $payload) as $command) {
            $this->CustomSend($command);
        }
    }

    /**
     * Sichtbares Diagramm neu zeichnen, wenn neue Werte vorliegen. Dafür muss die Seite neu aufgebaut werden, was am Display
     * die Zeit bis zum Bildschirmschoner neu startet. Mit Bildschirmschoner zeichnet deshalb erst das nächste Öffnen neu.
     */
    private function refreshChart(): void
    {
        $sleeps = $this->ReadPropertyBoolean('screensaver') && $this->ReadPropertyInteger('screensaverTimeout') > 0;
        if ($sleeps || $this->ReadAttributeBoolean('activeScreensaver') || $this->activePopup() !== [] || !$this->isChart($this->activeCard())) {
            return;
        }
        $index = $this->ReadAttributeInteger('activeCardEntitie');
        if ($this->renderCard($index) !== $this->GetBuffer('LastPayload')) {
            $this->showCard($index);
        }
    }

    /**
     * Befehle des Bildschirmschoners, getrennt durch ein Nullzeichen.
     */
    private function renderScreensaver(): string
    {
        $commands = [$this->ReadPropertyString('screensaverType') === 'screensaver' ? $this->renderScreensaverColors() : '', $this->renderWeather()];
        if ($this->readList('statusIcons') !== []) {
            $commands[] = $this->renderStatusIcons();
        }
        return implode("\x00", array_filter($commands));
    }

    private function sendScreensaverNotification(): void
    {
        $notification = json_decode($this->GetBuffer('ScreensaverNotification'), true);
        if (is_array($notification)) {
            $this->CustomSend('notify~' . NSPanelFormat::text($notification[0]) . '~' . NSPanelFormat::text($notification[1]));
        }
    }

    /**
     * @return array{popupTyp?:string,internalNameEntity?:string}
     */
    private function activePopup(): array
    {
        $popup = json_decode($this->ReadAttributeString('activePopup'), true);
        return is_array($popup) && isset($popup['popupTyp'], $popup['internalNameEntity']) ? $popup : [];
    }

    private function sendTimeout(): void
    {
        $this->CustomSend('timeout~' . ($this->ReadPropertyBoolean('screensaver') ? max(0, $this->ReadPropertyInteger('screensaverTimeout')) : 0));
    }

    private function sendDateTime(): void
    {
        $additional = NSPanelFormat::text($this->resolveText($this->ReadPropertyString('timeAdditional')));
        $date = trim($this->formatDate($this->ReadPropertyString('dateFormat')) . ' ' . $this->resolveText($this->ReadPropertyString('dateAdditional')));
        $this->CustomSend('time~' . date($this->ReadPropertyString('timeFormat')) . ($additional === '' ? '' : '~' . $additional));
        $this->CustomSend('date~' . NSPanelFormat::text($date));
    }

    /**
     * Wie date(), Wochentage und Monate in der Sprache des Systems.
     */
    private function formatDate(string $format, ?int $time = null): string
    {
        $time ??= time();
        $result = '';
        for ($position = 0; $position < strlen($format); $position++) {
            $char = $format[$position];
            if ($char === '\\' && $position + 1 < strlen($format)) {
                $result .= $format[++$position];
                continue;
            }
            // Umlaute im Format bleiben erhalten, date() ändert nur ASCII-Buchstaben
            $result .= in_array($char, ['D', 'l', 'M', 'F'], true) ? $this->Translate(date($char, $time)) : date($char, $time);
        }
        return $result;
    }

    private function sendBrightness(bool $force): void
    {
        [$sleep, $active] = $this->currentBrightness();
        // Gleiche Werte wertet das Display nicht aus
        if ($sleep === $active) {
            $sleep = max(0, $sleep - 1);
        }
        $command = implode('~', ['dimmode', $sleep, $active, $this->ReadPropertyInteger('backgroundColor'), '', $this->ReadPropertyBoolean('experimentalSliders') ? 1 : 0]);
        if ($force || $command !== $this->GetBuffer('LastBrightness')) {
            $this->SetBuffer('LastBrightness', $command);
            $this->CustomSend($command);
        }
    }

    /**
     * @return array{0:int,1:int} Helligkeit im Bildschirmschoner und bei Bedienung
     */
    private function currentBrightness(): array
    {
        $sleep = $this->ReadPropertyInteger('standbyBrightness');
        $active = $this->ReadPropertyInteger('activeBrightness');

        // Einträge nach Uhrzeit, der letzte gestrige Eintrag gilt bis zum ersten heutigen
        $now = time();
        $entries = [];
        foreach ($this->readList('brightnessSchedule') as $row) {
            $start = $this->scheduleTime($row);
            if ($start !== null) {
                $entries[] = [$start > $now ? $start - 86400 : $start, $row];
            }
        }
        usort($entries, fn (array $a, array $b) => $a[0] <=> $b[0]);
        foreach ($entries as [, $row]) {
            $sleep = (int) ($row['sleep'] ?? -1) >= 0 ? (int) $row['sleep'] : $sleep;
            $active = (int) ($row['active'] ?? -1) >= 0 ? (int) $row['active'] : $active;
        }

        $variable = $this->ReadPropertyInteger('standbyBrightnessVariable');
        $sleep = NSPanelVariable::exists($variable) ? NSPanelVariable::percent($variable) : $sleep;
        $variable = $this->ReadPropertyInteger('activeBrightnessVariable');
        $active = NSPanelVariable::exists($variable) ? NSPanelVariable::percent($variable) : $active;

        $variable = $this->ReadPropertyInteger('sleepTrackingVariable');
        if (NSPanelVariable::exists($variable) && !NSPanelVariable::isActive($variable)) {
            $sleep = 0;
        }
        $variable = $this->ReadPropertyInteger('sleepOverrideVariable');
        if (NSPanelVariable::exists($variable) && NSPanelVariable::isActive($variable)) {
            $sleep = $this->ReadPropertyInteger('sleepOverrideBrightness');
        }
        return [max(0, min(100, $sleep)), max(0, min(100, $active))];
    }

    private function scheduleTime(array $row): ?int
    {
        $offset = (int) ($row['offset'] ?? 0) * 60;
        $start = (string) ($row['start'] ?? 'time');
        if ($start === 'sunrise' || $start === 'sunset') {
            $location = IPS_GetInstanceListByModuleID(self::LOCATION_CONTROL)[0] ?? 0;
            $variable = $location > 0 ? @IPS_GetObjectIDByIdent(ucfirst($start), $location) : false;
            if ($variable === false || !NSPanelVariable::exists($variable)) {
                return null;
            }
            // Der Wert kann schon zum nächsten Tag gehören, maßgeblich ist die Uhrzeit
            return strtotime(date('H:i:s', GetValueInteger($variable))) + $offset;
        }
        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim((string) ($row['time'] ?? '')), $match) !== 1) {
            return null;
        }
        return mktime((int) $match[1], (int) $match[2], 0) + $offset;
    }

    /**
     * Platzhalter {{12345}} durch den formatierten Wert der Variable ersetzen.
     */
    private function resolveText(string $text): string
    {
        return preg_replace_callback(
            '/\{\{\s*(\d{5})\s*\}\}/',
            fn (array $match) => NSPanelVariable::exists((int) $match[1]) ? NSPanelVariable::formatted((int) $match[1]) : '',
            $text
        ) ?? $text;
    }

    /**
     * Alle Variablen der Konfiguration beobachten und als Referenz eintragen.
     */
    private function watchVariables(): void
    {
        $variables = $this->collectVariables(array_merge($this->cards(), $this->readList('screensaverEntities'), $this->readList('statusIcons')));
        foreach (self::BRIGHTNESS_VARIABLES as $property) {
            $variables[] = $this->ReadPropertyInteger($property);
        }
        $variables = array_values(array_unique(array_filter($variables, fn (int $id) => NSPanelVariable::exists($id))));

        foreach ($this->GetMessageList() as $senderID => $messages) {
            if ($senderID !== 0 && in_array(VM_UPDATE, $messages, true) && !in_array($senderID, $variables, true)) {
                $this->UnregisterMessage($senderID, VM_UPDATE);
            }
        }
        foreach ($variables as $variable) {
            $this->RegisterMessage($variable, VM_UPDATE);
        }

        $references = $variables;
        foreach (['button1Variable', 'button2Variable', 'notificationScript'] as $property) {
            $references[] = $this->ReadPropertyInteger($property);
        }
        foreach ($this->cards() as $card) {
            $references[] = $this->isChart($card) ? (int) ($card['chartVariable'] ?? 0) : 0;
            foreach (array_merge($card['cardEntitiesValues'], $card['cardAlarmValues']) as $row) {
                $references[] = (int) ($row['scriptID'] ?? 0);
            }
        }
        foreach ($this->GetReferenceList() as $reference) {
            $this->UnregisterReference($reference);
        }
        foreach (array_unique($references) as $reference) {
            if ($reference >= 10000 && IPS_ObjectExists($reference)) {
                $this->RegisterReference($reference);
            }
        }
    }

    /**
     * @return array<int,int>
     */
    private function cardVariables(array $card): array
    {
        return $this->collectVariables([$card]);
    }

    /**
     * Variablen aus Listenzeilen, auch aus verschachtelten Listen und Platzhaltern in Texten.
     *
     * @return array<int,int>
     */
    private function collectVariables(array $rows): array
    {
        $variables = [];
        array_walk_recursive($rows, function (mixed $value, int|string $key) use (&$variables): void
        {
            if (in_array($key, self::VARIABLE_FIELDS, true) && is_numeric($value)) {
                $variables[] = (int) $value;
            } elseif (is_string($value) && preg_match_all('/\{\{\s*(\d{5})\s*\}\}/', $value, $matches) > 0) {
                array_push($variables, ...array_map('intval', $matches[1]));
            }
        });
        return array_values(array_unique($variables));
    }

    private function loadForm(): array
    {
        return json_decode((string) file_get_contents(__DIR__ . '/form.json'), true);
    }

    /**
     * Karten als Auswahl. Eingetragene Ziele ohne passende Karte bleiben sichtbar, damit sie nicht verloren gehen.
     *
     * @return array<int,array{caption:string,value:string}>
     */
    private function destinationOptions(): array
    {
        $cards = $this->cards();
        $options = [];
        foreach ($cards as $card) {
            $value = trim((string) $card['key']) !== '' ? trim((string) $card['key']) : trim((string) $card['heading']);
            if ($value !== '' && !isset($options[$value])) {
                $options[$value] = trim((string) $card['heading']) !== '' ? (string) $card['heading'] : $value;
            }
        }
        $used = [$this->ReadPropertyString('defaultCard')];
        array_walk_recursive($cards, function (mixed $value, int|string $key) use (&$used): void
        {
            if (in_array($key, self::DESTINATION_FIELDS, true)) {
                $used[] = (string) $value;
            }
        });
        foreach ($used as $value) {
            if ($value !== '' && !isset($options[$value])) {
                $index = $this->findCard($value);
                $options[$value] = $index !== null ? (string) $cards[$index]['heading'] : $value . ' (' . $this->Translate('not found') . ')';
            }
        }
        return array_map(fn (int|string $value, string $caption) => ['caption' => $caption, 'value' => (string) $value], array_keys($options), $options);
    }

    /**
     * Vorhandene Karten in alle Zielauswahlen eintragen, auch in Spalten und Dialogen von Listen.
     */
    private function applyDestinations(array &$elements): void
    {
        $options = $this->destinationOptions();
        $apply = function (array &$items) use (&$apply, $options): void
        {
            foreach ($items as &$item) {
                $isDestination = in_array($item['name'] ?? '', self::DESTINATION_FIELDS, true);
                if ($isDestination && ($item['type'] ?? '') === 'Select') {
                    $item['options'] = array_merge($item['options'], $options);
                } elseif ($isDestination && ($item['edit']['type'] ?? '') === 'Select') {
                    $item['edit']['options'] = array_merge($item['edit']['options'], $options);
                }
                foreach (['items', 'columns', 'form'] as $key) {
                    if (is_array($item[$key] ?? null)) {
                        $apply($item[$key]);
                    }
                }
            }
        };
        $apply($elements);
    }

    private function findElement(array $elements, string $name): ?array
    {
        foreach ($elements as $element) {
            if (($element['name'] ?? '') === $name) {
                return $element;
            }
            $found = $this->findElement($element['items'] ?? [], $name);
            if ($found !== null) {
                return $found;
            }
        }
        return null;
    }

    private function updateElement(array &$elements, string $name, array $values): void
    {
        foreach ($elements as &$element) {
            if (($element['name'] ?? '') === $name) {
                $element = array_merge($element, $values);
            } elseif (isset($element['items'])) {
                $this->updateElement($element['items'], $name, $values);
            }
        }
    }

    /**
     * Der Dialog einer Liste wird erst beim Öffnen passend zur Zeile erzeugt.
     */
    private function replaceListForm(array &$elements, string $name, string $code): void
    {
        $this->updateElement($elements, $name, ['form' => $code]);
    }
}
