<?php

namespace IcemanFx\BeTools\Tree;

use Redaxo\Core\ApiFunction\ApiFunction;
use Redaxo\Core\ApiFunction\AsApiFunction;
use Redaxo\Core\ApiFunction\Exception\ApiFunctionException;
use Redaxo\Core\ApiFunction\Result;
use Redaxo\Core\Content\ApiFunction\ArticleDelete;
use Redaxo\Core\Content\ApiFunction\ArticleStatusChange;
use Redaxo\Core\Content\ApiFunction\CategoryDelete;
use Redaxo\Core\Content\ApiFunction\CategoryStatusChange;
use Redaxo\Core\Core;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Response;
use Redaxo\Core\Language\Language;
use Redaxo\Core\Translation\I18n;

/** Liefert die Daten des Strukturbaums (nur lesend, nur für angemeldete Backend-Benutzer). */
#[AsApiFunction('be_tools_tree')]
final class TreeApi extends ApiFunction
{
    protected bool $requiresCsrfProtection = false;

    public function execute(): Result
    {
        $user = Core::requireUser();
        $allowed = static fn (int $id): bool => 1 === Language::count() || $user->getComplexPerm('language')->hasPerm($id);
        // ohne Angabe: die Startsprache, ohne Recht darauf die erste erlaubte (wie in der Strukturverwaltung)
        $languageId = Request::request('language', 'int')
            ?: (array_values(array_filter([Language::getStartId(), ...Language::getAllIds()], $allowed))[0] ?? 0);
        if (!$user->getComplexPerm('structure')->hasStructurePerm()
            || !Language::exists($languageId)
            || !$allowed($languageId)) {
            throw new ApiFunctionException(I18n::msg('no_rights_to_this_function'));
        }

        // Status und Löschen laufen über die Funktionen des Cores samt deren Token und Rechteprüfung
        Response::cleanOutputBuffers();
        Response::sendJson([
            'language' => $languageId,
            'actions' => [
                'catStatus' => CategoryStatusChange::getUrlParams(),
                'artStatus' => ArticleStatusChange::getUrlParams(),
                'catDelete' => CategoryDelete::getUrlParams(),
                'artDelete' => ArticleDelete::getUrlParams(),
            ],
            'nodes' => (new TreeData($languageId))->nodes(),
        ]);
        exit;
    }
}
