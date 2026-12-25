<?php
/** Schaubild der Linie: was gezeigt und bedient wird. Zeichnen, Pruefen und Senden macht schaubild.php. */
if (!function_exists('oc_config')) {
    $oc_sb = basename(dirname(__DIR__)) === 'plugins' ? dirname(__DIR__, 3) . '/html/plugins/' . basename(__DIR__) : dirname(__DIR__) . '/html';
    require_once $oc_sb . '/oc_lib.php';
}
if (PHP_SAPI !== 'cli' && realpath((string) $_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) { http_response_code(403); exit; }

if (!function_exists('oc_schaubild')) {

function oc_schaubild()
{
    oc_kein_abruf(true);
    $c = oc_config(false);
    $st = oc_state();
    $pr = oc_preise();
    $slots = $pr['slots'];
    $std = oc_stunden($slots);
    $jetzt = $st['hstart'];
    $b = array();
    foreach ($std as $ts => $ct) {
        if ($ts < $jetzt - 7200 || count($b) >= 48) { continue; }
        $netto = array();
        for ($q = $ts; $q < $ts + 3600; $q += 900) { if (isset($slots[$q]['net']) && $slots[$q]['net'] !== null) { $netto[] = (float) $slots[$q]['net']; } }
        $x = array('name' => date('G', $ts) === '0' ? schaubild_wochentag($ts, oc_schaubild_linie()) : date('G', $ts), 'text' => schaubild_wochentag($ts, oc_schaubild_linie()) . ' ' . date('H:i', $ts), 'wert' => $ct, 'jetzt' => $ts === $jetzt);
        if ($netto && $ct > 0) {
            $n = array_sum($netto) / count($netto);
            if ($n > 0 && $n < $ct) { $x['teile'] = array(array(oc_t('BILD.NETTO'), $n), array(oc_t('BILD.ABGABEN'), $ct - $n)); }
        }
        $b[] = $x;
    }
    $geteilt = $b && count(array_filter($b, function ($x) { return isset($x['teile']); })) === count($b);
    if (!$geteilt) { foreach ($b as $i => $x) { unset($b[$i]['teile']); } }
    $teile = array(array('art' => 'balken', 'id' => 'preise', 'titel' => oc_t('BILD.T_PREISE'), 'text' => oc_t('BILD.X_PREISE'), 'einheit' => 'ct/kWh', 'stellen' => 1, 'balken' => $b,
        'legende' => $geteilt ? array(oc_t('BILD.NETTO'), oc_t('BILD.ABGABEN')) : array(), 'leer' => oc_t('BILD.LEER_PREISE'),
        'linien' => array(array('name' => oc_t('BILD.R_CHEAP'), 'wert' => (float) $c['cheap'], 'art' => 'gut', 'regler' => 'cheap', 'zaehlen' => 'unter'),
                          array('name' => oc_t('BILD.R_EXPENSIVE'), 'wert' => (float) $c['expensive'], 'art' => 'schlecht', 'regler' => 'expensive')),
        'fenster' => array('regler' => 'window', 'wert' => (int) $c['window'], 'je' => 1)));
    $spuren = array();
    foreach (oc_fahrplan($st)['plan'] as $i => $r) {
        $s = array();
        foreach (isset($r['slots']) ? $r['slots'] : array() as $ts) {
            $k = count($s) - 1;
            if ($k >= 0 && $s[$k]['bis'] === (int) $ts) { $s[$k]['bis'] += 900; } else { $s[] = array('von' => (int) $ts, 'bis' => (int) $ts + 900, 'art' => 'gut'); }
        }
        if ($s || !empty($c['regeln'][$i]['aktiv'])) {
            $spuren[] = array('name' => isset($c['regeln'][$i]['name']) && $c['regeln'][$i]['name'] !== '' ? $c['regeln'][$i]['name'] : sprintf(oc_t('BILD.REGEL'), $i + 1), 'unter' => !empty($r['aktiv']) ? oc_t('BILD.LAEUFT') : '', 'strecken' => $s);
        }
    }
    if ($spuren) {
        $teile[] = array('art' => 'zeitleiste', 'id' => 'plan', 'titel' => oc_t('BILD.T_PLAN'), 'text' => oc_t('BILD.X_PLAN'), 'von' => $jetzt, 'bis' => $jetzt + 86400, 'jetzt' => time(), 'spuren' => $spuren);
    }
    $p = array();
    foreach (oc_history_read(60) as $z) { if (preg_match('/^[0-9]{8}\z/', $z[0]) === 1) { $p[] = array((int) strtotime($z[0] . ' 12:00'), $z[1]); } }
    if (count($p) > 1) {
        $teile[] = array('art' => 'verlauf', 'id' => 'tage', 'titel' => oc_t('BILD.T_TAGE'), 'einheit' => 'ct/kWh', 'stellen' => 1, 'luecke' => 130000, 'reihen' => array(array('name' => oc_t('BILD.MITTEL'), 'punkte' => $p)),
            'linien' => $c['fixed_price'] > 0 ? array(array('name' => oc_t('BILD.FEST'), 'wert' => (float) $c['fixed_price'])) : array());
    }
    $regler = array(
        array('id' => 'cheap', 'name' => oc_t('BILD.R_CHEAP'), 'einstellung' => true, 'art' => 'zahl', 'min' => 0, 'max' => 60, 'schritt' => 0.5, 'stellen' => 1, 'einheit' => 'ct/kWh', 'wert' => (float) $c['cheap'], 'hilfe' => oc_t('BILD.H_CHEAP')),
        array('id' => 'expensive', 'name' => oc_t('BILD.R_EXPENSIVE'), 'einstellung' => true, 'art' => 'zahl', 'min' => 0, 'max' => 100, 'schritt' => 0.5, 'stellen' => 1, 'einheit' => 'ct/kWh', 'wert' => (float) $c['expensive']),
        array('id' => 'window', 'name' => oc_t('BILD.R_WINDOW'), 'einstellung' => true, 'art' => 'ganz', 'min' => 1, 'max' => 12, 'einheit' => 'h', 'wert' => (int) $c['window'], 'hilfe' => oc_t('BILD.H_WINDOW')));
    foreach (oc_schaubild_befehle() as $b => $h) {
        $regler[] = array('id' => $b, 'name' => oc_t('BILD.B_' . strtoupper($b)), 'befehl' => $b, 'rueckmeldung' => false, 'http' => oc_schaubild_adresse($h, $c));
    }
    return array('stand' => $st['stand'] > 0 ? $st['stand'] : null, 'alt_ab' => 3600, 'hinweis' => !empty($st['demo']) ? oc_t('BILD.DEMO') : '', 'teile' => $teile, 'regler' => $regler);
}

function oc_schaubild_befehle() { return array('ansage' => 'say', 'ansage_morgen' => 'saytomorrow', 'testpush' => 'ptest'); }

function oc_schaubild_adresse($was, array $c)
{
    return 'http://' . oc_eigene_ip() . '/plugins/' . oc_paths()['plugin'] . '/index.php?token=' . rawurlencode((string) $c['aktionstoken']) . '&aktion=' . $was;
}

function oc_schaubild_speichern($block)
{
    $c = oc_config(false);
    $c['schaubild'] = $block;
    return oc_config_write($c) ? true : oc_t('BILD.F_SPEICHERN');
}

function oc_schaubild_einstellen($id, $wert)
{
    if (!in_array($id, array('cheap', 'expensive', 'window'), true)) { return oc_t('BILD.F_SPEICHERN'); }
    $c = oc_config(false);
    $c[$id] = $id === 'window' ? (int) $wert : (float) $wert;
    if (oc_wert_pruefen($id, $c[$id], oc_schranken()) !== '') { return sprintf(oc_t('EINST.SICH_WERT'), $id); }
    if ($c['cheap'] >= $c['expensive']) { return oc_t('EINST.SICH_SCHWELLEN'); }
    if (!oc_config_write($c)) { return oc_t('BILD.F_SPEICHERN'); }
    @unlink(oc_tmpdir() . '/state.json');
    return true;
}

function oc_schaubild_linie()
{
    static $L = null;
    if ($L !== null) { return $L; }
    $L = array(
        't' => 'oc_t',
        'titel' => 'Octopus Dynamic',
        'bild' => 'oc_schaubild',
        'cfg' => function () { return oc_config(false); },
        'speichern' => 'oc_schaubild_speichern',
        'einstellen' => 'oc_schaubild_einstellen',
        'befehle' => function () {
            $f = oc_bruecke_datei();
            if ($f === '') { return array(); }
            $z = require dirname($f) . '/befehle_zuordnung.php';
            foreach (oc_schaubild_befehle() as $b => $h) { $z['befehle'][$b]['tun'] = function ($w, $t) use ($h) { return oc_befehl_bruecke(oc_befehl_ausfuehren($h, 'web')); }; }
            return $z;
        },
        'sperre' => function ($befehl, $wert) {
            $c = oc_config(false);
            if (empty($c['enabled'])) { return oc_t('BILD.G_PLUGIN_AUS'); }
            return $befehl !== 'testpush' && (!isset($c['tts']['mode']) || $c['tts']['mode'] === 'aus') ? oc_t('BILD.G_ANSAGE_AUS') : '';
        },
    );
    return $L;
}

}
return oc_schaubild_linie();
