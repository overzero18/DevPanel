<!-- Logs -->
<div class="row mt-5" id="logs-section">

    <div class="col-12">

        <div class="dashboard-card log-viewer-card">

            <div class="log-viewer-header">

                <div>
                    <h4 class="mb-1">Logs reales</h4>
                    <p class="text-secondary mb-0" id="logMeta">
                        Selecciona un log para inspeccionar el entorno.
                    </p>
                </div>

                <div class="log-actions">
                    <label class="form-check form-switch mb-0">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            id="logsAutoRefresh"
                            checked>
                        <span class="form-check-label">Auto</span>
                    </label>

                    <button
                        type="button"
                        class="btn btn-outline-info"
                        onclick="loadLogs()">

                        <i class="bi bi-arrow-clockwise"></i>
                        Recargar
                    </button>
                </div>

            </div>

            <div class="log-toolbar">
                <div class="log-tabs" role="tablist" aria-label="Tipos de log">
                    <button type="button" class="log-tab active" data-log-type="apache_error">Apache error</button>
                    <button type="button" class="log-tab" data-log-type="apache_access">Apache access</button>
                    <button type="button" class="log-tab" data-log-type="php">PHP</button>
                    <button type="button" class="log-tab" data-log-type="mariadb">MariaDB</button>
                    <button type="button" class="log-tab" data-log-type="devpanel">DevPanel</button>
                </div>

                <div class="log-controls">
                    <input
                        type="search"
                        id="logSearch"
                        class="form-control"
                        placeholder="Filtrar texto">

                    <select id="logLines" class="form-select">
                        <option value="50">50 líneas</option>
                        <option value="120" selected>120 líneas</option>
                        <option value="250">250 líneas</option>
                        <option value="500">500 líneas</option>
                    </select>

                    <select id="logProject" class="form-select">
                        <option value="">Todos</option>
                        <?php foreach ($projects as $project): ?>
                            <option value="<?php echo htmlspecialchars($project['name'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($project['name'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <pre
                id="logsContainer"
                class="devpanel-log-panel">

Cargando logs...

            </pre>

            <div class="log-insights-panel">
                <div class="section-title-row">
                    <div>
                        <h5 class="mb-1">Insights</h5>
                        <p class="text-secondary mb-0" id="logInsightsSummary">Errores y avisos recientes.</p>
                    </div>
                    <button type="button" class="btn btn-outline-info btn-sm" onclick="loadLogInsights()">
                        <i class="bi bi-lightning-charge"></i>
                        Analizar
                    </button>
                </div>
                <div class="activity-list" id="logInsightsList">
                    <div class="file-manager-empty">Sin análisis cargado.</div>
                </div>
            </div>

            <div class="log-health-panel">
                <div class="section-title-row">
                    <div>
                        <h5 class="mb-1">Errores por categoría</h5>
                        <p class="text-secondary mb-0">Seguridad, permisos, PHP, Apache y MariaDB.</p>
                    </div>
                    <button type="button" class="btn btn-outline-info btn-sm" onclick="loadLogSummary()">
                        <i class="bi bi-bar-chart"></i>
                    </button>
                </div>
                <div class="log-summary-grid" id="logSummaryGrid">
                    <div class="file-manager-empty">Cargando resumen...</div>
                </div>
            </div>

        </div>

    </div>

</div>
