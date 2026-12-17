<?php

use IcemanFx\BeTools\SystemInfo;
use Redaxo\Core\Core;
use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Html;

use function Redaxo\Core\View\escape;

if (!Core::requireUser()->admin) {
    return;
}

foreach (SystemInfo::sections() as $title => $entries) {
    $rows = '';
    foreach ($entries as [$label, $count, $notes]) {
        $rows .= '<tr><th>' . escape($label) . '</th><td>' . $count . '</td></tr>';
        if ($notes) {
            $rows .= '<tr><th></th><td>' . implode('<br>', array_map(static fn (string $note): string => escape($note), $notes)) . '</td></tr>';
        }
    }
    echo new Section($title, body: Html::raw('<table class="rex-table bet-info"><tbody>' . $rows . '</tbody></table>'))->render();
}
