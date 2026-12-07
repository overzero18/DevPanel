# Changelog

## Unreleased

### Security

- Disabled installation of unreviewed marketplace plugins and removed unavailable default plugin sources.
- Validate plugin identifiers before composing install or uninstall paths to prevent path traversal.
- Require CSRF validation for marketplace, updater and logout operations.
- Protect first-run setup with a session-bound CSRF token and make it return 404 after completion.
- Hide the 2FA secret and QR after the 10-minute setup window that follows enabling 2FA; disable and re-enable to see them again.
- Serialize login/endpoint rate limiting with a file lock so concurrent requests cannot exceed the limit.
- Add HSTS (HTTPS only) and Permissions-Policy headers; drop the obsolete X-XSS-Protection header.
- Serve Bootstrap, Bootstrap Icons, xterm and CodeMirror from `assets/vendor/` and remove the CDN from the CSP.
- Track active sessions on the server: Settings lists them and can close one or all other sessions; a closed session is rejected on its next request.


### Changed

- Add separate "Iniciar todo" and "Apagar todo" buttons for Apache and MariaDB. Stopping runs MariaDB first and Apache last, detached, because DevPanel is served by that Apache.
- Split the 1,000-line dashboard `index.php` into `sections/dashboard/*.php` partials; the rendered HTML is unchanged.
- Document PHP 8.0 as the minimum supported version; CI uses PHP 8.2.
- Add the MIT license selected by the project owner.

## Unreleased

- Added optional local 2FA with QR setup and dependency-free SVG fallback.
- Added local API tokens with roles, expiry, rotation and last-used tracking.
- Added public config export/import without secrets.
- Added project-aware logs, visual log summaries and smarter suggestions.
- Added visual backup restore, SHA-256 diff cards, selective restore and per-file backup versions.
- Added backup schedules from UI and a due runner for cron.
- Added Docker assistant, Compose status cards and a Compose editor with validation.
- Added project template marketplace import/export with preview.
- Added granular roles and permissions for terminal, Docker, backups, Git, DB and File Manager actions.
- Added dedicated Projects, File Manager, Users, Audit, Doctor and guided installer pages.
- Added dashboard sections, onboarding checklist, guided tour, quick theme presets and theme export/import.
- Added API, visual and functional smoke scripts for local verification.
- Added release checks, CI lint workflow and generated screenshot workflow.
- Added CI smoke workflow with PHP built-in server.
- Added local `install.sh` installer.
- Added demo mode sample projects.
- Added diagnostic ZIP export.
- Added in-panel changelog page.
- Added shareable theme marketplace presets.
- Improved backup restore before/after impact view.
- Added version file, release script and tag-based GitHub release workflow.
- Added UI updater status and guarded `git pull --ff-only`.
- Added About/System Info page.
- Added config import preview assistant.
- Added maintenance mode banner.
- Added README badges and generated demo GIF.
- Added SQLite local state for API token storage outside `config.php`.
- Added separate CI/local smoke runners and PHP unit tests.
- Added clean release ZIP builder used by release checks and GitHub releases.
- Added CI Health page with local checks and optional GitHub CLI runs.
- Added local plugin catalog with enable/disable controls.
