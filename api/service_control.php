<?php

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/helpers/config.php';

header('Content-Type: application/json');

authenticateSession();
requirePermission('services');
requirePermission('services.control');

if ($_SERVER['REQUEST_METHOD'] !== 'POST')
{
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

checkEndpointRateLimit('service_control', 10, 60);

if (!validateCsrfToken())
{
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF token validation failed']);
    exit;
}

$service = $_POST['service'] ?? '';
$action = $_POST['action'] ?? '';

$isAll = $service === 'all';

if ($isAll ? !in_array($action, ['start', 'stop'], true) : (!validateService($service) || !validateAction($action)))
{
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Parámetros inválidos']);
    exit;
}

$lamppBinary = rtrim(devpanelConfig('LAMPP_PATH'), DIRECTORY_SEPARATOR) . '/lampp';

require_once __DIR__ . '/../includes/services.php';

if ($isAll)
{
    $steps = devpanelServiceAllPlan($action, isApacheRunning(), isMariaDBRunning());
    $results = [];
    $failed = false;
    $apacheStopping = false;

    foreach ($steps as $step)
    {
        $command = devpanelServiceCommand($lamppBinary, $step['service'], $step['action']);

        if ($step['detached'])
        {
            $ok = devpanelRunDetached($command, 2);
            $apacheStopping = $ok;
            $results[] = ['service' => $step['service'], 'action' => $step['action'], 'success' => $ok, 'scheduled' => true];
            $failed = $failed || !$ok;
            continue;
        }

        $result = runControlledCommand($command);
        $results[] = ['service' => $step['service'], 'action' => $step['action'], 'success' => $result['exit_code'] === 0, 'output' => $result['output']];

        if ($result['exit_code'] !== 0)
        {
            $failed = true;
            break;
        }
    }

    logAction('service_control', 'all ' . $action . ' (' . count($steps) . ' steps' . ($failed ? ', failed' : '') . ')');

    if (!$steps)
    {
        $message = $action === 'start' ? 'Todos los servicios ya estaban iniciados' : 'Todos los servicios ya estaban detenidos';
    }
    elseif ($failed)
    {
        $message = 'No se pudo completar la acción en todos los servicios';
    }
    elseif ($apacheStopping)
    {
        $message = 'MariaDB detenida. Apache se detendrá en unos segundos y DevPanel dejará de responder.';
    }
    else
    {
        $message = $action === 'start' ? 'Servicios iniciados' : 'Servicios detenidos';
    }

    if ($failed)
    {
        http_response_code(500);
    }

    echo json_encode([
        'success' => !$failed,
        'output' => $message,
        'results' => $results,
        'apache_stopping' => $apacheStopping,
    ]);
    exit;
}

$command = devpanelServiceCommand($lamppBinary, $service, $action);
$result = runControlledCommand($command);

logAction('service_control', "$service $action");

if ($result['exit_code'] !== 0)
{
    http_response_code(500);
    echo json_encode(['success' => false, 'output' => $result['output']]);
    exit;
}

echo json_encode(['success' => true, 'output' => $result['output']]);
