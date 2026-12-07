# Strom Monitor (Power Monitor)

[Deutsch](README.md) | **English**

An IP-Symcon module that automatically finds the power consumption of all actuators and device instances and shows them in a clear overview. The concept is inspired by the [Profile Monitor](https://github.com/elueckel/Profile-Monitor) and the battery monitoring modules: set it up once, and the module detects matching variables on its own.

The table is available as a **tile** for the tile visualization. It only updates the changed values, the page itself is not reloaded, so it does not flicker.

## Table of contents

1. [Features](#features)
2. [Requirements](#requirements)
3. [Installation](#installation)
4. [Setup](#setup)
5. [Configuration](#configuration)
6. [Status variables](#status-variables)
7. [PHP command reference](#php-command-reference)
8. [Tips](#tips)
9. [Troubleshooting](#troubleshooting)
10. [Changelog](#changelog)
11. [Origin](#origin)
12. [Disclaimer](#disclaimer)

## Features

- **Automatic detection** of all float and integer variables with a power unit (mW, W, kW) or an energy counter unit (mWh, Wh, kWh). The unit is read from the variable profile or, on newer Symcon versions, from the variable presentation. This also detects Matter devices, which report in mW and mWh.
- **Custom profiles:** detection can be extended with lists of additional profile names.
- **Actuators only:** optionally, only variables located directly below a device instance are considered.
- **Exclusion list** for single variables or whole instances (for example a main meter or an inverter).
- **Overview with two tables:** current power and meter readings, each with device name, variable name, path in the object tree and time of the last update.
- **Tile visualization** (Symcon 7 and newer): the instance can be added directly as a tile. On every refresh only the cells with changed values are updated. The footer shows the time and the tile version.
- **Calm display:** with consumption sorting the order holds for a short time, columns have fixed widths and digits have equal width.
- **Sorting** by consumption, name or location.
- **Highlighting** of devices above a configurable power value, optional hiding of devices in standby.
- **Totals:** total power, sum of meter readings and number of active consumers as separate variables.
- **Fast refresh:** intervals from 2 seconds are possible. Values are read fresh on every run, the search for new devices only runs every 5 minutes or on demand.
- **HTMLBox variable** for the classic WebFront (see the [note](#setup)).

## Requirements

- IP-Symcon 6.0 or newer. The tile visualization requires Symcon 7 or newer. Developed and in use with Symcon 9.1 on a SymBox.
- The consumption variables of your devices have the unit **mW**, **W**, **kW**, **mWh**, **Wh** or **kWh** (in the profile suffix or in the presentation), or a profile that is listed in the additional profile lists.

## Installation

### Via Module Control (recommended)

1. In the Symcon console, open **Core Instances → Module Control**.
2. Click **Add** and enter the following URL:

   ```
   https://github.com/reblade69/StromMonitor.git
   ```

3. Confirm. The module is loaded.

For later updates, use the **Update** button next to the "Strom Monitor" entry in Module Control. Afterwards open the instance once and click **Apply**, and reload the tile visualization in your browser.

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
4. In the tile visualization, switch to edit mode, add a tile and select the **instance "Strom Monitor"** as the object, not one of its variables.

After the first save, the first detection runs automatically. After that, the timer refreshes the overview.

**Important – tile or HTMLBox:** Using the instance as a tile is the recommended way. The variable **Stromverbrauch Übersicht** (HTMLBox) technically reloads completely on every change and therefore flickers with short intervals. It is only meant for the classic WebFront. If you show the variable in a tile, the display will flicker.

## Configuration

### Detection

| Setting | Description |
| --- | --- |
| Additional profiles for power | Comma-separated profile names that count as power in W, even if their unit is not recognized. Default: `~Power,~Watt.3680,~Watt.14490` |
| Additional profiles for meters | Comma-separated profile names that count as meters in kWh. Default: `~Electricity` |
| Only variables directly below device instances | Ignores variables located in categories or scripts and only considers real actuators. |
| Exclusion list | Variables or whole instances that should not be considered. |

### Display

| Setting | Description |
| --- | --- |
| Refresh | Interval in seconds. `0` means manual only, otherwise at least 2 seconds. Default: 60 |
| Power below this value counts as standby/off | Threshold in watts for "active". Default: 1 W |
| Highlight from | Power in watts above which a row is highlighted. Default: 1000 W |
| Sorting | Consumption descending (the order is recalculated at most every 30 seconds so rows do not jump), name A-Z, or location / name |
| Hide devices in standby | Hides rows below the standby threshold. |
| Show table with meter readings | Additionally shows the meter readings in kWh. |
| Show location | Shows the object tree path below the device name. |

The labels in the configuration form are in German.

### Buttons

| Button | Description |
| --- | --- |
| Jetzt aktualisieren (Update now) | Reads all values again immediately (`SPM_Update`). |
| Geräte neu suchen (Rescan devices) | Searches all variables again, for example after adding new devices (`SPM_Rescan`). |

## Status variables

| Name | Type | Profile | Description |
| --- | --- | --- | --- |
| Stromverbrauch Übersicht | String | `~HTMLBox` | HTML tables with all detected consumers (for the classic WebFront) |
| Gesamtleistung | Float | `~Watt.14490` | Sum of all detected power variables |
| Summe Zählerstände | Float | `~Electricity` | Sum of all detected meters in kWh |
| Aktive Verbraucher | Integer | none | Number of devices above the standby threshold |

## PHP command reference

```php
SPM_Update(int $InstanceID);
```

Refreshes the overview. Values are read fresh, the device list comes from the cache.

```php
SPM_Rescan(int $InstanceID);
```

Rescans all variables and then refreshes the overview.

Example:

```php
SPM_Update(12345);
```

## Tips

- **Avoid double-counted totals:** If a device provides several power variables (for example three phases plus a total), you have a main meter, or an inverter that reports solar, battery and charging power, these are counted as well. This distorts the total power because generation and consumption are mixed. Add such instances or variables to the exclusion list.
- **Matter devices:** They report power in mW and energy in mWh. The module converts both to W and kWh automatically.
- **Meter readings:** Values in Wh and mWh are converted to kWh for the totals.
- **Performance:** The full search over all variables only runs every 5 minutes. On every interval only the values of the detected variables are read, so short intervals are not a problem.
- **Avoid flicker:** Add the instance as a tile, not the HTMLBox variable.

## Troubleshooting

**A device is missing in the overview**

1. Click **Geräte neu suchen** (Rescan devices). Otherwise new devices only appear after up to 5 minutes.
2. Check that the variable is a **numeric type** (integer or float). Text variables are ignored.
3. The unit of the variable must be mW, W, kW, mWh, Wh or kWh. If the variable has a different profile, add it to the additional lists.
4. If "Only variables directly below device instances" is active, switch it off for a test.
5. Check whether the instance or variable is in the exclusion list.

**The total power is too high**

Probably a main meter, inverter or phase variables are counted as well. See [Tips](#tips).

**Diagnostic script**

Run this as a Symcon script. It lists all numeric variables whose name looks power-related, with profile and unit:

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
        . ' | Type ' . $v['VariableType']
        . ' | Profile "' . $profile . '" | Suffix "' . $suffix . '"'
        . ' | Parent: ' . IPS_GetName($parent) . (IPS_InstanceExists($parent) ? ' [instance]' : ' [not an instance]')
        . ' | Presentation: ' . json_encode($v['VariablePresentation'] ?? ($v['VariableCustomPresentation'] ?? ''))
        . "\n";
}
```

**Reporting problems**

Please open an [issue on GitHub](https://github.com/reblade69/StromMonitor/issues), ideally with the output of the diagnostic script for the affected device. It only contains names, IDs and profiles, no credentials.

## Changelog

| Version | Change |
| --- | --- |
| 1.4 | Calmer tile: consumption sorting holds for 30 s, fixed column widths, no bold switching, tile version in the footer |
| 1.3 | Tile now updates single cells instead of the whole table |
| 1.2 | Tile visualization, cached device list (intervals from 2 s), new command `SPM_Rescan` |
| 1.1 | Units mW and mWh are detected (for example Matter plugs) |
| 1.0 | First version: automatic detection, HTML overview, total variables |

## Origin

This module was developed by Reblade together with **Claude** (AI assistant by Anthropic).
Concept, testing on a real system and release are Reblade's; large parts of the code and documentation
were written by Claude.

## Disclaimer

Use this module **at your own risk**. The software is provided "as is", **without warranty of any
kind**, express or implied, including but not limited to the warranties of merchantability, fitness
for a particular purpose and non-infringement.

To the extent permitted by law, the authors accept **no liability** for any damage arising from the
use of, or inability to use, this module – such as crashes, malfunctions or data loss in IP-Symcon, incorrect consumption values or decisions based on them. Please back up your Symcon installation
before installing.

This is not an official product of Symcon GmbH, Anthropic or any device manufacturer. All trademarks belong to their respective owners.
