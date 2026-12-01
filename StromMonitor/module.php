<?php

declare(strict_types=1);

class StromMonitor extends IPSModule
{
    private const VT_INTEGER = 1;
    private const VT_FLOAT   = 2;

    public function Create()
    {
        parent::Create();

        $this->RegisterPropertyString('PowerProfiles', '~Power,~Watt.3680,~Watt.14490');
        $this->RegisterPropertyString('EnergyProfiles', '~Electricity');
        $this->RegisterPropertyBoolean('OnlyInstanceVariables', true);
        $this->RegisterPropertyString('ExcludeList', '[]');
        $this->RegisterPropertyInteger('UpdateInterval', 60);
        $this->RegisterPropertyFloat('MinPower', 1.0);
        $this->RegisterPropertyFloat('HighPower', 1000.0);
        $this->RegisterPropertyInteger('SortMode', 0);
        $this->RegisterPropertyBoolean('HideStandby', false);
        $this->RegisterPropertyBoolean('ShowEnergy', true);
        $this->RegisterPropertyBoolean('ShowPath', true);

        // Zwischenspeicher der erkannten Variablen (volle Suche nur alle paar Minuten)
        $this->RegisterAttributeString('Cache', '[]');
        $this->RegisterAttributeInteger('CacheTime', 0);

        $this->RegisterTimer('Refresh', 0, 'SPM_Update($_IPS[\'TARGET\']);');
        $this->RegisterMessage(0, IPS_KERNELMESSAGE);

        // Kachel-Visualisierung (flackerfrei), ab Symcon 7.0
        try {
            $this->SetVisualizationType(1);
        } catch (\Throwable $e) {
            // ältere Symcon-Version ohne Kachel-Visualisierung: HTMLBox-Variable funktioniert weiterhin
        }
    }

    public function ApplyChanges()
    {
        parent::ApplyChanges();

        $this->RegisterVariableString('Overview', 'Stromverbrauch Übersicht', '~HTMLBox', 10);
        $this->RegisterVariableFloat('TotalPower', 'Gesamtleistung', '~Watt.14490', 20);
        $this->RegisterVariableFloat('TotalEnergy', 'Summe Zählerstände', '~Electricity', 30);
        $this->RegisterVariableInteger('ActiveCount', 'Aktive Verbraucher', '', 40);

        $sec = $this->ReadPropertyInteger('UpdateInterval');
        if ($sec > 0 && $sec < 2) {
            $sec = 2;
        }
        $this->SetTimerInterval('Refresh', $sec * 1000);

        // Einstellungen können sich geändert haben: Zwischenspeicher verwerfen
        $this->WriteAttributeInteger('CacheTime', 0);

        if (IPS_GetKernelRunlevel() == KR_READY) {
            $this->Update();
        }
    }

    public function MessageSink($TimeStamp, $SenderID, $Message, $Data)
    {
        if ($Message == IPS_KERNELMESSAGE && $Data[0] == KR_READY) {
            $this->Update();
        }
    }

    /**
     * Aktualisiert die Übersicht. Die Werte werden bei jedem Aufruf frisch gelesen,
     * die Suche nach neuen Geräten läuft nur alle paar Minuten (siehe Rescan).
     */
    public function Update()
    {
        $this->Refresh(false);
    }

    /**
     * Sucht alle Variablen neu (z. B. nach dem Anlegen neuer Geräte) und aktualisiert die Übersicht.
     */
    public function Rescan()
    {
        $this->Refresh(true);
    }

    /** Inhalt der Kachel-Visualisierung (Symcon 7+) */
    public function GetVisualizationTile()
    {
        $data = $this->GetBuffer('TileData');
        if ($data === '') {
            $data = '{}';
        }

        // Die Tabelle wird einmal aufgebaut. Spätere Meldungen ändern nur Texte einzelner Zellen,
        // Zeilen werden nur hinzugefügt, entfernt oder verschoben, wenn sich die Geräteliste ändert.
        $tpl = <<<'HTML'
<style>
.spm{font-family:inherit;color:inherit;width:100%}
.spm table{width:100%;border-collapse:collapse;table-layout:fixed;margin-bottom:14px}
.spm th{text-align:left;font-size:.8em;opacity:.7;padding:4px 6px;border-bottom:2px solid rgba(128,128,128,.5)}
.spm td{padding:5px 6px;border-bottom:1px solid rgba(128,128,128,.25);vertical-align:top}
.spm .r{text-align:right;white-space:nowrap}
.spm .sub{font-size:.75em;opacity:.6}
.spm tr.off{opacity:.45}
.spm tr.high{color:#e67e22}
.spm td{overflow-wrap:anywhere}
.spm .v,.spm .u,.spm .r{font-variant-numeric:tabular-nums}
.spm .sum td{border-top:2px solid rgba(128,128,128,.5);font-weight:bold}
.spm h4{margin:8px 0 4px 0}
</style>
<div class="spm">
<h4>Aktuelle Leistung</h4>
<table>
<colgroup><col><col style="width:8.5em"><col style="width:6.5em"></colgroup>
<thead><tr><th>Gerät</th><th class="r">Leistung</th><th class="r">Aktualisiert</th></tr></thead>
<tbody id="spm-power"></tbody>
<tbody><tr id="spm-power-empty" class="sub" style="display:none"><td colspan="3">Keine Leistungsvariablen gefunden.</td></tr></tbody>
<tfoot><tr class="sum"><td id="spm-sum-label"></td><td class="r" id="spm-sum-power"></td><td></td></tr></tfoot>
</table>
<div id="spm-energy-wrap">
<h4>Zählerstände</h4>
<table>
<colgroup><col><col style="width:8.5em"><col style="width:6.5em"></colgroup>
<thead><tr><th>Gerät</th><th class="r">Zählerstand</th><th class="r">Aktualisiert</th></tr></thead>
<tbody id="spm-energy"></tbody>
<tbody><tr id="spm-energy-empty" class="sub" style="display:none"><td colspan="3">Keine Zählervariablen gefunden.</td></tr></tbody>
<tfoot><tr class="sum"><td>Summe</td><td class="r" id="spm-sum-energy"></td><td></td></tr></tfoot>
</table>
</div>
<div class="sub" id="spm-stand"></div>
</div>
<script>
var spmRows = {power: {}, energy: {}};
function spmText(el, t) { if (el.textContent !== t) { el.textContent = t; } }
function spmPatch(tbodyId, kind, list, withClass) {
    var tb = document.getElementById(tbodyId), map = spmRows[kind], seen = {}, ref = tb.firstChild;
    list.forEach(function (r) {
        var tr = map[r.id];
        if (!tr) {
            tr = document.createElement('tr');
            tr.innerHTML = '<td><span class="n"></span><div class="sub s"></div></td><td class="r v"></td><td class="r sub u"></td>';
            map[r.id] = tr;
        }
        seen[r.id] = true;
        spmText(tr.querySelector('.n'), r.device);
        var s = tr.querySelector('.s');
        spmText(s, r.sub);
        s.style.display = r.sub ? '' : 'none';
        spmText(tr.querySelector('.v'), r.value);
        spmText(tr.querySelector('.u'), r.updated);
        if (withClass && tr.className !== r.cls) { tr.className = r.cls; }
        if (tr !== ref) { tb.insertBefore(tr, ref); } else { ref = ref.nextSibling; }
    });
    Object.keys(map).forEach(function (k) {
        if (!seen[k]) {
            if (map[k].parentNode) { map[k].parentNode.removeChild(map[k]); }
            delete map[k];
        }
    });
    document.getElementById(tbodyId + '-empty').style.display = list.length ? 'none' : '';
}
function handleMessage(data) {
    var d;
    try { d = JSON.parse(data); } catch (e) { return; }
    if (!d || !d.power) { return; }
    spmPatch('spm-power', 'power', d.power, true);
    spmText(document.getElementById('spm-sum-label'), d.sumLabel);
    spmText(document.getElementById('spm-sum-power'), d.sumPower);
    var wrap = document.getElementById('spm-energy-wrap');
    wrap.style.display = d.showEnergy ? '' : 'none';
    if (d.showEnergy) {
        spmPatch('spm-energy', 'energy', d.energy, false);
        spmText(document.getElementById('spm-sum-energy'), d.sumEnergy);
    }
    spmText(document.getElementById('spm-stand'), d.stand);
}
handleMessage(__INIT__);
</script>
HTML;

        return str_replace('__INIT__', json_encode($data), $tpl);
    }

    private const RESCAN_SECONDS = 300;
    private const SORT_HOLD_SECONDS = 30;

    /**
     * Sortiert die Liste. Bei "Verbrauch absteigend" bleibt die Reihenfolge kurz stehen,
     * damit die Zeilen nicht bei jeder kleinen Wertänderung die Plätze tauschen.
     */
    private function SortHeld(array &$items, int $mode, string $key): void
    {
        if ($mode !== 0) {
            $this->SortItems($items, $mode, true);
            return;
        }

        $ids   = array_column($items, 'id');
        $saved = json_decode($this->GetBuffer('Order_' . $key), true);
        if (is_array($saved) && (time() - $saved['t']) < self::SORT_HOLD_SECONDS
            && count($saved['ids']) === count($ids) && !array_diff($ids, $saved['ids'])) {
            $pos = array_flip($saved['ids']);
            usort($items, fn($a, $b) => $pos[$a['id']] <=> $pos[$b['id']]);
            return;
        }

        $this->SortItems($items, 0, true);
        $this->SetBuffer('Order_' . $key, json_encode(['t' => time(), 'ids' => array_column($items, 'id')]));
    }

    private function GetItems(bool $force): array
    {
        $cached = json_decode($this->ReadAttributeString('Cache'), true);
        $age    = time() - $this->ReadAttributeInteger('CacheTime');

        if ($force || !is_array($cached) || $age > self::RESCAN_SECONDS) {
            $items = $this->Collect();
            $store = array_map(function ($i) {
                unset($i['value'], $i['updated']);
                return $i;
            }, $items);
            $this->WriteAttributeString('Cache', json_encode($store));
            $this->WriteAttributeInteger('CacheTime', time());
            return $items;
        }

        $items = [];
        foreach ($cached as $i) {
            if (!IPS_VariableExists($i['id'])) {
                return $this->GetItems(true);
            }
            $i['value']   = (float) GetValue($i['id']) * $i['factor'];
            $i['updated'] = IPS_GetVariable($i['id'])['VariableUpdated'];
            $items[]      = $i;
        }
        return $items;
    }

    /** Schickt neue Daten an die Kachel, aber nur, wenn sich etwas geändert hat. */
    private function UpdateTile(string $json): void
    {
        if ($this->GetBuffer('TileData') === $json) {
            return;
        }
        $this->SetBuffer('TileData', $json);
        try {
            $this->UpdateVisualizationValue($json);
        } catch (\Throwable $e) {
            // keine Kachel-Visualisierung verfügbar
        }
    }

    /** Daten für die Kachel: reine Texte pro Zeile, die Kachel aktualisiert damit nur einzelne Zellen. */
    private function BuildTileData(array $power, array $energy, float $totalPower, float $totalEnergy, int $active): string
    {
        $minPower  = $this->ReadPropertyFloat('MinPower');
        $highPower = $this->ReadPropertyFloat('HighPower');
        $hideStdby = $this->ReadPropertyBoolean('HideStandby');
        $showPath  = $this->ReadPropertyBoolean('ShowPath');

        $sub = function (array $p) use ($showPath): string {
            $s = $p['varName'] !== $p['device'] ? $p['varName'] : '';
            if ($showPath && $p['path'] !== '') {
                $s .= ($s !== '' ? ' · ' : '') . $p['path'];
            }
            return $s;
        };

        $powerRows = [];
        foreach ($power as $p) {
            $isOff = $p['value'] < $minPower;
            if ($isOff && $hideStdby) {
                continue;
            }
            $powerRows[] = [
                'id'      => (string) $p['id'],
                'device'  => $p['device'],
                'sub'     => $sub($p),
                'value'   => $this->FormatPower($p['value']),
                'updated' => date('d.m. H:i', $p['updated']),
                'cls'     => $p['value'] >= $highPower ? 'high' : ($isOff ? 'off' : 'on'),
            ];
        }

        $energyRows = [];
        foreach ($energy as $p) {
            $energyRows[] = [
                'id'      => (string) $p['id'],
                'device'  => $p['device'],
                'sub'     => $sub($p),
                'value'   => number_format($p['value'], 2, ',', '.') . ' kWh',
                'updated' => date('d.m. H:i', $p['updated']),
            ];
        }

        return json_encode([
            'power'      => $powerRows,
            'energy'     => $energyRows,
            'showEnergy' => $this->ReadPropertyBoolean('ShowEnergy'),
            'sumLabel'   => 'Gesamt (' . $active . ' aktiv)',
            'sumPower'   => $this->FormatPower($totalPower),
            'sumEnergy'  => number_format($totalEnergy, 2, ',', '.') . ' kWh',
            'stand'      => 'Stand: ' . date('d.m.Y H:i') . ' · Kachel v1.4',
        ]);
    }

    private function Refresh(bool $force): void
    {
        $items = $this->GetItems($force);

        $power  = array_values(array_filter($items, fn($i) => $i['kind'] === 'power'));
        $energy = array_values(array_filter($items, fn($i) => $i['kind'] === 'energy'));

        $sort = $this->ReadPropertyInteger('SortMode');
        $this->SortHeld($power, $sort, 'power');
        $this->SortHeld($energy, $sort, 'energy');

        $minPower = $this->ReadPropertyFloat('MinPower');

        $totalPower = 0.0;
        $active     = 0;
        foreach ($power as $p) {
            $totalPower += $p['value'];
            if ($p['value'] >= $minPower) {
                $active++;
            }
        }
        $totalEnergy = array_sum(array_column($energy, 'value'));

        $this->SetValue('TotalPower', round($totalPower, 1));
        $this->SetValue('TotalEnergy', round((float) $totalEnergy, 3));
        $this->SetValue('ActiveCount', $active);

        // HTML nur schreiben, wenn sich wirklich etwas geändert hat (verhindert unnötiges Neuladen/Flackern)
        $html = $this->RenderHTML($power, $energy, $totalPower, (float) $totalEnergy, $active);
        if ($this->GetValue('Overview') !== $html) {
            $this->SetValue('Overview', $html);
        }

        // Kachel: nur Werte schicken, die Seite bleibt unangetastet
        $this->UpdateTile($this->BuildTileData($power, $energy, $totalPower, (float) $totalEnergy, $active));
    }

    // ------------------------------------------------------------------
    // Erkennung
    // ------------------------------------------------------------------

    private function Collect(): array
    {
        $powerProfiles  = $this->SplitList($this->ReadPropertyString('PowerProfiles'));
        $energyProfiles = $this->SplitList($this->ReadPropertyString('EnergyProfiles'));
        $onlyInstances  = $this->ReadPropertyBoolean('OnlyInstanceVariables');
        $showEnergy     = $this->ReadPropertyBoolean('ShowEnergy');

        $exclude = [];
        foreach (json_decode($this->ReadPropertyString('ExcludeList'), true) ?: [] as $row) {
            if (!empty($row['ObjectID'])) {
                $exclude[(int) $row['ObjectID']] = true;
            }
        }

        $suffixCache = [];
        $items       = [];

        foreach (IPS_GetVariableList() as $id) {
            $var = IPS_GetVariable($id);
            if ($var['VariableType'] !== self::VT_FLOAT && $var['VariableType'] !== self::VT_INTEGER) {
                continue;
            }

            $parent = IPS_GetParent($id);
            if ($parent === $this->InstanceID || isset($exclude[$id]) || isset($exclude[$parent])) {
                continue;
            }
            if ($onlyInstances && !IPS_InstanceExists($parent)) {
                continue;
            }

            $profile = $var['VariableCustomProfile'] !== '' ? $var['VariableCustomProfile'] : $var['VariableProfile'];
            $unit    = $this->DetectUnit($var, $profile, $suffixCache);

            $kind   = null;
            $factor = 1.0;

            // Umrechnung auf W (Leistung) bzw. kWh (Zähler); mW/mWh kommen z. B. von Matter-Geräten
            $powerFactors  = ['mw' => 0.001, 'w' => 1.0, 'kw' => 1000.0];
            $energyFactors = ['mwh' => 0.000001, 'wh' => 0.001, 'kwh' => 1.0];

            if (isset($powerFactors[$unit])) {
                $kind   = 'power';
                $factor = $powerFactors[$unit];
            } elseif (isset($energyFactors[$unit])) {
                $kind   = 'energy';
                $factor = $energyFactors[$unit];
            } elseif ($profile !== '' && in_array($profile, $powerProfiles, true)) {
                $kind = 'power';
            } elseif ($profile !== '' && in_array($profile, $energyProfiles, true)) {
                $kind = 'energy';
            }

            if ($kind === null || ($kind === 'energy' && !$showEnergy)) {
                continue;
            }

            $varName = IPS_GetName($id);
            $isInst  = IPS_InstanceExists($parent);

            $items[] = [
                'id'      => $id,
                'kind'    => $kind,
                'factor'  => $factor,
                'value'   => (float) GetValue($id) * $factor,
                'device'  => $isInst ? IPS_GetName($parent) : $varName,
                'varName' => $varName,
                'path'    => $this->BuildPath($isInst ? $parent : $id),
                'updated' => $var['VariableUpdated'],
            ];
        }

        return $items;
    }

    /**
     * Ermittelt die Einheit (klein geschrieben, getrimmt) aus Profil-Suffix
     * bzw. - falls vorhanden - aus der Darstellung (Symcon 8+).
     */
    private function DetectUnit(array $var, string $profile, array &$cache): string
    {
        $suffix = '';

        if ($profile !== '') {
            if (!array_key_exists($profile, $cache)) {
                $cache[$profile] = IPS_VariableProfileExists($profile)
                    ? (string) IPS_GetVariableProfile($profile)['Suffix']
                    : '';
            }
            $suffix = $cache[$profile];
        }

        if ($suffix === '') {
            foreach (['VariableCustomPresentation', 'VariablePresentation'] as $key) {
                if (isset($var[$key]) && is_array($var[$key]) && isset($var[$key]['SUFFIX'])) {
                    $suffix = (string) $var[$key]['SUFFIX'];
                    break;
                }
            }
        }

        return strtolower(trim($suffix));
    }

    private function SplitList(string $list): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $list)), fn($s) => $s !== ''));
    }

    private function BuildPath(int $id): string
    {
        $parts = [];
        $p     = IPS_GetParent($id);
        while ($p > 0) {
            array_unshift($parts, IPS_GetName($p));
            $p = IPS_GetParent($p);
        }
        return implode(' › ', $parts);
    }

    private function SortItems(array &$items, int $mode, bool $dummy): void
    {
        usort($items, function ($a, $b) use ($mode) {
            switch ($mode) {
                case 1:
                    return strcasecmp($a['device'] . $a['varName'], $b['device'] . $b['varName']);
                case 2:
                    return strcasecmp($a['path'] . $a['device'], $b['path'] . $b['device']);
                default:
                    return $b['value'] <=> $a['value'];
            }
        });
    }

    // ------------------------------------------------------------------
    // Darstellung
    // ------------------------------------------------------------------

    private function FormatPower(float $w): string
    {
        if (abs($w) >= 1000) {
            return number_format($w / 1000, 2, ',', '.') . ' kW';
        }
        return number_format($w, 1, ',', '.') . ' W';
    }

    private function RenderHTML(array $power, array $energy, float $totalPower, float $totalEnergy, int $active): string
    {
        $minPower   = $this->ReadPropertyFloat('MinPower');
        $highPower  = $this->ReadPropertyFloat('HighPower');
        $hideStdby  = $this->ReadPropertyBoolean('HideStandby');
        $showPath   = $this->ReadPropertyBoolean('ShowPath');
        $showEnergy = $this->ReadPropertyBoolean('ShowEnergy');
        $e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

        $html  = '<style>
            .spm{font-family:inherit;color:inherit;width:100%}
            .spm table{width:100%;border-collapse:collapse;margin-bottom:14px}
            .spm th{text-align:left;font-size:.8em;opacity:.7;padding:4px 6px;border-bottom:2px solid rgba(128,128,128,.5)}
            .spm td{padding:5px 6px;border-bottom:1px solid rgba(128,128,128,.25);vertical-align:top}
            .spm .r{text-align:right;white-space:nowrap}
            .spm .sub{font-size:.75em;opacity:.6}
            .spm .off{opacity:.45}
            .spm .high{color:#e67e22;font-weight:bold}
            .spm .on{font-weight:bold}
            .spm .sum td{border-top:2px solid rgba(128,128,128,.5);font-weight:bold}
            .spm h4{margin:8px 0 4px 0}
        </style><div class="spm">';

        // --- Leistung ---
        $html .= '<h4>Aktuelle Leistung</h4><table><tr><th>Gerät</th><th class="r">Leistung</th><th class="r">Aktualisiert</th></tr>';
        $rows = 0;
        foreach ($power as $p) {
            $isOff = $p['value'] < $minPower;
            if ($isOff && $hideStdby) {
                continue;
            }
            $rows++;
            $cls = $p['value'] >= $highPower ? 'high' : ($isOff ? 'off' : 'on');
            $sub = $p['varName'] !== $p['device'] ? $e($p['varName']) : '';
            if ($showPath && $p['path'] !== '') {
                $sub .= ($sub !== '' ? ' · ' : '') . $e($p['path']);
            }
            $html .= '<tr class="' . $cls . '"><td>' . $e($p['device'])
                . ($sub !== '' ? '<div class="sub">' . $sub . '</div>' : '')
                . '</td><td class="r">' . $this->FormatPower($p['value'])
                . '</td><td class="r sub">' . date('d.m. H:i', $p['updated']) . '</td></tr>';
        }
        if ($rows === 0) {
            $html .= '<tr><td colspan="3" class="sub">Keine Leistungsvariablen gefunden.</td></tr>';
        }
        $html .= '<tr class="sum"><td>Gesamt (' . $active . ' aktiv)</td><td class="r">'
            . $this->FormatPower($totalPower) . '</td><td></td></tr></table>';

        // --- Zähler ---
        if ($showEnergy) {
            $html .= '<h4>Zählerstände</h4><table><tr><th>Gerät</th><th class="r">Zählerstand</th><th class="r">Aktualisiert</th></tr>';
            if (count($energy) === 0) {
                $html .= '<tr><td colspan="3" class="sub">Keine Zählervariablen gefunden.</td></tr>';
            }
            foreach ($energy as $p) {
                $sub = $p['varName'] !== $p['device'] ? $e($p['varName']) : '';
                if ($showPath && $p['path'] !== '') {
                    $sub .= ($sub !== '' ? ' · ' : '') . $e($p['path']);
                }
                $html .= '<tr><td>' . $e($p['device'])
                    . ($sub !== '' ? '<div class="sub">' . $sub . '</div>' : '')
                    . '</td><td class="r">' . number_format($p['value'], 2, ',', '.') . ' kWh'
                    . '</td><td class="r sub">' . date('d.m. H:i', $p['updated']) . '</td></tr>';
            }
            if (count($energy) > 0) {
                $html .= '<tr class="sum"><td>Summe</td><td class="r">' . number_format($totalEnergy, 2, ',', '.')
                    . ' kWh</td><td></td></tr>';
            }
            $html .= '</table>';
        }

        $html .= '<div class="sub">Stand: ' . date('d.m.Y H:i') . '</div></div>';
        return $html;
    }
}
