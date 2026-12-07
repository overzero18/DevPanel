<?php

function isApacheRunning()
{
    $output = shell_exec("ps aux | grep httpd | grep lampp | grep -v grep");

    return !empty($output);
}

function isMariaDBRunning()
{
    $output = shell_exec("ps aux | grep lampp | grep mysql | grep -v grep");

    return !empty($output);
}

/**
 * Pasos para iniciar o apagar todos los servicios de XAMPP.
 *
 * Iniciar: Apache y después MariaDB, solo los que estén parados.
 * Apagar: MariaDB primero y Apache al final y "detached": DevPanel se sirve
 * desde ese mismo Apache, así que detenerlo corta la respuesta en curso.
 */
function devpanelServiceAllPlan(string $action, bool $apacheRunning, bool $mysqlRunning): array
{
    if ($action === 'start')
    {
        $steps = [];

        if (!$apacheRunning)
        {
            $steps[] = ['service' => 'apache', 'action' => 'start', 'detached' => false];
        }

        if (!$mysqlRunning)
        {
            $steps[] = ['service' => 'mysql', 'action' => 'start', 'detached' => false];
        }

        return $steps;
    }

    if ($action === 'stop')
    {
        $steps = [];

        if ($mysqlRunning)
        {
            $steps[] = ['service' => 'mysql', 'action' => 'stop', 'detached' => false];
        }

        if ($apacheRunning)
        {
            $steps[] = ['service' => 'apache', 'action' => 'stop', 'detached' => true];
        }

        return $steps;
    }

    return [];
}

function devpanelServiceCommand(string $lamppBinary, string $service, string $action): string
{
    if (!in_array($service, ['apache', 'mysql'], true) || !in_array($action, ['start', 'stop', 'restart'], true))
    {
        throw new InvalidArgumentException('Servicio o acción no permitidos');
    }

    // lampp usa startapache, stopmysql, restartapache...
    return 'sudo ' . escapeshellarg($lamppBinary) . ' ' . $action . $service;
}

/**
 * Lanza un comando en una sesión nueva tras una pausa y no espera a que acabe.
 */
function devpanelRunDetached(string $command, int $delaySeconds = 2): bool
{
    $inner = 'sleep ' . max(0, $delaySeconds) . '; ' . $command;
    $process = proc_open(
        'setsid sh -c ' . escapeshellarg($inner) . ' > /dev/null 2>&1 &',
        [
            0 => ['file', '/dev/null', 'r'],
            1 => ['file', '/dev/null', 'w'],
            2 => ['file', '/dev/null', 'w']
        ],
        $pipes
    );

    if (!is_resource($process))
    {
        return false;
    }

    proc_close($process);

    return true;
}
