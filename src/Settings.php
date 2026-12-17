<?php

namespace IcemanFx\BeTools;

/**
 * Die Einstellungen, gespeichert wie unter REDAXO 5: Namensraum be_tools, Schlüssel "config", Schalter als
 * "checked" oder leer. Werte, die diese Version nicht kennt, bleiben erhalten.
 */
final class Settings
{
    public const array SWITCHES = [
        'be_gototop', 'be_minnav', 'be_minsidebar', 'be_collapse_addons', 'be_collapse_yformmanager',
        'be_tree_menu', 'be_tree_shortnames', 'be_tree_showid', 'be_tree_onlystructure', 'be_tree_activemode', 'be_tree_persist',
        'be_tree_search', 'be_fixtree', 'be_metatab', 'be_preview', 'be_mediapool_usesort', 'be_slicetimer', 'be_slicetimer_workversion', 'be_sysinfo',
    ];

    public const array CHOICES = [
        'be_tree' => ['none' => 'nicht anzeigen', 'left' => 'links', 'right' => 'rechts', 'top' => 'oben'],
        'be_mediapool_sort' => [
            'name|asc' => 'Dateiname aufsteigend', 'name|desc' => 'Dateiname absteigend',
            'createdate|asc' => 'Erstellt, älteste zuerst', 'createdate|desc' => 'Erstellt, neueste zuerst',
            'updatedate|asc' => 'Geändert, älteste zuerst', 'updatedate|desc' => 'Geändert, neueste zuerst',
        ],
        'be_slicetimer_infoblock' => ['' => 'immer anzeigen', 'isnotvisible' => 'nur wenn der Block gerade unsichtbar ist', 'none' => 'nie anzeigen'],
    ];

    private const array DEFAULTS = [
        'be_gototop' => 'checked', 'be_tree' => 'left', 'be_tree_menu' => 'checked',
        'be_tree_onlystructure' => 'checked', 'be_tree_activemode' => 'checked', 'be_tree_persist' => 'checked',
        'be_tree_search' => 'checked', 'be_fixtree' => 'checked', 'be_mediapool_sort' => 'name|asc',
    ];

    /** @var array<string, mixed> */
    private array $values;

    public function __construct()
    {
        $stored = BeToolsAddon::instance()->getConfig('config');
        $this->values = (is_array($stored) ? $stored : []) + self::DEFAULTS;
    }

    public function bool(string $key): bool
    {
        return 'checked' === ($this->values[$key] ?? '');
    }

    /** Liefert nur erlaubte Werte, sonst den ersten der Auswahl. */
    public function choice(string $key): string
    {
        $value = $this->values[$key] ?? '';
        $allowed = array_keys(self::CHOICES[$key]);

        return in_array($value, $allowed, true) ? (string) $value : (string) $allowed[0];
    }

    /** @param array<array-key, mixed> $input Formulardaten */
    public function save(array $input): void
    {
        foreach (self::SWITCHES as $key) {
            $this->values[$key] = 'checked' === ($input[$key] ?? '') ? 'checked' : '';
        }
        foreach (self::CHOICES as $key => $choices) {
            $value = is_string($input[$key] ?? null) ? $input[$key] : '';
            $this->values[$key] = array_key_exists($value, $choices) ? $value : (string) array_key_first($choices);
        }
        BeToolsAddon::instance()->setConfig('config', $this->values);
    }
}
