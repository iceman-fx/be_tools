<?php
/*
	Redaxo-Addon Backend-Tools
	Basisklasse
	v1.9.0
	by Falko Müller @ 2018-2024
*/

class be_tools
{
    public function __construct()
    {
    }


	//Config des Addons auslesen
    public static function getConfig($sKey=null)
	{	global $a1510_mypage;
	
        $aConfig = rex_addon::get($a1510_mypage)->getConfig('config');
	        if ($sKey != ""):
				return (isset($aConfig[$sKey])) ? $aConfig[$sKey] : null;
			endif;
        return $aConfig;
    }


	//Gespeicherte bzw. gesendete Werte auf erlaubte Werte begrenzen (unbekannte Schlüssel bleiben erhalten)
	public static function sanitizeConfig($config)
	{	$config = is_array($config) ? $config : [];
		
		$switches = ['be_hplink', 'be_gototop', 'be_minnav', 'be_minsidebar', 'be_collapse_addons', 'be_collapse_ycom', 'be_collapse_yformmanager',
					'be_tree_menu', 'be_tree_shortnames', 'be_tree_showid', 'be_tree_onlystructure', 'be_tree_activemode', 'be_tree_persist',
					'be_mediapool_usesort', 'be_slicetimer', 'be_slicetimer_workversion', 'be_metatab', 'be_preview'];
		$choices = [
			'be_tree'					=> ['none', 'top', 'left', 'right'],
			'be_mediapool_sort'			=> ['name|asc', 'name|desc', 'createdate|asc', 'createdate|desc', 'updatedate|asc', 'updatedate|desc'],
			'be_slicetimer_infoblock'	=> ['', 'isnotvisible', 'none'],
		];
		
		foreach ($switches as $key):
			if (isset($config[$key]) && $config[$key] !== 'checked') { $config[$key] = ''; }
		endforeach;
		foreach ($choices as $key => $allowed):
			if (isset($config[$key]) && !in_array($config[$key], $allowed, true)) { $config[$key] = ''; }
		endforeach;
		
		return $config;
	}
	
}
?>