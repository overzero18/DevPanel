<!-- Actividad de proyectos -->
<div class="row mt-5" id="project-activity">

    <div class="col-12">

        <div class="dashboard-card project-activity-card">

            <div class="section-title-row">
                <div>
                    <h4 class="mb-1">Actividad de proyectos</h4>
                    <p class="text-secondary mb-0">Archivos recientes, acciones del panel y últimos commits.</p>
                </div>

                <div class="project-activity-controls">
                    <select id="projectActivitySelect" class="form-select">
                        <?php foreach ($projects as $project): ?>
                            <option value="<?php echo htmlspecialchars($project['path'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($project['name'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="button" class="btn btn-outline-info" onclick="loadProjectActivity()">
                        <i class="bi bi-arrow-clockwise"></i>
                        Recargar
                    </button>
                </div>
            </div>

            <div class="project-activity-grid">
                <div class="activity-column">
                    <h5>Archivos recientes</h5>
                    <div id="projectRecentFiles" class="activity-list">
                        <div class="file-manager-empty">Selecciona un proyecto.</div>
                    </div>
                </div>

                <div class="activity-column">
                    <h5>Acciones</h5>
                    <div id="projectActions" class="activity-list">
                        <div class="file-manager-empty">Sin acciones cargadas.</div>
                    </div>
                </div>

                <div class="activity-column">
                    <h5>Commits</h5>
                    <div id="projectCommits" class="activity-list">
                        <div class="file-manager-empty">Sin commits cargados.</div>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>
