<?php

require_once __DIR__ . '/helpers/stack.php';

function isApacheRunning()
{
    if (devpanelStackIsSystem())
    {
        return devpanelStackUnitActive('apache2');
    }

    $output = shell_exec("ps aux | grep httpd | grep lampp | grep -v grep");

    return !empty($output);
}

function isMariaDBRunning()
{
    if (devpanelStackIsSystem())
    {
        return devpanelStackUnitActive('mariadb');
    }

    $output = shell_exec("ps aux | grep lampp | grep mysql | grep -v grep");

    return !empty($output);
}

function devpanelServiceCommand(string $service, string $action): string
{
    return devpanelStackServiceCommand($service, $action);
}
