<?php

namespace IcemanFx\BeTools;

use IcemanFx\BeTools\Slicetimer\SliceUi;
use IcemanFx\BeTools\Slicetimer\Timer;
use IcemanFx\BeTools\Tree\TreeApi;
use Override;
use Redaxo\Core\Addon\Addon;
use Redaxo\Core\Backend\Controller;
use Redaxo\Core\Backend\MainPage;
use Redaxo\Core\Backend\Page;
use Redaxo\Core\Content\ExtensionPoint\SliceOutput;
use Redaxo\Core\Content\ExtensionPoint\SlicePreview;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Column;
use Redaxo\Core\Database\Table;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\ExtensionPoint\ExtensionLevel;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Http\Request;
use Redaxo\Core\MediaPool\ExtensionPoint\MediaListQuery;
use Redaxo\Core\Security\Permission;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Asset;

final class BeToolsAddon extends Addon
{
    public const string PERM = 'be_tools[]';
    public const string PERM_ADMIN = 'be_tools[admin]';
    public const string PERM_TIMER = 'be_tools[slicetimer]';

    #[Override]
    public function boot(): void
    {
        $settings = new Settings();

        // im Frontend wird nur die Zeitsteuerung gebraucht; die Prüfung läuft bei jedem Aufruf, auch aus dem Cache
        if (!Core::isBackend()) {
            if ($settings->bool('be_slicetimer')) {
                Extension::register(SliceOutput::class, static fn (SliceOutput $ep): string => Timer::isHidden($ep->slice, $settings)
                    ? ''
                    : (string) $ep->subject);
            }

            return;
        }

        foreach ([self::PERM, self::PERM_ADMIN, self::PERM_TIMER] as $perm) {
            Permission::register($perm);
        }
        if (!Core::getUser()) {
            return;
        }

        if ($settings->bool('be_mediapool_usesort')) {
            $sort = $settings->choice('be_mediapool_sort');
            Extension::register(MediaListQuery::class, static fn (MediaListQuery $ep): string => MediaSort::apply((string) $ep->subject, $sort));
        }

        if ($settings->bool('be_slicetimer')) {
            Extension::register(SlicePreview::class, static fn (SlicePreview $ep): string => SliceUi::panel($ep->slice, $settings) . $ep->subject);
        }

        if ($settings->bool('be_metatab')) {
            MetaTab::register($this->getPath('pages/content.metainfo.php'));
        }

        if ($settings->bool('be_preview')) {
            PreviewTab::register($this->getPath('pages/content.preview.php'));
        }

        // wie unter REDAXO 5 ein Reiter im Bereich "System", nur für Administratoren
        if ($settings->bool('be_sysinfo') && Core::requireUser()->admin) {
            Extension::register('PAGES_PREPARED', function (ExtensionPoint $ep): void {
                $pages = $ep->subject;
                ($pages['system'] ?? null)?->addSubpage(new Page('informations', 'Informationen')->setSubPath($this->getPath('pages/info.php')));
            });
        }

        // Andere Addons hängen eigene Reiter bei PAGES_PREPARED an; "Hilfe" bleibt trotzdem der letzte
        Extension::register('PAGES_PREPARED', function (ExtensionPoint $ep): void {
            $page = $ep->subject[$this->name] ?? null;
            $subpages = $page?->getSubpages() ?? [];
            if ($help = $subpages['help'] ?? null) {
                unset($subpages['help']);
                $page->setSubpages($subpages + ['help' => $help]);
            }
        }, ExtensionLevel::Late);

        $this->addAssets($settings);
    }

    #[Override]
    public function getPages(): iterable
    {
        $page = new MainPage('addons', $this->name, 'Backend-Tools')
            ->setPath($this->getPath('pages/index.php'))
            ->setRequiredPermissions(self::PERM)
            ->setIcon('rex-icon fa-wrench')
            ->addSubpage(new Page('settings', 'Einstellungen')->setSubPath($this->getPath('pages/settings.php')));

        $page->addSubpage(new Page('help', 'Hilfe')->setSubPath($this->getPath('pages/help.php'))->setItemAttr('data-align', 'end'));

        yield $page;
    }

    #[Override]
    public function install(): void
    {
        // Spalte und Format wie unter REDAXO 5
        Table::get('rex_article_slice')
            ->ensureColumn(new Column('bet_slicetimer', 'text', true))
            ->alter();
    }

    private function addAssets(Settings $settings): void
    {
        $page = explode('/', Request::request('page', 'string'))[0];
        // in den Popups (Medienpool, Linkmap) bleibt das Backend, wie es ist
        $popup = in_array($page, ['mediapool', 'linkmap'], true) && Request::request('opener_input_field', 'string');

        Asset::addCssFile($this->getAssetsUrl('be_tools.css'));
        Asset::addJsFile($this->getAssetsUrl('be_tools.js'));

        if ('content' === $page && $settings->bool('be_preview')) {
            Asset::addJsFile($this->getAssetsUrl('preview.js'));
        }

        $tree = null;
        $position = $settings->choice('be_tree');
        $structure = in_array($page, ['', 'structure', 'content'], true);
        if ('none' !== $position && !$popup && 'linkmap' !== $page
            && ($structure || !$settings->bool('be_tree_onlystructure'))
            && Core::requireUser()->getComplexPerm('structure')->hasStructurePerm()) {
            Asset::addCssFile($this->getAssetsUrl('wunderbaum/wunderbaum.css'));
            Asset::addJsFile($this->getAssetsUrl('wunderbaum/wunderbaum.umd.min.js'));
            Asset::addJsFile($this->getAssetsUrl('tree.js'));
            $tree = [
                'api' => TreeApi::getUrlParams()['rex-api-call'],
                'position' => $position,
                'fixed' => $settings->bool('be_fixtree'),
                'search' => $settings->bool('be_tree_search'),
                'menu' => $settings->bool('be_tree_menu'),
                'short' => $settings->bool('be_tree_shortnames'),
                'showId' => $settings->bool('be_tree_showid'),
                'active' => $settings->bool('be_tree_activemode'),
                'persist' => $settings->bool('be_tree_persist'),
            ];
        }

        $collapse = [];
        if ($settings->bool('be_collapse_addons')) {
            $collapse[] = I18n::msg('navigation_addons');
        }
        if ($settings->bool('be_collapse_yformmanager')) {
            $collapse[] = I18n::msg('navigation_yform_manager');
        }

        Asset::setJsProperty('be_tools', [
            'minNav' => $settings->bool('be_minnav'),
            'minSidebar' => $settings->bool('be_minsidebar'),
            'gotoTop' => $settings->bool('be_gototop'),
            'collapse' => $collapse,
            'tree' => $tree,
        ]);
    }
}
