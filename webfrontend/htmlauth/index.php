<?php
/**
 * Octopus Dynamic - Bedienoberflaeche
 *
 * Reiter: Einstellungen | MQTT | Einbindung in Loxone | Kostenvergleich | Test | Logdateien
 *
 * Die Fassungsnummer steht hier bewusst NICHT. Sie kommt aus der
 * Plugindatenbank von LoxBerry, siehe oc_version() in oc_lib.php.
 *
 * WICHTIG: LBWeb::lbheader() setzt SDK-Globals (unter anderem $cfg aus
 * general.json als stdClass) und wuerde gleichnamige Plugin-Variablen
 * ueberschreiben - deshalb tragen hier ALLE Variablen ein oc_-Praefix.
 *
 * Kompatibel mit PHP 7.4 und PHP 8.x (LoxBerry 3.x/4.x).
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
ini_set('display_errors', '0');

/* ---- Bibliothek finden: installiert im html-Zweig, im Archiv daneben ----
 *
 * Welche Lage gilt, entscheidet der eigene Ablageort, nicht die Reihenfolge
 * der Versuche: liegt diese Datei unter <Wurzel>/webfrontend/htmlauth/
 * plugins/<ordner>, ist sie installiert, sonst liegt sie in einem
 * ausgepackten Archiv. Bis 1.1.11 wurden zwei Kandidaten der Reihe nach
 * probiert, der installierte VOR der eigenen Bibliothek - aus einem Archiv
 * unter / war das /html/plugins/htmlauth/oc_lib.php ab der Laufwerkswurzel,
 * und was dort lag, lief als Bibliothek (in WSL gemessen,
 * Pruefung-Spotpreis-Octopus-1.1.12, Fall C8; Bauart Spotpreis-Tibber
 * 0.9.19). */
$oc_ordner = basename(__DIR__);
if (basename(dirname(__DIR__)) === 'plugins' && basename(dirname(dirname(__DIR__))) === 'htmlauth') {
    $oc_kand = dirname(dirname(dirname(__DIR__))) . '/html/plugins/' . $oc_ordner . '/oc_lib.php';
} else {
    $oc_kand = dirname(__DIR__) . '/html/oc_lib.php';
}
if (is_file($oc_kand)) { require_once $oc_kand; }
if (!function_exists('oc_config')) {
    echo '<p>oc_lib.php nicht gefunden. Das Plugin ist unvollstaendig installiert.</p>';
    exit;
}

/* DIE OBERFLAECHE RUFT NICHTS AB (O2, seit 1.1.16).
 *
 * Ein Seitenaufruf meldet sich nie bei Kraken an und fragt energy-charts
 * nicht: angezeigt wird, was der Minutentakt in die Zwischenspeicher gelegt
 * hat. Bis 1.1.15 erzeugten drei Seitenaufrufe hintereinander 2, 1, 1
 * Anfragen an api.oeg-kraken.energy - je eine Anmeldung mit dem hinterlegten
 * Kennwort, auch bei "Plugin aktiv: Nein" -, und schwieg die Gegenstelle,
 * lud die Seite 30 s (Pruefbericht oberflaeche, Befund 2). Abrufen tun nur
 * der Takt und die ausdruecklichen Knoepfe im Reiter Test
 * (oc_test_ausfuehren() hebt den Schalter dort auf). */
oc_kein_abruf(true);

$oc_p = oc_paths();
if ($oc_p['home'] && file_exists($oc_p['home'] . '/libs/phplib/loxberry_system.php')) {
    require_once $oc_p['home'] . '/libs/phplib/loxberry_system.php';
    require_once $oc_p['home'] . '/libs/phplib/loxberry_web.php';
}

/* Eine Wache, einmal zugewiesen - und jeder Handler fragt sie.
 *
 * Vorher stand an elf Stellen $_SERVER['REQUEST_METHOD'] === 'POST'.
 * Das ist zweierlei: erstens elf Gelegenheiten, sich zu vertippen,
 * und zweitens greift es auf einen Schluessel zu, den es nicht immer gibt -
 * am PHP-CLI fehlt er, und PHP 8 meldet dann eine Warnung je Stelle, PHP 7.4
 * schweigt. Am Webserver ist der Schluessel immer da, der Unterschied fiel
 * also nur am Pruefstand auf; aber ein Wert, den man elfmal ungeprueft
 * liest, ist eine Wette.
 *
 * Und es ist die Form, die das Hauswerkzeug sicherung_verdrahtung.py
 * messen kann: es sucht nach 'if ($wache && isset($_POST[...]))' und prueft,
 * ob die Wache VOR dem Zweig zugewiesen wird. Eine undefinierte Variable
 * waere false - lautlos, und der Knopf taete nie etwas. */
$oc_ist_post = (isset($_SERVER['REQUEST_METHOD'])
                && $_SERVER['REQUEST_METHOD'] === 'POST');
$oc_gespeichert = false;
$oc_fehler      = array();   // alle Beanstandungen sammeln, nicht nur die letzte
/* Die Meldungsablage - das Gegenstueck zu $oc_fehler.
 *
 * SIE HAT BIS 1.0.9 GEFEHLT. Der Rueckspielzweig schrieb in
 * $oc_meldungen[], und diese Ablage wurde nirgends angelegt und nirgends
 * ausgegeben: gemessen mit einer Suche ueber die ganze Datei, GENAU EIN
 * Vorkommen, und das war das Schreiben. Ein erfolgreiches Zurueckspielen
 * meldete deshalb gar nichts - der Bediener drueckte den Knopf, und
 * sichtbar geschah nichts. */
$oc_meldungen   = array();
/* X-2 (Regeln/04): die Eingaben eines abgewiesenen Formulars und die Namen
 * der beanstandeten Felder - sie reisen mit der Einmalmeldung. */
$oc_eingaben    = array();
$oc_bean        = array();
/* Die erlaubten Werte des Fristfeldes: -1 fuer "keine Frist" und die
 * Stunden 0 bis 23. Als Text, weil das Formular Text liefert. */
$oc_stunden_wahl = array_merge(array('-1'), array_map('strval', range(0, 23)));
/* Ausgabe des Planer-Selbsttests. Der Handler dazu steht weiter unten bei
 * den anderen - hinter dem Wachposten, nicht davor. */
$oc_plantest = '';
$oc_hinweis     = '';
$oc_test_titel  = '';
$oc_test_text   = '';

/* Wer einen Reiter hinzufuegt, muss diese Positivliste mitziehen - sonst
   springt die Seite nach jedem Absenden zurueck auf Einstellungen. */
$oc_muster = '/^tab-(settings|schaubild|mqtt|loxone|costs|test|log)\z/';
$oc_tab = 'tab-settings';
if (preg_match($oc_muster, (string) (isset($_POST['activetab']) ? $_POST['activetab'] : ''))) {
    $oc_tab = $_POST['activetab'];
} elseif (isset($_GET['form']) && preg_match($oc_muster, 'tab-' . $_GET['form'])) {
    $oc_tab = 'tab-' . $_GET['form'];
}

$oc_cfg = oc_config();
$oc_zug = oc_zugang();

/* ==================================================================
 * Das Aktionstoken beim ERSTEN Oeffnen erzeugen
 * ==================================================================
 *
 * Bis 1.0.9 entstand es erst beim ersten Speichern. Das genuegte, solange
 * es nur die Adressen im Miniserver betraf. Seit 1.1.0 haengt auch das
 * FORMULARMERKMAL daran - und ohne Token gaebe es keines, der Wachposten
 * unten wiese jedes Formular ab, und niemand koennte je speichern.
 *
 * Danach wird es nur noch auf ausdruecklichen Wunsch neu gewuerfelt: es
 * steckt in den Adressen im Miniserver.
 */
/* STILL NUR BEI EINER NEUINSTALLATION (C5, seit 1.1.16; Regeln/05
 * "Selbstheilung entscheidet nach Inhalt").
 *
 * Bis 1.1.15 wurde hier bei JEDEM leeren Token still ein neues gewuerfelt -
 * auch wenn die Datei Einstellungen trug und nur das Token fehlte. Jede
 * Adresse im Miniserver bekam danach 403, und nichts stand im Protokoll
 * (Pruefbericht code, Befund 5). Heute heilt oc_config() eine Datei ohne
 * Token aus einer Zweitschrift mit Token. Kommt hier trotzdem kein Token an,
 * gibt es keine Zweitschrift, aus der es kaeme: dann entsteht ein neues -
 * still nur, wenn es noch gar keine Konfiguration gab (Lage 'vorgabe':
 * keine Datei oder "{}" ohne Zweitschrift), sonst mit einer Protokollzeile
 * und einem Hinweis ueber den Reitern. */
/* Begruendete Abweichung von Regeln/05 "neu nur, wenn der Schluessel fehlt" (Entscheidung des Hausherrn 24.11.2026,
 * Lade-Beanstandungen Punkt 1): ein LEERES Token erzeugt hier ein neues, weil das Formularmerkmal (oc_formtoken())
 * am Token haengt - ohne Token liesse sich kein Formular mehr absenden. Ein vorhandenes, auch formwidriges Token
 * bleibt (oc_config()). */
if ((string) $oc_cfg['aktionstoken'] === '') {
    $oc_cfg['aktionstoken'] = oc_token_erzeugen();
    $oc_tok_geschrieben = oc_config_write($oc_cfg);
    $oc_cfg = oc_config();
    if (oc_konfig_lage() !== 'vorgabe') {
        oc_log('Aktionstoken fehlte in der Konfiguration (Lage: ' . oc_konfig_lage()
            . '), und keine Zweitschrift trug eines - ein NEUES wurde erzeugt'
            . ($oc_tok_geschrieben ? '' : ', liess sich aber nicht speichern')
            . '. Die Adressen im Miniserver muessen es tragen.');
        $oc_fehler[] = oc_t('MELDUNG.TOKEN_STILL_NEU');
    }
}
$oc_fmt = oc_formtoken($oc_cfg);

/* ==================================================================
 * Der Wachposten - EINE Pruefung am Eingang, nicht eine je Handler
 * ==================================================================
 *
 * Bis 1.0.9 hatte dieses Plugin gar keine: gemessen mit einer Suche ueber
 * den ganzen webfrontend-Zweig, kein 'formtoken', kein 'fmt', kein
 * 'hash_hmac'. Eine fremde Seite konnte im angemeldeten Browser einen
 * Preisabruf, ein MQTT-Senden oder eine Sprachansage ausloesen - es
 * genuegte ein Formular, das auf diese Adresse zeigt.
 *
 * WARUM AM EINGANG UND NICHT JE HANDLER: einen einzelnen Handler kann man
 * beim Erweitern vergessen, den Eingang nicht. Faellt die Pruefung durch,
 * wird $_POST GELEERT - danach laeuft kein Zweig mehr an, ohne dass jeder
 * einzelne davon wissen muesste.
 *
 * Der aktive Reiter bleibt stehen: die Meldung soll dort erscheinen, wo
 * der Bediener gerade war.
 */
if ($oc_ist_post && !oc_formtoken_ok($oc_cfg)) {
    $oc_fehler[] = oc_t('MELDUNG.CSRF');
    oc_log('Ein Formular ohne gueltiges Merkmal wurde abgewiesen.');
    $oc_behalten = isset($_POST['activetab']) ? $_POST['activetab'] : null;
    $_POST = array();
    if ($oc_behalten !== null) { $_POST['activetab'] = $oc_behalten; }
}

/* ==================================================================
 * DIE HANDLER STEHEN VOR lbheader() - DAS IST BAUVORSCHRIFT
 * ==================================================================
 *
 * Stand der Kopf davor, war er beim Aufruf von header() schon
 * geschrieben - "Cannot modify header information", und der Knopf
 * "Einstellungen sichern" lieferte eine Seite mit angehaengtem JSON
 * statt einer Datei.
 *
 * Am PHP-CLI ist das unsichtbar: header() ist dort wirkungslos und
 * headers_sent() immer falsch. Und wer OHNE gueltiges Formularmerkmal
 * misst, wird vom Wachposten abgewiesen, bevor der Handler anlaeuft.
 * Beides hat den Fehler lange verdeckt.
 *
 * Reihenfolge: Bibliothek, Konfiguration, Wachposten, Reiterwahl,
 * ALLE Handler samt Downloads, dann erst lbheader(), dann HTML.
 * ================================================================== */
/* ================= Selbsttest des Planers =================
 * Er rechnet nur, spricht mit niemandem und braucht keine Preise. */
if ($oc_ist_post && isset($_POST['plantest'])) {
    list($oc_pt_n, $oc_pt_f, $oc_plantest) = plan_selbsttest();
    $oc_tab = 'tab-test';
}

/* ================= Schaubild (schaubild.php, schaubild_linie.php) ================= */
$oc_sb = require __DIR__ . '/schaubild_linie.php';
$oc_sb_felder = '<input data-role="none" type="hidden" name="fmt" value="' . oc_e($oc_fmt) . '"><input data-role="none" type="hidden" name="activetab" value="tab-schaubild">';
if (!$oc_ist_post) { schaubild_abruf($oc_sb, $oc_sb_felder); }
if ($oc_ist_post && isset($_POST['action']) && $_POST['action'] === 'schaubild') {
    list($oc_sb_ok, $oc_sb_satz) = schaubild_absenden($oc_sb, $_POST);
    if ($oc_sb_ok) { $oc_meldungen[] = oc_e($oc_sb_satz); } else { $oc_fehler[] = oc_e($oc_sb_satz); }
    $oc_tab = 'tab-schaubild';
}

/* ================= Loxone-Vorlage herunterladen ================= */
if ($oc_ist_post && isset($_POST['download'])) {
    /* Feste Liste der Arten. Gruppe 5 / MQTT (1.1.26, Entwurf oc 2.6, E10): die MQTT-Importvorlage
     * 'mqtt_in' entfaellt; bis 1.1.25 ergab jede unbekannte Art sie. Jetzt wird eine unbekannte Art
     * abgewiesen und gemeldet (Hausstandard "Eingaben abweisen, nicht stillschweigend zurechtbiegen"). */
    $oc_art = is_string($_POST['download']) ? (string) $_POST['download'] : '';
    $oc_vl = in_array($oc_art, array('http_in', 'vq_befehle'), true) ? oc_vorlage($oc_art) : null;
    if (is_array($oc_vl)) {
        list($oc_name, $oc_inhalt) = $oc_vl;
        while (ob_get_level() > 0) { @ob_end_clean(); }
        header('Content-Type: application/x-download');
        /* Die Anfuehrungszeichen um den Dateinamen sind Pflicht: ohne sie bricht jeder Name, der ein
         * Leerzeichen enthaelt. */
        header('Content-Disposition: attachment; filename="' . $oc_name . '"');
        header('Content-Length: ' . strlen($oc_inhalt));
        echo $oc_inhalt;
        exit;
    }
    $oc_fehler[] = oc_t('LOX.DL_UNBEKANNT');
    $oc_tab = 'tab-loxone';
}

/* ---------- Vorlage der MQTT-Befehle (Gruppe 5 / MQTT, 1.1.26) ----------
 * Eigener Ausgang "Octopus Dynamic MQTT-Befehle" aus der Tabelle der Befehlsbruecke (bb_vorlage(),
 * oc_befehle_vorlage()). Liest nur. */
if ($oc_ist_post && isset($_POST['vorlage_bb'])) {
    $oc_bv = oc_befehle_vorlage();
    if (is_array($oc_bv)) {
        while (ob_get_level() > 0) { @ob_end_clean(); }
        header('Content-Type: application/x-download');
        header('Content-Disposition: attachment; filename="' . $oc_bv[0] . '"');
        header('Content-Length: ' . strlen($oc_bv[1]));
        echo $oc_bv[1];
        exit;
    }
    $oc_fehler[] = oc_t('BEFEHL.FEHLER_VORLAGE');
    $oc_tab = 'tab-loxone';
}

/* ================= Protokoll leeren ================= */
if ($oc_ist_post && isset($_POST['clearlog'])) {
    @mkdir(dirname($oc_p['log']), 0775, true);
    // Ueber oc_log_setzen(): dieselbe Sperre wie beim Kuerzen im Cron-Lauf,
    // damit sich Leeren und Anhaengen nicht in die Quere kommen.
    oc_log_setzen($oc_p['log'], '[' . date('Y-m-d H:i:s') . "] Protokoll geleert (Oberflaeche)\n");
    $oc_tab = 'tab-log';
}

/* ================= Testaktionen ================= */
if ($oc_ist_post && isset($_POST['test'])) {
    require_once __DIR__ . '/oc_test.php';
    list($oc_test_titel, $oc_test_text) = oc_test_ausfuehren((string) $_POST['test']);
    $oc_tab = 'tab-test';
}
/* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): die Knoepfe "Testansage an Ziel n" schicken ansage_test_ziel=n - es spricht
 * nur dieses Ziel; der bisherige Knopf spricht an alle Ziele gleichzeitig. Eine unbrauchbare Nummer spricht nichts. */
/* 1.1.47: Testmeldung an SignalBot (Knopf unter den Ansage-Regeln). */
if ($oc_ist_post && isset($_POST['meld_test'])) {
    list($meld_ok, $meld_satz) = oc_meld_test();
    if ($meld_ok) { $oc_test_titel = meld_t('TITEL', oc_meld_k()); $oc_test_text = $meld_satz; } else { $oc_test_titel = meld_t('TITEL', oc_meld_k()); $oc_test_text = $meld_satz; }
    $oc_tab = 'tab-test';
}
if ($oc_ist_post && (isset($_POST['ansage_test']) || isset($_POST['ansage_test_ziel']))) {
    require_once __DIR__ . '/oc_test.php';
    $oc_tk = oc_ansage_k();
    $oc_tnur = (isset($_POST['ansage_test_ziel']) && oc_mit_zielen()) ? ansage_test_ziel($_POST) : 0;
    if (isset($_POST['ansage_test_ziel']) && $oc_tnur === 0) {
        $oc_tr = array('stand' => 0, 'kennung' => 'ZIEL_UNBEKANNT|-', 'art' => '-', 'http' => 0, 'zeile' => '', 'zeichen' => 0);
    } elseif ($oc_tnur >= 1) {
        $oc_tr = ansage_testansage(oc_ansage_vor_ort(), $oc_tk, $oc_tnur);
    } else {
        $oc_tr = oc_say_ergebnis(oc_test_say_text(false));
    }
    oc_log('Testansage' . ($oc_tnur >= 1 ? ' an Ziel ' . $oc_tnur : '') . ': ' . ansage_kurz($oc_tr));
    list($oc_test_titel, $oc_test_text) = oc_test_say_zeigen($oc_tr);
    $oc_tab = 'tab-test';
}

/* ================= Zugangsdaten speichern ================= */
if ($oc_ist_post && isset($_POST['save_zugang'])) {
    /* NICHTS MEHR ENTFERNEN (Nr. 19, B-Nachzug 01.10.2026).
     *
     * Bis 1.1.18 strich $oc_saeubern Steuerzeichen und Anfuehrungszeichen
     * still heraus: 'A-12"34AB' wurde 'A-1234AB' und gespeichert. Jetzt wird
     * nur Leerraum am Rand abgeschnitten; ein Steuer- oder
     * Anfuehrungszeichen macht die Angabe unbrauchbar, und dann wird NICHTS
     * gespeichert (Entscheidung 16).
     *
     * Die Geschichte davor:
     *
     * Bis 1.1.3 strich diese Funktion auch den Apostroph, und sie lief
     * ueber die E-Mail-Adresse. Gemessen an einer Adresse mit Apostroph
     * im lokalen Teil: das Zeichen fiel weg, und weil das Ergebnis eine
     * GUELTIGE Adresse ist, bestand sie danach die Pruefung und wurde
     * gespeichert - ohne ein Wort. Die Kraken-Anmeldung scheiterte
     * danach dauerhaft, und im Reiter Test stand trotzdem ein Haken bei
     * der Zeile 'E-Mail hinterlegt'. Der Apostroph ist im lokalen Teil
     * einer Adresse zulaessig; was nicht ins Muster passt, wird
     * abgewiesen und gemeldet, nicht stillschweigend beschnitten.
     *
     * Das Anfuehrungszeichen bleibt draussen: es hat in keiner der drei
     * Angaben etwas verloren und wuerde die JSON-Ablage belasten. */
    $oc_zroh = function ($k) {
        if (!isset($_POST[$k])) { return ''; }
        return is_array($_POST[$k]) ? "\0" : trim((string) $_POST[$k]);
    };
    $oc_zfalsch = function ($s, $max) {
        return $s === "\0" || strlen($s) > $max || preg_match('/[\x00-\x1F\x7F"]/', $s);
    };
    $oc_mail  = $oc_zroh('z_email');
    $oc_konto = $oc_zroh('z_konto');
    $oc_zabweis = false;
    // Ein leeres Passwortfeld loescht NICHTS - sonst stuende irgendwann ein
    // Benutzername ohne Passwort in der Datei, und das sieht man von aussen nicht.
    $oc_pw = (isset($_POST['z_passwort']) && !is_array($_POST['z_passwort'])) ? (string) $_POST['z_passwort'] : '';
    if ($oc_pw === '') { $oc_pw = $oc_zug['passwort']; }
    /* Nr. 19: ein Passwortfeld als Liste (z_passwort[]=x) wurde bis 1.1.18 zu
     * "Array" - mit PHP-Warnung - und als Passwort gespeichert. */
    if (isset($_POST['z_passwort']) && is_array($_POST['z_passwort'])) {
        $oc_fehler[] = sprintf(oc_t('MELDUNG.WAHL_ABGEWIESEN'), 'z_passwort', '[]');
        $oc_bean[] = 'z_passwort';
        $oc_zabweis = true;
    }

    if ($oc_mail !== '' && ($oc_zfalsch($oc_mail, 200) || !oc_email_gueltig($oc_mail))) {
        $oc_fehler[] = oc_t('MELDUNG.MAIL_UNGUELTIG');
        $oc_bean[] = 'z_email';
        $oc_zabweis = true;
    }
    // Die Form der Kundennummer ist bekannt: A- gefolgt von Ziffern und/oder
    // Buchstaben. Was nicht passt, wird abgewiesen statt zurechtgebogen.
    if ($oc_konto !== '' && ($oc_zfalsch($oc_konto, 40) || !oc_konto_gueltig($oc_konto))) {
        $oc_fehler[] = oc_t('MELDUNG.KONTO_UNGUELTIG');
        $oc_bean[] = 'z_konto';
        $oc_zabweis = true;
    }
    if (isset($_POST['zugang_loeschen'])) {
        $oc_mail = ''; $oc_pw = ''; $oc_konto = '';
    } elseif ($oc_zabweis) {
        // Nr. 16: abgewiesen - nichts gespeichert, auch nicht die richtigen Angaben.
        $oc_fehler[] = oc_t('MELDUNG.NICHTS_GESPEICHERT');
    }
    /* Entschieden wird an den Beanstandungen DIESES Formulars. Bis 1.1.18
     * stand hier !$oc_fehler - eine Meldung von weiter oben (etwa "Token
     * fehlte, neu erzeugt") hielt das Speichern still auf. */
    if (!$oc_zabweis || isset($_POST['zugang_loeschen'])) {
        if (oc_zugang_write($oc_mail, $oc_pw, $oc_konto)) {
            $oc_hinweis = isset($_POST['zugang_loeschen'])
                ? oc_t('MELDUNG.ZUGANG_GELOESCHT') : oc_t('MELDUNG.ZUGANG_GESPEICHERT');
            $oc_zug = oc_zugang();
        } else {
            $oc_fehler[] = str_replace('%F%', oc_e($oc_p['zugang']), oc_t('MELDUNG.ZUGANG_FEHLER'));
            // Nicht gespeichert: auch dann bleiben die Eingaben stehen (X-2).
            $oc_eingaben = oc_eingaben_sammeln('save_zugang', array());
        }
    }
    /* X-2: abgewiesen - E-Mail und Kundennummer reisen zurueck ins Formular,
     * das Passwort nie. */
    if ($oc_bean && !isset($_POST['zugang_loeschen'])) {
        $oc_eingaben = oc_eingaben_sammeln('save_zugang', $oc_bean);
    }
    $oc_tab = 'tab-settings';
}

/* ================= Einstellungen speichern ================= */
if ($oc_ist_post && isset($_POST['save']) && !isset($_POST['meld_test'])) {     // 1.1.47: der Knopf Testmeldung (im selben Formular) speichert nicht
    /* ABWEISEN STATT VERBIEGEN (O3, O6; seit 1.1.16).
     *
     * Bis 1.1.15 wurde jede unbrauchbare Eingabe still zurechtgebogen und
     * gespeichert. Gemessen mit zwoelf Faellen (Pruefbericht oberflaeche,
     * Befund 3): alle zwoelf verbogen, keine Beanstandung, "Einstellungen
     * gespeichert" - "1;2" wurde Zone 12, "abc" wurde der Werkswert 20 statt
     * der bisherigen 25, 2.5 wurde 2, 150 wurde 100, "de-DE" wurde "dede".
     * Eine Regel mit Beanstandung stand trotzdem in der Datei (Befund 6).
     *
     * Jetzt: jeder unbrauchbare Wert wird mit Feld und Grenzen gemeldet, und
     * dann wird NICHTS gespeichert - der bisherige Stand bleibt ganz, nie der
     * Werkswert. Die Grenzen sind dieselben wie in oc_schranken() und
     * oc_config(). Ein Feld, das gar nicht im Formular stand, behaelt still
     * seinen bisherigen Wert; ein leeres Pflichtfeld ist unbrauchbar. Seit dem
     * B-Nachzug (01.10.2026, Entscheidung 16) halten auch die fehlenden
     * Feldnamen und der fehlende Pfad einer Quelle das Speichern auf - bis
     * 1.1.18 standen sie nur als Hinweis da, und der Rest wurde gespeichert. */
    $oc_abweis = array();
    $oc_roh = function ($k, $i = null) {
        if (!isset($_POST[$k])) { return null; }
        $v = $_POST[$k];
        if ($i !== null) {
            if (!is_array($v) || !isset($v[$i])) { return null; }
            $v = $v[$i];
        }
        return is_array($v) ? "\0" : trim((string) $v);
    };
    $oc_pruef = function ($name, $v, $bisher, $min, $max, $ganz) use (&$oc_abweis, &$oc_bean) {
        if ($v === null) { return $bisher; }
        $t = str_replace(',', '.', $v);
        $gut = ($v !== '' && $v !== "\0" && is_numeric($t)
                && (!$ganz || preg_match('/^-?[0-9]+$/', $v))
                && (float) $t >= (float) $min && (float) $t <= (float) $max);
        if (!$gut) {
            $oc_bean[] = $name;
            $oc_abweis[] = sprintf(oc_t('MELDUNG.WERT_ABGEWIESEN'), oc_e($name),
                oc_e($v === "\0" ? '[]' : $v), oc_e((string) $min), oc_e((string) $max),
                oc_t($ganz ? 'MELDUNG.GANZE_ZAHL' : 'MELDUNG.ZAHL'));
            return $bisher;
        }
        return $ganz ? (int) $v : (float) $t;
    };
    $oc_z = function ($k, $bisher, $min, $max) use ($oc_roh, $oc_pruef) {
        return $oc_pruef($k, $oc_roh($k), $bisher, $min, $max, false);
    };
    $oc_g = function ($k, $bisher, $min, $max) use ($oc_roh, $oc_pruef) {
        return $oc_pruef($k, $oc_roh($k), $bisher, $min, $max, true);
    };
    /* Eine Auswahl aus einer festen Liste: ein fremder Wert ist unbrauchbar. */
    $oc_wahl = function ($name, $v, $bisher, $liste) use (&$oc_abweis, &$oc_bean) {
        if ($v === null) { return $bisher; }
        if (!in_array($v, $liste, true)) {
            $oc_bean[] = $name;
            $oc_abweis[] = sprintf(oc_t('MELDUNG.WAHL_ABGEWIESEN'), oc_e($name), oc_e($v === "\0" ? '[]' : $v));
            return $bisher;
        }
        return $v;
    };
    /* Ein Text: Steuerzeichen und Anfuehrungszeichen werden nicht mehr still
     * entfernt, sondern abgewiesen. Nr. 19 (B-Nachzug 01.10.2026): ebenso,
     * was oc_config() beim Lesen veraendern wuerde - doppelte Leerzeichen
     * fasst oc_text() zusammen, und "Wallbox  Garage" stand bis 1.1.18
     * gespeichert und danach als "Wallbox Garage" da. */
    $oc_text = function ($name, $v, $bisher, $max, $mit_apostroph) use (&$oc_abweis, &$oc_bean) {
        if ($v === null) { return $bisher; }
        $muster = $mit_apostroph ? '/[\x00-\x1F\x7F"\']/u' : '/[\x00-\x1F\x7F"]/u';
        $laenge = function_exists('mb_strlen') ? mb_strlen($v, 'UTF-8') : strlen($v);
        if ($v === "\0" || preg_match($muster, $v) || $laenge > $max || oc_text($v, $max) !== $v) {
            $oc_bean[] = $name;
            $oc_abweis[] = sprintf(oc_t('MELDUNG.TEXT_ABGEWIESEN'), oc_e($name), $max);
            return $bisher;
        }
        return $v;
    };
    $oc_neu = $oc_cfg;
    $oc_neu['enabled']        = isset($_POST['enabled']) ? 1 : 0;
    $oc_neu['demo']           = isset($_POST['demo']) ? 1 : 0;
    $oc_neu['demo_aufschlag'] = $oc_z('demo_aufschlag', $oc_cfg['demo_aufschlag'], 0, 100);
    $oc_neu['demo_vat']       = $oc_z('demo_vat', $oc_cfg['demo_vat'], 0, 30);
    $oc_neu['cheap']          = $oc_z('cheap', $oc_cfg['cheap'], 0, 200);
    $oc_neu['expensive']      = $oc_z('expensive', $oc_cfg['expensive'], 0, 400);
    $oc_neu['window']         = $oc_g('window', $oc_cfg['window'], 1, 12);
    $oc_neu['profil_ein'] = $oc_wahl('profil_ein', $oc_roh('profil_ein'), $oc_cfg['profil_ein'],
        array('aus', 'absolut', 'relativ', 'beides'));
    // ---- Schaltregeln ----
    $oc_neu['regeln'] = array();
    for ($oc_i = 0; $oc_i < OC_REGELN; $oc_i++) {
        $oc_alt = $oc_cfg['regeln'][$oc_i];
        $oc_rn = function ($feld, $min, $max, $ganz) use ($oc_i, $oc_roh, $oc_pruef, $oc_alt) {
            return $oc_pruef($feld . '[' . $oc_i . ']', $oc_roh($feld, $oc_i),
                $oc_alt[substr($feld, 2)], $min, $max, $ganz);
        };
        $oc_frist = $oc_wahl('r_frist[' . $oc_i . ']', $oc_roh('r_frist', $oc_i), (string) $oc_alt['frist'],
            $oc_stunden_wahl);
        $oc_neu['regeln'][$oc_i] = array(
            'aktiv' => $oc_roh('r_aktiv', $oc_i) !== null ? 1 : 0,
            // Der Name landet im Kommentar der Loxone-Vorlage.
            'name' => $oc_text('r_name[' . $oc_i . ']', $oc_roh('r_name', $oc_i), $oc_alt['name'], 40, false),
            'art' => $oc_wahl('r_art[' . $oc_i . ']', $oc_roh('r_art', $oc_i), $oc_alt['art'], oc_regel_arten()),
            'n' => $oc_rn('r_n', 1, 12, true),
            'von' => $oc_rn('r_von', 0, 23, true),
            'bis' => $oc_rn('r_bis', 0, 23, true),
            'horizont' => $oc_rn('r_horizont', 1, 48, true),
            'schwelle' => $oc_rn('r_schwelle', -100, 200, false),
            'prozent' => $oc_rn('r_prozent', 0, 90, true),
            'neg' => $oc_roh('r_neg', $oc_i) !== null ? 1 : 0,
            // ---- Fahrplaner ----
            'rang' => $oc_rn('r_rang', 1, 99, true),
            'leistung' => $oc_rn('r_leistung', 0, 100, false),
            'energie' => $oc_rn('r_energie', 0, 500, false),
            'frist' => (int) $oc_frist,
            'pv_sperre' => $oc_rn('r_pv_sperre', 0, 500, false),
            'soc_min' => $oc_rn('r_soc_min', 0, 100, true),
            'soc_max' => $oc_rn('r_soc_max', 0, 100, true),
            // ---- Taktschutz ----
            'min_lauf' => $oc_rn('r_min_lauf', 0, 720, true),
            'min_pause' => $oc_rn('r_min_pause', 0, 720, true),
        );
        $oc_rw = $oc_neu['regeln'][$oc_i];
        // O6: eine beanstandete Regel wird nicht gespeichert - gar nichts wird es.
        if ($oc_rw['aktiv'] && $oc_rw['energie'] > 0 && $oc_rw['leistung'] <= 0) {
            $oc_abweis[] = sprintf(oc_t('REGEL.FEHLER_ENERGIE_OHNE_LEISTUNG'), $oc_i + 1);
            $oc_bean[] = 'r_energie[' . $oc_i . ']';
            $oc_bean[] = 'r_leistung[' . $oc_i . ']';
        }
        if ($oc_rw['soc_min'] > 0 && $oc_rw['soc_max'] > 0
            && $oc_rw['soc_min'] >= $oc_rw['soc_max']) {
            $oc_abweis[] = sprintf(oc_t('REGEL.FEHLER_SOC_REIHE'), $oc_i + 1);
            $oc_bean[] = 'r_soc_min[' . $oc_i . ']';
            $oc_bean[] = 'r_soc_max[' . $oc_i . ']';
        }
    }
    // ---- Fahrplaner, global ----
    /* Die Schranken sind dieselben wie in oc_schranken() - stuenden hier
     * andere Zahlen, gaebe es zwei Wahrheiten, und der Selbsttest im Reiter
     * Test meldet genau das. */
    $oc_neu['budget_kw'] = $oc_z('budget_kw', $oc_cfg['budget_kw'], 0, 200);
    $oc_neu['pv_bonus'] = $oc_z('pv_bonus', $oc_cfg['pv_bonus'], 0, 100);
    $oc_neu['pv_schwelle'] = $oc_g('pv_schwelle', $oc_cfg['pv_schwelle'], 1, 100000);
    $oc_neu['budget2_kw'] = $oc_z('budget2_kw', $oc_cfg['budget2_kw'], 0, 200);
    $oc_neu['budget2_von'] = $oc_g('budget2_von', $oc_cfg['budget2_von'], 0, 23);
    $oc_neu['budget2_bis'] = $oc_g('budget2_bis', $oc_cfg['budget2_bis'], 0, 23);
    $oc_neu['hysterese'] = isset($_POST['hysterese']) ? 1 : 0;
    $oc_neu['verbrauch_quelle'] = $oc_wahl('verbrauch_quelle', $oc_roh('verbrauch_quelle'),
        $oc_cfg['verbrauch_quelle'], array('', 'objekt', 'liste'));
    $oc_neu['verbrauch_einheit'] = $oc_wahl('verbrauch_einheit', $oc_roh('verbrauch_einheit'),
        $oc_cfg['verbrauch_einheit'], array('wh', 'w', 'kw'));
    $oc_neu['pv_quelle'] = $oc_wahl('pv_quelle', $oc_roh('pv_quelle'), $oc_cfg['pv_quelle'],
        array('', 'forecast_solar', 'objekt', 'liste'));
    $oc_neu['pv_einheit'] = $oc_wahl('pv_einheit', $oc_roh('pv_einheit'), $oc_cfg['pv_einheit'],
        array('wh', 'w', 'kw'));
    foreach (array('pv_url' => 500, 'pv_pfad' => 200, 'pv_zeitfeld' => 200, 'pv_wertfeld' => 200,
                   'soc_url' => 500, 'soc_pfad' => 200, 'verbrauch_url' => 500, 'verbrauch_pfad' => 200,
                   'verbrauch_zeitfeld' => 200, 'verbrauch_wertfeld' => 200) as $oc_f2 => $oc_max) {
        $oc_neu[$oc_f2] = $oc_text($oc_f2, $oc_roh($oc_f2), $oc_cfg[$oc_f2], $oc_max, true);
    }
    /* EINE BEANSTANDETE ADRESSE WIRD ABGEWIESEN, NICHT UEBERNOMMEN. Bis
     * 1.1.3 gespeichert und beanstandet, bis 1.1.15 zurueckgesetzt und der
     * Rest gespeichert; jetzt wie jeder andere unbrauchbare Wert. */
    foreach (array('pv_url', 'soc_url', 'verbrauch_url') as $oc_f2) {
        if ($oc_neu[$oc_f2] === '' || preg_match('#^https?://#i', $oc_neu[$oc_f2])) { continue; }
        $oc_abweis[] = sprintf(oc_t('PLAN.FEHLER_URL'), $oc_f2 === 'verbrauch_url'
            ? oc_t('VERB.L_URL') : oc_t('PLAN.L_' . strtoupper($oc_f2)));
        $oc_neu[$oc_f2] = $oc_cfg[$oc_f2];   // den bisherigen Stand behalten
        $oc_bean[] = $oc_f2;
    }
    /* NR. 16 (B-Nachzug 01.10.2026): fehlende Feldnamen und ein fehlender
     * Pfad sind eine Beanstandung wie jede andere - NICHTS wird gespeichert,
     * das leere Feld ist markiert, die Eingaben kommen zurueck (X-2). Bis
     * 1.1.18 standen beide Saetze nur in $oc_fehler, und der Rest wurde
     * gespeichert. Die Meldung nennt den Abschnitt: dieselben Saetze gelten
     * fuer die PV-Prognose und fuer den echten Verbrauch. */
    foreach (array('verbrauch' => oc_t('VERB.H_TITEL'), 'pv' => oc_t('PLAN.L_PV_QUELLE')) as $oc_qa => $oc_qt) {
        $oc_q = $oc_neu[$oc_qa . '_quelle'];
        if ($oc_q === 'liste') {
            $oc_qleer = array();
            foreach (array('_zeitfeld', '_wertfeld') as $oc_qf) {
                if ($oc_neu[$oc_qa . $oc_qf] === '') { $oc_qleer[] = $oc_qa . $oc_qf; }
            }
            if ($oc_qleer) {
                $oc_abweis[] = $oc_qt . ': ' . oc_t('PLAN.FEHLER_FELDNAMEN');
                foreach ($oc_qleer as $oc_qf) { $oc_bean[] = $oc_qf; }
            }
        }
        if ($oc_q !== '' && $oc_q !== 'forecast_solar' && $oc_neu[$oc_qa . '_pfad'] === '') {
            $oc_abweis[] = $oc_qt . ': ' . oc_t('PLAN.FEHLER_PFAD');
            $oc_bean[] = $oc_qa . '_pfad';
        }
    }
    if ($oc_neu['cheap'] >= $oc_neu['expensive']) {
        $oc_abweis[] = oc_t('MELDUNG.SCHWELLEN');
        $oc_bean[] = 'cheap';
        $oc_bean[] = 'expensive';
    }
    $oc_neu['co2_enabled']    = isset($_POST['co2_enabled']) ? 1 : 0;
    $oc_neu['co2_clean']      = $oc_z('co2_clean', $oc_cfg['co2_clean'], 0, 1000);

    $oc_neu['fixed_price']      = $oc_z('fixed_price', $oc_cfg['fixed_price'], 0, 200);
    $oc_neu['fix_grund']        = $oc_z('fix_grund', $oc_cfg['fix_grund'], 0, 500);
    $oc_neu['dyn_grund']        = $oc_z('dyn_grund', $oc_cfg['dyn_grund'], 0, 500);
    $oc_neu['fix_sofortbonus']  = $oc_z('fix_sofortbonus', $oc_cfg['fix_sofortbonus'], 0, 5000);
    $oc_neu['fix_neubonus']     = $oc_z('fix_neubonus', $oc_cfg['fix_neubonus'], 0, 5000);
    $oc_neu['fix_neubonus_pct'] = $oc_z('fix_neubonus_pct', $oc_cfg['fix_neubonus_pct'], 0, 100);
    $oc_neu['fix_rabatt']       = $oc_z('fix_rabatt', $oc_cfg['fix_rabatt'], 0, 100);
    $oc_neu['shift_kwh']        = $oc_z('shift_kwh', $oc_cfg['shift_kwh'], 0, 100);

    // Monatsverbraeuche: ein leeres Feld heisst "nicht gepflegt" (0); sobald
    // einer gepflegt ist, ergibt ihre Summe den Jahresverbrauch.
    /* Nr. 19 (B-Nachzug 01.10.2026): gespeichert wie getippt. Bis 1.1.18
     * rundete round(..., 1) still - aus 100.45 wurde 100.5. */
    $oc_neu['months'] = array();
    $oc_msum = 0.0;
    for ($oc_i = 0; $oc_i < 12; $oc_i++) {
        $oc_v = $oc_roh('months', $oc_i);
        $oc_bisher = isset($oc_cfg['months'][$oc_i]) ? (float) $oc_cfg['months'][$oc_i] : 0.0;
        $oc_v = ($oc_v === '') ? 0.0 : $oc_pruef('months[' . $oc_i . ']', $oc_v, $oc_bisher, 0, 20000, false);
        $oc_neu['months'][$oc_i] = (float) $oc_v;
        $oc_msum += (float) $oc_v;
    }
    /* Nr. 19: das Feld wird IMMER geprueft. Bis 1.1.18 wurde es bei
     * gepflegten Monaten gar nicht angesehen - "abc" verschwand still. Der
     * gespeicherte Wert bleibt bei gepflegten Monaten deren Summe (Hilfe). */
    $oc_jahr = $oc_g('consumption', $oc_cfg['consumption'], 100, 100000);
    $oc_neu['consumption'] = $oc_msum > 0 ? (int) round($oc_msum) : $oc_jahr;

    /* mqtt_enabled und mqtt_topic werden hier NICHT mehr angefasst: sie
     * wohnen im Reiter MQTT und haben dort ein eigenes Formular.
     * $oc_neu kommt aus $oc_cfg, die Werte ueberleben unveraendert. */

    // Token einmal erzeugen und behalten. Wer es neu wuerfelt, muss die
    // Adressen im Miniserver anpassen - deshalb nur auf ausdruecklichen Wunsch.
    if (isset($_POST['token_neu']) || (string) $oc_neu['aktionstoken'] === '') {
        $oc_neu['aktionstoken'] = oc_token_erzeugen();
    }

    $oc_std = array();
    foreach ((array) (isset($_POST['hours']) ? $_POST['hours'] : array()) as $oc_h) {
        if (is_array($oc_h) || !preg_match('/^[0-9]{1,2}$/', (string) $oc_h) || (int) $oc_h > 23) {
            $oc_bean[] = 'hours[]';
            $oc_abweis[] = sprintf(oc_t('MELDUNG.WAHL_ABGEWIESEN'), 'hours[]', oc_e(is_array($oc_h) ? '[]' : (string) $oc_h));
            continue;
        }
        if (!in_array((int) $oc_h, $oc_std, true)) { $oc_std[] = (int) $oc_h; }
    }
    sort($oc_std);
    $oc_neu['notify'] = array(
        'audio'      => isset($_POST['notify_audio']) ? 1 : 0,
        'push'       => isset($_POST['notify_push']) ? 1 : 0,
        'hours'      => $oc_std,
        'only_cheap' => isset($_POST['only_cheap']) ? 1 : 0,
        'negative'   => isset($_POST['neg_always']) ? 1 : 0,
        'tomorrow'   => isset($_POST['notify_tomorrow']) ? 1 : 0,
        // Die Glocke des LoxBerry (ab 1.1.0)
        'lb'         => isset($_POST['notify_lb']) ? 1 : 0,
        'lb_stunden' => $oc_g('notify_lb_stunden', $oc_cfg['notify']['lb_stunden'], 1, 72),
    );
    // Schwellen-Push (1.1.37): abgewiesen und gemeldet wie jedes Zahlenfeld, nichts zurechtgebogen.
    $oc_neu['schwelle_ein']    = isset($_POST['schwelle_ein']) ? 1 : 0;
    $oc_neu['schwelle_ct']     = $oc_z('schwelle_ct', $oc_cfg['schwelle_ct'], -100, 200);
    $oc_neu['schwelle_hyst']   = $oc_z('schwelle_hyst', $oc_cfg['schwelle_hyst'], 0, 50);
    $oc_neu['schwelle_sperre'] = $oc_g('schwelle_sperre', $oc_cfg['schwelle_sperre'], 0, 1440);
    /* Sprachausgabe (seit 1.1.22, Nr. 36 b Stufe 2): der Formular-Baustein der gemeinsamen Sprachausgabe
     * liest und prueft den ganzen Block - Adresse und Vorlage nur im Heimnetz (Entscheidung Nr. 40),
     * Sprechtoken wie ein Kennwort (leer = unveraendert, der Haken loescht, beides zugleich ist ein
     * Widerspruch), Alexa-NG/Google ohne Token ist beanstandet. Jede Beanstandung kommt in dieselbe Liste
     * wie die uebrigen (nichts gespeichert, Nr. 16; Eingaben zurueck, X-2, ohne Token). Die POST-Namen
     * sind dieselben wie bis 1.1.21. */
    $oc_tmangel = array();
    $oc_tbean = array();
    $oc_thinw = array();     // Welle Mehrfach-Ziele (Sprachmodul 1.2.1): Hinweise des Moduls, die das Speichern nicht verhindern
    $oc_neu['tts'] = ansage_formular_lesen($_POST, oc_tts($oc_cfg), $oc_tmangel, $oc_tbean,
        oc_ansage_opt() + array('ziele' => oc_mit_zielen(), 'token_vor_ort' => true, 'aus_gewinnt' => true), oc_ansage_k(), $oc_thinw);
    list($oc_neu['ansage_regeln']) = ansage_regeln_formular($_POST, oc_ansage_regeln($oc_cfg), array(), $oc_tmangel, $oc_tbean, oc_ansage_k());     // S2: Wann gesprochen wird (Stamm)
    // 1.1.47: der Block 'Meldungen an SignalBot' (eine Beanstandung haelt das Speichern an, wie die Ansage)
    $oc_neu['meldung'] = meld_formular_lesen($_POST, isset($oc_cfg['meldung']) ? $oc_cfg['meldung'] : null, oc_meld_anlaesse(), $oc_tmangel, $oc_tbean, oc_meld_k(), oc_meld_haken_vorgabe());
    // 1.1.32: ein eingetipptes oder geloeschtes Sprechtoken ist nicht mehr vom Nachbarn; bis 1.1.31 ueberschrieb es der naechste Abgleich.
    $oc_neu['ansage_token_herkunft'] = ansage_token_herkunft_formular($_POST, isset($oc_neu['ansage_token_herkunft']) ? $oc_neu['ansage_token_herkunft'] : array(), oc_ansage_opt());
    foreach ($oc_tmangel as $oc_tm) { $oc_abweis[] = oc_e($oc_tm['text']); }
    foreach ($oc_tbean as $oc_tb) { $oc_bean[] = $oc_tb; }

    if ($oc_abweis) {
        foreach ($oc_abweis as $oc_a) { $oc_fehler[] = $oc_a; }
        $oc_fehler[] = oc_t('MELDUNG.NICHTS_GESPEICHERT');
        // X-2: die Eingaben reisen zurueck ins Formular, die beanstandeten markiert.
        $oc_eingaben = oc_eingaben_sammeln('save', $oc_bean);
    } elseif (oc_config_write($oc_neu)) {
        $oc_gespeichert = true;
        foreach ($oc_thinw as $oc_th) { $oc_meldungen[] = $oc_th['text']; }     // Welle Mehrfach-Ziele: erst nach dem Speichern
        $oc_cfg = oc_config();
        if (isset($_POST['token_neu'])) { $oc_hinweis = oc_t('MELDUNG.TOKEN_NEU'); }
    } else {
        $oc_fehler[] = str_replace('%F%', oc_e($oc_p['config']), oc_t('MELDUNG.SPEICHERN_FEHLER'));
        // Nicht gespeichert: auch dann bleiben die Eingaben stehen (X-2).
        $oc_eingaben = oc_eingaben_sammeln('save', array());
    }
    $oc_tab = 'tab-settings';
}

/* ---------------- MQTT (eigener Reiter, eigenes Formular) ----------------
 *
 * Eigenes Formular UND eigener Handler gehoeren zusammen. Loesten beide
 * Formulare denselben Handler aus, setzte dieser die Haken des jeweils
 * nicht abgeschickten Formulars per isset() auf 0. */
if ($oc_ist_post && isset($_POST['save_mqtt'])) {
    $oc_mcfg = oc_config();
    $oc_alt_praefix = (string) $oc_mcfg['mqtt_topic'];
    $oc_mcfg['mqtt_enabled'] = isset($_POST['mqtt_enabled']) ? 1 : 0;
    /* Gruppe 5 / MQTT (1.1.26): der Haken der Befehlsbruecke (ab Werk aus). */
    $oc_mcfg['befehle_mqtt_ein'] = isset($_POST['befehle_mqtt_ein']) ? 1 : 0;
    /* ABWEISEN STATT ENTFERNEN (O4, seit 1.1.16).
     *
     * Bis 1.1.15 wurden unerlaubte Zeichen still entfernt ("haus/strom preis"
     * wurde "haus/strompreis", "Einstellungen gespeichert"); bei "!!!" stand
     * "Es wurde octopus eingetragen", gespeichert wurde aber nichts - auch das
     * zugleich abgewaehlte MQTT nicht -, und ein Schreibfehler blieb stumm
     * (Pruefbericht oberflaeche, Befund 4). Jetzt: ein unbrauchbares Praefix
     * wird abgewiesen, und es wird NICHTS gespeichert - auch der Haken nicht
     * (Entscheidung 16, B-Nachzug 01.10.2026; bis 1.1.18 wurde der Haken
     * trotzdem gespeichert, "MQTT_TEIL"). Die Eingaben kommen zurueck (X-2),
     * ein Schreibfehler wird gemeldet. Erlaubt ist, was
     * oc_wert_pruefen() und die Sicherung als Thema gelten lassen, ohne
     * Schraegstrich am Rand und ohne leere Stufe. */
    $oc_mroh = (isset($_POST['mqtt_topic']) && !is_array($_POST['mqtt_topic']))
        ? trim((string) $_POST['mqtt_topic']) : null;
    $oc_praefix_abgewiesen = false;
    if ($oc_mroh !== null && $oc_mroh !== $oc_alt_praefix) {
        if ($oc_mroh !== '' && strlen($oc_mroh) <= 64
            && preg_match('#^[A-Za-z0-9_-]+(/[A-Za-z0-9_-]+)*$#', $oc_mroh)) {
            /* 1.1.47 (Entscheidung des Hausherrn 23.11.2026 "Nur gemeinsame Bereiche", Regeln/07): kein Praefix auf einem
             * gemeinsamen Bereich unter haus/ - nur hier und beim Zurueckspielen, nicht in der Pruefung beim Lesen der
             * Konfiguration: ein schon gespeichertes bleibt in Betrieb, der Reiter Test meldet es. */
            if (hb_bereich($oc_mroh) !== '') {
                $oc_fehler[] = sprintf(oc_t('HAUSBEREICH.FEHLER'), oc_e($oc_mroh), oc_e(hb_bereich($oc_mroh)));
                $oc_praefix_abgewiesen = true;
            } else {
                $oc_mcfg['mqtt_topic'] = $oc_mroh;
            }
        } else {
            $oc_fehler[] = sprintf(oc_t('MELDUNG.TOPIC_UNGUELTIG'), oc_e($oc_mroh), oc_e($oc_alt_praefix));
            $oc_praefix_abgewiesen = true;
        }
    } elseif (isset($_POST['mqtt_topic']) && is_array($_POST['mqtt_topic'])) {
        $oc_fehler[] = sprintf(oc_t('MELDUNG.TOPIC_UNGUELTIG'), '[]', oc_e($oc_alt_praefix));
        $oc_praefix_abgewiesen = true;
    }
    if ($oc_praefix_abgewiesen) {
        // Nr. 16: nichts speichern, auch den Haken nicht. X-2: die Eingaben
        // (Praefix markiert, Haken wie abgeschickt) reisen zurueck ins Formular.
        $oc_fehler[] = oc_t('MELDUNG.NICHTS_GESPEICHERT');
        $oc_eingaben = oc_eingaben_sammeln('save_mqtt', array('mqtt_topic'));
    } elseif (oc_config_write($oc_mcfg)) {
        $oc_hinweis = oc_t('MELDUNG.GESPEICHERT');
        $oc_cfg = oc_config();
        list($oc_pm, $oc_pf) = oc_ui_praefix_wechsel($oc_alt_praefix, (string) $oc_cfg['mqtt_topic']);
        $oc_meldungen = array_merge($oc_meldungen, $oc_pm);
        $oc_fehler = array_merge($oc_fehler, $oc_pf);
        /* Gruppe 5 / MQTT (1.1.26): das Gateway-V1-Abo dem Praefix nachfuehren und die Befehlsbruecke sofort
         * schalten - der Waechter im Minutenlauf startet nach einem Start hoechstens alle 600 s neu. */
        if (!empty($oc_cfg['mqtt_enabled'])) { oc_abo_datei(true); }
        list($oc_bart, $oc_baus) = oc_bruecke_schalten();
        if ($oc_bart === 'ein') { $oc_meldungen[] = oc_e(oc_t('BEFEHL.M_EIN')); }
        elseif ($oc_bart === 'aus') { $oc_meldungen[] = oc_e(oc_t('BEFEHL.M_AUS')); }
        elseif ($oc_bart === 'start_fehl') { $oc_fehler[] = oc_e(sprintf(oc_t('BEFEHL.M_START_FEHL'), $oc_baus)); }
        elseif ($oc_bart === 'stop_fehl') { $oc_fehler[] = oc_e(sprintf(oc_t('BEFEHL.M_STOP_FEHL'), $oc_baus)); }
    } else {
        $oc_fehler[] = str_replace('%F%', oc_e($oc_p['config']), oc_t('MELDUNG.SPEICHERN_FEHLER'));
        // Nicht gespeichert: auch dann bleiben die Eingaben stehen (X-2).
        $oc_eingaben = oc_eingaben_sammeln('save_mqtt', array());
    }
    $oc_tab = 'tab-mqtt';
}

/**
 * Nach einem Praefixwechsel (M2, seit 1.1.16): die zurueckbehaltenen Themen
 * unter dem ALTEN Praefix direkt am Broker abraeumen (derselbe Weg wie die
 * Deinstallation), beide Praefixe merken (die Deinstallation raeumt unter
 * jedem gemerkten ab) und den Merker der gesendeten Werte verwerfen, damit
 * der naechste Lauf unter dem neuen Praefix den vollen Satz schickt.
 * Bis 1.1.15 blieben die sechs Einstellungswerte unter dem alten Praefix
 * fuer immer im Broker, auch nach der Deinstallation (Pruefbericht mqtt, M2).
 * Rueckgabe array(Meldungen, Fehler).
 */
function oc_ui_praefix_wechsel($alt, $neu)
{
    $m = array();
    $f = array();
    if ((string) $alt === (string) $neu || (string) $alt === '') { return array($m, $f); }
    oc_mqtt_praefix_merken($alt);
    oc_mqtt_praefix_merken($neu);
    oc_weg(oc_mqtt_merker());
    oc_weg(oc_tmpdir() . '/mqtt_beat');
    $e = oc_mqtt_praefix_leeren($alt, 2, 0.5);
    foreach ($e['zeilen'] as $z) {
        $t = oc_e(preg_replace('/^<[A-Z]+> /', '', (string) $z));
        if ((int) $e['rc'] === 0) { $m[] = $t; } else { $f[] = $t . ' ' . oc_t('MELDUNG.PRAEFIX_REST'); }
    }
    oc_log('MQTT-Praefix gewechselt von ' . $alt . ' auf ' . $neu . ': '
        . strip_tags(implode(' ', $e['zeilen'])));
    return array($m, $f);
}


function oc_n($v, $d = 2) { return number_format((float) $v, $d, ',', '.'); }

/** Balkendiagramm der Viertelstundenpreise (heute und morgen). */
function oc_chart($st)
{
    $rows = array();
    foreach (array('heute', 'morgen') as $tag) {
        if (empty($st[$tag]['slots'])) { continue; }
        foreach ($st[$tag]['slots'] as $ts => $ct) {
            $rows[] = array($tag, (int) $ts, (float) $ct);
        }
    }
    if (!$rows) { return '<div class="sm-hilfe">' . oc_t('TEXT.CHART_LEER') . '</div>'; }
    $w = 940; $h = 210; $x0 = 42; $y0 = 10; $pw = $w - $x0 - 10; $ph = $h - $y0 - 36;
    $vals = array_map(function ($r) { return $r[2]; }, $rows);
    $mx = max($vals); $mn = min(0, min($vals));
    $span = max(0.001, $mx - $mn);
    $bw = $pw / max(1, count($rows));
    $jetzt = time(); $slot = $jetzt - ($jetzt % 900);
    $svg = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" role="img" '
         . 'style="width:100%;height:auto;background:#fafafa;border:1px solid #e0e0e0;border-radius:8px;" '
         . 'xmlns="http://www.w3.org/2000/svg">';
    for ($i = 0; $i <= 4; $i++) {
        $v = $mn + $span * $i / 4;
        $y = $y0 + $ph - $ph * ($v - $mn) / $span;
        $svg .= '<line x1="' . $x0 . '" y1="' . round($y, 1) . '" x2="' . ($x0 + $pw)
              . '" y2="' . round($y, 1) . '" stroke="#e5e5e5"/>';
        $svg .= '<text x="' . ($x0 - 5) . '" y="' . round($y + 3, 1)
              . '" font-size="9" fill="#999" text-anchor="end">' . number_format($v, 0) . '</text>';
    }
    foreach ($rows as $i => $r) {
        $x = $x0 + $i * $bw;
        $y = $y0 + $ph - $ph * ($r[2] - $mn) / $span;
        $basis = $y0 + $ph - $ph * (0 - $mn) / $span;
        $farbe = ($r[1] === $slot) ? '#e65100' : ($r[0] === 'heute' ? '#6dac20' : '#9ccc65');
        if ($r[2] < 0) { $farbe = '#1565c0'; }
        $top = min($y, $basis); $hh = max(1, abs($basis - $y));
        $svg .= '<rect x="' . round($x + 0.3, 1) . '" y="' . round($top, 1)
              . '" width="' . round(max(0.6, $bw - 0.6), 2) . '" height="' . round($hh, 1)
              . '" fill="' . $farbe . '"><title>' . date('d.m. H:i', $r[1]) . ' &ndash; '
              . number_format($r[2], 2) . ' ct</title></rect>';
        if ((int) date('G', $r[1]) % 3 === 0 && (int) date('i', $r[1]) === 0) {
            $svg .= '<text x="' . round($x, 1) . '" y="' . ($h - 16)
                  . '" font-size="8" fill="#999" text-anchor="middle">' . date('G', $r[1]) . '</text>';
        }
    }
    $heute_n = count(array_filter($rows, function ($r) { return $r[0] === 'heute'; }));
    $mid = $x0 + $bw * $heute_n;
    if ($heute_n > 0 && $mid < $x0 + $pw) {
        $svg .= '<line x1="' . round($mid, 1) . '" y1="' . $y0 . '" x2="' . round($mid, 1)
              . '" y2="' . ($y0 + $ph) . '" stroke="#bbb" stroke-dasharray="4,3"/>';
        $svg .= '<text x="' . round($mid + 4, 1) . '" y="' . ($y0 + 12)
              . '" font-size="9" fill="#999">' . oc_t('TEXT.MORGEN') . '</text>';
    }
    $svg .= '<text x="' . $x0 . '" y="' . ($h - 3) . '" font-size="9" fill="#999">'
          . oc_t('TEXT.CHART_LEGENDE') . '</text>';
    return $svg . '</svg>';
}

$oc_rahmen = class_exists('LBWeb', false);

/* ---------------- Einstellungen sichern ----------------
 *
 * Ausgegeben wird die VOLLE Konfiguration - samt Aktionstoken. Ohne ihn
 * stuenden nach dem Zurueckspielen alle Felder richtig, und das Plugin
 * kaeme trotzdem nicht an die Anlage; die Datei waere wertlos. Damit
 * traegt sie ein Geheimnis, und der Hinweis am Knopf sagt das. */
if ($oc_ist_post && isset($_POST['oc_sichern'])) {
    /* Der Haken entscheidet, ob die Zugangsdaten mitgehen.
     *
     * Bis 1.0.9 gingen sie NIE mit - der Warntext am Knopf behauptete das
     * Gegenteil ("Die Datei enthaelt Ihre Zugangsdaten"), und gemessen am
     * erzeugten Download stimmte es nicht: oc_config() kennt weder E-Mail
     * noch Passwort noch Kundennummer, die wohnen in zugang.json. Damit
     * war der erklaerte Zweck - der Umzug auf einen zweiten LoxBerry -
     * nicht erfuellbar: dort stuenden alle Felder richtig, und es kaemen
     * trotzdem keine Preise.
     *
     * Jetzt entscheidet der Bediener, und der Dateiname sagt es mit. */
    $oc_mit_zugang = isset($_POST['mit_zugang']);
    $oc_js = oc_sicherung_bauen($oc_mit_zugang);
    if ($oc_js !== '') {
        while (ob_get_level() > 0) { @ob_end_clean(); }
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="octopus_einstellungen'
               . ($oc_mit_zugang ? '_mit_zugang' : '') . '_'
               . date('Ymd_His') . '.json"');
        header('Content-Length: ' . strlen($oc_js));
        echo $oc_js;
        exit;
    }
    $oc_fehler[] = oc_t('EINST.SICH_SCHREIBFEHLER');
}

/* ================= Historie als CSV herunterladen ================= */
if ($oc_ist_post && isset($_POST['oc_csv'])) {
    $oc_csv = oc_history_csv();
    while (ob_get_level() > 0) { @ob_end_clean(); }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="octopus_historie_'
           . date('Ymd') . '.csv"');
    header('Content-Length: ' . strlen($oc_csv));
    echo $oc_csv;
    exit;
}

/* ---------------- Einstellungen zurueckspielen ----------------
 *
 * 1.1.39: den Eingang prueft das gemeinsame Sicherungsmodul (sicherung_eingang(), Modul 1.1.0, Entscheidung des
 * Hausherrn 12.11.2026) - in jeder Linie gleich: zuerst der Haken zurueck_ok (ohne ihn wird nichts gelesen und
 * nichts geaendert), dann is_uploaded_file() (sonst liesse sich jede Datei des Servers unterschieben) und die
 * Groessengrenze des Moduls; erst danach wird die Datei gelesen. Die Grenze ist seither die des Moduls
 * (256 kB); bis 1.1.38 waren es hier 64 kB. */
if ($oc_ist_post && isset($_POST['oc_zurueck'])) {
    list($oc_roh, $oc_ab) = sicherung_eingang(oc_sicherung_beschreibung(false), $_POST, $_FILES, 'oc_sicherung');
    if ($oc_ab !== null) {
        $oc_m = sicherung_meldungen(oc_sicherung_beschreibung(false), $oc_ab);
        foreach ($oc_m['fehler'] as $oc_x) { $oc_fehler[] = $oc_x; }
    } else {
        /* 1.1.38: das gemeinsame Sicherungsmodul (sicherung_zurueckspielen()) liest, prueft, verwirft
         * Unbekanntes mit Namen, laesst leere Werte den bisherigen stehen und aendert bei einer
         * Beanstandung GAR NICHTS (alle Beanstandungen, nicht nur die erste). Die Schritte dieser Linie
         * davor und danach stehen in den Rueckrufen - dieselben wie bis 1.1.37. */
        $oc_b = oc_sicherung_beschreibung(false);
        $oc_tok_alt = (string) $oc_cfg['aktionstoken'];
        $oc_tok_lage = 'datei';
        $oc_alt_praefix = (string) $oc_cfg['mqtt_topic'];
        $oc_spaet = array();
        $oc_b['jetzt'] = function () { return oc_config(); };
        $oc_b['vorbereiten'] = function ($neu, $jetzt, $r) use (&$oc_tok_lage, &$oc_spaet) {
            /* ---- Das Aktionstoken (C5, O8; seit 1.1.16) ----
             * Eine Sicherung mit LEEREM Token behaelt das laufende (Regel 3 des Moduls, genannt).
             * Ein neues nur, wenn es auch vorher keines gab. */
            if ((string) $neu['aktionstoken'] === '') {
                $neu['aktionstoken'] = oc_token_erzeugen();
                $oc_tok_lage = 'neu';
            } elseif (in_array('aktionstoken', $r['leer_behalten'], true)) {
                $oc_tok_lage = 'behalten';
            }
            /* Alexa-NG (Ansage-2/3): das Sprechtoken steht nie in einer Sicherung (eine Datei, die
             * eines traegt, weist die Pruefung ab) - das laufende bleibt. Ebenso der Vermerk. */
            if (is_array($neu['tts'])) {
                $neu['tts']['alexa_token'] = isset($jetzt['tts']['alexa_token']) ? (string) $jetzt['tts']['alexa_token'] : '';
                $neu['tts']['google_token'] = isset($jetzt['tts']['google_token']) ? (string) $jetzt['tts']['google_token'] : '';
            }
            $neu['ansage_token_herkunft'] = isset($jetzt['ansage_token_herkunft']) ? $jetzt['ansage_token_herkunft'] : array();
            /* Welle Mehrfach-Ziele (1.1.27): fehlt die Liste der weiteren Ziele in der Sicherung (aeltere
             * Fassung), gelten die jetzigen weiteren Ziele (oc_sicherung_spaet(), genannt in der Meldung). */
            list($neu, $oc_spaet) = oc_sicherung_spaet($neu, $jetzt);
            return $neu;
        };
        // 1.1.47: die Werte einer Sicherung sind ausdruecklich - kein "Dateiwert behalten" (Regeln/05)
        $oc_b['speichern'] = function ($neu) { return oc_config_write($neu, false); };
        $oc_b['zweitschrift'] = function () { $p = oc_paths(); return array($p['config'], $p['backup']); };
        $oc_b['nachziehen'] = function ($neu, $jetzt, $r)
                use (&$oc_fehler, &$oc_cfg, &$oc_zug, &$oc_fmt, &$oc_tok_lage, &$oc_spaet, $oc_tok_alt, $oc_alt_praefix, $oc_p) {
            $h = array();
            if ($oc_spaet) {
                $h[] = sprintf(oc_t('EINST.SICH_SPAET'), oc_e(implode(', ', $oc_spaet)));
            }
            if ($oc_tok_lage === 'neu') {
                $h[] = oc_t('EINST.SICH_TOKEN_LEER');
            } elseif ($oc_tok_lage === 'datei' && (string) $neu['aktionstoken'] !== $oc_tok_alt) {
                $h[] = oc_t('EINST.SICH_TOKEN_NEU');
            }
            /* Die Zugangsdaten kommen aus derselben Datei, gehen aber in ihre eigene mit Rechten 0600 -
             * nicht in die Konfiguration, die die Oberflaeche anzeigt. */
            $zg = isset($r['teile']['zugang']) && is_array($r['teile']['zugang']) ? $r['teile']['zugang'] : null;
            if ($zg !== null) {
                if (oc_zugang_write($zg['email'], $zg['passwort'], $zg['konto'])) {
                    $h[] = oc_t('EINST.SICH_ZUGANG_DA');
                } else {
                    $oc_fehler[] = str_replace('%F%', oc_e($oc_p['zugang']), oc_t('MELDUNG.ZUGANG_FEHLER'));
                }
            }
            $oc_cfg = oc_config();
            $oc_zug = oc_zugang();
            $oc_fmt = oc_formtoken($oc_cfg);
            /* Den Dienst nachziehen und sagen, was mit ihm geschah (Regeln/05): Preis- und Regelzustand
             * verwerfen, der naechste Lauf rechnet mit den zurueckgespielten Einstellungen. */
            oc_weg(oc_tmpdir() . '/state.json');
            oc_weg(oc_tmpdir() . '/laufend.json');
            $h[] = oc_t('EINST.SICH_NEU_GERECHNET');
            // Eine Sicherung kann das Praefix aendern - dann dasselbe Abraeumen (M2).
            list($pm, $pf) = oc_ui_praefix_wechsel($oc_alt_praefix, (string) $oc_cfg['mqtt_topic']);
            $h = array_merge($h, $pm);
            $oc_fehler = array_merge($oc_fehler, $pf);
            oc_log('Einstellungen zurueckgespielt: ' . (int) $r['anzahl'] . ' Werte'
                . ($zg !== null ? ' samt Zugangsdaten' : '')
                . ', Aktionstoken: ' . $oc_tok_lage . '. Der Zustand wird neu gerechnet.');
            return $h;
        };
        $oc_b['log'] = 'oc_log';
        $oc_r = sicherung_zurueckspielen($oc_b, $oc_roh);
        $oc_m = sicherung_meldungen($oc_b, $oc_r);
        foreach ($oc_m['fehler'] as $oc_x) { $oc_fehler[] = $oc_x; }
        foreach ($oc_m['hinweise'] as $oc_x) { $oc_meldungen[] = $oc_x; }
    }
    $oc_tab = 'tab-settings';
}

/* ================= Lade-Beanstandungen: angezeigte Werte uebernehmen (1.1.47) =================
 * Nur mit gesetztem Haken (Entscheidung des Hausherrn 24.11.2026, "Haken im gelben Kasten"); ohne ihn bleibt die Datei
 * byte-gleich. Geschrieben ohne "Dateiwert behalten". */
if ($oc_ist_post && sicherung_lade_eingang($_POST) !== '') {
    $oc_lb = oc_sicherung_beschreibung();
    if (sicherung_lade_eingang($_POST) !== 'ja') {
        $oc_fehler[] = oc_e(sicherung_t('K_LADE_HAKEN_FEHLT', $oc_lb));
    } else {
        $oc_ld = oc_lade_roh();
        $oc_lv = oc_lade_verwendet();
        $oc_un = array();
        if ($oc_ld !== null) {
            list($oc_lneu, $oc_un) = sicherung_lade_uebernehmen_stand($oc_ld, $oc_lv, sicherung_lade_beanstandungen($oc_lb, $oc_ld, $oc_lv));
            if ($oc_un && !oc_config_write($oc_lneu, false)) {
                $oc_fehler[] = str_replace('%F%', oc_e(oc_paths()['config']), oc_t('MELDUNG.SPEICHERN_FEHLER'));
                $oc_un = array();
            }
        }
        if ($oc_un) {
            oc_log('Lade-Beanstandungen: angezeigte Werte uebernommen: ' . implode(', ', array_map('sicherung_name', $oc_un)));
            $oc_meldungen[] = sprintf(sicherung_t('K_LADE_UEBERNOMMEN', $oc_lb), oc_e(implode(', ', $oc_un)));
        }
    }
}

/* ================= JEDER POST ENDET MIT EINER UMLEITUNG (O1, seit 1.1.16) =================
 *
 * Regeln/04: header('Location: index.php?form=...', true, 303) und exit; das
 * Ergebnis reist als Einmalmeldung (data/plugins/<ordner>/einmalmeldung.json,
 * 0600, 120 s gueltig, nur beim GET gelesen und dabei geloescht). Bis 1.1.15
 * lieferte jeder POST die Seite direkt: F5 wiederholte die Ansage, den
 * MQTT-Vollversand, den Merker der Test-Pushnachricht und das Speichern
 * (Pruefbericht oberflaeche, Befund 1). Die Downloads (Vorlage, Sicherung,
 * Historie) sind oben schon mit exit fertig. Auch die Abweisung durch den
 * Wachposten geht diesen Weg. */
if ($oc_ist_post) {
    if (!oc_meldung_ablegen(array(
            'meldungen' => array_values($oc_meldungen), 'fehler' => array_values($oc_fehler),
            'hinweis' => (string) $oc_hinweis, 'gespeichert' => $oc_gespeichert ? 1 : 0,
            'test_titel' => (string) $oc_test_titel, 'test_text' => (string) $oc_test_text,
            'plantest' => (string) $oc_plantest, 'eingaben' => $oc_eingaben))) {
        oc_log('Die Einmalmeldung liess sich nicht schreiben - das Ergebnis des letzten '
            . 'Knopfdrucks ist nach der Umleitung nicht zu sehen.');
    }
    header('Location: index.php?form=' . substr($oc_tab, 4), true, 303);
    exit;
}
$oc_einmal = oc_meldung_abholen();
/* 1.1.47: Lade-Beanstandungen (Regeln/05) - fuer den gelben Kasten; einmal je Aenderung ins Protokoll. */
$oc_lade = oc_lade_beanstandungen();
oc_lade_melden($oc_lade);
if ($oc_einmal !== null) {
    $oc_liste = function ($k) use ($oc_einmal) {
        return (isset($oc_einmal[$k]) && is_array($oc_einmal[$k]))
            ? array_values(array_filter($oc_einmal[$k], 'is_string')) : array();
    };
    $oc_eintext = function ($k) use ($oc_einmal) {
        return (isset($oc_einmal[$k]) && is_string($oc_einmal[$k])) ? $oc_einmal[$k] : '';
    };
    $oc_meldungen = array_merge($oc_meldungen, $oc_liste('meldungen'));
    $oc_fehler = array_merge($oc_fehler, $oc_liste('fehler'));
    if ($oc_eintext('hinweis') !== '') { $oc_hinweis = $oc_eintext('hinweis'); }
    $oc_gespeichert = !empty($oc_einmal['gespeichert']);
    $oc_test_titel = $oc_eintext('test_titel');
    $oc_test_text = $oc_eintext('test_text');
    $oc_plantest = $oc_eintext('plantest');
    // X-2: oc_eingaben_einsetzen() liest sie von hier.
    $oc_eingaben = oc_eingaben_pruefen(isset($oc_einmal['eingaben']) ? $oc_einmal['eingaben'] : null);
}


/* ================= Anzeige vorbereiten =================
 *
 * HINTER ALLEN HANDLERN, und das ist Absicht.
 *
 * Bis 1.0.9 stand dieser Block VOR dem Sicherungszweig. Wer eine
 * Sicherung zurueckspielte, bekam die Meldung "42 Werte uebernommen"
 * und sah darunter unveraendert seine alten Eingaben - $oc_st, $oc_kos
 * und $oc_hist waren laengst gerechnet, als der Handler schrieb.
 *
 * Man koennte das im Handler nachziehen. Dann muss es aber jeder
 * kuenftige Handler auch tun, und einen davon vergisst man. Deshalb
 * steht der Block jetzt hier: Bibliothek, Konfiguration, Wachposten,
 * Reiterwahl, ALLE Handler samt Downloads, ANZEIGE VORBEREITEN, dann
 * erst lbheader(), dann HTML.
 */
$oc_st  = oc_state();
$oc_gw  = oc_gateway();
$oc_mon = oc_months();
$oc_kos = oc_cost_compare();
$oc_hist = oc_history_read(60);
$oc_hoursel = array_map('intval', (array) $oc_cfg['notify']['hours']);
$oc_tts = $oc_cfg['tts'];
$oc_ip  = oc_eigene_ip();
$oc_endpunkt = 'http://' . $oc_ip . '/plugins/' . $oc_p['plugin'] . '/index.php';

$oc_loglines = array();
if (is_file($oc_p['log'])) {
    $oc_loglines = array_slice(
        array_reverse(file($oc_p['log'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: array()),
        0, 300);
}

if ($oc_rahmen) {
    require_once __DIR__ . '/fassung.php';   // Fassung im Titel: gemeinsames Stueck fassung.php (21.11.2026)
    LBWeb::lbheader(plugin_kopftitel('Octopus Dynamic', __DIR__),
        'https://wiki.loxberry.de/', 'help.html');
}

?>
<style>
/* Hausstandard - wortgetreu aus VORLAGE_hausstandard.css.html */
.sm-wrap { max-width: 980px; margin: 0 auto; font-family: -apple-system, 'Segoe UI', Roboto, sans-serif; color: #333; }
.sm-wrap, .sm-wrap *, .sm-tabs, .sm-tabs * { text-shadow: none !important; }
.sm-wrap h2 { color: #6dac20; margin: 24px 0 10px; font-size: 1.15em; border-bottom: 2px solid #e0e0e0; padding-bottom: 6px; }
.sm-wrap h3 { color: #4f7d17; font-size: 1.0em; font-weight: 700; margin: 16px 0 2px; }
.sm-tabs { display: flex; gap: 4px; margin: 14px 0 0; border-bottom: 2px solid #6dac20; flex-wrap: wrap; }
.sm-tab { background: #eee; border: 1px solid #ccc; border-bottom: 0; border-radius: 8px 8px 0 0;
          padding: 9px 18px; font-size: 0.95em; color: #444 !important; text-decoration: none; display: inline-block; }
.sm-tab.sm-active { background: #6dac20; color: #fff !important; border-color: #6dac20; font-weight: 600; }
.sm-feld { margin: 14px 0; }
.sm-feld > label { display: block; font-weight: 600; font-size: 0.9em; color: #555; margin: 0 0 4px; }
.sm-feld .ui-input-text, .sm-feld .ui-select, .sm-feld .ui-textinput { max-width: 520px; }
.sm-feld .ui-input-text input, .sm-feld .ui-input-text textarea { font-size: 0.95em; }
.sm-hilfe { font-size: 0.85em; color: #555; margin: 4px 0 0; max-width: 640px; }
.sm-step { border: 1px solid #ddd; border-left: 4px solid #6dac20; background: #fafafa;
    border-radius: 6px; padding: 12px 14px; margin: 12px 0; font-size: 0.92em; line-height: 1.5; }
.sm-tbl { border-collapse: collapse; width: 100%; margin: 8px 0; font-size: 0.9em; }
.sm-tbl th, .sm-tbl td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; vertical-align: top; }
.sm-tbl th { background: #eef3e6; font-weight: 600; }
.sm-mono { font-family: Consolas, "Courier New", monospace; background: #f0f0f0;
    padding: 1px 4px; border-radius: 3px; font-size: 0.94em; word-break: break-all; }
.sm-pre { background: #f4f4f4; border: 1px solid #ccc; padding: 10px; font-size: 0.85em;
    overflow: auto; margin: 8px 0; }
.sm-knopfreihe { display: flex; flex-wrap: wrap; gap: 10px; margin: 10px 0 4px; align-items: stretch; }
.sm-knopfreihe form { margin: 0; display: flex; flex-wrap: wrap; gap: 10px; max-width: 100%; }
.sm-knopfreihe form > label, .sm-knopfreihe form > input { align-self: center; }
@media (max-width: 640px) {
    .sm-wrap .sm-knopfreihe .sm-btn, .sm-wrap a.sm-btn, .sm-wrap button.sm-btn { min-width: 0; max-width: 100%; box-sizing: border-box; white-space: normal; flex-shrink: 1; }
    .sm-wrap select[data-role], .sm-wrap textarea[data-role], .sm-wrap input[data-role] { max-width: 100%; box-sizing: border-box; }
    .sm-wrap label { white-space: normal; }
    .sm-wrap code, .sm-wrap .sm-mono { overflow-wrap: anywhere; }
}
.sm-wrap .sm-knopfreihe .sm-btn, .sm-wrap a.sm-btn, .sm-wrap button.sm-btn {
    flex: 0 0 auto; min-width: 250px; text-align: center; display: inline-flex;
    align-items: center; justify-content: center; line-height: 1.25;
    padding: 10px 14px !important; border-radius: 6px !important;
    color: #fff !important; text-decoration: none !important; font-size: 0.92em;
    border: 0 !important; cursor: pointer; font-weight: 600 !important;
    text-shadow: none !important; box-shadow: none !important;
    opacity: 1 !important; margin: 0 !important; width: auto !important; }
.sm-kacheln { display: flex; flex-wrap: wrap; gap: 10px; margin: 10px 0; }
.sm-kachel { border: 1px solid #ddd; border-radius: 10px; padding: 10px 14px; min-width: 130px; }
.sm-kachel b { display: block; font-size: 1.35em; color: #33691e; }
.sm-legende { display: flex; flex-wrap: wrap; gap: 14px; margin: 10px 0 2px; font-size: 0.86em; color: #555; }
.sm-legende span { display: inline-flex; align-items: center; gap: 6px; }
.sm-punkt { width: 13px; height: 13px; border-radius: 3px; display: inline-block; }
.sm-wrap .sm-btn.sm-b-lesen   { background: #6dac20 !important; }
.sm-wrap .sm-btn.sm-b-technik { background: #546e7a !important; }
.sm-wrap .sm-btn.sm-b-aktion  { background: #e0620d !important; }
.sm-wrap .sm-btn.sm-b-lesen:hover,   .sm-wrap .sm-btn.sm-b-lesen:focus   { background: #5c9219 !important; color: #fff !important; }
.sm-wrap .sm-btn.sm-b-technik:hover, .sm-wrap .sm-btn.sm-b-technik:focus { background: #435962 !important; color: #fff !important; }
.sm-wrap .sm-btn.sm-b-aktion:hover,  .sm-wrap .sm-btn.sm-b-aktion:focus  { background: #b84f0a !important; color: #fff !important; }
.sm-punkt.sm-b-lesen   { background: #6dac20; }
.sm-punkt.sm-b-technik { background: #546e7a; }
.sm-punkt.sm-b-aktion  { background: #e0620d; }
.sm-seite { display: none; padding-top: 4px; }
.sm-seite.sm-active { display: block; }
.sm-hinweis { border: 1px solid #cfe3b0; background: #f2f8ea; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.9em; }
.sm-warnung { border: 1px solid #f0c9a0; background: #fdf4ec; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.9em; }
.sm-an  { color: #1a7f1a; font-weight: 700; }
/* Ein beanstandetes Feld nach der Umleitung (X-2, Regeln/04). */
.sm-wrap .sm-beanstandet { border: 2px solid #c62828 !important; background: #fff5f5 !important; }
/* Die vier Klassen des Meldekastens. Sie wurden im Reiter Test seit
 * jeher BENUTZT und waren nirgends definiert - hausstandard_pruefen.py
 * meldete '.sm-alert benutzt, aber nirgends definiert'. Die einzige
 * Selbstpruefzeile, die Reiterleiste, Positivliste und Flaechen
 * gegeneinander haelt, stand deshalb als nackter Fliesstext da: Haken
 * und Kreuz sahen gleich aus. Wortgleich aus der Schwesterlinie
 * Spotpreis-aWATTar uebernommen. */
.sm-alert { border-radius: 8px; padding: 10px 14px; margin: 12px 0; }
.sm-ok   { background: #e8f5e9; border: 1px solid #a5d6a7; }
.sm-err  { background: #ffebee; border: 1px solid #ef9a9a; }
.sm-warn { background: #fff8e1; border: 1px solid #ffe082; }
.sm-aus { color: #b00000; font-weight: 700; }
/* Ergaenzungen dieses Plugins */
.sm-reihe { display: flex; gap: 12px; flex-wrap: wrap; }
.sm-reihe > div { flex: 1; min-width: 170px; }
.sm-reihe > div > label { display: block; font-weight: 600; font-size: 0.88em; color: #555;
    margin: 10px 0 4px; min-height: 2.6em; display: flex; align-items: flex-end; }
.sm-wrap input[type=text], .sm-wrap input[type=password], .sm-wrap input[type=number],
.sm-wrap select, .sm-wrap textarea {
    width: 100%; padding: 8px 10px; border: 1px solid #ccc; border-radius: 6px;
    font-size: 0.95em; box-sizing: border-box; }
.sm-wrap input[type=checkbox] { width: 17px; height: 17px; margin: 0; vertical-align: middle; }
/* Eine Tabelle, die breiter ist als das Fenster, braucht ihre eigene
 * Rollleiste: .sm-tbl hat width:100%, .sm-wrap hat max-width ohne
 * Ueberlauf - die letzte Spalte ist sonst UNERREICHBAR, nicht bloss
 * unbequem. Gemessen am gerenderten HTML: zwei Tabellen mit sieben und
 * acht Spalten, und .sm-breit kam im ganzen Plugin nicht vor.
 * Wortgleich aus VORLAGE_hausstandard.css.html. */
.sm-breit { overflow-x: auto; -webkit-overflow-scrolling: touch; margin: 10px 0; }
.sm-breit .sm-tbl { margin: 0; min-width: 760px; }
/* Ein Auswahlfeld muss man als Auswahlfeld erkennen. Ueber die volle
 * Breite und mit data-role="none" sieht ein <select> aus wie ein
 * Textfeld; der eingebaute Pfeil sitzt am rechten Rand und faellt dort
 * nicht auf. Am Geraet gemeldet. Hier sind es 14 Auswahlfelder.
 * Die Raute im SVG wird als %23 geschrieben: eine rohe Raute beendet
 * in einer CSS-Adresse den Wert. */
.sm-wrap select {
    appearance: none; -webkit-appearance: none; -moz-appearance: none;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='9' viewBox='0 0 14 9'%3E%3Cpath d='M1 1l6 6 6-6' fill='none' stroke='%234f7d17' stroke-width='2'/%3E%3C/svg%3E");
    background-repeat: no-repeat; background-position: right 10px center;
    padding-right: 32px; cursor: pointer; }
.sm-tbl select { padding-right: 28px; background-position: right 7px center; }
/* Plugin-eigener Zusatz zur Vorlagenregel .sm-pre: Endpunktantworten und
   Adressen umbrechen, statt aus dem Kasten zu laufen. Bis 1.1.10 stand das
   IN der Vorlagenzeile - die ist wortgetreu zu halten (Hausregeln, Kern 9). */
.sm-pre { white-space: pre-wrap; }
.sm-stunden { display: flex; flex-wrap: wrap; gap: 4px; margin: 6px 0; }
.sm-stunden label { display: inline-flex; align-items: center; gap: 5px; white-space: nowrap;
    background: #f5f5f5; border: 1px solid #ddd; border-radius: 6px; padding: 5px 9px;
    margin: 0; font-weight: 500; font-size: 0.85em; width: 96px; box-sizing: border-box; }
.sm-stunden label:hover { background: #eef7e4; border-color: #6dac20; }
.sm-monate { display: flex; flex-wrap: wrap; gap: 8px; margin: 6px 0; }
.sm-monate > div { width: 110px; }
.sm-monate label { margin: 0 0 2px; font-size: 0.8em; font-weight: 600; color: #555; min-height: 0; }
.sm-monate input { padding: 6px 8px; font-size: 0.9em; text-align: right; }
.sm-demo { border: 1px solid #b39ddb; background: #f3e5f5; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.92em; }

/* Nachgetragene Definitionen (CSS-Luecken-Durchgang 13.08.2026):
   benutzt, aber nie definiert - wortgleich aus der Hausstandard-Vorlage. */
.sm-h3 { color: #4f7d17; font-size: 1.0em; font-weight: 700; margin: 16px 0 2px; }
.sm-row { display: flex; gap: 12px; }
.sm-row > div { flex: 1; }
.sm-small { font-size: 0.88em; color: #555; }
/* Welle Bild 16 (1.1.25): Bild der Bausteine aus dem gemeinsamen Musterprojekt, Seiten, Schritte und Hinweise
   je Baustein-Liste (wie Funkwacht 1.0.15). */
.sm-bild { margin: 12px 0; }
.sm-bild img { max-width: 100%; height: auto; border: 1px solid #ccc; border-radius: 4px; background: #fff; }
.sm-bild figcaption { font-size: .9em; color: #555; margin-top: 4px; }
.sm-wrap h4.sm-h4 { color: #4f7d17; font-size: 0.98em; font-weight: 700; margin: 22px 0 4px;
    padding-top: 10px; border-top: 1px solid #e0e0e0; }
.sm-schritte { margin: 6px 0 0 18px; padding: 0; }
.sm-schritte li { margin: 3px 0; }
/* Gruppe 5 / MQTT (1.1.26): Kopierknopf der Namenstabelle, zugeklappte Bereiche (Hakenliste, HTTP-Weg). */
button.sm-kopie { font-size: 0.8em; padding: 1px 6px; margin-left: 4px; border: 1px solid #ccc; border-radius: 4px; background: #f5f5f5; color: #333; cursor: pointer; }
details > summary { cursor: pointer; font-weight: 600; color: #4f7d17; margin: 8px 0 6px; }
</style>
<div class="sm-wrap">

<?php if ($oc_gespeichert) { ?>
<div class="sm-hinweis"><b><?php echo oc_t('MELDUNG.GESPEICHERT'); ?></b>
<?php echo oc_t('MELDUNG.GESPEICHERT_ZUSATZ'); ?></div>
<?php } ?>
<?php if ($oc_hinweis !== '') { ?><div class="sm-hinweis"><?php echo $oc_hinweis; ?></div><?php } ?>
<?php
/* Meldungen und Fehler stehen AUSSERHALB der Reiterflaechen - sie sollen
 * sichtbar sein, egal auf welchem Reiter die Seite aufklappt.
 *
 * $oc_meldungen wurde bis 1.0.9 zwar beschrieben, aber nie angelegt und
 * nie ausgegeben. Ein erfolgreiches Zurueckspielen meldete deshalb gar
 * nichts. */
foreach ($oc_meldungen as $oc_m) { ?><div class="sm-hinweis"><?php echo $oc_m; ?></div><?php }
foreach ($oc_fehler as $oc_f) { ?><div class="sm-warnung"><?php echo $oc_f; ?></div><?php }
echo sicherung_lade_kasten(oc_sicherung_beschreibung(), $oc_lade, '<input data-role="none" type="hidden" name="fmt" value="'
    . oc_e($oc_fmt) . '"><input data-role="none" type="hidden" name="activetab" value="' . oc_e($oc_tab) . '">');
?>

<?php
/* ---- Der MQTT-Gateway steht nicht auf Autostart ----
 *
 * UEBER ALLEN REITERN, nicht nur als Zeile in einer Tabelle im Reiter
 * MQTT. Es ist die haeufigste Ursache dafuer, dass am Miniserver nichts
 * ankommt - und wer den Reiter MQTT nie oeffnet, sah den Hinweis nie.
 *
 * Gewarnt wird nur, wenn der Wert wirklich AUS ist. Ist er nicht
 * feststellbar (kein LoxBerry, keine general.json), bleibt es still: eine
 * Warnung, die auf jedem Entwicklungsrechner erscheint, liest bald
 * niemand mehr. Und wer gar kein MQTT benutzt, geht die Frage nichts an. */
if (!empty($oc_cfg['mqtt_enabled']) && $oc_gw['vorhanden'] && !$oc_gw['autostart']) { ?>
<div class="sm-warnung"><b>MQTT:</b> <?php echo oc_t('MQTT.AUTOSTART_AUS'); ?></div>
<?php } ?>

<?php if (!empty($oc_st['demo'])) { ?>
<div class="sm-demo"><b><?php echo oc_t('TEXT.DEMO_TITEL'); ?></b>
<?php echo str_replace(array('%A%', '%V%'),
    array(oc_n($oc_cfg['demo_aufschlag'], 2), oc_n($oc_cfg['demo_vat'], 1)),
    oc_t('TEXT.DEMO_ERKLAERUNG')); ?></div>
<?php } ?>

<?php if ($oc_st['fehler'] !== '' && !$oc_st['ok']) { ?>
<div class="sm-warnung"><b><?php echo oc_t('TEXT.KEIN_ABRUF'); ?></b>
<?php echo oc_e(oc_fehlertext($oc_st['fehler'])); ?></div>
<?php } elseif (!empty($oc_st['veraltet'])) { ?>
<div class="sm-warnung"><?php echo str_replace('%F%', oc_e(oc_fehlertext($oc_st['fehler'])),
    oc_t('TEXT.VERALTET')); ?></div>
<?php } ?>

<?php if ($oc_st['ok']) { ?>
<div class="sm-kacheln">
  <div class="sm-kachel"><small><?php echo oc_t('KACHEL.JETZT'); ?></small>
    <b><?php echo oc_n($oc_st['cur'], 2); ?></b><small>ct/kWh<?php
    // C2: fuer die laufende Viertelstunde steht der Ersatzwert (Tageshoechstpreis).
    echo !empty($oc_st['cur_fehlt']) ? ' &middot; ' . oc_t('TEXT.ERSATZWERT') : ''; ?></small></div>
  <div class="sm-kachel"><small><?php echo oc_t('KACHEL.STUNDE'); ?></small>
    <b><?php echo oc_n($oc_st['cur_h'], 2); ?></b><small>ct/kWh</small></div>
  <div class="sm-kachel"><small><?php echo oc_t('KACHEL.RANG'); ?></small>
<?php if (!empty($oc_st['ok']) && isset($oc_st['rang_ok']) && empty($oc_st['rang_ok'])) {
    // Planer-30 (Entscheidung Nr. 30): ohne gedeckten Horizont kein Rang.
?>
    <b>&ndash;</b><small><?php echo oc_e(sprintf(oc_t('TEXT.RANG_HORIZONT'),
        str_replace('.', ',', (string) (float) $oc_st['n_bekannt']), PLAN_RANG_MIN_STUNDEN)); ?></small></div>
<?php } else { ?>
    <b><?php echo (int) $oc_st['rank']; ?></b><small><?php echo oc_t('KACHEL.VON'); ?>
    <?php echo (int) $oc_st['n']; ?></small></div>
<?php } ?>
  <div class="sm-kachel"><small><?php echo oc_t('KACHEL.NIVEAU'); ?></small>
    <b><?php echo $oc_st['level'] == 1 ? oc_t('TEXT.GUENSTIG')
        : ($oc_st['level'] == 3 ? oc_t('TEXT.TEUER') : oc_t('TEXT.NORMAL')); ?></b>
    <small><?php echo $oc_st['neg'] ? oc_t('TEXT.NEGATIV') : '&nbsp;'; ?></small></div>
  <div class="sm-kachel"><small><?php echo str_replace('%N%', (int) $oc_st['fenster_len'],
        oc_t('KACHEL.FENSTER')); ?></small>
    <b><?php echo $oc_st['fenster']['in'] >= 0
        ? sprintf('%02d:%02d', $oc_st['fenster']['h'], $oc_st['fenster']['m']) : '&ndash;'; ?></b>
    <small><?php echo $oc_st['fenster']['in'] >= 0
        ? oc_n($oc_st['fenster']['ct'], 2) . ' ct' : '&nbsp;'; ?></small></div>
<?php if (!empty($oc_st['co2_ok'])) { ?>
  <div class="sm-kachel"><small>CO&#8322;</small>
    <b><?php echo (int) $oc_st['co2']; ?></b><small>g/kWh<?php
    echo !empty($oc_st['co2_clean']) ? ' &middot; ' . oc_t('TEXT.SAUBER') : ''; ?></small></div>
<?php } ?>
</div>
<div class="sm-hilfe">
<?php echo oc_t('TEXT.HEUTE'); ?>: <?php echo oc_n($oc_st['heute']['minp'], 2); ?> ct
<?php echo oc_t('TEXT.UM'); ?> <?php printf('%02d:%02d', $oc_st['heute']['minh'], $oc_st['heute']['minm']); ?>&#32;
&middot; <?php echo oc_n($oc_st['heute']['maxp'], 2); ?> ct
<?php echo oc_t('TEXT.UM'); ?> <?php printf('%02d:%02d', $oc_st['heute']['maxh'], $oc_st['heute']['maxm']); ?>&#32;
&middot; &Oslash; <?php echo oc_n($oc_st['heute']['avg'], 2); ?> ct
<?php if ($oc_st['tomorrow_ok']) { ?>
&nbsp;|&nbsp; <?php echo oc_t('TEXT.MORGEN'); ?>: <?php echo oc_n($oc_st['morgen']['minp'], 2); ?> ct
<?php echo oc_t('TEXT.UM'); ?> <?php printf('%02d:%02d', $oc_st['morgen']['minh'], $oc_st['morgen']['minm']); ?>&#32;
&middot; <?php echo oc_n($oc_st['morgen']['maxp'], 2); ?> ct
<?php echo oc_t('TEXT.UM'); ?> <?php printf('%02d:%02d', $oc_st['morgen']['maxh'], $oc_st['morgen']['maxm']); ?>&#32;
&middot; &Oslash; <?php echo oc_n($oc_st['morgen']['avg'], 2); ?> ct
<?php } else { ?>&nbsp;|&nbsp; <?php echo oc_t('TEXT.MORGEN_OFFEN'); ?><?php } ?>
&nbsp;|&nbsp; <?php echo oc_t('TEXT.STAND'); ?>:
<?php echo $oc_st['stand'] ? date('d.m.Y H:i', $oc_st['stand']) : '&ndash;'; ?>
</div>
<div style="margin-top:8px;"><?php echo oc_chart($oc_st); ?></div>
<?php } ?>

<?php /* Kopf (Entscheidung Nr. 43, seit 1.1.23): Statusuebersicht ueber den
   Reitern, IMMER sichtbar - die Preiskacheln darueber stehen nur da, wenn
   Preise vorliegen. Keine eigene Abfrage: $oc_st, $oc_zug, $oc_gw und $oc_cfg
   stehen oben schon fest. */ ?>
<table class="sm-tbl" style="max-width:620px">
<tr><th><?php echo oc_t('KACHEL.EIGENSCHAFT'); ?></th><th><?php echo oc_t('KACHEL.WERT'); ?></th></tr>
<tr><td><?php echo oc_t('KACHEL.ABRUF'); ?></td>
    <td><?php echo oc_t('KACHEL.OHNE_DIENST'); ?></td></tr>
<tr><td><?php echo oc_t('KACHEL.PREISE'); ?></td>
    <td><?php
if (!empty($oc_st['ok']) && !empty($oc_st['demo'])) {
    echo '<span class="sm-an">' . oc_t('KACHEL.PREISE_DEMO') . '</span>';
} elseif (!empty($oc_st['ok']) && !empty($oc_st['veraltet'])) {
    echo '<span class="sm-aus">' . oc_t('KACHEL.PREISE_VERALTET') . '</span>';
} elseif (!empty($oc_st['ok'])) {
    echo '<span class="sm-an">' . oc_t('KACHEL.PREISE_DA') . '</span>';
} else {
    echo '<span class="sm-aus">' . oc_t('KACHEL.PREISE_KEINE') . '</span>';
}
echo !empty($oc_st['stand']) ? ' &middot; ' . oc_t('TEXT.STAND') . ' ' . date('d.m.Y H:i', (int) $oc_st['stand']) : '';
?></td></tr>
<tr><td><?php echo oc_t('KACHEL.MORGEN'); ?></td>
    <td><?php echo !empty($oc_st['tomorrow_ok']) ? oc_t('KACHEL.MORGEN_DA') : oc_t('KACHEL.MORGEN_OFFEN'); ?></td></tr>
<tr><td><?php echo oc_t('KACHEL.KONTO'); ?></td>
    <td><?php echo $oc_zug['email'] !== '' ? oc_t('KACHEL.KONTO_DA') : oc_t('KACHEL.KONTO_LEER'); ?></td></tr>
<tr><td>MQTT</td>
    <td><?php
if (empty($oc_cfg['mqtt_enabled'])) {
    echo '<span class="sm-aus">' . oc_t('KACHEL.MQTT_AUS') . '</span>';
} elseif ($oc_gw['vorhanden'] && !$oc_gw['autostart']) {
    echo '<span class="sm-aus">' . oc_t('KACHEL.MQTT_OHNE_AUTOSTART') . '</span>';
} else {
    echo '<span class="sm-an">' . oc_t('KACHEL.MQTT_EIN') . '</span>';
}
?></td></tr>
</table>

<!-- Reiterleiste: echte Links, JavaScript faengt den Klick ab. -->
<?php
/*
 * Die Reiter waren schon echte Verweise - was fehlte, war die Klasse
 * sm-active AUF DEM SERVER.
 *
 * .sm-seite steht auf display:none, sichtbar wird eine Flaeche erst durch
 * .sm-active. Diese Klasse vergab bis 0.9.1 ausschliesslich das JavaScript
 * am Seitenende; im ausgelieferten HTML kam sm-active gar nicht vor. Ohne
 * JavaScript standen Kopfzeile und Reiterleiste da, darunter nichts.
 *
 * $oc_tab wurde serverseitig laengst ermittelt und nur ans JavaScript
 * weitergereicht. Diese Liste, die Positivliste in $oc_muster und die id
 * der Flaechen muessen deckungsgleich bleiben - alle drei.
 */
$oc_reiter = array(
    'tab-settings' => oc_t('REITER.EINSTELLUNGEN'),
    'tab-schaubild' => oc_t('SCHAUBILD.REITER'),
    'tab-mqtt'     => oc_t('REITER.MQTT'),
    'tab-loxone'   => oc_t('REITER.LOXONE'),
    'tab-costs'    => oc_t('REITER.KOSTEN'),
    'tab-test'     => oc_t('REITER.TEST'),
    'tab-log'      => oc_t('REITER.LOG'),
);
?>
<?php
/* DIE REITERLEISTE STEHT AUSGESCHRIEBEN - das ist Absicht.
 *
 * Bis 1.1.1 entstand sie aus einer foreach-Schleife. Das sieht sauberer aus
 * und hat einen Preis, den man nicht sieht: hausstandard_pruefen.py findet
 * die Reiter dann nicht mehr und meldet in der Spalte "tab" einen Strich -
 * seit jeher, ohne dass es jemandem aufgefallen waere. Eine Bauweise, die
 * eine Pruefung blind macht, kostet mehr, als sie spart.
 *
 * Die Aufloesung ist nicht "Schleife oder Hand", sondern beides:
 * ausschreiben UND die Uebereinstimmung nachrechnen lassen. Die Prueffzeile
 * im Reiter Test haelt die DREI Stellen gegeneinander - die Positivliste
 * $oc_muster, dieses Feld $oc_reiter und die ids der Flaechen. Wer einen
 * Reiter ergaenzt und eine der drei vergisst, bekommt dort ein Kreuz statt
 * einer Seite, die nach jedem Absenden auf Einstellungen zurueckspringt.
 */
?>
<div class="sm-tabs">
    <a class="sm-tab<?php echo $oc_tab === 'tab-settings' ? ' sm-active' : ''; ?>" data-ziel="tab-settings"
       href="index.php?form=settings"><?php echo $oc_reiter['tab-settings']; ?></a>
    <a class="sm-tab<?php echo $oc_tab === 'tab-schaubild' ? ' sm-active' : ''; ?>" data-ziel="tab-schaubild"
       href="index.php?form=schaubild"><?php echo $oc_reiter['tab-schaubild']; ?></a>
    <a class="sm-tab<?php echo $oc_tab === 'tab-mqtt' ? ' sm-active' : ''; ?>" data-ziel="tab-mqtt"
       href="index.php?form=mqtt"><?php echo $oc_reiter['tab-mqtt']; ?></a>
    <a class="sm-tab<?php echo $oc_tab === 'tab-loxone' ? ' sm-active' : ''; ?>" data-ziel="tab-loxone"
       href="index.php?form=loxone"><?php echo $oc_reiter['tab-loxone']; ?></a>
    <a class="sm-tab<?php echo $oc_tab === 'tab-costs' ? ' sm-active' : ''; ?>" data-ziel="tab-costs"
       href="index.php?form=costs"><?php echo $oc_reiter['tab-costs']; ?></a>
    <a class="sm-tab<?php echo $oc_tab === 'tab-test' ? ' sm-active' : ''; ?>" data-ziel="tab-test"
       href="index.php?form=test"><?php echo $oc_reiter['tab-test']; ?></a>
    <a class="sm-tab<?php echo $oc_tab === 'tab-log' ? ' sm-active' : ''; ?>" data-ziel="tab-log"
       href="index.php?form=log"><?php echo $oc_reiter['tab-log']; ?></a>
</div>

<!-- ==================== Reiter: Einstellungen ==================== -->
<div class="sm-seite<?php echo $oc_tab === 'tab-settings' ? ' sm-active' : ''; ?>" id="tab-settings">
<div class="sm-hinweis"><?php echo oc_t('EINST.WAS_IST_DAS'); ?></div>

<h2><?php echo oc_t('EINST.H_ZUGANG'); ?></h2>
<div class="sm-hinweis"><?php echo oc_t('EINST.ZUGANG_ERKLAERUNG'); ?></div>
<?php ob_start(); /* X-2: das Formular laeuft durch oc_eingaben_einsetzen() */ ?>
<form action="index.php" method="post" autocomplete="off">
<input data-role="none" type="hidden" name="fmt" value="<?php echo oc_e($oc_fmt); ?>">
<input data-role="none" type="hidden" name="save_zugang" value="1">
<input data-role="none" type="hidden" name="activetab" value="tab-settings">
<div class="sm-reihe">
  <div>
    <label><?php echo oc_t('EINST.EMAIL'); ?></label>
    <input data-role="none" type="text" name="z_email" value="<?php echo oc_e($oc_zug['email']); ?>"
           placeholder="dein.name@mail.de">
    <div class="sm-hilfe"><?php echo oc_t('EINST.EMAIL_HILFE'); ?></div>
  </div>
  <div>
    <label><?php echo oc_t('EINST.PASSWORT'); ?></label>
    <input data-role="none" type="password" name="z_passwort" value="" autocomplete="new-password"
           placeholder="<?php echo $oc_zug['passwort'] !== ''
               ? oc_e(str_replace('%N%', strlen($oc_zug['passwort']), oc_t('EINST.PW_HINTERLEGT')))
               : oc_e(oc_t('EINST.PW_LEER')); ?>">
    <div class="sm-hilfe"><?php echo oc_t('EINST.PASSWORT_HILFE'); ?></div>
  </div>
  <div>
    <label><?php echo oc_t('EINST.KONTO'); ?></label>
    <input data-role="none" type="text" name="z_konto" value="<?php echo oc_e($oc_zug['konto']); ?>"
           placeholder="A-1234ABCD">
    <div class="sm-hilfe"><?php echo oc_t('EINST.KONTO_HILFE'); ?></div>
  </div>
</div>
<label style="display:inline-flex;align-items:center;gap:6px;margin-top:10px;font-weight:600;">
  <input data-role="none" type="checkbox" name="zugang_loeschen" value="1">
  <?php echo oc_t('EINST.ZUGANG_LOESCHEN'); ?>
</label>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-aktion"></i><?php echo oc_t('LEGENDE.AKTION'); ?></span>
<span><i class="sm-punkt sm-b-lesen"></i><?php echo oc_t('LEGENDE.LESEN'); ?></span>
</div>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?php echo oc_t('EINST.ZUGANG_SPEICHERN'); ?></button>
</div>
<div class="sm-hilfe"><?php echo str_replace('%F%',
    '<span class="sm-mono">' . oc_e($oc_p['zugang']) . '</span>', oc_t('EINST.ZUGANG_DATEI')); ?></div>
</form>
<?php echo oc_eingaben_einsetzen(ob_get_clean(), 'save_zugang', $oc_eingaben); ?>

<?php ob_start(); /* X-2 */ ?>
<form action="index.php" method="post" autocomplete="off">
<input data-role="none" type="hidden" name="fmt" value="<?php echo oc_e($oc_fmt); ?>">
<input data-role="none" type="hidden" name="save" value="1">
<input data-role="none" type="hidden" name="activetab" value="tab-settings">

<h2><?php echo oc_t('EINST.H_BETRIEB'); ?></h2>
<label style="display:inline-flex;align-items:center;gap:6px;font-weight:600;">
  <input data-role="none" type="checkbox" name="enabled" <?php echo !empty($oc_cfg['enabled']) ? 'checked' : ''; ?>>
  <?php echo oc_t('EINST.AKTIV'); ?>
</label>
<div class="sm-hilfe"><?php echo oc_t('EINST.AKTIV_HILFE'); ?></div>

<label style="display:inline-flex;align-items:center;gap:6px;margin-top:12px;font-weight:600;">
  <input data-role="none" type="checkbox" name="demo" <?php echo !empty($oc_cfg['demo']) ? 'checked' : ''; ?>>
  <?php echo oc_t('EINST.DEMO'); ?>
</label>
<div class="sm-hilfe"><?php echo oc_t('EINST.DEMO_HILFE'); ?></div>
<div class="sm-reihe">
  <div>
    <label><?php echo oc_t('EINST.DEMO_AUFSCHLAG'); ?></label>
    <input data-role="none" type="text" name="demo_aufschlag" value="<?php echo oc_e($oc_cfg['demo_aufschlag']); ?>" placeholder="15.0">
  </div>
  <div>
    <label><?php echo oc_t('EINST.DEMO_VAT'); ?></label>
    <input data-role="none" type="text" name="demo_vat" value="<?php echo oc_e($oc_cfg['demo_vat']); ?>" placeholder="19">
  </div>
  <div></div>
</div>

<h2><?php echo oc_t('EINST.H_BEWERTUNG'); ?></h2>
<div class="sm-hilfe"><?php echo oc_t('EINST.BEWERTUNG_HILFE'); ?></div>
<div class="sm-reihe">
  <div>
    <label><?php echo oc_t('EINST.CHEAP'); ?></label>
    <input data-role="none" type="text" name="cheap" value="<?php echo oc_e($oc_cfg['cheap']); ?>" placeholder="20">
  </div>
  <div>
    <label><?php echo oc_t('EINST.EXPENSIVE'); ?></label>
    <input data-role="none" type="text" name="expensive" value="<?php echo oc_e($oc_cfg['expensive']); ?>" placeholder="35">
  </div>
  <div>
    <label><?php echo oc_t('EINST.WINDOW'); ?></label>
    <input data-role="none" type="text" name="window" value="<?php echo (int) $oc_cfg['window']; ?>" placeholder="3">
    <div class="sm-hilfe"><?php echo oc_t('EINST.WINDOW_HILFE'); ?></div>
  </div>
</div>

<h2><?php echo oc_t('PLAN.H_TITEL'); ?></h2>
<div class="sm-hinweis"><?php echo oc_t('PLAN.ERKLAERUNG'); ?></div>
<div class="sm-row">
  <div><label><?php echo oc_t('PLAN.L_BUDGET_KW'); ?></label>
    <input data-role="none" type="text" name="budget_kw" value="<?php echo oc_e($oc_cfg['budget_kw']); ?>" placeholder="0">
    <div class="sm-hilfe"><?php echo oc_t('PLAN.H_BUDGET_KW'); ?></div></div>
  <div><label><?php echo oc_t('PLAN.L_PV_BONUS'); ?></label>
    <input data-role="none" type="text" name="pv_bonus" value="<?php echo oc_e($oc_cfg['pv_bonus']); ?>" placeholder="0">
    <div class="sm-hilfe"><?php echo oc_t('PLAN.H_PV_BONUS'); ?></div></div>
  <div><label><?php echo oc_t('PLAN.L_PV_SCHWELLE'); ?></label>
    <input data-role="none" type="number" name="pv_schwelle" value="<?php echo (int) $oc_cfg['pv_schwelle']; ?>" min="1" max="100000">
    <div class="sm-hilfe"><?php echo oc_t('PLAN.H_PV_SCHWELLE'); ?></div></div>
</div>
<div class="sm-row">
  <div><label><?php echo oc_t('PLAN.L_BUDGET2_KW'); ?></label>
    <input data-role="none" type="text" name="budget2_kw" value="<?php echo oc_e($oc_cfg['budget2_kw']); ?>" placeholder="0">
    <div class="sm-hilfe"><?php echo oc_t('PLAN.H_BUDGET2_KW'); ?></div></div>
  <div><label><?php echo oc_t('PLAN.L_BUDGET2_VON'); ?></label>
    <input data-role="none" type="number" name="budget2_von" value="<?php echo (int) $oc_cfg['budget2_von']; ?>" min="0" max="23"></div>
  <div><label><?php echo oc_t('PLAN.L_BUDGET2_BIS'); ?></label>
    <input data-role="none" type="number" name="budget2_bis" value="<?php echo (int) $oc_cfg['budget2_bis']; ?>" min="0" max="23">
    <div class="sm-hilfe"><?php echo oc_t('PLAN.H_BUDGET2_ZEIT'); ?></div></div>
</div>
<label style="display:inline-flex;align-items:center;gap:8px;margin-top:8px;font-weight:600;">
  <input data-role="none" type="checkbox" name="hysterese" <?php echo !empty($oc_cfg['hysterese']) ? 'checked' : ''; ?>>
  <?php echo oc_t('PLAN.L_HYSTERESE'); ?>
</label>
<div class="sm-hilfe"><?php echo oc_t('PLAN.H_HYSTERESE'); ?></div>
<div class="sm-row">
  <div><label><?php echo oc_t('PLAN.L_PV_QUELLE'); ?></label>
    <select data-role="none" name="pv_quelle">
<?php foreach (array('', 'forecast_solar', 'objekt', 'liste') as $oc_q2) { ?>
      <option value="<?php echo oc_e($oc_q2); ?>"<?php echo $oc_cfg['pv_quelle'] === $oc_q2 ? ' selected' : ''; ?>><?php echo oc_e(oc_t('PLAN.QUELLE_' . ($oc_q2 === '' ? 'AUS' : strtoupper($oc_q2)))); ?></option>
<?php } ?>
    </select></div>
  <div><label><?php echo oc_t('PLAN.L_PV_URL'); ?></label>
    <input data-role="none" type="text" name="pv_url" value="<?php echo oc_e($oc_cfg['pv_url']); ?>" placeholder="https://api.forecast.solar/estimate/...">
    <div class="sm-hilfe"><?php echo oc_t('PLAN.H_PV_URL'); ?></div>
    <div class="sm-hilfe"><a href="https://azimut.polka-umwelt.de/" target="_blank" rel="noopener"><?php echo oc_e(oc_t('PLAN.AZIMUT_LINK')); ?></a>. <?php echo oc_e(oc_t('PLAN.AZIMUT_PV')); ?></div></div>
  <div><label><?php echo oc_t('PLAN.L_PV_EINHEIT'); ?></label>
    <select data-role="none" name="pv_einheit">
<?php foreach (array('wh', 'w', 'kw') as $oc_e4) { ?>
      <option value="<?php echo $oc_e4; ?>"<?php echo $oc_cfg['pv_einheit'] === $oc_e4 ? ' selected' : ''; ?>><?php echo oc_e(oc_t('PLAN.EINHEIT_' . strtoupper($oc_e4))); ?></option>
<?php } ?>
    </select>
    <div class="sm-hilfe"><?php echo oc_t('PLAN.H_PV_EINHEIT'); ?></div></div>
</div>
<div class="sm-row">
  <div><label><?php echo oc_t('PLAN.L_PV_PFAD'); ?></label>
    <input data-role="none" type="text" name="pv_pfad" value="<?php echo oc_e($oc_cfg['pv_pfad']); ?>" placeholder="forecasts">
    <div class="sm-hilfe"><?php echo oc_t('PLAN.H_PV_PFAD'); ?></div></div>
  <div><label><?php echo oc_t('PLAN.L_PV_ZEITFELD'); ?></label>
    <input data-role="none" type="text" name="pv_zeitfeld" value="<?php echo oc_e($oc_cfg['pv_zeitfeld']); ?>" placeholder="period_end"></div>
  <div><label><?php echo oc_t('PLAN.L_PV_WERTFELD'); ?></label>
    <input data-role="none" type="text" name="pv_wertfeld" value="<?php echo oc_e($oc_cfg['pv_wertfeld']); ?>" placeholder="pv_estimate">
    <div class="sm-hilfe"><?php echo oc_t('PLAN.H_PV_FELDER'); ?></div></div>
</div>
<div class="sm-row">
  <div><label><?php echo oc_t('PLAN.L_SOC_URL'); ?></label>
    <input data-role="none" type="text" name="soc_url" value="<?php echo oc_e($oc_cfg['soc_url']); ?>" placeholder="http://loxberry/plugins/...">
    <div class="sm-hilfe"><?php echo oc_t('PLAN.H_SOC_URL'); ?></div></div>
  <div><label><?php echo oc_t('PLAN.L_SOC_PFAD'); ?></label>
    <input data-role="none" type="text" name="soc_pfad" value="<?php echo oc_e($oc_cfg['soc_pfad']); ?>" placeholder="geraete.1.soc">
    <div class="sm-hilfe"><?php echo oc_t('PLAN.H_SOC_PFAD'); ?></div></div>
</div>

<h2><?php echo oc_t('VERB.H_TITEL'); ?></h2>
<div class="sm-hinweis"><?php echo oc_t('VERB.ERKLAERUNG'); ?></div>
<div class="sm-row">
  <div><label><?php echo oc_t('VERB.L_QUELLE'); ?></label>
    <select data-role="none" name="verbrauch_quelle">
<?php foreach (array('', 'objekt', 'liste') as $oc_q3) { ?>
      <option value="<?php echo oc_e($oc_q3); ?>"<?php echo $oc_cfg['verbrauch_quelle'] === $oc_q3 ? ' selected' : ''; ?>><?php echo oc_e(oc_t('PLAN.QUELLE_' . ($oc_q3 === '' ? 'AUS' : strtoupper($oc_q3)))); ?></option>
<?php } ?>
    </select></div>
  <div><label><?php echo oc_t('VERB.L_URL'); ?></label>
    <input data-role="none" type="text" name="verbrauch_url" value="<?php echo oc_e($oc_cfg['verbrauch_url']); ?>" placeholder="http://loxberry/plugins/...">
    <div class="sm-hilfe"><?php echo oc_t('VERB.H_URL'); ?></div></div>
  <div><label><?php echo oc_t('VERB.L_EINHEIT'); ?></label>
    <select data-role="none" name="verbrauch_einheit">
<?php foreach (array('wh', 'w', 'kw') as $oc_e5) { ?>
      <option value="<?php echo $oc_e5; ?>"<?php echo $oc_cfg['verbrauch_einheit'] === $oc_e5 ? ' selected' : ''; ?>><?php echo oc_e(oc_t('PLAN.EINHEIT_' . strtoupper($oc_e5))); ?></option>
<?php } ?>
    </select></div>
</div>
<div class="sm-row">
  <div><label><?php echo oc_t('VERB.L_PFAD'); ?></label>
    <input data-role="none" type="text" name="verbrauch_pfad" value="<?php echo oc_e($oc_cfg['verbrauch_pfad']); ?>" placeholder="werte"></div>
  <div><label><?php echo oc_t('VERB.L_ZEITFELD'); ?></label>
    <input data-role="none" type="text" name="verbrauch_zeitfeld" value="<?php echo oc_e($oc_cfg['verbrauch_zeitfeld']); ?>" placeholder="zeit"></div>
  <div><label><?php echo oc_t('VERB.L_WERTFELD'); ?></label>
    <input data-role="none" type="text" name="verbrauch_wertfeld" value="<?php echo oc_e($oc_cfg['verbrauch_wertfeld']); ?>" placeholder="wh">
    <div class="sm-hilfe"><?php echo oc_t('VERB.H_FELDER'); ?></div></div>
</div>
<?php
/* Was zuletzt geholt wurde - und der Grund, wenn nichts ankam. Ohne diese
 * Zeile weiss niemand, ob die Adresse taugt: der Kostenvergleich saehe
 * genauso aus wie mit dem geschaetzten Profil. */
$oc_vb = oc_verbrauch();
if ($oc_cfg['verbrauch_quelle'] !== '') { ?>
<div class="sm-hinweis"><?php
if (is_array($oc_vb['profil'])) {
    echo str_replace('%T%', (int) $oc_vb['tage'], oc_t('VERB.STAND_OK'));
} else {
    echo str_replace('%M%', oc_e($oc_vb['meldung'] !== '' ? $oc_vb['meldung'] : '-'),
        oc_t('VERB.STAND_FEHLT'));
}
?></div>
<?php } ?>
<?php $oc_umw = oc_umwelt();
if ($oc_cfg['pv_quelle'] !== '' || $oc_cfg['soc_url'] !== '') { ?>
<div class="sm-hinweis">
  <?php /* Ohne oc_e(): der Text enthaelt absichtlich <b>-Auszeichnung. Mit
           Maskierung stand hier woertlich "<b>" auf der Seite. Die beiden
           eingesetzten Werte sind unbedenklich - oc_num() liefert eine
           formatierte Zahl, sonst steht dort ein Gedankenstrich. */
        echo sprintf(oc_t('PLAN.STAND'),
      $oc_umw['pv_summe'] === null ? '–' : oc_num($oc_umw['pv_summe'], 1),
      $oc_umw['soc'] === null ? '–' : oc_num($oc_umw['soc'], 0)); ?>
<?php if (!empty($oc_umw['pv_meldung'])) { ?>
  <br>PV: <?php echo oc_e(oc_t('PLANMELD.' . $oc_umw['pv_meldung'])); ?>
<?php } ?>
<?php if (!empty($oc_umw['soc_meldung'])) { ?>
  <br><?php echo oc_t('PLAN.SPEICHER'); ?>: <?php echo oc_e(oc_t('PLANMELD.' . $oc_umw['soc_meldung'])); ?>
<?php } ?>
</div>
<?php } ?>

<h2><?php echo oc_t('REGEL.H_TITEL'); ?></h2>
<div class="sm-hinweis"><?php echo oc_t('REGEL.ERKLAERUNG'); ?></div>
<?php for ($oc_i = 0; $oc_i < OC_REGELN; $oc_i++) {
    $oc_rr = $oc_cfg['regeln'][$oc_i]; ?>
<div class="sm-step">
  <label style="display:inline-flex;align-items:center;gap:8px;font-weight:600;">
    <input data-role="none" type="checkbox" name="r_aktiv[<?php echo $oc_i; ?>]" value="1" <?php echo !empty($oc_rr['aktiv']) ? 'checked' : ''; ?>>
    <?php echo sprintf(oc_t('REGEL.L_AKTIV'), $oc_i + 1); ?>
  </label>
  <div class="sm-row" style="margin-top:8px;">
    <div><label><?php echo oc_t('REGEL.L_NAME'); ?></label>
      <input data-role="none" type="text" name="r_name[<?php echo $oc_i; ?>]" value="<?php echo oc_e($oc_rr['name']); ?>" placeholder="<?php echo oc_t('REGEL.P_NAME'); ?>"></div>
    <div><label><?php echo oc_t('REGEL.L_ART'); ?></label>
      <select data-role="none" name="r_art[<?php echo $oc_i; ?>]">
<?php /* Die Liste kommt aus oc_regel_arten(). Bis 1.0.9 stand sie hier
         ein zweites Mal - eine neue Art waere an einer der beiden
         Stellen vergessen worden, und das Formular haette etwas
         angeboten, das die Konfiguration wieder verwirft. */
foreach (oc_regel_arten() as $oc_a) { ?>
        <option value="<?php echo $oc_a; ?>"<?php echo $oc_rr['art'] === $oc_a ? ' selected' : ''; ?>><?php echo oc_e(oc_t('REGEL.ART_' . strtoupper($oc_a))); ?></option>
<?php } ?>
      </select></div>
  </div>
  <div class="sm-row">
    <div><label><?php echo oc_t('REGEL.L_N'); ?></label>
      <input data-role="none" type="number" name="r_n[<?php echo $oc_i; ?>]" value="<?php echo (int) $oc_rr['n']; ?>" min="1" max="12"></div>
    <div><label><?php echo oc_t('REGEL.L_SCHWELLE'); ?></label>
      <input data-role="none" type="text" name="r_schwelle[<?php echo $oc_i; ?>]" value="<?php echo oc_e($oc_rr['schwelle']); ?>"></div>
    <div><label><?php echo oc_t('REGEL.L_PROZENT'); ?></label>
      <input data-role="none" type="number" name="r_prozent[<?php echo $oc_i; ?>]" value="<?php echo (int) $oc_rr['prozent']; ?>" min="0" max="90"></div>
  </div>
  <div class="sm-row">
    <div><label><?php echo oc_t('REGEL.L_VON'); ?></label>
      <input data-role="none" type="number" name="r_von[<?php echo $oc_i; ?>]" value="<?php echo (int) $oc_rr['von']; ?>" min="0" max="23"></div>
    <div><label><?php echo oc_t('REGEL.L_BIS'); ?></label>
      <input data-role="none" type="number" name="r_bis[<?php echo $oc_i; ?>]" value="<?php echo (int) $oc_rr['bis']; ?>" min="0" max="23"></div>
    <div><label><?php echo oc_t('REGEL.L_HORIZONT'); ?></label>
      <input data-role="none" type="number" name="r_horizont[<?php echo $oc_i; ?>]" value="<?php echo (int) $oc_rr['horizont']; ?>" min="1" max="48"></div>
    <div><label><?php echo oc_t('REGEL.L_FRIST'); ?></label>
      <select data-role="none" name="r_frist[<?php echo $oc_i; ?>]">
        <option value="-1"<?php echo (int) $oc_rr['frist'] < 0 ? ' selected' : ''; ?>><?php echo oc_t('REGEL.FRIST_KEINE'); ?></option>
<?php for ($oc_h = 0; $oc_h < 24; $oc_h++) { ?>
        <option value="<?php echo $oc_h; ?>"<?php echo (int) $oc_rr['frist'] === $oc_h ? ' selected' : ''; ?>><?php echo sprintf('%02d:00', $oc_h); ?></option>
<?php } ?>
      </select>
      <div class="sm-hilfe"><?php echo oc_t('REGEL.H_FRIST'); ?></div></div>
  </div>
  <div class="sm-row">
    <div><label><?php echo oc_t('REGEL.L_RANG'); ?></label>
      <input data-role="none" type="number" name="r_rang[<?php echo $oc_i; ?>]" value="<?php echo (int) $oc_rr['rang']; ?>" min="1" max="99">
      <div class="sm-hilfe"><?php echo oc_t('REGEL.H_RANG'); ?></div></div>
    <div><label><?php echo oc_t('REGEL.L_LEISTUNG'); ?></label>
      <input data-role="none" type="text" name="r_leistung[<?php echo $oc_i; ?>]" value="<?php echo oc_e($oc_rr['leistung']); ?>" placeholder="0">
      <div class="sm-hilfe"><?php echo oc_t('REGEL.H_LEISTUNG'); ?></div></div>
    <div><label><?php echo oc_t('REGEL.L_ENERGIE'); ?></label>
      <input data-role="none" type="text" name="r_energie[<?php echo $oc_i; ?>]" value="<?php echo oc_e($oc_rr['energie']); ?>" placeholder="0">
      <div class="sm-hilfe"><?php echo oc_t('REGEL.H_ENERGIE'); ?></div></div>
  </div>
  <div class="sm-row">
    <div><label><?php echo oc_t('REGEL.L_PV_SPERRE'); ?></label>
      <input data-role="none" type="text" name="r_pv_sperre[<?php echo $oc_i; ?>]" value="<?php echo oc_e($oc_rr['pv_sperre']); ?>" placeholder="0">
      <div class="sm-hilfe"><?php echo oc_t('REGEL.H_PV_SPERRE'); ?></div></div>
    <div><label><?php echo oc_t('REGEL.L_SOC_MIN'); ?></label>
      <input data-role="none" type="number" name="r_soc_min[<?php echo $oc_i; ?>]" value="<?php echo (int) $oc_rr['soc_min']; ?>" min="0" max="100"></div>
    <div><label><?php echo oc_t('REGEL.L_SOC_MAX'); ?></label>
      <input data-role="none" type="number" name="r_soc_max[<?php echo $oc_i; ?>]" value="<?php echo (int) $oc_rr['soc_max']; ?>" min="0" max="100">
      <div class="sm-hilfe"><?php echo oc_t('REGEL.H_SOC'); ?></div></div>
  </div>
  <div class="sm-row">
    <div><label><?php echo oc_t('REGEL.L_MIN_LAUF'); ?></label>
      <input data-role="none" type="number" name="r_min_lauf[<?php echo $oc_i; ?>]" value="<?php echo (int) $oc_rr['min_lauf']; ?>" min="0" max="720">
      <div class="sm-hilfe"><?php echo oc_t('REGEL.H_MIN_LAUF'); ?></div></div>
    <div><label><?php echo oc_t('REGEL.L_MIN_PAUSE'); ?></label>
      <input data-role="none" type="number" name="r_min_pause[<?php echo $oc_i; ?>]" value="<?php echo (int) $oc_rr['min_pause']; ?>" min="0" max="720">
      <div class="sm-hilfe"><?php echo oc_t('REGEL.H_MIN_PAUSE'); ?></div></div>
    <div></div>
  </div>
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="r_neg[<?php echo $oc_i; ?>]" value="1" <?php echo !empty($oc_rr['neg']) ? 'checked' : ''; ?>>
    <?php echo oc_t('REGEL.L_NEG'); ?>
  </label>
  <div class="sm-hilfe"><?php echo sprintf(oc_t('REGEL.H_AUSGANG'), $oc_i + 1, $oc_i + 1, $oc_i + 1, $oc_i + 1); ?></div>
</div>
<?php } ?>
<div class="sm-feld">
  <label for="profil_ein"><?php echo oc_t('REGEL.L_PROFIL'); ?></label>
  <select data-role="none" id="profil_ein" name="profil_ein">
<?php foreach (array('aus', 'absolut', 'relativ', 'beides') as $oc_pv) { ?>
    <option value="<?php echo $oc_pv; ?>"<?php echo (string) $oc_cfg['profil_ein'] === $oc_pv ? ' selected' : ''; ?>><?php echo oc_e(oc_t('REGEL.PROFIL_' . strtoupper($oc_pv))); ?></option>
<?php } ?>
  </select>
  <div class="sm-hilfe"><?php echo oc_t('REGEL.H_PROFIL'); ?></div>
</div>

<h2><?php echo oc_t('EINST.H_CO2'); ?></h2>
<label style="display:inline-flex;align-items:center;gap:6px;font-weight:600;">
  <input data-role="none" type="checkbox" name="co2_enabled" <?php echo !empty($oc_cfg['co2_enabled']) ? 'checked' : ''; ?>>
  <?php echo oc_t('EINST.CO2_AN'); ?>
</label>
<div class="sm-hilfe"><?php echo oc_t('EINST.CO2_HILFE'); ?></div>
<div class="sm-reihe">
  <div>
    <label><?php echo oc_t('EINST.CO2_CLEAN'); ?></label>
    <input data-role="none" type="text" name="co2_clean" value="<?php echo oc_e($oc_cfg['co2_clean']); ?>" placeholder="200">
  </div>
  <div></div><div></div>
</div>

<h2><?php echo oc_t('EINST.H_MELDUNG'); ?></h2>
<label style="display:inline-flex;align-items:center;gap:6px;font-weight:600;">
  <input data-role="none" type="checkbox" name="notify_audio" <?php echo !empty($oc_cfg['notify']['audio']) ? 'checked' : ''; ?>>
  <?php echo oc_t('EINST.ANSAGE_AN'); ?>
</label><br>
<label style="display:inline-flex;align-items:center;gap:6px;margin-top:6px;font-weight:600;">
  <input data-role="none" type="checkbox" name="notify_push" <?php echo !empty($oc_cfg['notify']['push']) ? 'checked' : ''; ?>>
  <?php echo oc_t('EINST.PUSH_AN'); ?>
</label>
<div class="sm-hilfe"><?php echo oc_t('EINST.PUSH_HILFE'); ?></div>

<h3><?php echo oc_t('EINST.STUNDEN'); ?></h3>
<div class="sm-hilfe"><?php echo oc_t('EINST.STUNDEN_HILFE'); ?></div>
<div class="sm-stunden">
<?php for ($oc_h = 0; $oc_h < 24; $oc_h++) { ?>
  <label><input data-role="none" type="checkbox" name="hours[]" value="<?php echo $oc_h; ?>"
    <?php echo in_array($oc_h, $oc_hoursel, true) ? 'checked' : ''; ?>>
    <?php printf('%02d:00', $oc_h); ?></label>
<?php } ?>
</div>
<label style="display:inline-flex;align-items:center;gap:6px;margin-top:8px;font-weight:600;">
  <input data-role="none" type="checkbox" name="only_cheap" <?php echo !empty($oc_cfg['notify']['only_cheap']) ? 'checked' : ''; ?>>
  <?php echo oc_t('EINST.ONLY_CHEAP'); ?>
</label><br>
<label style="display:inline-flex;align-items:center;gap:6px;margin-top:6px;font-weight:600;">
  <input data-role="none" type="checkbox" name="neg_always" <?php echo !empty($oc_cfg['notify']['negative']) ? 'checked' : ''; ?>>
  <?php echo oc_t('EINST.NEG_ALWAYS'); ?>
</label><br>
<label style="display:inline-flex;align-items:center;gap:6px;margin-top:6px;font-weight:600;">
  <input data-role="none" type="checkbox" name="notify_tomorrow" <?php echo !empty($oc_cfg['notify']['tomorrow']) ? 'checked' : ''; ?>>
  <?php echo oc_t('EINST.TOMORROW'); ?>
</label>
<br>
<label style="display:inline-flex;align-items:center;gap:6px;font-weight:600;margin-top:6px;">
  <input data-role="none" type="checkbox" name="notify_lb" <?php echo !empty($oc_cfg['notify']['lb']) ? 'checked' : ''; ?>>
  <?php echo oc_t('EINST.NOTIFY_LB'); ?>
</label>
<div class="sm-row" style="max-width:260px;">
  <div><label><?php echo oc_t('EINST.NOTIFY_LB_STUNDEN'); ?></label>
    <input data-role="none" type="number" name="notify_lb_stunden" value="<?php echo (int) $oc_cfg['notify']['lb_stunden']; ?>" min="1" max="72"></div>
</div>
<div class="sm-hilfe"><?php echo oc_t('EINST.NOTIFY_LB_HILFE'); ?></div>

<h3><?php echo oc_t('SCHWELLE.TITEL'); ?></h3>
<label style="display:inline-flex;align-items:center;gap:6px;font-weight:600;">
  <input data-role="none" type="checkbox" name="schwelle_ein" <?php echo !empty($oc_cfg['schwelle_ein']) ? 'checked' : ''; ?>>
  <?php echo oc_t('SCHWELLE.EIN'); ?>
</label>
<div class="sm-hilfe"><?php echo oc_t('SCHWELLE.H_EIN'); ?></div>
<div class="sm-reihe">
  <div>
    <label><?php echo oc_t('SCHWELLE.CT'); ?></label>
    <input data-role="none" type="text" name="schwelle_ct" value="<?php echo oc_e($oc_cfg['schwelle_ct']); ?>" placeholder="20">
    <div class="sm-hilfe"><?php echo oc_t('SCHWELLE.H_CT'); ?></div>
  </div>
  <div>
    <label><?php echo oc_t('SCHWELLE.HYST'); ?></label>
    <input data-role="none" type="text" name="schwelle_hyst" value="<?php echo oc_e($oc_cfg['schwelle_hyst']); ?>" placeholder="1">
    <div class="sm-hilfe"><?php echo oc_t('SCHWELLE.H_HYST'); ?></div>
  </div>
  <div>
    <label><?php echo oc_t('SCHWELLE.SPERRE'); ?></label>
    <input data-role="none" type="text" name="schwelle_sperre" value="<?php echo (int) $oc_cfg['schwelle_sperre']; ?>" placeholder="60">
    <div class="sm-hilfe"><?php echo oc_t('SCHWELLE.H_SPERRE'); ?></div>
  </div>
</div>

<h3><?php echo oc_t('EINST.H_TTS'); ?></h3>
<div class="sm-hinweis"><?php echo oc_t('EINST.TTS_HAUSFORM'); ?></div>
<?php /* Seit 1.1.22 der Formular-Baustein der gemeinsamen Sprachausgabe (ansage_formular_html()): Klassen
         sm-feld, sm-hilfe, sm-hinweis aus der Vorlage; das Umschalt-Skript des Bausteins blendet ein Feld mit
         .sm-beanstandet nie aus. Die Eingaben nach einer Beanstandung setzt oc_eingaben_einsetzen() ein wie
         bei allen Feldern dieses Formulars (X-2); ein Sprechtoken steht nie in der Seite. */ ?>
<?php
/* oc_eingaben_einsetzen() kennt <input> und <select>, aber kein <textarea> - die Adressvorlage ist im
 * Baustein eines. Fuer sie setzt der Baustein Wert und Markierung selbst ('w', 'm'), aus denselben
 * Eingaben der Einmalmeldung. */
$oc_th = oc_ansage_opt();
$oc_th['w'] = function ($n, $g) use ($oc_eingaben) {
    return (($n === 'tts_template' || strpos($n, 'ansage_') === 0) && is_array($oc_eingaben) && isset($oc_eingaben['formular'], $oc_eingaben['werte'][$n])
            && $oc_eingaben['formular'] === 'save' && is_string($oc_eingaben['werte'][$n])) ? $oc_eingaben['werte'][$n] : $g;
};
$oc_th['m'] = function ($n) use ($oc_eingaben) {
    return (($n === 'tts_template' || strpos($n, 'ansage_') === 0) && is_array($oc_eingaben) && isset($oc_eingaben['formular'], $oc_eingaben['felder'])
            && $oc_eingaben['formular'] === 'save' && is_array($oc_eingaben['felder'])
            && in_array($n, $oc_eingaben['felder'], true)) ? ' class="sm-beanstandet" aria-invalid="true"' : '';
};
echo ansage_formular_html(oc_tts($oc_cfg), $oc_th + array(
/* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): Tabelle der weiteren Ausgabeziele; nach einer Beanstandung traegt sie das Eingetippte. */
'ziele' => oc_mit_zielen(),
'ziele_post' => (is_array($oc_eingaben) && isset($oc_eingaben['formular']) && $oc_eingaben['formular'] === 'save') ? oc_ziele_x2_post($oc_eingaben['werte']) : null), oc_ansage_k());
echo ansage_regeln_html(oc_ansage_regeln($oc_cfg), array(), array(), $oc_th + array('token_vor_ort' => true), oc_ansage_k());
echo oc_meld_form_html($oc_cfg);     // 1.1.47: Meldungen an SignalBot
?>
<div class="sm-hilfe"><?php echo sprintf(oc_t('EINST.TTS_TEST_HINWEIS'), '<b>' . oc_e(oc_t('REITER.TEST')) . '</b>'); ?></div>

<?php /* MQTT stand hier bis zu dieser Fassung. Es wohnt jetzt
         vollstaendig im Reiter MQTT - eine Sache, eine Stelle. */ ?>

<h2><?php echo oc_t('EINST.H_TOKEN'); ?></h2>
<div class="sm-hilfe"><?php echo oc_t('EINST.TOKEN_HILFE'); ?></div>
<div class="sm-pre"><?php echo oc_e($oc_endpunkt); ?>?token=<?php
    echo oc_e($oc_cfg['aktionstoken'] !== '' ? $oc_cfg['aktionstoken'] : oc_t('EINST.TOKEN_LEER'));
?>&amp;aktion=status</div>
<label style="display:inline-flex;align-items:center;gap:6px;font-weight:600;">
  <input data-role="none" type="checkbox" name="token_neu" value="1">
  <?php echo oc_t('EINST.TOKEN_NEU'); ?>
</label>

<h2><?php echo oc_t('EINST.H_VERBRAUCH'); ?></h2>
<div class="sm-hilfe"><?php echo oc_t('EINST.VERBRAUCH_HILFE'); ?></div>
<div class="sm-reihe">
  <div>
    <label><?php echo oc_t('EINST.CONSUMPTION'); ?></label>
    <input data-role="none" type="text" name="consumption" value="<?php echo (int) $oc_cfg['consumption']; ?>" placeholder="3500">
  </div>
  <div>
    <label><?php echo oc_t('EINST.SHIFT_KWH'); ?></label>
    <input data-role="none" type="text" name="shift_kwh" value="<?php echo oc_e($oc_cfg['shift_kwh']); ?>" placeholder="3.0">
    <div class="sm-hilfe"><?php echo oc_t('EINST.SHIFT_HILFE'); ?></div>
  </div>
  <div></div>
</div>
<h3><?php echo oc_t('EINST.MONATE'); ?></h3>
<div class="sm-hilfe"><?php echo oc_t('EINST.MONATE_HILFE'); ?></div>
<div class="sm-monate">
<?php
$oc_mnamen = array('MON.JAN', 'MON.FEB', 'MON.MAR', 'MON.APR', 'MON.MAI', 'MON.JUN',
                   'MON.JUL', 'MON.AUG', 'MON.SEP', 'MON.OKT', 'MON.NOV', 'MON.DEZ');
for ($oc_i = 0; $oc_i < 12; $oc_i++) { ?>
  <div><label><?php echo oc_t($oc_mnamen[$oc_i]); ?></label>
  <input data-role="none" type="text" name="months[<?php echo $oc_i; ?>]"
         value="<?php echo $oc_mon['kwh'][$oc_i] > 0 ? oc_e($oc_mon['kwh'][$oc_i]) : ''; ?>" placeholder="0"></div>
<?php } ?>
</div>

<h2><?php echo oc_t('EINST.H_VERGLEICH'); ?></h2>
<div class="sm-hilfe"><?php echo oc_t('EINST.VERGLEICH_HILFE'); ?></div>
<div class="sm-reihe">
  <div>
    <label><?php echo oc_t('EINST.FIXED_PRICE'); ?></label>
    <input data-role="none" type="text" name="fixed_price" value="<?php echo oc_e($oc_cfg['fixed_price']); ?>" placeholder="30.90">
  </div>
  <div>
    <label><?php echo oc_t('EINST.FIX_GRUND'); ?></label>
    <input data-role="none" type="text" name="fix_grund" value="<?php echo oc_e($oc_cfg['fix_grund']); ?>" placeholder="12.90">
  </div>
  <div>
    <label><?php echo oc_t('EINST.DYN_GRUND'); ?></label>
    <input data-role="none" type="text" name="dyn_grund" value="<?php echo oc_e($oc_cfg['dyn_grund']); ?>" placeholder="0">
    <div class="sm-hilfe"><?php echo oc_t('EINST.DYN_GRUND_HILFE'); ?></div>
  </div>
</div>
<div class="sm-reihe">
  <div>
    <label><?php echo oc_t('EINST.SOFORTBONUS'); ?></label>
    <input data-role="none" type="text" name="fix_sofortbonus" value="<?php echo oc_e($oc_cfg['fix_sofortbonus']); ?>" placeholder="0">
  </div>
  <div>
    <label><?php echo oc_t('EINST.NEUBONUS'); ?></label>
    <input data-role="none" type="text" name="fix_neubonus" value="<?php echo oc_e($oc_cfg['fix_neubonus']); ?>" placeholder="0">
  </div>
  <div>
    <label><?php echo oc_t('EINST.NEUBONUS_PCT'); ?></label>
    <input data-role="none" type="text" name="fix_neubonus_pct" value="<?php echo oc_e($oc_cfg['fix_neubonus_pct']); ?>" placeholder="0">
  </div>
  <div>
    <label><?php echo oc_t('EINST.RABATT'); ?></label>
    <input data-role="none" type="text" name="fix_rabatt" value="<?php echo oc_e($oc_cfg['fix_rabatt']); ?>" placeholder="0">
  </div>
</div>

<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?php echo oc_t('ALLGEMEIN.SPEICHERN'); ?></button>
</div>
</form>
<?php echo oc_eingaben_einsetzen(ob_get_clean(), 'save', $oc_eingaben); ?>

<h2><?= oc_t('EINST.H_SICHERUNG') ?></h2>
<div class="sm-hinweis"><?= oc_t('EINST.SICH_ERKLAERUNG') ?></div>
<div class="sm-warnung"><?= oc_t('EINST.SICH_WARNUNG') ?></div>
<?php
/* X-3 (Verbesserungsbau 30.09.2026): Wuerde ein gespeicherter Wert das
 * Zurueckspielen der eigenen Sicherung nicht bestehen, steht es HIER - am
 * Knopf, denn der Download selbst kann keine Seitenmeldung tragen. Gelb: die
 * Sicherung wird trotzdem geliefert. Dieselbe Pruefung wie beim
 * Zurueckspielen (oc_sicherung_altwerte() ruft oc_sicherung_lesen()). Mit
 * dem Haken "Zugangsdaten mitsichern" kommen deren Werte dazu - gezeigt wird,
 * was NUR dann zutrifft, als eigene Zeile. */
$oc_x3_ohne = oc_sicherung_altwerte(false);
$oc_x3_mit = ($oc_zug['email'] !== '' || $oc_zug['passwort'] !== '' || $oc_zug['konto'] !== '')
    ? array_values(array_diff(oc_sicherung_altwerte(true), $oc_x3_ohne)) : array();
if ($oc_x3_ohne || $oc_x3_mit) { ?>
<div class="sm-warnung"><?php echo oc_t('EINST.SICH_ALTWERT'); ?>
<?php if ($oc_x3_ohne) { ?><ul><?php foreach ($oc_x3_ohne as $oc_x3) { ?><li><?php echo oc_e($oc_x3); ?></li><?php } ?></ul><?php } ?>
<?php if ($oc_x3_mit) { ?><?php echo oc_t('EINST.SICH_ALTWERT_MIT'); ?><ul><?php foreach ($oc_x3_mit as $oc_x3) { ?><li><?php echo oc_e($oc_x3); ?></li><?php } ?></ul><?php } ?>
<?php echo oc_t('EINST.SICH_ALTWERT_HILFE'); ?></div>
<?php } ?>
<div class="sm-knopfreihe">
  <!-- ZWEI GETRENNTE Formulare. Das Sichern schickt einen Download und ruft
       exit auf; das Zurueckspielen braucht enctype="multipart/form-data".
       Wer beides in ein Formular legt, bekommt entweder keinen Upload oder
       einen Download, der das Speichern verschluckt. -->
  <form action="index.php" method="post">
<input data-role="none" type="hidden" name="fmt" value="<?php echo oc_e($oc_fmt); ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <label style="display:inline-flex;align-items:center;gap:6px;margin:0 10px 0 0;font-weight:600;font-size:0.9em;">
      <input data-role="none" type="checkbox" name="mit_zugang" value="1">
      <?= oc_t('EINST.SICH_MIT_ZUGANG') ?>
    </label>
    <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="oc_sichern" value="1"><?= oc_t('EINST.K_SICHERN') ?></button>
  </form>
</div>
<!-- ZWEITE REIHE, und das ist Absicht.
     Lesende und schaltende Knoepfe kommen nie in dieselbe Reihe.
     Hier waren 'Einstellungen sichern' (gruen, liest nur) und
     'Zurueckspielen' (orange, ueberschreibt die komplette
     Konfiguration samt Aktionstoken) nebeneinander - ausgerechnet
     dort, wo der Fehlgriff am teuersten ist. -->
<div class="sm-knopfreihe">
  <form action="index.php" method="post" enctype="multipart/form-data">
<input data-role="none" type="hidden" name="fmt" value="<?php echo oc_e($oc_fmt); ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <input data-role="none" type="file" name="oc_sicherung" accept=".json">
    <?= sicherung_haken_zeile(oc_sicherung_beschreibung(false)) ?>
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="oc_zurueck" value="1"><?= oc_t('EINST.K_ZURUECK') ?></button>
  </form>
</div>
<div class="sm-hilfe"><?= oc_t('EINST.SICH_MIT_ZUGANG_HILFE') ?></div>
</div><!-- /tab-settings -->

<!-- ==================== Reiter: Schaubild ==================== -->
<div class="sm-seite<?php echo $oc_tab === 'tab-schaubild' ? ' sm-active' : ''; ?>" id="tab-schaubild">
<h2><?php echo oc_t('SCHAUBILD.REITER'); ?></h2>
<?php echo schaubild_reiter_html($oc_sb, $oc_sb_felder); ?>
</div><!-- /tab-schaubild -->

<!-- ==================== Reiter: MQTT ==================== -->
<div class="sm-seite<?php echo $oc_tab === 'tab-mqtt' ? ' sm-active' : ''; ?>" id="tab-mqtt">

<h2>MQTT</h2>
<?php ob_start(); /* X-2 */ ?>
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="fmt" value="<?php echo oc_e($oc_fmt); ?>">
<input data-role="none" type="hidden" name="save_mqtt" value="1">
<input data-role="none" type="hidden" name="activetab" value="tab-mqtt">
<h2><?php echo oc_t('EINST.H_MQTT'); ?></h2>
<label style="display:inline-flex;align-items:center;gap:6px;font-weight:600;">
  <input data-role="none" type="checkbox" name="mqtt_enabled" <?php echo !empty($oc_cfg['mqtt_enabled']) ? 'checked' : ''; ?>>
  <?php echo oc_t('EINST.MQTT_AN'); ?>
</label>
<?php /* Gruppe 5 / MQTT (1.1.26, Entwurf oc 3.3): der Haken der Befehlsbruecke, ab Werk aus. */ ?>
<div style="margin-top:8px;">
<label style="display:inline-flex;align-items:center;gap:6px;font-weight:600;">
  <input data-role="none" type="checkbox" name="befehle_mqtt_ein" <?php echo !empty($oc_cfg['befehle_mqtt_ein']) ? 'checked' : ''; ?>>
  <?php echo oc_e(oc_t('BEFEHL.HAKEN_EIN')); ?>
</label>
<div class="sm-hilfe"><?php echo oc_t('BEFEHL.HAKEN_HILFE'); ?></div>
<?php if (empty($oc_cfg['mqtt_enabled'])) { ?>
<div class="sm-hilfe"><?php echo oc_t('BEFEHL.HAKEN_MQTT_AUS'); ?></div>
<?php } ?>
</div>
<div class="sm-reihe">
  <div>
    <label><?php echo oc_t('EINST.MQTT_TOPIC'); ?></label>
    <input data-role="none" type="text" name="mqtt_topic" value="<?php echo oc_e($oc_cfg['mqtt_topic']); ?>" placeholder="octopus">
    <div class="sm-hilfe"><?php echo oc_t('EINST.MQTT_TOPIC_HILFE'); ?></div>
  </div>
  <div></div><div></div>
</div>
<div class="sm-legende"><span><i class="sm-punkt sm-b-aktion"></i> <?php echo oc_t('LEGENDE.AKTION'); ?></span></div>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?php echo oc_t('ALLGEMEIN.SPEICHERN'); ?></button>
</div>
</form>
<?php echo oc_eingaben_einsetzen(ob_get_clean(), 'save_mqtt', $oc_eingaben); ?>
<h2><?php echo oc_t('MQTT.H_ZUSTAND'); ?></h2>
<div class="sm-hinweis"><?php echo oc_t('MQTT.GATEWAY_ERKLAERUNG'); ?></div>
<table class="sm-tbl">
<tr><th><?php echo oc_t('MQTT.SP_WAS'); ?></th><th><?php echo oc_t('MQTT.SP_WERT'); ?></th></tr>
<tr><td><?php echo oc_t('MQTT.AUTOSTART'); ?></td>
    <td><?php
    /* O9 (seit 1.1.16): ohne Mqtt-Abschnitt in der general.json ist der
     * Autostart nicht feststellbar - nicht "nein" (Regeln/04). */
    echo !$oc_gw['vorhanden'] ? oc_t('MQTT.NICHT_FESTSTELLBAR')
        : ($oc_gw['autostart']
        ? '<span class="sm-an">' . oc_t('ALLGEMEIN.JA') . '</span>'
        : '<span class="sm-aus">' . oc_t('ALLGEMEIN.NEIN') . '</span> &mdash; ' . oc_t('MQTT.AUTOSTART_AUS')); ?></td></tr>
<tr><td><?php echo oc_t('MQTT.BROKER'); ?></td>
    <td><span class="sm-mono"><?php echo oc_e($oc_gw['broker'] . ':' . $oc_gw['port']); ?></span></td></tr>
<tr><td><?php echo oc_t('MQTT.UDP'); ?></td>
    <td><span class="sm-mono"><?php echo (int) $oc_gw['udpport']; ?></span></td></tr>
<tr><td><?php echo oc_t('MQTT.LOKAL'); ?></td>
    <td><?php echo (int) $oc_gw['lokal'] === 1 ? oc_t('ALLGEMEIN.JA') : oc_t('ALLGEMEIN.NEIN'); ?></td></tr>
<tr><td><?php echo oc_t('MQTT.PLUGIN_AN'); ?></td>
    <td><?php echo !empty($oc_cfg['mqtt_enabled'])
        ? '<span class="sm-an">' . oc_t('ALLGEMEIN.JA') . '</span>'
        : '<span class="sm-aus">' . oc_t('ALLGEMEIN.NEIN') . '</span>'; ?></td></tr>
</table>

<h2><?php echo oc_t('MQTT.H_ABO'); ?></h2>
<div class="sm-step">
<b><?php echo oc_t('MQTT.ABO_TITEL'); ?></b><br>
<?php echo oc_t('MQTT.ABO_WEG'); ?>
<div class="sm-pre"><?php echo oc_e($oc_cfg['mqtt_topic']); ?>/#</div>
<b><?php echo oc_abo_text(); ?></b>
</div>

<h2><?php echo oc_t('MQTT.H_THEMEN'); ?></h2>
<div class="sm-hilfe"><?php echo str_replace('%P%',
    '<span class="sm-mono">' . oc_e($oc_cfg['mqtt_topic']) . '</span>', oc_t('MQTT.THEMEN_HILFE')); ?></div>
<div class="sm-hilfe"><?php echo oc_t('MQTT.RETAIN_TEXT'); ?></div>
<!-- Die Tabelle hat mehr als sechs Spalten nicht - sie bleibt schmal.
     Die Retain-Spalte kommt aus oc_retain_fuer(), also aus derselben
     Quelle, die auch sendet: zwei Listen liefen sonst auseinander. -->
<table class="sm-tbl">
<tr><th><?php echo oc_t('MQTT.SP_THEMA'); ?></th><th><?php echo oc_t('MQTT.SP_BEDEUTUNG'); ?></th>
    <th><?php echo oc_t('MQTT.SP_EINHEIT'); ?></th><th><?php echo oc_t('MQTT.SP_RETAIN'); ?></th>
    <th><?php echo oc_t('MQTT.SP_AKTUELL'); ?></th></tr>
<?php $oc_werte = oc_werte($oc_st); foreach (oc_themen() as $oc_k => $oc_info) { ?>
<tr><td><span class="sm-mono"><?php echo oc_e($oc_cfg['mqtt_topic'] . '/' . $oc_k); ?></span></td>
    <td><?php echo oc_e(oc_thema_text($oc_info)); ?></td>
    <td><?php echo oc_e($oc_info[1]); ?></td>
    <td><?php echo oc_e(oc_t(oc_retain_fuer($oc_k) ? 'MQTT.RETAIN_JA' : 'MQTT.RETAIN_NEIN')); ?></td>
    <td><?php echo oc_e(isset($oc_werte[$oc_k]) ? $oc_werte[$oc_k] : ''); ?></td></tr>
<?php } ?>
<?php /* Gruppe 5 / MQTT (1.1.26): das Lebenszeichen der Befehlsbruecke (bb_status_senden(), nie retained). */ ?>
<tr><td><span class="sm-mono"><?php echo oc_e($oc_cfg['mqtt_topic'] . '/status/befehle'); ?></span></td>
    <td><?php echo oc_e(oc_t('BEFEHL.TH_STATUS')); ?></td><td></td>
    <td><?php echo oc_e(oc_t('MQTT.RETAIN_NEIN')); ?></td><td></td></tr>
</table>
</div><!-- /tab-mqtt -->

<!-- ==================== Reiter: Einbindung in Loxone ==================== -->
<div class="sm-seite<?php echo $oc_tab === 'tab-loxone' ? ' sm-active' : ''; ?>" id="tab-loxone">
<h2><?php echo oc_t('EM.H_TITEL'); ?></h2>
<div class="sm-hinweis"><?php echo oc_t('EM.EINLEITUNG'); ?></div>

<div class="sm-step"><b><?php echo oc_t('EM.H_SPOTOPT'); ?></b><br>
<?php echo oc_t('EM.SPOTOPT_TEXT'); ?>
<table class="sm-tbl">
<tr><th><?php echo oc_t('EM.T_VONHIER'); ?></th><th><?php echo oc_t('EM.T_ANSCHLUSS'); ?></th><th><?php echo oc_t('EM.T_BEDEUTUNG'); ?></th></tr>
<?php /* Gruppe 5 / MQTT (1.1.26): zuerst der Name, unter dem das MQTT-Gateway liefert, darunter klein der Titel
   der HTTP-Vorlage fuer bestehende Anlagen (wie aWATTar). */
$oc_emp = oc_mqtt_praefix(); ?>
<tr><td><span class="sm-mono"><?php echo oc_e(oc_thema_flach($oc_emp . '/ph00')); ?> &hellip; <?php echo oc_e(oc_thema_flach($oc_emp . '/ph23')); ?></span><br><small><?php echo oc_e(sprintf(oc_t('EM.HTTP_BESTAND'), 'OCTOPUS_PH00 … OCTOPUS_PH23')); ?></small></td><td><span class="sm-mono">00:00 &hellip; 23:00</span></td><td><?php echo oc_t('EM.Z_ABSOLUT'); ?></td></tr>
<tr><td><span class="sm-mono"><?php echo oc_e(oc_thema_flach($oc_emp . '/pr00')); ?> &hellip; <?php echo oc_e(oc_thema_flach($oc_emp . '/pr23')); ?></span><br><small><?php echo oc_e(sprintf(oc_t('EM.HTTP_BESTAND'), 'OCTOPUS_PR00 … OCTOPUS_PR23')); ?></small></td><td><span class="sm-mono">+0 &hellip; +23</span></td><td><?php echo oc_t('EM.Z_RELATIV'); ?></td></tr>
<tr><td><span class="sm-mono">&ndash;</span></td><td><span class="sm-mono">Tr</span></td><td><?php echo oc_t('EM.Z_TRIGGER'); ?></td></tr>
</table>
<div class="sm-warnung"><?php echo oc_t('EM.SPOTOPT_WARNUNG'); ?></div>
</div>

<div class="sm-step"><b><?php echo oc_t('EM.H_EM'); ?></b><br>
<?php echo oc_t('EM.EM_TEXT'); ?>
<table class="sm-tbl">
<tr><th><?php echo oc_t('EM.T_VONHIER'); ?></th><th><?php echo oc_t('EM.T_ANSCHLUSS'); ?></th><th><?php echo oc_t('EM.T_BEDEUTUNG'); ?></th></tr>
<tr><td><span class="sm-mono"><?php echo oc_e(oc_thema_flach($oc_emp . '/regel1_aktiv')); ?> &hellip;</span><br><small><?php echo oc_e(sprintf(oc_t('EM.HTTP_BESTAND'), 'OCTOPUS_REGEL1_AKTIV …')); ?></small></td><td><span class="sm-mono">Prio</span></td><td><?php echo oc_t('EM.Z_PRIO'); ?></td></tr>
<tr><td><span class="sm-mono"><?php echo oc_e(oc_thema_flach($oc_emp . '/regel1_aktiv')); ?> &hellip;</span><br><small><?php echo oc_e(sprintf(oc_t('EM.HTTP_BESTAND'), 'OCTOPUS_REGEL1_AKTIV …')); ?></small></td><td><span class="sm-mono">O</span></td><td><?php echo oc_t('EM.Z_OFFSET'); ?></td></tr>
<tr><td><span class="sm-mono"><?php echo oc_e(oc_thema_flach($oc_emp . '/regel1_aktiv')); ?> &hellip;</span><br><small><?php echo oc_e(sprintf(oc_t('EM.HTTP_BESTAND'), 'OCTOPUS_REGEL1_AKTIV …')); ?></small></td><td><span class="sm-mono">MinSoc</span></td><td><?php echo oc_t('EM.Z_MINSOC'); ?></td></tr>
<tr><td><span class="sm-mono"><?php echo oc_e(oc_thema_flach($oc_emp . '/regel1_aktiv')); ?> &hellip;</span><br><small><?php echo oc_e(sprintf(oc_t('EM.HTTP_BESTAND'), 'OCTOPUS_REGEL1_AKTIV …')); ?></small></td><td><span class="sm-mono">Off</span></td><td><?php echo oc_t('EM.Z_OFF'); ?></td></tr>
</table>
<div class="sm-hinweis"><?php echo oc_t('EM.EM_HINWEIS'); ?></div>
</div>

<h2><?php echo oc_t('LOX.H_SCHRITTE'); ?></h2>
<?php /* Gruppe 5 / MQTT (1.1.26; Entwurf oc 2.5 und 3.3, Bauvorschrift Gruppe 1 Nachtrag 2): MQTT ist der Weg des
   LoxBerry-Plugins Musterprojekts, fuer Werte UND Befehle. Schritt 1 MQTT einschalten, Schritt 2 das Gateway nach
   seiner Fassung (V1: das Plugin bringt sein Abo selbst mit; V2 und "nicht feststellbar": Hakenliste aus
   oc_mqtt_hakenliste(), die Stundenpreise "Noncached"), Schritt 3 die Namenstabelle (KEINE Importvorlage fuer Werte
   mehr), Schritt 4 die Befehle aus der Befehlsbruecke (bb_liste(), EINE Quelle mit der Vorlage "Octopus Dynamic
   MQTT-Befehle"), Schritt 5 die Ausfallerkennung, Schritt 6 die Musterseiten, Schritt 7 die Gegenprobe. Der Weg ueber
   HTTP (bis 1.1.25 Schritt 4 mit Aktionstoken und die beiden HTTP-Vorlagen) steht darunter, zugeklappt. */
$oc_gpraefix = oc_mqtt_praefix();
$oc_gfassung = oc_gateway_fassung();
$oc_gnamen = oc_mqtt_namen($oc_gpraefix);
$oc_ghaken = oc_mqtt_hakenliste($oc_gpraefix);
$oc_gbef = oc_befehle_liste();
$oc_gabo = oc_abo_datei(false); ?>
<div class="sm-step"><b><?php echo oc_t('LOX.S1_T'); ?></b><br><?php echo oc_t('LOX.S1'); ?>
<?php if (empty($oc_cfg['mqtt_enabled'])) { ?>
<div class="sm-warnung"><?php echo oc_t('LOX.M_MQTT_AUS'); ?></div>
<?php } else { ?>
<div class="sm-hinweis"><?php echo oc_t('LOX.M_MQTT_AN'); ?></div>
<?php } ?>
</div>

<div class="sm-step"><b><?php echo oc_t('LOX.S2_T'); ?></b><br><?php echo oc_t('LOX.S2'); ?>
<div class="sm-pre"><?php echo oc_e($oc_gpraefix); ?>/#</div>
<b><?php echo oc_abo_text(); ?></b>
<?php if ($oc_gabo !== null) {
    $oc_gd = '<span class="sm-mono">' . oc_e($oc_gabo[0]) . '</span>';
    $oc_ga = '<span class="sm-mono">' . oc_e($oc_gpraefix) . '/#</span>'; ?>
<p class="sm-hilfe"><?php echo $oc_gabo[1] ? sprintf(oc_t('LOX.M_ABO_DATEI_JA'), $oc_gd, $oc_ga)
                                           : sprintf(oc_t('LOX.M_ABO_DATEI_NEIN'), $oc_gd, $oc_ga); ?></p>
<?php } ?>
<?php if ($oc_gfassung !== 1) { /* V2 oder nicht feststellbar: die Hakenliste, aufgeklappt */ ?>
<div class="sm-hinweis"><?php echo sprintf(oc_t('LOX.M_S2_V2'), '<span class="sm-mono">' . oc_e($oc_gpraefix) . '</span>', count($oc_ghaken)); ?></div>
<details open><summary><?php echo oc_e(sprintf(oc_t('LOX.M_HAKEN_AUF'), count($oc_ghaken))); ?></summary>
<div class="sm-breit"><table class="sm-tbl">
<tr><th style="width:34px;">#</th><th><?php echo oc_e(oc_t('LOX.M_T_THEMA')); ?></th><th><?php echo oc_e(oc_t('LOX.M_T_NAME')); ?></th><th style="width:11%"><?php echo oc_e(oc_t('LOX.M_T_NONCACHED')); ?></th><th><?php echo oc_e(oc_t('LOX.SP_BEDEUTUNG')); ?></th></tr>
<?php foreach ($oc_ghaken as $oc_hi => $oc_hz) { ?>
<tr><td><?php echo (int) $oc_hi + 1; ?></td><td><span class="sm-mono"><?php echo oc_e($oc_hz[0]); ?></span></td><td><span class="sm-mono"><?php echo oc_e($oc_hz[1]); ?></span></td><td><?php echo oc_e(oc_t($oc_hz[3] ? 'MQTT.RETAIN_JA' : 'MQTT.RETAIN_NEIN')); ?></td><td><?php echo oc_e($oc_hz[2]); ?></td></tr>
<?php } ?>
</table></div>
</details>
<p class="sm-hilfe"><?php echo oc_t('LOX.M_NONCACHED'); ?></p>
<?php } ?>
<p class="sm-hilfe"><?php echo oc_t('LOX.M_RECONNECT'); ?></p>
<?php if ($oc_gfassung < 2) { /* V1 oder nicht feststellbar */ ?>
<p class="sm-hilfe"><?php echo oc_t('LOX.M_V1_BEFEHLE'); ?></p>
<?php } ?>
</div>

<div class="sm-step"><b><?php echo oc_t('LOX.S3_T'); ?></b><br><?php echo oc_t('LOX.S3'); ?>
<div class="sm-breit"><table class="sm-tbl">
<tr><th style="width:34px;">#</th><th><?php echo oc_e(oc_t('LOX.M_T_NAME')); ?></th><th><?php echo oc_e(oc_t('LOX.SP_BEDEUTUNG')); ?></th><th style="width:16%"><?php echo oc_e(oc_t('LOX.M_T_BEREICH')); ?></th></tr>
<?php $oc_ni = 0; foreach ($oc_gnamen as $oc_nz) { if (!$oc_nz['im_muster']) { continue; } $oc_ni++; ?>
<tr><td><?php echo $oc_ni; ?></td><td><span class="sm-mono"><?php echo oc_e($oc_nz['name']); ?></span> <button data-role="none" type="button" class="sm-kopie" data-kopie="<?php echo oc_e($oc_nz['name']); ?>"><?php echo oc_e(oc_t('LOX.M_KOPIEREN')); ?></button></td><td><?php echo oc_e($oc_nz['bedeutung']); ?></td><td><?php echo oc_e($oc_nz['bereich']); ?></td></tr>
<?php } ?>
</table></div>
<details><summary><?php echo oc_e(oc_t('LOX.M_WEITERE')); ?></summary>
<p class="sm-hilfe"><?php echo oc_t('LOX.M_WEITERE_TEXT'); ?></p>
<div class="sm-breit"><table class="sm-tbl">
<tr><th><?php echo oc_e(oc_t('LOX.M_T_NAME')); ?></th><th><?php echo oc_e(oc_t('LOX.SP_BEDEUTUNG')); ?></th><th style="width:16%"><?php echo oc_e(oc_t('LOX.M_T_BEREICH')); ?></th></tr>
<?php foreach ($oc_gnamen as $oc_nz) { if ($oc_nz['im_muster']) { continue; } ?>
<tr><td><span class="sm-mono"><?php echo oc_e($oc_nz['name']); ?></span> <button data-role="none" type="button" class="sm-kopie" data-kopie="<?php echo oc_e($oc_nz['name']); ?>"><?php echo oc_e(oc_t('LOX.M_KOPIEREN')); ?></button></td><td><?php echo oc_e($oc_nz['bedeutung']); ?></td><td><?php echo oc_e($oc_nz['bereich']); ?></td></tr>
<?php } ?>
</table></div>
</details>
<p class="sm-hilfe"><?php echo oc_t('LOX.M_S3_DIGITAL'); ?></p>
<p class="sm-hilfe"><?php echo oc_t('LOX.M_S3_FEHLWERT'); ?></p>
<p class="sm-hilfe"><?php echo oc_t('LOX.M_S3_RECHTE'); ?></p>
<p class="sm-hilfe"><?php echo oc_t('LOX.M_S3_MUSTER'); ?></p>
<p class="sm-hilfe"><?php echo oc_t('LOX.M_S3_PRAEFIX'); ?></p>
<div class="sm-hilfe"><?php echo oc_t('LOX.DL_PROFIL'); ?></div>
<script>
(function () {
    document.querySelectorAll('.sm-kopie').forEach(function (k) {
        k.addEventListener('click', function () {
            var n = k.getAttribute('data-kopie');
            var fertig = function () { k.textContent = <?php echo json_encode(oc_t('LOX.M_KOPIERT')); ?>; };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(n).then(fertig);
            } else {
                var f = document.createElement('textarea');
                f.value = n; document.body.appendChild(f); f.select();
                try { document.execCommand('copy'); fertig(); } catch (e) {}
                document.body.removeChild(f);
            }
        });
    });
})();
</script>
</div>

<div class="sm-step"><b><?php echo oc_t('LOX.S4_T'); ?></b><br><?php echo sprintf(oc_t('LOX.S4'), '<span class="sm-mono">' . oc_e($oc_gpraefix) . '/befehl/#</span>'); ?>
<?php if ($oc_gbef === null) { ?>
<div class="sm-warnung"><?php echo oc_t('LOX.M_S4_KEINE'); ?></div>
<?php } else { ?>
<div class="sm-breit"><table class="sm-tbl">
<tr><th><?php echo oc_e(oc_t('BEFEHL.T_BEDEUTUNG')); ?></th><th><?php echo oc_e(oc_t('BEFEHL.T_TITEL')); ?></th><th><?php echo oc_e(oc_t('BEFEHL.T_LOXONE')); ?></th><th><?php echo oc_e(oc_t('BEFEHL.T_SPERRE')); ?></th></tr>
<?php foreach ($oc_gbef['befehle'] as $oc_bb) { ?>
<tr><td><?php echo oc_e(oc_t($oc_bb['kachel'])); ?></td><td><?php echo oc_e($oc_bb['titel']); ?></td><td><span class="sm-mono"><?php echo oc_e($oc_bb['loxone']['ein']); ?></span></td><td><?php echo (int) $oc_bb['sperre_s']; ?> s</td></tr>
<?php } ?>
</table></div>
<p class="sm-hilfe"><?php echo oc_e(oc_t('BEFEHL.T_QUITTUNG')); ?>: <span class="sm-mono"><?php echo oc_e($oc_gpraefix); ?>/befehl/…/quittung</span> – <?php echo oc_e(oc_t('BEFEHL.Q_AUSGEFUEHRT')); ?></p>
<?php } ?>
<p class="sm-hilfe"><?php echo oc_t('LOX.M_S4_NICHTS'); ?></p>
<p class="sm-hilfe"><?php echo oc_t('LOX.M_S4_SPERRE'); ?></p>
<?php if (empty($oc_cfg['befehle_mqtt_ein'])) { ?>
<div class="sm-warnung"><?php echo oc_t('LOX.M_S4_HAKEN'); ?></div>
<?php } ?>
<form action="index.php" method="post" style="margin-top:8px;">
<input data-role="none" type="hidden" name="fmt" value="<?php echo oc_e($oc_fmt); ?>">
<input data-role="none" type="hidden" name="activetab" value="tab-loxone">
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="vorlage_bb" value="1"><?php echo oc_e(oc_t('BEFEHL.K_VORLAGE')); ?></button>
</div>
</form>
<p class="sm-hilfe"><?php echo oc_t('LOX.M_S4_VORLAGE'); ?></p>
</div>

<div class="sm-step"><b><?php echo oc_t('LOX.S5_T'); ?></b><br><?php echo oc_t('LOX.S5'); ?></div>

<div class="sm-step"><b><?php echo oc_t('LOX.S6_T'); ?></b><br><?php echo oc_t('LOX.S6'); ?>
<?php /* Welle Bild 16 (1.1.25; Hausherr 11.10.2026: Vollausstattung, laientauglich; Entwurf Welle 16 oc):
   fuenf Seiten aus dem LoxBerry-Plugins Musterprojekt (oc_bausteinliste()). Je Seite: Ueberschrift, Kasten
   "So uebernehmen Sie diese Seite", Tabelle, Hinweise, Bild, Link - alle immer sichtbar. Jede Zelle und jeder
   Satz ist reiner Text und wird maskiert; nur MUSTERPROJEKT traegt den Link. Bis 1.1.24 stand hier eine feste
   Tabelle mit 24 Zeilen ($oc_bausteine). */
$oc_bl = oc_bausteinliste(); ?>
<div class="sm-hilfe"><?php echo oc_e(sprintf(oc_t('LOX.BAUSTEINE_VORTEXT'), $oc_cfg['mqtt_topic'])); ?></div>
</div>
<?php foreach ($oc_bl as $oc_bs) { ?>
<h4 class="sm-h4"><?php echo oc_e($oc_bs['kopf']); ?></h4>
<div class="sm-hinweis"><b><?php echo oc_e(oc_t('LOX.SCHRITTE_TITEL')); ?></b>
<ol class="sm-schritte">
<?php foreach ($oc_bs['schritte'] as $oc_bx) { ?>
<li><?php echo oc_e($oc_bx); ?></li>
<?php } ?>
</ol></div>
<div class="sm-breit"><table class="sm-tbl">
<tr><th><?php echo oc_e(oc_t('LOX.BS_SP_NR')); ?></th><th><?php echo oc_e(oc_t('LOX.B_TYP')); ?></th>
    <th><?php echo oc_e(oc_t('LOX.B_NAME')); ?></th><th><?php echo oc_e(oc_t('LOX.B_PARAM')); ?></th>
    <th><?php echo oc_e(oc_t('LOX.B_EIN')); ?></th></tr>
<?php foreach ($oc_bs['zeilen'] as $oc_bz) { ?>
<tr><td><?php echo (int) $oc_bz[0]; ?></td><td><?php echo oc_e($oc_bz[1]); ?></td><td><?php echo oc_e($oc_bz[2]); ?></td>
    <td><?php echo oc_e($oc_bz[3]); ?></td><td><?php echo oc_e($oc_bz[4]); ?></td></tr>
<?php } ?>
</table></div>
<div class="sm-warnung"><b><?php echo oc_e(oc_t('LOX.HINWEISE_TITEL')); ?></b>
<ul class="sm-schritte">
<?php foreach ($oc_bs['hinweise'] as $oc_bx) { ?>
<li><?php echo oc_e($oc_bx); ?></li>
<?php } ?>
</ul></div>
<figure class="sm-bild">
<img src="<?php echo oc_e($oc_bs['bild']); ?>" alt="<?php echo oc_e(oc_t('LOX.BILD_ALT')); ?>" loading="lazy">
<figcaption><?php echo oc_e(sprintf(oc_t('LOX.BILD_UNTERSCHRIFT'), $oc_bs['seite'])); ?></figcaption>
</figure>
<div class="sm-hilfe"><?php echo oc_t('LOX.MUSTERPROJEKT'); ?></div>
<?php } ?>

<div class="sm-step"><b><?php echo oc_t('LOX.S7_T'); ?></b><br><?php echo sprintf(oc_t('LOX.S7'),
    '<span class="sm-mono">' . oc_e(oc_thema_flach(oc_mqtt_praefix() . '/status/zaehler')) . '</span>'); ?></div>

<?php /* Gruppe 5 / MQTT (1.1.26): der Weg ueber HTTP (bis 1.1.25 Schritt 4 dieses Reiters und die beiden Vorlagen)
         fuer bestehende Anlagen, zugeklappt. Inhalt wie bis 1.1.25; die Vorlage fuer virtuelle Eingaenge ueber MQTT
         (localhost-Kunstgriff) entfaellt (Gruppe 1 Nachtrag 2, Entwurf oc E10). */ ?>
<details class="sm-step"><summary><b><?php echo oc_e(oc_t('LOX.H_HTTP')); ?></b></summary>
<p class="sm-hilfe"><?php echo oc_t('LOX.HTTP_ERKLAERUNG'); ?></p>
<b><?php echo oc_t('LOX.HTTP_BEFEHLE_T'); ?></b><br><?php echo oc_t('LOX.HTTP_BEFEHLE'); ?>
<div class="sm-pre"><?php echo oc_e($oc_endpunkt); ?>?token=<?php echo oc_e($oc_cfg['aktionstoken']); ?>&amp;aktion=say
<?php echo oc_e($oc_endpunkt); ?>?token=<?php echo oc_e($oc_cfg['aktionstoken']); ?>&amp;aktion=saytomorrow
<?php echo oc_e($oc_endpunkt); ?>?token=<?php echo oc_e($oc_cfg['aktionstoken']); ?>&amp;aktion=ptest
<?php echo oc_e($oc_endpunkt); ?>?token=<?php echo oc_e($oc_cfg['aktionstoken']); ?>&amp;aktion=refresh</div>
<form action="index.php" method="post" style="margin-top:8px;">
<input data-role="none" type="hidden" name="fmt" value="<?php echo oc_e($oc_fmt); ?>">
<input data-role="none" type="hidden" name="activetab" value="tab-loxone">
<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i><?php echo oc_t('LEGENDE.LESEN'); ?></span>
<span><i class="sm-punkt sm-b-technik"></i><?php echo oc_t('PLAN.LEGENDE_TECHNIK'); ?></span>
</div>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="download" value="vq_befehle"><?php echo oc_t('LOX.DL_VQ'); ?></button>
  <button data-role="none" class="sm-btn sm-b-technik" type="submit" name="download" value="http_in"><?php echo oc_t('LOX.DL_HTTP'); ?></button>
</div>
</form>
<div class="sm-hilfe"><?php echo oc_e(oc_t('LOX.VQ_HILFE')); ?></div>
<div class="sm-hilfe"><?php echo oc_t('LOX.DL_HILFE'); ?></div>
</details>
</div><!-- /tab-loxone -->

<!-- ==================== Reiter: Kostenvergleich ==================== -->
<div class="sm-seite<?php echo $oc_tab === 'tab-costs' ? ' sm-active' : ''; ?>" id="tab-costs">
<h2><?php echo oc_t('KOST.H_JAHR'); ?></h2>
<div class="sm-hilfe"><?php echo str_replace(array('%N%', '%S%'),
    array((int) $oc_kos['monate_gemessen'], oc_n($oc_kos['schnitt'], 2)),
    oc_t('KOST.GRUNDLAGE')); ?></div>
<table class="sm-tbl">
<tr><th><?php echo oc_t('KOST.SP_POSTEN'); ?></th><th><?php echo oc_t('KOST.SP_DYN'); ?></th>
    <th><?php echo oc_t('KOST.SP_FIX'); ?></th></tr>
<tr><td><?php echo oc_t('KOST.ARBEIT'); ?></td>
    <td><?php echo oc_n($oc_kos['dyn_arbeit'], 2); ?> &euro;</td>
    <td><?php echo oc_n($oc_kos['fix_arbeit'], 2); ?> &euro;</td></tr>
<tr><td><?php echo oc_t('KOST.GRUND'); ?></td>
    <td><?php echo oc_n($oc_kos['dyn_grund'], 2); ?> &euro;</td>
    <td><?php echo oc_n($oc_kos['fix_grund'], 2); ?> &euro;</td></tr>
<tr><td><?php echo oc_t('KOST.RABATT'); ?> (<?php echo oc_n($oc_kos['rabatt_pct'], 1); ?> %)</td>
    <td>&ndash;</td><td>&minus; <?php echo oc_n($oc_kos['rabatt'], 2); ?> &euro;</td></tr>
<tr><td><?php echo oc_t('KOST.BONI'); ?></td>
    <td>&ndash;</td><td>&minus; <?php echo oc_n($oc_kos['boni'], 2); ?> &euro;</td></tr>
<tr><th><?php echo oc_t('KOST.JAHR1'); ?></th>
    <th><?php echo oc_n($oc_kos['dyn_jahr'], 2); ?> &euro;</th>
    <th><?php echo oc_n($oc_kos['fix_jahr1'], 2); ?> &euro;</th></tr>
<tr><th><?php echo oc_t('KOST.FOLGE'); ?></th>
    <th><?php echo oc_n($oc_kos['dyn_jahr'], 2); ?> &euro;</th>
    <th><?php echo oc_n($oc_kos['fix_folge'], 2); ?> &euro;</th></tr>
</table>
<div class="sm-hinweis">
<?php echo str_replace(array('%K%', '%V1%', '%VF%'),
    array(oc_n($oc_kos['kwh'], 0), oc_n(abs($oc_kos['vorteil1']), 2), oc_n(abs($oc_kos['vorteilf']), 2)),
    oc_t($oc_kos['vorteilf'] >= 0 ? 'KOST.FAZIT_DYN' : 'KOST.FAZIT_FIX')); ?>
</div>

<h2><?php echo oc_t('KOST.H_MONATE'); ?></h2>
<table class="sm-tbl">
<tr><th><?php echo oc_t('KOST.SP_MONAT'); ?></th><th><?php echo oc_t('KOST.SP_TAGE'); ?></th>
    <th><?php echo oc_t('KOST.SP_DYNP'); ?></th><th><?php echo oc_t('KOST.SP_FIXP'); ?></th>
    <th><?php echo oc_t('KOST.SP_DIFF'); ?></th><th><?php echo oc_t('KOST.SP_EURO'); ?></th></tr>
<?php $oc_mc = oc_month_compare(24); if (!$oc_mc) { ?>
<tr><td colspan="6"><?php echo oc_t('KOST.KEINE_HISTORIE'); ?></td></tr>
<?php } foreach ($oc_mc as $oc_m) { ?>
<tr><td><?php echo oc_e(substr($oc_m['monat'], 4, 2) . '/' . substr($oc_m['monat'], 0, 4)); ?></td>
    <td><?php echo (int) $oc_m['tage']; ?></td>
    <td><?php echo oc_n($oc_m['dynp'], 2); ?></td>
    <td><?php echo oc_n($oc_m['fix'], 2); ?></td>
    <td><?php echo ($oc_m['diff'] >= 0 ? '+' : '&minus;') . oc_n(abs($oc_m['diff']), 2); ?></td>
    <td><?php echo ($oc_m['euro'] >= 0 ? '+' : '&minus;') . oc_n(abs($oc_m['euro']), 2); ?> &euro;</td></tr>
<?php } ?>
</table>

<h2><?php echo oc_t('KOST.H_SHIFT'); ?></h2>
<?php $oc_sh = oc_shift_saving(7); ?>
<div class="sm-hinweis"><?php echo str_replace(
    array('%T%', '%C%', '%K%', '%E%', '%J%'),
    array((int) $oc_sh['tage'], oc_n($oc_sh['ct'], 2), oc_n($oc_sh['kwh'], 1),
          oc_n($oc_sh['euro'], 2), oc_n($oc_sh['euro_jahr'], 2)),
    oc_t('KOST.SHIFT_TEXT')); ?></div>

<h2><?php echo oc_t('KOST.H_HISTORIE'); ?></h2>
<div class="sm-breit">
<table class="sm-tbl">
<tr><th><?php echo oc_t('KOST.SP_TAG'); ?></th><th><?php echo oc_t('KOST.SP_AVG'); ?></th>
    <th><?php echo oc_t('KOST.SP_MIN'); ?></th><th><?php echo oc_t('KOST.SP_MAX'); ?></th>
    <th><?php echo oc_t('KOST.SP_GEW'); ?></th><th>CO&#8322;</th><th><?php echo oc_t('KOST.SP_QUELLE'); ?></th></tr>
<?php if (!$oc_hist) { ?><tr><td colspan="7"><?php echo oc_t('KOST.KEINE_HISTORIE'); ?></td></tr><?php }
foreach (array_reverse($oc_hist) as $oc_r) { ?>
<tr><td><?php echo oc_e(substr($oc_r[0], 6, 2) . '.' . substr($oc_r[0], 4, 2) . '.' . substr($oc_r[0], 0, 4)); ?></td>
    <td><?php echo oc_n($oc_r[1], 2); ?></td><td><?php echo oc_n($oc_r[2], 2); ?></td>
    <td><?php echo oc_n($oc_r[3], 2); ?></td><td><?php echo oc_n($oc_r[4], 2); ?></td>
    <td><?php echo (int) $oc_r[5]; ?></td>
    <td><?php echo $oc_r[6] ? oc_t('KOST.Q_DEMO') : oc_t('KOST.Q_ECHT'); ?></td></tr>
<?php } ?>
</table>
</div>
<div class="sm-hilfe"><?php echo oc_t('KOST.CSV_HILFE'); ?></div>
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="fmt" value="<?php echo oc_e($oc_fmt); ?>">
<input data-role="none" type="hidden" name="activetab" value="tab-costs">
<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i><?php echo oc_t('LEGENDE.LESEN'); ?></span>
</div>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="oc_csv" value="1"><?php echo oc_t('KOST.K_CSV'); ?></button>
</div>
</form>
<?php
/* Woher das Gewicht kommt, mit dem der Vergleich rechnet. Ohne diese
 * Zeile sieht eine Schaetzung genauso aus wie eine Messung. */
list($oc_pv2, $oc_pherkunft) = oc_profil_aktiv();
?>
<div class="sm-hilfe"><?php echo oc_t($oc_pherkunft === 'echt'
    ? 'KOST.PROFIL_ECHT' : 'KOST.PROFIL_GESCHAETZT'); ?></div>
</div><!-- /tab-costs -->

<!-- ==================== Reiter: Test ==================== -->
<div class="sm-seite<?php echo $oc_tab === 'tab-test' ? ' sm-active' : ''; ?>" id="tab-test">
<h2><?php echo oc_t('TEST.H_PRUEFUNG'); ?></h2>
<!-- EINE gesammelte Legende oben im Reiter, nicht je Knopfreihe eine
     eigene: dieselbe Zeile mehrfach untereinander stiftet mehr Unruhe
     als Nutzen (Hausstandard, Beschluss 01.08.2026). Hier standen bis
     1.1.3 zwei Legenden in diesem Reiter. -->
<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i> <?php echo oc_t('LEGENDE.LESEN'); ?></span>
<span><i class="sm-punkt sm-b-technik"></i> <?php echo oc_t('LEGENDE.TECHNIK'); ?></span>
<span><i class="sm-punkt sm-b-aktion"></i> <?php echo oc_t('LEGENDE.AKTION'); ?></span>
</div>


<h3 class="sm-h3"><?php echo oc_t('PLAN.H_FAHRPLAN'); ?></h3>
<p class="sm-small"><?php echo oc_t('PLAN.FAHRPLAN_TEXT'); ?></p>
<?php
$oc_fp = oc_fahrplan();
$oc_bel = $oc_fp['belegung'];
$oc_sl = (int) $oc_fp['slotlen'];
$oc_aktiv = array();
foreach ($oc_fp['plan'] as $oc_pz) {
    if (!empty($oc_pz['slots'])) { $oc_aktiv[] = $oc_pz; }
}
/* Nur die Scheiben zeigen, in denen ueberhaupt etwas geplant ist - eine
 * Tabelle mit 96 Zeilen, von denen 90 leer sind, liest niemand. Gedeckelt
 * bei 60 Zeilen; mehr passt auf keinen Bildschirm. */
$oc_zeiten = array_keys($oc_bel);
foreach ($oc_aktiv as $oc_pz) {
    foreach ($oc_pz['slots'] as $oc_ts) { $oc_zeiten[] = $oc_ts; }
}
$oc_zeiten = array_values(array_unique($oc_zeiten));
sort($oc_zeiten);
$oc_zeiten = array_slice($oc_zeiten, 0, 60);
$oc_budget = (float) $oc_cfg['budget_kw'];
?>
<?php if (!$oc_zeiten) { ?>
<div class="sm-hinweis"><?php echo oc_t('PLAN.FAHRPLAN_LEER'); ?></div>
<?php } else { ?>
<table class="sm-tbl">
<tr><th><?php echo oc_t('PLAN.T_ZEIT'); ?></th><th><?php echo oc_t('PLAN.T_PREIS'); ?></th>
<?php foreach ($oc_aktiv as $oc_pz) { ?>
    <th><?php echo oc_e($oc_pz['name']); ?></th>
<?php } ?>
    <th><?php echo oc_t('PLAN.T_SUMME'); ?></th></tr>
<?php foreach ($oc_zeiten as $oc_ts) {
    $oc_kw = isset($oc_bel[$oc_ts]) ? (float) $oc_bel[$oc_ts] : 0.0;
    $oc_voll = ($oc_budget > 0 && round($oc_kw, 4) >= round($oc_budget, 4));
?>
<tr<?php echo $oc_voll ? ' style="background:#fdf4ec;"' : ''; ?>>
    <td><span class="sm-mono"><?php echo date($oc_sl >= 3600 ? 'd.m. H:i' : 'd.m. H:i', $oc_ts); ?></span></td>
    <td><?php echo isset($oc_fp['preise'][$oc_ts])
        ? oc_num($oc_fp['preise'][$oc_ts], 2) : '&ndash;'; ?></td>
<?php foreach ($oc_aktiv as $oc_pz) { ?>
    <td style="text-align:center;"><?php echo in_array($oc_ts, $oc_pz['slots'], true)
        ? '<span class="sm-an">&#9632;</span>' : '&middot;'; ?></td>
<?php } ?>
    <td><?php echo $oc_kw > 0 ? oc_num($oc_kw, 2) . ' kW' : '&ndash;'; ?></td></tr>
<?php } ?>
</table>
<?php if ($oc_budget > 0) { ?>
<p class="sm-small"><?php echo oc_t('PLAN.FAHRPLAN_BUDGET'); ?></p>
<?php } } ?>

<h3 class="sm-h3"><?php echo oc_t('PLAN.H_UEBERSICHT'); ?></h3>
<p class="sm-small"><?php echo oc_t('PLAN.UEBERSICHT_TEXT'); ?></p>
<div class="sm-breit">
<table class="sm-tbl">
<tr><th><?php echo oc_t('PLAN.U_REGEL'); ?></th><th><?php echo oc_t('PLAN.U_GRUND'); ?></th>
    <th><?php echo oc_t('PLAN.U_NOETIG'); ?></th><th><?php echo oc_t('PLAN.U_GEPLANT'); ?></th>
    <th><?php echo oc_t('PLAN.U_FEHLT'); ?></th><th><?php echo oc_t('PLAN.U_CT'); ?></th>
    <th><?php echo oc_t('PLAN.U_SOFORT'); ?></th><th><?php echo oc_t('PLAN.U_SPART'); ?></th></tr>
<?php foreach ($oc_fp['plan'] as $oc_pz) {
    $oc_rg = isset($oc_pz['grund']) ? (string) $oc_pz['grund'] : 'aus';
    /* Der Grund kommt als Kuerzel aus dem Planer. Ist fuer eines kein Text
     * hinterlegt, gibt oc_t() den Schluessel zurueck - dann faellt beim
     * Durchsehen sofort auf, was fehlt, statt dass die Zelle leer bleibt. */
?>
<tr><td><?php echo oc_e($oc_pz['name']); ?></td>
    <td><?php echo oc_e(oc_t('PLANGRUND.' . strtoupper($oc_rg))); ?><?php
      if (!empty($oc_pz['mangel'])) {
          foreach (explode(',', (string) $oc_pz['mangel']) as $oc_mg) {
              echo '<br><span class="sm-aus">'
                 . oc_e(oc_t('PLANMANGEL.' . strtoupper(trim($oc_mg)))) . '</span>';
          }
      } ?></td>
    <td><?php echo (int) $oc_pz['noetig']; ?></td>
    <td><?php echo (int) $oc_pz['anzahl']; ?></td>
    <td><?php echo ((int) $oc_pz['fehlt'] > 0)
        ? '<span class="sm-aus">' . (int) $oc_pz['fehlt'] . '</span>' : '0'; ?></td>
    <td><?php echo $oc_pz['anzahl'] > 0 ? oc_n($oc_pz['ct'], 2) : '&ndash;'; ?></td>
    <td><?php echo $oc_pz['anzahl'] > 0 ? oc_n($oc_pz['ct_sofort'], 2) : '&ndash;'; ?></td>
    <td><?php if ($oc_pz['anzahl'] > 0) {
          echo '<b>' . oc_n($oc_pz['spart_ct'], 2) . '</b> ct/kWh';
          if ((float) $oc_pz['kwh'] > 0) {
              echo '<br>' . oc_n($oc_pz['spart_eur'], 2) . ' &euro; ('
                 . oc_n($oc_pz['kwh'], 1) . ' kWh)';
          }
        } else { echo '&ndash;'; } ?></td></tr>
<?php } ?>
</table>
</div>
<div class="sm-hilfe"><?php echo oc_t('PLAN.U_HILFE'); ?></div>

<?php
/* ===================================================================
 * Reiterleiste, Positivliste und Flaechen gegeneinander halten
 * ===================================================================
 *
 * Drei Stellen muessen deckungsgleich sein, und keine von ihnen meldet
 * sich, wenn sie es nicht mehr ist:
 *
 *   $oc_muster    die Positivliste - fehlt ein Reiter darin, springt die
 *                 Seite nach jedem Absenden zurueck auf Einstellungen
 *   $oc_reiter    die Beschriftungen, aus denen die Leiste entsteht
 *   id="tab-..."  die Flaechen
 *
 * Gezaehlt wird an der eigenen Datei, und die Zahl der ANGESEHENEN Stellen
 * steht dabei: eine Null ist kein "in Ordnung", sondern der Hinweis, dass
 * nichts gemessen wurde. Findet sich die Datei nicht, gibt es einen Strich
 * und keinen Haken.
 */
/* Gezaehlt wird an __FILE__ - das ist die Datei, die gerade laeuft, in
 * jeder Lage. Bis 1.1.11 stand davor ein Kandidat aus LBHOMEDIR: installiert
 * zeigte er nie auf diese Datei (basename(dirname(__DIR__, 2)) ist dort
 * 'htmlauth'), und ohne LBHOMEDIR begann er an der Laufwerkswurzel - was dort
 * lag, wurde statt dieser Seite gezaehlt (in WSL gemessen,
 * Pruefung-Spotpreis-Octopus-1.1.12, Fall C10). */
$oc_rp_datei = is_file(__FILE__) ? __FILE__ : '';
$oc_rp_ok = 2;
$oc_rp_text = oc_t('TEST.REITER_UNKLAR');
if ($oc_rp_datei !== '') {
    $oc_rp_q = (string) @file_get_contents($oc_rp_datei);
    $oc_rp_liste = preg_match('/\$oc_muster\s*=\s*.\/\^tab-\(([a-z0-9_|]+)\)\$/', $oc_rp_q, $oc_rp_m)
        ? explode('|', $oc_rp_m[1]) : array();
    $oc_rp_leiste = preg_match_all('/data-ziel="tab-([a-z0-9_]+)"/', $oc_rp_q, $oc_rp_l)
        ? $oc_rp_l[1] : array();
    $oc_rp_flaechen = preg_match_all('/id="tab-([a-z0-9_]+)"/', $oc_rp_q, $oc_rp_f)
        ? $oc_rp_f[1] : array();
    if (!$oc_rp_liste) {
        $oc_rp_text = oc_t('TEST.REITER_UNKLAR');
    } else {
        $oc_rp_fehlt = array_unique(array_merge(
            array_diff($oc_rp_liste, $oc_rp_leiste), array_diff($oc_rp_liste, $oc_rp_flaechen)));
        $oc_rp_zuviel = array_unique(array_merge(
            array_diff($oc_rp_leiste, $oc_rp_liste), array_diff($oc_rp_flaechen, $oc_rp_liste)));
        $oc_rp_ok = (!$oc_rp_fehlt && !$oc_rp_zuviel) ? 1 : 0;
        $oc_rp_text = $oc_rp_ok
            ? sprintf(oc_t('TEST.REITER_OK'), count($oc_rp_liste),
                      count($oc_rp_leiste), count($oc_rp_flaechen))
            : sprintf(oc_t('TEST.REITER_FEHLT'),
                      $oc_rp_fehlt ? implode(', ', $oc_rp_fehlt) : '-',
                      $oc_rp_zuviel ? implode(', ', $oc_rp_zuviel) : '-');
    }
}
?>
<?php list($oc_sb_ok, $oc_sb_satz) = schaubild_pruefzeile($oc_sb); ?>
<h3 class="sm-h3"><?php echo oc_t('SCHAUBILD.PRUEFUNG'); ?></h3>
<div class="sm-alert <?php echo $oc_sb_ok ? 'sm-ok' : 'sm-err'; ?>"><b><?php echo $oc_sb_ok ? '&#10003;' : '&#10007;'; ?></b> <?php echo oc_e($oc_sb_satz); ?></div>
<h3 class="sm-h3"><?php echo oc_t('TEST.H_REITER'); ?></h3>
<div class="sm-alert <?php echo $oc_rp_ok === 1 ? 'sm-ok' : ($oc_rp_ok === 0 ? 'sm-err' : 'sm-warn'); ?>">
<b><?php echo $oc_rp_ok === 1 ? '&#10003;' : ($oc_rp_ok === 0 ? '&#10007;' : '&ndash;'); ?></b>
<?php echo oc_e($oc_rp_text); ?>
</div>

<?php
/* ===================================================================
 * Tragen alle Formulare das Merkmal? (O11, seit 1.1.16; Pflichtzeile,
 * Regeln/04 "Pflichtzeilen jedes Plugins")
 * ===================================================================
 *
 * Gezaehlt im Quelltext der Oberflaeche: jedes Formular-Tag bis zu seinem
 * Ende muss ein verstecktes Merkmalfeld (fmt) tragen. Ein neues Formular ohne Merkmal
 * liefe in den Wachposten und fiele erst beim Anwender auf. Die leere Menge
 * ist kein Haken: ohne gefundenes Formular gibt es ein Kreuz. Bauform
 * fb_probe_formulare() (Fensterbilanz 0.12.11). */
$oc_fm_q = '';
$oc_fm_dateien = 0;
foreach (array(__FILE__, __DIR__ . '/oc_test.php') as $oc_fm_d) {
    if (!is_file($oc_fm_d)) { continue; }
    $oc_fm_q .= (string) @file_get_contents($oc_fm_d) . "\n";
    $oc_fm_dateien++;
}
$oc_fm_gesamt = 0;
$oc_fm_ohne = 0;
if (preg_match_all('/<form\s/', $oc_fm_q, $oc_fm_y, PREG_OFFSET_CAPTURE)) {
    foreach ($oc_fm_y[0] as $oc_fm_f) {
        $oc_fm_gesamt++;
        $oc_fm_ende = strpos($oc_fm_q, '</form>', $oc_fm_f[1]);
        $oc_fm_blk = substr($oc_fm_q, $oc_fm_f[1], $oc_fm_ende === false ? 400 : $oc_fm_ende - $oc_fm_f[1]);
        if (strpos($oc_fm_blk, 'name="fmt"') === false) { $oc_fm_ohne++; }
    }
}
$oc_fm_ok = ($oc_fm_gesamt > 0 && $oc_fm_ohne === 0);
?>
<h3 class="sm-h3"><?php echo oc_t('TEST.H_FORMULARE'); ?></h3>
<div class="sm-alert <?php echo $oc_fm_ok ? 'sm-ok' : 'sm-err'; ?>">
<b><?php echo $oc_fm_ok ? '&#10003;' : '&#10007;'; ?></b>
<?php echo oc_e($oc_fm_gesamt === 0 ? oc_t('TEST.FORMULARE_KEINE')
    : ($oc_fm_ok ? sprintf(oc_t('TEST.FORMULARE_OK'), $oc_fm_gesamt, $oc_fm_dateien)
                 : sprintf(oc_t('TEST.FORMULARE_OHNE'), $oc_fm_ohne, $oc_fm_gesamt))); ?>
</div>

<h3 class="sm-h3"><?php echo oc_t('PLAN.H_SELBSTTEST'); ?></h3>
<p class="sm-small"><?php echo oc_t('PLAN.SELBSTTEST_TEXT'); ?></p>
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
<input data-role="none" type="hidden" name="fmt" value="<?php echo oc_e($oc_fmt); ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-test">
    <input data-role="none" type="hidden" name="tab" value="test">
    <button data-role="none" class="sm-btn sm-b-technik" type="submit" name="plantest" value="1"><?php echo oc_t('PLAN.K_SELBSTTEST'); ?></button>
  </form>
</div>
<?php if (!empty($oc_plantest)) { ?>
<div class="sm-pre"><?php echo oc_e($oc_plantest); ?></div>
<?php } ?>

<h3 class="sm-h3"><?php echo oc_t('PLAN.H_KOPIEN'); ?></h3>
<p class="sm-small"><?php echo oc_t('PLAN.KOPIEN_TEXT'); ?></p>
<?php
/* Die Rechnung steht in planer.php (ab 1.1.6), nicht hier - sie ist die
 * Pruefung zu der Regel, die im Kopf derselben Datei steht, und sie darf
 * nicht in drei Kopien gefuehrt werden.
 *
 * Drei Ausgaenge, und der dritte ist Pflicht: eine Schwesterlinie, die auf
 * diesem LoxBerry nicht installiert ist, ist kein Befund und kein Haken.
 * Wer sie zu einem der beiden anderen zaehlt, bekommt eine Zeile, die bei
 * jeder Einzelinstallation gruen leuchtet, ohne je etwas verglichen zu
 * haben. */
$pl_summen = plan_pruefsummen(oc_paths()['home']);
$pl_vorhanden = 0;
$pl_ungleich = 0;
foreach (array_slice($pl_summen, 1) as $pl_e) {
    if ($pl_e['lage'] === 'fehlt') { continue; }
    $pl_vorhanden++;
    if ($pl_e['lage'] === 'verschieden') { $pl_ungleich++; }
}
?>
<table class="sm-tbl">
<tr><th><?php echo oc_t('PLAN.K_LINIE'); ?></th><th><?php echo oc_t('PLAN.K_LAGE'); ?></th></tr>
<?php foreach ($pl_summen as $pl_e) { ?>
<tr><td><span class="sm-mono"><?php echo oc_e($pl_e['ordner']); ?></span></td>
    <td class="<?php echo $pl_e['lage'] === 'verschieden' ? 'sm-aus' : ($pl_e['lage'] === 'gleich' ? 'sm-an' : ''); ?>"><?php
      echo oc_e(oc_t('PLAN.LAGE_' . strtoupper($pl_e['lage']))); ?></td></tr>
<?php } ?>
</table>
<?php if ($pl_vorhanden === 0) { ?>
<div class="sm-hinweis"><?php echo oc_t('PLAN.KOPIEN_KEINE'); ?></div>
<?php } elseif ($pl_ungleich > 0) { ?>
<div class="sm-warnung"><?php echo oc_t('PLAN.KOPIEN_UNGLEICH'); ?></div>
<?php } else { ?>
<div class="sm-hinweis"><?php echo sprintf(oc_t('PLAN.KOPIEN_GLEICH'), (int) $pl_vorhanden); ?></div>
<?php } ?>

<div class="sm-knopfreihe">
<?php foreach (array('selbst' => 'TEST.K_SELBST', 'abruf' => 'TEST.K_ABRUF',
                     'anmeldung' => 'TEST.K_ANMELDUNG') as $oc_a => $oc_l) { ?>
  <form action="index.php" method="post">
<input data-role="none" type="hidden" name="fmt" value="<?php echo oc_e($oc_fmt); ?>"><input data-role="none" type="hidden" name="activetab" value="tab-test">
  <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="test" value="<?php echo $oc_a; ?>"><?php echo oc_t($oc_l); ?></button></form>
<?php } ?>
</div>
<div class="sm-knopfreihe">
<?php foreach (array('gateway' => 'TEST.K_GATEWAY', 'endpunkt' => 'TEST.K_ENDPUNKT') as $oc_a => $oc_l) { ?>
  <form action="index.php" method="post">
<input data-role="none" type="hidden" name="fmt" value="<?php echo oc_e($oc_fmt); ?>"><input data-role="none" type="hidden" name="activetab" value="tab-test">
  <button data-role="none" class="sm-btn sm-b-technik" type="submit" name="test" value="<?php echo $oc_a; ?>"><?php echo oc_t($oc_l); ?></button></form>
<?php } ?>
</div>

<h3><?php echo oc_t('TEST.H_SCHALTEN'); ?></h3>
<div class="sm-warnung"><?php echo oc_t('TEST.SCHALTEN_HINWEIS'); ?></div>
<div class="sm-knopfreihe">
<?php foreach (array('mqtt' => 'TEST.K_MQTT', 'say' => 'TEST.K_SAY',
                     'saytomorrow' => 'TEST.K_SAYTOMORROW', 'ptest' => 'TEST.K_PTEST') as $oc_a => $oc_l) { ?>
  <form action="index.php" method="post">
<input data-role="none" type="hidden" name="fmt" value="<?php echo oc_e($oc_fmt); ?>"><input data-role="none" type="hidden" name="activetab" value="tab-test">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="<?php echo $oc_a; ?>"><?php echo oc_t($oc_l); ?></button>
<?php if ($oc_a === 'say') { ?>
<?php /* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): je weiteres Ziel ein Knopf "Testansage an Ziel n (Geraet (Plugin))";
   ohne weitere Ziele nichts. */
if (oc_mit_zielen()) { echo ansage_testknoepfe_html(oc_tts($oc_cfg), oc_ansage_k(), array('klasse' => 'sm-btn sm-b-aktion')); } ?>
<?php } ?>
  </form>
<?= oc_ansage_lage_html() ?>
<?php } ?>
</div>

<?php if ($oc_test_titel !== '') { ?>
<h2><?php echo $oc_test_titel; ?></h2>
<div class="sm-step"><?php echo $oc_test_text; ?></div>
<?php } ?>
<?php
/* b1 (Verbesserungsbau 30.09.2026): die gekuerzte Rohantwort der letzten
 * Preisabfrage. Liest nur die Datei, die oc_kraken_preise() beim Abruf des
 * Takts oder eines Knopfs ablegt - diese Anzeige fragt Octopus nie. */
echo oc_rohantwort_html($oc_cfg);
?>
</div><!-- /tab-test -->

<!-- ==================== Reiter: Logdateien ==================== -->
<div class="sm-seite<?php echo $oc_tab === 'tab-log' ? ' sm-active' : ''; ?>" id="tab-log">
<h2><?php echo oc_t('LOG.H'); ?></h2>
<div class="sm-hilfe"><?php echo str_replace('%F%',
    '<span class="sm-mono">' . oc_e($oc_p['log']) . '</span>', oc_t('LOG.DATEI')); ?></div>
<?php /* O10 (seit 1.1.16, Regeln/04): log/plugins liegt auf einer Ramdisk. */ ?>
<div class="sm-hinweis"><?php echo oc_t('LOG.RAMDISK'); ?></div>
<?php
if (class_exists('LBWeb', false) && method_exists('LBWeb', 'loglist_html')) {
    echo LBWeb::loglist_html();
}
?>
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="fmt" value="<?php echo oc_e($oc_fmt); ?>">
<input data-role="none" type="hidden" name="activetab" value="tab-log">
<div class="sm-legende">
<span><i class="sm-punkt sm-b-aktion"></i><?php echo oc_t('LEGENDE.AKTION'); ?></span>
</div>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="clearlog" value="1"><?php echo oc_t('LOG.LEEREN'); ?></button>
</div>
</form>
<div class="sm-pre" style="max-height:520px;"><?php
foreach ($oc_loglines as $oc_l) { echo oc_e($oc_l) . "\n"; }
if (!$oc_loglines) { echo oc_e(oc_t('LOG.LEER')); }
?></div>
</div><!-- /tab-log -->

</div><!-- /sm-wrap -->

<script>
(function () {
	var reiter = document.querySelectorAll('.sm-tab');
	function zeige(id) {
		reiter.forEach(function (r) { r.classList.toggle('sm-active', r.dataset.ziel === id); });
		document.querySelectorAll('.sm-seite').forEach(function (s) { s.classList.toggle('sm-active', s.id === id); });
		document.querySelectorAll('input[name="activetab"]').forEach(function (f) { f.value = id; });
		if (history.replaceState) { history.replaceState(null, '', 'index.php?form=' + id.replace('tab-', '')); }
	}
	reiter.forEach(function (r) {
		r.addEventListener('click', function (e) { e.preventDefault(); zeige(r.dataset.ziel); });
	});
	zeige(<?php echo json_encode($oc_tab); ?>);
})();
</script>
<script src="beschriftung.js?v=<?= (int) @filemtime(__DIR__ . '/beschriftung.js') ?>" defer></script>
<?php
if ($oc_rahmen) { LBWeb::lbfooter(); }
