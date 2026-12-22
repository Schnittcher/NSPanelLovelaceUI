# Backend
Steuert ein NSPanel mit der Oberfläche NSPanel Lovelace UI. Die Instanz wird über den [Konfigurator](../Konfigurator/README.md) oder von Hand angelegt und braucht einen MQTT-Server. Sie legt keine Variablen an, sondern zeigt und schaltet vorhandene Variablen.

## Inhaltsverzeichnis
- [Backend](#backend)
  - [Inhaltsverzeichnis](#inhaltsverzeichnis)
  - [1. Konfiguration](#1-konfiguration)
    - [1.1 Karten](#11-karten)
    - [1.2 Entitäten](#12-entitäten)
    - [1.3 Bildschirmschoner](#13-bildschirmschoner)
    - [1.4 Helligkeit](#14-helligkeit)
    - [1.5 Tasten, Meldungen und Displayaktualisierung](#15-tasten-meldungen-und-displayaktualisierung)
  - [2. Funktionen](#2-funktionen)
  - [3. Spenden](#3-spenden)
  - [4. Lizenz](#4-lizenz)

## 1. Konfiguration

Feld | Beschreibung
------------ | ----------------
MQTT-Topic | Topic des Panels in Tasmota, Standard `nspanel`
Full Topic | Aufbau der Topics wie in Tasmota, Standard `%prefix%/%topic%`
Modell | EU, US hochkant oder US quer
Temperatureinheit | Einheit auf der Klimakarte

Wertebereich, Einheit und Auswahlwerte kommen aus der Darstellung oder dem Profil der Variable. Geschaltet werden nur Variablen mit einer Aktion.

Symbole werden als [MDI-Name](https://docs.nspanel.pky.eu/icon-cheatsheet.html) eingetragen, zum Beispiel `lightbulb`. Für die Suche einen englischen Begriff wie `light` in das Symbolfeld eintragen, "Suchen" drücken und einen Treffer auswählen. Mit `text:` davor erscheint statt eines Symbols der Text selbst.

In Überschriften, Namen und festen Texten wird `{{12345}}` durch den Wert der Variable mit dieser ID ersetzt.

### 1.1 Karten

Feld | Beschreibung
------------ | ----------------
Überschrift | Titel der Karte
Kartentyp | siehe unten
Schlüssel | Name, über den andere Karten und Skripte die Karte öffnen
Versteckt | Die Karte fehlt beim Blättern und ist nur über ein Ziel erreichbar. Links steht ein Pfeil nach oben.
Pfeile | Welche Pfeile zum Blättern angezeigt werden
Eigene Navigationstasten | Ersetzen die Pfeile links oder rechts und öffnen eine bestimmte Karte
Ziele | Karten werden aus einer Liste gewählt. Neue Karten stehen nach dem Übernehmen zur Auswahl.
Standardkarte | Karte nach dem Start und nach dem Bildschirmschoner. Leer bleibt die letzte Karte aktiv.

Kartentyp | Inhalt
------------ | ----------------
Entitäten | Liste, auf dem EU-Modell mit 4 Zeilen
Kacheln | 6 Kacheln, ab 7 Einträgen 8 Kacheln
Klima | Ist- und Solltemperatur und bis zu 8 Betriebsarten. Voreinstellung, Schwenken und Lüftermodus stehen in der Detailansicht.
Medien | Titel, Interpret, Lautstärke, Wiedergabe, Zufallswiedergabe, Quelle. Die Entitäten erscheinen als Tasten darunter.
Alarm | Der erste Auswahlwert der Statusvariable gilt als "unscharf", die übrigen werden zu Tasten. Ein Code ist optional. Mit einem Skript wird statt der Variable das Skript ausgeführt (`$_IPS['VARIABLE']`, `$_IPS['VALUE']`, `$_IPS['MODE']`).
Entsperren mit Code | Öffnet nach richtigem Code die Zielkarte
QR-Code | QR-Code mit bis zu zwei Entitäten, für WLAN zum Beispiel `WIFI:S:Name;T:WPA;P:Passwort;;`
Energiefluss | Erster Eintrag unter dem Haus, zweiter darüber, danach sechs Einträge außen herum. "Fluss" von -120 bis 120 bestimmt Richtung und Geschwindigkeit.
Balkendiagramm | Verlauf einer Variable, je nach Zeitraum in Abschnitten von 15 Minuten bis zu einem Monat. Bei Zählern zeigt jeder Balken den Verbrauch. Werte unter null erscheinen als null, dafür eignet sich das Liniendiagramm.
Liniendiagramm | Verlauf der Mittelwerte als Linie, auch mit negativen Werten

Für Diagramme muss die Variable im Archiv aufgezeichnet werden, das Modul schaltet die Aufzeichnung nicht selbst ein. Große oder sehr kleine Werte werden umgerechnet, der Faktor steht dann an der Achse: Bei "W x100" bedeutet 15 also 1500 W. Unter null zeigt die Achse keine Zahlen. Ein Diagramm wird beim Öffnen der Karte neu gezeichnet, ohne Bildschirmschoner zusätzlich alle 5 Minuten. Zu lange Überschriften werden gekürzt.

### 1.2 Entitäten

Typ | Beschreibung
------------ | ----------------
Licht | Schalten, dazu Helligkeit, Farbtemperatur, Farbe und Effekt in der Detailansicht
Schalter | Ein und Aus
Rollladen | Position, optional eigene Variablen für Fahrbefehl und Lamellen
Lüfter | Ein und Aus, Geschwindigkeit und Lüftermodus
Taste | Wechselt den Wert der Variable
Zahl | Regler im Wertebereich der Variable
Auswahl | Liste der Auswahlwerte der Variable
Text | Formatierter Wert einer Variable oder fester Text
Timer | Countdown bis 99:59 Minuten. Am Ende wird die Variable eingeschaltet oder das Skript ausgeführt (`$_IPS['PANEL']`, `$_IPS['ENTITY']`).
Karte öffnen | Öffnet die gewählte Karte
Skript ausführen | Startet ein Skript (`$_IPS['PANEL']`, `$_IPS['ENTITY']`)
Leerer Platz | Lässt den Platz frei

Unter "Darstellung" lassen sich Symbol und Farbe je Entität festlegen, auch getrennt für den aktiven Zustand. Ohne Angabe (oder mit Schwarz) wählt das Modul sie passend zum Wert. "Ausblenden" entfernt den Eintrag, solange die gewählte Variable aktiv ist.

### 1.3 Bildschirmschoner

Feld | Beschreibung
------------ | ----------------
Layout | Standard oder zwei Alternativen. Alternative 3 gibt es nicht für US quer.
Wartezeit | Sekunden ohne Bedienung bis zum Bildschirmschoner
Zeitformat, Datumsformat | Wie bei der PHP-Funktion `date`. Wochentage und Monate erscheinen in der Systemsprache.
Werte auf dem Bildschirmschoner | Der erste Eintrag ist der Hauptwert, danach folgen vier Werte. Ab dem sechsten Eintrag wechselt das Display in eine alternative Anordnung. "Symbol aus Variable" versteht MDI-Namen und die Wetterlagen von Home Assistant, zum Beispiel `sunny` oder `rainy`.
Statussymbole | Je ein Symbol links und rechts oben
Farben | Farben einzelner Elemente, nur im Layout Standard

### 1.4 Helligkeit

Feld | Beschreibung
------------ | ----------------
Zeitplan | Werte ab einer Uhrzeit oder ab Sonnenauf- und Sonnenuntergang mit Versatz. -1 lässt den Wert unverändert.
Helligkeit aus Variable | Hat Vorrang vor Zeitplan und Festwert
Anwesenheit | Ist die Variable nicht aktiv, ist das Display im Bildschirmschoner aus
Übersteuern, solange aktiv | Setzt die Helligkeit im Bildschirmschoner auf den eingestellten Wert, mit höchstem Vorrang

### 1.5 Tasten, Meldungen und Displayaktualisierung

Feld | Beschreibung
------------ | ----------------
Linke und rechte Taste | Blättern, Standardkarte oder Variable schalten. Dafür in Tasmota `SetOption73 1` setzen, die Tasten schalten dann nicht mehr die Relais.
Skript für Antworten auf Meldungen | Wird bei einem Tastendruck ausgeführt: `$_IPS['ID']` ist die ID der Meldung, `$_IPS['BUTTON']` 1 oder 2
Displayaktualisierung | Passt die Displayversion nicht, fragt das Modul am Display, aktualisiert automatisch oder schreibt nur eine Meldung ins Log. Passt das Modell nicht, fragt es auch bei "Automatisch".
Eigene Adresse der Displaydatei | Muss mit `http` beginnen. Leer wird die Datei des Projekts NSPanel Lovelace UI geladen.

Unten im Formular lassen sich unter "Test" eine Karte und eine Testmeldung auf dem Panel anzeigen. Eine Antwort auf die Testmeldung ruft auch das Skript für Meldungen auf, mit der ID `test`.

## 2. Funktionen

`bool NSP_OpenCard(integer $InstanzID, string $Key);`
Öffnet die Karte mit diesem Schlüssel oder dieser Überschrift. Liefert `false`, wenn es sie nicht gibt.

`bool NSP_ShowNotification(integer $InstanzID, string $ID, string $Heading, string $Text, string $Button1, string $Button2, integer $Timeout);`
Zeigt eine Meldung im Vollbild. Leere Tastentexte blenden die Taste aus, `$Timeout` 0 lässt die Meldung stehen.

`bool NSP_ShowNotificationEx(integer $InstanzID, string $ID, string $Options);`
Wie oben, mit JSON: `heading`, `text`, `button1`, `button2`, `timeout`, `headingColor`, `textColor`, `button1Color`, `button2Color`, `font` (0 bis 5), `icon`, `iconColor`. Farben sind Ganzzahlen, zum Beispiel `0xFF0000`.

`void NSP_ShowScreensaverNotification(integer $InstanzID, string $Heading, string $Text);`
Zeigt einen Hinweis auf dem Bildschirmschoner. Zwei leere Texte entfernen ihn.

`void NSP_CloseNotification(integer $InstanzID);`
Schließt die angezeigte Meldung.

`void NSP_Buzzer(integer $InstanzID, string $Parameters);`
Löst den Summer aus, Parameter wie beim Tasmota-Befehl `Buzzer`, zum Beispiel `2,3,4`.

`bool NSP_UpdateDisplay(integer $InstanzID);`
Startet die Aktualisierung der Displaysoftware.

`void NSP_weatherUpdate(integer $InstanzID, array $Values);`
Wetterwerte für den Bildschirmschoner: Symbol und Temperatur für heute, danach je Tag Name, Symbol und Temperatur. Wirkt nur bei leerer Liste "Werte auf dem Bildschirmschoner" und eingeschalteter Option.

`void NSP_entityUpd(integer $InstanzID, integer $page);`
Zeigt die Karte an dieser Position der Liste, die erste ist 0.

`void NSP_entityUpdateDetail(integer $InstanzID, string $popupTyp, string $internalNameEntity);`
Öffnet eine Detailansicht der aktiven Karte, zum Beispiel `popupLight` mit der ID der Variable.

`void NSP_setDateTime(integer $InstanzID);`
Sendet Uhrzeit und Datum. Läuft jede Minute von selbst.

`void NSP_CustomSend(integer $InstanzID, string $payload);`
Sendet einen eigenen Befehl an das Display.

## 3. Spenden
Dieses Modul ist für die nicht kommerzielle Nutzung kostenlos, Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

[![PayPal](https://img.shields.io/badge/PayPal-Spenden-00457C?logo=paypal&logoColor=white&style=for-the-badge)](https://www.paypal.com/donate?hosted_button_id=EK4JRP87XLSHW) [![Amazon Wunschzettel](https://img.shields.io/badge/Amazon-Wunschzettel-FF9900?logo=amazon&logoColor=white&style=for-the-badge)](https://www.amazon.de/hz/wishlist/ls/3JVWED9SZMDPK?ref_=wl_share)

## 4. Lizenz

[CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)
