<?php
/*
	Redaxo-Addon Backend-Tools
	Reiter im Artikel: Metadaten und Vorschau in Gerätegrößen
	v1.10.1
	by Falko Müller @ 2026
*/

class be_tools_tabs
{
	const MARKER_PREVIEW = '__be_tools_preview_url__';


	//Metadaten in einen eigenen Reiter legen (wie structure_tweaks)
	public static function initMetaTab()
	{	if (!self::metaTabPossible()) { return; }

		//Formular aus der Sidebar entfernen: Erstellt, geändert und Status bleiben dort stehen
		rex_extension::register('STRUCTURE_CONTENT_SIDEBAR', function (rex_extension_point $ep) {
			$subject = (string) $ep->getSubject();
			$new = preg_replace('~<div id="rex-page-sidebar-metainfo"[^>]*>.*?</form>\s*</div>~s', '', $subject, 1);
			return ($new !== null) ? $new : $subject;		//findet sich das Formular nicht mehr, bleibt alles wie es ist
		}, rex_extension::LATE);

		rex_extension::register('PAGES_PREPARED', function () {
			$page = new rex_be_page('metainfo', rex_i18n::msg('metadata'));
			$page->setSubPath(rex_path::addon('be_tools', 'pages/content.metainfo.php'));
			$page->setIcon('rex-icon rex-icon-metainfo');
			$content = rex_be_controller::getPageObject('content');
			if ($content) { $content->addSubpage($page); }
		});
	}


	//Gibt es einen Grund, den Reiter nicht anzulegen? (anderes Addon legt ihn schon an, Metainfo fehlt)
	public static function metaTabPossible()
	{	if (!rex_addon::get('metainfo')->isAvailable() || !rex_plugin::get('structure', 'content')->isAvailable()) { return false; }
		return !self::structureTweaksHasMetaTab();
	}

	public static function structureTweaksHasMetaTab()
	{	$st = rex_addon::get('structure_tweaks');
		return ($st->isAvailable() && $st->getConfig('move_meta_info_to_tab'));
	}

	public static function previewAddonActive()
	{	return rex_addon::get('mf_responsive_preview')->isAvailable();
	}


	//Reiter "Vorschau in Gerätegrößen"
	public static function initPreview()
	{	$title = rex_i18n::msg('a1510_preview_title');

		rex_extension::register('PAGES_PREPARED', function () use ($title) {
			$page = new rex_be_page('preview', ' ');
			$page->setSubPath(rex_path::addon('be_tools', 'pages/content.preview.php'));
			$page->setHref('#');
			$page->setIcon('rex-icon fa-mobile');
			$page->setLinkAttr('title', $title);
			$page->setLinkAttr('aria-label', $title);
			$page->setLinkAttr('data-bet-preview', self::MARKER_PREVIEW);
			$content = rex_be_controller::getPageObject('content');
			if ($content) { $content->addSubpage($page); }
		});

		//die Adresse erst am Ende einsetzen: welche Version gilt, steht erst dann fest
		rex_extension::register('OUTPUT_FILTER', function (rex_extension_point $ep) {
			$output = (string) $ep->getSubject();
			if (strpos($output, self::MARKER_PREVIEW) === false) { return $output; }
			return str_replace(self::MARKER_PREVIEW, rex_escape(self::previewUrl()), $output);
		});

		rex_view::addCssFile(rex_addon::get('be_tools')->getAssetsUrl('style-preview.css'));
		rex_view::addJsFile(rex_addon::get('be_tools')->getAssetsUrl('script-preview.js'));
	}


	//Adresse des Artikels; in der Arbeitsversion mit rex_version=1, sonst die Live-Version
	public static function previewUrl()
	{	$articleId = rex_request('article_id', 'int');
		$clang = rex_request('clang', 'int');
		if (!rex_clang::exists($clang)) { $clang = rex_clang::getStartId(); }

		$article = rex_article::get($articleId, $clang);
		if (!$article) { return ''; }

		$params = [];
		if (class_exists('rex_article_revision') && rex_article_revision::getSessionArticleRevision($articleId) === rex_article_revision::WORK):
			$params['rex_version'] = rex_article_revision::WORK;
		endif;

		return rex_getUrl($articleId, $clang, $params, '&');
	}
}
?>
