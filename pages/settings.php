<?php

use IcemanFx\BeTools\Settings;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\Message;

use function Redaxo\Core\View\escape;

$csrf = CsrfToken::factory('be_tools');
$settings = new Settings();

if (Request::post('save', 'bool')) {
    if (!$csrf->isValid()) {
        echo Message::error(I18n::msg('csrf_token_invalid'));
    } else {
        $settings->save(Request::post('cfg', 'array', []));
        echo Message::success('Einstellungen gespeichert. Sie wirken ab dem nächsten Seitenaufruf.');
    }
}

$toggle = static fn (string $key, string $label, string $text, string $class = ''): string => '<label class="bet-row' . $class . '"><span>' . escape($label) . '</span>'
    . '<span class="bet-toggle"><input type="checkbox" name="cfg[' . $key . ']" value="checked"' . ($settings->bool($key) ? ' checked' : '') . '> ' . escape($text) . '</span></label>';
$select = static function (string $key, string $label) use ($settings): string {
    $options = '';
    foreach (Settings::CHOICES[$key] as $value => $text) {
        $options .= '<option value="' . escape($value) . '"' . ($value === $settings->choice($key) ? ' selected' : '') . '>' . escape($text) . '</option>';
    }

    return '<label class="bet-row"><span>' . escape($label) . '</span><select class="rex-input" name="cfg[' . $key . ']">' . $options . '</select></label>';
};
// jede Box hat ihren eigenen Speichern-Knopf; gespeichert wird immer die ganze Seite
$panel = static fn (string $title, string $body): string => new Section(
    $title,
    body: Html::raw($body),
    footer: Html::raw('<button class="rex-button" data-variant="primary" type="submit" name="save" value="1">Speichern</button>'),
)->render();

echo '<form class="bet-settings" method="post" action="' . escape(Url::currentBackendPage()) . '">'
    . $csrf->getHiddenField()
    . '<div class="bet-columns"><div>'
    . $panel('Strukturbaum',
        $select('be_tree', 'Position')
        . $toggle('be_fixtree', 'Fixieren', 'bleibt beim Scrollen stehen (ab Desktopbreite)')
        . $toggle('be_tree_search', 'Suche', 'Suchfeld über dem Baum (Name oder ID)')
        . $toggle('be_tree_onlystructure', 'Nur Struktur', 'nur in Struktur und Inhalt anzeigen')
        . $toggle('be_tree_activemode', 'Aktiver Pfad', 'aktuelle Seite automatisch aufklappen')
        . $toggle('be_tree_persist', 'Zustand merken', 'aufgeklappte Kategorien behalten')
        . $toggle('be_tree_menu', 'Kontextmenü', 'Rechtsklick bzw. Umschalt+F10')
        . $toggle('be_tree_shortnames', 'Kurze Namen', 'lange Namen abschneiden')
        . $toggle('be_tree_showid', 'IDs', 'ID hinter dem Namen zeigen'))
    . $panel('Medienpool',
        $toggle('be_mediapool_usesort', 'Eigene Sortierung', 'Vorgabesortierung ersetzen')
        . $select('be_mediapool_sort', 'Sortierung'))
    . '</div><div>'
    . $panel('Navigation und Seiten',
        $toggle('be_minnav', 'Navigation minimieren', 'nur Symbole, öffnet beim Überfahren')
        . $toggle('be_minsidebar', 'Sidebar minimieren', 'rechte Spalte im Editiermodus, öffnet beim Überfahren')
        . $toggle('be_collapse_addons', 'AddOns einklappen', 'Menüblock „AddOns“ aufklappbar')
        . $toggle('be_collapse_yformmanager', 'Tabellen einklappen', 'Menüblock der YForm-Tabellen aufklappbar')
        . $toggle('be_gototop', 'Nach oben', 'Schaltfläche beim Scrollen', ' bet-group')
        . $toggle('be_metatab', 'Metadaten-Reiter', 'Artikel-Metadaten in eigenem Reiter statt in der rechten Spalte')
        . $toggle('be_preview', 'Vorschau-Reiter', 'Website im Artikel in Gerätegrößen ansehen'))
    . $panel('Zeitsteuerung für Blöcke',
        $toggle('be_slicetimer', 'Aktiv', 'Blöcke zeitgesteuert ausgeben')
        . $toggle('be_slicetimer_workversion', 'Arbeitsversion', 'in der Vorschau alle Blöcke zeigen')
        . $select('be_slicetimer_infoblock', 'Hinweis am Block'))
    . $panel('Informationen', $toggle('be_sysinfo', 'Anzeigen', 'Reiter unter „System“ (nur Administratoren)'))
    . '</div></div></form>';

unset($toggle, $select, $panel);
