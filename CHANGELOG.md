# Backend-Tools

## Changelog
<b>Version 1.10.1</b>
- Fehler behoben: Reiter "Metadaten" wurde bei älteren REDAXO-Versionen außerhalb des Layouts dargestellt

<b>Version 1.10.0</b>
- Neu: Reiter "Metadaten" im Artikel (statt Sidebar, wie bei structure_tweaks); legt keinen zweiten an, wenn structure_tweaks ihn schon anlegt
- Neu: Reiter "Vorschau in Gerätegrößen" (Smartphone, Tablet, Laptop, Desktop, XL, frei einstellbar); zeigt die Arbeitsversion, wenn sie gerade bearbeitet wird, sonst die Live-Version
- Neu: Hinweis in den Einstellungen, wenn structure_tweaks oder mf_responsive_preview parallel aktiv sind
- Beide Funktionen sind standardmäßig aus und lassen sich unter "Konfiguration Artikelseite" einschalten

<b>Version 1.9.4</b>
- Sicherheit: Namen im Strukturbaum werden maskiert
- Sicherheit: Zeitsteuerung speichert nur mit CSRF-Token, Recht und Zugriff auf den Block
- Sicherheit: Einstellungen mit CSRF-Token, nur erlaubte Werte
- Sicherheit: Medienpool-Sortierung nur mit erlaubten Werten in der Abfrage
- Fehler behoben: Kürzen von Namen mit Umlauten, Status-Erkennung im Baum, mehrere structure_tweaks je Kategorie, Zeitsteuerung bei ?rex_version=1
- Ungenutzte Reste des Bildzuschnitts entfernt

<b>Version 1.9.3</b>
- Codeoptimierungen
- Optimierung des Buttons für Zeitsteuerung

<b>Version 1.9.2</b>
- Optimierung der Sidebar-Minimierung für Sprachen >= 4

<b>Version 1.9.1.1</b>
- Workaround für FOR-Trick https://friendsofredaxo.github.io/tricks/backend/be_navi

<b>Version 1.9.1</b>
- Addon-Nav, Community-Nav & Tabellen-Nav einklappbar (https://friendsofredaxo.github.io/tricks/backend/backend_snippets#navhide)
- Englische Übersetzung hinzugefügt (Danke an T.Skerbis)

<b>Version 1.9</b>
- Zeitgesteuertes Ein-/Ausblenden für Modulblöcke

<b>Version 1.8.1</b>
- Anpassung für Redaxo 5.16 (Icons)

<b>Version 1.8.0</b>
- Medienpool-Sortierung änderbar

<b>Version 1.7.9</b>
- "nach oben"-Button zeitiger einblenden

<b>Version 1.7.8</b>
- PHP8.1 Anpassungen

<b>Version 1.7.7</b>
- fix Reloadschleife bei Wechsel der Clang-Prio

<b>Version 1.7.6</b>
- fix PHP8.1 Deprecation-Info
- Mini-Plugin zur Ausgabe der Anzahl der im CMS hinterlegten Strukturen 

<b>Version 1.7.5</b>
- Option zum Einblenden eines "nach oben"-Buttons

<b>Version 1.7.4</b>
- Korrektur DarkMode

<b>Version 1.7.3</b>
- DarkMode für manuelle Theme-Auswahl hinzugefügt

<b>Version 1.7.2</b>
- Korrektur DarkMode

<b>Version 1.7.1</b>
- Designanpassungen
- Korrektur Sidebar-DarkMode

<b>Version 1.7</b>
- Anpassung für Redaxo 5.13
- Anpassung für DarkMode
- Anpassung Design Contextmenü

<b>Version 1.6</b>
- Optimierung Minimierung Redaxo-Sidebar
- Anbindung StructureTweaks-Addon
- Anbindung Redaxo-Benutzerrechte (Kategorien/Mountpoints, Optionen)
- Anpassung Design an Redaxo 5.12

<b>Version 1.5.4</b>
- Option zum Minimieren der Redaxo-Sidebar

<b>Version 1.5.3</b>
- Korrektur mobile Darstellung

<b>Version 1.5.2</b>
- Bugfixing Javascript

<b>Version 1.5.1</b>
- Optimierung Cookielaufzeit und PHP-Notices
- Anpassung Contextmenü für Rex5.10

<b>Version 1.5</b>
- RexTree auch rechts platzierbar
- Anpassung für Redaxo 5.9 Installer-URLs

<b>Version 1.4.9</b>
- Bug-Fixing (ActiveMode & Benutzerberechtigungen)
- Designanpassungen

<b>Version 1.4.8</b>
- Bug-Fixing (fehlerhafter Ajax-Aufruf bei doppeltem rex-api-call in der URL)

<b>Version 1.4.7</b>
- Bug-Fixing (fehlerhafter Ajax-Aufruf nach Slice-Edit)

<b>Version 1.4.6</b>
- Benutzerrechte im Contextmenü berücksichtigen

<b>Version 1.4.5</b>
- Contextmenü für rexTree-Einträge
- Umstellung rexTree auf Nachladen des Baumes per Ajax

<b>Version 1.4</b>
- minimierte Redaxo-Hauptnavigation temporär fixierbar
- Bug-Fixing (Kategorieberechtigung beachten)

<b>Version 1.3.4</b>
- Codeoptimierung

<b>Version 1.3.3</b>
- Workaround für Icon des Aufgaben-Addons
- Farbanpassung rexTree-Hintergrund

<b>Version 1.3.2</b>
- Workaround für Icon des Watson-Addons

<b>Version 1.3.1</b>
- Workaround für Icon des CK5-Addons

<b>Version 1.3</b>
- Option zum Minimieren der Redaxo-Hauptnavigation

<b>Version 1.2</b>
- Codeoptimierung rexTree

<b>Version 1.1</b>
- Designoptimierung
- Anpassung für mehrsprachige Seiten

<b>Version 1.0</b>
- Adaptierung der letzten Rex4-Version von rexTree für Redaxo 5