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

function devpanelServiceCommand(string $lamppBinary, string $service, string $action): string
{
    if (!in_array($service, ['apache', 'mysql'], true) || !in_array($action, ['start', 'stop', 'restart'], true))
    {
        throw new InvalidArgumentException('Servicio o acción no permitidos');
    }

    // lampp usa startapache, stopmysql, restartapache...
    return 'sudo ' . escapeshellarg($lamppBinary) . ' ' . $action . $service;
}
