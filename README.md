# Joomla Site Manager (pkg_sitemanager)

Site Manager lets an AI assistant (Claude, or any MCP or REST client) manage a Joomla website through a secure
**REST API** and a remote **MCP server**.

**Full control is possible, but every permission is set per Joomla user group.** For each user group the site
administrator sets each of the 23 permissions to *Off*, *Read*, *Write* or *Modify*, can limit every permission to
chosen items (categories, menus, folders, templates, extensions, tables…), and chooses which changes wait for approval.
The assistant gets its own account, set up with one click, that can do nothing on the site outside Site Manager. Risky
permissions are off after installation, and the whole API is off until the administrator turns on the master switch.

It works on any Joomla 4.4, 5 or 6 site, with any template (Cassiopeia, Helix Ultimate, YOOtheme, Gantry, T4, Astroid…), with or
without a page builder. Nothing is hard-coded to a site, template or extension.

* [Requirements](#requirements)
* [Install](#install)
* [Quick start](#quick-start)
* [The admin screens](#the-admin-screens)
* [Permissions per user group](#permissions-per-user-group)
* [Safety](#safety)
* [Connecting an AI client](#connecting-an-ai-client)
* [REST API](#rest-api) and [MCP tools](#mcp-tools) — full reference in [docs/REFERENCE.md](docs/REFERENCE.md)
* [Files and folders](#files-and-folders)
* [Page builders and adding an adapter](#page-builders)
* [Emergency stop](#emergency-stop)
* [Uninstall](#uninstall)
* [Development](#development)
* [Security note](SECURITY.md) · [Changelog](CHANGELOG.md) · [Licence](#licence)

## Requirements

* Joomla **4.4.13 or newer**, **5.1.4 or newer**, or **6** (Joomla 4.0 to 4.4.12 and 5.0 to 5.1.3 are not supported: they lack a database
  method this package uses, and the installer refuses them)
* PHP **8.1**, **8.2**, **8.3**, **8.4**, **8.5** or **8.6**, with the `zip`, `fileinfo`, `json` and `mbstring` extensions (all
  standard). Your Joomla version must support the PHP version too: check Joomla's own requirements.
* MySQL/MariaDB or PostgreSQL (whatever Joomla runs on)
* Apache, Nginx or IIS; Linux or Windows hosting
* **HTTPS** for the API (Site Manager refuses plain HTTP requests)

What each combination was tested with (versions 1.1.0 to 2.0.0):

| | How it was tested |
|---|---|
| Joomla 4.4 (4.4.14), 5 (5.4.12), 6 (6.2.2) | A real site of each on PHP 8.3 and MariaDB: every permission's tools through the API, the admin screens, the one-click account setup and Joomla's update check. Joomla 6 also on PostgreSQL. No page builder was installed on them. |
| Joomla 4.4.13 and 5.1.4 (the oldest releases the package installs on) | A real site of each on PHP 8.3 and MariaDB: installation, every permission's tools through the API, the admin screens. |
| Joomla 5.2 and 5.3 | Not run; the code paths are the same as on 5.1.4 and 5.4. |
| PHP 8.1, 8.2, 8.4, 8.5 and 8.6 | The syntax check and the 642 unit tests pass on each for every change (as on 8.3; 8.5 was run on 8.5.13 and 8.6 on 8.6.1), and a compatibility scan for PHP 8.1 to 8.6 finds nothing removed or deprecated in the code. No Joomla site was run on them: try the first one on a test copy. |

Notes for some servers:

* **Apache** without Joomla's `.htaccess`: the token header is read directly from the request, so nothing is needed.
* **Nginx**: `.htaccess` files are ignored. Site Manager keeps its backups in the folder `sitemanager` next to the
  Joomla folder (for example `/home/account/sitemanager` beside `/home/account/public_html`), outside the web root.
  If PHP cannot create it, it uses `administrator/sitemanager-backups-<random>` instead, and the Dashboard says so.
  Then either create `sitemanager` next to the Joomla folder yourself and make it writable for PHP, or block the
  fallback folder in your server block: `location ~ /sitemanager-backups- { deny all; }`. The backup folder cannot
  be changed in the settings.
* **IIS**: the backups folder gets a `web.config` that denies all requests.

## Install

1. Download `pkg_sitemanager-x.y.z.zip` from the [Releases page](https://github.com/aboarken/joomla-sitemanager/releases) (or build it with `build/build.sh`).
2. In the Joomla administrator go to **System › Install › Extensions** and upload the zip.
3. Open **Components › Site Manager**.

The package installs:

| Extension | Purpose |
|---|---|
| `com_sitemanager` | The service layer, the API controllers (`api/`) and the admin screens (`administrator/`) |
| `plg_webservices_sitemanager` | Registers the REST routes and the MCP endpoint |
| `plg_system_sitemanager` | Enforces the time limit, the emergency stop file and the maintenance-mode lock; stops Joomla's own web services from changing Site Manager's settings |
| `plg_privacy_sitemanager` | Joomla's privacy tools (Users › Privacy): an export request gets the user's activity log entries and approval requests, a removal request takes the user name and IP address out of them. Requests that were approved, rejected or revoked stay as a record, without those; ones that were never decided are deleted |

Both plugins are enabled during installation. **Nothing is reachable yet**: the master switch is off, and every
permission is *Off* for every user group, Super Users too.

### Updates

From version 0.3.7 Joomla finds new versions itself: they appear in **System › Update › Extensions**, like the updates
of any other extension, and are installed from there. Joomla reads
`https://github.com/aboarken/joomla-sitemanager/releases/latest/download/update.xml`, a file every GitHub release
publishes with the version, the download address and the SHA-256 and SHA-512 checksums of the package, which Joomla
checks before installing. A site on an older version needs 0.3.7 (or newer) installed by hand once. The update is
offered to sites on Joomla 4.4.13 or newer, 5.1.4 or newer and 6 with PHP 8.1 or newer (8.1 to 8.6 are tested).

## Quick start

1. **Set up the AI assistant's account**: *Components › Site Manager › Connect*, type your password and click
   **Set up the AI assistant account**. It creates the user group *AI Assistant* and the user `ai`, lets that group
   connect, and shows the account's API token once. Do not use your Super User's token: see
   [Give the AI assistant its own account](#give-the-ai-assistant-its-own-account).
2. **Choose what the AI may do**: *Components › Site Manager › Permissions*, pick the group *AI Assistant* and set its
   permissions. Everything starts *Off*. Then turn the group on, on the same screen: every group is off until you do.
   Give as little as the job needs: tick only the *Allowed actions*, narrow *Limited to*, and put a time limit on
   anything risky.
3. **Turn on the master switch** on the Dashboard, with a time limit (1 hour, 4 hours, 1 day, 1 week or until you turn it off).
4. **Connect your AI client** with the address and the token from the *Connect* screen (see
   [Connecting an AI client](#connecting-an-ai-client)).
5. Ask the assistant to call `describe_site` first: it tells the AI which permissions it has and what it may touch.

## The admin screens

They are under **Components › Site Manager** and use Joomla's own cards, tables, tabs and search bar.

| Screen | What it is for |
|---|---|
| *Dashboard* | The master switch and the *Stop now* button, who has access, each permission with its risk and highest position, requests waiting for approval, the addresses to connect to, the templates and page builders found, and the last 10 actions |
| *Permissions* | What each user group may do: its own on/off switch with a time limit, each permission's position, *Limited to*, *Allowed actions*, time limit and approval, *Turn everything off*, the permissions that were not used, and *Check what a user can reach* |
| *Users* | Every user with an active API token; search by name or username, and disable tokens |
| *Logs* | Every request and change. Search the target, error, user or IP; *Filter Options* narrows the list by permission, action, result, user and dates (the days of your time zone). *Restore* undoes a change, *Export CSV* saves the list |
| *Backups* | The copies made before each change. Search the target or action, filter by type, then download, restore or delete |
| *Approvals* | Risky requests waiting for *Approve* or *Reject*, each with its description shown, and the earlier ones, with *Revoke* for an approval the assistant has not used yet |
| *Connect* | The assistant's account and the steps for each AI app |
| *Settings* | The options of the component. A list of console commands or templates saved with nothing ticked stays empty |

## Permissions per user group

The *Permissions* screen lists **every Joomla user group**. Choose a group, then set each permission to **Off / Read /
Write / Modify**. The permissions are grouped by risk (Low, Medium, High, Critical), each with a short description.
Above them, four counts show how many of the group's permissions are *Off*, *Read*, *Write* and *Modify*, and *Show
only permissions that are on* hides the rest. *Turn everything off* sets every permission of the group to Off at once,
after one question; the limits and approval choices are cleared too. For a permission that is on you also choose what
it is *Limited to* and, from *Write* up, which changes need *Approval* (see [Two-step
confirmation](#two-step-confirmation)). *Check what a user can reach*, under the list of groups, shows for any username
exactly what that user's groups add up to and whether Joomla lets the account connect. It, and *Who has access* on the
Dashboard, are shown only to administrators who may manage users (*Users* component) or configure Site Manager
(*Configure ACL & Options*).

| Position | What it allows |
|---|---|
| *Off* | Nothing: its tools are not listed and its endpoints answer `403 feature_off`. |
| *Read* | Listing and reading only. |
| *Write* | Read, plus **add and change**: create, edit, publish and unpublish, archive, enable and disable, install and update, overwrite a file, clear the cache, Undo. Nothing can be deleted or trashed. |
| *Modify* | Write, plus **delete**: every delete tool, moving something to the trash (by a state change or an update that sets the state to trashed), and SQL `DELETE` in the database tool. |

Within a position, *Allowed actions* can narrow a permission to the tools you tick. The list is grouped the same way:
*Read* shows the read actions, *Write* adds the write actions, and *Modify* adds the ones that delete or trash. So a
delete action can only be ticked under *Modify*.

*Modify* is offered only where something can be deleted or trashed: Cache, Extension settings, Scheduled tasks, Global Configuration,
Maintenance mode, Extension updates, Joomla update and Console stop at *Write*.

While a call that deletes runs, every check it makes needs Modify too: a limited category or folder, PHP files, and
the other permissions it touches. A *Write* user is refused with `403 feature_no_delete` (or `item_no_delete` for a
limited item), also on a dry run. Delete tools are listed only with *Modify*.

Everything that ends as a delete or the trash counts, whichever tool does it:

* a state of `-2` (other spellings of a number, such as `"-2.0"`, are refused), also for a page of a page builder;
* a workflow transition that trashes;
* a database `UPDATE` that sets `state` or `published` to -2;
* an Undo that removes what the change created (a new file, folder or rows);
* deleting a menu, which also needs *Modify* on Modules for the menu modules Joomla removes with it.

Updating, deleting, a workflow transition and assigning a module are refused with `409 checked_out` while someone else
has the item open; so are changing and deleting a page of a page builder, with `423 checked_out`.

Before 0.9.0 the highest position was *Read and write*, which also deleted: installing 0.9.0 or newer over an older
version turns every saved *Read and write* into *Modify* once, so no one loses a right.

* A user gets, for each permission, the **highest position of all their groups**.
* A group with every permission *Off* has **no access** to the API; a user none of whose groups has a permission gets
  `403 group_not_allowed`.
* The **Dashboard** shows **who has access**: the users who can connect now, because their groups (parent groups
  included) give them at least one permission and Joomla accepts their API token. Each is shown with the four counts
  and the last use of the API. Users who have permissions but cannot connect are folded below, with the reason: no
  active token, a group the *User - Joomla API Token* plugin does not allow, a missing Joomla permission, or an account
  that is not activated or must reset its password.
* The **Users** screen lists **every user with an active API token**: whether the token works now, what it reaches in
  Site Manager, and when it was last used there. *Disable token* switches a token off at once, for one user or for all
  ticked users; a Super User's token can be disabled only by a Super User. The user can switch the same token on again
  in their profile, so reset a leaked token there. The screen also shows which groups Joomla accepts tokens from. Two
  things to know about Joomla's *User - Joomla API Token* plugin: removing its **last** group does not work (Joomla
  says *Plugin saved* and keeps the group), and disabling the plugin does **not** stop the tokens of Super Users.
* When a permission is *Off* for the user, its REST endpoints answer `403 feature_off` and its MCP tools are not listed.
  When it is *Read*, only its read endpoints work and only its read tools are listed.
* **Every permission can be limited** (*Limited to*: *All …* or *Chosen … only*), per user group:

| Permission | Limited to | What the limit does |
|---|---|---|
| Site information | Sections (summary, PHP settings, folders, disk…) | Only the ticked sections are returned |
| Health check, Redirects, Maintenance mode, Install and uninstall, Joomla core update | Its tools | Only the ticked tools are listed and usable |
| Cache | Site, administrator, page builder caches | Only the ticked caches are listed and cleared |
| Media and files | Folders (allowed areas: media, template folders, extra folders) | Only the ticked folders are listed, read or written |
| Templates | Installed templates | Only the ticked templates, their styles and their files. Giving a style to a menu item, or taking it away, also needs *Menus* on *Write* for that item's menu |
| Content | Categories (of every component), Tags, Custom fields, Workflows | Articles and contacts only in the ticked categories, subcategories included; moving a record needs the new category too, and language associations only link records inside the limit |
| Menus | Menus | Only the ticked menus and their items; a parent item must be in the same menu |
| Modules | Module positions (site and administrator) | Only modules in the ticked positions; moving needs the new position too |
| Page builders | Installed page builders | Only pages of the ticked builders. YOOtheme pages are articles, so they also follow the categories chosen for *Content* |
| Extension settings | Installed extensions | Only the ticked extensions are listed, read, changed or enabled/disabled |
| Language overrides | Installed languages (site / administrator) | Only overrides of the ticked languages |
| Scheduled tasks | Scheduled tasks | Only the ticked tasks are listed, enabled, disabled or run; the console's scheduler commands follow the same list. A password or key in a task's web address is hidden |
| Users and groups | User groups, Access levels, User notes | A user is shown when in a ticked group and can be changed only when **all** their groups are ticked (a Super User is never reachable unless Super Users is ticked); groups given to users must be ticked; access levels and notes only when ticked |
| Global configuration | Groups of settings (site, SEO, mail, server…) | Only the ticked groups are read or changed |
| Extension updates | Installed extensions | Only updates of the ticked extensions. *Look for updates* asks every update server, so it needs *Write* |
| PHP files | Folders of the site (two levels deep) | PHP files only in the ticked folders and the folders inside them, through every tool |
| Whole-site file access | Folders of the site (two levels deep) | Only the ticked folders outside the allowed areas; `/` is only the files directly in the main folder |
| Database | Joomla tables | Queries may only name the ticked tables (protected tables stay blocked), and an alias never counts as a table. Names in quotes are checked like any other name and are never a function, a list of tables in brackets is not a sub-query, and custom fields are not written through SQL; *Tick tables starting with…* ticks all tables that share the first word of their name, for example one extension's tables |
| Joomla console commands | The commands allowed in the options | Only the ticked commands run |

  Actions on a whole table at once (rebuilding a category or menu tree, listing the whole site recursively) need
  the permission without a limit.

  An item outside the list answers `403 outside_permission`; an item that is on *Read* for every group of the user
  answers `403 item_read_only` to a write, and an item that is on *Write* only answers `403 item_no_delete` to a delete.

After installation every permission is **Off** for every user group, Super Users too: turn on what you need on the
Permissions screen. Updating keeps what each group has. Sites updated from 0.1.x keep
their switches: each group that was allowed both by *Allowed user groups* and by a feature gets that feature's position.

| # | Permission | Risk | After install |
|---|---|---|---|
| 1 | Site information | Low | Off |
| 2 | Health check | Low | Off |
| 3 | Cache | Low | Off |
| 4 | Media and files | Medium | Off |
| 5 | Templates | Medium | Off |
| 6 | Content (articles, categories, tags, fields, contacts, workflows) | Medium | Off |
| 7 | Menus | Medium | Off |
| 8 | Modules | Medium | Off |
| 9 | Page builders | Medium | Off |
| 10 | Extension settings | Medium | Off |
| 11 | Language overrides | Medium | Off |
| 12 | Redirects | Medium | Off |
| 13 | Scheduled tasks | Medium | Off |
| 14 | Users and groups | High | Off |
| 15 | Global configuration | High | Off |
| 16 | Maintenance mode | High | Off |
| 17 | Extension updates | High | Off |
| 18 | Install and uninstall extensions | High | Off |
| 19 | Joomla core update | High | Off |
| 20 | PHP files | **Critical** | Off |
| 21 | Whole-site file access | **Critical** | Off |
| 22 | Database | **Critical** | Off |
| 23 | Joomla console commands | **Critical** | Off |

**Give each group as little as it needs.** Next to its position and *Limited to*, every permission has:

* **Allowed actions**: all of them, or only the ones you tick (for example list and read articles, but not create,
  update or publish). An action that is not ticked answers `403 action_not_allowed` and is not in the MCP tool list.
  The list shows only what the position allows, in groups: *Read* lists the read actions, *Write* adds the write
  actions, *Modify* adds the ones that delete or trash. A permission limited to some actions reaches no further than
  the highest of them for every other tool too: *PHP files* with only read actions ticked does not let a file tool
  write a PHP file.
* **Time limit**: the permission turns itself off after 1 hour, 4 hours, 1 day or 1 week. It then shows as *Off* with
  the time it ended.
* **Everything needs your password** on a High or Critical permission. Turning one on starts at *only what I tick*.

For the group as a whole:

* **Only for accounts directly in this group** keeps its permissions away from the groups under it in Joomla.
* A warning appears when **Public, Guest or Registered** has a permission and is on: nearly every account is in them.
* A permission that was **not used for 30 days**, or was only read, is marked with a button to turn it off or lower it
  to Read. This comes from the activity log, counts from the update to 1.9.0, and needs the log kept for 30 days or more.

**Each user group has its own switch**, under the master switch. On the *Permissions* screen, choose the group and turn
it on (for 1 hour, 4 hours, 1 day, 1 week, or until you turn it off) or off. While a group is on you can set a new
time limit, counted from now, without turning it off first. A group that is off gives its members
nothing, whatever its permissions say, and keeps its permissions for the next time: leave *Super Users* off and turn on
only the group an agency or a site owner uses. Turning on a group that holds a Critical permission, *Users and groups*,
*Global configuration*, *Install and uninstall* or the *Joomla core update* needs a Super User, and sends the Super
Users an e-mail when e-mail alerts are on. A user in several groups gets what the groups that are on give; a user
whose groups are all off is refused with `403 group_off`. **A group is off until you turn it on**; setting its
permissions does not turn it on. (An update from 1.8.0 or older keeps the groups that had a permission on, once.)

**Your password is needed** (a Super User's) to turn on, raise or widen what is limited for the Critical permissions
and for *Users and groups*, *Global configuration*, *Install and uninstall* and the *Joomla core update*, and to choose
*No approval* for a permission, or to ask for approval less often on *Users and groups* or *Global configuration*. [SECURITY.md](SECURITY.md) explains exactly what each permission allows.

**What no permission allows.** Whatever is turned on, the assistant cannot:

* log in to the Joomla administrator or the site with the account the setup button makes, or use Joomla's own Web
  Services API with it;
* put anyone into a user group that can log in to the administrator, move a group under such a group, move or delete
  such a group, or change the email address, username, password or user groups of an account in one, or of its own
  account. Every group of an account is looked at by itself, so a "Denied" from another group does not hide an
  administrator's account;
* do any of that with a user group that has more Site Manager permissions than the assistant itself
  (`403 more_permissions`). "More" counts position, items, approval, allowed actions and time limit: a group whose
  permission has no list of actions, or no time limit, gives more than one that has;
* put an account into a user group that sees pages behind a viewing access level the assistant's own account lacks
  (`403 view_level_group`), or add its own group to such a level;
* reach an article, category, menu item or module behind a viewing access level it lacks, by its id either: not to
  read, change, feature or move it through its workflow;
* enable a sign-in plugin;
* change who may register and which group new users join, where Joomla's updates come from, the upload rules of the
  Media component, or the settings of sign-in plugins (with *Extension settings*);
* save a menu link, a redirect or a web address that starts with `javascript:`, `vbscript:` or `data:`;
* set a field whose form calls a PHP function on the value, or make Joomla load a form from a path it names
  (`403 field_filter`, `422 invalid`);
* turn Joomla's mail off, or change the database, mail, session or cache servers, the secret, the log and temporary folders or the proxy, or
  lower *Force HTTPS* (with *Global configuration*);
* read the passwords, keys and tokens that Site Manager masks (the limits are in
  [SECURITY.md](SECURITY.md#what-masking-cannot-promise)), write `configuration.php`, change Site Manager's own files,
  settings or permissions, or reach the backups.

## Safety

Always on, cannot be turned off (details in [SECURITY.md](SECURITY.md)):

* **Master switch**, off after installation, with a **time limit**; it turns itself off when the time runs out.
* **A switch for each user group** under it, off until you turn it on, with the same time limits.
* **Least privilege**: each permission can be limited to items and to actions and can turn itself off after a time
  limit; everything of a High or Critical permission needs your password; unused permissions are pointed out.
* **Emergency stop**: the big *Stop now* button, or a file named `sitemanager.stop` in the site root.
* **Authentication**: Joomla API token only (never a username and password), permissions per user group, HTTPS only, optional IP allowlist, rate limit
  (default 120 requests a minute per user). Users who are not Super Users also need three Joomla permissions to
  connect: *Web Services Login* (`core.login.api`) in the Global Configuration, *Use the Site Manager API and MCP
  server* (`core.api`) on the component, and a group the *User - Joomla API Token* plugin allows. Site Manager checks
  the second one itself (`403 api_not_allowed`), so it counts on every Joomla version. The
  setup button on the *Connect* screen sets all three. Joomla's create, edit and delete rights are not needed: a
  permission on *Write* or *Modify* covers them while Site Manager handles the request.
* **HTTPS behind a proxy or firewall** (Cloudflare, Sucuri, a load balancer): turn on *Behind Load Balancer* in
  *Global Configuration › Server*, or Site Manager sees the requests as plain HTTP and refuses them.
* **Secrets stay on the site.** Passwords, keys and tokens are replaced before a response leaves: in the Global
  Configuration and its copies, in the settings of extensions, modules, menu items, template styles and tasks, in
  log lines, in PHP, JSON and YAML files, in search results, zips and database results. The tables with logins and
  keys are never read. What this cannot promise is in [SECURITY.md](SECURITY.md#what-masking-cannot-promise).
* **The master switch closes Site Manager only.** Joomla's own Web Services API stays open to anyone who holds a
  valid Joomla API token. The Dashboard warns when a Super User has an active token; see
  [Give the AI assistant its own account](#give-the-ai-assistant-its-own-account).
* **Super Users only** in the admin: the changes that need the password (see
  [Permissions per user group](#permissions-per-user-group)), setting up the assistant's account, downloading or
  restoring backups and approving pending requests. The password check locks for 15 minutes after 5 wrong tries.
* **The system plugin must be enabled.** The plugin *System - Site Manager* carries part of the protection. While it is
  disabled the API answers `503 plugin_off` and the Dashboard shows a warning.
* **Security options need a Super User.** Joomla lets anyone with *Configure Options* save a component's options. For
  the options that loosen Site Manager's protection (allowed folders and file types, console commands, the PHP
  program, the IP allowlist, HTTP on localhost, the confirmation mode, the limits, email alerts, and how long the log
  and the backups are kept) the system plugin refuses the save unless a Super User makes it. A save that leaves one
  of them out keeps the stored value. Other options save as before.
* **Two-step confirmation** for risky changes: everything a Critical permission changes, install and uninstall, the
  core update, and deleting a user, a user group or a folder. By default an administrator approves each request in
  *Approvals*; in the settings you can choose a confirmation code that the assistant repeats instead. Per user group
  and permission you can ask for approval of every change, or of none. A waiting request keeps only who asked and
  from where, never its parameters (passwords included); the administrator sees its masked summary.
* **Protected list** and **lock-out protection**.
* **Automatic backups** before every change and **Undo** (Restore button and `log_restore` tool). Through the API a
  user undoes their own changes only, and an Undo that removes what the change created needs *Modify*; an
  administrator undoes anyone's on the *Logs* screen.
* **Activity log** of every request, refused ones too; CSV export; not changeable through the API.
* **Dry run** on every write.
* **Path, file-type, MIME, SVG, zip, PHP-syntax and SQL checks**.
* **E-mail alerts** to Super Users (off by default; turn them on in the settings).

### Two-step confirmation

**Which changes need it is chosen per user group and permission** on the Permissions screen. Under *Write* and *Modify*,
the *Approval* choice offers:

| Choice | What needs approval |
|---|---|
| **Risky changes only** (default) | Site Manager's built-in rules, for example deleting a user or a folder |
| **Every change** | every change of that permission |
| **No approval** | nothing: changes go through straight away (choosing it needs your password) |

PHP files, Whole-site file access, Database, Console commands, Install and uninstall, and the Joomla core update always
need approval, and so do file changes that touch PHP files, `.htaccess`, `web.config` or `.user.ini` (however the path is written: `a.php ` and `a.php/.`
are `a.php`), and unzipping or copying or
moving a folder for a user who has *PHP files* on. A user in several groups gets the strictest choice of the groups that
give the permission. Undoing a change follows the choice of the permission it undoes. Reading never needs approval.

By default (*Approval in the Joomla admin*), the first request answers `202`: an administrator approves or rejects it
in *Components › Site Manager › Approvals*, and the code only works after approval. With *Confirmation code
(5 minutes)* in the settings, the assistant shows you the summary and repeats the request with the code itself:

```bash
# 1. first request: nothing happens, you get a summary and a code
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/folder?path=images/old" -H "Authorization: Bearer $TOKEN"
# → 409 {"ok":false,"confirmation_required":true,"confirm_code":"7F3A-19C2-B0D4","expires_at":"…","summary":"…"}

# 2. same request with the code (valid 5 minutes, usable once)
curl -X DELETE "https://example.com/api/index.php/v1/sitemanager/folder?path=images/old&confirm=7F3A-19C2-B0D4" -H "Authorization: Bearer $TOKEN"
```

**Read the description before you approve.** It shows what will happen: for a file, the lines that change, with hidden
passwords and keys left hidden; for the database, the whole SQL statement; for a zip file, its files, with PHP files
named first. When something is too long to show, the description says so. On the *Approvals* screen the description is shown open.

**An approval is for that request only.** Any other parameter is refused with `409 confirmation_mismatch`. The zip file
or the package behind a web address must also still be the one that was described: when it has changed since, nothing is
done and the answer is `409 source_changed`. Send the request again for a new approval.

In MCP the tool result contains `confirmation_required` and `confirm_code`; the client shows the summary to the user and
calls the same tool again with `"confirm": "7F3A-19C2-B0D4"`.

**Changed your mind after approving?** While an approved request is still *Waiting for the assistant*, *Approvals ›
Revoke* takes the approval back: the assistant's code for it answers `403 approval_revoked` and it has to ask again.
A request that was already applied cannot be revoked; use *Undo* in the log.

### Dry run and Undo

```bash
curl -X PUT "https://example.com/api/index.php/v1/sitemanager/file?path=templates/cassiopeia/css/user.css&dry_run=1" \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" -d '{"content":"body{color:#222}"}'
# → {"ok":true,"dry_run":true,"data":{"path":"…","action":"update","changed":true,"diff":{…}}}

# every real change returns its log_id; undo it with:
curl -X POST "https://example.com/api/index.php/v1/sitemanager/log/42/restore" -H "Authorization: Bearer $TOKEN"
```

Backups are kept for the days and the number set in *Settings › Backups*, and, when you set one, up to a total size in MB
(a full-site backup can be large; the oldest go first). The limits work together: a backup goes when any of them says so. Housekeeping runs once a day, on a request to the administrator or
to the API.

A change is written in the log before it starts and completed when it ends, and it never starts without a whole backup:
a request that dies half way shows in *Logs* as *Started, not finished*, with its backups. A folder whose backup would
miss a file (one that cannot be read) is not changed either (`500 backup_failed`).

**Two sites in one account** (a live site and its staging copy next to it) use the same `sitemanager` folder. Every
backup file carries a mark of the site that made it, and each site tidies up and, on uninstall, deletes only its own.
Files made before 2.0.0 carry no mark: they are left alone by the clean-up of files without a record.

Undo also puts back the links between the language versions of an article, category or contact. Through the API an
Undo is refused while someone else has the record open (`409 checked_out`) or changed it after your change
(`409 changed_since`); an administrator can still restore it on the *Logs* screen.

## Connecting an AI client

The *Connect* screen (Components › Site Manager › Connect) shows these instructions with your own URLs, explains
each way to connect (who it is for and what you need) and how to check that the connection works.

| Way | For | What you need |
|---|---|---|
| Claude Code | Claude Code in a terminal or code editor | One command |
| Claude desktop app | The Claude app and other apps that can only start programs on your computer | Node.js and the `mcp-remote` bridge |
| ChatGPT and Codex | The ChatGPT desktop app and OpenAI's Codex in a terminal or code editor (not ChatGPT in a web browser) | Three lines in Codex's `config.toml` |
| Gemini CLI | Google's Gemini in a terminal | One command |
| DeepSeek | DeepSeek's models inside an assistant that can connect to MCP servers | A DeepSeek API key and Claude Code, Codex or another assistant |
| Other AI apps (remote MCP) | Apps and editors that can add a remote MCP server by address, with a header | The MCP address and the header |
| REST API | Your own scripts, automation tools and tests | Any HTTP client, such as curl |

### Give the AI assistant its own account

Site Manager uses Joomla's own API tokens. **A token works for Joomla's own Web Services API too, not only for Site
Manager, and the master switch closes Site Manager only.** If the token of a Super User leaks, the attacker can read
and change the whole site through Joomla's own API (`/api/index.php/v1/users`, `/v1/content/articles`,
`/v1/config/application` and so on), even while Site Manager is turned off, and without its confirmation, backups or
logs. The token alone does not open the administrator login.

A separate account in its own user group limits a leaked token to Site Manager, where the master switch, the
permissions and the logs apply. You can also block it or reset its token without touching your own login.

**One click:** *Site Manager › Connect › Set up the AI assistant account* (Super Users, with their password) does
steps 1 to 5 below and shows the new API token once. It creates only what is missing, changes nothing else on the
site, and sends no email. The account can connect with its token only: the setup denies the group the administrator
and the site login. When something is missing on an account set up earlier, the button reads *Complete the setup*;
when everything is in place it reads *Make a new token for ai*, and the old token stops working at once.

**Joomla's permission screens are never needed.** Joomla checks create, edit, publish and delete on every change.
While Site Manager handles a request of the assistant, a group with **Write** or **Modify** on a Site Manager permission
has these Joomla rights on the components of that permission (Joomla's delete right with *Modify* only): Content (articles, categories, contacts, tags, custom
fields, workflows), Menus, Modules, Users, Templates, Redirects, Language overrides and Scheduled tasks. Nothing is
stored in Joomla's permissions, so people in the same group get no extra rights on the site. Super User rights, the
administrator login, Joomla's own API and component options are never given this way.

**HTML in texts stays.** Joomla filters the HTML of articles, modules and other texts by user group (*Global
Configuration › Text Filters*), and Public loses every tag. A group with *Write* on Content, Menus, Modules or Page
builders that has no filter of its own there gets Joomla's default one while Site Manager saves: HTML stays, scripts are
removed. A filter you save for the group is used as it is. (Versions 1.4.0 and 1.4.1 removed the HTML; *Undo* in the
Logs brings an older version of a text back.)

**The group is directly under Public**, so it inherits nothing from Joomla. Joomla also hides articles, categories, menu
items and modules behind viewing access levels: during a request, a group with a permission on Content, Menus, Modules
or Page builders sees what Joomla's Manager group sees (the levels Public, Registered and Special on a standard site),
never a level for Super Users only. Versions before 1.4.0 put the group under Manager. The update to 1.4.0 moves it once
and says so; its account, token and permissions stay as they are. What the group needs to connect and had only through
Manager is set on the group itself (since 1.4.1, which also repairs a group that 1.4.0 already moved). It leaves a group that has other members or groups
under it where it is, because those would lose what they inherit from Manager.

The setup takes over nothing it did not make. A group *AI Assistant* that Site Manager did not set up, or that has
other members or groups under it, stops the setup before anything changes, and so does a user `ai` that is in other
groups. A user `ai` it did not set up, in that group only, gets a new random password and a new token. Then set the
group's permissions (step 6).

By hand, the steps are:

1. **Create the group.** *Users › Groups › New*: title `AI Assistant`, Group Parent **Public**. Under Public the
   group inherits no rights from Joomla: what the assistant may do comes from Site Manager only. Do not put it under
   Manager, Administrator or Super Users.
2. **Create the user.** *Users › Manage › New*: name and username `ai`, an email address you control, a long password.
   On the tab *Assigned User Groups* tick only `AI Assistant` and untick Registered.
3. **Let the group log in to web services.** *System › Global Configuration › Permissions › AI Assistant*: set
   **Web Services Login** to Allowed. Leave **Access Web Services** as it is: it would open Joomla's own API to the
   group.
4. **Let the group have an API token.** *System › Plugins › User - Joomla API Token › Allowed User Groups*: add
   `AI Assistant` (only Super Users are allowed by default).
5. **Let the group use Site Manager, and nothing else.** *Site Manager › Options › Permissions › AI Assistant*: set
   **Use the Site Manager API and MCP server** to Allowed.
6. **Give the group its Site Manager permissions.** *Site Manager › Permissions › AI Assistant*: turn on only what the
   assistant needs, and use *Limited to* to narrow it.
7. **Check it.** *Site Manager › Permissions › Check a user*: type `ai`. Then log in as `ai`, open its profile, tab
   *Joomla API Token*, and copy the token for the assistant.

With this setup, on Joomla 4.4, 5.4 and 6.2 test sites, the `ai` account could use Site Manager, and Joomla's own API
answered "Access Denied" to its token for users, articles, configuration, plugins and menus.

**Joomla 4 and older Joomla 5 releases** do not check a per-component permission on their web services: there, a token
of any user who may log in to web services opens Joomla's own API as far as that user's Joomla rights go. Site Manager
closes this for the account the setup button makes (its token opens nothing but Site Manager), and it checks *Use the
Site Manager API and MCP server* itself. An account you set up by hand on those versions is not covered: use the button.

**Find and turn off tokens you do not need** on *Site Manager › Users*: it lists every active API token of the site.
If your own Super User account has one that you do not need, disable it there, or in your profile, tab
*Joomla API Token*, Active: No. To make a leaked token useless, choose *Reset* on the same tab.

### Addresses

* REST base URL: `https://example.com/api/index.php/v1/sitemanager/`
* MCP endpoint: `https://example.com/api/index.php/v1/sitemanager/mcp` (Streamable HTTP transport)
* Without `index.php` (`https://example.com/api/v1/sitemanager/`) when the web server rewrites `/api/`. The *Connect*
  screen and the Dashboard show this shorter form only when **Use URL Rewriting** is on in the Global Configuration, the
  site has a `.htaccess` file, and that file has Joomla's active rule sending this site's `/api/` requests to
  `api/index.php`. Otherwise they show the form with `index.php`, which works on every server.
* Header: `Authorization: Bearer YOUR_TOKEN` (or `X-Joomla-Token: YOUR_TOKEN`)

### Claude Code

```bash
claude mcp add --transport http sitemanager https://example.com/api/index.php/v1/sitemanager/mcp --header "Authorization: Bearer YOUR_TOKEN"
```

### ChatGPT and Codex

ChatGPT in a web browser signs in to MCP servers only with OAuth and cannot send a token, so it cannot connect.
Codex can, and the ChatGPT desktop app, the Codex CLI and the Codex IDE extension share its settings in
`~/.codex/config.toml`:

```toml
[mcp_servers.sitemanager]
url = "https://example.com/api/index.php/v1/sitemanager/mcp"
http_headers = { "Authorization" = "Bearer YOUR_TOKEN" }
```

To keep the token out of the file, use `bearer_token_env_var = "SITEMANAGER_TOKEN"` instead of `http_headers` and set
that environment variable.

### Gemini CLI

```bash
gemini mcp add --transport http --scope user --header "Authorization: Bearer YOUR_TOKEN" sitemanager https://example.com/api/index.php/v1/sitemanager/mcp
```

Check it with `gemini mcp list`. Do not add `--trust`: it turns off Gemini's confirmation before each tool call.

### DeepSeek

Run DeepSeek's models inside an assistant that can connect to MCP servers, as DeepSeek's
[Agent Integrations](https://api-docs.deepseek.com/quick_start/agent_integrations/claude_code/) guides describe for
Claude Code, Codex and others, then connect that assistant as above. What the assistant reads through Site Manager is
then sent to DeepSeek.

### Claude desktop app and other MCP clients

Clients that support remote servers with headers take the URL and the header directly. Clients that only start local
programs can use the `mcp-remote` bridge:

```json
{
  "mcpServers": {
    "sitemanager": {
      "command": "npx",
      "args": ["-y", "mcp-remote", "https://example.com/api/index.php/v1/sitemanager/mcp",
               "--header", "Authorization: Bearer ${SITEMANAGER_TOKEN}"],
      "env": { "SITEMANAGER_TOKEN": "YOUR_TOKEN" }
    }
  }
}
```

### Testing with the MCP Inspector

```bash
npx @modelcontextprotocol/inspector --cli https://example.com/api/index.php/v1/sitemanager/mcp \
  --transport http --header "Authorization: Bearer YOUR_TOKEN" --method tools/list
```

Phase 1 uses the Joomla API token. OAuth 2.1 sign-in for web-based AI apps is planned as a separate phase 2, see
[docs/OAUTH-PHASE2.md](docs/OAUTH-PHASE2.md).

## REST API

All endpoints live under `/api/index.php/v1/sitemanager/`. Parameters go in the query string or as a JSON body;
path variables are part of the URL. The style is the same for every feature:

| Method | Path | Meaning |
|---|---|---|
| `GET` | `{feature}/{things}` | list (filters, `limit`, `offset`) |
| `GET` | `{feature}/{things}/{id}` | one item |
| `POST` | `{feature}/{things}` | create (`{"data": {...}}`) |
| `PATCH` | `{feature}/{things}/{id}` | update (`{"data": {only the fields to change}}`) |
| `DELETE` | `{feature}/{things}/{id}` | delete |
| `POST` | `{feature}/{things}/{id}/{action}` | special actions (publish, run, enable…) |

Answers are JSON: `{"ok": true, "action": "…", "data": …, "log_id": 12}`. Errors use the right HTTP code (400, 401,
403, 404, 409, 413, 415, 422, 423, 429, 500) and `{"ok": false, "error": {"status", "code", "message"}}`.

Send values plainly: a number as `7`, not `"&#55;"`, `"7.0"` or `"0.7e1"`, and an id or a switch as a whole number (`0.9` is refused). A
workflow transition has its own tool; `transition` in an article update is ignored. A number or a name that Joomla would save as
something else than what was sent is refused with 422. Settings that hold keys or passwords are never listed among the
changes of an update (`secrets_not_listed`), so a guess cannot be checked. Text must be valid UTF-8 (400 `invalid_parameter`).

When a request is refused, the code says why:

| Code | Meaning | What to do |
|---|---|---|
| `403 api_off` | The master switch is off, or its time ran out | Turn it on, on the Dashboard |
| `403 emergency_stop` | *Stop now* was pressed, or the file `sitemanager.stop` exists | Clear the stop, then turn the master switch on |
| `403 group_off` | The user's groups are switched off | *Permissions*: choose the group and turn it on |
| `403 group_not_allowed` | None of the user's groups has a permission (or their time limits are over) | *Permissions*: give the group what it needs |
| `403 feature_off` | This permission is Off for the user | Set it to Read, Write or Modify |
| `403 feature_read_only` | The permission is on Read, and the call changes something | Set it to Write |
| `403 feature_no_delete` | The permission is on Write, and the call deletes or trashes | Set it to Modify |
| `403 action_not_allowed` | The permission is on, but this action is not ticked under *Allowed actions* | Tick the action |
| `403 outside_permission` | The item is outside *Limited to* | Add the item to the list |
| `403 item_read_only`, `403 item_no_delete` | The item is reached by a group with a lower position than the call needs | Raise that group's position |
| `202 approval_required`, `423 approval_pending` | The change waits for an administrator | *Approvals*: approve or reject |
| `403 more_permissions`, `403 view_level_group`, `403 admin_login_group`, `403 joomla_rights_group` | The user group would give an account more than the assistant has (permissions, viewing levels, the administrator login, Joomla's own content rights) | Do it in Joomla under *Users* |
| `403 approval_rejected`, `403 approval_revoked` | The request was rejected, or its approval taken back | Ask again |

**Every endpoint, with its parameters and an example curl request, is listed in [docs/REFERENCE.md](docs/REFERENCE.md).**
A few examples:

```bash
TOKEN=your-token
SM=https://example.com/api/index.php/v1/sitemanager

curl "$SM/site" -H "Authorization: Bearer $TOKEN"                                   # describe_site
curl "$SM/siteinfo?section=summary" -H "Authorization: Bearer $TOKEN"               # versions
curl "$SM/files?path=images" -H "Authorization: Bearer $TOKEN"                      # list a folder
curl -X PUT "$SM/file?path=images/hello.txt" -H "Authorization: Bearer $TOKEN" \
     -H "Content-Type: application/json" -d '{"content":"Hello"}'                   # write a file
curl -X PUT "$SM/file?path=images/logo.png" -H "Authorization: Bearer $TOKEN" \
     -H "Content-Type: image/png" --data-binary @logo.png                           # raw upload
curl "$SM/content/articles?search=welcome" -H "Authorization: Bearer $TOKEN"        # articles
curl "$SM/log?limit=10" -H "Authorization: Bearer $TOKEN"                           # activity log
```

## MCP tools

There is one MCP tool per REST endpoint, with the same name and parameters (for example `files_list`,
`files_write`, `pages_update`, `users_list`, `config_update`, `db_query`, `extensions_install`, `console_run`).
Tools carry `readOnlyHint` (reads) and `destructiveHint` (changes and deletes) annotations. The tool list always
matches the user's permissions: a tool is listed only when the permission's position allows it. `describe_site` returns your permissions and what they are limited to, the allowed file areas, the detected templates
and page builders, so the AI knows what it can do before it starts.

```json
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"files_read","arguments":{"path":"templates/cassiopeia/css/user.css"}}}
```

The complete list with examples is in [docs/REFERENCE.md](docs/REFERENCE.md).

## Files and folders

Features 4 (Media and files), 5 (Templates), 20 (PHP files) and 21 (Whole-site file access) work in **allowed areas**,
detected automatically and editable in *Settings › Allowed areas*:

* `images/` (the image folder set in the Media component options) and the Media component's file folder, if different
* every ticked site template: `templates/{template}/` and `media/templates/site/{template}/` (the default template is ticked)
* extra folders in the site root that you add (for example `files/` or `downloads/`)
* with *Whole-site file access* on: the whole Joomla folder

Paths are always relative to the Joomla root, e.g. `templates/cassiopeia/css/user.css`.

**Allowed file types** (editable): css, scss, less, js, json, txt, md, html, svg, jpg, jpeg, png, webp, avif, gif,
ico, mp4, webm, mp3, pdf, woff, woff2, ttf, otf, zip. HTML pages (`.html`, `.htm`) and JavaScript files (`.js`, `.mjs`) are written in template folders only, never in `images/` or extra folders. PHP-type files, which include `.xml` (Joomla's forms and manifests are XML, and a form can name a PHP function to
call), only with the PHP files feature, and only
inside template areas or (with *Whole-site file access*) the rest of the site, never in `images/` or extra folders;
programs never. Copy, move, zip, unzip and Undo follow the same rules as a direct write.
**Size limits**: 10 MB for text and images, 200 MB for videos, PDFs and zips (settings), never above the server's
upload limit.

## Page builders

What a page may hold when it is written through the API, whatever the builder:

* **Script is removed.** For a user whose texts Joomla filters (everyone but Super Users, by default), every text of a
  page goes through the same filter as an article: scripts, frames and event handlers are taken out. Settings that hold
  script (custom JavaScript, `onclick`…) and links that start with `javascript:` are refused with
  `403 script_not_allowed`. A Super User writes script in the page builder itself.
* The **settings of a template style** follow the same rules (custom code in the head, a script field of a template
  framework). Making a style the default, or changing a style of the administrator, is confirmed first.
* **Keys and passwords are hidden** in the settings of a page's elements (a form's mail password, a reCAPTCHA secret).
  Send a hidden value back unchanged and the stored one is kept.
* A page is read and changed only by a user who has its **viewing access level**, and trashing a page needs *Modify*.

Feature 9 works through **adapters**: one class per page builder, all implementing
`Aboarken\Component\Sitemanager\Administrator\Service\PageBuilder\PageBuilderAdapterInterface`:

| Method | Purpose |
|---|---|
| `id()`, `name()`, `version()` | Identification (`id` is used in URLs: `page/{builder}/{id}`) |
| `detect()` | Is the builder installed and enabled? |
| `list($filters, $limit, $offset)`, `get($id)` | Read pages, in the builder's own format |
| `create($data)`, `update($id, $data)`, `delete($id)` | Write pages so they stay editable in the builder |
| `clearCache()` | Clear the builder's generated CSS/cache |
| `storage()` | Table and key of a page (used for automatic backups and Undo) |
| `validate($data, $create)` | Check data before writing |

Two adapters are included:

* **SP Page Builder** (`sppagebuilder`, `Adapter/SpPageBuilderAdapter.php`) reads and writes SP Page Builder's own table
  and JSON format.
* **YOOtheme Pro** (`yootheme`, `Adapter/YoothemeAdapter.php`), found when the `yootheme` site template is enabled.
  A YOOtheme builder page is a Joomla article whose `fulltext` starts with the layout, as JSON in an HTML comment
  (`<!-- {"type":"layout","children":[...]} -->`). The layout is a tree of `{type, props, children}` nodes: layout ›
  section › row › column › elements.
  * Only that comment is read and replaced; the rest of the article is kept. The title, state (`published`), language
    and access can be changed too.
  * Creating a page is refused (make the article with the Content tools and open it once in the builder); deleting one
    moves the article to the trash.
  * After a change, `media/yootheme/cache` and the older `templates/yootheme/cache` are emptied. YOOtheme's plain copy
    of the page for blog lists and search is updated the next time the page is opened in the builder.
  * Not yet verified against a live YOOtheme Pro install: the format comes from published documentation of YOOtheme
    tools. Template-level layouts (the builder's Templates tab) and YOOtheme Builder modules are not covered.

If no supported builder is installed, the feature shows "No supported page builder found" and its tools are not listed.
When more than one is installed, the tools need the `builder` id.

### Adding an adapter (Quix, Gridbox, Page Builder CK, …)

1. Create a class implementing `PageBuilderAdapterInterface`, with a constructor
   `__construct(DatabaseInterface $db, string $root)`. Use `SpPageBuilderAdapter` as the model.
2. `detect()`: check the builder's extension is installed and enabled (`#__extensions`) and its storage exists.
3. Map the builder's storage:
   * **Quix** stores pages in `#__quix` (JSON in `data`), **Gridbox** in `#__gridbox_pages` (HTML + JSON items),
     **Page Builder CK** in `#__pagebuilderck_pages` (HTML in `htmlcode`).
   Return each page as `id`, `title`, `alias`, `published`, `language`, `modified` plus a `content` key with the
   builder's own data, and accept the same shape in `create()`/`update()`.
4. `storage()` returns the table and primary key so Site Manager backs up the row before every change and Undo works.
5. `clearCache()` deletes the builder's generated CSS/cache files (only inside the builder's own cache folders).
6. Register it: add the class to `AdapterRegistry::ADAPTERS`, or from your own system plugin call
   `AdapterRegistry::register(MyAdapter::class)` in `onAfterInitialise`.

Every check (switches, groups, dry run, backups, log, confirmation) is done by Site Manager's gateway, not by the
adapter.

## Emergency stop

To stop one user group only, turn that group off on the *Permissions* screen, or use *Turn everything off* there to
clear its permissions. Two ways to switch everything off immediately:

* the big red **Stop now** button on the Site Manager dashboard;
* a file named **`sitemanager.stop`** in the Joomla root folder (next to `configuration.php`).

The file works even when you cannot log in to the administrator — for example if you lost access or suspect misuse:

1. Connect to your hosting with an FTP/SFTP program (FileZilla, WinSCP, Cyberduck) or the hosting control panel's
   file manager.
2. Open the folder that contains `configuration.php`.
3. Create a new, empty file and name it exactly `sitemanager.stop` (it may contain any text).

From the next request on, every API and MCP call answers `403`, also the rest of a batch that is already running (and the Super Users get an e-mail if e-mail alerts are on). To turn Site Manager
on again, delete the file, log in to the administrator and turn the master switch on again on the dashboard (a stop is
never lifted automatically). The API cannot create or delete this file.

## Uninstall

*System › Manage › Extensions*, select **Site Manager** (type *Package*) and click *Uninstall*. The package removes its
files, its plugins and its database tables. The backups folder is **kept** unless you turned off
*Settings › Backups › Keep backups when uninstalling*; the uninstaller tells you where it is so you can delete it by hand.
With that setting off, this site's backups are deleted, and the folder itself only when nothing else is left in it
(another site next to this one may use it too).

The account made by *Set up the AI assistant account* is **closed**: the user "ai" is blocked, its API token is removed
and its group loses the web services login, so nothing can connect with a token that is still stored in an AI app. The
user and the group themselves are kept; delete them in *Users* when you no longer need them. If you install Site
Manager again, *Complete the setup* unblocks the account and gives it a new token.

## Development

```
src/
  pkg_sitemanager.xml, script.php           package manifest and install script
  packages/com_sitemanager/
    administrator/src/Service/              the shared service layer
      Gateway.php                           every check runs here (REST and MCP)
      Features.php                          the permission definitions (risk, positions)
      Permissions.php                       permissions per user group and their limits
      Actions/                              one action provider per feature (REST endpoint = MCP tool)
      Security/                             path, file-type, SVG, zip, PHP, SQL, protected list, lock-out checks
      Mcp/McpServer.php                     JSON-RPC 2.0 / Streamable HTTP
      PageBuilder/                          adapter interface, registry, SP Page Builder and YOOtheme Pro adapters
    administrator/src/{Controller,Model,View}, tmpl/   admin screens
    api/src/Controller/SitemanagerController.php       REST + MCP controller
  packages/plg_webservices_sitemanager/      routes
  packages/plg_system_sitemanager/           time limit, stop file, maintenance lock
  packages/plg_privacy_sitemanager/          Joomla privacy export and removal
tests/                                       PHPUnit
build/build.sh                               builds dist/pkg_sitemanager.zip
build/catalog.php, build/reference.php       regenerate docs/REFERENCE.md from the code
```

```bash
composer install            # PHP 8.3 or newer; on PHP 8.1 or 8.2 run "composer update" (older test tools)
vendor/bin/phpunit          # unit tests (no Joomla installation needed)
vendor/bin/phpcs            # coding standard: PSR-12 (phpcs.xml.dist); vendor/bin/phpcbf fixes what it can
build/build.sh              # dist/pkg_sitemanager.zip
php build/catalog.php /path/to/joomla > /tmp/catalog.json && php build/reference.php /tmp/catalog.json > docs/REFERENCE.md
```

Follow the Joomla developer manual (manual.joomla.org); 1.1.1 was audited against it. In particular: write double
quotes in language strings as `\"`, use `Text::plural` with `_1` strings for counts and numbered placeholders
(`%1$s`) when a string has more than one, keep text contrast at 4.5:1 or more and say states in words (not only by
colour or an icon), and read request data through Joomla's `Input`.

The admin screens use the styles of Joomla's administrator template (`card-header`, quick icons, search tools,
`uitab`); `media/css/admin.css` only fits them to the page, so look for a Joomla class before adding a rule. Name a
table inside `.table-responsive` with `aria-label`, not with a visually hidden `<caption>`: the caption makes the
table 1 pixel taller than its box, and the browser shows a scrollbar.

CI runs the syntax check and the unit tests on PHP 8.1 to 8.6, fails on anything PHP deprecates at compile time, and
shows deprecations in the test output (on PHP 8.5 and 8.6 the only one comes from `joomla/database`'s SQLite driver, which only the tests use). Code must stay within what PHP 8.1 and
Joomla 4.4 offer: no typed class constants, readonly classes or functions added in PHP 8.2 and later, and no Joomla
classes that exist only in Joomla 5 or 6 without a fallback (see how `CacheActions` and the two plugins do it).

Give `trim()`, `ltrim()` and `rtrim()` their characters explicitly (`" \f\n\r\t\v\0"`): PHP 8.6 added the form feed
to the default, so a call without them reads a value differently on PHP 8.6 than on 8.1 to 8.5. The compatibility
scan (`phpcs --standard=PHPCompatibility --runtime-set testVersion 8.1-8.6 src build`) reports any that are missing.

**Tests on a real site** are in `tests/Integration`. `setup.sh <joomla version> <work folder>` downloads Joomla, installs it
on MySQL or MariaDB with the package from `dist/`, and starts it on PHP's built-in server; `test_api.py` then runs every
permission's tools, and `test_guards.py` the rules that keep an assistant inside its permissions (each check there is a
problem a review once found). CI runs both on Joomla 4.4.13, 5.1.4, 5.4.12 and 6.2.2, each on another PHP version.

```bash
build/build.sh
SM_DB_HOST=127.0.0.1 SM_DB_USER=root SM_DB_PASS=root tests/Integration/setup.sh 6.2.2 /tmp/sm
SM_ENV=/tmp/sm/env python3 tests/Integration/test_api.py
SM_ENV=/tmp/sm/env python3 tests/Integration/test_guards.py
```

**Releasing:** set the new version in `src/pkg_sitemanager.xml`, the four extension manifests,
`McpServer::SERVER_VERSION` and `media/joomla.asset.json`, add `sql/*/updates/<version>.sql` and a `CHANGELOG.md`
section (`build/version.sh` checks all of them), and merge it into `main`. The *Release* workflow then runs the tests,
builds the package, creates the tag `v<version>` and publishes the GitHub release with `pkg_sitemanager-<version>.zip`
and its SHA-256 checksum. Nothing else is needed; a draft release for that version is published too. A version that
already has a published release is left alone, and a version whose tag sits on another commit stops the workflow.

To add an action, add an `ActionDefinition` in the feature's provider (`Service/Actions/*Actions.php`). It becomes a REST
route and an MCP tool automatically, and goes through the gateway like every other action.

## Licence

Copyright (C) 2026 Abo Arken.

Site Manager is free software: you can redistribute it and/or modify it under the terms of the GNU General Public
License as published by the Free Software Foundation, either version 2 of the License, or (at your option) any later
version. It is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied
warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.

GNU General Public License version 2 or later; see [LICENSE](LICENSE). Site Manager does not phone home, does not
track, and contains no encoded code.
