<?php

namespace IcemanFx\BeTools;

use Redaxo\Core\Backend\Page;
use Redaxo\Core\Content\ExtensionPoint\ContentPageSidebar;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\ExtensionPoint\ExtensionLevel;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Http\Request;
use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Html;

/**
 * Die Artikel-Metadaten in einem eigenen Reiter (wie in structure_tweaks). Das Formular erzeugt und speichert weiterhin
 * der Core; hier wird es nur aus der Seitenspalte in den Reiter gesetzt. Erstellt, geändert und Status bleiben rechts.
 */
final class MetaTab
{
    private const string MARKER = '<!--be_tools_metainfo-->';
    /** Der Rahmen, den der Core um sein Formular legt. Findet sich der nicht mehr, bleibt alles, wie es ist. */
    private const string FORM = '~<div id="rex-page-sidebar-metainfo">.*?</form>\s*</div>~s';

    private static string $form = '';

    public static function register(string $pagePath): void
    {
        Extension::register('PAGES_PREPARED', static function (ExtensionPoint $ep) use ($pagePath): void {
            ($ep->subject['content'] ?? null)?->addSubpage(new Page('metainfo', 'Metadaten')->setSubPath($pagePath)->setIcon('rex-icon rex-icon-metainfo'));
        });

        // früh, damit das Formular herausgelöst ist, bevor andere Addons die Seitenspalte ergänzen
        Extension::register(ContentPageSidebar::class, static function (ContentPageSidebar $ep): string {
            $subject = (string) $ep->subject;
            if (!preg_match(self::FORM, $subject, $match)) {
                return $subject;
            }
            self::$form = $match[0];

            return str_replace($match[0], '', $subject);
        }, ExtensionLevel::Early);

        // der Reiter wird vor der Seitenspalte ausgegeben, das Formular kommt deshalb erst am Ende an seinen Platz
        Extension::register('OUTPUT_FILTER', static function (ExtensionPoint $ep): string {
            $output = (string) $ep->subject;
            if ('content/metainfo' !== Request::request('page', 'string') || !str_contains($output, self::MARKER)) {
                return $output;
            }
            $body = self::$form ?: '<p>Das Formular steht in dieser REDAXO-Version weiterhin in der Seitenspalte.</p>';

            return str_replace(self::MARKER, new Section('Metadaten', body: Html::raw($body))->render(), $output);
        });
    }

    public static function marker(): string
    {
        return self::MARKER;
    }
}
