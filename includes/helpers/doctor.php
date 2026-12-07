<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/stack.php';
require_once __DIR__ . '/backups.php';

function devpanelDoctorCommand(array $command): array
{
    $process = proc_open(
        $command,
        [
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w']
        ],
        $pipes,
        null,
        ['HOME' => sys_get_temp_dir()]
    );

    if (!is_resource($process))
    {
        return ['ok' => false, 'output' => 'No se pudo ejecutar'];
    }

    $output = trim(stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]));
    fclose($pipes[1]);
    fclose($pipes[2]);

    return [
        'ok' => proc_close($process) === 0,
        'output' => $output
    ];
}

function devpanelDoctorItem(string $label, bool $ok, string $detail = '', ?string $severity = null): array
{
    return [
        'label' => $label,
        'ok' => $ok,
        'detail' => $detail,
        'severity' => $severity ?: ($ok ? 'ok' : 'warning')
    ];
}

function devpanelDoctorChecks(): array
{
    $projectDir = dirname(__DIR__, 2);
    $configFile = $projectDir . '/config.php';
    $htdocsPath = devpanelConfig('HTDOCS_PATH', '/opt/lampp/htdocs');
    $phpBinary = devpanelStackPhpBinary();
    $webUser = devpanelStackWebUser();
    $docker = devpanelDoctorCommand(['sh', '-lc', 'command -v docker']);
    $dockerDaemon = $docker['ok']
        ? devpanelDoctorCommand(['docker', 'ps'])
        : ['ok' => false, 'output' => 'Docker no instalado o fuera de PATH'];
    $qrencode = devpanelDoctorCommand(['sh', '-lc', 'command -v qrencode']);
    $gitVersion = devpanelDoctorCommand(['git', '--version']);
    $gitStatus = devpanelDoctorCommand(['git', '-C', $projectDir, 'status', '--short']);
    $fileMode = devpanelDoctorCommand(['git', '-C', $projectDir, 'config', '--get', 'core.fileMode']);
    $fileModeValue = trim($fileMode['output']);
    $fileModeSeverity = $fileModeValue === 'true' ? 'warning' : ($fileModeValue === 'false' ? 'ok' : 'info');
    $fileModeDetail = $fileModeValue === ''
        ? 'Opcional: configura core.fileMode=false para evitar cambios de permisos en Git'
        : 'core.fileMode=' . $fileModeValue;
    $configPermissions = is_file($configFile) ? (fileperms($configFile) & 0o077) : 0;
    $configPermissionsOk = !is_file($configFile) || $configPermissions === 0;
    $backupItems = devpanelLoadBackups();
    $backupDir = devpanelBackupsDir();
    $backupDirPermissions = is_dir($backupDir) ? (fileperms($backupDir) & 0o077) : 0o077;
    $backupDirPrivate = is_dir($backupDir) && (($backupDirPermissions & 0o007) === 0);
    $latestBackup = $backupItems[0]['created_at'] ?? null;
    $latestBackupTimestamp = $latestBackup ? strtotime((string) $latestBackup) : false;
    $backupSeverity = !$backupItems ? 'warning' : (($latestBackupTimestamp && time() - $latestBackupTimestamp > 7 * 86400) ? 'warning' : 'ok');
    $backupDetail = !$backupItems
        ? 'No hay backups registrados. Crea uno antes de operaciones de riesgo.'
        : 'Último backup: ' . $latestBackup;

    $items = [
        devpanelDoctorItem('Proyecto', is_dir($projectDir), $projectDir),
        devpanelDoctorItem('config.php', is_file($configFile), $configFile),
        devpanelDoctorItem('config.php escribible', is_writable($configFile), 'Permite guardar configuración desde UI'),
        devpanelDoctorItem('config.php privado', $configPermissionsOk, $configPermissionsOk ? 'Sin permisos para grupo u otros usuarios' : 'Restringe config.php a 600 o 640; puede contener secretos.', $configPermissionsOk ? 'ok' : 'warning'),
        devpanelDoctorItem('htdocs', is_dir($htdocsPath), $htdocsPath),
        devpanelDoctorItem('htdocs escribible', is_writable($htdocsPath), 'Permite crear/clonar proyectos desde UI'),
        devpanelDoctorItem('logs escribible', is_writable($projectDir . '/logs'), $projectDir . '/logs'),
        devpanelDoctorItem('tmp escribible', is_writable($projectDir . '/tmp'), $projectDir . '/tmp'),
        devpanelDoctorItem('Directorio de backups privado', $backupDirPrivate, $backupDirPrivate ? $backupDir : 'Crea el directorio fuera de htdocs con permisos 700 o 770.', $backupDirPrivate ? 'ok' : 'warning'),
        devpanelDoctorItem(devpanelStackControlLabel(), is_file(devpanelStackControlBinary()), devpanelStackControlBinary()),
        devpanelDoctorItem('PHP (' . devpanelStackLabel() . ')', is_file($phpBinary), $phpBinary),
        devpanelDoctorItem('Git', $gitVersion['ok'], $gitVersion['output']),
        devpanelDoctorItem('Git limpio', $gitStatus['ok'] && trim($gitStatus['output']) === '', trim($gitStatus['output']) === '' ? 'Sin cambios pendientes' : 'Hay cambios locales; no actualices ni hagas rollback hasta revisarlos.', trim($gitStatus['output']) === '' ? 'ok' : 'warning'),
        devpanelDoctorItem('Git fileMode', $fileModeSeverity === 'ok', $fileModeDetail, $fileModeSeverity),
        devpanelDoctorItem('Docker', $docker['ok'], $docker['ok'] ? $docker['output'] : 'No instalado o fuera de PATH', $docker['ok'] ? 'ok' : 'info'),
        devpanelDoctorItem('Docker daemon', $dockerDaemon['ok'], $dockerDaemon['ok'] ? 'Docker responde correctamente' : $dockerDaemon['output'], $dockerDaemon['ok'] ? 'ok' : ($docker['ok'] ? 'warning' : 'info')),
        devpanelDoctorItem('qrencode', $qrencode['ok'], $qrencode['ok'] ? $qrencode['output'] : 'Opcional para mostrar QR 2FA real', $qrencode['ok'] ? 'ok' : 'info'),
        devpanelDoctorItem('Apache error log', is_readable(devpanelConfig('APACHE_ERROR_LOG')), devpanelConfig('APACHE_ERROR_LOG')),
        devpanelDoctorItem('Apache access log', is_readable(devpanelConfig('APACHE_ACCESS_LOG')), devpanelConfig('APACHE_ACCESS_LOG')),
        devpanelDoctorItem('PHP error log', is_readable(devpanelConfig('PHP_ERROR_LOG')), devpanelConfig('PHP_ERROR_LOG')),
        devpanelStackIsSystem()
            ? devpanelDoctorItem('Log de MariaDB', is_readable(devpanelStackMariaDbLogPath()), devpanelStackMariaDbLogPath())
            : devpanelDoctorItem('MySQL data dir', is_readable(devpanelConfig('MYSQL_DATA_DIR')), devpanelConfig('MYSQL_DATA_DIR')),
        devpanelDoctorItem('Backup reciente', $backupSeverity === 'ok', $backupDetail, $backupSeverity),
        devpanelDoctorItem('Marketplace de plugins', true, 'Las instalaciones externas están desactivadas hasta disponer de fuentes revisadas e inmutables.', 'info'),
    ];

    $warnings = array_values(array_filter($items, static fn ($item) => in_array($item['severity'], ['warning', 'danger'], true)));
    $info = array_values(array_filter($items, static fn ($item) => $item['severity'] === 'info'));
    $ok = array_values(array_filter($items, static fn ($item) => $item['severity'] === 'ok'));

    return [
        'items' => $items,
        'summary' => [
            'total' => count($items),
            'ok' => count($ok),
            'warnings' => count($warnings),
            'info' => count($info),
        ],
        'commands' => [
            'Permisos base' => "APACHE_USER=$webUser ./scripts/fix-local-permissions.sh",
            'Permisos htdocs' => "FIX_HTDOCS=1 APACHE_USER=$webUser ./scripts/fix-local-permissions.sh",
            'Permisos Docker' => "FIX_DOCKER=1 APACHE_USER=$webUser ./scripts/fix-local-permissions.sh",
            'Git fileMode' => 'git config core.fileMode false',
            'Doctor CLI' => './scripts/devpanel-doctor.sh',
            'Instalar QR 2FA' => 'sudo apt install qrencode',
            'Lint PHP' => "find . -name '*.php' -print0 | xargs -0 -n1 $phpBinary -l",
        ]
    ];
}
