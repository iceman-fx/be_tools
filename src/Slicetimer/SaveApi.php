<?php

namespace IcemanFx\BeTools\Slicetimer;

use IcemanFx\BeTools\Settings;
use Redaxo\Core\ApiFunction\ApiFunction;
use Redaxo\Core\ApiFunction\AsApiFunction;
use Redaxo\Core\ApiFunction\Exception\ApiFunctionException;
use Redaxo\Core\ApiFunction\Result;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\ArticleRevision;
use Redaxo\Core\Content\ArticleSlice;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Response;
use Redaxo\Core\Translation\I18n;

/** Speichert die Zeitsteuerung eines Blocks (nur POST mit CSRF-Token). */
#[AsApiFunction('be_tools_slicetimer')]
final class SaveApi extends ApiFunction
{
    public function execute(): Result
    {
        $user = Core::requireUser();
        $sql = Sql::factory();
        $sql->setQuery('SELECT article_id, language_id, module, revision FROM rex_article_slice WHERE id = ?', [Request::post('slice_id', 'int')]);
        $article = 1 === $sql->getRows() ? Article::get($sql->getIntValue('article_id'), $sql->getIntValue('language_id')) : null;

        // alle Rechte richten sich nach dem Block aus der Datenbank, nicht nach Angaben aus dem Formular
        if ('POST' !== Request::server('REQUEST_METHOD', 'string') || !$article
            || !new Settings()->bool('be_slicetimer')
            || !SliceUi::mayEdit($user, (string) $sql->getValue('module'), $sql->getIntValue('revision'))
            || !$user->getComplexPerm('language')->hasPerm($article->languageId)
            || !$user->getComplexPerm('structure')->hasCategoryPerm($article->categoryId)) {
            throw new ApiFunctionException(I18n::msg('no_rights_to_this_function'));
        }

        Timer::save(
            Request::post('slice_id', 'int'),
            1 === Request::post('active', 'int'),
            self::time(Request::post('from', 'string')),
            self::time(Request::post('to', 'string')),
        );

        // sonst kennt der Core die Änderung nicht und bietet kein Veröffentlichen an
        if (ArticleRevision::WORK === $sql->getIntValue('revision')) {
            ArticleRevision::refresh($article->id, $article->languageId);
        }

        Response::cleanOutputBuffers();
        Response::sendJson(['saved' => true]);
        exit;
    }

    private static function time(string $value): int
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);

        return $date ? $date->getTimestamp() : 0;
    }
}
