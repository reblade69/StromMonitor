# Strom Monitor

**Deutsch** | [English](README.en.md)

IP-Symcon-Modul, das automatisch alle Stromverbräuche von Aktoren und Geräteinstanzen findet und in einer übersichtlichen Tabelle anzeigt. Das Prinzip ist angelehnt an den [Profile Monitor](https://github.com/elueckel/Profile-Monitor) und die Batterie-Überwachung: einmal einrichten, danach erkennt das Modul passende Variablen selbstständig.

Die Tabelle gibt es als **Kachel** für die Kachel-Visualisierung. Sie aktualisiert nur die geänderten Werte, die Seite selbst wird nicht neu geladen und flackert daher nicht.

## Inhaltsverzeichnis

1. [Funktionsumfang](#funktionsumfang)
2. [Voraussetzungen](#voraussetzungen)
3. [Installation](#installation)
4. [Einrichtung](#einrichtung)
5. [Konfiguration](#konfiguration)
6. [Statusvariablen](#statusvariablen)
7. [PHP-Befehlsreferenz](#php-befehlsreferenz)
8. [Tipps](#tipps)
9. [Fehlersuche](#fehlersuche)
10. [Änderungshistorie](#änderungshistorie)
11. [Entstehung](#entstehung)
12. [Haftungsausschluss](#haftungsausschluss)

## Funktionsumfang

- **Automatische Erkennung** aller Float- und Integer-Variablen mit Leistungs- (mW, W, kW) oder Zähler-Einheit (mWh, Wh, kWh). Die Einheit wird aus dem Variablenprofil oder, bei neueren Symcon-Versionen, aus der Darstellung der Variable gelesen. Dadurch werden auch Matter-Geräte erkannt, die in mW und mWh melden.
- **Eigene Profile:** Die Erkennung lässt sich über Listen zusätzlicher Profilnamen erweitern.
- **Nur Aktoren:** Auf Wunsch werden nur Variablen berücksichtigt, die direkt unter einer Geräteinstanz liegen.
- **Ausschlussliste** für einzelne Variablen oder komplette Instanzen (zum Beispiel Hauptzähler oder Wechselrichter).
- **Übersicht mit zwei Tabellen:** aktuelle Leistung und Zählerstände, jeweils mit Gerätename, Variablenname, Pfad im Objektbaum und Zeitpunkt der letzten Aktualisierung.
- **Kachel-Visualisierung** (Symcon 7 und neuer): Die Instanz lässt sich direkt als Kachel einbinden. Bei jeder Aktualisierung werden nur die Zellen mit geänderten Werten ausgetauscht. In der Fußzeile stehen Zeitpunkt und Kachel-Version.
- **Ruhige Darstellung:** Bei Sortierung nach Verbrauch bleibt die Reihenfolge kurz stehen, die Spalten haben feste Breiten, die Ziffern sind gleich breit.
- **Sortierung** nach Verbrauch, Name oder Ort.
- **Hervorhebung** von Geräten über einem einstellbaren Leistungswert, optionales Ausblenden von Geräten im Standby.
- **Summen:** Gesamtleistung, Summe der Zählerstände und Anzahl aktiver Verbraucher als eigene Variablen.
- **Schnelle Aktualisierung:** Intervalle ab 2 Sekunden sind möglich. Die Werte werden bei jedem Durchlauf frisch gelesen, die Suche nach neuen Geräten läuft nur alle 5 Minuten oder auf Knopfdruck.
- **HTMLBox-Variable** für das klassische WebFront (siehe [Hinweis](#einrichtung)).

## Voraussetzungen

- IP-Symcon ab Version 6.0. Die Kachel-Visualisierung benötigt Symcon 7 oder neuer. Entwickelt und im Einsatz mit Symcon 9.1 auf einer SymBox.
- Die Verbrauchsvariablen der Geräte haben als Einheit **mW**, **W**, **kW**, **mWh**, **Wh** oder **kWh** (im Profil-Suffix oder in der Darstellung) oder ein Profil, das in den Zusatzlisten eingetragen ist.

## Installation

### Über Module Control (empfohlen)

1. In der Symcon-Konsole **Kern-Instanzen → Module Control** öffnen.
2. Auf **Hinzufügen** klicken und die folgende URL eintragen:

   ```
   https://github.com/reblade69/StromMonitor.git
   ```

3. Bestätigen. Das Modul wird geladen.

Updates gibt es später in Module Control über den Button **Aktualisieren** beim Eintrag „Strom Monitor“. Danach die Instanz einmal öffnen und auf **Übernehmen** klicken sowie die Kachel-Visualisierung im Browser neu laden.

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
4. In der Kachel-Visualisierung im Bearbeitungsmodus eine Kachel hinzufügen und als Objekt die **Instanz „Strom Monitor“** auswählen, nicht eine ihrer Variablen.

Nach dem ersten Speichern läuft die erste Erkennung automatisch. Danach aktualisiert der Timer die Übersicht.

**Wichtig – Kachel oder HTMLBox:** Die Instanz als Kachel ist die empfohlene Variante. Die Variable **Stromverbrauch Übersicht** (HTMLBox) lädt technisch bei jeder Änderung komplett neu und flackert daher bei kurzen Intervallen. Sie ist nur für das klassische WebFront gedacht. Wenn du die Variable in einer Kachel anzeigst, flackert die Anzeige.

## Konfiguration

### Erkennung

| Einstellung | Beschreibung |
| --- | --- |
| Zusätzliche Profile für Leistung | Komma-getrennte Profilnamen, die als Leistung in W gelten, auch wenn ihre Einheit nicht erkannt wird. Standard: `~Power,~Watt.3680,~Watt.14490` |
| Zusätzliche Profile für Zähler | Komma-getrennte Profilnamen, die als Zähler in kWh gelten. Standard: `~Electricity` |
| Nur Variablen direkt unter Geräte-Instanzen | Ignoriert Variablen, die in Kategorien oder Skripten liegen, und berücksichtigt nur echte Aktoren. |
| Ausschlussliste | Variablen oder ganze Instanzen, die nicht berücksichtigt werden sollen. |

### Darstellung

| Einstellung | Beschreibung |
| --- | --- |
| Aktualisierung | Intervall in Sekunden. `0` bedeutet nur manuell, ansonsten mindestens 2 Sekunden. Standard: 60 |
| Leistung unter diesem Wert gilt als Standby/aus | Schwellwert in Watt für „aktiv“. Standard: 1 W |
| Hervorhebung ab | Leistung in Watt, ab der eine Zeile farblich hervorgehoben wird. Standard: 1000 W |
| Sortierung | Verbrauch absteigend (die Reihenfolge wird höchstens alle 30 Sekunden neu berechnet, damit die Zeilen nicht springen), Name A-Z oder Ort / Name |
| Geräte im Standby ausblenden | Blendet Zeilen unter dem Standby-Schwellwert aus. |
| Tabelle mit Zählerständen anzeigen | Zeigt zusätzlich die Zählerstände in kWh. |
| Ort anzeigen | Zeigt den Pfad im Objektbaum unter dem Gerätenamen. |

### Buttons

| Button | Beschreibung |
| --- | --- |
| Jetzt aktualisieren | Liest alle Werte sofort neu (`SPM_Update`). |
| Geräte neu suchen | Sucht alle Variablen neu, zum Beispiel nach dem Anlegen neuer Geräte (`SPM_Rescan`). |

## Statusvariablen

| Name | Typ | Profil | Beschreibung |
| --- | --- | --- | --- |
| Stromverbrauch Übersicht | String | `~HTMLBox` | HTML-Tabellen mit allen erkannten Verbrauchern (für das klassische WebFront) |
| Gesamtleistung | Float | `~Watt.14490` | Summe aller erkannten Leistungsvariablen |
| Summe Zählerstände | Float | `~Electricity` | Summe aller erkannten Zähler in kWh |
| Aktive Verbraucher | Integer | – | Anzahl der Geräte über dem Standby-Schwellwert |

## PHP-Befehlsreferenz

```php
SPM_Update(int $InstanzID);
```

Aktualisiert die Übersicht. Die Werte werden frisch gelesen, die Geräteliste kommt aus dem Zwischenspeicher.

```php
SPM_Rescan(int $InstanzID);
```

Sucht alle Variablen neu und aktualisiert danach die Übersicht.

Beispiel:

```php
SPM_Update(12345);
```

## Tipps

- **Doppelt gezählte Summen vermeiden:** Liefert ein Gerät mehrere Leistungsvariablen (zum Beispiel drei Phasen plus Gesamt), gibt es einen Hauptzähler oder einen Wechselrichter mit Solar-, Batterie- und Lade-Leistung, werden diese mitgezählt. Das verfälscht die Gesamtleistung, weil Erzeugung und Verbrauch gemischt werden. Trage solche Instanzen oder Variablen in die Ausschlussliste ein.
- **Matter-Geräte:** Sie melden Leistung in mW und Energie in mWh. Das Modul rechnet beides automatisch in W bzw. kWh um.
- **Zählerstände:** Werte in Wh und mWh werden für die Summen in kWh umgerechnet.
- **Performance:** Die volle Suche über alle Variablen läuft nur alle 5 Minuten. Bei jedem Intervall werden nur die Werte der erkannten Variablen gelesen, deshalb sind auch kurze Intervalle unkritisch.
- **Flackern vermeiden:** Als Kachel mit der Instanz einbinden, nicht mit der HTMLBox-Variable.

## Fehlersuche

**Ein Gerät fehlt in der Übersicht**

1. Auf **Geräte neu suchen** klicken. Neue Geräte erscheinen sonst erst nach bis zu 5 Minuten.
2. Prüfen, ob die Variable ein **Zahlentyp** (Integer oder Float) ist. Text-Variablen werden ignoriert.
3. Die Einheit der Variable muss mW, W, kW, mWh, Wh oder kWh sein. Hat die Variable ein anderes Profil, trage es in den Zusatzlisten ein.
4. Wenn „Nur Variablen direkt unter Geräte-Instanzen“ aktiv ist, die Option testweise abschalten.
5. Prüfen, ob die Instanz oder Variable in der Ausschlussliste steht.

**Die Gesamtleistung ist zu hoch**

Wahrscheinlich werden Hauptzähler, Wechselrichter oder Phasen-Variablen mitgezählt. Siehe [Tipps](#tipps).

**Diagnose-Skript**

Dieses Skript (als Symcon-Skript ausführen) listet alle Zahlen-Variablen, deren Name nach Strom aussieht, mit Profil und Einheit:

```php
<?php
$pattern = '/(power|leistung|watt|energy|energie|verbrauch|strom|kwh)/i';
foreach (IPS_GetVariableList() as $id) {
    $v = IPS_GetVariable($id);
    if ($v['VariableType'] !== 1 && $v['VariableType'] !== 2) continue;
    $o = IPS_GetObject($id);
    if (!preg_match($pattern, $o['ObjectName'] . ' ' . $o['ObjectIdent'])) continue;
    $profile = $v['VariableCustomProfile'] ?: $v['VariableProfile'];
    $suffix = ($profile !== '' && IPS_VariableProfileExists($profile)) ? IPS_GetVariableProfile($profile)['Suffix'] : '';
    $parent = IPS_GetParent($id);
    echo $id . ' | ' . $o['ObjectName'] . ' (' . $o['ObjectIdent'] . ')'
        . ' | Typ ' . $v['VariableType']
        . ' | Profil "' . $profile . '" | Suffix "' . $suffix . '"'
        . ' | Parent: ' . IPS_GetName($parent) . (IPS_InstanceExists($parent) ? ' [Instanz]' : ' [keine Instanz]')
        . ' | Darstellung: ' . json_encode($v['VariablePresentation'] ?? ($v['VariableCustomPresentation'] ?? ''))
        . "\n";
}
```

**Fehler melden**

Bitte als [Issue auf GitHub](https://github.com/reblade69/StromMonitor/issues) melden, am besten mit der Ausgabe des Diagnose-Skripts für das betroffene Gerät. Dort stehen nur Namen, IDs und Profile, keine Zugangsdaten.

## Änderungshistorie

| Version | Änderung |
| --- | --- |
| 1.4 | Ruhigere Kachel: Sortierung nach Verbrauch bleibt 30 s stehen, feste Spaltenbreiten, keine Fettschrift-Wechsel, Kachel-Version in der Fußzeile |
| 1.3 | Kachel aktualisiert nur noch einzelne Zellen statt der ganzen Tabelle |
| 1.2 | Kachel-Visualisierung, Zwischenspeicher der Geräteliste (Intervalle ab 2 s), neuer Befehl `SPM_Rescan` |
| 1.1 | Einheiten mW und mWh werden erkannt (z. B. Matter-Steckdosen) |
| 1.0 | Erste Version: automatische Erkennung, HTML-Übersicht, Summenvariablen |

## Entstehung

Dieses Modul wurde von Reblade gemeinsam mit **Claude** (KI-Assistent von Anthropic) entwickelt.
Konzept, Tests auf dem eigenen System und Freigabe liegen bei Reblade; große Teile des Codes und der
Dokumentation hat Claude geschrieben.

## Haftungsausschluss

Die Nutzung dieses Moduls erfolgt **auf eigene Gefahr**. Die Software wird „wie besehen“ (*as is*)
bereitgestellt, **ohne jede Gewährleistung oder Garantie**, weder ausdrücklich noch stillschweigend,
insbesondere nicht für Funktionsfähigkeit, Fehlerfreiheit oder Eignung für einen bestimmten Zweck.

Soweit gesetzlich zulässig, übernehmen die Autoren **keine Haftung** für Schäden jeglicher Art, die
aus der Nutzung oder Nichtnutzung des Moduls entstehen – etwa Abstürze, Fehlfunktionen oder Datenverlust in IP-Symcon, falsche Verbrauchswerte oder daraus abgeleitete Entscheidungen. Bitte vor der
Installation ein Backup der Symcon-Installation anlegen.

Dies ist kein offizielles Produkt der Symcon GmbH, von Anthropic oder eines Geräteherstellers.
Alle genannten Marken gehören ihren jeweiligen Inhabern.
