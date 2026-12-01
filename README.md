# Strom Monitor

**Deutsch** | [English](README.en.md)

IP-Symcon-Modul, das automatisch alle Stromverbräuche von Aktoren und Geräteinstanzen findet und in einer übersichtlichen Tabelle anzeigt. Das Prinzip ist angelehnt an den [Profile Monitor](https://github.com/elueckel/Profile-Monitor) und die Batterie-Überwachung: einmal einrichten, danach erkennt das Modul passende Variablen selbstständig.

## Inhaltsverzeichnis

1. [Funktionsumfang](#funktionsumfang)
2. [Voraussetzungen](#voraussetzungen)
3. [Installation](#installation)
4. [Einrichtung](#einrichtung)
5. [Konfiguration](#konfiguration)
6. [Statusvariablen](#statusvariablen)
7. [PHP-Befehlsreferenz](#php-befehlsreferenz)
8. [Tipps und bekannte Einschränkungen](#tipps-und-bekannte-einschränkungen)
9. [Änderungshistorie](#änderungshistorie)

## Funktionsumfang

- **Automatische Erkennung** aller Float- und Integer-Variablen mit Leistungs- (mW, W, kW) oder Zähler-Einheit (mWh, Wh, kWh) anhand des Variablenprofils.
- **Eigene Profile:** Die Erkennung lässt sich über Listen zusätzlicher Profilnamen erweitern.
- **Nur Aktoren:** Auf Wunsch werden nur Variablen berücksichtigt, die direkt unter einer Geräteinstanz liegen.
- **Ausschlussliste** für einzelne Variablen oder komplette Instanzen (zum Beispiel Hauptzähler).
- **HTML-Übersicht** mit zwei Tabellen: aktuelle Leistung und Zählerstände, jeweils mit Gerätename, Variablenname, Pfad im Objektbaum und Zeitpunkt der letzten Aktualisierung.
- **Sortierung** nach Verbrauch, Name oder Ort.
- **Hervorhebung** von Geräten über einem einstellbaren Leistungswert, optionales Ausblenden von Geräten im Standby.
- **Summen:** Gesamtleistung, Summe der Zählerstände und Anzahl aktiver Verbraucher als eigene Variablen.
- **Automatische Aktualisierung** per Timer oder manuell per Funktion bzw. Button.
- **Kachel-Visualisierung** (Symcon 7+): Die Instanz lässt sich direkt als Kachel einbinden und aktualisiert nur die geänderten Werte in der Tabelle, die Seite selbst wird nicht neu geladen.

## Voraussetzungen

- IP-Symcon ab Version 6.0 (getestet ist noch nichts auf einer echten Installation, siehe [Hinweise](#tipps-und-bekannte-einschränkungen))
- Die Verbrauchsvariablen der Geräte haben ein Profil mit Einheit **mW**, **W**, **kW**, **mWh**, **Wh** oder **kWh** (oder ein Profil, das in den Zusatzlisten eingetragen ist).

## Installation

### Über Module Control (empfohlen)

1. In der Symcon-Konsole **Kern-Instanzen → Module Control** öffnen.
2. Auf **Hinzufügen** klicken und die folgende URL eintragen:

   ```
   https://github.com/reblade69/StromMonitor.git
   ```

3. Bestätigen. Das Modul wird geladen.

Updates gibt es später in Module Control über den Button **Aktualisieren** beim Eintrag „Strom Monitor“.

### Manuell auf der SymBox / dem Server

Den Repo-Ordner nach `/var/lib/symcon/modules/` kopieren, sodass `library.json` direkt im Unterordner `StromMonitor` liegt, und Symcon neu starten:

```bash
sudo mkdir -p /var/lib/symcon/modules
sudo git clone https://github.com/reblade69/StromMonitor.git /var/lib/symcon/modules/StromMonitor
sudo systemctl restart symcon
```

## Einrichtung

1. Im Objektbaum **Objekt hinzufügen → Instanz** wählen.
2. Nach **Strom Monitor** suchen und die Instanz anlegen.
3. Die Konfiguration prüfen (siehe unten) und bestätigen.
4. Die Instanz selbst als Kachel in die Kachel-Visualisierung einbinden (flackerfrei, empfohlen). Alternativ die Variable **Stromverbrauch Übersicht** (HTMLBox) im klassischen WebFront verwenden. Die HTMLBox lädt bei jeder Änderung komplett neu und kann bei kurzen Intervallen flackern.

Nach dem ersten Speichern läuft die erste Erkennung automatisch. Danach aktualisiert der Timer die Übersicht.

## Konfiguration

### Erkennung

| Einstellung | Beschreibung |
| --- | --- |
| Zusätzliche Profile für Leistung | Komma-getrennte Profilnamen, die als Leistung in W gelten, auch wenn ihr Suffix nicht erkannt wird. Standard: `~Power,~Watt.3680,~Watt.14490` |
| Zusätzliche Profile für Zähler | Komma-getrennte Profilnamen, die als Zähler in kWh gelten. Standard: `~Electricity` |
| Nur Variablen direkt unter Geräte-Instanzen | Ignoriert Variablen, die in Kategorien oder Skripten liegen, und berücksichtigt nur echte Aktoren. |
| Ausschlussliste | Variablen oder ganze Instanzen, die nicht berücksichtigt werden sollen. |

### Darstellung

| Einstellung | Beschreibung |
| --- | --- |
| Aktualisierung | Intervall in Sekunden. `0` bedeutet nur manuell, ansonsten mindestens 2 Sekunden. Standard: 60. Die Werte werden bei jeder Aktualisierung frisch gelesen, die Suche nach neuen Geräten läuft nur alle 5 Minuten. |
| Leistung unter diesem Wert gilt als Standby/aus | Schwellwert in Watt für „aktiv“. Standard: 1 W |
| Hervorhebung ab | Leistung in Watt, ab der eine Zeile farblich hervorgehoben wird. Standard: 1000 W |
| Sortierung | Verbrauch absteigend (Reihenfolge wird höchstens alle 30 Sekunden neu berechnet, damit die Zeilen nicht springen), Name A-Z oder Ort / Name |
| Geräte im Standby ausblenden | Blendet Zeilen unter dem Standby-Schwellwert aus. |
| Tabelle mit Zählerständen anzeigen | Zeigt zusätzlich die Zählerstände in kWh. |
| Ort anzeigen | Zeigt den Pfad im Objektbaum unter dem Gerätenamen. |

## Statusvariablen

| Name | Typ | Profil | Beschreibung |
| --- | --- | --- | --- |
| Stromverbrauch Übersicht | String | `~HTMLBox` | HTML-Tabellen mit allen erkannten Verbrauchern |
| Gesamtleistung | Float | `~Watt.14490` | Summe aller erkannten Leistungsvariablen |
| Summe Zählerstände | Float | `~Electricity` | Summe aller erkannten Zähler in kWh |
| Aktive Verbraucher | Integer | – | Anzahl der Geräte über dem Standby-Schwellwert |

## PHP-Befehlsreferenz

```php
SPM_Update(int $InstanzID);
```

Aktualisiert die Übersicht (Werte frisch gelesen, Geräteliste aus dem Zwischenspeicher).

```php
SPM_Rescan(int $InstanzID);
```

Sucht alle Variablen neu, zum Beispiel nach dem Anlegen neuer Geräte.

Beispiel:

```php
SPM_Update(12345);
```

## Tipps und bekannte Einschränkungen

- **Doppelt gezählte Summen:** Liefert ein Gerät mehrere Leistungsvariablen (zum Beispiel drei Phasen plus Gesamt) oder gibt es einen Hauptzähler, wird die Gesamtleistung doppelt gezählt. Trage solche Variablen oder Instanzen in die Ausschlussliste ein.
- **Einheiten:** Die Erkennung nutzt das Profil-Suffix. Bei Symcon 8 versucht das Modul zusätzlich, die Einheit aus der Darstellung zu lesen. Das ist ungetestet. Wird ein Gerät nicht erkannt, trage dessen Profil in die Zusatzlisten ein.
- **Zählerstände in Wh:** Werte in Wh werden zur Summenbildung in kWh umgerechnet.
- **Performance:** Bei jeder Aktualisierung werden alle Variablen der Anlage geprüft. Bei sehr großen Installationen sollte das Intervall nicht zu kurz gewählt werden.
- **Teststatus:** Das Modul wurde bisher nicht in einer echten Symcon-Umgebung getestet. Bitte zuerst in einer Testumgebung ausprobieren und Fehler als Issue melden.

## Änderungshistorie

| Version | Änderung |
| --- | --- |
| 1.4 | Ruhigere Kachel: Sortierung nach Verbrauch bleibt 30 s stehen, feste Spaltenbreiten, keine Fettschrift-Wechsel |
| 1.3 | Kachel aktualisiert nur noch einzelne Zellen statt der ganzen Tabelle (kein Flackern mehr) |
| 1.2 | Flackerfreie Kachel-Visualisierung, Zwischenspeicher der Geräteliste (schnelle Intervalle ab 2 s), neuer Befehl `SPM_Rescan` |
| 1.1 | Einheiten mW und mWh werden erkannt (z. B. Matter-Steckdosen) |
| 1.0 | Erste Version: automatische Erkennung, HTML-Übersicht, Summenvariablen |
