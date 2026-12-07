<!-- Modal crear proyecto -->
<div class="modal fade" id="createProjectModal" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title">
                    Crear nuevo proyecto
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>

            </div>

            <div class="modal-body">

                <label class="form-label">
                    Nombre del proyecto
                </label>

                <input
                    type="text"
                    id="projectName"
                    class="form-control"
                    placeholder="ejemplo: catalogo">

                <small class="text-secondary">
                    Solo letras, números, guiones y guiones bajos.
                </small>

                <div class="project-template-picker mt-4">
                    <label class="form-label">
                        Plantilla
                    </label>

                    <div class="project-template-grid">
                        <?php foreach ($projectTemplates as $templateKey => $template): ?>
                            <label class="project-template-option">
                                <input
                                    type="radio"
                                    name="projectTemplate"
                                    value="<?php echo htmlspecialchars($templateKey, ENT_QUOTES, 'UTF-8'); ?>"
                                    <?php echo $templateKey === 'php' ? 'checked' : ''; ?>>
                                <span>
                                    <strong><?php echo htmlspecialchars($template['label'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <small><?php echo htmlspecialchars($template['description'], ENT_QUOTES, 'UTF-8'); ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>

            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal">

                    Cancelar
                </button>

                <button
                    type="button"
                    class="btn btn-devpanel"
                    onclick="createProject()">

                    Crear proyecto
                </button>

            </div>

        </div>

    </div>

</div>
