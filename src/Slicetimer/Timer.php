<?php

namespace IcemanFx\BeTools\Slicetimer;

use IcemanFx\BeTools\Settings;
use Redaxo\Core\Content\ArticleRevision;
use Redaxo\Core\Content\ArticleSlice;
use Redaxo\Core\Database\Sql;

/** Zeitfenster eines Blocks, gespeichert als JSON {status, from, to} in rex_article_slice.bet_slicetimer. */
final class Timer
{
    /** @var array<int, array<int, self>> je Artikel die Blöcke mit Zeitsteuerung */
    private static array $cache = [];

    private function __construct(
        public readonly bool $active,
        public readonly int $from,
        public readonly int $to,
    ) {}

    public static function of(ArticleSlice $slice): self
    {
        if (!isset(self::$cache[$slice->articleId])) {
            self::$cache[$slice->articleId] = [];
            $sql = Sql::factory();
            $rows = $sql->getArray('SELECT id, bet_slicetimer FROM rex_article_slice WHERE article_id = ? AND bet_slicetimer IS NOT NULL', [$slice->articleId]);
            foreach ($rows as $row) {
                self::$cache[$slice->articleId][(int) $row['id']] = self::fromJson((string) $row['bet_slicetimer']);
            }
        }

        return self::$cache[$slice->articleId][$slice->id] ?? new self(false, 0, 0);
    }

    public static function fromJson(string $json): self
    {
        $data = json_decode($json, true);
        $data = is_array($data) ? $data : [];

        return new self(1 === (int) ($data['status'] ?? 0), (int) ($data['from'] ?? 0), (int) ($data['to'] ?? 0));
    }

    public static function save(int $sliceId, bool $active, int $from, int $to): void
    {
        $sql = Sql::factory();
        $sql->setTable('rex_article_slice');
        $sql->setWhere('id = :id', ['id' => $sliceId]);
        $sql->setValue('bet_slicetimer', json_encode(['status' => $active && ($from || $to) ? 1 : 0, 'from' => $from, 'to' => $to]));
        $sql->update();
        self::$cache = [];
    }

    public function isVisible(?int $now = null): bool
    {
        $now ??= time();

        return !$this->active || ((0 === $this->from || $now >= $this->from) && (0 === $this->to || $now <= $this->to));
    }

    /** Ob der Block im Frontend ausgeblendet wird. */
    public static function isHidden(ArticleSlice $slice, Settings $settings): bool
    {
        // die Arbeitsversion (Vorschau) kann die Zeitsteuerung ignorieren
        if (ArticleRevision::WORK === $slice->revision && $settings->bool('be_slicetimer_workversion')) {
            return false;
        }

        return !self::of($slice)->isVisible();
    }
}
