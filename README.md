# Strom Monitor (IP-Symcon)

Findet automatisch alle Strom-Variablen (Leistung in W/kW, Zähler in Wh/kWh) von Geräteinstanzen
und zeigt sie als sortierte HTML-Übersicht an – analog zum Profile Monitor.

## Installation
Module Control → Hinzufügen → Repository-URL bzw. lokaler Ordner → danach Instanz "Strom Monitor" anlegen.

## Funktionen
- Erkennung über Profil-Suffix (W, kW, Wh, kWh) + frei erweiterbare Profilliste
- Optional nur Variablen direkt unter Instanzen (Aktoren)
- Ausschlussliste (Variable oder komplette Instanz)
- Sortierung, Standby-Ausblendung, Hervorhebung ab X Watt
- Variablen: Übersicht (HTMLBox), Gesamtleistung, Summe Zählerstände, Anzahl aktiver Verbraucher
- Funktion `SPM_Update(int $InstanceID)`

## Hinweis
Hat ein Gerät mehrere Leistungsvariablen (z. B. Phasen + Gesamt) oder gibt es einen Hauptzähler,
wird die Gesamtsumme doppelt gezählt -> betroffene Variablen/Instanzen in die Ausschlussliste eintragen.
