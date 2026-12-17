<?php

namespace IcemanFx\BeTools\Slicetimer;

use IcemanFx\BeTools\BeToolsAddon;
use IcemanFx\BeTools\Settings;
use Redaxo\Core\Content\ArticleRevision;
use Redaxo\Core\Content\ArticleSlice;
use Redaxo\Core\Core;
use Redaxo\Core\Security\User;

use function Redaxo\Core\View\escape;

/** Hinweis und Formular der Zeitsteuerung im Editiermodus; die Schaltfläche dazu setzt assets/be_tools.js. */
final class SliceUi
{
    /** Wie im Core: bei aktiver Arbeitsversion braucht die Live-Version das Recht `version[live_version]`. */
    public static function mayEdit(User $user, string $moduleKey, int $revision): bool
    {
        if (ArticleRevision::LIVE === $revision && Core::getConfig('article_work_version', false) && !$user->hasPerm('version[live_version]')) {
            return false;
        }

        return ($user->admin || $user->hasPerm(BeToolsAddon::PERM_ADMIN) || $user->hasPerm(BeToolsAddon::PERM_TIMER))
            && $user->getComplexPerm('modules')->hasPerm($moduleKey);
    }

    public static function panel(ArticleSlice $slice, Settings $settings): string
    {
        $timer = Timer::of($slice);
        $info = '';
        $mode = $settings->choice('be_slicetimer_infoblock');
        if ($timer->active && 'none' !== $mode && ('isnotvisible' !== $mode || !$timer->isVisible())) {
            $text = ($timer->from ? ($timer->to ? 'von ' : 'ab ') . date('d.m.Y H:i', $timer->from) . ' Uhr' : '')
                . ($timer->to ? ' bis ' . date('d.m.Y H:i', $timer->to) . ' Uhr' : '');
            $info = '<p class="bet-timer-info' . ($timer->isVisible() ? '' : ' bet-hidden-now') . '"><i class="rex-icon rex-icon-cronjob" aria-hidden="true"></i> '
                . ($timer->isVisible() ? 'Sichtbar ' : 'Derzeit unsichtbar, sichtbar ') . escape(trim($text)) . '</p>';
        }

        if (!self::mayEdit(Core::requireUser(), $slice->moduleKey, $slice->revision)) {
            return $info;
        }

        $value = static fn (int $time): string => $time ? date('Y-m-d\TH:i', $time) : '';
        $hidden = '';
        foreach (SaveApi::getUrlParams() + ['slice_id' => $slice->id] as $name => $content) {
            $hidden .= '<input type="hidden" name="' . escape($name) . '" value="' . escape((string) $content) . '">';
        }

        return $info . '<form class="bet-timer" id="bet-timer-' . $slice->id . '" data-active="' . ($timer->active ? '1' : '0') . '" method="post" action="index.php" hidden>' . $hidden
            . '<label>Sichtbar von <input class="rex-input" type="datetime-local" name="from" value="' . $value($timer->from) . '"></label>'
            . '<label>bis <input class="rex-input" type="datetime-local" name="to" value="' . $value($timer->to) . '"></label>'
            . '<label class="bet-check"><input type="checkbox" name="active" value="1"' . ($timer->active ? ' checked' : '') . '> aktiv</label>'
            . '<button class="rex-button" data-variant="primary" type="submit">Speichern</button>'
            . '<span class="bet-timer-result" role="status"></span></form>';
    }
}
