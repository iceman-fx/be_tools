# Changelog

## 2.0.0-beta.8

- Strukturbaum: Der Pfeil-Button im eingeklappten Baum sitzt jetzt mittig.

## 2.0.0-beta.7

- Strukturbaum: Offline-Artikel in der Gefahrenfarbe des Cores (wie unter REDAXO 5 rot), das Symbol steht vor dem Namen und bleibt auch bei langen Namen sichtbar.
- Strukturbaum: Leertaste klappt Kategorien auf und zu; nach Enter und dem Laden der Seite liegt der Fokus wieder im Baum. Die Tasten stehen in der Hilfe.

## 2.0.0-beta.6

- Strukturbaum: Startartikel nicht mehr fett, Offline-Artikel nicht mehr kursiv und blass, stattdessen ein Symbol mit Text für Screenreader (nicht nur über Farbe erkennbar).
- Strukturbaum: höhere Zeilen (28 statt 22 Pixel).
- Strukturbaum: nach dem Schließen des Kontextmenüs mit Esc bleibt der Fokus im Baum.

## 2.0.0-beta.5

- Angepasst an die neue Versionsverwaltung von REDAXO 6 (Arbeitsversion wird veröffentlicht): Die Vorschau brach den Editor mit einem Fehler ab.
- Vorschau und Strukturbaum zeigen die Arbeitsversion nur, wenn sie unveröffentlichte Änderungen hat.
- Zeitsteuerung: wird in der Arbeitsversion gesetzt und gilt nach dem Veröffentlichen.
- Mehr Abstand in den Einstellungen.

## 2.0.0-beta.4

- Neu (abschaltbar, Standard aus): Reiter mit Vorschau der Website in Gerätegrößen, als Ersatz für mf_responsive_preview. Er zeigt die gewählte Version des Artikels (Arbeits- oder Liveversion).

## 2.0.0-beta.3

- Neu (abschaltbar, Standard aus): Artikel-Metadaten in einem eigenen Reiter, wie in structure_tweaks.

## 2.0.0-beta.2

- Sicherheit: Die Zeitsteuerung eines Blocks der Live-Version verlangt bei aktiver Arbeitsversion das Recht `version[live_version]`.
- Das Speichern ist gesperrt, solange die Zeitsteuerung abgeschaltet ist.

## 2.0.0-beta.1

Erste Beta für REDAXO 6, Portierung der REDAXO-5-Version. Fasst die Teststände 2.0.0 bis 2.0.5 zusammen.

- Strukturbaum mit Wunderbaum statt jsTree: Suche, Kontextmenü mit Symbolen, Symbole je Artikeltyp, Ast-Linien.
- Schmale Navigation und Sidebar, einklappbare Menüblöcke, „Nach oben“.
- Medienpool-Sortierung und Zeitsteuerung für Blöcke, Datenbankspalte und Einstellungen wie unter REDAXO 5.
- „Informationen“ als Reiter im Bereich „System“.
- Einstellungen zweispaltig mit Schaltern; andere Addons können eigene Reiter einsetzen.
- Entfallen: „Link zum Frontend“, Zuschnitt-Vorgaben, eigenes Darkmode-CSS, Community-Navigation, „Navigation fixieren“ (in REDAXO 6 eingebaut).
