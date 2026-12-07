<!-- Accesos rápidos -->
<div class="row mt-5" id="projects">

    <div class="col-12">

        <div class="dashboard-card">

            <h4 class="mb-4">
                Accesos rápidos
            </h4>

            <div class="d-flex flex-wrap gap-3">

                <a href="<?php echo htmlspecialchars($phpMyAdminUrl, ENT_QUOTES, 'UTF-8'); ?>"
                    target="_blank"
                    class="btn btn-devpanel">

                    <i class="bi bi-database-fill"></i>
                    phpMyAdmin
                </a>

                <a href="<?php echo htmlspecialchars($localhostUrl, ENT_QUOTES, 'UTF-8'); ?>"
                    target="_blank"
                    class="btn btn-devpanel">

                    <i class="bi bi-house-fill"></i>
                    localhost
                </a>

                <button
                    type="button"
                    class="btn btn-devpanel"
                    data-bs-toggle="modal"
                    data-bs-target="#createProjectModal">

                    <i class="bi bi-plus-circle-fill"></i>
                    Nuevo Proyecto
                </button>

            </div>

        </div>

    </div>

</div>

<!-- Proyectos -->
<div class="row mt-5">

    <div class="col-12">

        <div class="dashboard-card">

            <div class="section-title-row">
                <div>
                    <h4 class="mb-1">
                        Proyectos detectados
                    </h4>
                    <p class="text-secondary mb-0">
                        <?php echo $projectCount; ?> proyectos en <?php echo htmlspecialchars($htdocsPath, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                </div>

                <div class="project-summary">
                    <span>
                        <i class="bi bi-stack"></i>
                        <?php echo htmlspecialchars($mainProjectType, ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                    <span>
                        <i class="bi bi-pencil-square"></i>
                        <?php echo $writableProjectCount; ?> editables
                    </span>
                </div>
            </div>

            <div class="row g-4">

                <?php if (!$projects): ?>

                    <div class="col-12">
                        <div class="file-manager-empty">
                            No hay proyectos detectados todavía.
                        </div>
                    </div>

                <?php endif; ?>

                <?php foreach ($projects as $project): ?>

                    <div class="col-md-6 col-xl-4">

                        <div class="project-card h-100 d-flex flex-column">

                            <div class="project-card-header">
                                <span class="project-icon">
                                    <i class="bi <?php echo !empty($project['internal']) ? 'bi-speedometer2' : 'bi-folder-fill'; ?>"></i>
                                </span>

                                <div class="project-badges">
                                    <?php if (!empty($project['internal'])): ?>
                                        <span class="is-internal">panel</span>
                                    <?php endif; ?>
                                    <span><?php echo htmlspecialchars($project['type'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span class="<?php echo $project['writable'] ? 'is-writable' : 'is-readonly'; ?>">
                                        <?php echo $project['writable'] ? 'editable' : 'solo lectura'; ?>
                                    </span>
                                </div>
                            </div>

                            <h5 class="mt-3">
                                <?php echo htmlspecialchars($project['name'], ENT_QUOTES, 'UTF-8'); ?>
                            </h5>

                            <p class="small text-secondary mb-1">
                                <?php echo htmlspecialchars($project['path'], ENT_QUOTES, 'UTF-8'); ?>
                            </p>

                            <div class="project-meta">
                                <span>
                                    <i class="bi bi-hdd"></i>
                                    <?php echo $project['size']; ?> MB
                                </span>
                                <span>
                                    <i class="bi bi-clock-history"></i>
                                    <?php echo htmlspecialchars($project['modified_label'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </div>

                            <?php if ($project['git']['enabled']): ?>
                                <div class="project-git-status <?php echo $project['git']['dirty'] ? 'is-dirty' : 'is-clean'; ?>">
                                    <i class="bi bi-git"></i>
                                    <span><?php echo htmlspecialchars($project['git']['branch'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <strong>
                                        <?php echo $project['git']['dirty']
                                            ? $project['git']['changes'] . ' cambios'
                                            : 'limpio'; ?>
                                    </strong>
                                </div>

                                <div class="project-git-actions">
                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary btn-sm"
                                        data-path="<?php echo htmlspecialchars($project['path'], ENT_QUOTES, 'UTF-8'); ?>"
                                        onclick="runGitAction(this.dataset.path, 'status')">
                                        Status
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-outline-info btn-sm"
                                        data-path="<?php echo htmlspecialchars($project['path'], ENT_QUOTES, 'UTF-8'); ?>"
                                        onclick="runGitAction(this.dataset.path, 'log')">
                                        Commits
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-outline-warning btn-sm"
                                        data-path="<?php echo htmlspecialchars($project['path'], ENT_QUOTES, 'UTF-8'); ?>"
                                        onclick="runGitAction(this.dataset.path, 'pull')">
                                        Pull
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-outline-success btn-sm"
                                        data-path="<?php echo htmlspecialchars($project['path'], ENT_QUOTES, 'UTF-8'); ?>"
                                        onclick="runGitAction(this.dataset.path, 'push')">
                                        Push
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-outline-light btn-sm"
                                        data-path="<?php echo htmlspecialchars($project['path'], ENT_QUOTES, 'UTF-8'); ?>"
                                        onclick="runGitAction(this.dataset.path, 'branches')">
                                        Ramas
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary btn-sm"
                                        data-path="<?php echo htmlspecialchars($project['path'], ENT_QUOTES, 'UTF-8'); ?>"
                                        onclick="setGitRemote(this.dataset.path)">
                                        Remote
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary btn-sm"
                                        data-path="<?php echo htmlspecialchars($project['path'], ENT_QUOTES, 'UTF-8'); ?>"
                                        onclick="checkoutGitBranch(this.dataset.path)">
                                        Cambiar
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary btn-sm"
                                        data-path="<?php echo htmlspecialchars($project['path'], ENT_QUOTES, 'UTF-8'); ?>"
                                        onclick="createGitBranch(this.dataset.path)">
                                        Nueva rama
                                    </button>
                                </div>
                            <?php endif; ?>

                            <!-- Botones -->
                            <div class="project-actions mt-auto">

                                <!-- Abrir proyecto -->
                                <a href="<?php echo $project['url']; ?>"
                                    target="_blank"
                                    class="btn btn-devpanel">

                                    <i class="bi bi-box-arrow-up-right"></i>
                                    Abrir
                                </a>

                                <!-- Carpeta -->
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary"
                                    data-path="<?php echo htmlspecialchars($project['path']); ?>"
                                    onclick="openFolder(this.dataset.path)">

                                    <i class="bi bi-folder2-open"></i>
                                    Carpeta
                                </button>

                                <!-- VS Code -->
                                <button
                                    type="button"
                                    class="btn btn-outline-info"
                                    data-path="<?php echo htmlspecialchars($project['path']); ?>"
                                    onclick="openVSCode(this.dataset.path)">

                                    <i class="bi bi-code-square"></i>
                                    VS Code
                                </button>

                                <button
                                    type="button"
                                    class="btn btn-outline-info"
                                    data-path="<?php echo htmlspecialchars($project['path'], ENT_QUOTES, 'UTF-8'); ?>"
                                    onclick="openProjectTerminal(this.dataset.path)">

                                    <i class="bi bi-terminal"></i>
                                    Terminal
                                </button>
                                

                                <!-- ZIP -->
                                <button
                                type="button"
                                class="btn btn-outline-warning"
                                data-project="<?php echo htmlspecialchars($project['name']); ?>"
                                data-path="<?php echo htmlspecialchars($project['path']); ?>"
                                onclick="openDeployModal(this.dataset.project, this.dataset.path)">

                                <i class="bi bi-file-earmark-zip"></i>
                                Exportar / Deploy
                            </button>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

    </div>

</div>
