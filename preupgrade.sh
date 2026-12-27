#!/bin/bash
# Octopus Dynamic - preupgrade: Konfiguration, Zugangsdaten und Daten sichern
# Aufruf: command <TEMPFOLDER-KENNUNG> <NAME> <FOLDER> <VERSION> <BASEFOLDER> <WORKDIR>
#
# ---------------------------------------------------------------------------
# ZU DEN ARGUMENTEN - hier wird oft das Falsche angenommen
#
# Der LoxBerry-Installer ruft dieses Skript so auf (sbin/plugininstall.pl):
#
#   cd "$tempfolder" && "$script" "$tempfile" "$pname" "$pfolder" \n#                       "$pversion" "$lbhomedir" "$tempfolder"
#
# $1 ist $tempfile - eine ZUFALLSKENNUNG aus zehn Zeichen (generate(10)),
# KEIN Pfad. Der absolute Arbeitsordner kommt als SECHSTES Argument.
#
# Bis 1.1.3 stand hier mkdir -p "$ARGV1" und danach cp ... "$ARGV1/...".
# Das lief - aber nur, weil der Installer vorher in seinen Arbeitsordner
# wechselt: es entstand ein relativer Ordner mit dem Namen der Kennung
# darin, und postupgrade.sh fand ihn unter demselben Namen wieder. Ein
# Skript, das nur wegen des Arbeitsverzeichnisses seines Aufrufers
# funktioniert, ist eine Falle fuer den naechsten, der es anfasst: kippt
# einer der beiden Zufaelle, gehen Konfiguration, Zugangsdaten und
# Historie bei jedem Update still verloren - kein cp prueft hier seinen
# Rueckgabewert.
#
# Jetzt wird der Arbeitsordner ausdruecklich benutzt, mit Rueckfall auf den
# bisherigen Weg, falls eine aeltere LoxBerry-Fassung das sechste Argument
# nicht liefert. Das Muster ist woertlich das der Schwesterlinie
# Spotpreis-aWATTar, die es seit 1.1.2 traegt.
#
# DAS PROTOKOLL WIRD NICHT MEHR GESICHERT: log/plugins liegt auf dem
# LoxBerry fest auf einer Ramdisk und ist nach jedem Neustart ohnehin
# leer - eine Sicherung haette Fluechtiges von der Ramdisk in die Ramdisk
# kopiert.
# ---------------------------------------------------------------------------

# [upgrade_daten] Argumente des Installers festhalten - unten sichert der gemeinsame Baustein
# [upgrade_daten] upgrade_daten.sh (neben diesem Skript) den ganzen Datenordner.
UPGD_ORDNER="$3"; UPGD_WURZEL="$5"
[ -f "$(dirname "$0")/upgrade_daten.sh" ] || { echo "<FAIL> Der Baustein upgrade_daten.sh fehlt neben $(basename "$0") - das Paket ist unvollstaendig, nichts angefasst."; exit 2; }
# [upgrade_daten] Einstellungen und Dienstmerker festhalten; nach einem abgebrochenen Update zuerst dessen Stand herstellen.
. "$(dirname "$0")/upgrade_daten.sh" && upgrade_daten_anfang "$UPGD_ORDNER" "$UPGD_WURZEL" "$(dirname "$0")"

ARGV1=$1
ARGV6=$6
ARGV3=$3
ARGV5=$5
PFOLDER="${ARGV3:-octopus}"
BASE="${ARGV5:-$LBHOMEDIR}"
# Die Wurzel: $5 (vom Installer) oder $LBHOMEDIR, wenn dort config/plugins
# und data/plugins liegen - sonst vom eigenen Ablageort AUFWAERTS SUCHEN, bis
# ein Verzeichnis config/plugins, data/plugins UND config/system/general.json
# traegt. Keine feste Ebenenzahl und kein fest verdrahteter Systempfad danach.
#
# Bis 1.1.11 stand hier der Rueckfall "drei Ebenen ueber dem eigenen
# Ablageort", ohne jede Pruefung. Aus einem ausgepackten Archiv drei Ebenen
# unter einem fremden Baum legte postinstall.sh dort an, preupgrade.sh
# sicherte dessen Konfiguration, und postupgrade.sh spielte in ihn zurueck (in
# WSL gemessen, Pruefung-Spotpreis-Octopus-1.1.12, Faelle H8, H10, H12).
# general.json ist die Bedingung aus dem Raumklima-Vorfall (Regeln/06): ein
# LoxBerry hat die Datei immer, ein Pruefstandsrest nie. Findet sich nichts,
# wird GEWARNT statt vollzogen. Bauart Spotpreis-Tibber 0.9.18.
oc_wurzel_suchen() {
    oc_v=$(cd "$1" 2>/dev/null && pwd -P) || return 1
    oc_i=0
    while [ -n "$oc_v" ] && [ "$oc_v" != "/" ] && [ "$oc_i" -lt 8 ]; do
        if [ -d "$oc_v/config/plugins" ] && [ -d "$oc_v/data/plugins" ] \
           && [ -f "$oc_v/config/system/general.json" ]; then
            echo "$oc_v"
            return 0
        fi
        oc_v=$(dirname "$oc_v")
        oc_i=$((oc_i + 1))
    done
    return 1
}
if [ -z "$BASE" ] || [ ! -d "$BASE/config/plugins" ] || [ ! -d "$BASE/data/plugins" ]; then
    BASE=$(oc_wurzel_suchen "$(dirname "$(readlink -f "$0")")") || BASE=""
fi
if [ -z "$BASE" ]; then
    echo "<WARNING> Es wurde kein LoxBerry-Wurzelverzeichnis gefunden: weder als"
    echo "<WARNING> fuenftes Argument noch in \$LBHOMEDIR, und oberhalb von"
    echo "<WARNING> $(dirname "$(readlink -f "$0")") traegt kein Verzeichnis"
    echo "<WARNING> config/plugins, data/plugins und config/system/general.json."
    echo "<WARNING> Es wurde nichts angelegt, gesichert oder zurueckgespielt."
    exit 2
fi

# ---------------------------------------------------------------------------
# ZUERST DIE MARKE "AKTUALISIERUNG LAEUFT" (I1, I2; seit 1.1.16; Entscheidung 1)
#
# data/plugins/<ordner>.upgrade_laeuft mit der Unixzeit. Sie liegt NEBEN dem
# Datenordner - purge_installation loescht den Ordner, nicht den Nachbarn mit
# dem Punkt. Wer sie liest:
#   preinstall.sh / postinstall.sh  nur mit Marke wird aus der Zweitschrift
#                                   zurueckgespielt (kein Altersvergleich);
#   bin/oc_cron.php, cron.01min     der Minutentakt ruht, solange sie juenger
#                                   als 3600 s ist (Startsperre);
#   postupgrade.sh                  spielt preise.json und die Praefixliste
#                                   zurueck und raeumt die Marke ab (trap).
# Die Deinstallation raeumt eine vergessene Marke mit ab.
# ---------------------------------------------------------------------------
case "$PFOLDER" in
    ''|*/*|*..*)
        echo "<WARNING> Unzulaessiger Ordnername '$PFOLDER' - keine Marke gesetzt."; exit 2 ;;
    *)
        MARKE="$BASE/data/plugins/$PFOLDER.upgrade_laeuft"
        if date +%s > "$MARKE" 2>/dev/null; then
            echo "<INFO> Aktualisierung: Marke $MARKE gesetzt."
        else
            # 05.11.2026: ohne Marke haelt die Installation das Update fuer eine Neuinstallation und legt die Einstellungen beiseite; bis hierher nur eine Warnung.
            rm -f "$MARKE" 2>/dev/null
            echo "<FAIL> Die Marke $MARKE liess sich nicht anlegen - die Aktualisierung wird abgebrochen,"
            echo "<FAIL> die bisherige Fassung bleibt unveraendert installiert."
            exit 2
        fi ;;
esac

# ---------- Befehlsbruecke anhalten (Gruppe 5 / MQTT, 1.1.26) ----------
# Die Marke liegt schon (oben) - der Waechter im Minutenlauf startet sie bis postupgrade.sh nicht neu; es ist
# dieselbe Marke, die befehlsbruecke.sh liest. Bis 1.1.25 gab es keine Bruecke (dann fehlt die Datei).
BBSH="$BASE/bin/plugins/$PFOLDER/befehlsbruecke.sh"
if [ -f "$BBSH" ]; then
    echo "<INFO> Befehlsbruecke: $(timeout 40 bash "$BBSH" stop 2>&1 | head -n 1)"
fi

if [ -n "$ARGV6" ] && [ -d "$ARGV6" ]; then
    SICHERUNG="$ARGV6/octopus_upgrade"
else
    echo "<INFO> Kein Arbeitsordner uebergeben - Rueckfall auf den bisherigen Weg"
    SICHERUNG="${ARGV1:-octopus}_upgrade"
fi

# Einen alten Bestand wegraeumen, BEVOR ein neuer entsteht (Entscheidung 1,
# letzter Satz): im Rueckfallweg liegt der Ordner relativ zum Arbeitsordner,
# und ein Rest eines frueheren Vorgangs wuerde sonst mit eingespielt.
case "$SICHERUNG" in
    *octopus_upgrade|*_upgrade) rm -rf "${SICHERUNG:?}" 2>/dev/null ;;
esac
mkdir -p "$SICHERUNG" 2>/dev/null

# HIER STAND EIN MERKER .upgrade_pfad IM KONFIGURATIONSORDNER, den
# postupgrade.sh lesen sollte - mit der Begruendung, das sei "die eine
# Stelle, an der beide auseinanderlaufen". Er kann dort nie ankommen:
# purge_installation entfernt genau dieses Verzeichnis, bevor postupgrade
# laeuft (plugininstall.pl :886 im Upgrade-Zweig, der rm -rf in :1629).
# Nachgestellt: nach preupgrade da, nach dem Abraeumen weg, nach dem
# Neuanlegen durch den Installer weg.
#
# Der Merker war also eine falsche Faehrte, und die Zusicherung im Kommentar
# sagte das Gegenteil dessen, was der Code tut. Beide Skripte rechnen den
# Pfad ohnehin aus DEMSELBEN sechsten Argument aus - und das ist die eine
# Stelle, an der sie nicht auseinanderlaufen koennen.
#
# Die Schwesterlinie Smartmeter classic hat denselben Merker in 2.3.14 aus
# demselben Grund ausgebaut; dort steht die Fundstelle ausgeschrieben.

# ---------- Update-Schutz (05.11.2026, Bauart Govee 0.9.34) ----------
# plugininstall.pl bricht nur bei Rueckgabewert >1 vor purge_installation ab. Die Kopie entsteht als <Ziel>.neu.<pid>, traegt 0600,
# BEVOR Inhalt hineinkommt, wird mit cmp verglichen und erst dann per mv an ihren Platz gestellt: eine heile Sicherung bleibt heil.
ZS_FEHL=""
zs_hinlegen() {   # $1 Quelle, $2 Ziel
    [ -d "$2" ] && return 1
    zs_neu="$2.neu.$$"
    rm -f "$zs_neu" 2>/dev/null
    if { : > "$zs_neu"; } 2>/dev/null && chmod 600 "$zs_neu" 2>/dev/null \
       && cp "$1" "$zs_neu" 2>/dev/null && cmp -s "$1" "$zs_neu" \
       && mv -f "$zs_neu" "$2" 2>/dev/null; then
        return 0
    fi
    rm -f "$zs_neu" 2>/dev/null
    return 1
}
zs_sichere() {   # $1 Quelle, $2 Ziel: fehlt die Datei oder ist sie leer, ist ein Fehlschlag keiner
    [ -f "$1" ] || return 0
    zs_hinlegen "$1" "$2" && return 0
    [ -s "$1" ] || return 1
    echo "<WARNING> $(basename "$1") liess sich nicht sichern ($2)."
    ZS_FEHL="$ZS_FEHL $(basename "$1")"
    return 1
}
zs_schluss() {   # Fehlschlag gesammelt: Marke weg, Abbruch vor purge_installation
    [ -n "$ZS_FEHL" ] || return 0
    echo "<FAIL> Nicht gesichert:$ZS_FEHL - die Aktualisierung wird abgebrochen, damit der Purge die Originale nicht loescht."
    echo "<FAIL> Die bisherige Fassung bleibt installiert. Bitte Platz und Rechte unter config/plugins und data/plugins pruefen."
    rm -f "$MARKE" 2>/dev/null
    exit 2
}
echo "<INFO> Sicherungsordner: $SICHERUNG"
zs_sichere "$BASE/config/plugins/$PFOLDER/octopus.json" "$SICHERUNG/octopus.json"
zs_sichere "$BASE/config/plugins/$PFOLDER/zugang.json" "$SICHERUNG/zugang.json"
zs_sichere "$BASE/data/plugins/$PFOLDER/history.csv" "$SICHERUNG/history.csv"
# I4 (seit 1.1.16): der Preis-Zwischenspeicher samt 'stand' - ohne ihn meldete
# der erste gescheiterte Abruf nach einem Update sofort "Seit ? Stunden ist
# kein Preisabruf mehr gelungen" (in WSL gemessen, Pruefbericht installer,
# Befund 5). Und die Liste der frueher benutzten MQTT-Praefixe (M2): die
# Deinstallation raeumt unter jedem ab. cp -p behaelt die Aenderungszeit, und
# an ihr misst oc_preise() das Alter.
cp -p "$BASE/data/plugins/$PFOLDER/preise.json"    "$SICHERUNG/preise.json"  2>/dev/null
zs_sichere "$BASE/data/plugins/$PFOLDER/mqtt_praefixe.json" "$SICHERUNG/mqtt_praefixe.json"
zs_schluss
# befehle/ ueberlebt das Update bewusst nicht: die Befehlsbruecke legt den Ordner samt Optionsdatei beim
# Start neu an (Regeln/06, Entscheidung des Hausherrn 15.11.2026). Alles andere im Datenordner traegt der
# Baustein unten ueber das Update.
UPGD_OHNE="befehle"
# [upgrade_daten] Gemeinsamer Baustein (Werkzeuge/gemeinsam/upgrade_daten.sh): den ganzen Datenordner
# [upgrade_daten] neben den Ordner sichern; misslingt das, bricht die Aktualisierung mit Rueckgabe 2 ab.
if [ -f "$(dirname "$0")/upgrade_daten.sh" ] && . "$(dirname "$0")/upgrade_daten.sh"; then
    upgrade_daten_sichern "$UPGD_ORDNER" "$UPGD_WURZEL" || exit 2
else
    echo "<FAIL> Der Baustein upgrade_daten.sh fehlt neben $(basename "$0") - die Aktualisierung wird abgebrochen,"
    echo "<FAIL> die bisherige Fassung bleibt installiert."
    exit 2
fi
exit 0
