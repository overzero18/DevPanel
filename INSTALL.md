# 🚀 DevPanel - Guía de Instalación

DevPanel es un panel de administración para XAMPP. Gestiona fácilmente tu servidor local, proyectos y bases de datos.

## 📋 Requisitos

- XAMPP instalado
- PHP 8.0+ (PHP 8.2 is used in CI)
- Apache activado
- MySQL/MariaDB activado

## 🔧 Instalación

Antes o después del setup puedes abrir el instalador guiado:

```text
http://localhost/devpanel/install.php
```

Esa pantalla resume el estado real de `config.php`, permisos, XAMPP, Git, Docker opcional, `qrencode` opcional y logs. También muestra los comandos recomendados para corregir el entorno local.

### 1. **Descargar y Posicionar**

```bash
# Clona o descarga el repositorio
git clone https://github.com/tuusuario/devpanel.git /opt/lampp/htdocs/devpanel

# O descargalo manualmente en:
/opt/lampp/htdocs/devpanel/
```

### 2. **Configuración Inicial**

```bash
# Abre en tu navegador
http://localhost/devpanel/setup.php
```

También puedes instalar/copiar el proyecto con el instalador local:

```bash
./install.sh
```

**En la página de setup:**
- ✅ Ingresa tu contraseña (mínimo 12 caracteres)
- ✅ Confirma la contraseña
- ✅ Haz clic en "Configurar Contraseña"

Queda bloqueada y responde 404 después de la primera configuración por seguridad.

Para repositorios públicos, no subas tu `config.php`. Usa `config.example.php` como plantilla y deja que cada usuario configure sus propias rutas, contraseña y datos de GitHub.

### 3. **Inicia Sesión**

```
http://localhost/devpanel/login.html
```

**Credenciales:**
- 🔑 Contraseña: La que configuraste en setup.php

## 🔐 Cambiar Contraseña

### Opción 1: Desde el Panel (Recomendado)

1. Inicia sesión en DevPanel
2. Menú lateral → **"Cambiar Contraseña"**
3. Ingresa contraseña actual + nueva contraseña
4. Haz clic en "Cambiar Contraseña"

### Opción 2: Manual (Si olvidas la contraseña)

```bash
# Genera un nuevo hash
php -r "echo password_hash('tu_nueva_contraseña', PASSWORD_BCRYPT, ['cost' => 10]);"
```

Luego edita `/opt/lampp/htdocs/devpanel/config.php` y reemplaza el valor:

```php
<?php
return [
    'DEVPANEL_PASSWORD' => '$2y$10$..tu_nuevo_hash..',
];
```

## 📁 Estructura de Archivos

```
devpanel/
├── setup.php              # 🔧 Configuración inicial (se ejecuta 1 sola vez)
├── login.html             # 🔑 Página de login
├── index.php              # 📊 Dashboard
├── change_password.php    # 🔐 Cambiar contraseña
├── config.example.php     # ⚙️ Plantilla pública de configuración
├── config.php             # 🔒 Configuración local privada, ignorada por Git
├── api/                   # 🔌 Endpoints
│   ├── login.php
│   ├── logout.php
│   ├── terminal.php
│   ├── deploy.php
│   └── ...
├── includes/
│   ├── security.php       # 🛡️ Funciones de seguridad
│   ├── services.php
│   └── ...
├── assets/
│   ├── js/app.js
│   └── css/style.css
└── logs/                  # 📝 Registro de acciones
```

## 🛡️ Seguridad

### Protecciones Implementadas

✅ **Contraseñas hasheadas** con bcrypt (PASSWORD_BCRYPT)
✅ **Rate Limiting** - Máx 5 intentos fallidos en 15 minutos
✅ **CSRF Tokens** - Validación en todos los POST
✅ **Session Security** - httponly, samesite=strict
✅ **Security Headers** - X-Frame-Options, CSP, etc.
✅ **HTTP Method Validation** - GET/POST validación
✅ **Output Sanitization** - Previene XSS
✅ **Audit Logging** - Todos los eventos se registran
✅ **File Protection** - .htaccess protege archivos sensibles
✅ **2FA opcional** - TOTP desde Ajustes → Seguridad avanzada
✅ **API tokens** - Tokens locales con rol y expiración

### 2FA y API tokens

Entra en **Ajustes → Seguridad avanzada** para activar 2FA o crear tokens.

- 2FA queda desactivado por defecto para no romper el primer login.
- Al activar 2FA, guarda el secret en tu app autenticadora antes de cerrar sesión.
- Si quieres QR visual, instala `qrencode` en el sistema; DevPanel generará el SVG localmente.
- Si `qrencode` no está instalado, DevPanel muestra un fallback local y mantiene visible el URI manual.
- Los API tokens se muestran una sola vez al crearlos.
- Cada token tiene rol y fecha de expiración.
- DevPanel registra `last_used_at` cuando un token se usa correctamente.
- Puedes rotar tokens desde la UI si quieres renovar el valor sin recrear permisos.

Ejemplo de uso:

```bash
curl -H "X-DevPanel-Token: dp_tu_token_local" \
  http://localhost/devpanel/api/logs/summary.php
```

### Configuración portable

En **Ajustes → Seguridad avanzada → Configuración portable** puedes exportar/importar un JSON sin secretos. No incluye contraseña, tokens, datos privados de GitHub ni contraseña de MariaDB.

### Usuarios y proyectos

En **Usuarios** puedes limitar qué proyectos ve cada usuario. Los roles siguen controlando permisos generales, y el acceso por proyecto limita la lista de proyectos disponible.

### Lista de despliegue seguro

DevPanel está diseñado para uso local. Si lo expones fuera de `localhost`, ponlo detrás de HTTPS y una capa de autenticación adicional de confianza. Antes de hacerlo:

1. Ejecuta **Doctor** y corrige sus avisos, especialmente permisos de `config.php`, árbol Git sucio y backups antiguos.
2. Limita `config.php` a su propietario (`chmod 600 config.php` o permisos equivalentes) y nunca lo subas al repositorio.
3. Activa 2FA para cuentas administrativas y usa tokens con el rol mínimo y caducidad corta.
4. Comprueba una restauración de backup en una carpeta nueva antes de depender de ella.
5. Mantén desactivado el marketplace externo de plugins hasta contar con fuentes revisadas, versiones fijadas y verificación de integridad.
6. Evita FTP sin cifrado para despliegues públicos; usa SFTP/FTPS configurado fuera de DevPanel cuando sea posible.

## ✅ Permisos Locales

Después de instalar, entra al dashboard y revisa **Permisos del sistema**.

Rutas importantes:

- `config.php`: escritura necesaria para guardar configuración desde la UI
- `logs/`: escritura necesaria para auditoría y notificaciones
- `tmp/`: escritura necesaria para generar ZIP
- `/opt/lampp/htdocs`: escritura necesaria para crear o clonar proyectos
- logs de XAMPP: lectura necesaria para el visor de logs

Ejemplo orientativo para un entorno local:

```bash
sudo chown -R "$USER":www-data /opt/lampp/htdocs/devpanel
chmod 775 /opt/lampp/htdocs/devpanel/logs /opt/lampp/htdocs/devpanel/tmp
chmod 664 /opt/lampp/htdocs/devpanel/config.php
```

Adapta el grupo según el usuario con el que ejecute Apache/XAMPP en tu equipo.

También puedes usar el helper local:

```bash
./scripts/fix-local-permissions.sh
FIX_HTDOCS=1 ./scripts/fix-local-permissions.sh
FIX_DOCKER=1 APACHE_USER=daemon ./scripts/fix-local-permissions.sh
```

La segunda línea pide `sudo` y permite crear/clonar proyectos directamente en `/opt/lampp/htdocs`.
La tercera línea pide `sudo` y repara el acceso local al socket de Docker para tu usuario y para Apache/XAMPP. Tras añadir el grupo `docker`, cierra sesión y vuelve a entrar para que quede aplicado de forma normal.

## 🌍 Publicar en GitHub

Antes de subir:

- No subas `config.php`
- No subas `.env`
- No subas ZIP generados
- No subas tokens, contraseñas, usuarios privados ni remotes personales
- Usa `config.example.php` como plantilla pública
- Deja que cada usuario configure GitHub desde la interfaz

Checklist rápido antes de publicar:

```bash
git status --short
./scripts/devpanel-release-check.sh
./scripts/devpanel-release.sh 1.0.0
DEVPANEL_TEST_PASSWORD=tu_password bash ./scripts/devpanel-local-smoke.sh
php scripts/devpanel-unit-tests.php
bash ./scripts/devpanel-build-release.sh
DEVPANEL_TEST_PASSWORD=tu_password ./scripts/devpanel-screenshots.sh
```

También revisa en el navegador:

- Login
- Dashboard
- Instalador guiado
- Doctor
- Usuarios
- Proyectos
- Permisos del sistema
- File Manager
- Logs
- MariaDB
- GitHub configurado por el usuario

### Logs de Auditoría

Todos los accesos se registran en:

```
/opt/lampp/htdocs/devpanel/logs/actions.log
```

Formato:
```
[2024-05-20 10:30:45] [127.0.0.1] [authenticated] [login_success] User logged in
[2024-05-20 10:31:12] [127.0.0.1] [authenticated] [execute_command] ls -la
```

## 🚀 Características

- 📊 **Dashboard** - Estado de servicios y stats del sistema
- 🖥️ **Terminal** - Ejecuta comandos seguros desde el navegador
- 📁 **Gestor de Proyectos** - Crea, abre y despliega proyectos
- 🧩 **Plantillas de Proyectos** - PHP, HTML estático, Node/Vite, Laravel starter y WordPress starter
- 🧭 **Actividad de Proyectos** - Archivos recientes, acciones y commits
- 🗄️ **MariaDB Manager** - Crear, importar, exportar y eliminar bases de datos
- 🎨 **Temas** - Dark, Cyber, Ubuntu y Glass
- ✅ **Diagnóstico de Permisos** - Detecta rutas sin escritura/lectura
- 🧭 **Instalador guiado** - Resume preparación, pasos recomendados y checks
- 🧪 **Smoke visual** - Comprueba pantallas y controles críticos con Chromium
- 🧩 **Marketplace de plantillas** - Importa/exporta plantillas JSON locales
- 🎛️ **Personalizador visual** - Acentos, densidad y ancho de sidebar por navegador
- 🧰 **Asistente Docker** - Instalación, daemon, grupo y comandos recomendados
- 🧾 **Editor Compose** - Edita y valida `docker-compose.yml` desde el panel
- 🕘 **Versionado de backups** - Consulta versiones por archivo dentro del historial
- 🧭 **Tour del dashboard** - Guía visual rápida para usuarios nuevos
- 🧪 **Modo demo** - Proyectos falsos para enseñar el panel sin tocar datos reales
- 🧰 **Diagnóstico ZIP** - Exporta checks, config pública y últimos logs
- 🧾 **Changelog en panel** - Historial visible desde la sidebar
- ℹ️ **About/System Info** - Versión, commit, rama y sistema
- ⬆️ **Updater UI** - Actualiza con Git cuando el árbol está limpio
- 🚧 **Modo mantenimiento** - Banner visible desde configuración
- 🎨 **Marketplace de temas** - Presets compartibles desde Ajustes
- 🎨 **Presets visuales** - Ocean, Forest y Mono como presets rápidos
- 📦 **Descargar ZIP** - Comprime proyectos (excluye node_modules, .git)
- 🚀 **Deploy FTP** - Sube proyectos a servidores remotos
- 🔧 **Control de Servicios** - Start/Stop/Restart Apache y MySQL
- 📝 **Ver Logs** - Acceso a logs del servidor
- 🔑 **Gestión de Contraseñas** - Cambiar contraseña seguramente

## 📝 Comandos Permitidos en Terminal

Seguridad: Solo se pueden ejecutar estos comandos:

- `ls`, `cd`, `pwd`, `cat`, `grep`, `find`
- `git`, `svn`
- `npm`, `composer`, `php`, `python`

## 🐛 Solución de Problemas

### Diagnóstico automático

```bash
./scripts/devpanel-doctor.sh
```

El doctor revisa XAMPP, PHP, Git, Docker, config local y permisos críticos.

### "Error al guardar la contraseña"

```bash
# Verifica permisos de carpeta
chmod 755 /opt/lampp/htdocs/devpanel
chmod 755 /opt/lampp/htdocs/devpanel/logs
```

### "Acceso denegado a phpmyadmin"

```bash
# Reinicia los servicios
sudo /opt/lampp/lampp restart
```

### "No puedo cambiar contraseña"

```bash
# Reset manual
php -r "echo password_hash('nueva_contraseña', PASSWORD_BCRYPT, ['cost' => 10]);"
# Copia el hash en config.php
```

## 📞 Soporte

Si encuentras problemas:

1. Revisa `/logs/actions.log` para errores
2. Verifica que Apache y MySQL estén activos
3. Asegúrate de tener permisos de carpeta correctos

## 📄 Licencia

DevPanel se distribuye bajo la [licencia MIT](LICENSE). Consulta también la [traducción informativa al español](LICENSE.es.md).

No hay una licencia pública definida todavía. No redistribuyas ni reutilices el proyecto fuera de lo permitido por su titular hasta que se añada una licencia.

---

**¡Disfruta DevPanel!** 🎉

## Pila del sistema (Apache, PHP y MariaDB de apt)

DevPanel funciona con XAMPP (por defecto) o con la pila del sistema. XAMPP para
Linux no ha pasado de PHP 8.2.12 (2023); la pila de Ubuntu recibe parches de
seguridad.

1. Instala los paquetes (ejemplo para Ubuntu 26.04):
   `sudo apt install apache2 libapache2-mod-php8.5 php8.5-cli php8.5-mysql php8.5-mbstring php8.5-xml php8.5-curl php8.5-zip php8.5-gd php8.5-sqlite3 php8.5-intl mariadb-server`
2. Pon DevPanel en `/var/www/html/devpanel` (propietario tu usuario, grupo `www-data`,
   `config.php` con modo `660`).
3. En `config.php`: `'STACK' => 'system'`, `'HTDOCS_PATH' => '/var/www/html'`,
   `'PHP_BINARY' => '/usr/bin/php'`, los logs de `/var/log/apache2` y
   `/var/log/php`, `'MYSQL_HOST' => 'localhost'` (socket Unix) y
   `'MYSQL_ERROR_LOG' => '/var/log/mysql/error.log'`.
4. `sudo ./scripts/devpanel-install-system-stack.sh` instala el ayudante de dominios
   y crea `/var/lib/devpanel/backups`.
5. Recomendado: `skip-networking` en MariaDB (solo socket) y un usuario de base de
   datos propio para DevPanel en lugar de `root`.

En esta pila el panel **no** arranca ni para servicios ni aplica dominios con `sudo`:
el servicio de Apache de Ubuntu esconde `sudo` a PHP a propósito y DevPanel respeta
ese endurecimiento. Muestra el comando para ejecutarlo en un terminal
(`sudo systemctl restart apache2`, `sudo devpanel-apply-domain dominio.test /ruta`).
Para lanzar la pila desde el escritorio puedes usar un script con `systemctl`.
