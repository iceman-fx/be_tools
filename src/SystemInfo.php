<?php

namespace IcemanFx\BeTools;

use Redaxo\Core\Addon\Addon;
use Redaxo\Core\Content\Module;
use Redaxo\Core\Content\Template;
use Redaxo\Core\Cronjob\CronjobManager;
use Redaxo\Core\Cronjob\CronjobRegistry;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Database\Table;
use Redaxo\Core\Language\Language;

/**
 * Die Zahlen des Reiters "Informationen", im Umfang der REDAXO-5-Version. Artikel und Kategorien zählen wie dort
 * je Sprache. Templates, Module, Addons und Cronjobs stehen in REDAXO 6 im Code statt in der Datenbank.
 */
final class SystemInfo
{
    /** @return array<string, list<array{string, int, list<string>}>> Box => Zeilen aus Bezeichnung, Anzahl, Zusätzen */
    public static function sections(): array
    {
        [$articles, $offline] = self::sql('SELECT COUNT(*) total, COUNT(CASE WHEN status = 0 THEN 1 END) part FROM rex_article_translation');
        $notes = self::note('davon derzeit offline', $offline);
        if (Table::get('rex_article')->hasColumn('yrewrite_url_type')) {
            [, $redirects] = self::sql("SELECT COUNT(*) total, COUNT(CASE WHEN yrewrite_url_type LIKE 'REDIRECTION%' AND yrewrite_redirection <> '' THEN 1 END) part FROM rex_article");
            array_push($notes, ...self::note('davon als Umleitung', $redirects));
        }
        $languages = Language::count();
        $content = [['Artikel' . ($languages > 1 ? ' (' . $languages . ' Sprachen)' : ''), $articles, $notes]];

        // der Status einer Kategorie ist der ihres Startartikels
        [$categories, $offline] = self::sql('SELECT COUNT(*) total, COUNT(CASE WHEN t.status = 0 THEN 1 END) part FROM rex_category c INNER JOIN rex_article_translation t ON t.article_id = c.id');
        $content[] = ['Kategorien', $categories, self::note('davon derzeit offline', $offline)];
        $content[] = ['Medien', self::sql('SELECT COUNT(*) total, 0 part FROM rex_media')[0], []];
        if (Table::get('rex_forcal_entries')->exists()) {
            [$entries, $offline] = self::sql('SELECT COUNT(*) total, COUNT(CASE WHEN status = 0 THEN 1 END) part FROM rex_forcal_entries');
            $content[] = ['Kalendertermine', $entries, self::note('davon derzeit offline', $offline)];
        }

        [$users, $offline] = self::sql('SELECT COUNT(*) total, COUNT(CASE WHEN status = 0 THEN 1 END) part FROM rex_user');
        $system = [
            ['Templates', count(Template::getAll()), []],
            ['Module', count(Module::getAll()), []],
            ['Benutzer', $users, self::note('davon derzeit offline', $offline)],
            ['Addons', count(Addon::getAll()), []],
        ];

        $cronjobs = array_keys(CronjobRegistry::all());
        if ($cronjobs) {
            $disabled = count(array_filter($cronjobs, static fn (string $name): bool => !CronjobManager::isEnabled($name)));
            $system[] = ['Cronjobs', count($cronjobs), self::note('davon derzeit nicht aktiv', $disabled)];
        }
        if (Table::get('rex_yrewrite_domain')->exists()) {
            $system[] = ['YRewrite Domains', self::sql('SELECT COUNT(*) total, 0 part FROM rex_yrewrite_domain')[0], []];
        }
        if (Table::get('rex_yrewrite_forward')->exists()) {
            [$forwards, $inactive] = self::sql('SELECT COUNT(*) total, COUNT(CASE WHEN status = 0 THEN 1 END) part FROM rex_yrewrite_forward');
            if ($forwards) {
                $system[] = ['YRewrite Weiterleitungen', $forwards, self::note('davon derzeit nicht aktiv', $inactive)];
            }
        }

        return ['Struktur & Inhalte' => $content, 'System' => $system];
    }

    /** @return list<string> */
    private static function note(string $text, int $count): array
    {
        return $count > 0 ? [$text . ': ' . $count] : [];
    }

    /**
     * Abfragen kommen nur aus dieser Klasse.
     *
     * @return array{int, int} gesamt und Teilmenge
     */
    private static function sql(string $query): array
    {
        $sql = Sql::factory();
        $sql->setQuery($query);

        return [(int) $sql->getValue('total'), (int) $sql->getValue('part')];
    }
}
