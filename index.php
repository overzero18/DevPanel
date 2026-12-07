<?php

require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/helpers/config.php';
require_once __DIR__ . '/includes/services.php';
require_once __DIR__ . '/includes/projects.php';
require_once __DIR__ . '/includes/helpers/project_templates.php';

if (!isset($_SESSION[SESSION_TOKEN_KEY]))
{
    header('Location: login.html');
    exit;
}

if (!devpanelSessionTouch())
{
    unset($_SESSION[SESSION_TOKEN_KEY]);
    header('Location: login.html');
    exit;
}

$csrfToken = generateCsrfToken();

$apacheRunning = isApacheRunning();
$mariadbRunning = isMariaDBRunning();
$localhostUrl = devpanelConfig('LOCALHOST_URL', 'http://localhost');
$phpMyAdminUrl = devpanelConfig('PHPMYADMIN_URL', 'http://localhost/phpmyadmin');
$htdocsPath = devpanelConfig('HTDOCS_PATH', '/opt/lampp/htdocs');
$projectTemplates = devpanelProjectTemplates();

$projects = getProjects();
$projectCount = count($projects);
$projectTypes = array_count_values(array_map(function ($project) {
    return $project['type'];
}, $projects));
arsort($projectTypes);
$mainProjectType = $projectTypes ? array_key_first($projectTypes) : 'Sin proyectos';
$writableProjectCount = count(array_filter($projects, function ($project) {
    return $project['writable'];
}));

?>

<?php include 'layout/header.php'; ?>
<?php include 'layout/sidebar.php'; ?>
<?php include 'layout/topbar.php'; ?>

<div class="content flex-grow-1 p-4">

<h1 class="mb-4 fw-bold">Dashboard</h1>

<?php include __DIR__ . '/sections/dashboard/health.php'; ?>

<?php include __DIR__ . '/sections/dashboard/system_metrics.php'; ?>

<?php include __DIR__ . '/sections/dashboard/overview.php'; ?>

<?php include __DIR__ . '/sections/dashboard/services.php'; ?>

<?php include __DIR__ . '/sections/dashboard/projects.php'; ?>

<?php include __DIR__ . '/sections/dashboard/project_activity.php'; ?>

<?php include __DIR__ . '/sections/dashboard/local_domains.php'; ?>
<?php include __DIR__ . '/sections/dashboard/backups.php'; ?>

<?php include __DIR__ . '/sections/dashboard/mariadb_manager.php'; ?>

<?php include __DIR__ . '/sections/dashboard/docker.php'; ?>
<?php include __DIR__ . '/sections/dashboard/file_manager.php'; ?>

<?php include __DIR__ . '/sections/dashboard/create_project_modal.php'; ?>
<?php include __DIR__ . '/sections/dashboard/logs.php'; ?>
<?php include __DIR__ . '/sections/dashboard/terminal.php'; ?>
<?php include __DIR__ . '/sections/dashboard/deploy_modal.php'; ?>

<?php include 'layout/footer.php'; ?>
