<?php

namespace IcemanFx\BeTools;

/** Ändert die Vorgabesortierung des Medienpools. Eine in der Liste gewählte Sortierung bleibt unberührt. */
final class MediaSort
{
    private const array COLUMNS = ['name' => 'filename', 'createdate' => 'createdate', 'updatedate' => 'updatedate'];

    public static function apply(string $query, string $sort): string
    {
        [$field, $direction] = explode('|', $sort) + [1 => 'asc'];
        $order = 'm.' . (self::COLUMNS[$field] ?? 'updatedate') . ' ' . ('desc' === $direction ? 'DESC' : 'ASC');

        return preg_replace('/ORDER BY m\.updatedate DESC(?= LIMIT |$)/', 'ORDER BY ' . $order, $query) ?? $query;
    }
}
