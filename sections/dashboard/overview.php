<div class="row g-4 mb-4">

    <div class="col-xl-8">

        <div class="dashboard-card monitor-card">

            <div class="section-title-row">
                <div>
                    <h4 class="mb-1">Monitor Linux</h4>
                    <p class="text-secondary mb-0">Procesos con mayor uso de CPU</p>
                </div>
                <span class="live-pill">
                    <span class="status-dot"></span>
                    Tiempo real
                </span>
            </div>

            <div class="process-list" id="processList">
                <div class="process-row process-row-empty">
                    Esperando datos del sistema
                </div>
            </div>

        </div>

    </div>

    <div class="col-xl-4">

        <div class="dashboard-card monitor-card">

            <div class="section-title-row">
                <div>
                    <h4 class="mb-1">Servicios</h4>
                    <p class="text-secondary mb-0">Estado rápido del entorno local</p>
                </div>
            </div>

            <div class="service-summary">
                <div class="service-state <?php echo $apacheRunning ? 'is-online' : 'is-offline'; ?>">
                    <i class="bi bi-server"></i>
                    <span>Apache</span>
                    <strong><?php echo $apacheRunning ? 'Activo' : 'Detenido'; ?></strong>
                </div>

                <div class="service-state <?php echo $mariadbRunning ? 'is-online' : 'is-offline'; ?>">
                    <i class="bi bi-database-fill"></i>
                    <span>MariaDB</span>
                    <strong><?php echo $mariadbRunning ? 'Activo' : 'Detenido'; ?></strong>
                </div>

                <div class="service-state is-online">
                    <i class="bi bi-code-slash"></i>
                    <span>PHP</span>
                    <strong><?php echo htmlspecialchars(phpversion(), ENT_QUOTES, 'UTF-8'); ?></strong>
                </div>
            </div>

        </div>

    </div>

</div>
<div class="row g-4 mt-1" id="onboarding-section">
    <div class="col-12">
        <div class="dashboard-card onboarding-card">
            <div class="section-title-row">
                <div>
                    <h4 class="mb-1">Primeros pasos</h4>
                    <p class="text-secondary mb-0" id="onboardingSummary">Comprobando progreso del entorno.</p>
                </div>
                <div class="database-actions">
                    <button type="button" class="btn btn-outline-info" onclick="startDashboardTour()">
                        <i class="bi bi-signpost-2"></i>
                        Tour
                    </button>
                    <button type="button" class="btn btn-outline-secondary" onclick="dismissOnboarding()">
                        <i class="bi bi-eye-slash"></i>
                        Ocultar
                    </button>
                </div>
            </div>
            <div class="onboarding-progress">
                <span id="onboardingProgressBar"></span>
            </div>
            <div class="onboarding-grid" id="onboardingChecklist">
                <div class="file-manager-empty">Cargando checklist...</div>
            </div>
        </div>
    </div>
</div>
<div class="row g-4">

    <div class="col-xl-8">

        <div class="dashboard-card notifications-card">

            <div class="section-title-row">
                <div>
                    <h4 class="mb-1">Centro de notificaciones</h4>
                    <p class="text-secondary mb-0" id="notificationsSummary">Cargando eventos recientes.</p>
                </div>
                <div class="notification-actions">
                    <button type="button" class="btn btn-outline-secondary" onclick="dismissAllNotifications()">
                        <i class="bi bi-check2-all"></i>
                        Limpiar
                    </button>
                    <button type="button" class="btn btn-outline-info" onclick="loadNotifications()">
                        <i class="bi bi-arrow-clockwise"></i>
                        Recargar
                    </button>
                </div>
            </div>

            <div class="notifications-list" id="notificationsList">
                <div class="file-manager-empty">Cargando notificaciones...</div>
            </div>

        </div>

    </div>

    <div class="col-xl-4">

        <div class="dashboard-card notifications-card">

            <div class="section-title-row">
                <div>
                    <h4 class="mb-1">Actividad global</h4>
                    <p class="text-secondary mb-0">Últimos eventos del panel</p>
                </div>
            </div>

            <div class="activity-list" id="globalActivityList">
                <div class="file-manager-empty">Cargando actividad...</div>
            </div>

        </div>

    </div>

</div>
