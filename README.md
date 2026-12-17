# Backend-Tools für REDAXO 6

Strukturbaum mit Suche und Kontextmenü, Zeitsteuerung für Blöcke, Anpassungen der Navigation, Sortierung im
Medienpool, Artikel-Metadaten in einem eigenen Reiter, Vorschau in Gerätegrößen und Informationen zum System. Jede Funktion ist einzeln schaltbar.

Einstellungen (`be_tools` / `config`), Rechte und die Spalte `rex_article_slice.bet_slicetimer` sind dieselben wie unter
REDAXO 5.

Entfallen: Link zum Frontend (in REDAXO 6 enthalten), Bildzuschnitt-Vorgaben, Community-Menüblock und
structure_tweaks-Anbindung.

Enthält [Wunderbaum](https://github.com/mar10/wunderbaum) 0.15.0 (MIT, siehe `assets/wunderbaum/LICENSE`).

## Eigene Reiter aus anderen Addons

Ein anderes Addon kann in be_tools einen Reiter mit Unterseiten einsetzen; in REDAXO 5 ging das über `be_tools/_mein_addon` in der `package.yml`. In REDAXO 6 gehört das in `boot()` dieses Addons:

```php
if (Core::isBackend() && Core::getUser()?->admin) {
    Extension::register('PAGES_PREPARED', function (ExtensionPoint $ep): void {
        $beTools = $ep->subject['be_tools'] ?? null;
        $beTools?->addSubpage(new Page('mein_addon', 'Mein Addon')
            ->setSubPath($this->getPath('pages/index.php'))
            ->addSubpage(new Page('settings', 'Einstellungen')->setSubPath($this->getPath('pages/settings.php')))
            ->addSubpage(new Page('docs', 'Dokumentation')->setSubPath($this->getPath('pages/docs.php'))));
    });
}
```

`pages/index.php` ruft `Controller::includeCurrentPageSubPath()` auf.
