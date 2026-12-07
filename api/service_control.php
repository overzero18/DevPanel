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

if (!validateService($service) || !validateAction($action))
{
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Parámetros inválidos']);
    exit;
}

require_once __DIR__ . '/../includes/services.php';

if (!devpanelStackPanelCanControlServices())
{
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'output' => 'En la pila del sistema los servicios no se controlan desde el panel. Usa el lanzador DevPanel o ejecuta: ' . devpanelServiceCommand($service, $action),
    ]);
    exit;
}

$command = devpanelServiceCommand($service, $action);
$result = runControlledCommand($command);

logAction('service_control', "$service $action");

if ($result['exit_code'] !== 0)
{
    http_response_code(500);
    echo json_encode(['success' => false, 'output' => $result['output']]);
    exit;
}

echo json_encode(['success' => true, 'output' => $result['output']]);
