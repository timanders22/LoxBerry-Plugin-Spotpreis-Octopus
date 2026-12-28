# LoxBerry-Plugin Octopus Dynamic

Holt die **Viertelstundenpreise** des Tarifs *dynamicOctopus* über die
Kraken-Schnittstelle von Octopus Energy und stellt sie dem Loxone Miniserver
zur Verfügung — über MQTT als Regelweg, über einen tokengeschützten
HTTP-Endpunkt als Rückfallebene.

---

## Neu in 1.1.52

- **Berichtigt – Meldung in der Glocke ohne Zugangsdaten:** Sind noch keine Zugangsdaten von Octopus eingetragen, meldet das Plugin keinen Ausfall des Preisabrufs mehr. Bisher stand nach einer Neuinstallation sofort „Seit ? Stunden ist kein Preisabruf mehr gelungen“ in der Glocke.
- **Berichtigt – ein Ausfall, eine Meldung:** Ein andauernder Ausfall des Preisabrufs wird einmal gemeldet. Bisher kam jede Stunde eine neue Meldung, weil sich die Stundenzahl im Text änderte. Nach der Erholung wird ein neuer Ausfall wieder gemeldet.
- **Berichtigt – Meldung nach einer Auszeit:** War der LoxBerry oder das Plugin länger als zehn Minuten aus, beginnt die eingestellte Zahl von Stunden mit dem Start neu. Bisher genügte danach ein einziger gescheiterter Abruf für die Meldung. Nach einem kurzen Neustart zählt die Zeit weiter: Auch wer seinen LoxBerry jede Nacht neu startet, erfährt von einem Ausfall.
- Die Meldung kommt erst, wenn die eingestellten Stunden wirklich vorbei sind, bisher bis zu 30 Minuten früher. Glocke und Healthcheck urteilen jetzt nach derselben Regel; konnte noch nie ein Preis geholt werden, wird der Hinweis im Healthcheck nach dieser Frist zum Fehler.
- **Berichtigt – „Die Preise für morgen sind da“ kommt einmal am Tag:** Ansage und Meldung an SignalBot kamen nach einem Neustart am selben Tag noch einmal. In der Glocke erschien die Nachricht erneut, wenn sich ein Preis änderte.
- **Berichtigt – ausgeschaltet und wieder eingeschaltet:** Wird das Plugin oder die Benachrichtigung ausgeschaltet, vergisst es, dass der Preisabruf als gestört gemeldet war. Misslingt er nach dem Wiedereinschalten weiter, kommt eine neue Meldung; bisher blieb sie aus.
- **Ansagen und SignalBot:** Steht dieselbe Meldung mehrfach in der Warteliste, geht sie nur einmal hinaus. Was während einer laufenden Ansage dazukommt, geht gleich danach hinaus und bleibt nicht liegen.
- **Healthcheck bei voller oder gesperrter Speicherkarte:** Lassen sich Daten- oder Konfigurationsordner des Plugins nicht beschreiben, nennt der Healthcheck das jetzt als Warnung.
- **Behoben – Preis zu jeder ausgewählten Stunde:** Die Sperre („Dieselbe Meldung frühestens wieder nach“) traf auch den stündlichen Preis. Mit der Vorgabe von 60 Minuten fehlte bei SignalBot etwa jede dritte Stunde. Jetzt kommt er zu jeder ausgewählten Stunde, als Meldung und als Ansage.
- **LoxBerry-Benachrichtigung geht nicht mehr verloren:** Nimmt der Webserver des LoxBerry sie gerade nicht an, etwa kurz nach einem Stromausfall, versucht es das Plugin später erneut. Sie zählt im LoxBerry jetzt als Meldung dieses Plugins; bisher zählte sie als Meldung des Systems. Danach richtet sich, ob der LoxBerry dazu eine E-Mail schickt.

## Neu in 1.1.51

- **Neu – Zustand im Healthcheck des LoxBerry:** Das Plugin meldet dem LoxBerry selbst, ob es arbeitet. Geprüft wird: Zugangsdaten, minütlicher Lauf, Alter des letzten Preisabrufs, Preise für heute und morgen, Sprachausgabe, MQTT-Gateway und Befehlsbrücke. Zu sehen ist das in LoxBerry unter *Healthcheck*.
- Fehlt in der `general.json` die Angabe, ob das MQTT-Gateway von selbst startet (LoxBerry 3.0), gilt es jetzt wie bei LoxBerry selbst als eingeschaltet. Bisher meldete das Plugin dort zu Unrecht, das Gateway sei aus.
- **Berichtigt – Reiter *Test*, Zeile Sprachausgabe:** Ist ein gespeicherter Eintrag der Sprachausgabe ungültig, nennt die Zeile ihn jetzt samt Grund. In 1.1.50 stand dort nur, dass die Sprachausgabe aus ist.
- Unvollständige Zugangsdaten, etwa eine E-Mail ohne Passwort, bleiben beim Update erhalten.
- Wird eine abgebrochene Aktualisierung wiederholt, etwa nach einem Stromausfall, kommen Einstellungen und Daten auf den Stand davor zurück.
- Springt die Uhr des LoxBerry während einer Aktualisierung zurück, ruht der Hintergrundlauf trotzdem bis zu ihrem Ende. Bisher konnte er mitten in der Aktualisierung anlaufen.

## Neu in 1.1.50

- Lässt sich der Tagesstand nicht schreiben, wird das jetzt erkannt. Bisher galt er als geschrieben.
- **Berichtigt – ungültige Angaben zur Sprachausgabe:** Steht in der Konfigurationsdatei ein ungültiger Wert (etwa der Port 0 nach einer Bearbeitung von Hand), gilt die Ansage als ausgeschaltet. Bisher arbeitete das Plugin mit dem ungültigen Wert weiter. Der gelbe Kasten über den Reitern nennt das Feld und den Stand, der wirklich gilt.
- Das Entfernungsskript erkennt das LoxBerry-Verzeichnis nur noch an, wenn darin `config/system/general.json` liegt.
- **Neu – Reiter „Schaubild“:** Er zeigt die wichtigsten Werte als Bild, hell und dunkel und auch auf dem Telefon. Lässt sich dort etwas schalten, ist das ab Werk aus; bis dahin zeigt ein Probelauf, was gesendet würde. Darunter stehen die letzten 20 Befehle mit Quelle und Ergebnis.
- Beschriftungen sind mit ihrem Eingabefeld verbunden: Ein Klick auf den Text setzt den Cursor in das Feld, und ein Vorleseprogramm nennt es.
- Kommt ein Eingabewert als Liste statt als Text, antwortet das Plugin mit „400“ und einer Erklärung statt mit einer PHP-Meldung.
- Reiter *Test*: Ist ein Eintrag der Sprachausgabe ungültig, nennt die Prüfzeile ihn samt Grund. Bisher stand dort nur, dass die Ansage aus ist.

## Neu in 1.1.49

- Gemeinsames Sprachmodul 1.5.1 (Beitrag von Liver64, AWM-Abfuhr PR #4): Ist das Plugin Sonos4Lox auf demselben LoxBerry installiert und sind dort Zonen eingerichtet, wird die Sonos-Zone (Sprachausgabe und weitere Ausgabeziele) aus einer Liste gewählt statt von Hand eingetippt. Ohne Sonos4Lox bleibt das Eingabefeld. Ein gespeicherter Zonenname, den Sonos4Lox nicht mehr kennt, bleibt erhalten und wählbar.
- Interne Verweise in Kommentaren vereinheitlicht; am Verhalten ändert sich nichts.
- In der Oberfläche fehlte an einzelnen Stellen das Leerzeichen zwischen zwei Angaben, weil PHP den Zeilenumbruch hinter `?>` verschluckt (etwa „Zustandaus“ statt „Zustand aus“); berichtigt.

## Neu in 1.1.47

- **Themen-Präfix auf einem gemeinsamen Bereich (Entscheidung des Hausherrn 23.11.2026 „Nur gemeinsame Bereiche“):** Ein MQTT-Präfix, das einer der gemeinsamen Bereiche unter `haus/` ist oder darin beginnt (`haus/<bereich>` bzw. `haus/<bereich>/…` für abfahrt, abfuhr, alarm, ansage, anwesenheit, energie, fahrzeug, kalender, klima, pv, raumklima, sonne, speicher, strompreis, szene, tag, tuer, usv, wetter), weisen Speichern im Reiter *MQTT* und das Zurückspielen einer Sicherung jetzt mit Namen ab: Dort liefern die Plugins einander Zustände ohne eigenes Präfix. `haus` allein und andere Präfixe unter `haus/` (etwa `haus/fenster`) bleiben erlaubt; Groß und Klein zählen wie bei MQTT. Ist ein solches Präfix schon gespeichert, ändert sich am Betrieb nichts – das Plugin sendet weiter darunter, nennt es einmal im Protokoll, und der Reiter *Test* zeigt die Zeile „Liegt das Themen-Präfix außerhalb der gemeinsamen Bereiche unter haus/?“ rot. Liste und Texte kommen aus dem gemeinsamen Modul `haus_bereiche.php`.
- **Gespeicherte Einstellungen, die beim Laden nicht gelten (Entscheidung des Hausherrn 23./24.11.2026, Regeln/05 „Lade-Beanstandungen“):** Trägt die Datei `octopus.json` einen ungültigen Wert (von Hand bearbeitet oder aus einer alten Fassung), rechnet das Plugin weiter mit einem Wert in seinen Schranken, sagt es aber jetzt: ein gelber Kasten über den Reitern nennt jedes Feld mit gespeichertem und verwendetem Wert, die Selbstprüfung im Reiter *Test* zeigt die Zeile „Gelten die gespeicherten Einstellungen beim Laden so, wie sie gespeichert sind?“ rot, und das Protokoll nennt die Namen einmal je Änderung. Bis 1.1.46 geschah das still: ein Aktionstoken mit `_` oder `-` wurde geleert und beim nächsten Öffnen durch ein neues ersetzt (jede Adresse im Miniserver bekam 403), eine Datei mit einem solchen Token wurde sogar ganz durch die Zweitschrift ersetzt, und die Sprechtoken wurden geleert. Jetzt bleibt die Datei, wie sie ist: Speichern behält bei einem genannten Feld, das Sie nicht ändern, den gespeicherten Wert; die angezeigten Werte übernimmt nur der Knopf „Angezeigte Werte übernehmen“ mit gesetztem Haken. Ein vorhandenes Aktionstoken wird nie mehr ersetzt, und der Minutentakt vervollständigt die Datei auch mit einem formwidrigen Token. Token und Zugangsdaten erscheinen in keiner Meldung mit ihrem Wert, das Protokoll nennt keinen Wert. Gemeinsames Sicherungsmodul 1.3.0.
- **Statusmeldungen an SignalBot (Auftrag des Hausherrn 23.11.2026):** Im Reiter *Einstellungen* steht unter den Sprachansagen der neue Block „Meldungen an SignalBot“, ab Werk aus. Eingeschaltet schickt das Plugin dieselben Anlässe, die es ansagen kann – je Anlass eigener Haken, auch ohne eingerichtete Ansage – als Nachricht über MQTT an das Plugin SignalBot (Thema `haus/meldung/<ordner>`, nie retained; SignalBot ab 0.9.44 mit „Meldungen unter haus/meldung annehmen“ und diesem Ordner unter „Meldungen anderer Plugins annehmen von“). Dieselbe Meldung frühestens wieder nach der eingestellten Sperre (Vorgabe 60 Minuten), „wieder da“ nur nach einer gemeldeten Störung, höchstens 10 Nachrichten je Stunde, darüber eine Sammelzeile; die Nachtruhe stellt SignalBot. Ein Text, der wie ein Zugangsdatum aussieht, geht nicht hinaus. Der Knopf „Testmeldung senden“ prüft den Weg mit Quittung, die Zeile darunter nennt die letzte. Gemeinsames Modul `meldung.php`, Texte im Abschnitt `[SIGNALMELDUNG]`.

## Neu in 1.1.46

- Gemeinsames Sprachmodul 1.5.0 (Entscheidung des Hausherrn 22.11.2026): Die Nachtruhe der Ansagen kann an Nicht-Schultagen (Samstag, Sonntag, Feiertage, Ferien) später enden. Neues Feld „Nachtruhe an Nicht-Schultagen bis“ bei „Wann gesprochen wird“, ab Werk leer: Dann gilt die Zeit, die im Plugin Ferien und Feiertage eingestellt ist (MQTT-Thema `haus/ansage/nachtruhe_frei_bis`); ohne sie endet die Nachtruhe wie an Schultagen. Ob heute ein Schultag ist, sagt `haus/kalender/heute/frei` (nur bei `haus/kalender/datum` = heute); ohne diese Aussage zählen nur Samstag und Sonntag. Dringende Ansagen übergehen die Nachtruhe wie bisher. Ohne Vorgabe und ohne eigene Zeit ändert sich nichts.
- Reiter Test: neue Zeile zum Ende der Nachtruhe an Nicht-Schultagen (Quelle der Zeit, Art des heutigen Tages).

## Neu in 1.1.45

- **Geändert – keine fest eingetragene Fassungsnummer mehr (Entscheidung des Hausherrn 22.11.2026):** Die Kennung beim Abruf (`User-Agent`) nennt jetzt die installierte Fassung aus demselben gemeinsamen Stück wie die Kopfzeile (`fassung.php`); ist keine Fassung feststellbar, steht dort nur der Name. Bis 1.1.44 stand dort fest `LoxBerry-Plugin-Octopus/1.0` – bei den Abrufen bei Octopus Energy und bei den Ansagen. Gemessen auf dem Arbeitsrechner (PHP 7.4 und 8.4, nachgebildete Installation, Gegenstelle auf 127.0.0.1); am Gerät nicht gemessen.

## Neu in 1.1.44

- Die Kopfzeile zeigt jetzt die installierte Fassung in derselben Form wie alle Plugins (bisher über eine eigene Fassungsfunktion).

## Neu in 1.1.43

- **Neu – Prüfzeile „Ist die Systemuhr synchron?“ (gemeinsames Uhrmodul):** Der Reiter „Test“ vergleicht die Systemuhr des LoxBerry mit der Kopfzeile Date der Antworten von Octopus (Kraken) und meldet nur: Haken bis 30 s Abweichung, gelber Punkt darüber, ohne Messung „nicht feststellbar“. `timedatectl` steht nur als Hinweis dabei. Die letzte Abweichung liegt in `data/plugins/octopus/uhr.json`; dafür liest das Plugin bei den Abfragen über curl die Kopfzeile Date mit, am Abruf selbst ändert sich nichts. Ob eine falsche Uhr die Anmeldung bricht, ist nicht gemessen. Gemessen auf dem Arbeitsrechner: Selbsttest des Moduls unter PHP 7.4, 8.4 und 8.5 und mit Python, Kreuzprobe PHP/Python, Syntax aller geänderten Dateien; die Messung gegen die echte Cloud und am Gerät ist nicht gemessen.

## Neu in 1.1.42

- **Geändert – gemeinsame Abfrage der Upgrade-Marke:** Der Minutentakt ruht während einer Aktualisierung jetzt mit dem gemeinsamen Block statt mit der eigenen Abfrage. Liefert die Uhr keine Zahl, gilt die Marke jetzt (bisher: Rechenfehler, Takt lief). Ist die Marke eine Stunde oder älter, liegt sie in der Zukunft oder enthält sie keine Unixzeit, gilt sie nicht, damit eine abgebrochene Aktualisierung den Takt nicht dauerhaft stilllegt. Alle Plugins dieser Reihe fragen die Marke mit demselben Block ab. Es wirkt schon beim Update auf diese Fassung, denn der Installer legt die Takte der neuen Fassung vor der Lücke an, und das `preupgrade.sh` der neuen Fassung legt die Marke an. Gemessen in einer Nachstellung des Update-Ablaufs auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Geändert – Befehlsbrücke 1.0.3:** Während einer Aktualisierung legen Wächter und Start der Befehlsbrücke nichts mehr an. Bis 1.0.2 entstanden in der Lücke `befehle/`, die Optionsdateien und die Sperrdatei, bevor die Marke den Start abwies. Gemessen in einer Nachstellung auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Gemeinsames Sprachmodul 1.4.4:** Das Modul bringt einen gemeinsamen Weg mit, die Einstellungen der Sprachausgabe in der Konfiguration zu prüfen: unbekannte Einträge verwerfen, jeden ungültigen Eintrag einzeln nennen und alles mit denselben Sätzen melden. Dieses Plugin ruft diesen Weg nicht auf; an seinem Verhalten ändert sich dadurch nichts. Gemessen auf dem Arbeitsrechner: Abschrift byte-gleich mit der Stammfassung 1.4.4, Abschnitt [ANSAGE] der Sprachdateien um die drei Sätze dieses Wegs ergänzt und gleich der Textdatei 1.4.4 (317 Schlüssel), Syntax unter PHP 7.4 und 8.4; am Gerät nicht gemessen.

## Neu in 1.1.41

- **Einstellungen sichern und zurückspielen mit dem gemeinsamen Sicherungsmodul 1.2.11 statt 1.2.9:** Neu in 1.2.10 ist, dass ein leerer Wert auch in einem Teil der Sicherung, der nur aus einem einzelnen Wert besteht (etwa einem Zugangsschlüssel in einer eigenen Datei), einen gesetzten Wert nicht mehr überschreibt; er bleibt stehen und wird in der Meldung genannt. Dieses Plugin führt keinen solchen Teil; an seinem Verhalten ändert sich dadurch nichts. Gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4 (3 Vorfassungen zurückgespielt). Am Gerät nicht gemessen.
- **Sicherungsmodul 1.2.11:** Wandelt ein Plugin beim Zurückspielen eine Sicherung aus einer Textdatei um, sagt die Meldung das jetzt mit einem gemeinsamen Satz, und Mängel darin werden in allen Plugins mit denselben Bezeichnungen genannt. Dieses Plugin wandelt keine Textdateien um; an seinem Verhalten ändert sich dadurch nichts. Gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4. Am Gerät nicht gemessen.

## Neu in 1.1.40

- **Verhalten geändert – Einstellungen sichern und zurückspielen mit dem gemeinsamen Sicherungsmodul 1.2.9 statt 1.2.2:**
  - Eine Sicherungsdatei, die ein Editor mit einer unsichtbaren Markierung am Anfang (UTF-8-BOM) gespeichert hat, wird jetzt gelesen wie ohne sie. Bis 1.1.39 wurde sie als nicht lesbare Sicherung abgewiesen.
  - Einträge der geltenden Einstellungen, die diese Fassung nicht kennt (etwa aus einer Bearbeitung von Hand), fallen beim Zurückspielen weiter weg, werden jetzt aber mit ihrem Namen genannt, nie mit ihrem Wert. Bis 1.1.39 fielen sie still weg.
  - Jede unbekannte Einstellung wird in der Meldung genau einmal genannt.
  - Die übrigen Neuerungen der Modulfassungen bis 1.2.9 betreffen Fähigkeiten, die dieses Plugin nicht nutzt; an ihm ändert sich dadurch nichts.
- **Knopf „Dokumentation“:** `plugin.cfg` nennt jetzt `WEBSITE=` mit diesem Repository; LoxBerry übernimmt die Adresse bei der Installation und zeigt sie in der Plugin-Verwaltung als Knopf.
- Sicherungen der früheren Fassungen werden weiter angenommen wie bisher; gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4, der über einen Webserver die echten Knöpfe drückt und 3 Vorfassungen zurückspielt. Am Gerät nicht gemessen.

## Neu in 1.1.39

- **Verhalten geändert – Zurückspielen nur mit Haken:** Zwischen dem Feld für die Sicherungsdatei und dem Knopf „Einstellungen zurückspielen“ steht ein Haken „Ja, die geltenden Einstellungen durch die Sicherung ersetzen“, ab Werk aus. Ohne ihn wird die Datei nicht gelesen und nichts geändert, und die Meldung sagt es. Haken, Text und die Prüfung der hochgeladenen Datei (über das Formular gekommen, höchstens 256 KB) kommen aus dem gemeinsamen Sicherungsmodul 1.1.0 und sind in allen Plugins dieser Reihe gleich. Die Grenze für die Datei lag bis 1.1.38 bei 64 KB.
- **Gemeinsames Sicherungsmodul 1.2.0:** Das Modul kann jetzt, was einzelne Plugins dieser Reihe bisher selbst darum herum gebaut haben (Entscheidung „Einheitlichkeit“). Bekommt eine Einstellung beim Zurückspielen die Werkseinstellung, weil die Sicherung aus einer Fassung stammt, die sie noch nicht kannte, nennt die Meldung jetzt ihren Namen.
- **Gemeinsames Sicherungsmodul 1.2.1:** Ein Vermerk, der nie aus einer Sicherungsdatei kommt (etwa, dass ein Sprechtoken aus einem Nachbar-Plugin übernommen wurde), behält beim Zurückspielen seinen geltenden Wert. An diesem Plugin ändert sich dadurch nichts; es setzte den Vermerk schon bisher selbst wieder ein.
- **Gemeinsames Sicherungsmodul 1.2.2:** Fehlt eine Einstellung in der Sicherung und setzt das Plugin ihren Wert nach einer eigenen Übergangsregel (etwa aus einer verwandten Einstellung derselben Sicherung), bleibt dieser Wert beim Zurückspielen, und die Meldung nennt ihn als nach einer Übergangsregel abgeleitet – nicht als Werkseinstellung und nicht als bisherigen Wert. An diesem Plugin ändert sich dadurch nichts.
- **Verhalten geändert – fehlende Einstellung behält ihren Wert:** Fehlt in einer Sicherung einer älteren Fassung die Einstellung `befehle_mqtt_ein`, behält sie beim Zurückspielen den geltenden Wert statt der Werkseinstellung und wird in der Meldung genannt – wie die übrigen später hinzugekommenen Einstellungen und wie in den anderen Plugins dieser Reihe (Entscheidung „Ja, behalten“).
- Gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4, der über einen Webserver die echten Knöpfe drückt; am Gerät nicht gemessen.

## Neu in 1.1.38

- **Verhalten geändert – Einstellungen sichern und zurückspielen nach der gemeinsamen Vorlage:** Die Knöpfe im Reiter *Einstellungen* arbeiten jetzt mit demselben Sicherungsmodul wie die übrigen Plugins dieser Reihe. Für den Anwender ändert sich:
  - Eine Einstellung, die diese Fassung nicht kennt, wird nicht übernommen und mit ihrem Namen gemeldet, nie mit ihrem Wert – oben in der Datei, in den Blöcken (Regeln, Benachrichtigung, Sprachausgabe) und im Teil mit den Zugangsdaten. Die übrigen Einstellungen werden zurückgespielt. Bis 1.1.37 wies ein unbekannter Name oben die ganze Datei ab, einer in einem Block ging still in die Konfiguration und die Zweitschrift, und ein unbekanntes Feld bei den Zugangsdaten fiel still weg.
  - Ein leerer Wert in der Sicherung überschreibt keinen bestehenden, auch nicht das Kennwort bei den Zugangsdaten; der bisherige Wert bleibt, und die Meldung nennt den Namen.
  - Eine Datei ohne das Kennzeichen `_plugin` wird als Ganzes abgewiesen; jede Sicherung dieses Plugins seit 1.1.2 trägt es. Der Kopf nennt wie bisher die Fassung.
  - Nach dem Zurückspielen sagt die Meldung, dass der gespeicherte Preis- und Regelzustand verworfen wurde und der nächste Lauf ihn neu rechnet.
- Unverändert: Eine Datei mit einem unzulässigen Wert ändert gar nichts, und alle Beanstandungen werden genannt. Aktionstoken und – mit dem Haken – die Zugangsdaten gehören in die Datei, die Sprechtoken nicht. Die Zweitschrift zieht mit.
- Gemessen mit einem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4, der über einen Webserver die echten Knöpfe drückt, mit den Sicherungen aller 36 Vorfassungen von 1.1.2 bis 1.1.37 (alle angenommen); am Gerät nicht gemessen.

## Neu in 1.1.37

- **Schwellen-Push** (ab Werk aus), im Reiter *Einstellungen* unter „Schwellen-Push (unabhängig von den Stunden)“: eine Meldung, wenn der Endpreis unter eine eigene Schwelle fällt, und eine, wenn er wieder über Schwelle + Hysterese steigt – unabhängig von der Stundenliste und vom Haken „nur unter der Schwelle günstig“, die beide bleiben, wie sie sind. Je Richtung kommt in der Sperrzeit (Vorgabe 60 Minuten) höchstens eine Meldung. Nach dem Einschalten und nach jeder Änderung von Schwelle oder Hysterese wird der Ausgangszustand ohne Meldung übernommen; gemeldet wird ein Wechsel. Gerechnet wird mit dem Endpreis der laufenden Viertelstunde (`cur`); ein Ersatzwert (`cur_fehlt` = 1) zählt nicht.
- Neue MQTT-Themen, dieselben wie in Spotpreis aWATTar: `schwelle/unter` (zurückbehalten, 1 = Preis unter der Schwelle), `schwelle/meldung_unter` und `schwelle/meldung_ueber` (je fünf Minuten 1 nach einer Meldung). In der HTTP-Zeile heißen sie `SCHWELLE_UNTER`, `SCHWELLE_MELDUNG_UNTER`, `SCHWELLE_MELDUNG_UEBER`. Den Push verschickt der Miniserver: einen Benachrichtigungsbaustein an `schwelle/meldung_unter` hängen. Unter Gateway V2 stehen die drei Themen nur bei eingeschaltetem Schwellen-Push in der Hakenliste.
- Jede Auslösung steht als Zeile im Protokoll, auch eine gesperrte. Der Reiter *Test* rechnet die Zustandsfolge an einer Preisreihe nach und prüft, ob der Minutenlauf die Schwelle rechnet und der abgelegte Zustand zum Preis passt.
- Eine Sicherung aus 1.1.36 oder früher wird weiter angenommen; die vier neuen Einstellungen behalten dann ihren geltenden Wert.

## Neu in 1.1.36

- **Konfiguration wird vervollständigt:** Fehlen in `octopus.json` Einstellungen, die eine neuere Fassung mitbringt, trägt der Minutentakt sie jetzt einmal mit ihrer Vorgabe in die Datei ein, bevor er die Konfiguration liest. Das Protokoll nennt die ergänzten Namen, nie die Werte. Bisher ergänzte das Plugin fehlende Einstellungen nur beim Lesen; in die Datei kamen sie erst beim nächsten Speichern im Formular. Am Verhalten ändert sich nichts, denn die eingetragenen Werte sind dieselben Vorgaben, mit denen das Plugin bisher schon rechnete.
- Angefasst wird nur eine lesbare Datei mit gültigem Aktionstoken; eine fehlende, leere oder beschädigte Datei bleibt Sache der Selbstheilung. Alle vorhandenen Werte werden so geschrieben, wie sie in der Datei stehen, auch solche, die das Plugin beim Lesen in seine Grenzen stellt; Schlüssel, die das Plugin nicht kennt, bleiben stehen. Fehlt nichts, wird nichts geschrieben. Die Zweitschrift zieht wie beim Speichern mit. Gemessen am Prüfstand unter PHP 7.4 und 8.4 in einem nachgebauten LoxBerry-Baum; am Gerät ist es noch nicht gemessen.
- Leere Objekte (`{}`) in der Datei bleiben beim Vervollständigen erhalten, auch verschachtelte und solche unter unbekannten Schlüsseln; sie werden dabei nicht zu leeren Listen (`[]`).

## Neu in 1.1.35

- Gemeinsames Sprachmodul 1.4.3: Als LoxBerry-Wurzel aus `LBHOMEDIR` gilt für die Sprachausgabe nur noch ein Ordner mit `config/plugins`, `data/plugins` und `config/system/general.json`; bis 1.4.2 genügte `config/system`, und ein Prüfstand oder Rest mit diesem Ordner wurde wie ein LoxBerry gelesen. Auf einem LoxBerry ändert sich nichts.

## Neu in 1.1.34

- Gemeinsames Sprachmodul 1.4.2: Wird eine Ansage bewusst nicht gesprochen (gerade eben schon gesagt, gesperrt oder Ruhezeit), steht das im Protokoll jetzt so – und nicht mehr als Fehler.

## Neu in 1.1.33

- PV-Prognose: Unter der Adresse der PV-Prognose steht ein Link zum Azimut-Werkzeug (azimut.polka-umwelt.de). Dort das Haus im Luftbild suchen und mit „Orthogonales Messen“ am First entlang klicken. Die angezeigte Gradzahl („Abweichung von Süden“, 0 = Süden, Osten negativ, Westen positiv) zählt wie forecast.solar und kommt unverändert an die Stelle „Ausrichtung“ in der Adresse.

## Neu in 1.1.32

- **Update:** Scheitert die Sicherung oder die Marke, bricht das Update ab und die bisherige Fassung bleibt.
- **Sprechtoken:** Ein von Hand eingetragenes Alexa- oder Google-Token wird nicht mehr vom Token des Nachbar-Plugins überschrieben.
- **Planer:** Eine Regel mit Frist läuft jetzt nur noch die bestellte Dauer, sobald die Preise bis zur Frist bekannt sind; vorher lief sie bei steigenden Preisen bis zur Frist durch.

## Neu in 1.1.31

- Vor einem Download wird jeder offene Ausgabepuffer geleert: PHP-Warnungen oder Reste landen nicht mehr in der heruntergeladenen Vorlage oder Sicherung.

## Neu in 1.1.30

- Die Oberfläche zeigt PHP-Fehler nicht mehr im Browser an: Sie verrieten Serverpfade und hätten heruntergeladene Dateien beschädigt.

## Neu in 1.1.29

* **Ansagen auch auf den offenen Dashboard-Tafeln, ab Werk an.** Mit Dashboard ab 0.9.40 und einer offenen Tafel kommt jede Ansage dieses Plugins auch dort an: Gong, Sprache und der Text groß. Ohne Dashboard oder ohne offene Tafel wird das Ziel ohne Fehler übergangen. Ausschalten: Reiter *Einstellungen*, Haken „Auch auf offenen Dashboard-Tafeln ansagen“; ein gespeichertes Aus bleibt. Es gelten dieselben Regeln wie für die Lautsprecher.
* **Gemeinsame Sprachausgabe 1.4.0.** Einstellungen und ein gespeichertes Aus bleiben, wie sie sind; am Gerät ist nichts einzurichten.

## Neu in 1.1.28

**Ab dieser Fassung sind die Sprachansagen ab Werk an, auch nach einem Update, wenn Sie die Ausgabeart nie gespeichert haben.** Eine gespeicherte Einstellung bleibt, wie sie ist, auch „aus“. **Ausschalten:** Reiter *Einstellungen*, Abschnitt Sprachausgabe, Ausgabeart **„aus“** wählen und speichern; das bleibt auch nach jedem weiteren Update aus.

* **Was angesagt wird:** der Preis zu den gewählten Stunden, negativer Preis, die Preise für morgen, der Monatsbericht. Der Haken „Audioausgabe aktiv“ steht ab Werk an; gespeichert bleibt gespeichert. Ohne gewählte Stunde spricht nur der negative Preis.
* **Wohin:** ab Werk zugleich Loxone Music Server (braucht seine Adresse), Google-Lautsprecher über Chromecast4lox (braucht dort ein Standardgerät oder hier den Namen) und Amazon Echo über Alexa-NG. Ein Ziel, das nicht bereitsteht, wird ohne Fehler übergangen; der Reiter *Test* sagt, was ihm fehlt. Das Sprechtoken der beiden Plugins müssen Sie nicht abschreiben: Es wird übernommen, in der Konfiguration gespeichert und nachgezogen; ein von Hand eingetragenes bleibt.
* **Wann nicht:** Nachtruhe 22 bis 7 Uhr (einstellbar, wird nicht nachgeholt; Dringendes spricht trotzdem), dieselbe Ansage höchstens einmal in 30 Minuten (einstellbar) und solange Loxone das retained MQTT-Thema `haus/ansage/ruhe` auf 1 setzt (das gilt auch für Dringendes). Die Testansage im Reiter *Test* spricht immer.
* **Der Minutenlauf wartet nicht auf Lautsprecher:** Gesprochen wird in einem eigenen Vorgang.
* **Berichtigt:** Die Zeilen der Befehlsbrücke im Protokoll tragen das Wort „Befehlsbruecke“ nur noch einmal. Der Leser der Haus-Themen hat jetzt auch beim Lesen eines Pakets eine feste Frist.


## Neu in 1.1.27

Pflegefassung: die gemeinsamen Module auf dem Hausstand, dazu mehrere Lautsprecher gleichzeitig für die Ansagen. Preise,
Themen und Befehle bleiben, wie sie sind.

* **Sonos4Lox und SonoX** als Ausgabeart der Sprachausgabe (ab Werk nicht gewählt, ungemessen – kein Sonos im Haus).
  Das Formular zeigt Zone bzw. Raum, Lautstärke und (SonoX) Sprache; der Reiter Test prüft, ob das Plugin installiert
  ist und die Zone bzw. den Raum kennt. **SonoX schickt den Ansagetext an Google** (Sprachausgabe dort) und antwortet
  erst nach der Wiedergabe (bis 30 s).
* **Gemeinsame Sprachausgabe 1.2.1** (bisher 1.1.2).
* **Mehrere Lautsprecher gleichzeitig (Sprachmodul 1.2.1):** Unter der Ausgabeart (jetzt „Ziel 1“) nimmt die Tabelle
  *Weitere Ausgabeziele (gleichzeitig)* bis zu fünf weitere Ziele auf – etwa Google-Lautsprecher (Chromecast 4 Lox NG)
  in einem Raum und Amazon Echo (Alexa-NG) in einem anderen neben dem Loxone Music Server. Die Ansage geht an alle
  eingeschalteten Ziele zugleich (eine Ansage dauert so lange wie das langsamste Ziel, höchstens 10 s, mit Sonos 30 s);
  scheitert eines, sprechen die anderen. Protokoll und Reiter Test nennen jedes Ziel, im Reiter Test gibt es je Ziel
  eine Testansage. Die bestehende Einstellung ist unverändert Ziel 1; ohne weitere Ziele verhält sich alles wie in
  1.1.26. Antwort an Loxone, MQTT-Themen und Brückenbefehl `ansage` bleiben, wie sie sind.
* **Vor einem Zurückgehen** auf 1.1.26 oder älter die weiteren Ziele entfernen: ältere Fassungen kennen die Liste nicht
  und fielen beim Laden auf die Werkseinstellung der Sprachausgabe zurück.
* **Reiter Test:** *Testansage abspielen* spricht wie bisher die echte Preisansage – jetzt an alle Ziele; die Knöpfe
  *Testansage an Ziel n* daneben sprechen den festen Testsatz der Sprachausgabe nur an diesem Ziel.
* **Befehlsbrücke 1.0.2** (bisher 1.0.0): die Vorlage „Octopus Dynamic MQTT-Befehle“ hat Windows-Zeilenenden wie die
  Ausfuhren der Loxone Config; `stop` legt als root nichts mehr an, `befehle_start.log` wird gekappt, eine leere Uhr
  startet den Dienst nicht, der Befehlsordner ist nur für das Plugin lesbar (0700).
* Der Selbsttest der Haken für Gateway V2 im Reiter Test ist unverändert.

## Neu in 1.1.26

Umstellung auf MQTT wie im [LoxBerry-Plugins Musterprojekt](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt):
Werte **und** Befehle gehen über das LoxBerry-MQTT-Gateway. Der Weg über HTTP bleibt für bestehende Anlagen
erhalten.

* **Befehle über MQTT (Befehlsbrücke):** Preisansage, Ansage der Preise für morgen und Test-Push kommen als
  `publish octopus/befehl/ansage 1`, `publish octopus/befehl/ansage_morgen 1` und `publish octopus/befehl/testpush 1` am
  gemeinsamen Ausgang „LoxBerry MQTT-Gateway“ an. Jeder Befehl bekommt eine Quittung auf `…/quittung`, die Brücke meldet
  sich auf `octopus/status/befehle`. Neuer Haken im Reiter MQTT, **ab Werk aus**: „Befehle über MQTT annehmen“. Alle drei
  Befehle sind harmlos, einen zweiten Haken gibt es nicht. Endpunkt und Brücke rufen dieselbe Funktion; die Bremsen des
  Plugins (Ansagen 20 s, Test-Push 10 s) gelten auf beiden Wegen, dazu die Sperrminute der Brücke (60 s). `refresh` bleibt
  nur über HTTP.
* **Reiter Einbindung in Loxone neu geordnet:** MQTT einschalten, Gateway (V1: das Abo `octopus/#` trägt das Plugin selbst
  ein – neue Datei `config/mqtt_subscriptions.cfg`, im Minutenlauf dem Präfix nachgeführt; V2: Hakenliste mit 95
  Datenpunkten, ohne Stundenprofil 71, die Stundenpreise „Noncached“), Namenstabelle der einfachen Virtuellen Eingänge mit
  Kopierknopf, Befehle samt Knopf „Vorlage MQTT-Befehle“, Ausfallerkennung, die fünf Musterseiten (Bilder neu), Gegenprobe
  an `octopus_status_zaehler`. Die Vorlage der Eingänge für den MQTT-Weg (Virtuelle HTTP-Eingänge mit `http://localhost`)
  entfällt. Der HTTP-Weg (Endpunkt mit Aktionstoken, Vorlage für Befehlserkennung, Befehlsvorlage „Octopus Dynamic
  Befehle“) steht zugeklappt darunter und wirkt unverändert.
* **Fehlende Werte mit Vorzeichen melden −999** statt −1 bzw. 0 – über MQTT, in der HTTP-Zeile und im JSON: Mittel,
  Minimum und Maximum für morgen (und heute) ohne Preise, `fenster_ct` ohne Fenster, `dyn_monat`, `diff_monat` und
  `euro_monat` ohne Tageswerte im Monat, `shift_jahr` ohne Tageswerte der letzten sieben Tage. Wer in Loxone auf −1 (morgen,
  Fenster) oder 0 (Monatsvergleich) prüft, sieht künftig −999. Die HTTP-Vorlage trägt für diese Felder MinVal −999.
* **Ohne gültige Preise (ok = 0) gehen über MQTT auch `level`, `rank`, `rankd` und `rank_h` = −1 hinaus** – bisher blieb
  der alte Wert stehen, und eine Freigabe „günstig“ konnte stehen bleiben.
* **Die 24 Stundenpreise `ph00` bis `ph23` gehen zu jeder vollen Stunde neu hinaus** (nur mit Stundenprofil „absolut“
  oder „beides“), damit der Spotpreis-Optimierer in jeder Stunde einen frischen Wert sieht. Die Musterseite
  „Stundenprofil“ rechnet zusätzlich um 00:35 nach und meldet „keine Preise für heute“.
* Reiter Test: neue Prüfzeilen „Namenstabelle“, „Haken unter Gateway V2“, „Befehlsbrücke“ und ihre Einrichtungsprüfung.
* Deinstallation hält die Befehlsbrücke an und tut nichts, wenn sie für ein anderes Plugin aufgerufen wird.
* Am Gerät noch nicht gemessen; Brücke, Endpunkt und Oberfläche unter PHP 7.4, 8.4 und 8.5 geprüft.

## Neu in 1.1.25

Einbindung in Loxone in Vollausstattung: fünf Seiten aus dem gemeinsamen Musterprojekt mit fünf Bildern und
Schritt-für-Schritt-Anleitung, dazu eine fertige Vorlage für die Befehle.

* **Reiter „Einbindung in Loxone“, Schritt 6:** Statt der bisherigen Liste mit 24 Zeilen stehen dort die fünf
  Seiten des [LoxBerry-Plugins Musterprojekts](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt),
  je mit Kasten „So übernehmen Sie diese Seite“, Tabelle, Hinweisen und Bild: „Spotpreis Octopus“ (35 Zeilen:
  läuft das Plugin – mit Lebenszeichen `status_zaehler` an einer Analogwertvalidierung –, Preis jetzt,
  Preis-Push, Test-Push, Ansage-Tasten), „Spotpreis Octopus Steuerung“ (35: alle vier Schaltregeln mit Status,
  abgesichert über das Lebenszeichen), „Spotpreis Octopus Werte“ (31: heute, morgen, günstigstes Fenster,
  Fahrplaner), „Spotpreis Octopus Freigaben und Tarif“ (28: günstig freigeben, teuer sperren, Strommix,
  Tarifvergleich) und „Spotpreis Octopus Stundenprofil“ (27: der Loxone-Baustein Spotpreis-Optimierer mit den
  24 Stundenpreisen). Die Namen folgen dem eingestellten MQTT-Präfix.
* **Die alte Liste war an mehreren Stellen nicht baubar:** Namen mit `VE_` (das Gateway liefert sie ohne),
  „Analogwert-Vergleich“, „Textgenerator“ und „Statistik“ als Typ, ein Merker mit Schwelle. Und sie erkannte
  einen stehenden LoxBerry nie: `alter` bleibt dann auf seinem letzten Wert. Wer sie gebaut hat, nimmt die
  Seite „Spotpreis Octopus“ neu.
* **Neu: Vorlage für Befehle (virtueller Ausgang)** in Schritt 4 – `VQ_octopus_befehle.xml`, Behälter
  „Octopus Dynamic Befehle“ mit `OCTOPUS_ANSAGE`, `OCTOPUS_ANSAGE_MORGEN` und `OCTOPUS_TESTPUSH` (Adresse und
  Aktionstoken eingetragen; nach „Neues Token erzeugen“ neu herunterladen). Schritt 4 nennt dazu die Adresse für
  `saytomorrow`.
* **Verhalten geändert: Die Schaltsignale `regel1_aktiv` bis `regel4_aktiv` gehen bei jedem Lauf hinaus**
  (jede Minute, wie `ok` und `alter`), nicht nur bei einer Änderung. Bis 1.1.24 ging „regel1_aktiv 0“ einmal
  hinaus; verlor der UDP-Eingang des MQTT-Gateways dieses eine Datagramm, lief der Verbraucher bis zum nächsten
  vollen Satz (30 Minuten) weiter. Kosten: vier Nachrichten je Minute mehr.
* **Vorlage der virtuellen Eingänge:** die 0/1-Felder (`ok`, `demo`, `cur_fehlt`, `neg`, `morgen_ok`,
  `co2_clean`, `ann`, `audio`, `push`, `ptest`, `regelN_aktiv`) tragen MinVal 0 / MaxVal 1 statt 0 bis 999
  (beide Vorlagen, MQTT und HTTP). Bestehende Anlagen müssen nicht neu einlesen.
* Schritt 3 sagt, dass die Vorlage die Stundenpreise `ph00` bis `ph23` nur enthält, wenn das Stundenprofil
  vorher auf „absolut“ steht; Schritt 5 nennt den Laufzähler als dritte Größe der Ausfallerkennung.
* Reiter Test: der Satz zum Original-Audioserver nennt den Baustein „Text Generator“ (Name in Config). Hilfe:
  das Rang-Beispiel heißt jetzt Rang ≤ 16 (Viertelstunden) wie die Liste.
* Gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 1.1.24

Gemeinsame Sprachausgabe 1.1.2, Baustein-Liste in der Schreibweise des Leitungswerkzeugs.

* **Sprachausgabe 1.1.2:** gemeinsames Modul und Abschnitt [ANSAGE] mit 157 Sätzen. Das Modul weiß
  jetzt, dass hier ab Werk der Loxone Music Server eingestellt ist: Die Auswahl nennt ihn
  „(ab Werk)“, „aus“ heißt schlicht „aus“, und der Hinweis darunter kommt aus dem Modul. Die
  eigenen Sätze dafür sind gestrichen. Dazu aus dem Modul: eigene Sätze zu einem unbekannten
  Eintrag im Block der Sprachausgabe, Zeichenzahl bei kaputtem UTF-8 in Zeichen, die Meldung
  „Port abgewiesen“ nennt das Feld nicht mehr doppelt.
* **Baustein-Liste (Reiter Einbindung in Loxone):** Bei den virtuellen Eingängen #1 bis #11 steht
  in der Spalte „Eingänge verbinden mit“ jetzt „– (MQTT-Gateway, Titel muss genau passen)“: Der
  Strich sagt, dass aus der Liste nichts angeschlossen wird; den Wert liefert das MQTT-Gateway.
  Gleiche Bausteine, gleiche Verbindungen.
* Gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 1.1.23

Kopf wie alle Hausplugins: Statusübersicht über den Reitern, Zusammenfassung oben im ersten Reiter.

* **Statusübersicht über den Reitern, immer sichtbar** (die Preiskacheln erscheinen weiter nur, wenn
  Preise vorliegen): Abruf ohne Dienst, ob Preise für heute vorliegen (mit Stand, Demo-Modus oder
  veraltet), ob die Preise für morgen veröffentlicht sind, ob ein Octopus-Konto eingetragen ist und ob
  MQTT eingeschaltet ist – aus Werten, die die Seite ohnehin liest, ohne eigene Abfrage.
* **Zusammenfassung** des Plugins in einem grünen Kasten oben im Reiter Einstellungen, über der
  Erklärung zum Zugang.
* Nur Oberfläche; gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 1.1.22

Sprachausgabe in Hausform (Entscheidung 40, Stufe 2). Gemessen unter PHP 7.4 und 8.5 gegen Attrappen
(Music Server, MusicServer4Home, eigene Vorlage, Alexa-NG, Chromecast 4 Lox NG); nicht am Gerät und nicht an
einem echten Lautsprecher.

* **Einstellungen der Sprachausgabe** kommen jetzt aus dem gemeinsamen Baustein der Plugins dieses Hauses.
  Neu wählbar ist die Ausgabeart „aus“; ab Werk bleibt es beim Loxone Music Server (mit leerer IP spricht er
  nicht). Alexa-NG hat jetzt ein eigenes Feld für die Lautstärke (leer = Ansagelautstärke von Alexa-NG).
* **Adresse und Vorlage müssen im Heimnetz liegen** (private IPv4-Bereiche, Namen ohne Punkt oder mit
  `.local`, `.lan`, `.home`, `.fritz.box`, `.intern` …). Eine Adresse im Internet wird beim Speichern
  beanstandet, beim Zurückspielen abgewiesen und vor jedem Senden noch einmal geprüft.
* Sprache genau zwei Buchstaben (bisher bis zu acht), Zonen als Zahlen mit Komma (je wahlweise
  `~Lautstärke` 1 bis 100), Lautstärken 1 bis 100 oder leer. Bei einer Beanstandung wird nichts gespeichert,
  die Eingaben bleiben im Formular stehen.
* Die Testansagen im Reiter Test (aktueller Preis, Preise morgen) melden Ergebnis, Zeichenzahl und
  HTTP-Code – den Ansagetext zeigen sie nicht mehr an. Ein Neuladen der Seite spricht nicht noch einmal.
* Die Selbstprüfung nennt in der Zeile „Sprachausgabe“ auch das Ergebnis der letzten Ansage. Ins Protokoll
  kommt je Ansage eine Zeile mit Art, Ergebnis, Zeichenzahl und HTTP-Code – nie der Text, nie ein Sprechtoken.
* Baustein-Liste: die Spalte „Eingänge verbinden mit“ in der Form `I1 = #N, I2 = #M` (für das
  Leitungswerkzeug).
* Gemeinsame Dateien: Fahrplaner `planer.php` 1.1.9 (ein direkter Aufruf über den Webserver bekommt 403),
  Sprachmodul 1.1.1.

**In Loxone:** nichts zu tun. Die Antwort auf `?aktion=say` bleibt `SAY;OK=…;GESPERRT=…;TEXTLAENGE=…`.

## Was 1.1.21 behebt

Gemeinsame Sprachausgabe, Ansagetext nicht mehr im Protokoll (Entscheidung 40, Stufe 1).
Gemessen an Attrappen für Alexa-NG,
Chromecast 4 Lox NG, Music Server, MusicServer4Home und eine eigene Vorlage, unter PHP 7.4 und 8.5, je ohne und
mit php-curl. Nicht am Gerät, nicht an echten Lautsprechern.

* **Der Ansagetext steht nicht mehr im Protokoll.** Bisher stand er dort bei Alexa-NG, beim Music Server und bei
  einer eigenen Vorlage im Wortlaut. Jetzt steht nur seine Länge, etwa „Ansage gesendet: 89 Zeichen -> OK“.
* **Die Antwort auf `?aktion=say` nennt nur noch die Länge des Texts.** Statt `SAY;OK=1;GESPERRT=0;TEXT=<Ansage>`
  kommt `SAY;OK=1;GESPERRT=0;TEXTLAENGE=89`. `OK=` und `GESPERRT=` bleiben, wie sie waren.
* **Beim Original-Audioserver bleibt `TEXT=`.** Dort gibt Loxone den Text selbst über den Textgenerator aus und
  braucht ihn deshalb in der Antwort.
* **Alexa-NG wird über den Webport dieses LoxBerry gerufen.** Bisher ging die Ansage fest an Port 80. Auf einem
  LoxBerry mit anderem Webport kam deshalb keine Alexa-Ansage an; jetzt kommt sie an.
* Music Server und eigene Vorlage: Eine Weiterleitung (HTTP 3xx) gilt nicht mehr als „gesendet“. Gesendet ist
  eine Ansage nur noch bei HTTP 2xx.
* Ansagen an Alexa-NG und an den Music Server gehen nicht mehr über einen Proxy aus der Umgebung. Für
  Chromecast 4 Lox NG galt das schon.
* Neue Datei `webfrontend/html/sprachausgabe.php`: die gemeinsame Sprachausgabe des Hauses (Fassung 1.0.2), in
  allen Linien mit Sprachausgabe byte-gleich.
* **Unverändert:** Einstellungen, Feldnamen, gespeicherte Werte und die Sicherungsdatei. Sicherungen aus 1.1.17
  (ohne Alexa-NG) und 1.1.18 (ohne Google-Lautsprecher) lassen sich weiter zurückspielen; die hinterlegten
  Sprechtoken bleiben dabei stehen.

**In Loxone:** Wer aus der Antwort den Text `TEXT=` gelesen hat, liest jetzt `TEXTLAENGE=` (außer beim Original-Audioserver).

## Was 1.1.20 behebt

Rang und Fahrplaner nur mit 12 Preisstunden, Baustein-Liste nach A4 (Planer-30, Entscheidung 30).
Gemessen am Fahrplaner-Selbsttest (195 Fälle) und mit Proben abends/morgens unter PHP 7.4 und 8.5; nicht am Gerät.

* **Rang nur mit 12 künftigen Preisstunden (Entscheidung 30):** `rank`, `rankd` und `rank_h` sind −1 („nicht bekannt“), solange weniger als 12 künftige Preisstunden bekannt sind. Das betrifft vor allem den Abend, bevor die Preise für morgen da sind. Bisher galt dann die teure Abendviertelstunde als „Rang 1“. Die Kachel „Rang“ und das Protokoll nennen den Grund.
* **Schaltregeln:** „günstigste Stunden“, „Fenster“ und „günstigste Viertelstunden“ stehen dann auf 0, mit dem Grund „zu wenige künftige Preisstunden“ (Fahrplaner 1.1.8). „Schwelle“ und „Tagesmittel“ rechnen weiter.
* **Baustein-Liste (Schritt 6), bitte in Loxone nachziehen:** Neu ist #16 „Rang bekannt“ (Rang ≥ 1). Das UND „Laden“ (#18) hängt jetzt an #17 und #16 statt an ok, weil −1 die Abfrage „Rang ≤ N“ ebenfalls erfüllt. Die Meldung läuft über zwei ODER-Bausteine (#20, #21), weil ein ODER höchstens zwei Eingänge hat. Ab #16 verschieben sich die Nummern.
* **PV-Prognose:** Eine Antwort mit unendlich großen oder negativen Werten wird ganz verworfen und gemeldet. Das Verbrauchsprofil darf weiterhin negative Werte enthalten.

## Was 1.1.19 behebt

Ansage-3: Ausgabe über Google-Lautsprecher. Gemessen an einer Attrappe und am echten Endpunkt aus Chromecast 4 Lox NG 1.3.15 (Dienst-Attrappe) unter PHP 7.4 und 8.5; die Ausgabe über Alexa NG und alle übrigen Ausgabearten messen vorher = nachher gleich. Nicht am Gerät, nicht an echten Lautsprechern.

* **Neue Ausgabeart „Google-Lautsprecher (Chromecast 4 Lox NG)“** für Ansagen über Chromecast-/Nest-Lautsprecher, ab Werk nicht gewählt. Voraussetzung ist das Plugin [Chromecast 4 Lox NG](https://github.com/timanders22/LoxBerry-Plugin-Chromecast4lox) ab 1.3.15 mit eingeschalteter „Sprachausgabe für andere Plugins“.
* Eigenes **Sprechtoken** (getrennt vom Alexa-NG-Token), wahlweise Gerät (leer = Standardgerät) und Lautstärke (leer = Ansagelautstärke des Chromecast-Plugins). Das Token wird wie ein Kennwort behandelt: nie in einer Adresse, nie im Protokoll, nicht in „Einstellungen sichern“; beim Zurückspielen bleibt das hinterlegte.
* Als gesendet gilt nur HTTP 200 mit `SPRECHEN;OK=1`. Bei einem Ausfall (Plugin fehlt oder zu alt, Sprachausgabe dort aus, Dienst aus, kein Lautsprecher verbunden, falsches Token) entfällt die Ansage – kein Wiederholen, kein Wechsel auf einen anderen Lautsprecher. Testansage und Protokoll nennen Code und Grund; der Knopf „Selbsttest“ im Reiter Test prüft das Token, ohne zu sprechen.
* Bei dieser Ausgabeart steht der Ansagetext nicht im Protokoll, nur seine Länge.

## Was 1.1.18 behebt

Verbesserungen aus dem Durchgang (Verbesserungsliste
`Pruefung-Durchgang-2026-09-29/VERBESSERUNGEN_OFFEN.md`, Entscheidungen 16 und 19).
Gemessen an Attrappen unter PHP 7.4 und 8.5; nicht am Gerät.

* **Neue Ausgabeart „Alexa-NG“** für Ansagen über Amazon-Echo-Geräte, ab Werk
  nicht gewählt. Voraussetzung ist das Plugin
  [Alexa-NG](https://github.com/timanders22/LoxBerry-Plugin-Alexa-NG). Das
  Sprechtoken wird wie ein Kennwort behandelt: nie in einer Adresse, nie im
  Protokoll, nicht in „Einstellungen sichern“.
* **Nach einer Beanstandung wird nichts gespeichert,** auch nicht bei fehlenden
  Feldnamen oder fehlendem Pfad einer Quelle und bei einem abgewiesenen
  MQTT-Präfix. Was bisher still zurechtgebogen wurde (Kundennummer, E-Mail,
  doppelte Leerzeichen, Jahresverbrauch, TTS-Adresse), wird beanstandet.
* Das Zurückspielen einer Sicherung prüft die Innereien (Regeln, Monate,
  Benachrichtigung, Ansage) wie das Formular.
* „Einstellungen sichern“ nimmt nur bekannte Einstellungen mit.

## Was 1.1.17 behebt

Verbesserungen aus dem Durchgang vom 30.09.2026 (Verbesserungsliste
`Pruefung-Durchgang-2026-09-29/VERBESSERUNGEN_OFFEN.md`). Gemessen an einer
Kraken-Attrappe unter PHP 7.4, 8.3 und 8.5; nicht am Gerät.

* **Reiter Test zeigt die letzte Antwort von Kraken, gekürzt:** Anzahl der
  Einträge, Schrittweite (15 oder 60 min), Zeitzone, die ersten und letzten drei
  Preise. So ist sichtbar, ob der Tarif in Viertelstunden oder Stunden kommt.
  Gemerkt wird nur beim Abruf, der ohnehin läuft (Datei mit 0600); Kennwort,
  Token und E-Mail nie, die Kundennummer nur maskiert.
* **Nach einer Beanstandung stehen die eingetippten Werte wieder im Formular**
  (Einstellungen, Zugang, MQTT); die beanstandeten Felder sind rot umrandet. Das
  Passwort kommt nie zurück, die Haken „Neues Token erzeugen“ und
  „Zugangsdaten löschen“ stehen wieder aus. Gespeichert bleibt der bisherige Stand.
* **„Einstellungen sichern“ warnt gelb**, wenn das Zurückspielen genau dieser
  Datei abgewiesen würde; die Datei trägt dann `_warnung` mit den Namen und wird
  trotzdem geliefert.

## Was 1.1.16 behebt

Durchgang vom 30.09.2026 mit vier Prüfern (Code, Oberfläche, Installer, MQTT).
Gemessen an Attrappen für Kraken, Energy-Charts, Broker und Gateway unter PHP
7.4, 8.3 und 8.5; nicht am Gerät. Befunde mit Datei:Zeile:
`Pruefung-Durchgang-2026-09-29/Octopus_BEFUNDE_UND_VERBESSERUNGEN.md`.

**Bitte die Loxone-Vorlagen neu importieren** (neue Grenzen, neue Themen
`cur_fehlt` und `pr_ersatz`).

**Preise**

* **Fehlende Preise erscheinen nie mehr als 0.** Bis zur Veröffentlichung der
  Preise für morgen gingen alle 24 Stunden von morgen mit `0.000` hinaus, und
  der Optimierer hielt sie für die günstigsten. Jetzt stehen die Werte für
  morgen auf `-1`; in `PR` und bei einer fehlenden Viertelstunde steht der
  Tageshöchstpreis, gekennzeichnet mit `pr_ersatz` bzw. `cur_fehlt`.
* Stundeneinträge werden richtig in Viertelstunden zerlegt; `rank` und `rankd`
  liegen immer zwischen 1 und der Zahl der Einträge.
* Fällt der Abruf ganz aus, gehen über MQTT nur `ok=0`, `alter`, das
  Lebenszeichen und `regelN_aktiv=0` hinaus, keine Preise. `ok` geht bei jedem
  Lauf hinaus, nicht nur bei einer Änderung.
* Rang- und Schwellregeln der Baustein-Liste sind per UND mit `ok` verknüpft;
  Hilfe und Liste nennen `-1`.

**Anmeldung und Abruf**

* Die Oberfläche fragt Octopus und Energy-Charts nicht mehr selbst; jeder
  Seitenaufruf meldete sich bisher mit dem hinterlegten Kennwort an.
* Nach einer abgelehnten Anmeldung wartet der Abruf 30 Minuten.

**MQTT**

* Deinstallation und Präfixwechsel räumen die zurückbehaltenen Themen direkt am
  Broker ab, unter jedem je benutzten Präfix. Bisher blieben sie bei Verlusten
  am UDP-Eingang stehen.
* Vorlagentitel wie die Namen im Gateway (`haus/strom` → `haus_strom_cur`);
  `alter` bis 9999, `fenster_in` und `regelN_in` bis 2880.

**Oberfläche**

* Jedes Absenden endet mit einer Umleitung; F5 wiederholt nichts mehr.
* Unbrauchbare Eingaben werden abgewiesen, dann wird nichts gespeichert.
* Eine Sicherung ohne Token behält das laufende; ein fehlendes Token heilt aus
  der Zweitschrift, ein neues entsteht nur mit Protokollzeile und Hinweis.
* Reiter Test: „nicht geprüft“ statt eines falschen Kreuzes, Pflichtzeile
  Formularmerkmal; Reiter Logdateien mit Hinweis auf die Ramdisk.

**Installation und Betrieb**

* Eine Neuinstallation spielt keine alte Zweitschrift mehr ein (neu:
  `preinstall.sh`); während eines Updates ruht der Takt; `preise.json`
  übersteht das Update.
* Konfiguration und Zugangsdaten werden mit Längenprüfung geschrieben; eine
  volle Karte zerstört sie nicht mehr.
* Fehler des Minutentakts stehen in `cron.err`.
* PHP 8.5: keine Verfallsmeldung mehr (`curl_close`, Kopfzeilen).

## Was 1.1.15 behebt

Die Rückfrage beim Broker, ob früher zurückbehaltene Werte (`ok`, `morgen_ok`,
Monatswerte) noch dastehen, liest jetzt die Antwort auf das Abonnement (SUBACK).
Lehnt der Broker das Lesen ab (Rückgabe 0x80, etwa durch eine Zugriffsregel) oder
antwortet er nicht zu jedem Thema, gilt er als „nicht zu fragen“: kein Merker „vom
Broker bestätigt“, die Altwerte werden weiter unmittelbar vor dem gültigen Wert
gelöscht, und die Deinstallation leert, statt „nichts zu leeren“ zu melden. Bis
1.1.14 galt eine Ablehnung als „nichts belegt“ (gemessen in WSL,
`Pruefung-Spotpreis-Octopus-1.1.15`, Fälle S3, S4, S7, S9, S11).

## Was 1.1.14 behebt

Fehlt bei einem Update die Zweitschrift `octopus.backup.json`, trägt aber die
Update-Sicherung gespeicherte Einstellungen, zeigt `postinstall.sh` nicht mehr die
Erstanleitung, sondern kündigt an, dass `postupgrade.sh` die Einstellungen gleich
zurückholt; das Ergebnis meldet dann `postupgrade.sh`. Bis 1.1.13 widersprach sich
das Protokoll in diesem Fall (gemessen in WSL,
`Pruefung-Spotpreis-Octopus-1.1.14/postinstall_hinweis.md`, Fall d).

## Was 1.1.13 behebt

Die Anleitung am Ende der Installation („Naechster Schritt: … Zugangsdaten
hinterlegen … einmal speichern“) erscheint nur noch, wenn `octopus.json` nach dem
Zurückspielen kein Aktionstoken trägt – also bei der Erstinstallation oder wenn die
Rückholung gescheitert ist; nach einem gelungenen Update steht stattdessen
`<OK> Aktualisierung abgeschlossen, Einstellungen uebernommen.` (gemessen in WSL,
`Pruefung-Spotpreis-Octopus-1.1.13/postinstall_hinweis.md`). Eine Sicherung
ohne Einstellungen (`{}`) wird weder in `postinstall.sh` noch in `postupgrade.sh`
mehr kopiert und als zurückgespielt gemeldet („… ohne Einstellungen - nichts
zurueckgespielt“); `postupgrade.sh` meldet je Datei, was wirklich zurückkam, und
schließt nach dem Inhalt: `Aktualisierung abgeschlossen, Einstellungen uebernommen`
nur mit Aktionstoken, sonst eine Warnung samt Anleitung. Bis 1.1.12 stand dort
unbedingt „Konfiguration, Zugangsdaten und Historie wurden uebernommen“.

## Was 1.1.12 behebt

Gemessen am 24.09.2026 auf dem Prüfstand (WSL, PHP 8.3; Syntax gegen PHP 7.4
und 8.4), **nicht am Gerät und nicht an einem echten Broker**. Jeder Punkt war
vor der Änderung rot und ist danach grün; jede Änderung wurde einzeln
zurückgebaut und macht dann ihre Prüfzeile wieder rot.

### Was allein durch die Uhr falsch wird, geht nicht mehr zurückbehalten hinaus

Bis 1.1.11 gingen `ok`, `morgen_ok`, `dyn_monat`, `diff_monat`, `euro_monat`
und `shift_jahr` zurückbehalten (retained) hinaus. Alle sechs werden ohne
neue Nachricht falsch: `morgen_ok` um Mitternacht, die Werte des jüngsten
Monats zum Monatswechsel, `shift_jahr` (Fenster der letzten sieben Tage) mit
jedem Tag. `ok` („gültige Preise liegen vor") ist eine Aussage des Plugins
über sich selbst: stirbt der Cron, stünde die 1 für immer im Broker, und nach
jedem Neustart von Broker oder Gateway läse Loxone „in Ordnung". Alle sechs
gehen jetzt flüchtig. Zurückbehalten bleiben nur die Einstellungen `demo`,
`audio`, `push`, `plan_budget`, `plan_budget2` und `fix` — sie bleiben wahr,
bis der Anwender sie ändert, und gehen dann als Änderung neu hinaus.

Die Altwerte räumt das Plugin einmal ab. Es fragt den Broker (Anmeldung mit
`Brokeruser`/`Brokerpass` aus der `general.json`), schickt je belegtem Thema
die leere Nutzlast **unmittelbar vor** dem gültigen Wert und sendet in diesem
Lauf den vollen Satz. Erst wenn der Broker „nichts mehr da" bestätigt, legt es
den Merker `data/plugins/<ordner>/.mqtt_altlast_geraeumt` ab; er trägt Präfix
und Themenliste, ein anderer Inhalt gilt nicht. Ist der Broker nicht zu
fragen, wird vor jedem ohnehin gesendeten Wert gelöscht, und der Merker
entsteht nicht — der UDP-Eingang des Gateways verwirft unter Last Datagramme,
ein bloßes Senden ist kein Beleg.

**Preis:** nach einem Neustart von Broker oder Gateway fehlen die sechs Werte,
bis der nächste volle Satz hinausgeht (halbstündlich).

### Die Deinstallation räumt den Broker ab

`uninstall` ruft `bin/oc_cron.php --mqtt-leeren` (als `loxberry`): alle zwölf
Themen, die diese Linie je zurückbehalten gesendet hat, werden mit leerer
Nutzlast gelöscht und beim Broker nachgelesen, höchstens drei Runden. Steht
nichts da, geht nichts hinaus. Gelöscht wird direkt am Broker über dieselbe
TCP-Verbindung, mit der das Plugin nachliest; der
UDP-Eingang des Gateways ist nur noch der Rückfall, wenn der Broker nicht zu
fragen ist (bis 1.1.15 ging die Löschung nur dorthin, und unter Last blieben
Themen stehen — am Gerät am 30.09.2026 5 von 6). Abgeräumt wird unter dem
eingestellten Präfix **und** unter jedem früher eingestellten: die Oberfläche
merkt sich jeden Präfixwechsel und räumt das alte Präfix dabei gleich ab.
Nachsehen mit `mosquitto_sub -t '<präfix>/#' --retained-only`.

### Ein ausgepacktes Archiv benutzt nicht mehr die Anlage

Aus einem Archiv unterhalb der LoxBerry-Wurzel — oder mit `LBHOMEDIR` allein,
wie es am LoxBerry immer gesetzt ist — arbeitete `bin/oc_cron.php` bisher mit
Konfiguration, Daten und Protokoll der Anlage. Jetzt gelten deren Pfade nur,
wenn die Bibliothek dort wirklich installiert liegt oder `LBHOMEDIR` **und**
`LBPPLUGINDIR` ausdrücklich gesetzt sind; sonst steigt der Cron mit einer
Meldung aus, bevor er etwas liest oder schreibt. `LBPPLUGINDIR` hat beim
Ordnernamen Vorrang.

### Keine Pfade mehr ab der Laufwerkswurzel, kein fester Rückfall

* Die Wurzel wird nur noch an `config/plugins`, `data/plugins` **und**
  `config/system/general.json` erkannt; der fest verdrahtete Rückfall auf das
  Heimatverzeichnis des Benutzers `loxberry` ist entfernt (`oc_lib.php`,
  `bin/oc_cron.php`).
* Ohne Wurzel suchte das Plugin Sprachdateien, `loxberry_log.php` und die
  Plugin-Datenbank ab der Laufwerkswurzel, die Oberfläche ihre Bibliothek und
  die Reiterprüfung ebenso, und `bin/oc_cron.php` lud eine Bibliothek ab `/`
  — auch neben einer heilen eigenen (der Installer-Platzhalter blieb im
  Archiv ein relativer Pfad). Jetzt entscheidet der eigene Ablageort.
* `postinstall.sh`, `preupgrade.sh`, `postupgrade.sh` und `uninstall` rechneten
  ohne fünftes Argument drei Ebenen hoch bzw. nahmen einen Baum ohne
  `general.json` als Wurzel; ganz ohne Wurzel löschte `uninstall` ab der
  Laufwerkswurzel und meldete `<OK>`. Jetzt suchen sie mit `general.json` und
  warnen ohne Wurzel, statt etwas zu vollziehen.

### Nebenher

* Eine beschädigte `octopus.json`, die beiseitegelegt wird
  (`octopus.json.kaputt.<zeit>`), trägt jetzt die Rechte 0600 — bisher behielt
  sie die der beschädigten Datei.
* Geprüft, kein Fehler: diese Linie hat keinen Dauerdienst, also keine
  Prozessanzeige und kein `kill`; mit ausgeschaltetem MQTT erscheint keine
  Warnung „Undefined array key" (gemessen); eine aus der Zweitschrift geheilte
  Konfiguration trägt 0600 (gemessen).

### Nicht gemessen

Am Gerät nichts; die Rückfrage nicht gegen einen echten Mosquitto, die
Deinstallation nicht mit `su loxberry`.

---

## Was 1.1.11 behebt

Gemessen am 17.09.2026 gegen die Hausregeln vom selben Tag, am Gerät
(installiert 1.1.10, ohne Octopus-Vertrag) und auf dem Prüfstand. Jeder
Punkt ist zweimal gemessen: an 1.1.11 vor der Änderung rot, danach grün,
unter PHP 7.4 und 8.4.

### Eine beschädigte Konfiguration wurde still zur Werkseinstellung

Die Selbstheilung kannte nur eine **leere** `octopus.json`. War die Datei da,
ihr JSON aber beschädigt (abgebrochenes Schreiben, volles Dateisystem), galten
still die Vorgaben — mit **leerem Aktionstoken**, obwohl daneben eine heile
Zweitschrift lag. Kein Wort im Protokoll. Das nächste Speichern hätte die
Werkseinstellung über die Sicherung geschrieben und ein neues Token erzeugt;
jede Adresse im Miniserver wäre ungültig geworden.

Jetzt wird die beschädigte Datei als `octopus.json.kaputt.<Zeitstempel>`
beiseitegelegt, die Zweitschrift zurückgeholt, und beides steht im
Protokoll. Der Reiter *Test* hat eine neue Zeile „Konfigurationsdatei heil“:
sie nennt den Zustand, wie er **vor** der Selbstheilung war (heil, noch keine
Datei, aus der Zweitschrift geholt, beschädigt) und dazu fehlende und fremde
Schlüssel. Fremde Schlüssel bleiben stehen.

### Ohne Preise antwortete der Endpunkt mit 200 und lauter Nullen

Am Gerät, ohne Vertrag: `?aktion=status` lieferte **HTTP 200** mit
`OCTOPUS;OK=0;CUR=0.000;…`. In Loxone sieht das aus wie gültige Werte, und
eine Null ist ein Preis. Jetzt antwortet der Endpunkt mit **HTTP 503** und
nennt den Grund:

```
OCTOPUS;OK=0;GRUND=FEHLER_KEIN_KONTO;STATUS_TS=…;STATUS_ZAEHLER=…
```

Loxone behält dann die letzten Werte und schaltet den Onlinestatus des
virtuellen Eingangs ab — der Ausfall ist sichtbar. `?aktion=json` antwortet
ebenso mit 503, `?aktion=debug` bleibt bei 200. Liegen Preise vor, ändert
sich nichts. Die Endpunktprobe im Reiter *Test* kennt die neue Antwort.

### MQTT schickte bei jeder Änderung alle Themen

Eine einzige Änderung — gemessen: Sprachansage eingeschaltet — schickte den
vollen Satz von **90 Themen**. Schlimmer: in der Signatur stand `alter` (Alter
der Preisdaten in Minuten). Jedes Mal, wenn der Zustand neu gerechnet wurde,
etwa alle vier Minuten, gingen deshalb wieder alle 90 hinaus.

Jetzt gehen nur die Themen hinaus, deren Wert sich geändert hat; der volle
Satz halbstündlich und über den Knopf im Reiter *Test*. `status/…` und
`alter` gehen bei jedem Lauf mit, zählen aber nicht als Änderung. Gemessen:
ein Lauf ohne Änderung schickt **4** statt 90 Nachrichten, eine Änderung **5**.
Der Merker heißt `mqtt_letzte.json`; `mqtt_sig.txt` wird beim ersten Lauf
entfernt.

### Die Loxone-Vorlage trug Sätze als Kachelnamen

Der Kommentar eines Befehls wird in Loxone Config zum Anzeigenamen. Bisher
standen dort die Erklärtexte der Oberfläche — bis zu 95 Zeichen. Jetzt kurze
Namen mit Vorsatz `Octopus:` (höchstens 39 Zeichen; bei Schaltregeln die
ersten 12 Zeichen des Regelnamens). **Titel und Suchtexte sind byteweise
unverändert** — ein erneuter Import legt keine neuen Bausteine an, schon
importierte behalten ihren Namen. Geprüft gegen die Anzeigenamen der Anlage:
keine Überschneidung.

### Nebenher

* Die Einzelrechnung der Schaltregeln von 0.9.1 (`oc_regel_werte()` samt zwei
  Helfern, 124 Zeilen) war seit dem Fahrplaner nirgends mehr aufgerufen; der
  Kommentar, der Reiter *Test* stelle sie zum Vergleich daneben, stimmte
  nicht. Entfernt.
* `.sm-pre` stand im Vorlagenblock mit einem Zusatz; die Vorlagenzeile ist
  wieder wortgetreu, der Zusatz steht im eigenen Block.

### Nicht gemessen

Wie ein Miniserver mit HTTP-Abfrage auf die 503-Antwort reagiert, und die
Selbstheilung am Gerät — beides nur am Prüfstand.

---

## Was 1.1.10 behebt

### Die Konfiguration trug das Aktionstoken mit Rechten 0640

Der Hausstandard verlangt seit dem 13.09.2026 für eine Konfiguration, in der
das Aktionstoken steht, Rechte **0600** — wer es lesen kann, kann den
Endpunkt abfragen und, weil das Formularmerkmal daraus abgeleitet wird, jedes
Formular der Oberfläche absenden. Am Gerät gemessen: `octopus.json` **0640**,
Zweitschrift `octopus.backup.json` ebenfalls 0640, und das Token war gesetzt.

Die Schwesterlinie *Spotpreis aWATTar* machte es von Anfang an richtig; diese
Linie war die Abweichung. Vier Stellen sind nachgezogen — der Hausstandard
nennt ausdrücklich, dass es mehr als eine ist:

| Stelle | vorher | jetzt |
|---|---|---|
| `oc_lib.php`, Konfiguration | 0640 | **0600** |
| `oc_lib.php`, Zweitschrift | 0640 | **0600** |
| `postinstall.sh` | 640 | **600** |
| `postupgrade.sh` | 640 | **600** |

Dazu zwei Änderungen an der Reihenfolge, beide mit derselben Ursache:

* **Rechte vor Inhalt.** Bisher schrieb `file_put_contents` erst die Datei
  und setzte danach die Rechte — für die Dauer des Schreibens stand das Token
  mit den Vorgaben der `umask` da. Jetzt wird die Nebendatei leer angelegt,
  geschützt und dann gefüllt; sie trägt die Prozessnummer, damit zwei
  gleichzeitige Schreiber einander nicht zerlegen.
* **Rechte nach der Wiederherstellung.** In `postinstall.sh` stand der
  `chmod` *vor* dem `cp -p` aus der Sicherung — und `cp -p` bringt die Rechte
  der alten Datei mit. Der Schutz wurde also gleich wieder aufgehoben. Jetzt
  steht er dahinter und erfasst auch die Zweitschrift.

Gemessen, beidseitig geeicht: aus einer bewusst offenen 0666-Ausgangslage
schreibt die Vorfassung **0640/0640**, diese Fassung **0600/0600**, ohne
liegengebliebene Nebendateien. Die Blöcke in den Hakenskripten am Gerät
geprüft: 666/664 → **600/600**; ohne den Block bleibt es bei 666, und eine
fehlende Zweitschrift bricht den Installer nicht (`rc=0`).

---

## Was 1.1.9 behebt

Zwei Befunde aus der Durchsicht am **13.09.2026**, beide am laufenden
LoxBerry gemessen, nicht am Schreibtisch. Beide treffen auch die
Schwesterlinie *Spotpreis aWATTar* und sind dort mit 1.2.24 gleichlautend
behoben.

### Rang und Preisniveau logen, wenn keine Preise vorlagen

Ohne gültige Preise — kein Vertrag hinterlegt, Abruf gescheitert, Börse
nicht erreichbar — gingen trotzdem hinaus:

```
octopus/ok 0        octopus/rank 1      octopus/rank_h 1     octopus/level 2
```

`RANK = 1` heißt laut Themenliste *„günstigste"*. Eine Loxone-Regel
„schalten, wenn Rang ≤ 3" schaltet damit, ohne dass ein einziger Preis
vorliegt. Gemessen am Gerät am 13.09.2026: `ok=0`, `n=0`,
`fehler=FEHLER_KEIN_KONTO` — und `rank=1`.

Der Grund stand drei Zeilen auseinander in derselben Aufzählung:
`rankd` hatte für genau diesen Fall schon einen Ersatzwert, `rank` und
`rank_h` nicht. **Alle vier tragen jetzt −1 für „nicht bekannt"** — die
Schreibweise, die dieses Plugin bei `fenster_start`, `fenster_in`,
`co2_minh` und `plan_soc` ohnehin führt. Die Vorlage für Loxone Config
setzt dafür `MinVal="-1"`; ohne das stünde in der Visualisierung eine 0,
und 0 wäre bei einem Rang eine Aussage statt einer Lücke.

**Wer eine Regel auf `rank` oder `level` gebaut hat, prüft sie:** bisher
kam dort im Störfall eine 1 bzw. eine 2, jetzt kommt −1. Die 99, die
`rankd` bislang im Störfall trug, war nirgends beschrieben und ist
entfallen.

### Nichts ging zurückbehalten (retained) hinaus

Am Gerät gemessen: unter `octopus/#` lagen **0** zurückbehaltene Themen,
während andere Linien am selben Broker 19 bis 59 führten. Nach einem
Neustart des Miniservers oder des Gateways standen die virtuellen Eingänge
also leer, bis sich der jeweilige Wert das nächste Mal *änderte* — und die
Sendebremse hält gleiche Werte zurück. Bei einer Einstellung wie
`plan_budget` kann das beliebig lange dauern.

Der UDP-Weg zum MQTT-Gateway kann das seit jeher: `retain <thema> <wert>`
statt `publish <thema> <wert>`. Am laufenden Gateway nachgemessen — 30
Datagramme je Befehlswort, danach `--retained-only`: genau das mit `retain`
lag im Broker, das mit `publish` nicht.

**12 der 162 Themen gehen jetzt zurückbehalten hinaus**, nach dem
Hausstandard vom 03.09.2026 (Zustände retained, Messwerte mit Zeitbezug
nicht, das Lebenszeichen nie):

| zurückbehalten | warum |
|---|---|
| `ok`, `demo`, `morgen_ok` | Zustand der Datenlage |
| `audio`, `push` | Freigaben aus der Konfiguration |
| `plan_budget`, `plan_budget2` | Einstellungen des Fahrplaners |
| `fix`, `dyn_monat`, `diff_monat`, `euro_monat`, `shift_jahr` | Kostenvergleich, entsteht einmal im Monat |

Ausdrücklich **nicht**: das Lebenszeichen (`status/ok`, `status/ts`,
`status/zaehler`) — zurückbehalten stünde dort für immer „läuft"; die
Schaltsignale `regelN_*` — ein stehengebliebenes 1 ließe einen Verbraucher
eingeschaltet, und nach einem Neustart ist 0 die sichere Richtung; alle
Preise, Ränge, Fenster, CO₂-Werte und Stundenprofile — Messwerte mit
Zeitbezug. Eine **leere Nutzlast** geht immer flüchtig hinaus, denn sie
löscht ein zurückbehaltenes Thema.

Der Reiter *MQTT* nennt je Thema, ob es zurückbehalten wird; die Spalte
kommt aus derselben Tabelle, die auch sendet. Der Reiter *Test* hält beide
gegeneinander und wird rot, wenn die Tabelle ein Thema nennt, das es nicht
gibt.

### Nebenher

Alle Textdateien dieser Linie führen jetzt **LF** (Hausregel seit
13.09.2026); die Symbole sind byteweise unverändert.

---

## Fassung 1.1.7 — der Fahrplaner liegt jetzt in drei Linien

An der Rechnung ändert sich **nichts**. `plan_selbsttest()` rechnet dieselben
170 Fälle nach wie vorher.

`webfrontend/html/planer.php` steckt seit dem 04.09.2026 auch in
**Spotpreis Tibber**. Der Dateikopf nannte zwei Linien und ist berichtigt; die
Fassung der Datei steht auf **1.1.7**.

Die Prüfung, die sie mit ihren Schwestern vergleicht, kam in 1.1.6 mit einer
festen Namensliste (`spotpreisawattar`, `spotpreisoctopus`) — und die traf
nicht: installiert wird nach `FOLDER`, und das heißt `spotpreis` und
`octopus`. Sie meldete deshalb auf jeder Anlage zweimal „fehlt" und verglich
nie etwas. Seit 1.1.7 **sucht** sie die Schwestern, statt sie aufzuzählen: jeder
Ordner unter `webfrontend/html/plugins/` mit einer `planer.php` zählt. Damit
findet sie auch eine vierte Linie und eine Zweitinstallation.

Dazu zwei Dinge, die vorher fehlten:

- **Die Regel „diese Datei ist in allen Linien byteweise gleich" hat jetzt ein
  Werkzeug.** Der Reiter *Test* vergleicht die Prüfsumme mit den
  Schwesterlinien, soweit sie auf demselben LoxBerry installiert sind — drei
  Ausgänge: gleich, verschieden, nicht installiert. „Nicht installiert" ist
  ausdrücklich kein Haken; über eine leere Menge wird nicht geurteilt.
- **Der Selbsttest hing an der Zeitzone des Geräts.** Sieben seiner Fälle
  prüfen die Zeitumstellung und stehen als feste Zeitpunkte da. Gemessen unter
  PHP 8.4.21, derselbe Quelltext: mit `date.timezone=UTC` sieben Fehlschläge
  von 170, mit `Europe/Berlin` null. Er setzt die Zone jetzt selbst, stellt sie
  danach zurück und nennt in der Kopfzeile beide — die des Geräts und die, in
  der gerechnet wurde. Steht Ihr LoxBerry nicht auf einer Zone mit Sommerzeit,
  sagt der Reiter *Test* das dazu: die Rechnung stimmt, Ihre **Fristen**
  verschieben sich an den Umstellungstagen aber gegenüber der Uhr an der Wand.

## Was 1.1.6 behebt

**Wieder nur eine Datei — und wieder dieselbe.**

`webfrontend/html/planer.php` ist in diesem Plugin und in *Spotpreis aWATTar*
byteweise dieselbe Datei. Sie steht jetzt auf **1.1.3**. Gemessen wurde in der
aWATTar-Linie; hier steht, was die fünf Befunde für **Viertelstundenpreise**
bedeuten — und zwei davon treffen diese Linie härter.

| Befund | Wirkung hier |
|---|---|
| **Runden fassungsabhängig** | Die Schaltschwelle der Regelart „mittel" ergab unter PHP 7.4.33 den Wert 4,293 und unter 8.4.24 den Wert 4,292 ct. LoxBerry fährt heute 7.4, mit Debian 13 kommt 8.x — der Wechsel hätte die Schwelle von selbst verstellt. `plan_runde()` bildet die 7.4-Antwort nach, die Zahl aber fest verdrahtet statt aus der ini-Einstellung. Geeicht über 72 042 Werte. |
| **Frist an den Umstellungstagen** | Die doppelte Stunde am 25.10. wurde fassungsabhängig aufgelöst: 7.4 nahm 02:00 CET, 8.4 nahm 02:00 CEST. Eine Stunde Unterschied bei der Frist, allein durch den Interpreter. |
| **Taktschutz riss Lücken auf** | **Trifft hier härter.** Bei Stundenpreisen ist eine Mindestpause unter 60 Minuten ohnehin selten; bei Viertelstunden ist sie der Normalfall. Ein Streifzug über 3815 Fälle — mit Viertelstundenscheiben gerechnet — fand **171 Ergebnisse**, die die Mindestpause nicht einhielten. Jetzt wird nach dem Verlängern ein zweites Mal zugemacht. |
| **Gleichstand beim Fenster** | **Trifft hier härter.** Bei Viertelstunden gibt es viermal so viele Fenster, und rechnerisch gleich teure Fenster sind in Gleitkomma fast nie identisch — der Planer nahm das **spätere**. Gemessen an 0,1/0,2/0,1/0,2 gegen viermal 0,15: beide Mittel 0,15, verglichen wurden 0.15000000000000002 gegen 0.14999999999999999. |
| **Kennzahlen nach dem Negativpreis** | Eine Regel zu 4 kW, die allein wegen des Negativpreises lief, meldete `kwh=0` und „es fehlen noch zwei Scheiben" statt `kwh=4,0` und einer. |

Dazu zwei Prüffälle **für eine alte Korrektur**: dass die Hysterese sich an
die Kandidatenliste hält, stand seit 1.1.1 im Quelltext begründet, war aber
von keinem Fall gedeckt — der Rückbau blieb grün. Jetzt geht er rot.

Der Selbsttest des Planers zählt **170 Fälle** statt 137, alle grün unter PHP
7.4.33 **und** 8.4.24. Die Mutationsdeckung steht bei **34 von 34**. Jede
Korrektur ist in beide Richtungen geeicht: gemessen, dass der Fehler auftritt,
und gemessen, dass die zugehörige Prüfung rot wird, wenn man die Korrektur
zurückbaut.

Am Plugin selbst ändert sich nichts weiter. Prüfsumme nach dem Wechsel in
beiden Linien gleich:

```
sha256  76622f0940e7a41ed16099c6dad0f808b8ef44433335e200030ab5fa3ad80544
```

---

## Was 1.1.5 behebt

**Eine einzige Datei, und sie stand hier eine Fassung zu alt.**

`webfrontend/html/planer.php` ist in diesem Plugin und in *Spotpreis aWATTar*
dieselbe Datei — die Kopfzeile der Datei sagt das selbst: „Wer sie ändert,
ändert sie in beiden." Bei der Durchsicht von 1.1.4 wurden zwei Fehler darin
gefunden und in aWATTar behoben; in dieser Linie sind sie **nicht**
mitgekommen. Das aWATTar-README behauptete danach, beide Linien trügen
dieselbe Prüfsumme. Nachgemessen am 02.09.2026, kurz nach der
Veröffentlichung von 1.1.4:

| | aWATTar 1.2.19 | Octopus 1.1.4 |
|---|---|---|
| `PLAN_FASSUNG` | 1.1.2 | 1.1.1 |
| SHA256 von `planer.php` | `116102c6…` | `252cc917…` |

21 Zeilen standen nur dort, 3 nur hier — und diese drei waren die alten
Fassungen genau der geänderten Stellen. 1.1.5 übernimmt die Datei
unverändert; die Prüfsumme stimmt jetzt wirklich überein, und das ist
nachgerechnet, nicht behauptet.

### Die Hysterese riss das Leistungsbudget und das Zeitfenster

Sie füllte ihre Trefferliste aus *allen* Preisen auf statt aus den
**Kandidaten** — der einzigen Liste, die Budget, Fenster, Frist und Horizont
schon geprüft hat. Gemessen mit zwei Regeln zu je 3,0 kW bei `budget_kw` 3,0
und einem laufenden Block: in der Belegung standen **6 kW**, und mit
derselben Anordnung war auch das zweite Budget nach § 14a EnWG gerissen. Eine
Regel mit Fenster 02–03 Uhr lief drei Stunden vor ihrem Fenster.

Das ist dieselbe Klasse wie der Lückenschluss in `plan_takt()`, die in 1.1.3
behoben wurde und an dieser Stelle stehenblieb. **Eine gerissene
Budgetgrenze ist teurer als eine verlorene Hysterese: der Hausanschluss ist
eine harte Grenze.**

### Der Zweitschlüssel bei gleichem Stundenmittel griff nie

Verglichen wurde die ungerundete Summe mit `!==`; zwei rechnerisch gleiche
Mittel sind in Gleitkomma fast nie identisch. Gemessen mit Viertelstunden
0,1/0,2/0,1/0,2 gegen 0,15/0,15/0,15/0,15 — beide Mittel 0,15, verglichen
`0.15000000000000002` gegen `0.14999999999999999` — nahm der Planer die
**spätere** Stunde. Über die Reihenfolge entschied die siebzehnte
Nachkommastelle statt der frühere Zeitpunkt.

**Sonst ändert sich nichts.** Kein anderer Teil des Plugins ist angefasst;
gegenüber 1.1.4 unterscheidet sich genau eine Datei und die Fassungsnummer.

---

## Was 1.1.4 behebt

Eine zweite Zeile-für-Zeile-Durchsicht, nachdem die Werkzeugkette zu 1.1.3
nichts mehr zu sagen hatte (14 Prüfungen, 0 Beanstandungen). Alles unten ist
unter PHP 7.4.33 **und** 8.4.24 gemessen, jeweils mit Gegenprobe.

### Sicherheit und Datenverlust

* **Der unangemeldete Endpunkt schrieb die Konfiguration, bevor er das Token
  prüfte.** `oc_config()` holt eine fehlende oder leere Konfiguration aus der
  Zweitschrift zurück, und `webfrontend/html/index.php` rief die Funktion vor
  der Tokenprüfung. Gemessen: ein einziger Aufruf **ohne Token**, korrekt mit
  403 beantwortet, legte `octopus.json` neu an — mit dem *alten* Aktionstoken
  aus der Sicherung. Damit wären alle Adressen im Miniserver ungültig
  geworden. Der Endpunkt schaltet jetzt für den ganzen Aufruf auf Nur-Lesen
  (`oc_nur_lesen()`); ein Schalter nur an der ersten von 19 Aufrufstellen
  hätte wie eine Lösung ausgesehen und keine gewesen.
* **Ein Speichervorgang konnte Konfiguration *und* Zweitschrift auf 0 Byte
  setzen und „gespeichert" melden.** `json_encode()` gibt bei ungültigem UTF-8
  `false` zurück, `file_put_contents(false)` schreibt einen Leerstring und
  liefert **0**, nicht `false` — die Prüfung auf `=== false` griff nie.
  Danach war das Aktionstoken weg und die Selbstheilung hatte nichts mehr zu
  holen. Gleiches Bild bei den Zugangsdaten. Beide Funktionen prüfen jetzt
  das Ergebnis der Kodierung, bevor sie schreiben.
* **Die Deinstallation ließ das Aktionstoken im Klartext liegen.** Die
  Zweitschrift `config/plugins/octopus.backup.json` liegt bewusst *neben* dem
  Ordner, und die Deinstallation entfernt nur den Ordner. `uninstall/uninstall`
  räumt sie jetzt mit ab.
* **Die Zugangsdaten lagen für die Dauer des Schreibens offen.** Rechte
  wurden erst nach dem Inhalt gesetzt. Jetzt `fopen` → `chmod 0600` →
  füllen, mit Prozessnummer in der Nebendatei; dasselbe beim Kraken-Token.
* **Ein Tippfehler in einer Adresse löschte die funktionierende.** Wer sich
  bei der PV-, Speicher- oder Verbrauchsadresse vertippte, bekam eine
  Beanstandung *und* verlor still seinen alten Wert. Der bisherige Stand
  bleibt jetzt stehen — so, wie es zwei Blöcke weiter unten für die
  Preisschwellen seit jeher gemacht wird.
* **Ein Apostroph in der E-Mail-Adresse wurde stillschweigend entfernt.** Das
  Ergebnis war eine *gültige*, aber falsche Adresse; sie bestand die Prüfung,
  wurde gespeichert, und die Anmeldung scheiterte danach dauerhaft, während
  im Reiter Test ein Haken bei „E-Mail hinterlegt" stand.

### Rechenfehler

* **Der Fahrplaner buchte bei glatten kWh/kW-Paaren eine Zeitscheibe zu
  viel.** 6,9 kWh bei 2,3 kW sind rechnerisch genau drei Stunden, in
  Gleitkomma aber 3,00000000000000044409 — `ceil()` machte vier daraus. Ein
  Drittel zu viel gebuchte Energie und eine Stunde Leistung, die den anderen
  Regeln im Budget fehlt. 4,2 / 1,4 verhält sich genauso.
* **Der Taktschutz riss das Leistungsbudget.** Beim Schließen einer Lücke
  unterhalb der Mindestpause setzte er Zeitscheiben, die gar keine
  Kandidaten waren. Gemessen mit zwei Regeln zu je 2,0 kW bei `budget_kw`
  2,0 und `min_pause` 30: in der Belegung standen 4 kW — und mit derselben
  Anordnung war auch das zweite Budget nach § 14a EnWG gerissen. Eine Regel
  mit Fenster 20–10 Uhr lief zehn Stunden außerhalb ihres Fensters.
  Zugemacht wird jetzt nur noch alles oder nichts, und nur aus Kandidaten.
* **Der Monatsbericht nannte den vorvorigen Monat.** Er warf den ersten
  Eintrag der Liste weg, „weil dort der laufende Monat steht" — der steht
  dort aber nicht: die Historie bekommt eine Zeile erst um 23:50 für den
  abgelaufenen Tag. Am Monatsersten um 8 Uhr ist der jüngste Eintrag der
  letzte Tag des Vormonats, und genau der wurde weggeworfen. Nebenbei
  behoben: mit nur einem Monat in der Historie fiel der Bericht still ganz
  aus.
* **Das Stundenprofil war an den beiden Zeitumstellungstagen verschoben.**
  `Mitternacht + h × 3600` trifft an 363 Tagen die Ortsstunde und an zwei
  nicht: am 29.03.2026 zeigten 22 von 24 Feldern eine andere Stunde (eines
  sogar den Folgetag), am 25.10.2026 21 von 24, und 23:00 Uhr wurde gar
  nicht veröffentlicht. Der Spot Price Optimizer plante an diesen Tagen um
  eine Stunde daneben.

### Falschaussagen

* **Der Demo-Modus meldete jeden Vormittag einen Fehler, den es nicht gab.**
  Solange die Börse den Folgetag noch nicht veröffentlicht hat, fehlten die
  Preise für morgen — und das setzte `FEHLER_DEMO`, obwohl der ganze heutige
  Tag vorlag.
* **Ein beliebig alter CO₂-Wert ging als aktueller hinaus.** Der Rückfall auf
  den Zwischenspeicher hatte keine Altersgrenze. Gemessen mit einem 48
  Stunden alten Stand: `ok=1`, 111 g/kWh, ohne jedes Kennzeichen — und das
  Schaltsignal `co2_clean` hing daran. Jetzt sechs Stunden; was älter ist,
  gilt als unbekannt.
* **`ptest` meldete `OK=1`, auch wenn der Merker nicht geschrieben wurde**,
  und die **Wiederholsperre fiel offen aus**, wenn sich ihre Datei nicht
  anlegen ließ — der Schutz gegen den schleifenden virtuellen Ausgang war
  dann vollständig weg, ohne ein Wort. Beide werten jetzt ihr Ergebnis aus.
* **Der Endpunkt antwortete auf jede Anfrage mit „Plugin abgeschaltet"**,
  wenn es abgeschaltet war — auch ohne Token, auch mit falschem. Wer sich
  vertippt hatte, suchte an der falschen Stelle, und der Betriebszustand
  ging unangemeldet nach außen. Die Dienstprüfung steht jetzt hinter der
  Anfrageprüfung.
* **Fehlte die Bibliothek, kam ein leerer HTTP 500.** Jetzt eine lesbare
  Zeile mit dem gesuchten Pfad.
* **`oc_holen()` sah den HTTP-Status nicht.** Ein 500er mit JSON-Rumpf ging
  als PV-Prognose durch, ein 404 wurde als „nicht erreichbar" gemeldet.
* **Zwei Zeilen der Selbstprüfung konnten nicht rot werden**: „Datenordner
  vorhanden" legte den Ordner an, den sie prüfte, und die Zeile zur
  Test-Pushnachricht war ein Literal. Die Endpunktprüfung ließ den Anwender
  außerdem 40 Sekunden vor einer leeren Seite warten, wenn niemand
  antwortete, und meldete danach vier rote Kreuze bei den *Sicherheitszeilen*.

### Hausstandard

* Die Loxone-Vorlage kannte weder `<Info templateType="2">` noch `Unit` noch
  `HintText`, und alle 90 Eingänge trugen `MinVal="-2147483647"`. Jetzt der
  geprüfte Nachbau mit Einheit je Thema und Grenzen, die aus den Schranken
  des Plugins selbst stammen — nachzulesen an `oc_thema_grenzen()`, wo für
  jede Zahl steht, ob sie gemessen oder gewählt ist.
* Der Dateiname der Vorlage trägt jetzt `VI_` und steht in Anführungszeichen.
* Der Satz *„Loxone Config legt beim Import neu an und überschreibt nichts"*
  fehlte ganz und steht jetzt sichtbar im Reiter.
* Vier CSS-Klassen (`sm-alert`, `sm-ok`, `sm-err`, `sm-warn`) wurden benutzt
  und waren nirgends definiert — die einzige Selbstprüfzeile zu den Reitern
  stand als nackter Fließtext da. Dazu `sm-breit` für die beiden Tabellen mit
  sieben und acht Spalten und die Pfeil-Auszeichnung für 14 Auswahlfelder.
* Ein lesender und ein schaltender Knopf standen in derselben Reihe —
  ausgerechnet „Sichern" und „Zurückspielen". Getrennt.
* Je Reiter jetzt **eine** gesammelte Legende statt zweier.
* Der MQTT-Weg benutzt dieselbe Formatierung wie die HTTP-Zeile. Vorher
  wichen 105 von 162 Werten in der Schreibweise ab (`20.230` gegen `20.23`).
* `preupgrade.sh` und `postupgrade.sh` benutzten `$1` als Verzeichnis. Das
  ist eine Zufallskennung, kein Pfad — es lief nur, weil der Installer
  vorher in seinen Arbeitsordner wechselt. Gegenprobe mit einem anderen
  Arbeitsverzeichnis: Konfiguration, Zugangsdaten und Historie waren
  **weg**, und das Skript meldete trotzdem „wurden übernommen". Jetzt über
  das sechste Argument, mit Rückfall.
  Ein Merker `.upgrade_pfad` im Konfigurationsordner, der beiden Skripten
  denselben Ort zusichern sollte, ist beim Veröffentlichen wieder ausgebaut
  worden: `purge_installation` entfernt genau dieses Verzeichnis, bevor
  `postupgrade.sh` läuft — der Merker konnte nie ankommen, der Zweig war tot,
  und der Kommentar darüber sagte das Gegenteil dessen, was der Code tut.
  Nachgestellt: nach `preupgrade` da, nach dem Abräumen weg. Die
  Schwesterlinie *Smartmeter classic* hat denselben Merker in 2.3.14 aus
  demselben Grund entfernt. Beide Skripte rechnen den Pfad ohnehin aus
  **demselben** sechsten Argument aus, und das ist die eine Stelle, an der
  sie nicht auseinanderlaufen können.
* Falsche Angaben in der eigenen Beschreibung berichtigt: der Absatz „die
  Fassung bleibt bewusst unter 1.0.0" in `plugin.cfg` und README, „den Tag
  v0.9.1" in `release.cfg`, „drei Stellen" statt sechs beim Release, „alle
  150 Werte" (gemessen: 90 ab Werk, höchstens 162), der Satz, der Cron leite
  die Ausgabe in die Logdatei um (er leitet nach `/dev/null`), und die
  Behauptung im `uninstall`, LoxBerry räume Konfiguration und Historie nur
  auf Wunsch ab.

**`webfrontend/html/planer.php` ist mit der Datei im Plugin
Spotpreis-aWATTar byteweise identisch geblieben.** Die beiden Rechenfehler
oben sind in beiden Linien behoben; aWATTar trägt dieselbe Datei als 1.2.18.

---

## Was 1.1.0 bringt — und was es behebt

Diese Fassung ist aus einer Zeile-für-Zeile-Durchsicht des ganzen Plugins
entstanden. Sie behebt **zwölf Befunde** und ergänzt **elf Funktionen**.
Alles, was hier steht, ist unter PHP 7.4.33 *und* 8.4.24 nachgemessen.

### Der schwerste Befund: der Miniserver bekam die Schaltregeln praktisch nie

`oc_state()` schrieb seinen Zwischenspeicher **mitten in der Funktion**.
Alles, was danach noch entstand — die Stundenprofile `ph`/`pm`/`pr`, die
PV-Summe, der Speicherstand, **die Regeln** und `planlast` —, fehlte darin.
Am Endpunkt gemessen, zwei Aufrufe hintereinander:

| | Felder | fehlten |
|---|---|---|
| 1. Aufruf, frisch gerechnet | 146 | – |
| 2. Aufruf, aus dem Zwischenspeicher | **118** | `REGEL1_AKTIV` … `REGEL4_RANG`, `PH/PM/PR00–23` |

Und weil der minütliche Cron den Zwischenspeicher selbst füllt, war das der
Regelfall und nicht die Ausnahme. Nebenwirkung: die MQTT-Sendebremse „nur
bei Änderung senden" war wirkungslos, weil ihre Signatur im Minutentakt
zwischen 145 und 117 Schlüsseln sprang.

*Jetzt*: der Zwischenspeicher wird geschrieben, wenn der Wert fertig ist.
Drei Aufrufe hintereinander liefern **163 / 163 / 163** Felder und sind
zeichenweise gleich — bis auf den Zeitstempel des Lebenszeichens.

### Der Knopf „Vorlage herunterladen" war unter PHP 8 tot

Drei Thementexte trugen zwei Platzhalter (`%d%s`), `oc_thema_text()` reicht
aber nur einen an `sprintf()`. Unter PHP 7.4 gab das eine Warnung und eine
Vorlage mit kaputten Kommentaren, unter **PHP 8 einen Fatalfehler** — auf
LoxBerry 4 lieferte der Knopf also eine leere Seite.

Gefunden wurde das erst, als die Themenliste auch auf der Seite über
`oc_thema_text()` lief. Vorher wurde die Funktion **ausschließlich** im
Vorlagen-Knopf benutzt, und den hatte kein Prüfstand je gedrückt.

### Weitere behobene Befunde

* **Die Sicherungsdatei prüfte nur die Schlüssel, nie die Werte.** Von zehn
  von Hand gebauten Dateien wurden **neun angenommen** — darunter ein
  MQTT-Präfix mit Zeilenumbruch, das die UDP-Zeile an den Gateway in zwei
  zerlegt und ein erfundenes Thema erzeugt. Jetzt wird jeder Wert gegen
  dieselbe Positivliste geprüft, die auch die Konfiguration benutzt; von
  denselben zehn Dateien gehen noch **drei** durch, und alle drei mit
  Absicht (siehe unten).
* **Ein erfolgreiches Zurückspielen meldete gar nichts.** Die
  Meldungsablage `$oc_meldungen` wurde beschrieben, aber nirgends angelegt
  und nirgends ausgegeben — genau ein Vorkommen in der ganzen Datei.
* **Nach dem Zurückspielen zeigte die Seite den alten Stand.** Der Block
  „Anzeige vorbereiten" lief vor dem Handler. Er steht jetzt hinter *allen*
  Handlern, damit es kein künftiger vergessen kann.
* **Der Warntext am Sicherungsknopf war unwahr.** Er behauptete, die Datei
  enthalte die Zugangsdaten; gemessen enthielt sie keine.
* **56 rohe `%d` standen auf der Seite** — die Themenliste und die
  Baustein-Liste gaben den Sprachtext ungefüllt aus, samt Verlust des vom
  Anwender vergebenen Regelnamens.
* **Der Rückfallpfad des Cron endete im Fatalfehler.** `lb_wurzel_ermitteln()`
  wurde in Zeile 25 gerufen und erst am Dateiende *bedingt* definiert —
  PHP hebt das nicht vor. Der Rückfall war nie eine Absicherung, sondern
  eine Erzählung; `cron.01min` leitet nach `/dev/null` um.
* **Keine Cron-Sperre**, obwohl ein Lauf aus den Zeitschranken bis 151 s
  dauern kann — bei einem Takt von 60 s.
* **Die Frist war an zwei Tagen im Jahr falsch.** `plan_frist_ende()`
  rechnete im ersten Zweig „Tagesbeginn + Stunde × 3600" — genau der
  Fehler, vor dem der Kommentar im zweiten Zweig warnt. Am 29.03. war die
  Wäsche eine Stunde **nach** der Frist fertig, am 25.10. eine Stunde davor.
* **Die Belegungstabelle unterschlug Geräte, die der Negativpreis
  eingeschaltet hatte.** Zwei Regeln liefen mit zusammen 8 kW, die Tabelle
  zeigte 0 kW.
* **`mittel` rechnete bei negativem Tagesmittel in die falsche Richtung**
  (Grenze −8 statt −12) und hielt ein echtes negatives Mittel für „nicht
  bekannt".
* **Ein Tag Historie ging verloren**, wenn der LoxBerry zwischen 23:50 und
  23:59 aus war — und die Historie ist die Grundlage des Kostenvergleichs.

### Der Selbsttest des Planers: von 53 über 101 auf 133 Fälle

Der alte Selbsttest meldete 53 grüne Fälle — der Kommentar daneben sprach
von „dreißig". Ein Mutationslauf (28 absichtliche Verfälschungen im
Quelltext) zeigte: **11 überlebten**, der Test prüfte diese Stellen also
gar nicht. Ungeprüft waren unter anderem die Regelarten `stunden` und
`mittel`, jedes Zeitfenster, der Rang-Gleichstand, ein Loch in der
Preisreihe — und die beiden Sommerzeit-Umstellungstage, wo der Fehler saß.

Jetzt: **101 Fälle, 0 Fehlschläge**, unter beiden PHP-Fassungen. Die Zahl
steht nicht mehr im Fließtext, sondern wird gezählt.

**Nachtrag 27.08.2026 — und er zeigt, warum eine Zahl allein nichts sagt.**
Der Selbsttest stand inzwischen bei 115 Fällen, der Mutationslauf meldete
18 von 18 erkannt. Beides beruhigt. Nachgemessen wurde zweierlei:

* **Alle 18 Mutationsanker standen schon in der Vorfassung.** Die zwei
  Funktionen, die mit 1.1.0 dazugekommen sind, rührte keine einzige an —
  eine Liste, die nicht mitwächst, wird mit jeder Erweiterung beruhigender
  und aussageärmer.
* **Zwei von achtzehn Rückgabefeldern prüfte kein Fall**: `rest` und
  `startmin`. `rest` geht als Restlaufzeit nach Loxone. Dazu 45 von 176
  Verzweigungen, die sich auf `true` oder `false` zwingen ließen, ohne dass
  ein Fall rot wurde.

Geschlossen mit **18 neuen Fällen** (jetzt 133) und **8 neuen Mutationen**
(jetzt 26, alle erkannt). Jeder neue Fall ist einzeln geeicht: die Stelle,
die er prüfen soll, wurde zurückgebaut, und er wurde rot. Ein Fall, der das
nicht tut, hebt nur die Fallzahl.

### Die Reiterleiste steht jetzt ausgeschrieben

Sie entstand aus einer `foreach`-Schleife. Das liest sich besser und hatte
einen Preis, den man nicht sieht: `hausstandard_pruefen.py` findet die
Reiter dann nicht mehr und meldete in der Spalte `tab` **seit jeher einen
Strich** — niemandem war es aufgefallen, weil ein Strich wie eine
Kleinigkeit aussieht.

Drei Stellen müssen deckungsgleich bleiben, und keine meldet sich, wenn sie
es nicht mehr ist: die Positivliste `$oc_muster`, die Leiste selbst und die
`id` der Flächen. Fehlt ein Reiter in der Positivliste, ist er anklickbar —
aber nach jedem Absenden springt die Seite zurück auf Einstellungen, und
man sucht den Grund an der falschen Stelle.

Die Auflösung ist nicht „Schleife oder Hand", sondern beides: **ausschreiben
und nachrechnen lassen.** Der Reiter Test hat dafür eine neue Zeile, die die
drei Stellen an der eigenen Datei gegeneinander zählt und die Zahl der
angesehenen Stellen mitnennt — eine Null ist dort kein „in Ordnung".

Geeicht in beide Richtungen: unverändert grün, und jede der drei Stellen
einzeln zerbrochen (Reiter aus der Positivliste, aus der Leiste, Fläche
umbenannt) macht die Zeile **rot** — unter PHP 7.4 und 8.4. Die Spalte `tab`
steht damit auf `TAB` statt auf einem Strich.

---

## Neu in 1.1.0

### Sichern und Zurückspielen: jetzt vollständig

Die zwei Knöpfe gab es schon. Neu ist der Haken **Zugangsdaten
mitsichern**. Ohne ihn enthält die Datei alle Einstellungen und das
Aktionstoken; mit ihm zusätzlich E-Mail, Passwort und Kundennummer — und
erst damit ist der erklärte Zweck erfüllt, der **Umzug auf einen zweiten
LoxBerry**. Ohne die Zugangsdaten stünden dort alle Felder richtig, und es
kämen trotzdem keine Preise.

Die Datei trägt jetzt einen lesbaren Kopf (`_hinweis`, `_plugin`,
`_fassung`, `_stand`), den die Leseseite überspringt statt ihn als fremd
abzuweisen. Beim Zurückspielen gilt weiterhin **alles oder nichts**, und
alle Beanstandungen kommen auf einmal.

Drei Dinge gehen absichtlich durch: eine Adresse auf `127.0.0.1` (der
dokumentierte Fall ist ein Zähler-Plugin auf demselben LoxBerry), eine
eigene Ansage-Vorlage (der Modus *custom* ist eine freie Adresse), und eine
erfundene Regelart (die Konfiguration setzt sie nachvollziehbar auf
`fenster`). Ein leeres Aktionstoken in der Datei wird durch ein frisches
ersetzt — und das steht dann als Meldung auf der Seite.

### Ein Wachposten am Eingang

Das Plugin hatte **keinen** Formularschutz: kein `formtoken`, kein `fmt`,
kein `hash_hmac` im ganzen `webfrontend`-Zweig. Eine fremde Seite konnte im
angemeldeten Browser einen Preisabruf, ein MQTT-Senden oder eine
Sprachansage auslösen.

Jetzt prüft **eine** Stelle am Eingang jeden POST; fällt die Prüfung durch,
wird `$_POST` geleert und danach läuft kein Zweig mehr an. Das Merkmal wird
aus dem Aktionstoken abgeleitet — es gibt also kein zweites Geheimnis, und
die Sicherungsdatei trägt beides mit dem einen Wert. Alle elf Formulare der
Seite führen das Feld.

### `?selftest=1` am Endpunkt

Hausstandard, und er fehlte. Er prüft das Token genauso wie jeder andere
Aufruf, löst aber nichts aus:

    ?selftest=1&token=<TOKEN>   SELFTEST;OK=1;TOKEN=OK;AKTIV=1;FASSUNG=…;PLANER=1.1.0
    falsches oder kein Token    SELFTEST;OK=0;ERR=TOKEN            (HTTP 403)
    kein Token eingerichtet     SELFTEST;OK=0;ERR=KEIN_TOKEN_EINGERICHTET

### Lebenszeichen

Drei Themen gehen bei **jedem** Durchgang hinaus, auch wenn sich sonst
nichts geändert hat: `status/ok`, `status/ts` und `status/zaehler`. Sonst
schweigt das Plugin an einem Tag mit gleichbleibenden Preisen stundenlang,
und niemand kann „läuft noch" von „hängt" unterscheiden. Sie stehen
ausdrücklich **nicht** in der Sendebremse — sonst wäre die wirkungslos.

### Wiederholsperren am Endpunkt

`refresh` verwirft das Kraken-Token und meldet sich neu an — das ist der
teuerste Aufruf überhaupt. Ein Loxone-Baustein, der versehentlich in einer
Schleife hängt, hat so schon einmal 21 Anmeldeversuche gekostet. Jetzt:
`refresh` höchstens alle 60 s, `say` alle 20 s, `ptest` alle 10 s.
Gesperrt heißt nicht gescheitert — es kommt der letzte Stand, und die
Antwort sagt `GESPERRT=1`.

### Ersparnis je Regel — die Zahl, die die Frage beantwortet

Der Reiter Test zeigt unter dem Fahrplan eine Zeile je Regel: was der
geplante Zeitraum kostet, was es gekostet hätte, **jetzt sofort**
einzuschalten und durchlaufen zu lassen, und die Differenz in ct/kWh und in
Euro. Über MQTT: `regelN_spart` und `regelN_spart_eur`, dazu `plan_spart`
als Summe.

Das ist der einzige Wert, an dem sich ablesen lässt, ob der ganze Aufwand
sich lohnt — und er beantwortet nachts um drei die Frage „warum lädt die
Wallbox nicht?" mit einer Zahl statt mit einer Regel.

### „Frist nicht erfüllbar" ist jetzt ein eigener Ausgang

Eine Regel mit `n=5` und einer Frist, die nur zwei Stunden zulässt, bekam
stillschweigend zwei Stunden: `verdraengt=0`, kein Hinweis. Jetzt zählen
`noetig` und `fehlt`, und `grund` unterscheidet **frist**, **budget**,
**keine** und **gesperrt**. Über MQTT: `regelN_fehlt`.

### Taktschutz und Hysterese

Bei Viertelstundenpreisen ist kurzes Takten der Normalfall, nicht die
Ausnahme. Zwei Mittel:

* je Regel eine **Mindestlaufzeit** und eine **Mindestpause** in Minuten.
  Erst werden zu kurze Pausen zugemacht, dann zu kurze Blöcke nach hinten
  verlängert; was dann noch zu kurz ist, entfällt. Die Reihenfolge ist der
  Trick — umgekehrt würde ein Block verworfen, den das Zumachen gerettet
  hätte.
* **Begonnene Blöcke laufen zu Ende** (ab Werk an). Ohne das kann ein Gerät
  mitten im Betrieb abschalten, weil die neue Preisreihe drei Stunden
  später etwas Billigeres kennt.

### Die fünfte Regelart: `scheiben`

Die *N* günstigsten **einzelnen** Viertelstunden, ohne Stundenraster und
ohne Zusammenhang. Bisher gab es nur „am Stück" oder „volle Stunden". Für
eine Wallbox mit Zeitpuffer ist das bares Geld; wer Takten nicht verträgt,
nimmt `fenster` oder setzt `min_lauf`.

### Zweites Leistungsbudget (§ 14a EnWG)

Neben dem Budget ein zweites mit eigenem Zeitfenster, für steuerbare
Verbrauchseinrichtungen. Es gilt **zusätzlich**; die kleinere der beiden
Schranken gewinnt. Über MQTT: `plan_budget2`.

### Echter Verbrauch statt geschätztem Profil

Der Kostenvergleich gewichtet die Stunden mit einem vereinfachten
Haushaltsprofil — einer ehrlichen, aber geratenen Abschätzung. Wer eine
Adresse hinterlegt, die den Verbrauch je Stunde liefert, bekommt statt der
Schätzung eine Messung. Dieselben drei Formen wie bei der PV-Prognose,
ausgewertet mit derselben Funktion. Unter der Tabelle steht, welches
Profil gerechnet hat.

### Benachrichtigung des LoxBerry

Die Glocke in der Kopfzeile meldet, wenn seit einer einstellbaren Zahl von
Stunden kein Preisabruf mehr gelungen ist, und wenn die Preise für morgen
da sind. Zeit, in der LoxBerry oder Plugin aus waren, zählt nicht mit; ohne
Zugangsdaten wird kein Ausfall gemeldet. Bis 1.0.9 gab es dafür nur MQTT-Themen, die erst in Loxone
verdrahtet werden mussten — wer das nicht getan hat, merkte einen Ausfall
gar nicht.

### Historie: Nachtrag und CSV

Der Tageswert wird ab 23:40 beiseitegelegt und ab 00:05 nachgetragen, falls
der Lauf um 23:50 ausgefallen ist. Dazu ein Knopf, der die ganze Historie
als CSV herunterlädt — nach 400 Tagen fällt der älteste Tag heraus.

### MQTT-Gateway V1 gegen V2

Das war schon richtig gebaut: `Mqtt.Gatewayversion` wird gelesen, und der
Hinweis hat drei Ausgänge (V1, V2, nicht feststellbar — dann werden beide
Fälle genannt). Neu ist, dass die **Autostart-Warnung über allen Reitern**
steht statt nur als Zeile in einer Tabelle, die man erst aufschlagen muss.
Sie erscheint nur, wenn der Wert wirklich *aus* ist — nicht, wenn er sich
nicht feststellen lässt.

---
---

## Was 0.9.2 behebt

Zwei Meldungen eines Mitlesers. Eine trifft zu, aber aus einem anderen Grund
als angegeben; die andere hat er selbst schon richtig eingeordnet.

### Der Monatsbericht hatte nur einen Versuch — zutreffend

Gemeldet als „Cronjobs können sich bei hoher Systemlast um einige Sekunden
verschieben". Nachgestellt mit 1000 simulierten Monaten und verschieden
grossem Verzug:

| Cron-Verzug bis | Monate ohne Bericht |
|---|---|
| 59 s | **0 %** |
| 65 s | 6,5 % |
| 90 s | 22 % |

Ein Verzug von ein paar Sekunden schadet also **nicht** — der um fünf
Sekunden verspätete Lauf liegt immer noch bei 08:05:05, und `date('H:i')`
liefert weiterhin `08:05`. Erst ein Verzug über eine volle Minute lässt das
Fenster ausfallen.

Der Befund stimmt trotzdem, nur ist der Weg dorthin ein anderer: Es gibt
keinen zweiten Versuch. Fällt der Lauf um 08:05 am Ersten **ganz** aus, ist
der Bericht für den Monat verloren. Das passiert, wenn der LoxBerry gerade
neu startet oder aus ist, wenn ein Update läuft — oder wenn das Plugin in
genau dieser Minute auf „aus" stand: Die Prüfung auf `enabled` beendet das
Skript, bevor es zum Bericht kommt.

*Jetzt*: 1. des Monats, ab 8 Uhr, mit einem Erledigt-Marker. Nachgewiesen an
vier Fällen — Normalbetrieb, LoxBerry bis 11 Uhr aus, verschluckter Lauf um
08:05, zweiter Tag des Monats: einmal, einmal, einmal, keinmal.

**Der vorgeschlagene Ort für den Marker war allerdings falsch.**
`/tmp/octopus_month_report_YYYYMM.done` — `oc_paths()['tmp']` zeigt auf
`/tmp/<ordner>`, und `/tmp` ist auf dem LoxBerry eine Ramdisk. Startet der
Rechner am Ersten nach dem Bericht neu, wäre der Marker fort und der nächste
Lauf meldete den Monatsbericht ein zweites Mal — samt Sprachansage. Der
Marker liegt deshalb im Datenordner, der den Neustart übersteht. Gesetzt wird
er **vor** der Auswertung: Bricht die ab, ist der Bericht für diesen Monat
verloren — eine Endlosschleife aus Fehlversuchen mit Ansage wäre schlimmer.

### Protokoll leeren ohne Sperre — kosmetisch, wie vermutet

Der Melder ordnet es selbst als „Meckern auf hohem Niveau" ein, und die
Messung gibt ihm recht: vier Sekunden gleichzeitiges Anhängen und Leeren,
**0 unbrauchbare Zeilen**, in beiden Varianten. Zerreissen kann eine Zeile
auch nicht — `FILE_APPEND` bedeutet `O_APPEND`, der Kern setzt vor jedem
Schreiben ans tatsächliche Dateiende.

*Verlieren* kann man eine Zeile aber sehr wohl, und das nicht beim Leeren
über die Oberfläche, sondern beim **Kürzen im minütlichen Lauf**: `oc_log()`
liest bei 512 kB das Endstück ein und schreibt es zurück. Wer in diesem
Fenster anhängt, schreibt in eine Datei, die gleich überschrieben wird. Beide
Stellen laufen jetzt über `oc_log_setzen()` mit `flock` und `ftruncate` —
dieselbe Datei, dieselbe Inode, wer sie offen hat, schreibt weiter hinein.

### Hausstandard

Die Reiter waren schon echte Verweise, aber `sm-active` vergab
ausschliesslich das JavaScript — im ausgelieferten HTML kam die Klasse gar
nicht vor, und ohne JavaScript standen Kopfzeile und Reiterleiste da,
darunter nichts. Jetzt setzt der Server sie; alle sechs Reiter sind über
`?form=…` geprüft. Dazu 17 fehlende `data-role="none"` ergänzt (jetzt 67 von
67) und das Symbol auf das neue Hausmuster gebracht (Kreisscheibe mit zweitem
Ring).

Beide PHP-Fassungen liefern in beiden Sprachen zeichengleiche Ausgabe ohne
eine Meldung. Eine Abweichung von 20 Zeichen, die zwischenzeitlich auftrat,
lag am Prüfstand und nicht am Plugin: Der erste Lauf legt Zustandsdateien an,
die der zweite dann vorfindet. Mit jeweils frischem Datenordner sind die
Ausgaben identisch.

## Neu in 0.9.1: Schaltregeln

Bis 0.9.0 lieferte das Plugin nur **Zahlen** — Startzeit, Minuten bis dahin,
Durchschnittspreis. Daraus „jetzt laden" zu machen war Arbeit im Miniserver.

Eine **Schaltregel** beantwortet die Frage hier und gibt ein fertiges
0/1-Signal aus. Vier Arten stehen zur Wahl:

| Art | Bedeutung |
|---|---|
| Fenster | die N günstigsten Stunden **am Stück** |
| Stunden | die N günstigsten **vollen** Stunden |
| Mittel | Preis X % unter dem Tagesmittel |
| Schwelle | Preis unter einem festen Wert |

Dazu je Regel ein Zeitfenster, ein Horizont und wahlweise ein absolutes,
relatives oder kombiniertes Profil.

**Und eine Anleitung, welcher Loxone-Baustein wozu passt.** Zwei kommen in
Frage, und sie tun *nicht* dasselbe: der **Spot Price Optimizer** rechnet mit
Preisen und schaltet in den günstigsten Stunden; der **Energiemanager**
verteilt Überschuss und kennt überhaupt keinen Preis — dort wirken die Regeln
nur mittelbar. Beim Optimizer ist außerdem zu beachten, dass er Werte aus einem
virtuellen HTTP-Eingang nur benutzt, wenn sie **innerhalb der laufenden
Stunde** aktualisiert wurden.

---

## Was noch nicht geprüft ist

**Dieses Plugin wurde nie gegen einen echten Octopus-Vertrag gefahren.** Der
Autor hat keinen. Geprüft sind:

* PHP-Syntax aller Dateien
* Rendern der Oberfläche per GET und per POST gegen eine Attrappe
* der Endpunkt ohne Token, mit falschem Token, mit unbekannter Aktion und mit
  eingeschleustem Shell-Befehl im Parameter
* die Abdeckung aller Sprachschlüssel in beiden `.ini`-Dateien
* der komplette Datenpfad im **Demo-Modus** (echte Netzabfrage gegen die
  offene aWATTar-Schnittstelle, Auswertung, MQTT, Ansage, Historie)

**Nicht geprüft** sind die beiden Abfragen gegen `api.oeg-kraken.energy`:
die Anmelde-Mutation und die Preisabfrage. Sie sind wortgleich aus der
Anleitung von Octopus übernommen. Wer einen Vertrag hat, prüft sie im Reiter
*Test* mit **Anmeldung prüfen** und **Preise jetzt abrufen** — im Protokoll
steht dann die Antwort im Wortlaut.

Octopus weist ausdrücklich darauf hin, dass sich die Struktur der
Preisinformationen (`TimeOfUseProductUnitRateInformation` innerhalb von
`unitRateInformation`) ändern kann. Das Plugin liest die Antwort deshalb
**nicht auf einem festen Pfad**, sondern sucht rekursiv nach Einträgen mit
`validFrom`/`validTo` und den beiden Preisfeldern. Eine Umbenennung der
Zwischenebenen überlebt es damit; eine Umbenennung der Preisfelder nicht —
in dem Fall meldet der Reiter Test, dass kein Bruttopreis gefunden wurde.

---

## Voraussetzungen

* LoxBerry ab 3.0.0 (der MQTT-Gateway ist seit LoxBerry 3 Bestandteil des
  Systems und muss **nicht** nachinstalliert werden)
* PHP 7.4 oder neuer
* Für den Echtbetrieb: ein Octopus-Kundenkonto mit dem Tarif **dynamicOctopus**
  und einem Smart Meter. Ohne diesen Tarif liefert die Schnittstelle eine
  leere Liste — das ist kein Fehler des Plugins.

Ohne Vertrag lässt sich alles über den **Demo-Modus** durchspielen.

Für Ansagen über Echo-Geräte gibt es den Ausgabeweg **Alexa-NG** – dafür muss
das Plugin [Alexa-NG](https://github.com/timanders22/LoxBerry-Plugin-Alexa-NG)
auf demselben LoxBerry laufen. Octopus schickt die Ansage per POST an
`http://127.0.0.1:<Webport>/plugins/alexang/index.php` (`aktion=sprechen`, Sprechtoken,
Gerät, Text); nur `SPRECHEN;OK=1` gilt als gesendet, sonst nennen Testansage
und Protokoll Code und Grund. Ab Werk ist der Weg nicht gewählt.

Für Ansagen über Google-Lautsprecher (Chromecast, Nest) gibt es die Ausgabeart
**Google-Lautsprecher (Chromecast 4 Lox NG)** – dafür muss das Plugin
[Chromecast 4 Lox NG](https://github.com/timanders22/LoxBerry-Plugin-Chromecast4lox)
ab 1.3.15 auf demselben LoxBerry laufen, mit eingeschalteter „Sprachausgabe für
andere Plugins“ und einem dort festgelegten **eigenen Sprechtoken**. Octopus
schickt die Ansage per POST an
`http://127.0.0.1:<Webport>/plugins/chromecast-4lox-ng/index.php`
(`aktion=sprechen`, Sprechtoken, wahlweise Gerät und Lautstärke, Text). Als
gesendet gilt nur HTTP 200 mit `SPRECHEN;OK=1`. Bei einem Ausfall (Plugin fehlt,
Dienst aus, kein Lautsprecher verbunden, falsches Token) entfällt die Ansage –
kein Wiederholen, kein stiller Wechsel auf einen anderen Lautsprecher;
Testansage und Protokoll nennen Code und Grund, der Selbsttest im Reiter Test
prüft das Token. Ab Werk ist die Ausgabeart nicht gewählt.

---

## Die Preisrechnung

Octopus liefert mit `latestGrossUnitRateCentsPerKwh` bereits den fertigen
**Brutto-Arbeitspreis in ct/kWh**. Das Plugin schlägt deshalb **nichts** auf:
keine Netzentgelte, keine Umlagen, keine Umsatzsteuer. Ein eigener
Aufschlagsrechner wäre hier eine Fehlerquelle ohne Nutzen — anders als bei
einem Plugin, das den nackten Börsenpreis holt.

Der Nettoanteil (`netUnitRateCentsPerKwh`) wird zusätzlich geführt. Er
entscheidet darüber, ob der Preis als *negativ* gilt.

### Auflösung

Octopus liefert 15-Minuten-Werte (Intraday-Auktion IDA 1). Das Plugin gibt
beides aus:

* `cur`, `next`, `rank`, `fenster_*` — im **Viertelstundenraster**
* `cur_h`, `next_h`, `rank_h` — als **Stundenmittel**, für alle
  Loxone-Bausteine, die auf Stunden ausgelegt sind

Das günstigste zusammenhängende Fenster wird im Viertelstundenraster gesucht
und kann deshalb auch um 13:45 beginnen.

---

## Demo-Modus

Ohne Octopus-Zugang rechnet das Plugin aus den frei verfügbaren
Börsenpreisen (aWATTar, EPEX SPOT) eine Preisliste **derselben Form**:
Börsenpreis zuzüglich eines einstellbaren Aufschlags und der Umsatzsteuer.

**Diese Werte sind simuliert.** Der Aufschlag ist frei gewählt und entspricht
keinem realen Tarif. Der Demo-Modus ist überall gekennzeichnet:

* violetter Kasten über der Oberfläche
* MQTT-Thema `demo` steht auf 1
* Spalte *Quelle* in der Tagesstatistik zeigt „Demo"
* jede Sprachansage beginnt mit dem Hinweis

Da die Börsendaten stündlich sind, bleibt der Wert innerhalb einer Stunde
gleich. Erfundene Schwankungen innerhalb der Stunde wären eine
Falschaussage — deshalb gibt es sie nicht.

---

## Aufbau

    bin/oc_cron.php                    minuetlicher Lauf (Preise, Ansage, MQTT, Historie)
    cron/cron.01min                    ruft oc_cron.php auf
    webfrontend/html/oc_lib.php        gemeinsame Bibliothek
    webfrontend/html/index.php         Endpunkt fuer den Miniserver (Token)
    webfrontend/htmlauth/index.php     Bedienoberflaeche
    webfrontend/htmlauth/oc_test.php   die Aktionen des Reiters Test
    templates/lang/language_de.ini     Sprachdatei Deutsch
    templates/lang/language_en.ini     Sprachdatei Englisch
    templates/help/help.html           Hilfetext hinter dem Fragezeichen

Drei Aufgaben, drei Dateien — nie vermischt: die Oberfläche bedient nur der
Mensch, der Datenabruf läuft über den Cron, und der Endpunkt gehört Loxone.
Ein Klick auf das Plugin löst **keinen** API-Abruf aus.

Die Bibliothek liegt im unangemeldeten Webbereich, weil der Loxone-Endpunkt
sie ebenfalls braucht. Das Arbeitsskript des Cron liegt bewusst **nicht**
dort — es wäre sonst ohne Token über HTTP erreichbar.

---

## Sicherheit

* **Zugangsdaten** stehen in `config/plugins/octopus/zugang.json` mit Rechten
  **0600** — nicht in der Konfiguration, die die Oberfläche anzeigt. Sie
  werden nie über die Kommandozeile übergeben (Argumente stehen in der
  Prozessliste) und nie angezeigt; im Reiter Test steht nur die Länge.
* Das **Kraken-Token** ist eine Stunde gültig, wird 55 Minuten gehalten und
  liegt ebenfalls mit 0600 in `data/plugins/octopus/token.json`.
* Die **letzte Antwort von Kraken** (Reiter Test, gekürzt: Zahl, Schrittweite,
  Zeitzone, erste und letzte drei Einträge) liegt mit 0600 in
  `data/plugins/octopus/kraken_antwort.json`. Gemerkt wird sie nur beim
  Abruf, der ohnehin läuft. Kennwort, Token und E-Mail stehen nie darin, die
  Kundennummer nur maskiert.
* Nach einer **Beanstandung** stehen die eingetippten Werte wieder im
  Formular — nie das Passwort, und die Haken „Neues Token erzeugen“ und
  „Zugangsdaten löschen“ stehen wieder aus.
* **Einstellungen sichern** warnt am Knopf (und in der Datei unter
  `_warnung`), wenn das Zurückspielen genau dieser Datei abgewiesen würde —
  etwa wegen einer Kundennummer, die nicht zur Form passt. Geliefert wird sie
  trotzdem. Die Datei trägt nur die Einstellungen, die das Plugin kennt; ein
  fremder Schlüssel in der Konfiguration (Rest einer Handbearbeitung) geht
  nicht mit, der Reiter Test nennt ihn.
* Der **Endpunkt** vergleicht sein Token mit `hash_equals`, also in
  gleichbleibender Zeit. Ein einfaches `==` ließe sich über die Antwortzeit
  Zeichen für Zeichen erraten. Unbekannte Aktionen werden abgewiesen, nicht
  zurechtgebogen.
* Ein leeres Passwortfeld **löscht nichts**. Zum Löschen gibt es einen
  eigenen Haken. Dasselbe gilt für das **Sprechtoken von Alexa-NG** und das
  eigene **Sprechtoken für Chromecast 4 Lox NG**; sie stehen nie in einer
  Adresse, nie im Protokoll, nie in der Sicherung und kommen nie ins Formular
  zurück. Vom Ansagetext steht bei keiner Ausgabeart etwas im Protokoll außer
  seiner Länge; ebenso nennt die Antwort auf `aktion=say` nur die Länge
  (`TEXTLAENGE=`). Nur beim Original-Audioserver steht der Text in der Antwort
  (`TEXT=`), weil Loxone ihn dort über den Textgenerator ausgibt.
* Bei einer **Beanstandung wird nichts gespeichert** – in keinem Formular,
  auch nicht die übrigen richtigen Felder. Dazu zählt, was früher still
  zurechtgebogen wurde: fehlende Feldnamen oder ein fehlender Pfad einer
  Quelle, ein abgewiesener MQTT-Präfix (auch der Haken „MQTT“ bleibt dann
  ungespeichert), Anführungs- oder Steuerzeichen in E-Mail und Kundennummer,
  doppelte Leerzeichen in Textfeldern. Monatswerte werden gespeichert wie
  getippt. Beim Zurückspielen einer Sicherung werden auch die Einträge in
  Regeln, Monaten, Meldungen und Sprachausgabe mit denselben Grenzen geprüft
  wie im Formular, statt still geklemmt zu werden.
* Eine Kundennummer, die nicht zur bekannten Form passt (`A-` gefolgt von
  Ziffern und/oder Buchstaben), wird **abgewiesen und gemeldet** — nicht
  stillschweigend zurechtgeschnitten.

---

## Einbindung in Loxone

Der Reiter *Einbindung in Loxone* führt in sieben Schritten durch die
Einrichtung. Schritt 6 enthält die **fünf Seiten des
[LoxBerry-Plugins Musterprojekts](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt)**
zum Nachbauen, je mit Anleitung, Baustein-Liste (eine Zeile je Baustein) und
Bild: Preis und Meldungen, Schaltregeln, Werte, Freigaben und Tarif,
Stundenprofil für den Spotpreis-Optimierer. Schritt 3 und 4 bieten die
Vorlagen für die virtuellen Eingänge und für die Befehle (virtueller Ausgang).

Kurzfassung:

1. **MQTT ist der Regelweg.** Im MQTT-Gateway unter *Subscriptions* das Abo
   `octopus/#` eintragen. **Ohne diesen Eintrag kommt am Miniserver nichts
   an** — das ist die häufigste Fehlerursache überhaupt.
2. Virtuelle Eingänge anlegen; die Titel bildet der Gateway selbst
   (`octopus_cur`, `octopus_rank`, …). Eine fertige Vorlage lässt sich im
   Reiter herunterladen.
3. Ausfallerkennung über `alter` (Minuten seit dem letzten erfolgreichen
   Abruf). Virtuelle Eingänge behalten ihren letzten Wert — ohne diese Größe
   sieht in der App alles normal aus, obwohl die Preise von gestern sind.
   Schwelle deutlich über den Abholtakt legen, Vorschlag 90 Minuten. Steht
   der LoxBerry selbst, bleibt auch `alter` stehen – dann zeigt es nur der
   Laufzähler `status_zaehler` an einer Analogwertvalidierung (Tmc 900 s).

Wer den Gateway nicht nutzen will: der Endpunkt liefert alle Werte in einer
Zeile.

    http://<loxberry>/plugins/octopus/index.php?token=<TOKEN>&aktion=status

Weitere Aktionen: `json`, `debug`, `refresh`, `say`, `saytomorrow`, `ptest`.

---

## MQTT-Themen

Alle Themen unter dem einstellbaren Präfix (Vorgabe `octopus`). Die
vollständige Tabelle mit Bedeutung, Einheit und aktuellem Wert steht im
Reiter *MQTT*. Die wichtigsten:

| Thema | Bedeutung |
|---|---|
| `cur` | Endpreis der laufenden Viertelstunde (ct/kWh); fehlt sie, der Tageshöchstpreis |
| `cur_fehlt` | 1, wenn `cur` den Tageshöchstpreis als Ersatzwert trägt |
| `cur_h` | Endpreis der laufenden Stunde |
| `rank` | Rang in den nächsten 24 h, 1 = günstigste Viertelstunde, −1 = nicht bekannt |
| `level` | 1 günstig, 2 normal, 3 teuer, −1 nicht bekannt |
| `fenster_in` | in wie vielen Minuten das günstigste Fenster beginnt, −1 = keines |
| `neg` | 1, wenn der Nettopreis negativ ist |
| `ok` | 1, sobald gültige Preise vorliegen; bei 0 gehen nur `ok`, `alter`, das Lebenszeichen und `regelN_aktiv` = 0 hinaus |
| `alter` | Alter der Preisdaten in Minuten, 9999 = noch nie abgerufen |
| `demo` | 1, wenn die Preise simuliert sind |

Zurückbehalten (retained) gehen seit 1.1.12 nur die Einstellungen `demo`,
`audio`, `push`, `plan_budget`, `plan_budget2` und `fix`; alles andere geht
flüchtig, das Lebenszeichen `status/…` nie retained.

---

## Kostenvergleich

Das Plugin schreibt täglich kurz vor Mitternacht Tageswerte fort (Schnitt,
Minimum, Maximum, lastprofil-gewichteter Schnitt, CO₂). Daraus rechnet der
Reiter *Kostenvergleich* einen Vollkostenvergleich gegen einen festen Tarif —
mit Grundpreisen, Rabatt und Boni, erstes Jahr und Folgejahre getrennt.

Die Gewichtung erfolgt über ein vereinfachtes Haushalts-Lastprofil. Ohne
echte Verbrauchsdaten wäre ein glatter Mittelwert zu optimistisch: die teuren
Stunden sind gerade die, in denen ein Haushalt viel verbraucht.

**Ohne Historie ist das Ergebnis eine Momentaufnahme.** Es wird mit jedem
erfassten Tag belastbarer. Die Anzahl der zugrunde liegenden Monate steht
über der Tabelle.

---

## Release

Das Auto-Update ist eingeschaltet und zeigt auf **dieses** Repository — nicht
auf einen fremden Stand, denn sonst böte LoxBerry irgendwann ein Downgrade an.

Bei jedem Release müssen **sechs Stellen** zusammenpassen, sonst greift das
Auto-Update nicht oder lädt ein Archiv, das es nicht gibt:

1. der **Ordnername** (`LoxBerry-Plugin-Spotpreis-Octopus-X.Y.Z`)
2. `plugin.cfg` → `VERSION`
3. `release.cfg` → `VERSION` **und beide Adressen** auf den neuen Tag
4. `prerelease.cfg` → dieselbe Fassung und dieselben Adressen
5. auf GitHub ein Release mit genau diesem Tag (`vX.Y.Z`)
6. ein **neues Archiv**, byteweise gegen den Ordner geprüft

Hier standen bis 1.1.3 nur drei davon, und darüber ein Absatz, die Fassung
bleibe „bewusst unter 1.0.0" — während die `plugin.cfg` längst 1.1.x führte.
Was am Kraken-Zugang wirklich ungeprüft ist, steht dort, wo es hingehört:
im Abschnitt *Was noch nicht geprüft ist*.

---

## Quellen

* Octopus Energy, *Dynamisch sparen leicht gemacht — so holst du dir die
  Preise für deine Geräte direkt per API*,
  <https://octopusenergy.de/blog/tipps-tricks/dynamisch-sparen-per-api>
* Kraken GraphQL: <https://api.oeg-kraken.energy/v1/graphql/>
* CO₂-Intensität: Fraunhofer ISE, Energy-Charts,
  <https://api.energy-charts.info/co2eq> (frei, ohne Konto)
* Demo-Modus: aWATTar Marktdaten,
  <https://api.awattar.de/v1/marketdata> (frei, ohne Konto)

Das Plugin steht in keiner Verbindung zu Octopus Energy Germany GmbH und
verwendet keine fremden Wortmarken oder Logos.

---


## Fassung 1.0.0 — Fahrplaner

Bis 0.9.2 rechnete jede Schaltregel für sich. Wärmepumpe, Wallbox und
Waschmaschine fanden dieselbe günstigste Viertelstunde und schalteten gleichzeitig.
Drei Dinge kommen dazu — **alle drei ab Werk aus**, wer nichts einstellt,
bekommt das Verhalten der Fassung davor:

**Frist und Energiemenge.** Eine Regel kann jetzt sagen „7 kWh bei 3,7 kW,
fertig bis 7 Uhr". Daraus rechnet der Planer die nötige Laufzeit und sucht
nur bis zur Frist — auch wenn es danach billiger wäre. Ist die Uhrzeit heute
schon vorbei, ist morgen gemeint.

**Rangfolge und Leistungsbudget.** Jede Regel bekommt einen Rang und eine
Leistungsangabe, das Plugin ein Gesamtbudget in kW. Geplant wird in
Rangfolge: Rang 1 sucht sich die günstigen Viertelstunden zuerst aus, was er belegt
hat, steht den anderen nicht mehr zur Verfügung. Das ist ein gieriges
Verfahren, kein optimales — dafür in einem Satz erklärbar: *wer vorne steht,
sucht sich zuerst aus.* Wer um drei Uhr nachts wissen will, warum die Wallbox
nicht lädt, bekommt mit `VERD` die Zahl der weggenommenen Viertelstunden und sieht
es sofort.

**PV-Prognose und Speicherstand.** Für jede Viertelstunde mit Sonnenprognose wird
eine Gutschrift vom Preis abgezogen — damit gewinnt die sonnige
Mittagsstunde gegen die billige Nachtstunde. Die Gutschrift steigt linear bis
zu einer Schwelle; eine reine Ja/Nein-Grenze wäre eine Klippe, an der der
Fahrplan bei minimal geänderter Prognose um Stunden springt. Dazu zwei
Sperren je Regel: „nicht laden, wenn morgen mehr als X kWh vom Dach kommen"
und „nur zwischen diesen beiden Speicherständen".

Als Quelle taugt **forecast.solar** (kostenlos, ohne Konto) oder jede eigene
Adresse, die JSON liefert — als Objekt Zeit→Wert oder als Liste von Objekten
mit frei benennbaren Feldern. Für den Speicherstand genügt eine Adresse und
ein Pfad. Beides wird höchstens alle 15 Minuten geholt.

### Der Planer steckt in einer eigenen Datei

`webfrontend/html/planer.php` ist in **diesem und im Spotpreis-aWATTar-Plugin
byteweise gleich** — dieselbe Rechnung, dieselben Prüffälle. Deshalb trägt
sie das neutrale Kürzel `plan_` statt des Plugin-Kürzels; das ist die einzige
Ausnahme von der Kürzelregel und bewusst gemacht: zwei auseinanderlaufende
Kopien derselben Rechnung wären schlimmer als ein zweites Kürzel.

Sie ist reine Rechnung — kein Netz, keine Dateien, keine Uhr außer dem
übergebenen Zeitpunkt. Deshalb lässt sie sich vollständig durchprüfen:
**133 Fälle, jeder von Hand nachgerechnet**, unter PHP 7.4 und 8.4 alle grün
(53 waren es bei 1.2.0, 101 bei Planerfassung 1.1.0). Darunter die
Verdrängung durch das Budget, die Frist über Mitternacht, die
Einheitenumrechnung Wh/W/kW und der Fall „PV-Gutschrift lässt die
Sonnenstunde gegen die billigste Stunde gewinnen".

Dazu ein Mutationslauf mit **26 absichtlichen Verfälschungen**, alle
erkannt. Die Zahl der Fälle allein sagt nichts darüber, ob sie die
Rechnung anfassen — erst der Mutationslauf tut das.

**Was das nicht beweist:** dass die Prognosequelle so antwortet, wie sie
soll. Das entscheidet der Dienst am anderen Ende. Der Reiter Einstellungen
zeigt deshalb an, was zuletzt geholt wurde, und nennt den Grund, wenn nichts
ankam.

### Viertelstunden statt Stunden

Der Planer rechnet in Zeitscheiben, nicht in Stunden — deshalb passt dieselbe
Datei für beide Plugins. „2 Stunden am Stück" sind hier acht Zeitscheiben,
und `IN` und `REST` zählen wie bisher in Minuten. Bei der Regelart *die N
günstigsten Einzelstunden* wird weiterhin auf **volle** Stunden gemittelt:
sonst schaltete die Wallbox im Viertelstundentakt an und aus.

## Lizenz

MIT — siehe `LICENSE`.
