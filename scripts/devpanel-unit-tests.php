<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/includes/helpers/config.php';
require_once $root . '/includes/helpers/plugins.php';
require_once $root . '/includes/helpers/state.php';
require_once $root . '/includes/helpers/ci.php';
require_once $root . '/includes/helpers/users.php';

if (!defined('SESSION_TIMEOUT'))
{
    define('SESSION_TIMEOUT', 3600);
}

require_once $root . '/includes/helpers/sessions.php';
require_once $root . '/includes/services.php';
require_once $root . '/includes/helpers/stack.php';
require_once $root . '/includes/helpers/time.php';

$failures = 0;

function devpanel_test_assert(bool $condition, string $message): void
{
    global $failures;

    if (!$condition)
    {
        $failures++;
        fwrite(STDERR, "FAIL: {$message}\n");
        return;
    }

    fwrite(STDOUT, "OK: {$message}\n");
}

devpanel_test_assert(devpanelConfig('BASE_URL') === '/devpanel', 'default BASE_URL');
devpanel_test_assert(isset(devpanelDefaultRuntimeConfig()['DEVPANEL_PLUGINS_ENABLED']), 'default plugins key exists');
devpanel_test_assert(count(devpanelPluginCatalog()) >= 5, 'plugin catalog has core modules');
devpanel_test_assert(devpanelPluginMarketplace() === [], 'unreviewed plugin marketplace is disabled');
devpanel_test_assert(devpanelPluginIdIsValid('safe-plugin_2'), 'safe plugin ID is accepted');
devpanel_test_assert(!devpanelPluginIdIsValid('../htdocs'), 'plugin path traversal is rejected');
devpanel_test_assert(!devpanelPluginIdIsValid('plugin.id'), 'plugin IDs cannot contain path-like punctuation');
devpanel_test_assert(!devpanelMarketplaceRepositoryAllowed('https://example.invalid/plugin'), 'unreviewed plugin repository is rejected');
devpanel_test_assert((devpanelPluginInstall('https://example.invalid/plugin')['success'] ?? true) === false, 'unreviewed plugin install is rejected defensively');
devpanel_test_assert(in_array('scripts/devpanel-unit-tests.php', array_column(devpanelCiLocalStatus()['checks'], 'name'), true), 'CI local status knows unit tests');

$db = devpanelStateDb();
devpanel_test_assert($db !== null, 'SQLite state database opens');

if ($db)
{
    $plain = 'dp_' . bin2hex(random_bytes(24));
    $id = hash('sha256', $plain);
    $token = [
        'id' => $id,
        'name' => 'unit-token',
        'prefix' => substr($plain, 0, 10),
        'hash' => password_hash($plain, PASSWORD_BCRYPT, ['cost' => 10]),
        'role' => 'viewer',
        'created_at' => date('Y-m-d H:i:s'),
        'last_used_at' => null,
        'expires_at' => date('Y-m-d H:i:s', time() + 86400),
        'rotated_at' => null,
    ];

    devpanel_test_assert(devpanelStateUpsertToken($token), 'state token upsert');
    devpanel_test_assert((devpanelStateFindToken($id)['name'] ?? '') === 'unit-token', 'state token find');
    devpanel_test_assert(devpanelStateTouchToken($id), 'state token touch');
    devpanel_test_assert((devpanelStateFindToken($id)['last_used_at'] ?? '') !== '', 'state token last_used_at');
    devpanel_test_assert(devpanelStateDeleteToken($id), 'state token delete');
    devpanel_test_assert(devpanelStateFindToken($id) === null, 'state token removed');
}

$logNow = strtotime('2026-12-07 12:00:00');
devpanel_test_assert(devpanelLogLineTimestamp('[Sun Dec 06 23:53:14.687286 2026] [authz_core:error] x') === strtotime('2026-12-06 23:53:14'), 'Apache log timestamp is parsed');
devpanel_test_assert(devpanelLogLineTimestamp('[07-Dec-2026 11:34:53 Europe/Berlin] PHP Warning: x') === strtotime('07-Dec-2026 11:34:53'), 'PHP log timestamp is parsed');
devpanel_test_assert(devpanelLogLineTimestamp('[2026-12-07 11:37:38] [127.0.0.1] [admin:admin] [login_success]') === strtotime('2026-12-07 11:37:38'), 'DevPanel action log timestamp is parsed');
devpanel_test_assert(devpanelLogLineTimestamp('sin fecha al principio') === null, 'lines without a timestamp return null');
devpanel_test_assert(devpanelLogLineIsRecent('[01-Jun-2026 13:31:09 Europe/Berlin] PHP Fatal error: x', 7, $logNow) === false, 'old log lines are outside the window');
devpanel_test_assert(devpanelLogLineIsRecent('[06-Dec-2026 13:31:09 Europe/Berlin] PHP Warning: x', 7, $logNow) === true, 'recent log lines are inside the window');
devpanel_test_assert(devpanelLogLineIsRecent('línea sin fecha', 7, $logNow) === true, 'undated lines are kept');

devpanel_test_assert(devpanelStackMode() === 'xampp', 'default stack is XAMPP');
devpanel_test_assert(devpanelServiceCommand('apache', 'start') === "sudo '/opt/lampp/lampp' startapache", 'service command for Apache start');
devpanel_test_assert(devpanelServiceCommand('mysql', 'stop') === "sudo '/opt/lampp/lampp' stopmysql", 'service command for MariaDB stop');
devpanel_test_assert(devpanelStackPhpBinary() === '/opt/lampp/bin/php', 'XAMPP PHP binary by default');
devpanel_test_assert(devpanelStackWebUser() === 'daemon', 'XAMPP web user is daemon');
$systemProfile = shell_exec('DEVPANEL_STACK=system ' . escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg(
    'require ' . var_export($root . '/includes/helpers/stack.php', true) . ';'
    . 'echo implode("|", [devpanelStackMode(), devpanelStackWebUser(), devpanelStackMysqlBinary(), devpanelStackMysqldumpBinary(), devpanelStackBackupDir(), devpanelStackServiceCommand("apache", "restart"), devpanelStackServiceCommand("mysql", "start")]);'
));
devpanel_test_assert($systemProfile === "system|www-data|/usr/bin/mariadb|/usr/bin/mariadb-dump|/var/lib/devpanel/backups|sudo '/usr/bin/systemctl' restart apache2|sudo '/usr/bin/systemctl' start mariadb", 'system stack profile uses apt binaries and systemctl');
$rejected = false;
try { devpanelServiceCommand('apache; rm -rf /', 'start'); } catch (InvalidArgumentException $e) { $rejected = true; }
devpanel_test_assert($rejected, 'service command rejects unknown services');

if ($db)
{
    $fakeHash = hash('sha256', 'unit-test-session-' . bin2hex(random_bytes(4)));
    $fakeId = substr($fakeHash, 0, 16);
    $insert = $db->prepare('INSERT INTO user_sessions (sid_hash, username, ip, user_agent, created_at, last_seen_at) VALUES (:h, "unit", "127.0.0.1", "unit-agent", :n, :n)');
    $insert->bindValue(':h', $fakeHash, SQLITE3_TEXT);
    $insert->bindValue(':n', time(), SQLITE3_INTEGER);
    $insert->execute();

    $listed = array_values(array_filter(devpanelSessionList(), fn ($row) => $row['id'] === $fakeId));
    devpanel_test_assert(count($listed) === 1 && $listed[0]['current'] === false, 'session list includes other sessions');
    devpanel_test_assert(devpanelSessionRevoke('0000000000000000') === 0, 'revoking an unknown session id changes nothing');
    devpanel_test_assert(devpanelSessionRevoke($fakeId) === 1, 'revoking by id marks one session');
    devpanel_test_assert(array_filter(devpanelSessionList(), fn ($row) => $row['id'] === $fakeId) === [], 'revoked sessions leave the list');

    $currentHash = devpanelSessionHash();
    devpanelSessionRegister('unit');
    devpanel_test_assert(devpanelSessionTouch() === true, 'live session touch succeeds');
    devpanelSessionRevoke(null, false);
    devpanel_test_assert(devpanelSessionTouch() === true, 'revoking others does not revoke the current session');
    devpanelSessionRevoke(null, true);
    devpanel_test_assert(devpanelSessionTouch() === false, 'a revoked current session is rejected');
    devpanelSessionRelease();
    devpanel_test_assert(devpanelSessionTouch() === true, 'a session without a row is adopted instead of closed');

    $cleanup = $db->prepare('DELETE FROM user_sessions WHERE sid_hash IN (:a, :b)');
    $cleanup->bindValue(':a', $fakeHash, SQLITE3_TEXT);
    $cleanup->bindValue(':b', $currentHash, SQLITE3_TEXT);
    $cleanup->execute();
}

require_once $root . '/includes/helpers/filesystem.php';

foreach (['a.php', 'a.PHP7', 'a.pht', 'a.phtm', 'a.php.txt', 'a.php. ', '.htaccess', '.HTACCESS', '.user.ini'] as $name)
{
    devpanel_test_assert(devpanelIsBlockedUpload($name), "upload blocks $name");
}
foreach (['notas.txt', 'foto.jpg', 'app.js', 'phpinfo.md', 'config.ini'] as $name)
{
    devpanel_test_assert(!devpanelIsBlockedUpload($name), "upload allows $name");
}

exit($failures > 0 ? 1 : 0);
