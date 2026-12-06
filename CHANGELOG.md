# Changelog

All notable changes to Site Manager are listed here. The format follows [Keep a Changelog](https://keepachangelog.com/)
and the project uses [Semantic Versioning](https://semver.org/).

## [0.1.0] - 2026-12-06

### Added
- Package `pkg_sitemanager` with the component `com_sitemanager`, the Web Services plugin `plg_webservices_sitemanager`
  and the system plugin `plg_system_sitemanager`, for Joomla 6.0+ and PHP 8.3+.
- REST API under `/api/index.php/v1/sitemanager/…` and a remote MCP server (Streamable HTTP, JSON-RPC 2.0) at
  `/api/index.php/v1/sitemanager/mcp`, both served by one shared service layer (Gateway) so every check runs in one place.
- The feature switchboard: 23 features, each Off / Read only / Read and write, with a risk label, user groups and a
  plain-language description; presets Look only, Content editor, Designer and Full control.
- Features: site information, health check, cache, media and files, templates, content, menus, modules, page builders
  (SP Page Builder adapter), extension settings, language overrides, redirects, scheduled tasks, users and groups, global
  configuration, maintenance mode, extension updates, install and uninstall, Joomla core update, PHP files, whole-site
  file access, database, Joomla console commands.
- Safety: master switch (off after installation) with time limit, emergency stop (button and `sitemanager.stop` file),
  Joomla API token authentication, HTTPS only, IP allowlist, rate limit, two-step confirmation (code or admin approval),
  protected list, lock-out protection, automatic backups and Undo, activity log with CSV export, dry run on every write,
  path, file-type, MIME, SVG, zip, PHP-syntax and SQL checks, masked errors, e-mail alerts.
- MCP tools grouped by feature with `readOnlyHint` / `destructiveHint` annotations; the tool list always matches the
  switchboard; `describe_site` tool.
- Admin screens: Dashboard, Features, Activity log, Backups, Pending approvals, How to connect; settings in Options.
- PHPUnit test suite, README, security note.
