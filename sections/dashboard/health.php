<div class="dashboard-card system-health-card mb-4">
    <div class="section-title-row">
        <div>
            <h4 class="mb-1">Estado global</h4>
            <p class="text-secondary mb-0" id="systemHealthSummary">Comprobando servicios y módulos clave.</p>
        </div>
        <button type="button" class="btn btn-outline-info" onclick="loadSystemHealth()">
            <i class="bi bi-arrow-clockwise"></i>
            Recargar
        </button>
    </div>

    <div class="system-health-grid" id="systemHealthGrid">
        <div class="system-health-item <?php echo $apacheRunning ? 'is-ok' : 'is-danger'; ?>">
            <i class="bi bi-server"></i>
            <span>Apache</span>
            <strong><?php echo $apacheRunning ? 'Activo' : 'Detenido'; ?></strong>
        </div>
        <div class="system-health-item <?php echo $mariadbRunning ? 'is-ok' : 'is-danger'; ?>">
            <i class="bi bi-database-fill"></i>
            <span>MariaDB</span>
            <strong><?php echo $mariadbRunning ? 'Activo' : 'Detenido'; ?></strong>
        </div>
        <div class="system-health-item is-pending" data-health-check="permissions">
            <i class="bi bi-shield-check"></i>
            <span>Permisos</span>
            <strong>Comprobando</strong>
        </div>
        <div class="system-health-item is-pending" data-health-check="terminal">
            <i class="bi bi-terminal"></i>
            <span>Terminal</span>
            <strong>Comprobando</strong>
        </div>
        <div class="system-health-item is-pending" data-health-check="git">
            <i class="bi bi-git"></i>
            <span>Git</span>
            <strong>Comprobando</strong>
        </div>
        <div class="system-health-item is-pending" data-health-check="logs">
            <i class="bi bi-activity"></i>
            <span>Logs</span>
            <strong>Comprobando</strong>
        </div>
    </div>
</div>
