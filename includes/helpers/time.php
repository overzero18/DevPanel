<?php

function formatProjectModifiedAt($timestamp)
{
    if (!$timestamp)
    {
        return 'Sin fecha';
    }

    return date('d/m/Y H:i', $timestamp);
}

/**
 * Fecha de una línea de log, o null si no empieza por una marca de tiempo
 * conocida. Soporta Apache "[Sun Dec 06 23:53:14.687286 2026]", PHP
 * "[07-Dec-2026 11:34:53 Europe/Berlin]" y el log de acciones de DevPanel
 * "[2026-12-07 11:37:38]".
 */
function devpanelLogLineTimestamp(string $line): ?int
{
    if (!preg_match('/^\[([^\]]+)\]/', $line, $match))
    {
        return null;
    }

    $raw = $match[1];
    $raw = preg_replace('/\.\d+/', '', $raw);
    $raw = preg_replace('/\s+[A-Za-z]+\/[A-Za-z_]+$/', '', $raw);
    $time = strtotime($raw);

    return $time === false ? null : $time;
}

/**
 * Las líneas sin fecha reconocible se conservan; solo se descartan las que se
 * saben más antiguas que la ventana.
 */
function devpanelLogLineIsRecent(string $line, int $windowDays = 7, ?int $now = null): bool
{
    $time = devpanelLogLineTimestamp($line);

    return $time === null || $time >= (($now ?? time()) - ($windowDays * 86400));
}
