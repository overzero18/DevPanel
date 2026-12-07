<?php

require_once __DIR__ . '/../../includes/security.php';

header('Content-Type: application/json');

authenticateSession();
requirePermission('settings');

if ($_SERVER['REQUEST_METHOD'] !== 'POST')
{
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!validateCsrfToken())
{
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF token validation failed']);
    exit;
}

checkEndpointRateLimit('session_revoke', 20, 60);

$scope = (string) ($_POST['scope'] ?? '');

if ($scope === 'others')
{
    $count = devpanelSessionRevoke();
    logAction('session_revoke_others', "$count sessions");
    echo json_encode(['success' => true, 'revoked' => $count, 'message' => $count . ' sesión(es) cerrada(s)']);
    exit;
}

$id = (string) ($_POST['id'] ?? '');

if (!preg_match('/^[a-f0-9]{16}$/', $id))
{
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Identificador de sesión inválido']);
    exit;
}

$count = devpanelSessionRevoke($id);
logAction('session_revoke', $id);

echo json_encode(['success' => true, 'revoked' => $count, 'message' => $count ? 'Sesión cerrada' : 'La sesión no existe o es la actual']);
