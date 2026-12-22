[![Version](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
![Version](https://img.shields.io/badge/Symcon%20Version-8.1%20%3E-blue.svg)
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg)](https://creativecommons.org/licenses/by-nc-sa/4.0/)
[![Check Style](https://github.com/Schnittcher/NSPanelLovelaceUI/actions/workflows/style.yml/badge.svg)](https://github.com/Schnittcher/NSPanelLovelaceUI/actions/workflows/style.yml)

# NSPanel Lovelace UI
Bindet das Sonoff NSPanel mit Tasmota und der Oberfläche [NSPanel Lovelace UI](https://docs.nspanel.pky.eu/) an Symcon an. Karten, Bildschirmschoner und Meldungen werden in Symcon eingerichtet.

## Inhaltsverzeichnis
- [NSPanel Lovelace UI](#nspanel-lovelace-ui)
  - [Inhaltsverzeichnis](#inhaltsverzeichnis)
  - [Screenshots](#screenshots)
  - [1. Voraussetzungen](#1-voraussetzungen)
  - [2. Funktionsumfang](#2-funktionsumfang)
  - [3. Enthaltene Module](#3-enthaltene-module)
  - [4. Installation](#4-installation)
  - [5. Konfiguration in Symcon](#5-konfiguration-in-symcon)
  - [6. Spenden](#6-spenden)
  - [7. Lizenz](#7-lizenz)

## Screenshots

Die Bilder sind nach den Maßen der Displaysoftware (EU-Modell) nachgezeichnet, am Panel können Schrift, Symbole und Bedienelemente leicht abweichen.

Entitäten | Kacheln
:---: | :---:
![Entitäten](docs/screenshots/karte-entitaeten.png) | ![Kacheln](docs/screenshots/karte-kacheln.png)

Kacheln mit 8 Plätzen | Klima
:---: | :---:
![Kacheln mit 8 Plätzen](docs/screenshots/karte-kacheln-8.png) | ![Klima](docs/screenshots/karte-klima.png)

Medien | Alarm
:---: | :---:
![Medien](docs/screenshots/karte-medien.png) | ![Alarm](docs/screenshots/karte-alarm.png)

Entsperren mit Code | QR-Code
:---: | :---:
![Entsperren mit Code](docs/screenshots/karte-entsperren.png) | ![QR-Code](docs/screenshots/karte-qr-code.png)

Energiefluss | Bildschirmschoner
:---: | :---:
![Energiefluss](docs/screenshots/karte-energiefluss.png) | ![Bildschirmschoner](docs/screenshots/bildschirmschoner.png)

Balkendiagramm | Liniendiagramm
:---: | :---:
![Balkendiagramm](docs/screenshots/balkendiagramm.png) | ![Liniendiagramm](docs/screenshots/liniendiagramm.png)

## 1. Voraussetzungen

* mindestens Symcon Version 8.1
* Sonoff NSPanel (EU, US hochkant oder US quer) mit Tasmota und dem Berry-Treiber von NSPanel Lovelace UI, siehe [Anleitung](https://docs.nspanel.pky.eu/)
* Displaysoftware in Version 55 (v4.8.11). Ältere Versionen kann das Modul aktualisieren.
* ein in Symcon eingerichteter MQTT-Server, mit dem das Panel verbunden ist

## 2. Funktionsumfang
* Karten für Entitäten, Kacheln, Klima, Medien, Alarm, QR-Code, Energiefluss, Diagramme und Entsperren mit Code
* Detailansichten für Licht, Rollladen, Lüfter, Klima, Timer und Auswahllisten
* Bildschirmschoner in drei Varianten mit Wetter, Statussymbolen und eigenen Farben
* Helligkeit nach Zeitplan, Sonnenstand, Anwesenheit oder Variable
* Meldungen mit Rückfrage, Summer und Aktualisierung der Displaysoftware

Die einzelnen Funktionen stehen bei den Instanzen unter "Enthaltene Module" und in der README des jeweiligen Moduls.

## 3. Enthaltene Module

* [Backend](Backend/README.md)
  * Steuert ein NSPanel: Karten, Bildschirmschoner, Helligkeit und Meldungen.
* [Konfigurator](Konfigurator/README.md)
  * Listet die Panels am MQTT-Server auf und legt die passenden Instanzen an.

## 4. Installation
Die Installation erfolgt über den Symcon Module Store.

## 5. Konfiguration in Symcon
Zuerst den Konfigurator anlegen (Suche nach "NSPanel Konfigurator") und mit dem MQTT-Server verbinden. Nach einem Neustart des Panels erscheint es in der Liste und lässt sich als Backend anlegen. Alternativ das Backend von Hand anlegen und das MQTT-Topic eintragen. Danach im Backend die Karten einrichten.

## 6. Spenden
Dieses Modul ist für die nicht kommerzielle Nutzung kostenlos, Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

[![PayPal](https://img.shields.io/badge/PayPal-Spenden-00457C?logo=paypal&logoColor=white&style=for-the-badge)](https://www.paypal.com/donate?hosted_button_id=EK4JRP87XLSHW) [![Amazon Wunschzettel](https://img.shields.io/badge/Amazon-Wunschzettel-FF9900?logo=amazon&logoColor=white&style=for-the-badge)](https://www.amazon.de/hz/wishlist/ls/3JVWED9SZMDPK?ref_=wl_share)

## 7. Lizenz

[CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)
