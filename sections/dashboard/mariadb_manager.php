<!-- MariaDB Manager -->
<div class="row mt-5" id="mariadb-manager">

    <div class="col-12">

        <div class="dashboard-card database-manager-card">

            <div class="section-title-row">
                <div>
                    <h4 class="mb-1">MariaDB</h4>
                    <p class="text-secondary mb-0">Bases de datos locales, creación y backups SQL.</p>
                </div>
                <button type="button" class="btn btn-devpanel" onclick="createDatabase()">
                    <i class="bi bi-database-add"></i>
                    Crear DB
                </button>
            </div>

            <div class="database-toolbar">
                <button type="button" class="btn btn-outline-info" onclick="loadDatabases()">
                    <i class="bi bi-arrow-clockwise"></i>
                    Recargar
                </button>

                <button type="button" class="btn btn-outline-warning" onclick="createDatabaseUser()">
                    <i class="bi bi-person-plus"></i>
                    Crear usuario
                </button>
            </div>

            <div class="database-list" id="databaseList">
                <div class="file-manager-empty">Cargando bases de datos...</div>
            </div>

            <div class="database-users">
                <h5 class="mb-3">Usuarios</h5>
                <div class="database-list" id="databaseUsersList">
                    <div class="file-manager-empty">Cargando usuarios...</div>
                </div>
            </div>

        </div>

    </div>

</div>
