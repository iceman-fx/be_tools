<?php

namespace IcemanFx\BeTools;

use Redaxo\Core\Backend\Page;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\ArticleRevision;
use Redaxo\Core\Core;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Security\ContentSecurityPolicy;

use function Redaxo\Core\View\escape;

/**
 * Reiter im Artikel, der die Website in Gerätegrößen zeigt (wie mf_responsive_preview). Er zeigt die Arbeitsversion, wenn
 * sie unveröffentlichte Änderungen hat, sonst die Live-Version. Das Fenster baut assets/preview.js.
 */
final class PreviewTab
{
    private const string MARKER = '__be_tools_preview_url__';
    private const string LABEL = 'Vorschau in Gerätegrößen';

    public static function register(string $pagePath): void
    {
        Extension::register('PAGES_PREPARED', static function (ExtensionPoint $ep) use ($pagePath): void {
            ($ep->subject['content'] ?? null)?->addSubpage(new Page('preview', ' ')
                ->setSubPath($pagePath)
                ->setHref('#')
                ->setIcon('rex-icon fa-mobile-screen-button')
                ->setLinkAttr('title', self::LABEL)
                ->setLinkAttr('aria-label', self::LABEL)
                ->setLinkAttr('data-bet-preview', self::MARKER));
        });

        // die Adresse erst am Ende einsetzen: welche Version gilt, kann sich im selben Aufruf noch ändern
        Extension::register('OUTPUT_FILTER', static function (ExtensionPoint $ep): string {
            $output = (string) $ep->subject;
            if (!str_contains($output, self::MARKER)) {
                return $output;
            }

            return str_replace(self::MARKER, escape(self::url()), $output);
        });
    }

    private static function url(): string
    {
        $article = Article::get(Request::request('article_id', 'int'), Request::request('language', 'int') ?: null);
        if (!$article) {
            return '';
        }
        // die Arbeitsversion nur, wenn sie unveröffentlichte Änderungen hat; sonst ist die Live-Version dasselbe
        $work = Core::getConfig('article_work_version', false)
            && [] !== ArticleRevision::findChanged($article->languageId, $article->id);
        $url = Url::article($article->id, $article->languageId, $work ? ['rex_version' => ArticleRevision::WORK] : []);

        // liegt der Artikel auf einer anderen Domain, muss die Richtlinie des Backends den Rahmen erlauben
        if (preg_match('@^https?://[^/?#]+@i', $url, $origin)) {
            ContentSecurityPolicy::backend()->add('frame-src', $origin[0]);
        }

        return $url;
    }
}
