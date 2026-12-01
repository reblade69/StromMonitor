# Strom Monitor (Power Monitor)

[Deutsch](README.md) | **English**

An IP-Symcon module that automatically finds the power consumption of all actuators and device instances and shows them in a clear overview. The concept is inspired by the [Profile Monitor](https://github.com/elueckel/Profile-Monitor) and the battery monitoring modules: set it up once, and the module detects matching variables on its own.

## Table of contents

1. [Features](#features)
2. [Requirements](#requirements)
3. [Installation](#installation)
4. [Setup](#setup)
5. [Configuration](#configuration)
6. [Status variables](#status-variables)
7. [PHP command reference](#php-command-reference)
8. [Tips and known limitations](#tips-and-known-limitations)
9. [Changelog](#changelog)

## Features

- **Automatic detection** of all float and integer variables with a power unit (mW, W, kW) or an energy counter unit (mWh, Wh, kWh), based on the variable profile.
- **Custom profiles:** detection can be extended with lists of additional profile names.
- **Actuators only:** optionally, only variables located directly below a device instance are considered.
- **Exclusion list** for single variables or whole instances (for example a main meter).
- **HTML overview** with two tables: current power and meter readings, each with device name, variable name, path in the object tree and time of the last update.
- **Sorting** by consumption, name or location.
- **Highlighting** of devices above a configurable power value, optional hiding of devices in standby.
- **Totals:** total power, sum of meter readings and number of active consumers as separate variables.
- **Automatic refresh** via timer, or manually via function or button.
- **Tile visualization** (Symcon 7+): the instance can be added directly as a tile and only updates the changed values in the table, the page itself is not reloaded.

## Requirements

- IP-Symcon 6.0 or newer (not yet tested on a real installation, see [notes](#tips-and-known-limitations))
- The consumption variables of your devices use a profile with the unit **mW**, **W**, **kW**, **mWh**, **Wh** or **kWh** (or a profile that is listed in the additional profile lists).

## Installation

### Via Module Control (recommended)

1. In the Symcon console, open **Core Instances → Module Control**.
2. Click **Add** and enter the following URL:

   ```
   https://github.com/reblade69/StromMonitor.git
   ```

3. Confirm. The module is loaded.

For later updates, use the **Update** button next to the "Strom Monitor" entry in Module Control.

### Manually on the SymBox / server

Copy the repository to `/var/lib/symcon/modules/` so that `library.json` is directly inside the `StromMonitor` folder, then restart Symcon:

```bash
sudo mkdir -p /var/lib/symcon/modules
sudo git clone https://github.com/reblade69/StromMonitor.git /var/lib/symcon/modules/StromMonitor
sudo systemctl restart symcon
```

## Setup

1. In the object tree, choose **Add object → Instance**.
2. Search for **Strom Monitor** and create the instance.
3. Check the configuration (see below) and confirm.
4. Add the instance itself as a tile to the tile visualization (flicker-free, recommended). Alternatively use the variable **Stromverbrauch Übersicht** (HTMLBox) in the classic WebFront. The HTMLBox reloads completely on every change and can flicker with short intervals.

After the first save, the first detection runs automatically. After that, the timer refreshes the overview.

## Configuration

### Detection

| Setting | Description |
| --- | --- |
| Additional profiles for power | Comma-separated profile names that count as power in W, even if their suffix is not recognized. Default: `~Power,~Watt.3680,~Watt.14490` |
| Additional profiles for meters | Comma-separated profile names that count as meters in kWh. Default: `~Electricity` |
| Only variables directly below device instances | Ignores variables located in categories or scripts and only considers real actuators. |
| Exclusion list | Variables or whole instances that should not be considered. |

### Display

| Setting | Description |
| --- | --- |
| Refresh | Interval in seconds. `0` means manual only, otherwise at least 2 seconds. Default: 60. Values are read fresh on every refresh; the search for new devices only runs every 5 minutes. |
| Power below this value counts as standby/off | Threshold in watts for "active". Default: 1 W |
| Highlight from | Power in watts above which a row is highlighted. Default: 1000 W |
| Sorting | Consumption descending (order is recalculated at most every 30 seconds so rows do not jump), name A-Z, or location / name |
| Hide devices in standby | Hides rows below the standby threshold. |
| Show table with meter readings | Additionally shows the meter readings in kWh. |
| Show location | Shows the object tree path below the device name. |

The labels in the configuration form are currently in German.

## Status variables

| Name | Type | Profile | Description |
| --- | --- | --- | --- |
| Stromverbrauch Übersicht | String | `~HTMLBox` | HTML tables with all detected consumers |
| Gesamtleistung | Float | `~Watt.14490` | Sum of all detected power variables |
| Summe Zählerstände | Float | `~Electricity` | Sum of all detected meters in kWh |
| Aktive Verbraucher | Integer | none | Number of devices above the standby threshold |

## PHP command reference

```php
SPM_Update(int $InstanceID);
```

Refreshes the overview (values are read fresh, the device list comes from the cache).

```php
SPM_Rescan(int $InstanceID);
```

Rescans all variables, for example after adding new devices.

Example:

```php
SPM_Update(12345);
```

## Tips and known limitations

- **Double-counted totals:** If a device provides several power variables (for example three phases plus a total) or you have a main meter, the total power is counted twice. Add such variables or instances to the exclusion list.
- **Units:** Detection uses the profile suffix. On Symcon 8 the module additionally tries to read the unit from the presentation. This is untested. If a device is not detected, add its profile to the additional lists.
- **Meter readings in Wh:** Values in Wh are converted to kWh for the totals.
- **Performance:** On every refresh, all variables of the installation are checked. On very large installations, do not choose a very short interval.
- **Test status:** The module has not yet been tested in a real Symcon environment. Please try it in a test environment first and report problems as an issue.

## Changelog

| Version | Change |
| --- | --- |
| 1.4 | Calmer tile: consumption sorting holds for 30 s, fixed column widths, no bold switching |
| 1.3 | Tile now updates single cells instead of the whole table (no more flicker) |
| 1.2 | Flicker-free tile visualization, cached device list (short intervals from 2 s), new command `SPM_Rescan` |
| 1.1 | Units mW and mWh are detected (for example Matter plugs) |
| 1.0 | First version: automatic detection, HTML overview, total variables |
