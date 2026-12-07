<?php

/*
 * Perfil de la pila web local. DevPanel funciona con dos:
 *
 *   xampp  (por defecto)  XAMPP en /opt/lampp, controlado con "lampp".
 *   system                Apache, PHP y MariaDB del sistema (apt), controlados con systemctl.
 *
 * Se elige con 'STACK' en config.php. Las rutas concretas (HTDOCS_PATH,
 * PHP_BINARY, logs...) siguen siendo configurables y mandan sobre el perfil.
 */

require_once __DIR__ . '/config.php';

function devpanelStackMode(): string
{
    // La variable de entorno DEVPANEL_STACK manda sobre config.php (pruebas, CI).
    $mode = getenv('DEVPANEL_STACK') ?: devpanelConfig('STACK', 'xampp');

    return $mode === 'system' ? 'system' : 'xampp';
}

function devpanelStackIsSystem(): bool
{
    return devpanelStackMode() === 'system';
}

function devpanelStackLabel(): string
{
    return devpanelStackIsSystem() ? 'Apache + MariaDB del sistema' : 'XAMPP';
}

function devpanelStackPhpBinary(): string
{
    $default = devpanelStackIsSystem() ? '/usr/bin/php' : '/opt/lampp/bin/php';

    return (string) devpanelConfig('PHP_BINARY', $default);
}

function devpanelStackMysqlBinary(): string
{
    return devpanelStackIsSystem()
        ? '/usr/bin/mariadb'
        : rtrim((string) devpanelConfig('LAMPP_PATH', '/opt/lampp'), DIRECTORY_SEPARATOR) . '/bin/mysql';
}

function devpanelStackMysqldumpBinary(): string
{
    return devpanelStackIsSystem()
        ? '/usr/bin/mariadb-dump'
        : rtrim((string) devpanelConfig('LAMPP_PATH', '/opt/lampp'), DIRECTORY_SEPARATOR) . '/bin/mysqldump';
}

/** Archivo que debe existir para poder controlar los servicios. */
function devpanelStackControlBinary(): string
{
    return devpanelStackIsSystem()
        ? '/usr/bin/systemctl'
        : rtrim((string) devpanelConfig('LAMPP_PATH', '/opt/lampp'), DIRECTORY_SEPARATOR) . '/lampp';
}

/**
 * ¿Puede el panel arrancar o parar servicios por sí mismo?
 *
 * Con XAMPP sí (sudo para el usuario daemon). Con la pila del sistema no: el
 * servicio de Apache de Ubuntu esconde sudo a PHP a propósito, y abrirlo
 * debilitaría su endurecimiento, así que el control se hace desde un terminal
 * o el lanzador de escritorio.
 */
function devpanelStackPanelCanControlServices(): bool
{
    return !devpanelStackIsSystem();
}

function devpanelStackControlLabel(): string
{
    return devpanelStackIsSystem() ? 'systemctl' : 'LAMPP';
}

/** Usuario con el que Apache ejecuta PHP; lo necesitan los scripts de permisos. */
function devpanelStackWebUser(): string
{
    return devpanelStackIsSystem() ? 'www-data' : 'daemon';
}

/** Directorio privado de copias de seguridad. */
function devpanelStackBackupDir(): string
{
    $configured = trim((string) devpanelConfig('BACKUP_DIR', ''));

    if ($configured !== '')
    {
        return rtrim($configured, DIRECTORY_SEPARATOR);
    }

    if (devpanelStackIsSystem())
    {
        return '/var/lib/devpanel/backups';
    }

    $lamppPath = rtrim((string) devpanelConfig('LAMPP_PATH', dirname(__DIR__, 4)), DIRECTORY_SEPARATOR);

    return $lamppPath . '/var/backups/devpanel';
}

/**
 * Comando de servicio ("start", "stop", "restart") para apache o mysql.
 * Solo acepta valores de una lista fija: nunca se mezcla texto del usuario.
 */
function devpanelStackServiceCommand(string $service, string $action): string
{
    if (!in_array($service, ['apache', 'mysql'], true) || !in_array($action, ['start', 'stop', 'restart'], true))
    {
        throw new InvalidArgumentException('Servicio o acción no permitidos');
    }

    if (devpanelStackIsSystem())
    {
        // Solo para mostrarlo al usuario: en esta pila DevPanel no ejecuta sudo.
        $unit = $service === 'apache' ? 'apache2' : 'mariadb';

        return 'sudo ' . escapeshellarg(devpanelStackControlBinary()) . ' ' . $action . ' ' . $unit;
    }

    // lampp usa startapache, stopmysql, restartapache...
    return 'sudo ' . escapeshellarg(devpanelStackControlBinary()) . ' ' . $action . $service;
}

function devpanelStackUnitActive(string $unit): bool
{
    $process = proc_open(
        ['/usr/bin/systemctl', 'is-active', '--quiet', $unit],
        [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
        $pipes
    );

    return is_resource($process) && proc_close($process) === 0;
}

/**
 * Ruta del log de errores de MariaDB. 'MYSQL_ERROR_LOG' manda; si no está, se
 * busca el *.err del directorio de datos (XAMPP).
 */
function devpanelStackMariaDbLogPath(): string
{
    $configured = trim((string) devpanelConfig('MYSQL_ERROR_LOG', ''));

    if ($configured !== '')
    {
        return $configured;
    }

    $mysqlDataDir = rtrim((string) devpanelConfig('MYSQL_DATA_DIR'), DIRECTORY_SEPARATOR);
    $preferred = $mysqlDataDir . '/' . (gethostname() ?: '') . '.err';

    if (is_file($preferred))
    {
        return $preferred;
    }

    $matches = glob($mysqlDataDir . '/*.err');

    return $matches ? $matches[0] : $preferred;
}
