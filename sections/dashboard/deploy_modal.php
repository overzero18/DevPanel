<!-- Modal Deploy -->
<div class="modal fade"
    id="deployModal"
    tabindex="-1"
    aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title">
                    Exportar / Deploy
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>

            </div>

            <div class="modal-body">

                <input
                    type="hidden"
                    id="deployProjectPath">

                <!-- Tipo -->
                <div class="mb-3">

                    <label class="form-label">
                        Acción
                    </label>

                    <select
                        id="deployType"
                        class="form-select"
                        onchange="toggleDeployOptions()">

                        <option value="zip">
                            Generar ZIP
                        </option>

                        <option value="ftp">
                            Deploy FTP / Strato
                        </option>

                    </select>

                </div>

                <!-- FTP -->
                <div id="ftpOptions" style="display:none;">

                    <div class="mb-3">

                        <label class="form-label">
                            Host FTP
                        </label>

                        <input
                            type="text"
                            id="ftpHost"
                            class="form-control">

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Usuario
                        </label>

                        <input
                            type="text"
                            id="ftpUser"
                            class="form-control">

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Password
                        </label>

                        <input
                            type="password"
                            id="ftpPass"
                            class="form-control">

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Ruta remota
                        </label>

                        <input
                            type="text"
                            id="ftpRemote"
                            class="form-control"
                            value="/">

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
                    class="btn btn-warning"
                    onclick="executeDeploy()">

                    Ejecutar
                </button>

            </div>

        </div>

    </div>

</div>
