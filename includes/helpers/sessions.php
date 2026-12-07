<?php

/*
 * Registro de sesiones activas en el servidor.
 *
 * PHP guarda cada sesión en su propio archivo, así que no se puede invalidar
 * desde fuera. Se anota cada sesión (solo un hash del id) y, al revocarla, se
 * marca; authenticateSession() cierra cualquier sesión marcada en su siguiente
 * petición.
 */

require_once __DIR__ . '/state.php';

function devpanelSessionHash(?string $sessionId = null): string
{
    return hash('sha256', $sessionId ?? session_id());
}

function devpanelSessionRegister(string $username): void
{
    $db = devpanelStateDb();

    if (!$db)
    {
        return;
    }

    $statement = $db->prepare('INSERT OR REPLACE INTO user_sessions
        (sid_hash, username, ip, user_agent, created_at, last_seen_at, revoked_at)
        VALUES (:sid, :user, :ip, :ua, :now, :now, NULL)');
    $statement->bindValue(':sid', devpanelSessionHash(), SQLITE3_TEXT);
    $statement->bindValue(':user', $username, SQLITE3_TEXT);
    $statement->bindValue(':ip', $_SERVER['REMOTE_ADDR'] ?? 'cli', SQLITE3_TEXT);
    $statement->bindValue(':ua', substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200), SQLITE3_TEXT);
    $statement->bindValue(':now', time(), SQLITE3_INTEGER);
    $statement->execute();

    devpanelSessionPurge($db);
}

/**
 * Devuelve false si la sesión actual fue revocada. Una sesión anterior a este
 * registro (sin fila) se da de alta en lugar de cerrarse.
 */
function devpanelSessionTouch(): bool
{
    $db = devpanelStateDb();

    if (!$db)
    {
        return true;
    }

    $hash = devpanelSessionHash();
    $statement = $db->prepare('SELECT revoked_at, last_seen_at FROM user_sessions WHERE sid_hash = :sid');
    $statement->bindValue(':sid', $hash, SQLITE3_TEXT);
    $row = $statement->execute()->fetchArray(SQLITE3_ASSOC);

    if ($row === false)
    {
        devpanelSessionRegister((string) ($_SESSION['user_name'] ?? 'admin'));
        return true;
    }

    if ($row['revoked_at'] !== null)
    {
        return false;
    }

    // Una escritura por petición bloquearía la base sin necesidad: basta con
    // refrescar la última actividad una vez por minuto.
    if (time() - (int) $row['last_seen_at'] < 60)
    {
        return true;
    }

    $update = $db->prepare('UPDATE user_sessions SET last_seen_at = :now WHERE sid_hash = :sid');
    $update->bindValue(':now', time(), SQLITE3_INTEGER);
    $update->bindValue(':sid', $hash, SQLITE3_TEXT);
    $update->execute();

    return true;
}

function devpanelSessionRelease(): void
{
    $db = devpanelStateDb();

    if (!$db)
    {
        return;
    }

    $statement = $db->prepare('DELETE FROM user_sessions WHERE sid_hash = :sid');
    $statement->bindValue(':sid', devpanelSessionHash(), SQLITE3_TEXT);
    $statement->execute();
}

function devpanelSessionList(): array
{
    $db = devpanelStateDb();

    if (!$db)
    {
        return [];
    }

    $current = devpanelSessionHash();
    $statement = $db->prepare('SELECT * FROM user_sessions
        WHERE revoked_at IS NULL AND last_seen_at >= :min
        ORDER BY last_seen_at DESC');
    $statement->bindValue(':min', time() - SESSION_TIMEOUT, SQLITE3_INTEGER);
    $result = $statement->execute();
    $rows = [];

    while ($row = $result->fetchArray(SQLITE3_ASSOC))
    {
        $rows[] = [
            'id' => substr($row['sid_hash'], 0, 16),
            'username' => $row['username'],
            'ip' => $row['ip'],
            'user_agent' => $row['user_agent'],
            'created_at' => date('Y-m-d H:i:s', (int) $row['created_at']),
            'last_seen_at' => date('Y-m-d H:i:s', (int) $row['last_seen_at']),
            'current' => hash_equals($current, $row['sid_hash']),
        ];
    }

    return $rows;
}

/**
 * Revoca las sesiones indicadas. $onlyId es el prefijo de 16 caracteres que
 * devuelve devpanelSessionList(); sin él se revocan todas. La sesión actual
 * solo se toca si $includeCurrent es true. Devuelve cuántas se revocaron.
 */
function devpanelSessionRevoke(?string $onlyId = null, bool $includeCurrent = false): int
{
    $db = devpanelStateDb();

    if (!$db)
    {
        return 0;
    }

    $sql = 'UPDATE user_sessions SET revoked_at = :now WHERE revoked_at IS NULL';

    if (!$includeCurrent)
    {
        $sql .= ' AND sid_hash != :current';
    }

    if ($onlyId !== null)
    {
        $sql .= ' AND substr(sid_hash, 1, 16) = :only';
    }

    $statement = $db->prepare($sql);
    $statement->bindValue(':now', time(), SQLITE3_INTEGER);

    if (!$includeCurrent)
    {
        $statement->bindValue(':current', devpanelSessionHash(), SQLITE3_TEXT);
    }

    if ($onlyId !== null)
    {
        $statement->bindValue(':only', $onlyId, SQLITE3_TEXT);
    }

    $statement->execute();

    return $db->changes();
}

function devpanelSessionPurge(SQLite3 $db): void
{
    // Las filas caducadas o revocadas hace tiempo ya no sirven para nada.
    $statement = $db->prepare('DELETE FROM user_sessions
        WHERE last_seen_at < :min OR (revoked_at IS NOT NULL AND revoked_at < :min)');
    $statement->bindValue(':min', time() - (SESSION_TIMEOUT * 2), SQLITE3_INTEGER);
    $statement->execute();
}
