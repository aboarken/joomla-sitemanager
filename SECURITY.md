# Site Manager – security note

Site Manager gives an AI assistant (or any API client) access to a Joomla site through a REST API and an MCP server.
**Full control is possible, but every feature is a separate switch.** This note explains what each feature allows, how
risky it is, and what the package can never do, whatever the switches say.

## Before anything works

After installation **nothing is reachable**:

* The **master switch** is OFF. While it is off, every REST endpoint and the MCP server answer `403`.
  It closes Site Manager only: Joomla's own Web Services API stays open to anyone who holds a valid Joomla API token,
  with the Joomla rights of that token's user. Give the AI assistant its own account in its own user group, not a
  Super User's token (README, "Give the AI assistant its own account"). The setup on the Connect screen puts that group directly under Public, so it inherits no Joomla rights, denies it the administrator and site login, and the assistant
  cannot put anyone into a group that can sign in to the administrator, nor change the email address, username or
  password of such an account or of its own. Settings that decide who can register and in which group, where Joomla
  updates come from, and the mail and session servers are not changed through the API either. The Dashboard warns when a Super User has an
  active API token.
  On Joomla 4 and older Joomla 5 releases, which do not check a per-component permission on their web services, Site
  Manager's system plugin refuses the token of the account the setup button made everywhere but on Site Manager's own
  API; an account set up by hand on those versions is not covered.
* Site Manager's **security options** (allowed folders and file types, console commands, the PHP program, the IP
  allowlist, HTTP on localhost, the confirmation mode and the limits) can be changed only by a Super User, even by
  administrators who have *Configure Options* on the component.
* A **request waiting for approval** stores who asked and from where, never its parameters, so passwords sent with
  it do not end up in the database.
* **Every permission is Off for every user group**, Super Users too, until an administrator turns it on.
* Requests need a valid **Joomla API token** (core *API Authentication – Web Services Joomla Token* plugin) of a user in
  a group with at least one permission, over **HTTPS**.

## Always-on safety (cannot be turned off)

| Protection | What it does |
|---|---|
| Least privilege per permission | A permission can be limited to chosen actions and can turn itself off after a time limit. The list of actions holds only what the permission's position allows (no delete action with *Write*, no change with *Read*), on the screen and when it is saved; a group can keep its permissions to its own members. Ticking more actions, lengthening a time limit, giving every item of a High or Critical permission, or letting the groups under a group have its permissions again needs the Super User's password where the permission needs one. Findings from the log only ever lower a permission. |
| Limits cannot be left through another group or tool | "No more than the assistant has" compares position, items, approval, allowed actions and time limit before an account is put into a group. A permission limited to some actions counts, for tools of other permissions and for Undo, as the highest of those actions. Accounts are not put into groups that see a viewing access level the assistant lacks. |
| Backups of two sites in one folder | Sites next to each other use the same `sitemanager` folder. Every backup file carries a mark of its site; clean-up and uninstall touch only that site's files. |
| Switch per user group | Under the master switch, each user group has its own switch with the same time limits. A group is off until an administrator turns it on, and a group that is off gives nothing, whatever its permissions say. When an account is given groups through the API, a group that is off still counts with the permissions it has stored. |
| Master switch + time limit | Access for 1 hour / 4 hours / 1 day / 1 week / until turned off. When the time runs out the switch turns itself off (checked on every request and by the system plugin). |
| System plugin | The plugin *System - Site Manager* carries part of the protection (the security options, Joomla's own config route, the assistant's token on Joomla 4). While it is disabled the API answers `503 plugin_off`. |
| Uninstall | The account made by the setup button is closed: the user is blocked, its API token removed, and its group loses the web services login. |
| Emergency stop | A file named `sitemanager.stop` in the site root, or the **Stop now** button, switches everything off at once. Works even when nobody can log in (create the file by FTP). |
| Token list | The *Users* screen lists every user with an active API token and can switch tokens off at once (a Super User's only by a Super User). |
| Authentication | Joomla API token only (`Authorization: Bearer …` or `X-Joomla-Token`; a username and password is refused even when Joomla's Basic authentication plugin is enabled), at least one permission for one of the user's groups, HTTPS only, optional IP allowlist (addresses and CIDR ranges), rate limit per user (default 120/minute; every message of an MCP batch counts, at most 20 per batch). The client address is taken from the connection; `X-Forwarded-For` is only read when *Behind Load Balancer* is on in the Global Configuration, and then only its last entry. |
| Permissions per user group | Each Joomla user group has its own position (Off / Read only / Read and write) for every permission; a user gets the highest of their groups. Every permission can be limited to chosen items (folders, categories, menus, module positions, user groups, settings groups, tables, commands, tools…); anything else is hidden and refused (`outside_permission`), including the tables a SQL statement names. Changing a user needs every group of that user, so a limited group never reaches a Super User. Whole-table actions (tree rebuilds, recursive listing of the whole site) need the permission without a limit. |
| Joomla permissions | On top of the switches, Joomla's own ACL is checked on the server for every content, menu, module, template-style, redirect, override and task change (`core.create`, `core.edit`, `core.edit.state`, `core.delete` on the item or its category). Joomla 6.2.1+ also asks for `core.api` on the component. |
| Super User actions | Only a Super User, after typing the password again, can turn on a Critical permission for a user group or widen what it is limited to. Only Super Users download or restore backups and approve pending requests in the admin. Five wrong passwords lock the check for 15 minutes and send an alert. |
| Two-step confirmation | Every write of a Critical permission, install/uninstall, core update, database writes and folder deletion: by default an administrator must approve the request in *Approvals* first (setting *Approval in the Joomla admin*). Optional mode: the first request returns a summary and a code valid 5 minutes, bound to the user, the action and the exact parameters, usable once. In both modes the description shows the lines, the whole SQL statement or the PHP files in a zip, says when something is cut, and the approval holds only while the zip file or package it describes is unchanged. An administrator can revoke an approval until the assistant has used it; revoking and using it at the same moment cannot both succeed. |
| Protected list | Never disabled or uninstalled: this package, authentication/login plugins, the API token plugins, Site Manager's web-services plugin, the default site and administrator templates, all Joomla core extensions. |
| Accounts and groups | Through the API nobody is put into a user group that opens the administrator or has more Site Manager permissions than the assistant, nor (unless the assistant has *Content* on Write for everything) into a group that may write content with Joomla's own rights, such as Author, Editor or Publisher, and the email address, username, password and groups of an account in such a group are not changed. Each group is looked at by itself, so a "Denied" from another group cannot hide an administrator's account. A group that opens the administrator is not moved or deleted. An Undo through the API follows the same rules. |
| Lock-out protection | Refuses: deleting/blocking the token user or changing its password or groups, removing the last active Super User, changing the site secret or database settings, turning off the token plugins. |
| Automatic backups | Before every change to a file, folder, page, setting, extension, user, configuration value or database row. Full-site backup (files + database) before core updates and before installing or uninstalling extensions. Stored in the folder `sitemanager` next to the site folder (outside the web root) when possible, otherwise in a folder inside `administrator/` protected by `.htaccess`, `web.config` and `index.html`. The place is fixed and cannot be set in the options, so an administrator cannot make Site Manager write backups anywhere else on the server; links are not followed, and an existing `sitemanager` folder with other content is never taken over. Uninstalling only deletes folders that carry the Site Manager mark. The backup folder cannot be read, zipped, copied or changed through the API. |
| Undo | Every logged change with a backup has a *Restore* button in the admin and the `log_restore` tool / `POST log/{id}/restore` endpoint. A restore is itself backed up. A restore needs the same switch, groups, allowed area, file-type rules and confirmation as the change it undoes; users who are not Super Users only see their own backups. Through the API, an Undo that removes what the change created (a new file, folder or rows) needs *Modify*. |
| Viewing access levels | An item with a viewing access level the account does not have (for example *Super Users*) is not listed, read, changed or deleted, and an item is given only a level the account has. |
| Personal data | The activity log and the approval requests hold a user id, user name and IP address. They are kept for the days set for the log, and the privacy plugin adds them to Joomla's privacy export and removes the user name and IP address on a removal request. |
| Activity log | Every request, refused ones too (refused ones up to the rate limit a minute for each user and address, so the log cannot be filled): time, user, IP, transport, feature, action, target, result, HTTP status, error. Filterable, CSV export, kept 90 days (setting). There is no API to change or delete it. |
| Dry run | Every write accepts `dry_run` and then only reports what would change. |
| Path checks | Paths are relative to the Joomla root; `..`, null bytes, absolute paths, drive letters, UNC paths, stream wrappers, Windows short names, device names, `: * ? " < > |` and trailing dots are refused; the real path (symlinks resolved) must stay inside the allowed area. |
| Never-written files | `configuration.php` (read-only, secrets masked), `.htaccess` / `web.config` (only with *PHP files* on Read and write, with two-step confirmation), `.user.ini`, `php.ini`, `.htpasswd`, `sitemanager.stop`, and every file of this package. |
| File types | Allowed list (editable). PHP-type files (`php phtml phar php3-8 pht phps inc ini xml`; Joomla's forms are XML and can name a PHP function to call) only with the *PHP files* feature, and only inside template areas or the whole-site area. Copy, move, unzip and Undo run the same checks as a write. Programs (`exe sh bat cgi pl py …`) never — also when hidden in a double extension such as `x.php.jpg`. Real content type (MIME) checked against the extension; PHP code and executables are refused in non-PHP files; SVG files are cleaned (scripts, event handlers, external references, DOCTYPE/entities); zips are checked file by file before anything is extracted (one bad file rejects the whole zip; no symlinks, no traversal, no zip bombs). Size limits per type, never above the server's upload limit. |
| PHP syntax check | Every PHP write is checked with `php -l` (or PHP's own parser when no PHP binary can be started) and refused on errors. |
| SQL checks | One statement, `SELECT` / `SHOW` (tables, columns, indexes) / `INSERT` / `UPDATE` / `DELETE` on this site's own tables only. In the place of a table only a real table the user may reach is accepted (or a name defined by `WITH` at the start, after its definition), never an alias. Refused: comments that hide code, double-quoted strings on MySQL, unusual identifier quoting, user variables, server functions that read files or other schemas, tables with secrets (users' passwords and tokens, sessions, extension settings, Site Manager's own tables) and a `LIMIT` above the row limit. List sorting only accepts the columns Joomla's own list accepts. |
| Outgoing addresses | Install from URL and update downloads only go to public `http(s)` addresses; private, loopback, link-local, multicast and other special addresses are refused. Every redirect is checked the same way, the connection goes to the address that was checked, the download is limited to 64 MB, must be a zip file and is stored under a name Site Manager chooses. |
| Secrets in settings | Licence keys, API keys, passwords and tokens in the settings of template styles, extensions, modules, menu items and tasks are shown as `********`. Sending that value back in an update leaves the stored secret unchanged. |
| Secrets by value | The site's own secrets are collected (the passwords and keys of `configuration.php`, and the secret settings of extensions, modules, menu items, template styles, scheduled tasks and mail templates) and replaced by `[secret]` in every response and error message, whatever tool produced it. This also catches the value in another letter case, written backwards or as hexadecimal. Values under 8 characters, plain words and plain numbers are covered by name only. The value is also recognised URL-encoded, HTML-encoded, as base64 and in a file saved as UTF-16. A change list never names a setting that holds a key or password, so a guess cannot be checked against the stored value. |
| Secrets in files | A configuration file is masked whatever its name (a copy such as `configuration.php.bak` or `old-config.txt` is recognised by its content), and every setting whose name says it is a secret is masked, not only Joomla's own. Passwords and keys written into PHP, JSON and YAML files (`$apiSecret = '…'`, `'password' => '…'`, `"api_key": "…"`) are shown as `[secret]`; saving the file puts the real values back, and a write that would destroy a hidden value is refused. Files that exist to hold credentials (`auth.json`, `.env`, `secrets.json`, service-account files, `wp-config.php`) are never read. The same applies to search results, to zips made by Site Manager (masked files are left out) and to reading a zip (refused when it holds a configuration, a credentials file or a database dump). A copy or a move is refused when the file would show more in its new place or under its new name (a credentials file renamed, a JSON file with keys saved as `.txt`, a log file taken out of the log folder). Private keys in PEM form are hidden in any text. |
| Secrets in logs | Lines of the Joomla and PHP logs lose `password=…`, `token: …`, Bearer and Basic headers, passwords inside addresses and the arguments of stack traces, in *Health check* and when a log file is read as a file. |
| Secrets in the database | Never read, by a query or inside a write: users, sessions, remember-me keys, multi-factor secrets, API token seeds, extension settings, update sites and pending updates (download keys), mail templates, scheduled tasks and Site Manager's own state. The settings column (`params`) of modules, menu items and template styles is not reached through the database permission at all: a query on those tables must name real columns of them, and `params`, `*`, the row as a whole and new column names (`AS x(c1, c2…)`) are refused (the Modules, Menus and Templates tools show the settings, masked). Settings stored as JSON in other tables are masked in every column of a result. Functions that re-encode a value (`HEX`, `ENCODE`, `TO_BASE64`…) are refused. |
| Error messages | Never contain secrets, password hashes or full server paths (paths are masked). |
| E-mail alerts | To Super Users (setting, default off): master switch turned on, a Critical permission turned on or widened, emergency stop, 10 refused requests in a row. |
| Core web services | The system plugin stops Joomla's own web services from changing Site Manager's settings or switching its plugins off. |

## The features

| # | Feature | Risk | Default | Read only allows | Read and write also allows |
|---|---|---|---|---|---|
| 1 | Site information | Low | Off | Versions, PHP settings, languages, disk space, folder permissions, System Information (no secrets) | – |
| 2 | Health check | Low | Off | Joomla's checks (installer warnings, database schema, permissions), outdated extensions, last 200 lines of the PHP/Joomla error logs (paths masked) | – |
| 3 | Cache | Low | Off | Cache groups and sizes | Clearing Joomla's and page builders' caches |
| 4 | Media and files | Medium | Off | Listing, reading, searching, zipping files in the allowed areas | Writing, moving, copying, deleting files and folders, unzipping |
| 5 | Templates | Medium | Off | Templates, styles, their settings and files (non-PHP) | Changing styles and settings, writing template files |
| 6 | Content | Medium | Off | Articles, categories, tags, fields, contacts, workflows | Creating, changing, deleting them through Joomla's models |
| 7 | Menus | Medium | Off | Menus and menu items | Creating, changing, deleting them |
| 8 | Modules | Medium | Off | Site and administrator modules, positions, assignments | Creating, changing, deleting them |
| 9 | Page builders | Medium | Off | Pages of supported builders | Creating, changing, deleting pages in the builder's own format. Texts are filtered like an article's (no script), settings that hold script are refused, keys and passwords in element settings are hidden |
| 10 | Extension settings | Medium | Off | Extensions and their settings | Changing settings, enabling/disabling (never the protected list) |
| 11 | Language overrides | Medium | Off | Overrides | Adding, changing, deleting overrides |
| 12 | Redirects | Medium | Off | Redirect links | Adding, changing, deleting redirects |
| 13 | Scheduled tasks | Medium | Off | Tasks | Enabling, disabling, running tasks (no creating or editing; secrets in a task's settings and web address are hidden) |
| 14 | Users and groups | High | Off | Users (never password hashes or MFA secrets), groups, access levels, notes | Creating, changing, deleting them (lock-out protection always applies) |
| 15 | Global configuration | High | Off | Settings (secrets only as "set"/"not set") | Changing allowed settings through Joomla's Global Configuration model |
| 16 | Maintenance mode | High | Off | Online/offline status | Taking the site offline with a message (optionally for a set time) and back online |
| 17 | Extension updates | High | Off | Available updates | Looking for updates (Write) and installing them from each extension's own update server |
| 18 | Install and uninstall | High | Off | Installed extensions | Installing from a zip or URL (zip files up to 64 MB; the zips inside a package are checked too), uninstalling (full backup + confirmation; never the protected list) |
| 19 | Joomla core update | High | Off | Available core update | Installing it through Joomla's own updater after a full backup (confirmation) |
| 20 | PHP files | **Critical** | Off | PHP files in the template folders (and the whole site with feature 21) | Writing PHP files (syntax-checked, confirmation) |
| 21 | Whole-site file access | **Critical** | Off | Every file of the Joomla folder (configuration.php masked) | Writing outside the allowed areas (confirmation) |
| 22 | Database | **Critical** | Off | SELECT on the Joomla database (prefix handled, row limit, time limit) | INSERT, UPDATE, DELETE with dry run, row backup and confirmation |
| 23 | Joomla console commands | **Critical** | Off | Read-only commands the admin ticked | Other ticked commands (confirmation) |

Turning on a Critical permission for a user group, or widening what it is limited to, needs the administrator's password, shows a red warning and
sends an e-mail alert when e-mail alerts are on.

## Never possible, whatever the switches say

* Free shell commands on the server. Console commands are only Joomla's own `cli/joomla.php` commands from the ticked
  list, started without a shell, with checked arguments.
* Database `DROP`, `TRUNCATE`, `ALTER`, `GRANT`, `CREATE USER` (any `CREATE`), file access (`INTO OUTFILE`,
  `LOAD_FILE`, `COPY`…), several statements at once, executable comments, or any other database or schema
  (`information_schema`, `mysql`, `pg_catalog`, `otherdb.table`…).
* Writing `configuration.php`, or showing its secrets (database password, secret key, SMTP password) — also not
  through a copy, a zip, a search or a restore. Settings that could run a program or move Joomla's folders (`sendmail`
  path, mailer other than PHP mail / SMTP, cache and session paths, proxy and load-balancer settings) cannot be changed.
* Showing password hashes.

### What masking cannot promise

* **Secrets Site Manager does not know.** A password that an extension keeps in its own database table, or in a
  file in a form the masks do not recognise (built from pieces, in a sentence, in a format other than PHP, JSON or
  YAML), is read like any other content by a user group with *Database*, *PHP files* or *Whole-site file access*.
  Those three permissions are Critical for this reason: keep them Off, or limit them to the tables and folders the
  assistant needs.
* **PHP files on Read and write is the power to run code.** A PHP file the assistant writes runs on the server
  with the site's own rights: it can read `configuration.php` and send its content anywhere, in any form. No mask
  can stop that. Give *PHP files* Read and write only to an assistant you would trust with the site's passwords,
  and limit it to the folders it needs.
* **Piece by piece.** With *Database*, a query that asks for a few characters at a time, or that only asks "does it
  start with a?", can still work a secret out of a table that may be read. The tables that hold the site's logins
  and keys cannot be read at all, and neither can the settings of modules, menu items and template styles.
* **Forms the masks do not recognise** in PHP, JSON and YAML files: a value with spaces in it, a value built from
  pieces, a heredoc, a password passed straight to a function.
* **What the assistant is given.** A password typed into the chat, or sent in a request, is known to the assistant.
* Disabling or uninstalling the protected list, or locking the administrator out.
* Changing or deleting the activity log through the API.
* Contacting any outside service: no phoning home, no tracking, no encoded code. The only outgoing connections are the
  ones Joomla itself makes when *you* ask for updates (each extension's own update server) or install from a URL you give.

## Reporting a problem

Please report security problems privately to the maintainers (GitHub security advisories of the repository) and not in
public issues.
