# REST and MCP reference

Generated from the action catalog. Every REST endpoint is also an MCP tool with the same name and parameters.

* REST base URL: `https://example.com/api/index.php/v1/sitemanager/`
* MCP endpoint: `https://example.com/api/index.php/v1/sitemanager/mcp` (call `tools/call` with the tool name)
* Authentication: `Authorization: Bearer YOUR_TOKEN` (or `X-Joomla-Token: YOUR_TOKEN`)
* Parameters: query string or JSON body (REST), `arguments` (MCP). Path variables are shown as `:name`.
* Every write accepts `dry_run` (REST `?dry_run=1`, MCP `"dry_run": true`) and `confirm` (two-step confirmation code).

Answer: `{"ok": true, "action": "…", "data": …, "log_id": 12}`; writes add `dry_run` and `backup_ids`.
Errors: `{"ok": false, "error": {"status": 403, "code": "feature_off", "message": "…"}}`.

**Positions.** Each permission is *Off*, *Read*, *Write* or *Modify* per user group. The *Position* column says what a tool needs:

* **Read**: lists and reads.
* **Write**: adds and changes; nothing is deleted or trashed. An update that sets a record's state to trashed needs *Modify*, whichever tool sends it.
* **Modify**: deletes or trashes. A user on *Write* gets `403 feature_no_delete` (or `item_no_delete` for a limited item).
* **Write, or Modify to trash/delete**: *Write* for ordinary changes; *Modify* when the call trashes or deletes (a state change to trashed, a workflow transition that trashes, an SQL `DELETE`, an SQL `UPDATE` that sets `state` or `published` to -2).

Two more rules: an Undo (`log_restore`) that removes what the change created needs *Modify* on that permission, and deleting a menu also needs *Modify* on Modules for the menu modules that show it. A change to an item that someone else has open is refused with `409 checked_out`.

*Confirmation* means two-step confirmation or approval by default; per user group and permission this can be widened to every change or, except for the permissions that always need it, turned off.

An approval or a code is for that one request: other parameters are refused with `409 confirmation_mismatch`, and a zip file or package that changed since it was described with `409 source_changed`.

**Who may call.** Under the master switch each user group has its own switch, and a group is off until an administrator turns it on. A user whose groups are all off gets `403 group_off`; a user none of whose groups has a permission gets `403 group_not_allowed`. A permission can be limited to chosen tools, within what its position allows: a tool that is not among them answers `403 action_not_allowed` and is not in the MCP tool list. For tools of other permissions (a file tool that writes a PHP file, Undo, a console command) such a permission counts as the highest of its chosen tools. A permission can also have a time limit; `describe_site` shows it as `on_until` (UTC), and after it the permission is off.

An administrator can take back an approval that was not used yet: its code then answers `403 approval_revoked`, and the request has to be made again.

**Values.** Send numbers and names plainly (`7`, not `"&#55;"` or `"0.7e1"`), and an id or a switch as a whole number: a value that Joomla would save as something else is refused with 422. Text must be valid UTF-8 (`400 invalid_parameter`).

**Files.** `.xml` files count as PHP files (Joomla's forms are XML): they need the *PHP files* permission. HTML pages and JavaScript files are written in template folders only (`415 type_area`).

## Contents

* [Always available (while the master switch is on)](#always-available-while-the-master-switch-is-on) (4 tools)
* [1. Site information](#1-site-information) (1 tools)
* [2. Health check](#2-health-check) (2 tools)
* [3. Cache](#3-cache) (2 tools)
* [4. Media and files](#4-media-and-files) (14 tools)
* [5. Templates](#5-templates) (20 tools)
* [6. Content](#6-content) (48 tools)
* [7. Menus](#7-menus) (14 tools)
* [8. Modules](#8-modules) (10 tools)
* [9. Page builders](#9-page-builders) (6 tools)
* [10. Extension settings](#10-extension-settings) (5 tools)
* [11. Language overrides](#11-language-overrides) (5 tools)
* [12. Redirects](#12-redirects) (5 tools)
* [13. Scheduled tasks](#13-scheduled-tasks) (5 tools)
* [14. Users and groups](#14-users-and-groups) (23 tools)
* [15. Global configuration](#15-global-configuration) (2 tools)
* [16. Maintenance mode](#16-maintenance-mode) (3 tools)
* [17. Extension updates](#17-extension-updates) (3 tools)
* [18. Install and uninstall extensions](#18-install-and-uninstall-extensions) (3 tools)
* [19. Joomla core update](#19-joomla-core-update) (2 tools)
* [20. PHP files](#20-php-files) (6 tools)
* [22. Database](#22-database) (4 tools)
* [23. Joomla console commands](#23-joomla-console-commands) (3 tools)

## Always available (while the master switch is on)

| Tool | REST | Position | Description |
|---|---|---|---|
| `describe_site` | `GET site` | Read | Describe this site and what Site Manager allows: your permissions and what they are limited to, allowed file areas, templates, page builders and limits. Call this first. |
| `log_list` | `GET log` | Read | Read the activity log (newest first). The log cannot be changed or deleted through the API. |
| `backups_list` | `GET backups` | Read | List the automatic backups made before changes (metadata only). |
| `log_restore` | `POST log/:id/restore` | Write, confirmation in some cases | Undo a logged change: restores every backup made by that request. Needs Write on the permission that made the change, and Modify when the Undo removes what that change created. |

### `describe_site`

Describe this site and what Site Manager allows: your permissions and what they are limited to, allowed file areas, templates, page builders and limits. Call this first.

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/site" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"describe_site","arguments":{}}}
```

### `log_list`

Read the activity log (newest first). The log cannot be changed or deleted through the API.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `feature` | string |  | Only this feature. |
| `action` | string |  | Only this action (tool name). |
| `result` | string (ok, dry_run, refused, error, confirm) |  | Only this result. |
| `search` | string |  | Text in target, error, user or IP. |
| `mine` | boolean |  | Only my own requests (default true). |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/log" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"log_list","arguments":{}}}
```

### `backups_list`

List the automatic backups made before changes (metadata only).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `type` | string (file, folder, rows, action, full) |  | Only this backup type. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/backups" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"backups_list","arguments":{}}}
```

### `log_restore`

Undo a logged change: restores every backup made by that request. Needs Write on the permission that made the change, and Modify when the Undo removes what that change created.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the activity log entry to undo. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/log/1/restore" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"log_restore","arguments":{"id":1}}}
```

## 1. Site information

Risk: **Low**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `siteinfo_get` | `GET siteinfo` | Read | Joomla, PHP, database and server versions, PHP settings, installed languages, disk space, folder permissions and the System Information data. Secrets are never included. |

### `siteinfo_get`

Joomla, PHP, database and server versions, PHP settings, installed languages, disk space, folder permissions and the System Information data. Secrets are never included.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `section` | string (summary, php_settings, configuration, directories, extensions, languages, disk, phpinfo) |  | One section only (default: all except phpinfo). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/siteinfo" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"siteinfo_get","arguments":{}}}
```

## 2. Health check

Risk: **Low**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `health_check` | `GET health` | Read | Run Joomla's own health checks: PHP settings warnings, database schema problems, folder permission problems, outdated extensions (from the last update check), unread post-installation messages and PHP version support. |
| `health_errors` | `GET health/errors` | Read | Last lines (at most 200) of the PHP error log and of Joomla's own logs. Server paths are masked. |

### `health_check`

Run Joomla's own health checks: PHP settings warnings, database schema problems, folder permission problems, outdated extensions (from the last update check), unread post-installation messages and PHP version support.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `checks` | array |  | Only these checks: warnings, database, permissions, updates, postinstall, php. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/health" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"health_check","arguments":{}}}
```

### `health_errors`

Last lines (at most 200) of the PHP error log and of Joomla's own logs. Server paths are masked.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `lines` | integer |  | Number of lines per log (default 50, maximum 200). |
| `source` | string (all, php, joomla) |  | Which log (default all). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/health/errors" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"health_errors","arguments":{}}}
```

## 3. Cache

Risk: **Low**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `cache_list` | `GET cache` | Read | List Joomla cache groups (site and administrator) with their number of files and size, and the detected page builders whose cache can be cleared. |
| `cache_clear` | `POST cache/clear` | Write | Clear Joomla's cache (all groups or one group) and the cache of every detected page builder. Cache files are not backed up: they are rebuilt automatically. |

### `cache_list`

List Joomla cache groups (site and administrator) with their number of files and size, and the detected page builders whose cache can be cleared.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `client` | string (site, administrator, both) |  | site, administrator or both (default). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/cache" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"cache_list","arguments":{}}}
```

### `cache_clear`

Clear Joomla's cache (all groups or one group) and the cache of every detected page builder. Cache files are not backed up: they are rebuilt automatically.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `group` | string |  | Only this cache group (default: all groups). |
| `client` | string (site, administrator, both) |  | site, administrator or both (default). |
| `page_builders` | boolean |  | Also clear page builder caches (default true). |
| `expired_only` | boolean |  | Only remove expired cache entries (purge) instead of everything. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/cache/clear" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"cache_clear","arguments":{}}}
```

## 4. Media and files

Risk: **Medium**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `files_areas` | `GET areas` | Read | List the folders (allowed areas) these tools can reach, the allowed file types and the size limits. |
| `files_list` | `GET files` | Read | List the files and folders in a folder. |
| `files_read` | `GET file` | Read | Read a file. Text files come back as UTF-8 text, other files as base64. |
| `files_write` | `PUT file` | Write, confirmation in some cases | Create or replace a file. The content type is checked, SVG files are cleaned, PHP files are syntax-checked. The previous version is backed up. |
| `files_move` | `PATCH file` | Write, confirmation in some cases | Rename or move a file. |
| `files_copy` | `POST file/copy` | Write, confirmation in some cases | Copy a file. |
| `files_delete` | `DELETE file` | Modify, confirmation in some cases | Delete a file (it is backed up first and can be restored). |
| `folders_create` | `POST folder` | Write, confirmation in some cases | Create a folder. |
| `folders_move` | `PATCH folder` | Write, confirmation in some cases | Rename or move a folder. |
| `folders_copy` | `POST folder/copy` | Write, confirmation in some cases | Copy a folder with everything inside. |
| `folders_delete` | `DELETE folder` | Modify, confirmation | Delete a folder. Always needs two-step confirmation. Non-empty folders only when "recursive" is true and the settings allow deleting whole folders. |
| `folders_zip` | `GET folder/zip` | Read | Download a folder as a zip file. |
| `folders_unzip` | `POST folder/unzip` | Write, confirmation in some cases | Unzip a zip file into a folder. Every file inside is checked first; one file that breaks a rule rejects the whole zip. |
| `files_search` | `GET search` | Read | Search for text inside the text files of a folder (at most 200 matches). |

### `files_areas`

List the folders (allowed areas) these tools can reach, the allowed file types and the size limits.

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/areas" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"files_areas","arguments":{}}}
```

### `files_list`

List the files and folders in a folder.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `recursive` | boolean |  | Include sub-folders (at most 2000 items). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/files?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"files_list","arguments":{"path":"images/example.txt"}}}
```

### `files_read`

Read a file. Text files come back as UTF-8 text, other files as base64.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `encoding` | string (auto, utf8, base64, info) |  | auto (default), utf8, base64, or info (metadata only). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/file?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"files_read","arguments":{"path":"images/example.txt"}}}
```

### `files_write`

Create or replace a file. The content type is checked, SVG files are cleaned, PHP files are syntax-checked. The previous version is backed up.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `content` | string | yes | The new content. |
| `encoding` | string (utf8, base64) |  | utf8 (default) or base64. |
| `create_folders` | boolean |  | Create missing folders (default true). |
| `expected_sha256` | string |  | Only write when the current file still has this SHA-256 (from the read tool), to avoid overwriting someone else's change. |

```bash
curl -X PUT "https://example.com/api/index.php/v1/sitemanager/file?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"content":"Hello"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"files_write","arguments":{"path":"images/example.txt","content":"Hello"}}}
```

### `files_move`

Rename or move a file.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `to` | string | yes | New path relative to the Joomla root. |
| `overwrite` | boolean |  | Replace an existing file at the new path (default false). |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/file?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"to":"images/example-copy.txt"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"files_move","arguments":{"path":"images/example.txt","to":"images/example-copy.txt"}}}
```

### `files_copy`

Copy a file.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `to` | string | yes | Path of the copy, relative to the Joomla root. |
| `overwrite` | boolean |  | Replace an existing file (default false). |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/file/copy?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"to":"images/example-copy.txt"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"files_copy","arguments":{"path":"images/example.txt","to":"images/example-copy.txt"}}}
```

### `files_delete`

Delete a file (it is backed up first and can be restored).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/file?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"files_delete","arguments":{"path":"images/example.txt"}}}
```

### `folders_create`

Create a folder.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/folder?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"folders_create","arguments":{"path":"images/example.txt"}}}
```

### `folders_move`

Rename or move a folder.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `to` | string | yes | New path relative to the Joomla root. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/folder?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"to":"images/example-copy.txt"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"folders_move","arguments":{"path":"images/example.txt","to":"images/example-copy.txt"}}}
```

### `folders_copy`

Copy a folder with everything inside.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `to` | string | yes | Path of the copy, relative to the Joomla root. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/folder/copy?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"to":"images/example-copy.txt"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"folders_copy","arguments":{"path":"images/example.txt","to":"images/example-copy.txt"}}}
```

### `folders_delete`

Delete a folder. Always needs two-step confirmation. Non-empty folders only when "recursive" is true and the settings allow deleting whole folders.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `recursive` | boolean |  | Delete the folder with everything inside (default false: empty folders only). |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/folder?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"folders_delete","arguments":{"path":"images/example.txt"}}}
```

### `folders_zip`

Download a folder as a zip file.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/folder/zip?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"folders_zip","arguments":{"path":"images/example.txt"}}}
```

### `folders_unzip`

Unzip a zip file into a folder. Every file inside is checked first; one file that breaks a rule rejects the whole zip.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Target folder, relative to the Joomla root. |
| `zip_path` | string |  | A zip file already on the site (relative path). |
| `zip_base64` | string |  | Or the zip file itself, base64 encoded. |
| `overwrite` | boolean |  | Replace existing files (default false). |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/folder/unzip?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"folders_unzip","arguments":{"path":"images/example.txt"}}}
```

### `files_search`

Search for text inside the text files of a folder (at most 200 matches).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `text` | string | yes | Text to find. |
| `regex` | boolean |  | Treat text as a regular expression. |
| `case_sensitive` | boolean |  | Match upper and lower case exactly. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/search?path=images%2Fexample.txt&text=search+text" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"files_search","arguments":{"path":"images/example.txt","text":"search text"}}}
```

## 5. Templates

Risk: **Medium**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `templates_list` | `GET templates` | Read | List the installed templates and their styles (site by default), with the default style marked. |
| `templates_styles_get` | `GET templates/styles/:id` | Read | Read a template style with all its settings (params) and menu assignments. |
| `templates_styles_update` | `PATCH templates/styles/:id` | Write, confirmation in some cases | Change a template style: title and/or settings (params, only the keys to change). The previous version is backed up. |
| `templates_styles_duplicate` | `POST templates/styles/:id/duplicate` | Write | Make a copy of a template style (to try changes safely). |
| `templates_styles_set_default` | `POST templates/styles/:id/default` | Write, confirmation | Make this style the default style of its client (site or administrator). |
| `templates_styles_delete` | `DELETE templates/styles/:id` | Modify | Delete a template style. The default style cannot be deleted. |
| `templates_files_areas` | `GET templates/areas` | Read | List the folders (allowed areas) these tools can reach, the allowed file types and the size limits. |
| `templates_files_list` | `GET templates/files` | Read | List the files and folders in a folder. |
| `templates_files_read` | `GET templates/file` | Read | Read a file. Text files come back as UTF-8 text, other files as base64. |
| `templates_files_write` | `PUT templates/file` | Write, confirmation in some cases | Create or replace a file. The content type is checked, SVG files are cleaned, PHP files are syntax-checked. The previous version is backed up. |
| `templates_files_move` | `PATCH templates/file` | Write, confirmation in some cases | Rename or move a file. |
| `templates_files_copy` | `POST templates/file/copy` | Write, confirmation in some cases | Copy a file. |
| `templates_files_delete` | `DELETE templates/file` | Modify, confirmation in some cases | Delete a file (it is backed up first and can be restored). |
| `templates_folders_create` | `POST templates/folder` | Write, confirmation in some cases | Create a folder. |
| `templates_folders_move` | `PATCH templates/folder` | Write, confirmation in some cases | Rename or move a folder. |
| `templates_folders_copy` | `POST templates/folder/copy` | Write, confirmation in some cases | Copy a folder with everything inside. |
| `templates_folders_delete` | `DELETE templates/folder` | Modify, confirmation | Delete a folder. Always needs two-step confirmation. Non-empty folders only when "recursive" is true and the settings allow deleting whole folders. |
| `templates_folders_zip` | `GET templates/folder/zip` | Read | Download a folder as a zip file. |
| `templates_folders_unzip` | `POST templates/folder/unzip` | Write, confirmation in some cases | Unzip a zip file into a folder. Every file inside is checked first; one file that breaks a rule rejects the whole zip. |
| `templates_files_search` | `GET templates/search` | Read | Search for text inside the text files of a folder (at most 200 matches). |

### `templates_list`

List the installed templates and their styles (site by default), with the default style marked.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `client` | string (site, administrator) |  | site (default) or administrator. |
| `search` | string |  | Text in the style title. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/templates" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_list","arguments":{}}}
```

### `templates_styles_get`

Read a template style with all its settings (params) and menu assignments.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | Template style ID. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/templates/styles/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_styles_get","arguments":{"id":1}}}
```

### `templates_styles_update`

Change a template style: title and/or settings (params, only the keys to change). The previous version is backed up.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | Template style ID. |
| `data` | object | yes | Fields of the template style (title, params, assigned menu item IDs) (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/templates/styles/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_styles_update","arguments":{"data":{"title":"Example"},"id":1}}}
```

### `templates_styles_duplicate`

Make a copy of a template style (to try changes safely).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | Template style ID to copy. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/templates/styles/1/duplicate" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_styles_duplicate","arguments":{"id":1}}}
```

### `templates_styles_set_default`

Make this style the default style of its client (site or administrator).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | Template style ID. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/templates/styles/1/default" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_styles_set_default","arguments":{"id":1}}}
```

### `templates_styles_delete`

Delete a template style. The default style cannot be deleted.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | Template style ID. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/templates/styles/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_styles_delete","arguments":{"id":1}}}
```

### `templates_files_areas`

List the folders (allowed areas) these tools can reach, the allowed file types and the size limits.

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/templates/areas" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_files_areas","arguments":{}}}
```

### `templates_files_list`

List the files and folders in a folder.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `recursive` | boolean |  | Include sub-folders (at most 2000 items). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/templates/files?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_files_list","arguments":{"path":"images/example.txt"}}}
```

### `templates_files_read`

Read a file. Text files come back as UTF-8 text, other files as base64.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `encoding` | string (auto, utf8, base64, info) |  | auto (default), utf8, base64, or info (metadata only). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/templates/file?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_files_read","arguments":{"path":"images/example.txt"}}}
```

### `templates_files_write`

Create or replace a file. The content type is checked, SVG files are cleaned, PHP files are syntax-checked. The previous version is backed up.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `content` | string | yes | The new content. |
| `encoding` | string (utf8, base64) |  | utf8 (default) or base64. |
| `create_folders` | boolean |  | Create missing folders (default true). |
| `expected_sha256` | string |  | Only write when the current file still has this SHA-256 (from the read tool), to avoid overwriting someone else's change. |

```bash
curl -X PUT "https://example.com/api/index.php/v1/sitemanager/templates/file?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"content":"Hello"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_files_write","arguments":{"path":"images/example.txt","content":"Hello"}}}
```

### `templates_files_move`

Rename or move a file.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `to` | string | yes | New path relative to the Joomla root. |
| `overwrite` | boolean |  | Replace an existing file at the new path (default false). |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/templates/file?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"to":"images/example-copy.txt"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_files_move","arguments":{"path":"images/example.txt","to":"images/example-copy.txt"}}}
```

### `templates_files_copy`

Copy a file.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `to` | string | yes | Path of the copy, relative to the Joomla root. |
| `overwrite` | boolean |  | Replace an existing file (default false). |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/templates/file/copy?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"to":"images/example-copy.txt"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_files_copy","arguments":{"path":"images/example.txt","to":"images/example-copy.txt"}}}
```

### `templates_files_delete`

Delete a file (it is backed up first and can be restored).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/templates/file?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_files_delete","arguments":{"path":"images/example.txt"}}}
```

### `templates_folders_create`

Create a folder.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/templates/folder?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_folders_create","arguments":{"path":"images/example.txt"}}}
```

### `templates_folders_move`

Rename or move a folder.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `to` | string | yes | New path relative to the Joomla root. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/templates/folder?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"to":"images/example-copy.txt"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_folders_move","arguments":{"path":"images/example.txt","to":"images/example-copy.txt"}}}
```

### `templates_folders_copy`

Copy a folder with everything inside.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `to` | string | yes | Path of the copy, relative to the Joomla root. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/templates/folder/copy?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"to":"images/example-copy.txt"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_folders_copy","arguments":{"path":"images/example.txt","to":"images/example-copy.txt"}}}
```

### `templates_folders_delete`

Delete a folder. Always needs two-step confirmation. Non-empty folders only when "recursive" is true and the settings allow deleting whole folders.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `recursive` | boolean |  | Delete the folder with everything inside (default false: empty folders only). |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/templates/folder?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_folders_delete","arguments":{"path":"images/example.txt"}}}
```

### `templates_folders_zip`

Download a folder as a zip file.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/templates/folder/zip?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_folders_zip","arguments":{"path":"images/example.txt"}}}
```

### `templates_folders_unzip`

Unzip a zip file into a folder. Every file inside is checked first; one file that breaks a rule rejects the whole zip.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Target folder, relative to the Joomla root. |
| `zip_path` | string |  | A zip file already on the site (relative path). |
| `zip_base64` | string |  | Or the zip file itself, base64 encoded. |
| `overwrite` | boolean |  | Replace existing files (default false). |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/templates/folder/unzip?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_folders_unzip","arguments":{"path":"images/example.txt"}}}
```

### `templates_files_search`

Search for text inside the text files of a folder (at most 200 matches).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css". |
| `text` | string | yes | Text to find. |
| `regex` | boolean |  | Treat text as a regular expression. |
| `case_sensitive` | boolean |  | Match upper and lower case exactly. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/templates/search?path=images%2Fexample.txt&text=search+text" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"templates_files_search","arguments":{"path":"images/example.txt","text":"search text"}}}
```

## 6. Content

Risk: **Medium**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `content_articles_list` | `GET content/articles` | Read | List article records with filters. |
| `content_articles_get` | `GET content/articles/:id` | Read | Get one article with all its fields. |
| `content_articles_create` | `POST content/articles` | Write | Create a article through Joomla's own model (validation, events and plugins run). |
| `content_articles_update` | `PATCH content/articles/:id` | Write | Change a article. Send only the fields to change in "data"; the old version is backed up. |
| `content_articles_delete` | `DELETE content/articles/:id` | Modify | Delete a article (it is trashed first, as Joomla requires). It is backed up first. |
| `content_articles_state` | `PATCH content/articles/state` | Write, or Modify to trash/delete | Publish, unpublish, archive or trash article records. |
| `content_articles_checkin` | `PATCH content/articles/checkin` | Write | Check in (unlock) article records left checked out. |
| `content_articles_feature` | `PATCH content/articles/featured` | Write | Mark articles as featured or not featured. |
| `content_articles_transition` | `POST content/articles/:id/transition` | Write, or Modify to trash/delete | Run a workflow transition on an article (only when workflows are enabled in the Articles options). |
| `content_categories_list` | `GET content/categories` | Read | List category records with filters. |
| `content_categories_get` | `GET content/categories/:id` | Read | Get one category with all its fields. |
| `content_categories_create` | `POST content/categories` | Write | Create a category through Joomla's own model (validation, events and plugins run). |
| `content_categories_update` | `PATCH content/categories/:id` | Write | Change a category. Send only the fields to change in "data"; the old version is backed up. |
| `content_categories_delete` | `DELETE content/categories/:id` | Modify | Delete a category (it is trashed first, as Joomla requires). It is backed up first. |
| `content_categories_state` | `PATCH content/categories/state` | Write, or Modify to trash/delete | Publish, unpublish, archive or trash category records. |
| `content_categories_checkin` | `PATCH content/categories/checkin` | Write | Check in (unlock) category records left checked out. |
| `content_categories_rebuild` | `PATCH content/categories/rebuild` | Write | Rebuild the category tree (repairs the nested-set values, like the Rebuild button in the Joomla admin). |
| `content_tags_list` | `GET content/tags` | Read | List tag records with filters. |
| `content_tags_get` | `GET content/tags/:id` | Read | Get one tag with all its fields. |
| `content_tags_create` | `POST content/tags` | Write | Create a tag through Joomla's own model (validation, events and plugins run). |
| `content_tags_update` | `PATCH content/tags/:id` | Write | Change a tag. Send only the fields to change in "data"; the old version is backed up. |
| `content_tags_delete` | `DELETE content/tags/:id` | Modify | Delete a tag (it is trashed first, as Joomla requires). It is backed up first. |
| `content_tags_state` | `PATCH content/tags/state` | Write, or Modify to trash/delete | Publish, unpublish, archive or trash tag records. |
| `content_tags_checkin` | `PATCH content/tags/checkin` | Write | Check in (unlock) tag records left checked out. |
| `content_tags_rebuild` | `PATCH content/tags/rebuild` | Write | Rebuild the tag tree (repairs the nested-set values, like the Rebuild button in the Joomla admin). |
| `content_fields_list` | `GET content/fields` | Read | List custom field records with filters. |
| `content_fields_get` | `GET content/fields/:id` | Read | Get one custom field with all its fields. |
| `content_fields_create` | `POST content/fields` | Write | Create a custom field through Joomla's own model (validation, events and plugins run). |
| `content_fields_update` | `PATCH content/fields/:id` | Write | Change a custom field. Send only the fields to change in "data"; the old version is backed up. |
| `content_fields_delete` | `DELETE content/fields/:id` | Modify | Delete a custom field (it is trashed first, as Joomla requires). It is backed up first. |
| `content_fields_state` | `PATCH content/fields/state` | Write, or Modify to trash/delete | Publish, unpublish, archive or trash custom field records. |
| `content_fields_checkin` | `PATCH content/fields/checkin` | Write | Check in (unlock) custom field records left checked out. |
| `content_field_groups_list` | `GET content/fieldgroups` | Read | List field group records with filters. |
| `content_field_groups_get` | `GET content/fieldgroups/:id` | Read | Get one field group with all its fields. |
| `content_field_groups_create` | `POST content/fieldgroups` | Write | Create a field group through Joomla's own model (validation, events and plugins run). |
| `content_field_groups_update` | `PATCH content/fieldgroups/:id` | Write | Change a field group. Send only the fields to change in "data"; the old version is backed up. |
| `content_field_groups_delete` | `DELETE content/fieldgroups/:id` | Modify | Delete a field group (it is trashed first, as Joomla requires). It is backed up first. |
| `content_field_groups_state` | `PATCH content/fieldgroups/state` | Write, or Modify to trash/delete | Publish, unpublish, archive or trash field group records. |
| `content_field_groups_checkin` | `PATCH content/fieldgroups/checkin` | Write | Check in (unlock) field group records left checked out. |
| `content_contacts_list` | `GET content/contacts` | Read | List contact records with filters. |
| `content_contacts_get` | `GET content/contacts/:id` | Read | Get one contact with all its fields. |
| `content_contacts_create` | `POST content/contacts` | Write | Create a contact through Joomla's own model (validation, events and plugins run). |
| `content_contacts_update` | `PATCH content/contacts/:id` | Write | Change a contact. Send only the fields to change in "data"; the old version is backed up. |
| `content_contacts_delete` | `DELETE content/contacts/:id` | Modify | Delete a contact (it is trashed first, as Joomla requires). It is backed up first. |
| `content_contacts_state` | `PATCH content/contacts/state` | Write, or Modify to trash/delete | Publish, unpublish, archive or trash contact records. |
| `content_contacts_checkin` | `PATCH content/contacts/checkin` | Write | Check in (unlock) contact records left checked out. |
| `content_workflows_list` | `GET content/workflows` | Read | List the content workflows and their stages. |
| `content_workflow_transitions_list` | `GET content/workflows/:id/transitions` | Read | List the transitions of a workflow. |

### `content_articles_list`

List article records with filters.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `search` | string |  | Text in the title or alias; "id:12", "author:name" or "content:text" work as in the admin. |
| `published` | string (published, unpublished, archived, trashed, all) |  | State (default: published and unpublished). |
| `category_id` | integer |  | Only this category. |
| `featured` | boolean |  | Only featured (true) or not featured (false). |
| `access` | integer |  | Only this access level. |
| `language` | string |  | Language tag, e.g. en-GB, or * for all. |
| `author_id` | integer |  | Only this author (user ID). |
| `tag` | integer |  | Only articles with this tag ID. |
| `ordering` | string |  | Column to sort on (as in the Joomla admin list). |
| `direction` | string (asc, desc) |  | Sort direction. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/content/articles" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_articles_list","arguments":{}}}
```

### `content_articles_get`

Get one article with all its fields.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the article. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/content/articles/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_articles_get","arguments":{"id":1}}}
```

### `content_articles_create`

Create a article through Joomla's own model (validation, events and plugins run).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `data` | object | yes | Fields of the article (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/content/articles" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_articles_create","arguments":{"data":{"title":"Example"}}}}
```

### `content_articles_update`

Change a article. Send only the fields to change in "data"; the old version is backed up.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the article. |
| `data` | object | yes | Fields of the article (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/articles/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_articles_update","arguments":{"id":1,"data":{"title":"Example"}}}}
```

### `content_articles_delete`

Delete a article (it is trashed first, as Joomla requires). It is backed up first.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the article. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/content/articles/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_articles_delete","arguments":{"id":1}}}
```

### `content_articles_state`

Publish, unpublish, archive or trash article records.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `ids` | array | yes | IDs of the records. |
| `state` | string (published, unpublished, archived, trashed) | yes | New state. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/articles/state" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[],"state":"published"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_articles_state","arguments":{"ids":[],"state":"published"}}}
```

### `content_articles_checkin`

Check in (unlock) article records left checked out.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `ids` | array | yes | IDs of the records. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/articles/checkin" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[]}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_articles_checkin","arguments":{"ids":[]}}}
```

### `content_articles_feature`

Mark articles as featured or not featured.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `ids` | array | yes | IDs of the articles. |
| `featured` | boolean | yes | true = featured, false = not featured. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/articles/featured" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[],"featured":true}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_articles_feature","arguments":{"ids":[],"featured":true}}}
```

### `content_articles_transition`

Run a workflow transition on an article (only when workflows are enabled in the Articles options).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the article. |
| `transition_id` | integer | yes | ID of the transition (see content_workflow_transitions_list). |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/content/articles/1/transition" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"transition_id":1}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_articles_transition","arguments":{"id":1,"transition_id":1}}}
```

### `content_categories_list`

List category records with filters.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `extension` | string |  | Component the categories belong to (default com_content), e.g. com_contact, com_banners. |
| `search` | string |  | Text in the title or alias. |
| `published` | string (published, unpublished, archived, trashed, all) |  | State. |
| `level` | integer |  | Maximum depth. |
| `access` | integer |  | Only this access level. |
| `language` | string |  | Language tag. |
| `ordering` | string |  | Column to sort on (as in the Joomla admin list). |
| `direction` | string (asc, desc) |  | Sort direction. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/content/categories" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_categories_list","arguments":{}}}
```

### `content_categories_get`

Get one category with all its fields.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `extension` | string |  | Component the categories belong to (default com_content), e.g. com_contact, com_banners. |
| `id` | integer | yes | ID of the category. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/content/categories/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_categories_get","arguments":{"id":1}}}
```

### `content_categories_create`

Create a category through Joomla's own model (validation, events and plugins run).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `extension` | string |  | Component the categories belong to (default com_content), e.g. com_contact, com_banners. |
| `data` | object | yes | Fields of the category (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/content/categories" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_categories_create","arguments":{"data":{"title":"Example"}}}}
```

### `content_categories_update`

Change a category. Send only the fields to change in "data"; the old version is backed up.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `extension` | string |  | Component the categories belong to (default com_content), e.g. com_contact, com_banners. |
| `id` | integer | yes | ID of the category. |
| `data` | object | yes | Fields of the category (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/categories/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_categories_update","arguments":{"id":1,"data":{"title":"Example"}}}}
```

### `content_categories_delete`

Delete a category (it is trashed first, as Joomla requires). It is backed up first.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `extension` | string |  | Component the categories belong to (default com_content), e.g. com_contact, com_banners. |
| `id` | integer | yes | ID of the category. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/content/categories/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_categories_delete","arguments":{"id":1}}}
```

### `content_categories_state`

Publish, unpublish, archive or trash category records.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `extension` | string |  | Component the categories belong to (default com_content), e.g. com_contact, com_banners. |
| `ids` | array | yes | IDs of the records. |
| `state` | string (published, unpublished, archived, trashed) | yes | New state. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/categories/state" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[],"state":"published"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_categories_state","arguments":{"ids":[],"state":"published"}}}
```

### `content_categories_checkin`

Check in (unlock) category records left checked out.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `extension` | string |  | Component the categories belong to (default com_content), e.g. com_contact, com_banners. |
| `ids` | array | yes | IDs of the records. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/categories/checkin" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[]}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_categories_checkin","arguments":{"ids":[]}}}
```

### `content_categories_rebuild`

Rebuild the category tree (repairs the nested-set values, like the Rebuild button in the Joomla admin).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `extension` | string |  | Component the categories belong to (default com_content), e.g. com_contact, com_banners. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/categories/rebuild" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_categories_rebuild","arguments":{}}}
```

### `content_tags_list`

List tag records with filters.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `search` | string |  | Text in the title or alias. |
| `published` | string (published, unpublished, archived, trashed, all) |  | State. |
| `level` | integer |  | Maximum depth. |
| `language` | string |  | Language tag. |
| `ordering` | string |  | Column to sort on (as in the Joomla admin list). |
| `direction` | string (asc, desc) |  | Sort direction. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/content/tags" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_tags_list","arguments":{}}}
```

### `content_tags_get`

Get one tag with all its fields.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the tag. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/content/tags/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_tags_get","arguments":{"id":1}}}
```

### `content_tags_create`

Create a tag through Joomla's own model (validation, events and plugins run).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `data` | object | yes | Fields of the tag (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/content/tags" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_tags_create","arguments":{"data":{"title":"Example"}}}}
```

### `content_tags_update`

Change a tag. Send only the fields to change in "data"; the old version is backed up.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the tag. |
| `data` | object | yes | Fields of the tag (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/tags/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_tags_update","arguments":{"id":1,"data":{"title":"Example"}}}}
```

### `content_tags_delete`

Delete a tag (it is trashed first, as Joomla requires). It is backed up first.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the tag. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/content/tags/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_tags_delete","arguments":{"id":1}}}
```

### `content_tags_state`

Publish, unpublish, archive or trash tag records.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `ids` | array | yes | IDs of the records. |
| `state` | string (published, unpublished, archived, trashed) | yes | New state. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/tags/state" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[],"state":"published"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_tags_state","arguments":{"ids":[],"state":"published"}}}
```

### `content_tags_checkin`

Check in (unlock) tag records left checked out.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `ids` | array | yes | IDs of the records. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/tags/checkin" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[]}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_tags_checkin","arguments":{"ids":[]}}}
```

### `content_tags_rebuild`

Rebuild the tag tree (repairs the nested-set values, like the Rebuild button in the Joomla admin).

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/tags/rebuild" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_tags_rebuild","arguments":{}}}
```

### `content_fields_list`

List custom field records with filters.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `context` | string |  | Where the fields are used (default com_content.article), e.g. com_content.categories, com_users.user, com_contact.contact. |
| `search` | string |  | Text in the title, name or label. |
| `state` | string (published, unpublished, archived, trashed, all) |  | State. |
| `group_id` | integer |  | Only this field group. |
| `language` | string |  | Language tag. |
| `ordering` | string |  | Column to sort on (as in the Joomla admin list). |
| `direction` | string (asc, desc) |  | Sort direction. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/content/fields" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_fields_list","arguments":{}}}
```

### `content_fields_get`

Get one custom field with all its fields.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `context` | string |  | Where the fields are used (default com_content.article), e.g. com_content.categories, com_users.user, com_contact.contact. |
| `id` | integer | yes | ID of the custom field. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/content/fields/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_fields_get","arguments":{"id":1}}}
```

### `content_fields_create`

Create a custom field through Joomla's own model (validation, events and plugins run).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `context` | string |  | Where the fields are used (default com_content.article), e.g. com_content.categories, com_users.user, com_contact.contact. |
| `data` | object | yes | Fields of the custom field (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/content/fields" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_fields_create","arguments":{"data":{"title":"Example"}}}}
```

### `content_fields_update`

Change a custom field. Send only the fields to change in "data"; the old version is backed up.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `context` | string |  | Where the fields are used (default com_content.article), e.g. com_content.categories, com_users.user, com_contact.contact. |
| `id` | integer | yes | ID of the custom field. |
| `data` | object | yes | Fields of the custom field (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/fields/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_fields_update","arguments":{"id":1,"data":{"title":"Example"}}}}
```

### `content_fields_delete`

Delete a custom field (it is trashed first, as Joomla requires). It is backed up first.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `context` | string |  | Where the fields are used (default com_content.article), e.g. com_content.categories, com_users.user, com_contact.contact. |
| `id` | integer | yes | ID of the custom field. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/content/fields/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_fields_delete","arguments":{"id":1}}}
```

### `content_fields_state`

Publish, unpublish, archive or trash custom field records.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `context` | string |  | Where the fields are used (default com_content.article), e.g. com_content.categories, com_users.user, com_contact.contact. |
| `ids` | array | yes | IDs of the records. |
| `state` | string (published, unpublished, archived, trashed) | yes | New state. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/fields/state" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[],"state":"published"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_fields_state","arguments":{"ids":[],"state":"published"}}}
```

### `content_fields_checkin`

Check in (unlock) custom field records left checked out.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `context` | string |  | Where the fields are used (default com_content.article), e.g. com_content.categories, com_users.user, com_contact.contact. |
| `ids` | array | yes | IDs of the records. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/fields/checkin" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[]}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_fields_checkin","arguments":{"ids":[]}}}
```

### `content_field_groups_list`

List field group records with filters.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `context` | string |  | Where the field groups are used (default com_content.article). |
| `search` | string |  | Text in the title. |
| `state` | string (published, unpublished, archived, trashed, all) |  | State. |
| `language` | string |  | Language tag. |
| `ordering` | string |  | Column to sort on (as in the Joomla admin list). |
| `direction` | string (asc, desc) |  | Sort direction. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/content/fieldgroups" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_field_groups_list","arguments":{}}}
```

### `content_field_groups_get`

Get one field group with all its fields.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `context` | string |  | Where the field groups are used (default com_content.article). |
| `id` | integer | yes | ID of the field group. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/content/fieldgroups/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_field_groups_get","arguments":{"id":1}}}
```

### `content_field_groups_create`

Create a field group through Joomla's own model (validation, events and plugins run).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `context` | string |  | Where the field groups are used (default com_content.article). |
| `data` | object | yes | Fields of the field group (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/content/fieldgroups" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_field_groups_create","arguments":{"data":{"title":"Example"}}}}
```

### `content_field_groups_update`

Change a field group. Send only the fields to change in "data"; the old version is backed up.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `context` | string |  | Where the field groups are used (default com_content.article). |
| `id` | integer | yes | ID of the field group. |
| `data` | object | yes | Fields of the field group (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/fieldgroups/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_field_groups_update","arguments":{"id":1,"data":{"title":"Example"}}}}
```

### `content_field_groups_delete`

Delete a field group (it is trashed first, as Joomla requires). It is backed up first.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `context` | string |  | Where the field groups are used (default com_content.article). |
| `id` | integer | yes | ID of the field group. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/content/fieldgroups/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_field_groups_delete","arguments":{"id":1}}}
```

### `content_field_groups_state`

Publish, unpublish, archive or trash field group records.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `context` | string |  | Where the field groups are used (default com_content.article). |
| `ids` | array | yes | IDs of the records. |
| `state` | string (published, unpublished, archived, trashed) | yes | New state. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/fieldgroups/state" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[],"state":"published"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_field_groups_state","arguments":{"ids":[],"state":"published"}}}
```

### `content_field_groups_checkin`

Check in (unlock) field group records left checked out.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `context` | string |  | Where the field groups are used (default com_content.article). |
| `ids` | array | yes | IDs of the records. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/fieldgroups/checkin" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[]}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_field_groups_checkin","arguments":{"ids":[]}}}
```

### `content_contacts_list`

List contact records with filters.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `search` | string |  | Text in the name or alias. |
| `published` | string (published, unpublished, archived, trashed, all) |  | State. |
| `category_id` | integer |  | Only this category. |
| `featured` | boolean |  | Only featured or not featured. |
| `language` | string |  | Language tag. |
| `ordering` | string |  | Column to sort on (as in the Joomla admin list). |
| `direction` | string (asc, desc) |  | Sort direction. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/content/contacts" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_contacts_list","arguments":{}}}
```

### `content_contacts_get`

Get one contact with all its fields.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the contact. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/content/contacts/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_contacts_get","arguments":{"id":1}}}
```

### `content_contacts_create`

Create a contact through Joomla's own model (validation, events and plugins run).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `data` | object | yes | Fields of the contact (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/content/contacts" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_contacts_create","arguments":{"data":{"title":"Example"}}}}
```

### `content_contacts_update`

Change a contact. Send only the fields to change in "data"; the old version is backed up.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the contact. |
| `data` | object | yes | Fields of the contact (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/contacts/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_contacts_update","arguments":{"id":1,"data":{"title":"Example"}}}}
```

### `content_contacts_delete`

Delete a contact (it is trashed first, as Joomla requires). It is backed up first.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the contact. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/content/contacts/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_contacts_delete","arguments":{"id":1}}}
```

### `content_contacts_state`

Publish, unpublish, archive or trash contact records.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `ids` | array | yes | IDs of the records. |
| `state` | string (published, unpublished, archived, trashed) | yes | New state. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/contacts/state" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[],"state":"published"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_contacts_state","arguments":{"ids":[],"state":"published"}}}
```

### `content_contacts_checkin`

Check in (unlock) contact records left checked out.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `ids` | array | yes | IDs of the records. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/content/contacts/checkin" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[]}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_contacts_checkin","arguments":{"ids":[]}}}
```

### `content_workflows_list`

List the content workflows and their stages.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `extension` | string |  | Workflow extension (default com_content.article). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/content/workflows" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_workflows_list","arguments":{}}}
```

### `content_workflow_transitions_list`

List the transitions of a workflow.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the workflow. |
| `extension` | string |  | Workflow extension (default com_content.article). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/content/workflows/1/transitions" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"content_workflow_transitions_list","arguments":{"id":1}}}
```

## 7. Menus

Risk: **Medium**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `menus_list` | `GET menus` | Read | List menu records with filters. |
| `menus_get` | `GET menus/:id` | Read | Get one menu with all its fields. |
| `menus_create` | `POST menus` | Write | Create a menu through Joomla's own model (validation, events and plugins run). |
| `menus_update` | `PATCH menus/:id` | Write | Change a menu. Send only the fields to change in "data"; the old version is backed up. |
| `menus_delete` | `DELETE menus/:id` | Modify | Delete a menu. It is backed up first. |
| `menus_items_list` | `GET menus/items` | Read | List menu item records with filters. |
| `menus_items_get` | `GET menus/items/:id` | Read | Get one menu item with all its fields. |
| `menus_items_create` | `POST menus/items` | Write | Create a menu item through Joomla's own model (validation, events and plugins run). |
| `menus_items_update` | `PATCH menus/items/:id` | Write | Change a menu item. Send only the fields to change in "data"; the old version is backed up. |
| `menus_items_delete` | `DELETE menus/items/:id` | Modify | Delete a menu item (it is trashed first, as Joomla requires). It is backed up first. |
| `menus_items_state` | `PATCH menus/items/state` | Write, or Modify to trash/delete | Publish, unpublish, archive or trash menu item records. |
| `menus_items_checkin` | `PATCH menus/items/checkin` | Write | Check in (unlock) menu item records left checked out. |
| `menus_items_rebuild` | `PATCH menus/items/rebuild` | Write | Rebuild the menu item tree (repairs the nested-set values, like the Rebuild button in the Joomla admin). |
| `menus_types_list` | `GET menus/types` | Read | List the menu item types that can be created (component views, URL, alias, separator, heading), with the link to use for each. |

### `menus_list`

List menu records with filters.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `client_id` | integer (0, 1) |  | 0 = site menus (default), 1 = administrator menus. |
| `search` | string |  | Text in the title or menu type. |
| `ordering` | string |  | Column to sort on (as in the Joomla admin list). |
| `direction` | string (asc, desc) |  | Sort direction. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/menus" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"menus_list","arguments":{}}}
```

### `menus_get`

Get one menu with all its fields.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `client_id` | integer (0, 1) |  | 0 = site menus (default), 1 = administrator menus. |
| `id` | integer | yes | ID of the menu. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/menus/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"menus_get","arguments":{"id":1}}}
```

### `menus_create`

Create a menu through Joomla's own model (validation, events and plugins run).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `client_id` | integer (0, 1) |  | 0 = site menus (default), 1 = administrator menus. |
| `data` | object | yes | Fields of the menu (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/menus" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"menus_create","arguments":{"data":{"title":"Example"}}}}
```

### `menus_update`

Change a menu. Send only the fields to change in "data"; the old version is backed up.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `client_id` | integer (0, 1) |  | 0 = site menus (default), 1 = administrator menus. |
| `id` | integer | yes | ID of the menu. |
| `data` | object | yes | Fields of the menu (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/menus/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"menus_update","arguments":{"id":1,"data":{"title":"Example"}}}}
```

### `menus_delete`

Delete a menu. It is backed up first.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `client_id` | integer (0, 1) |  | 0 = site menus (default), 1 = administrator menus. |
| `id` | integer | yes | ID of the menu. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/menus/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"menus_delete","arguments":{"id":1}}}
```

### `menus_items_list`

List menu item records with filters.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `menutype` | string |  | Only items of this menu (menu type, e.g. mainmenu). |
| `client_id` | integer (0, 1) |  | 0 = site (default), 1 = administrator. |
| `search` | string |  | Text in the title, alias or link. |
| `published` | string (published, unpublished, trashed, all) |  | State. |
| `level` | integer |  | Maximum depth. |
| `parent_id` | integer |  | Only children of this item. |
| `language` | string |  | Language tag. |
| `access` | integer |  | Only this access level. |
| `ordering` | string |  | Column to sort on (as in the Joomla admin list). |
| `direction` | string (asc, desc) |  | Sort direction. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/menus/items" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"menus_items_list","arguments":{}}}
```

### `menus_items_get`

Get one menu item with all its fields.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the menu item. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/menus/items/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"menus_items_get","arguments":{"id":1}}}
```

### `menus_items_create`

Create a menu item through Joomla's own model (validation, events and plugins run).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `data` | object | yes | Fields of the menu item (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/menus/items" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"menus_items_create","arguments":{"data":{"title":"Example"}}}}
```

### `menus_items_update`

Change a menu item. Send only the fields to change in "data"; the old version is backed up.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the menu item. |
| `data` | object | yes | Fields of the menu item (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/menus/items/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"menus_items_update","arguments":{"id":1,"data":{"title":"Example"}}}}
```

### `menus_items_delete`

Delete a menu item (it is trashed first, as Joomla requires). It is backed up first.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the menu item. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/menus/items/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"menus_items_delete","arguments":{"id":1}}}
```

### `menus_items_state`

Publish, unpublish, archive or trash menu item records.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `ids` | array | yes | IDs of the records. |
| `state` | string (published, unpublished, archived, trashed) | yes | New state. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/menus/items/state" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[],"state":"published"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"menus_items_state","arguments":{"ids":[],"state":"published"}}}
```

### `menus_items_checkin`

Check in (unlock) menu item records left checked out.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `ids` | array | yes | IDs of the records. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/menus/items/checkin" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[]}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"menus_items_checkin","arguments":{"ids":[]}}}
```

### `menus_items_rebuild`

Rebuild the menu item tree (repairs the nested-set values, like the Rebuild button in the Joomla admin).

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/menus/items/rebuild" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"menus_items_rebuild","arguments":{}}}
```

### `menus_types_list`

List the menu item types that can be created (component views, URL, alias, separator, heading), with the link to use for each.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `client_id` | integer (0, 1) |  | 0 = site (default), 1 = administrator. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/menus/types" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"menus_types_list","arguments":{}}}
```

## 8. Modules

Risk: **Medium**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `modules_list` | `GET modules` | Read | List module records with filters. |
| `modules_get` | `GET modules/:id` | Read | Get one module with all its fields. |
| `modules_create` | `POST modules` | Write | Create a module through Joomla's own model (validation, events and plugins run). |
| `modules_update` | `PATCH modules/:id` | Write | Change a module. Send only the fields to change in "data"; the old version is backed up. |
| `modules_delete` | `DELETE modules/:id` | Modify | Delete a module (it is trashed first, as Joomla requires). It is backed up first. |
| `modules_state` | `PATCH modules/state` | Write, or Modify to trash/delete | Publish, unpublish, archive or trash module records. |
| `modules_checkin` | `PATCH modules/checkin` | Write | Check in (unlock) module records left checked out. |
| `modules_assign` | `PATCH modules/:id/assignment` | Write | Choose the menu items (pages) a site module is shown on. |
| `modules_positions` | `GET modules/positions` | Read | List module positions: the positions declared by the installed templates and the positions modules already use. |
| `modules_types_list` | `GET modules/types` | Read | List the module types that can be created (e.g. mod_custom, mod_menu). |

### `modules_list`

List module records with filters.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `client_id` | integer (0, 1) |  | 0 = site modules (default), 1 = administrator modules. |
| `search` | string |  | Text in the title or note; "id:12" works too. |
| `state` | string (published, unpublished, trashed, all) |  | State. |
| `position` | string |  | Only this position. |
| `module` | string |  | Only this module type, e.g. mod_custom. |
| `menuitem` | integer |  | Only modules shown on this menu item. |
| `access` | integer |  | Only this access level. |
| `language` | string |  | Language tag. |
| `ordering` | string |  | Column to sort on (as in the Joomla admin list). |
| `direction` | string (asc, desc) |  | Sort direction. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/modules" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"modules_list","arguments":{}}}
```

### `modules_get`

Get one module with all its fields.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `client_id` | integer (0, 1) |  | 0 = site modules (default), 1 = administrator modules. |
| `id` | integer | yes | ID of the module. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/modules/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"modules_get","arguments":{"id":1}}}
```

### `modules_create`

Create a module through Joomla's own model (validation, events and plugins run).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `client_id` | integer (0, 1) |  | 0 = site modules (default), 1 = administrator modules. |
| `data` | object | yes | Fields of the module (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/modules" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"modules_create","arguments":{"data":{"title":"Example"}}}}
```

### `modules_update`

Change a module. Send only the fields to change in "data"; the old version is backed up.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `client_id` | integer (0, 1) |  | 0 = site modules (default), 1 = administrator modules. |
| `id` | integer | yes | ID of the module. |
| `data` | object | yes | Fields of the module (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/modules/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"modules_update","arguments":{"id":1,"data":{"title":"Example"}}}}
```

### `modules_delete`

Delete a module (it is trashed first, as Joomla requires). It is backed up first.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `client_id` | integer (0, 1) |  | 0 = site modules (default), 1 = administrator modules. |
| `id` | integer | yes | ID of the module. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/modules/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"modules_delete","arguments":{"id":1}}}
```

### `modules_state`

Publish, unpublish, archive or trash module records.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `client_id` | integer (0, 1) |  | 0 = site modules (default), 1 = administrator modules. |
| `ids` | array | yes | IDs of the records. |
| `state` | string (published, unpublished, archived, trashed) | yes | New state. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/modules/state" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[],"state":"published"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"modules_state","arguments":{"ids":[],"state":"published"}}}
```

### `modules_checkin`

Check in (unlock) module records left checked out.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `client_id` | integer (0, 1) |  | 0 = site modules (default), 1 = administrator modules. |
| `ids` | array | yes | IDs of the records. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/modules/checkin" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[]}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"modules_checkin","arguments":{"ids":[]}}}
```

### `modules_assign`

Choose the menu items (pages) a site module is shown on.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the module. |
| `assignment` | string (all, none, only, except) | yes | all = on all pages, none = on no page, only = only on the pages listed, except = on all pages except those listed. |
| `menu_ids` | array |  | Menu item IDs for "only" and "except". |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/modules/1/assignment" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"assignment":"all"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"modules_assign","arguments":{"id":1,"assignment":"all"}}}
```

### `modules_positions`

List module positions: the positions declared by the installed templates and the positions modules already use.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `client_id` | integer (0, 1) |  | 0 = site modules (default), 1 = administrator modules. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/modules/positions" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"modules_positions","arguments":{}}}
```

### `modules_types_list`

List the module types that can be created (e.g. mod_custom, mod_menu).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `client_id` | integer (0, 1) |  | 0 = site modules (default), 1 = administrator modules. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/modules/types" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"modules_types_list","arguments":{}}}
```

## 9. Page builders

Risk: **Medium**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `pages_builders` | `GET builders` | Read | List the page builders installed on this site. |
| `pages_list` | `GET pages` | Read | List pages of a page builder. |
| `pages_get` | `GET page/:builder/:id` | Read | Read a page with its full layout and a summary of its sections and add-ons. |
| `pages_update` | `PUT page/:builder/:id` | Write, or Modify to trash/delete | Change a page (only the fields you send): title, content, published, language, access, css, og_title, og_image, og_description, attribs. content is the layout in the builder's own format (SP Page Builder: list of rows, each {settings, columns: [{settings, addons: [{name, settings}]}]}; YOOtheme Pro: one {type: "layout", children: [...]} tree of {type, props, children} nodes, layout > section > row > column > elements; its pages are articles, so create is refused and delete moves the article to the trash; read a page first and keep its structure). |
| `pages_create` | `POST page/:builder` | Write | Create a page: title (required), content, published, language, access... content is the layout in the builder's own format (SP Page Builder: list of rows, each {settings, columns: [{settings, addons: [{name, settings}]}]}; YOOtheme Pro: one {type: "layout", children: [...]} tree of {type, props, children} nodes, layout > section > row > column > elements; its pages are articles, so create is refused and delete moves the article to the trash; read a page first and keep its structure). |
| `pages_delete` | `DELETE page/:builder/:id` | Modify | Delete a page (backed up first; Undo puts it back). |

### `pages_builders`

List the page builders installed on this site.

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/builders" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"pages_builders","arguments":{}}}
```

### `pages_list`

List pages of a page builder.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `builder` | string |  | Page builder id (optional when only one is installed). |
| `search` | string |  | Text in the title. |
| `published` | string (1, 0, -2) |  | 1 published, 0 unpublished, -2 trashed (default: all but trashed). |
| `language` | string |  | Language code, or * for all languages. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/pages" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"pages_list","arguments":{}}}
```

### `pages_get`

Read a page with its full layout and a summary of its sections and add-ons.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `builder` | string | yes | Page builder id from pages_builders, e.g. sppagebuilder or yootheme. |
| `id` | integer | yes | Page ID. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/page/sppagebuilder/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"pages_get","arguments":{"builder":"sppagebuilder","id":1}}}
```

### `pages_update`

Change a page (only the fields you send): title, content, published, language, access, css, og_title, og_image, og_description, attribs. content is the layout in the builder's own format (SP Page Builder: list of rows, each {settings, columns: [{settings, addons: [{name, settings}]}]}; YOOtheme Pro: one {type: "layout", children: [...]} tree of {type, props, children} nodes, layout > section > row > column > elements; its pages are articles, so create is refused and delete moves the article to the trash; read a page first and keep its structure).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `builder` | string | yes | Page builder id from pages_builders, e.g. sppagebuilder or yootheme. |
| `id` | integer | yes | Page ID. |
| `data` | object | yes | Fields of the page (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X PUT "https://example.com/api/index.php/v1/sitemanager/page/sppagebuilder/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"pages_update","arguments":{"data":{"title":"Example"},"builder":"sppagebuilder","id":1}}}
```

### `pages_create`

Create a page: title (required), content, published, language, access... content is the layout in the builder's own format (SP Page Builder: list of rows, each {settings, columns: [{settings, addons: [{name, settings}]}]}; YOOtheme Pro: one {type: "layout", children: [...]} tree of {type, props, children} nodes, layout > section > row > column > elements; its pages are articles, so create is refused and delete moves the article to the trash; read a page first and keep its structure).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `builder` | string | yes | Page builder id from pages_builders, e.g. sppagebuilder or yootheme. |
| `data` | object | yes | Fields of the page (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/page/sppagebuilder" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"pages_create","arguments":{"data":{"title":"Example"},"builder":"sppagebuilder"}}}
```

### `pages_delete`

Delete a page (backed up first; Undo puts it back).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `builder` | string | yes | Page builder id from pages_builders, e.g. sppagebuilder or yootheme. |
| `id` | integer | yes | Page ID. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/page/sppagebuilder/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"pages_delete","arguments":{"builder":"sppagebuilder","id":1}}}
```

## 10. Extension settings

Risk: **Medium**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `extensions_list` | `GET extensions` | Read | List installed extensions with type, version, enabled state and whether they are protected (never disabled or uninstalled). |
| `extensions_get` | `GET extensions/:id` | Read | Read one extension: details, current settings (params) and the names of the available settings. |
| `extensions_update` | `PATCH extensions/:id` | Write | Change the settings of a component or plugin (only the keys you send change). Module settings belong to each module (Modules feature); template settings to template styles (Templates feature). |
| `extensions_enable` | `POST extensions/:id/enable` | Write | Enable an extension. |
| `extensions_disable` | `POST extensions/:id/disable` | Write | Disable an extension. Refused for the protected list (this package, login and API token plugins, default templates, Joomla core). |

### `extensions_list`

List installed extensions with type, version, enabled state and whether they are protected (never disabled or uninstalled).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `type` | string (component, module, plugin, template, library, language, file, package) |  | Only this type. |
| `folder` | string |  | Plugin group, e.g. "system" or "content". |
| `client` | string (site, administrator) |  | site or administrator. |
| `status` | string (enabled, disabled) |  | enabled or disabled. |
| `core` | boolean |  | true: only Joomla core extensions, false: only third-party. |
| `search` | string |  | Text in the name or element. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/extensions" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"extensions_list","arguments":{}}}
```

### `extensions_get`

Read one extension: details, current settings (params) and the names of the available settings.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | Extension ID. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/extensions/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"extensions_get","arguments":{"id":1}}}
```

### `extensions_update`

Change the settings of a component or plugin (only the keys you send change). Module settings belong to each module (Modules feature); template settings to template styles (Templates feature).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | Extension ID. |
| `params` | object | yes | Settings to change, e.g. {"show_title": "0"}. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/extensions/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"params":{}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"extensions_update","arguments":{"params":{},"id":1}}}
```

### `extensions_enable`

Enable an extension.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | Extension ID. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/extensions/1/enable" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"extensions_enable","arguments":{"id":1}}}
```

### `extensions_disable`

Disable an extension. Refused for the protected list (this package, login and API token plugins, default templates, Joomla core).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | Extension ID. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/extensions/1/disable" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"extensions_disable","arguments":{"id":1}}}
```

## 11. Language overrides

Risk: **Medium**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `overrides_list` | `GET overrides` | Read | List the language overrides of a language and client. |
| `overrides_strings` | `GET overrides/strings` | Read | Search the original language strings (to find the key to override). |
| `overrides_get` | `GET overrides/:key` | Read | Read one override and the original text it replaces. |
| `overrides_save` | `PUT overrides/:key` | Write | Add or change a language override. |
| `overrides_delete` | `DELETE overrides/:key` | Modify | Delete a language override (the original text is used again). |

### `overrides_list`

List the language overrides of a language and client.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `language` | string |  | Language tag, e.g. en-GB (default: the default language of the client). |
| `client` | string (site, administrator) |  | site (default) or administrator. |
| `search` | string |  | Text in the key or the text. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/overrides" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"overrides_list","arguments":{}}}
```

### `overrides_strings`

Search the original language strings (to find the key to override).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `language` | string |  | Language tag, e.g. en-GB (default: the default language of the client). |
| `client` | string (site, administrator) |  | site (default) or administrator. |
| `text` | string | yes | Text to find. |
| `in` | string (text, key) |  | Search in the text (default) or in the key. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/overrides/strings?text=search+text" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"overrides_strings","arguments":{"text":"search text"}}}
```

### `overrides_get`

Read one override and the original text it replaces.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `language` | string |  | Language tag, e.g. en-GB (default: the default language of the client). |
| `client` | string (site, administrator) |  | site (default) or administrator. |
| `key` | string | yes | Language key, e.g. COM_CONTENT_READ_MORE. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/overrides/key" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"overrides_get","arguments":{"key":"key"}}}
```

### `overrides_save`

Add or change a language override.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `language` | string |  | Language tag, e.g. en-GB (default: the default language of the client). |
| `client` | string (site, administrator) |  | site (default) or administrator. |
| `key` | string | yes | Language key, e.g. COM_CONTENT_READ_MORE. |
| `text` | string | yes | The new text (double quotes are not allowed). |
| `both` | boolean |  | Also store it for the other client (site and administrator). |

```bash
curl -X PUT "https://example.com/api/index.php/v1/sitemanager/overrides/key" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"text":"search text"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"overrides_save","arguments":{"text":"search text","key":"key"}}}
```

### `overrides_delete`

Delete a language override (the original text is used again).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `language` | string |  | Language tag, e.g. en-GB (default: the default language of the client). |
| `client` | string (site, administrator) |  | site (default) or administrator. |
| `key` | string | yes | Language key. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/overrides/key" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"overrides_delete","arguments":{"key":"key"}}}
```

## 12. Redirects

Risk: **Medium**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `redirects_list` | `GET redirects` | Read | List redirects (old URL to new URL). Also tells whether the System - Redirect plugin is enabled (redirects only work when it is). |
| `redirects_get` | `GET redirects/:id` | Read | Read one redirect. |
| `redirects_create` | `POST redirects` | Write | Add a redirect. data: old_url (required), new_url, comment, published (1/0), header (301, 302, 303, 307, 308; needs advanced mode in the Redirect options). |
| `redirects_update` | `PATCH redirects/:id` | Write | Change a redirect (only the fields you send). |
| `redirects_delete` | `DELETE redirects/:id` | Modify | Delete a redirect (backed up first). |

### `redirects_list`

List redirects (old URL to new URL). Also tells whether the System - Redirect plugin is enabled (redirects only work when it is).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `search` | string |  | Text in the old or new URL or the comment. |
| `state` | integer (1, 0, 2, -2) |  | 1 enabled, 0 disabled, 2 archived, -2 trashed. |
| `http_status` | integer |  | Only this HTTP status (301, 302...). |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/redirects" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"redirects_list","arguments":{}}}
```

### `redirects_get`

Read one redirect.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | Redirect ID. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/redirects/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"redirects_get","arguments":{"id":1}}}
```

### `redirects_create`

Add a redirect. data: old_url (required), new_url, comment, published (1/0), header (301, 302, 303, 307, 308; needs advanced mode in the Redirect options).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `data` | object | yes | Fields of the redirect (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/redirects" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"redirects_create","arguments":{"data":{"title":"Example"}}}}
```

### `redirects_update`

Change a redirect (only the fields you send).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | Redirect ID. |
| `data` | object | yes | Fields of the redirect (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/redirects/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"redirects_update","arguments":{"data":{"title":"Example"},"id":1}}}
```

### `redirects_delete`

Delete a redirect (backed up first).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | Redirect ID. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/redirects/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"redirects_delete","arguments":{"id":1}}}
```

## 13. Scheduled tasks

Risk: **Medium**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `tasks_list` | `GET tasks` | Read | List Joomla's scheduled tasks with their type, state, last and next run and last result. |
| `tasks_get` | `GET tasks/:id` | Read | Read one scheduled task with its settings. |
| `tasks_enable` | `POST tasks/:id/enable` | Write | Enable a scheduled task. |
| `tasks_disable` | `POST tasks/:id/disable` | Write | Disable a scheduled task. |
| `tasks_run` | `POST tasks/:id/run` | Write | Run a scheduled task now (what it does depends on the task; a run cannot be undone). |

### `tasks_list`

List Joomla's scheduled tasks with their type, state, last and next run and last result.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `state` | string (1, 0, -2, *) |  | 1 enabled, 0 disabled, -2 trashed, * all (default: enabled and disabled). |
| `type` | string |  | Only this task type (routine id). |
| `search` | string |  | Text in the title. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/tasks" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"tasks_list","arguments":{}}}
```

### `tasks_get`

Read one scheduled task with its settings.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | Task ID. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/tasks/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"tasks_get","arguments":{"id":1}}}
```

### `tasks_enable`

Enable a scheduled task.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | Task ID. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/tasks/1/enable" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"tasks_enable","arguments":{"id":1}}}
```

### `tasks_disable`

Disable a scheduled task.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | Task ID. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/tasks/1/disable" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"tasks_disable","arguments":{"id":1}}}
```

### `tasks_run`

Run a scheduled task now (what it does depends on the task; a run cannot be undone).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | Task ID. |
| `allow_disabled` | boolean |  | Also run the task when it is disabled (default false). |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/tasks/1/run" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"tasks_run","arguments":{"id":1}}}
```

## 14. Users and groups

Risk: **High**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `users_list` | `GET users` | Read | List user accounts (no password hashes). |
| `users_get` | `GET users/:id` | Read | Get one user account with its groups (no password hash). |
| `users_create` | `POST users` | Write | Create a user account. data: name, username, email, password (optional), groups (list of group IDs), block, sendEmail, requireReset, params. |
| `users_update` | `PATCH users/:id` | Write | Change a user account (only the fields given). The account whose token is in use cannot have its password, groups or block state changed. |
| `users_delete` | `DELETE users/:id` | Modify, confirmation | Delete a user account. Never the account whose token is in use, never the last Super User. |
| `users_block` | `POST users/:id/block` | Write | Block or unblock a user account. |
| `users_groups` | `POST users/:id/groups` | Write | Set the groups of a user account (replaces the current groups). Not for the account whose token is in use; never removes the last Super User. |
| `users_activate` | `POST users/:id/activate` | Write | Activate a user account that is waiting for activation. |
| `groups_list` | `GET users/groups` | Read | List user groups (with the number of users and whether the group is a Super User group). |
| `groups_get` | `GET users/groups/:id` | Read | Get one user group. |
| `groups_create` | `POST users/groups` | Write | Create a user group. data: title, parent_id. |
| `groups_update` | `PATCH users/groups/:id` | Write | Change a user group (title, parent_id). |
| `groups_delete` | `DELETE users/groups/:id` | Modify, confirmation | Delete a user group. Refused for groups of the token user and when it would remove the last Super User. |
| `levels_list` | `GET users/levels` | Read | List viewing access levels. |
| `levels_get` | `GET users/levels/:id` | Read | Get one viewing access level. |
| `levels_create` | `POST users/levels` | Write | Create a viewing access level. data: title, rules (list of group IDs). |
| `levels_update` | `PATCH users/levels/:id` | Write | Change a viewing access level (title, rules). |
| `levels_delete` | `DELETE users/levels/:id` | Modify | Delete a viewing access level (refused while it is in use). |
| `notes_list` | `GET users/notes` | Read | List user notes. |
| `notes_get` | `GET users/notes/:id` | Read | Get one user note. |
| `notes_create` | `POST users/notes` | Write | Create a user note. data: user_id, subject, body, catid, state. |
| `notes_update` | `PATCH users/notes/:id` | Write | Change a user note. |
| `notes_delete` | `DELETE users/notes/:id` | Modify | Delete a user note. |

### `users_list`

List user accounts (no password hashes).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `search` | string |  | Search in name, username and email (prefix "id:" for an ID). |
| `state` | string (0, 1) |  | 0 = enabled, 1 = blocked. |
| `active` | string (0, 1) |  | 0 = activated, 1 = not activated. |
| `group_id` | integer |  | Only users in this group. |
| `ordering` | string |  | Column to sort on, e.g. a.name, a.registerDate. |
| `direction` | string (ASC, DESC) |  | Sort direction. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/users" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"users_list","arguments":{}}}
```

### `users_get`

Get one user account with its groups (no password hash).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the user. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/users/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"users_get","arguments":{"id":1}}}
```

### `users_create`

Create a user account. data: name, username, email, password (optional), groups (list of group IDs), block, sendEmail, requireReset, params.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `data` | object | yes | Fields of the user (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/users" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"users_create","arguments":{"data":{"title":"Example"}}}}
```

### `users_update`

Change a user account (only the fields given). The account whose token is in use cannot have its password, groups or block state changed.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the user. |
| `data` | object | yes | Fields of the user (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/users/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"users_update","arguments":{"id":1,"data":{"title":"Example"}}}}
```

### `users_delete`

Delete a user account. Never the account whose token is in use, never the last Super User.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the user. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/users/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"users_delete","arguments":{"id":1}}}
```

### `users_block`

Block or unblock a user account.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the user. |
| `block` | boolean |  | true = block (default), false = unblock. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/users/1/block" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"users_block","arguments":{"id":1}}}
```

### `users_groups`

Set the groups of a user account (replaces the current groups). Not for the account whose token is in use; never removes the last Super User.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the user. |
| `groups` | array | yes | IDs of the groups. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/users/1/groups" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"groups":[]}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"users_groups","arguments":{"id":1,"groups":[]}}}
```

### `users_activate`

Activate a user account that is waiting for activation.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the user. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/users/1/activate" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"users_activate","arguments":{"id":1}}}
```

### `groups_list`

List user groups (with the number of users and whether the group is a Super User group).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `search` | string |  | Search in titles. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/users/groups" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"groups_list","arguments":{}}}
```

### `groups_get`

Get one user group.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the group. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/users/groups/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"groups_get","arguments":{"id":1}}}
```

### `groups_create`

Create a user group. data: title, parent_id.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `data` | object | yes | Fields of the group (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/users/groups" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"groups_create","arguments":{"data":{"title":"Example"}}}}
```

### `groups_update`

Change a user group (title, parent_id).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the group. |
| `data` | object | yes | Fields of the group (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/users/groups/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"groups_update","arguments":{"id":1,"data":{"title":"Example"}}}}
```

### `groups_delete`

Delete a user group. Refused for groups of the token user and when it would remove the last Super User.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the group. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/users/groups/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"groups_delete","arguments":{"id":1}}}
```

### `levels_list`

List viewing access levels.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `search` | string |  | Search in titles. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/users/levels" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"levels_list","arguments":{}}}
```

### `levels_get`

Get one viewing access level.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the access level. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/users/levels/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"levels_get","arguments":{"id":1}}}
```

### `levels_create`

Create a viewing access level. data: title, rules (list of group IDs).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `data` | object | yes | Fields of the access level (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/users/levels" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"levels_create","arguments":{"data":{"title":"Example"}}}}
```

### `levels_update`

Change a viewing access level (title, rules).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the access level. |
| `data` | object | yes | Fields of the access level (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/users/levels/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"levels_update","arguments":{"id":1,"data":{"title":"Example"}}}}
```

### `levels_delete`

Delete a viewing access level (refused while it is in use).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the access level. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/users/levels/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"levels_delete","arguments":{"id":1}}}
```

### `notes_list`

List user notes.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `search` | string |  | Search in subjects and user names. |
| `user_id` | integer |  | Only notes about this user. |
| `published` | string (1, 0, -2) |  | 1 published, 0 unpublished, -2 trashed. |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/users/notes" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"notes_list","arguments":{}}}
```

### `notes_get`

Get one user note.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the note. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/users/notes/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"notes_get","arguments":{"id":1}}}
```

### `notes_create`

Create a user note. data: user_id, subject, body, catid, state.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `data` | object | yes | Fields of the note (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/users/notes" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"notes_create","arguments":{"data":{"title":"Example"}}}}
```

### `notes_update`

Change a user note.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the note. |
| `data` | object | yes | Fields of the note (same names as in the Joomla admin form). For updates, only the fields to change. |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/users/notes/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"notes_update","arguments":{"id":1,"data":{"title":"Example"}}}}
```

### `notes_delete`

Delete a user note.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the note. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/users/notes/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"notes_delete","arguments":{"id":1}}}
```

## 15. Global configuration

Risk: **High**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `config_get` | `GET config` | Read | Read the Global Configuration, grouped as site, seo, metadata, cache, session, mail, logging and server. Secrets are shown only as "set" or "not set". |
| `config_update` | `PATCH config` | Write | Change Global Configuration values (only the keys given). Saved through Joomla's own Global Configuration model. Database settings, secret, live_site and the log/tmp paths can never be changed. Use dry_run to see the changes first. |

### `config_get`

Read the Global Configuration, grouped as site, seo, metadata, cache, session, mail, logging and server. Secrets are shown only as "set" or "not set".

| Parameter | Type | Required | Description |
|---|---|---|---|
| `group` | string (site, metadata, seo, cache, session, mail, logging, server) |  | Only one group |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/config" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"config_get","arguments":{}}}
```

### `config_update`

Change Global Configuration values (only the keys given). Saved through Joomla's own Global Configuration model. Database settings, secret, live_site and the log/tmp paths can never be changed. Use dry_run to see the changes first.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `data` | object | yes | Configuration keys and their new values, e.g. {"sitename": "My site", "caching": 1} |

```bash
curl -X PATCH "https://example.com/api/index.php/v1/sitemanager/config" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"title":"Example"}}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"config_update","arguments":{"data":{"title":"Example"}}}}
```

## 16. Maintenance mode

Risk: **High**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `maintenance_status` | `GET maintenance` | Read | Tell whether the site is offline (maintenance mode), the offline message, and when it goes back online by itself. |
| `maintenance_offline` | `POST maintenance/offline` | Write | Take the site offline (maintenance mode). Administrators can still sign in. Optional: a message for visitors, and minutes after which the site goes back online by itself. |
| `maintenance_online` | `POST maintenance/online` | Write | Bring the site back online (end maintenance mode). |

### `maintenance_status`

Tell whether the site is offline (maintenance mode), the offline message, and when it goes back online by itself.

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/maintenance" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"maintenance_status","arguments":{}}}
```

### `maintenance_offline`

Take the site offline (maintenance mode). Administrators can still sign in. Optional: a message for visitors, and minutes after which the site goes back online by itself.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `message` | string |  | Message shown to visitors (optional; the current message is kept when empty) |
| `minutes` | integer |  | Bring the site back online by itself after this many minutes (1-10080, optional) |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/maintenance/offline" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"maintenance_offline","arguments":{}}}
```

### `maintenance_online`

Bring the site back online (end maintenance mode).

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/maintenance/online" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"maintenance_online","arguments":{}}}
```

## 17. Extension updates

Risk: **High**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `updates_check` | `POST updates/check` | Write | Look for extension updates now (asks the update servers of the installed extensions). |
| `updates_list` | `GET updates` | Read | List the extension updates found by the last check (Joomla core is not listed: see coreupdate). |
| `updates_install` | `POST updates/install` | Write | Install extension updates (by update id from updates_list). The folders of each extension are backed up first. Not for Joomla core. |

### `updates_check`

Look for extension updates now (asks the update servers of the installed extensions).

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/updates/check" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"updates_check","arguments":{}}}
```

### `updates_list`

List the extension updates found by the last check (Joomla core is not listed: see coreupdate).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `type` | string |  | Extension type filter |
| `search` | string |  | Search in names |
| `limit` | integer |  | Maximum number of items (default 20, maximum 500). |
| `offset` | integer |  | Number of items to skip (default 0). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/updates" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"updates_list","arguments":{}}}
```

### `updates_install`

Install extension updates (by update id from updates_list). The folders of each extension are backed up first. Not for Joomla core.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `ids` | array | yes | Update ids from updates_list |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/updates/install" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ids":[]}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"updates_install","arguments":{"ids":[]}}}
```

## 18. Install and uninstall extensions

Risk: **High**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `installer_install` | `POST installer/install` | Write, confirmation | Install an extension from a URL (http/https, a .zip or an update .xml) or from a zip file sent as base64. Always asks for confirmation and makes a full-site backup first. Undo uninstalls it again. |
| `installer_uninstall` | `DELETE installer/extensions/:id` | Modify, confirmation | Uninstall an extension (by extension id). Protected extensions are refused. Always asks for confirmation and makes a full-site backup first. |
| `installer_discover` | `GET installer/discover` | Read | Look for extensions whose files are on the server but that are not installed yet (Discover), and list them. |

### `installer_install`

Install an extension from a URL (http/https, a .zip or an update .xml) or from a zip file sent as base64. Always asks for confirmation and makes a full-site backup first. Undo uninstalls it again.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `url` | string |  | Address of the package (.zip) or of its update XML file |
| `package` | string |  | The package zip file, base64 encoded (instead of url) |
| `filename` | string |  | Name of the zip file (optional, for the log) |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/installer/install" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"installer_install","arguments":{}}}
```

### `installer_uninstall`

Uninstall an extension (by extension id). Protected extensions are refused. Always asks for confirmation and makes a full-site backup first.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | yes | ID of the extension. |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/installer/extensions/1" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"installer_uninstall","arguments":{"id":1}}}
```

### `installer_discover`

Look for extensions whose files are on the server but that are not installed yet (Discover), and list them.

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/installer/discover" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"installer_discover","arguments":{}}}
```

## 19. Joomla core update

Risk: **High**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `coreupdate_check` | `GET coreupdate` | Read | Check whether a new Joomla version is available (asks the Joomla update server). |
| `coreupdate_install` | `POST coreupdate/install` | Write, confirmation | Update Joomla to the latest version of the same major version. Always asks for confirmation and makes a full-site backup first. The package checksum must match. Major upgrades are refused: use the Joomla administrator. |

### `coreupdate_check`

Check whether a new Joomla version is available (asks the Joomla update server).

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/coreupdate" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"coreupdate_check","arguments":{}}}
```

### `coreupdate_install`

Update Joomla to the latest version of the same major version. Always asks for confirmation and makes a full-site backup first. The package checksum must match. Major upgrades are refused: use the Joomla administrator.

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/coreupdate/install" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"coreupdate_install","arguments":{}}}
```

## 20. PHP files

Risk: **Critical**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `php_list` | `GET php/files` | Read | List the PHP files in a folder (default: every allowed template folder). With Whole-site file access on, any folder of the site. |
| `php_read` | `GET php/file` | Read | Read a PHP file (configuration.php is shown with its secrets masked). |
| `php_write` | `PUT php/file` | Write, confirmation | Create or replace a PHP file, e.g. a template override. The code is syntax-checked first and refused on errors; the previous version is backed up. Always needs two-step confirmation. |
| `php_delete` | `DELETE php/file` | Modify, confirmation | Delete a PHP file (for example a template override). It is backed up first. Always needs two-step confirmation. |
| `php_lint` | `POST php/lint` | Read | Check PHP code for syntax errors without writing anything. |
| `php_overrides_list` | `GET php/overrides` | Read | List the template overrides (files in templates/{template}/html/) of the allowed templates, with the original layout each one overrides when it can be found. |

### `php_list`

List the PHP files in a folder (default: every allowed template folder). With Whole-site file access on, any folder of the site.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string |  | Folder relative to the Joomla root (default: all template folders). |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/php/files" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"php_list","arguments":{}}}
```

### `php_read`

Read a PHP file (configuration.php is shown with its secrets masked).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "templates/cassiopeia/html/com_content/article/default.php". |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/php/file?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"php_read","arguments":{"path":"images/example.txt"}}}
```

### `php_write`

Create or replace a PHP file, e.g. a template override. The code is syntax-checked first and refused on errors; the previous version is backed up. Always needs two-step confirmation.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "templates/cassiopeia/html/com_content/article/default.php". |
| `content` | string | yes | The complete PHP code. |
| `expected_sha256` | string |  | Only write when the current file still has this SHA-256 (from php_read). |

```bash
curl -X PUT "https://example.com/api/index.php/v1/sitemanager/php/file?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"content":"Hello"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"php_write","arguments":{"path":"images/example.txt","content":"Hello"}}}
```

### `php_delete`

Delete a PHP file (for example a template override). It is backed up first. Always needs two-step confirmation.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `path` | string | yes | Path relative to the Joomla root, e.g. "templates/cassiopeia/html/com_content/article/default.php". |

```bash
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/php/file?path=images%2Fexample.txt" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"php_delete","arguments":{"path":"images/example.txt"}}}
```

### `php_lint`

Check PHP code for syntax errors without writing anything.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `content` | string | yes | The PHP code to check. |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/php/lint" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"content":"Hello"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"php_lint","arguments":{"content":"Hello"}}}
```

### `php_overrides_list`

List the template overrides (files in templates/{template}/html/) of the allowed templates, with the original layout each one overrides when it can be found.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `template` | string |  | Only this template. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/php/overrides" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"php_overrides_list","arguments":{}}}
```

## 21. Whole-site file access

Risk: **Critical**. No tools of its own: when it is on, the *Media and files* tools (and the PHP files tools) also reach every folder of the Joomla site. *Read* allows reading, *Write* allows writing and *Modify* also deleting (always with two-step confirmation). `configuration.php` stays read-only with its secrets masked.

## 22. Database

Risk: **Critical**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `db_tables` | `GET db/tables` | Read | List the tables of the Joomla database (with the table prefix) and their approximate row counts. Use #__ as the prefix in queries. |
| `db_describe` | `GET db/table/:table` | Read | Show the columns, types and primary key of a Joomla table (name with #__ or the real prefix). |
| `db_query` | `POST db/query` | Read | Run one read-only SQL statement (SELECT, WITH ... SELECT, SHOW, DESCRIBE, EXPLAIN) on the Joomla database. Write #__ for the table prefix. Results are limited in rows and time. |
| `db_execute` | `POST db/execute` | Write, or Modify to trash/delete, confirmation | Run one INSERT, UPDATE or DELETE on one table of the Joomla database. Use dry_run first to see how many rows change. The affected rows are backed up before running (Undo puts them back). Always needs two-step confirmation. |

### `db_tables`

List the tables of the Joomla database (with the table prefix) and their approximate row counts. Use #__ as the prefix in queries.

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/db/tables" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"db_tables","arguments":{}}}
```

### `db_describe`

Show the columns, types and primary key of a Joomla table (name with #__ or the real prefix).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `table` | string | yes | Table name, e.g. #__content. |

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/db/table/table" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"db_describe","arguments":{"table":"table"}}}
```

### `db_query`

Run one read-only SQL statement (SELECT, WITH ... SELECT, SHOW, DESCRIBE, EXPLAIN) on the Joomla database. Write #__ for the table prefix. Results are limited in rows and time.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `sql` | string | yes | The SQL statement, e.g. SELECT id, title FROM #__content WHERE state = 1 |
| `limit` | integer |  | Maximum rows (default and maximum: the row limit in the settings). |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/db/query" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"sql":"SELECT id, title FROM #__content"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"db_query","arguments":{"sql":"SELECT id, title FROM #__content"}}}
```

### `db_execute`

Run one INSERT, UPDATE or DELETE on one table of the Joomla database. Use dry_run first to see how many rows change. The affected rows are backed up before running (Undo puts them back). Always needs two-step confirmation.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `sql` | string | yes | The SQL statement, e.g. UPDATE #__content SET featured = 0 WHERE id = 12 |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/db/execute" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"sql":"SELECT id, title FROM #__content"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"db_execute","arguments":{"sql":"SELECT id, title FROM #__content"}}}
```

## 23. Joomla console commands

Risk: **Critical**.

| Tool | REST | Position | Description |
|---|---|---|---|
| `console_list` | `GET console/commands` | Read | List the Joomla console commands the administrator allows, whether each only reads or changes something, and their arguments and options. |
| `console_read` | `POST console/read` | Read | Run an allowed console command that only reads (e.g. extension:list, core:update:check, scheduler:list). |
| `console_run` | `POST console/run` | Write, confirmation | Run any allowed console command, also those that change something (e.g. cache:clean, site:down, scheduler:run). Always needs two-step confirmation; dry_run shows the exact command line. |

### `console_list`

List the Joomla console commands the administrator allows, whether each only reads or changes something, and their arguments and options.

```bash
curl -X GET "https://example.com/api/index.php/v1/sitemanager/console/commands" \
  -H "Authorization: Bearer $TOKEN"
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"console_list","arguments":{}}}
```

### `console_read`

Run an allowed console command that only reads (e.g. extension:list, core:update:check, scheduler:list).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `command` | string | yes | The command, e.g. cache:clean. See console_list. |
| `arguments` | object |  | Arguments by name, e.g. {"expired": true} for cache:clean. |
| `options` | object |  | Options by name, e.g. {"type": "plugin"} or {"id": 3}. Flags take true. |
| `timeout` | integer |  | Seconds before the command is stopped (default 120, maximum 300). |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/console/read" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"command":"command"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"console_read","arguments":{"command":"command"}}}
```

### `console_run`

Run any allowed console command, also those that change something (e.g. cache:clean, site:down, scheduler:run). Always needs two-step confirmation; dry_run shows the exact command line.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `command` | string | yes | The command, e.g. cache:clean. See console_list. |
| `arguments` | object |  | Arguments by name, e.g. {"expired": true} for cache:clean. |
| `options` | object |  | Options by name, e.g. {"type": "plugin"} or {"id": 3}. Flags take true. |
| `timeout` | integer |  | Seconds before the command is stopped (default 120, maximum 300). |

```bash
curl -X POST "https://example.com/api/index.php/v1/sitemanager/console/run" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"command":"command"}'
```

MCP:

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"console_run","arguments":{"command":"command"}}}
```

