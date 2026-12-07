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

- Support the system Apache/PHP/MariaDB stack (`'STACK' => 'system'`) next to XAMPP: service, log, backup and database-binary paths follow the profile. In that stack the panel does not use `sudo` (Ubuntu's apache2 unit hides it from PHP on purpose); it shows the command to run instead. New `scripts/devpanel-apply-domain.sh` (validated, run by you with sudo) and `scripts/devpanel-install-system-stack.sh`.
- PHP 8.5 compatibility: explicit nullable parameter types (no more implicit-nullable deprecations). Verified with the unit tests and the full API smoke on PHP 8.5.4.
- Update vendored front-end libraries: Bootstrap 5.3.9, Bootstrap Icons 1.13.2, CodeMirror 5.65.21 and @xterm/xterm 5.5.0 (the old `xterm` package is deprecated).
- Log summary and insights only count lines from the last 7 days, so old errors no longer keep the dashboard red. The full log viewer still shows everything.
- SQLite state: wait up to 5 s for a lock instead of failing with "database is locked", and refresh a session's last activity at most once a minute.
- Confirmation dialogs honour `danger` (red confirm button); centre the notification dismiss icon; wrap long host names.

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
