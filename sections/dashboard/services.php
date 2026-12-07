<div class="row g-4 mt-1">

    <!-- Apache -->
    <div class="col-md-6 col-xl-3">

        <div class="dashboard-card">

            <i class="bi bi-server <?php echo $apacheRunning ? 'text-success' : 'text-danger'; ?>"></i>

            <h5>Apache</h5>

            <p class="mb-3">
                <?php echo $apacheRunning ? 'Servicio activo' : 'Servicio detenido'; ?>
            </p>

            <?php if (devpanelStackPanelCanControlServices()): ?>
            <button
                type="button"
                class="btn btn-devpanel w-100"
                onclick="controlService(
                    'apache',
                    '<?php echo $apacheRunning ? 'stop' : 'start'; ?>'
                )">

                <?php echo $apacheRunning ? 'Detener' : 'Iniciar'; ?>

            </button>
            <?php else: ?>
                <small class="text-secondary">Se controla desde el lanzador DevPanel.</small>
            <?php endif; ?>

        </div>

    </div>

    <!-- MariaDB -->
    <div class="col-md-6 col-xl-3">

        <div class="dashboard-card">

            <i class="bi bi-database-fill <?php echo $mariadbRunning ? 'text-success' : 'text-danger'; ?>"></i>

            <h5>MariaDB</h5>

            <p class="mb-3">
                <?php echo $mariadbRunning ? 'Base de datos activa' : 'Base de datos detenida'; ?>
            </p>

            <?php if (devpanelStackPanelCanControlServices()): ?>
            <button
                type="button"
                class="btn btn-devpanel w-100"
                onclick="controlService(
                    'mysql',
                    '<?php echo $mariadbRunning ? 'stop' : 'start'; ?>'
                )">

                <?php echo $mariadbRunning ? 'Detener' : 'Iniciar'; ?>

            </button>
            <?php else: ?>
                <small class="text-secondary">Se controla desde el lanzador DevPanel.</small>
            <?php endif; ?>

        </div>

    </div>

    <!-- PHP -->
    <div class="col-md-6 col-xl-3">

        <div class="dashboard-card">

            <i class="bi bi-code-slash text-warning"></i>

            <h5>PHP</h5>

            <p class="mb-3">
                PHP <?php echo phpversion(); ?>
            </p>

            <button
                type="button"
                class="btn btn-devpanel w-100">

                Información
            </button>

        </div>

    </div>

    <!-- localhost -->
    <div class="col-md-6 col-xl-3">

        <div class="dashboard-card">

            <i class="bi bi-globe text-primary"></i>

            <h5>Servidor</h5>

            <p class="mb-3">
                localhost activo
            </p>

            <a href="<?php echo htmlspecialchars($localhostUrl, ENT_QUOTES, 'UTF-8'); ?>"
                target="_blank"
                class="btn btn-devpanel w-100">

                Abrir
            </a>

        </div>

    </div>

</div>
