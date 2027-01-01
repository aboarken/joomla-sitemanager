# Changelog

All notable changes to Site Manager are listed here. The format follows [Keep a Changelog](https://keepachangelog.com/)
and the project uses [Semantic Versioning](https://semver.org/).

## [2.0.0] - 2027-01-01

Fixes from an audit of everything added since 1.6.2 (three independent code reviews, every test suite, and each
finding replayed on a live site).

### Security

* **An assistant with *Users* could get past its own limits through another user group.** The check "this group gives
  no more than the assistant has" compared position, items and approval, but not the list of allowed actions or the
  time limit. An assistant whose permission was limited to some actions, or ended after a time, could put an account
  into a group that had the same permission without those limits (`403 more_permissions` now).
* **A list of allowed actions did not count when a tool of another permission asked.** With *PHP files* limited to its
  read actions, a file tool could still write a PHP file, because that tool only asked whether *PHP files* was on
  *Write*. A permission limited to some actions now reaches no further than the highest of them: only read actions
  ticked, and it counts as *Read* for every other tool, for Undo and for console commands.
* **Two sites next to each other share the backup folder, and one deleted the other's backups.** The clean-up of files
  without a record (1.7.0) removed every backup file it did not know, including those of a second Joomla site in the
  same account (a live site and its staging copy). Backup files now carry a mark of the site that made them, each site
  tidies up only its own, and uninstalling deletes this site's backups, not the folder another site still uses.
* **An article behind a viewing access level the account lacks** could still be featured, or moved through its
  workflow, by its id. Linked language versions are checked the same way now.
* **Viewing access levels and accounts.** An assistant no longer puts an account into a user group that sees pages
  behind a level the assistant's own account lacks (`403 view_level_group`), and cannot add its own group to such a
  level.
* **Turning on a user group that holds a permission only a Super User may give** (Critical ones, Users, Global
  configuration, Install, Core update) now needs a Super User, and sends the same alert as the master switch.
* A damaged list of "only for accounts directly in this group" now means every group keeps its permissions to itself,
  not none. A user under such a group no longer passes the first check of an MCP connection.

### Fixed

* **The backup size limit did nothing while a number of days was set**, which is the default. Both limits count now.
* **A backup of a folder that misses a file stops the change** (`backup_failed`): Undo would have deleted what was
  never saved.
* **A permission that turned itself off while the Permissions page was open** was turned on again, without a time
  limit, by saving that page. It stays off.
* **Unused permissions:** a dry run counts as use; a permission is counted from the time its group was turned on or
  it was turned on again after its time limit; a group never turns on because it was given permissions before the
  Permissions page was first opened.
* **Privacy removal** keeps the record of what was approved, rejected or revoked (without the user name and address)
  instead of deleting it; requests that were never decided are deleted.

## [1.9.3] - 2027-01-01

### Changed

* **The help texts on the screens match how permissions work now.** *How permissions work* and *How user groups work
  here* on the *Permissions* screen, and step 2 and the checklist on the *Connect* screen, now mention that a group is
  off until you turn it on, allowed actions, time limits and "Only for accounts directly in this group". Nothing else
  changes.
* Documentation: a table of refusal codes in the README, and the same points in SECURITY.md and the reference.

## [1.9.2] - 2027-01-01

### Fixed

* **"Allowed actions" offered actions the chosen position refuses.** With *Write* chosen, the list still let you tick
  delete actions, and with *Read* the actions that change something; the position refused them anyway, so the ticks
  did nothing. The list now shows only what the chosen position allows, in groups: *Read* lists the read actions,
  *Write* adds the write actions, and *Modify* adds the ones that delete or trash. Lowering the position unticks and
  hides the groups above it, and a saved list never keeps an action its position does not allow.

## [1.9.1] - 2027-01-01

### Added

* **Revoke an approval that was not used yet.** On the *Approvals* screen, an approved request that is still *Waiting
  for the assistant* now has a **Revoke** button. After it, the assistant's confirmation code for that request is
  refused with `403 approval_revoked`, the request shows as *Revoked* with who revoked it and when, and the revoke is
  in the log. A request the assistant already applied cannot be revoked (use *Undo* in the log for that). Revoking
  needs the same right as rejecting.

## [1.9.0] - 2027-01-01

Least privilege: five ways to give a user group less. Nothing changes on a site until you use them.

### Added

* **Allowed actions.** Every permission can be limited to the actions you tick (*Permissions › Allowed actions*), for
  example list and read articles but not create, update or publish them. An action that is not ticked is refused with
  `403 action_not_allowed` and is not offered to the assistant in the MCP tool list. A user in several groups gets an
  action when one of the groups allows it.
* **A time limit for each permission.** A permission can turn itself off after 1 hour, 4 hours, 1 day or 1 week, while
  the rest of the group stays on. A permission whose time is over shows as *Off* with the time it ended, and turning it
  on again is a new decision (with the password where the permission needs one).
* **Only for accounts directly in this group.** A group can keep its permissions to its own members. Without it, the
  groups under it in Joomla get them too, as before.
* **A warning for Public, Guest and Registered.** When one of these groups has a permission and is on, the
  *Permissions* screen says so: nearly every account is in them or under them.
* **Unused permissions are pointed out.** From the activity log, the *Permissions* screen marks a permission that was
  not used for 30 days (*Turn it off*) or was only read (*Lower it to Read*), each with one click. It only ever lowers.
  Use is counted from this update, so the first findings appear after 30 days, and never when the log is kept for less
  than 30 days.

### Changed

* **Everything of a High or Critical permission is never given by accident.** Turning one on starts at *only what I
  tick* with nothing ticked, and choosing everything needs your password. This was already so for Critical permissions
  and four High ones; it now also covers *Maintenance mode* and *Extension updates*.
* **Your password is also needed** to tick more actions, to take away or lengthen a time limit, or to let the groups
  under a group have its permissions again, when the permission is one that needs the password.
* `describe_site` lists only the tools a permission's allowed actions leave, and the time a permission turns itself
  off (`on_until`, UTC).
* A user whose only permissions have ended is refused with `403 group_not_allowed`; `403 group_off` is kept for a group
  that is switched off.

## [1.8.2] - 2027-01-01

### Added

* **Change a group's time limit while it is on.** On the *Permissions* screen a group that is on now has *Change the
  time limit to* with the same choices as the master switch (1 hour, 4 hours, 1 day, 1 week, until you turn it off).
  The new limit counts from now; before, you had to turn the group off and on again.

## [1.8.1] - 2027-01-01

### Changed

* **Every user group is off until an administrator turns it on.** In 1.8.0 a group that was never switched was on. Now
  a group gives its members nothing until you turn it on under *Permissions*, also when it has permissions and the
  master switch is on. Setting permissions does not turn a group on.
  * On update, the groups that have a permission now stay on, once, so a connected assistant keeps working. A group you
    turned off stays off. Turn off the groups you do not want, such as *Super Users*.
  * On a new install nothing is on.

## [1.8.0] - 2027-01-01

### Added

* **A switch for each user group.** On the *Permissions* screen every user group now has its own switch, under the
  master switch: turn a group on for 1 hour, 4 hours, 1 day, 1 week or until you turn it off, and turn it off at any
  time. A group that is off gives its members nothing, whatever its permissions say; the permissions are kept for the
  next time. So you can leave *Super Users* off and turn on only the group an agency or a site owner uses.
  * The master switch still decides whether the API answers at all; the emergency stop still stops everything.
  * A user in several groups gets what the groups that are on give.
  * A request from a user whose groups are all off is refused with `403 group_off`.
  * Nothing changes on update: every group is on until you switch it.

## [1.7.2] - 2026-12-31

### Fixed

* **Template styles that are the default for one language could not be changed.** Such a style has the language's code
  (`en-GB`) as its "home", and since 1.6.0 that stored value was refused as "not a plain value" on every update, also
  when "home" was not sent (`422 invalid`, "Field home"). A language code is accepted there again; "home" itself still
  stays as it is on an update.

## [1.7.1] - 2026-12-30

### Changed

* **Copyright and licence.** The copyright holder is Abo Arken (it read "Site Manager contributors"), in every file
  header, the manifests and the update file. The licence is unchanged: GNU General Public License version 2 or later.
  Each of the four extensions now carries its own `LICENSE.txt`, and the files that had no licence line (the form and
  settings XML, the stylesheet, the SQL install files, the build scripts and the tests) have one.

## [1.7.0] - 2026-12-30

The medium findings of the audit of 1.6.2, except three that would restructure the extension (see below).

### Added

* **Privacy plugin** (`plg_privacy_sitemanager`, switched on by the update). Joomla's privacy tools now cover what Site
  Manager keeps about a person: an export request gets the user's activity log entries and approval requests; a removal
  request takes the user name and IP address out of the log entries and deletes the approval requests.
* *Settings › Backups*: **Keep at most (MB in total)**. The oldest backups go when all backups together are larger. 0,
  the default, means no limit.
* A coding-standard check (PSR-12, `phpcs.xml.dist`) in CI; the code was brought in line with it (whitespace only).

### Fixed

* **Undo is safe against a second Undo at the same moment**, and a restore that fails leaves its backup usable. A folder
  is unpacked beside the old one and put in its place only when it is whole, so a failed restore no longer leaves an
  empty folder.
* **A full-site backup reads all tables as they were at one moment**, in the order of their primary keys: rows written
  meanwhile can no longer be doubled or missed.
* **Housekeeping:** each step (log, backups, approval requests, rate limit) runs on its own, so one that fails does not
  stop the others, and the failure is written in Joomla's log. It also runs on requests to the API, so a site nobody
  signs in to still cleans up. Backup files that no record points to are removed after two days. Approval requests are
  kept as long as the log.
* **Uninstall:** the message names the backup folder, its size and what it holds (full-site backups carry the whole
  database).
* The list of secret values from the settings tables is kept for ten minutes (encrypted with the site's secret) in
  place of six table scans on every request; it is dropped whenever settings are saved, in the administrator or through
  the API.
* The AI assistant's account is kept off Joomla's own API on every Joomla version by one plain rule; a check of a core
  file that never matched is gone.
* A failure to write the activity log is written in Joomla's log.

### Not changed

* Three medium findings are left for a later version, because they restructure working code: Joomla Model classes for
  the admin screens, the API controller's use of Joomla's response layer, and splitting the long SQL and file guard
  functions.

## [1.6.3] - 2026-12-29

The five findings an audit of 1.6.2 marked as immediate.

### Security

* **Viewing access levels count for one item too.** An article, category, module, menu item, contact or tag with a
  viewing access level the account does not have (for example *Super Users*) was left out of the lists, but could be
  read by its id, and changed with *Write*. It is now refused (`403 outside_permission`), and an item is given only a
  level the account has.
* **Users:** an account in a user group that may create, edit, publish or delete content with Joomla's own rights
  (Author, Editor, Publisher, or a group set up like them) works on the site outside Site Manager: without a token, so
  without the master switch, limits, approvals and the log. The assistant only makes or changes such an account when it
  has *Content* on *Write* for everything (*Modify* when the group may delete): `403 joomla_rights_group`.

### Fixed

* **No change without a whole backup.** A backup that could not be written whole (a full disk, a folder that cannot be
  written, rows that hold binary data) now stops the change with `500 backup_failed` before anything is touched. Until
  now the change went on and Undo failed later.
* **A change is in the log before it starts.** The entry is written first, as *Started, not finished*, and completed
  when the change ends; its backups are tied to it from the start. A request that dies half way (time limit, memory)
  is no longer missing from the log, and its backups can be found. If the log cannot be written, nothing is changed
  (`500 log_failed`).
* A full-site backup no longer lowers a memory limit that was higher than 512 MB, and removes its temporary files when
  it fails.

### Tests

* Tests on a real Joomla site are part of the repository (`tests/Integration`) and of CI: every permission's tools, and
  the rules that keep an assistant inside its permissions, on Joomla 4.4.13 (PHP 8.1), 5.1.4 (PHP 8.2), 5.4.12 (PHP 8.3)
  and 6.2.2 (PHP 8.4), on MySQL.

## [1.6.2] - 2026-12-26

### Security

* **Hidden settings cannot be guessed.** A dry run listed a key or password as changed for a wrong guess and as
  unchanged for the right one. Settings that hold keys or passwords are no longer listed among the changes at all; the
  answer carries `secrets_not_listed` instead.
* **Masking:** a copy of `configuration.php` saved as UTF-16 or UTF-32, or with its class renamed, is masked like the
  original. A secret of the site is also recognised URL-encoded, HTML-encoded, as base64 and inside a dump of JSON
  text. Log lines hide any `Authorization` scheme, cookies, `X-…-Token` headers and passwords passed to a function.
* **Template styles:** the settings of a style are filtered like the texts of a page (no script for a user whose texts
  Joomla filters), and settings that hold script are refused. Making a style the default, and changing a style of the
  administrator, is confirmed first.
* **Undo** through the API is refused while someone else has the record open, or changed it after the backup was made:
  their work is no longer overwritten without a word. A Super User can still restore it.
* Extension updates: Site Manager is not updated through its own API, and the update file must come from a public
  server.
* Console: the `user:` commands need the *Users* permission.

### Fixed

* **Dark mode:** the names in the list of user groups, and the outline buttons, can be read again.

### Changed

* Tested on Joomla 4.4.13 and 5.1.4, the oldest releases the package installs on.

## [1.6.1] - 2026-12-26

### Security

* **Approval could be skipped for a PHP file.** A path written as `a.php ` (with a space) or `a.php/.` was not
  recognised as a PHP file when the approval was decided, and was written as `a.php`. The question is now asked about
  the file that is written. The same goes for `.htaccess`, `web.config` and `.user.ini`.
* **Page builders:** the texts of a page are filtered like an article's for a user whose texts Joomla filters (scripts,
  frames and event handlers are removed), settings that hold script and links that run script are refused, and the keys
  and passwords in the settings of a page's elements are hidden (a hidden value sent back keeps the stored one). A page
  is read and changed only with its viewing access level, trashing a page needs *Modify*, and the language and
  category of a page are checked.
* JavaScript files, like HTML pages, are written in template folders only.
* Scheduled tasks: a password or key in the address of a task is hidden, and a refusal does not name a task outside
  the limit. The console's scheduler commands follow the limit of *Scheduled tasks*.
* *Look for updates* needs *Write* on Extension updates: it empties the list of found updates and contacts every
  update server.
* Redirects and menu links hold no line breaks; a cache group cannot be `..`; console options end where they should.
* An approval that has run out of time cannot be approved any more.

### Fixed

* Undo puts back the links between the language versions of an article, category or contact.
* The IP allowlist recognises an IPv4 address that arrives in its IPv6 spelling (`::ffff:203.0.113.5`).
* *Backups*: deleting a backup that is not there is not reported as deleted.
* SP Page Builder: a layout with a broken column list is refused with a clear message.

## [1.6.0] - 2026-12-26

### Security

* **XML files count as PHP files.** Joomla's forms and manifests are XML, and a form can name a PHP function to call:
  writing, reading, copying or unzipping an `.xml` file needs the *PHP files* permission. The names by which Joomla
  finds a form (a module, a template, the view of a menu link) must be plain names, and a field whose form calls a
  function is not set through Site Manager.
* **Database:** names in quotes are checked like any other name and are never a function; names written with character
  codes are refused; an alias of a settings table is always recognised; a list of tables in brackets is not taken for
  a sub-query; a `WITH` cannot be named like a table; custom fields are not written through SQL; an `UPDATE` that may
  trash (for example `state = 0-2`) needs *Modify*.
* Values: a whole number must be written as one (`0.9` for a client or category id is refused), a value with `&` or `<`
  that the filter changes is refused, and a workflow transition is only made with its own tool.
* Install from a web address: every redirect is checked, the connection goes to the checked address, the download is
  limited to 64 MB and must be a zip file, and it is stored under a name chosen by Site Manager. Zip files inside a
  package are checked against the protected list too. More special-purpose addresses are refused.
* A file that is never read (credentials files) is not written either, so a dry run cannot show its lines.
* Options: "saved once" cannot be taken back and an emptied list of console commands or templates stays empty, so a
  user without Super User rights cannot bring the defaults back. Asking for approval less often on *Users and groups*
  or *Global configuration* needs the password.
* A menu link, redirect or web address that starts with `javascript:`, `vbscript:` or `data:` is refused. HTML pages
  are written in template folders only, not in the media folders.
* Refused requests are logged up to the rate limit a minute, so a token cannot fill the log while the API is off.
* Through SQL, the tables that name a PHP file, class or function to load are not written (post-installation
  messages, content types, action log settings). Turning mail off is not possible through *Global configuration*.
* Settings named `sid`, `cert`, `certificate`, `signature`, `otpKey`, `otep` or `extra_query` are masked. SVG styles
  that use CSS escapes are removed.

### Fixed

* Assigning a module to all pages or none (`"assignment": "all"`) was refused since 1.4.2.
* *Approvals*: the description of a request is shown open.
* *Options*: a list saved with nothing ticked is shown empty when the options are opened again.
* *Logs*: the date filter uses the days of your time zone, as the list shows them.
* The rate limiter no longer starts a new count for a request whose clock is behind.
* The update to 1.4.x does not move a group "AI Assistant" whose user `ai` is also in other groups.

### Changed

* Joomla 4.4.13 or newer and 5.1.4 or newer are needed (older 4.4 and 5.0/5.1 releases lack a database method).

## [1.5.1] - 2026-12-26

### Changed

* *Permissions*: the four counts and "A Critical permission is on" are as high as the button *Turn everything off*.

## [1.5.0] - 2026-12-26

### Added

* **Turn everything off:** a button on the *Permissions* page that sets every permission of the chosen user group to Off
  at once, after one question. It says so when users of the group still get permissions from a group above it.

## [1.4.2] - 2026-12-26

### Fixed

* **Texts written by the assistant lost their HTML since 1.4.0.** With the group "AI Assistant" under Public, Joomla
  applied Public's text filter "No HTML". A group with Write that has no text filter of its own now gets Joomla's default
  one during the request: HTML stays, scripts are removed. A filter chosen in Global Configuration is respected, and
  nothing is stored. Texts changed in the meantime can be put back with Undo in *Logs*.

### Security

* Values are checked in the form in which Joomla saves them; other spellings of numbers and names are refused.
* An approval fits one request only, also for unusual text, and the zip file or package it is about must be unchanged.
* The approver sees the code or text that is written, the whole SQL statement and the PHP files in a zip, and is told
  when something is not shown.
* Database: only tables the user may reach can stand where a table is read or changed.
* "Limited to" on Modify holds when another group of the user has Write on everything.
* The OAuth settings of the mail server (Joomla 6.2) cannot be changed through the API, like the other mail settings.
* Emergency stop and the master switch also end the rest of a batch of MCP calls.

## [1.4.1] - 2026-12-26

### Fixed

* **The move of the group "AI Assistant" to Public could cut the assistant off.** When the group had *Web Services Login*,
  *Use the Site Manager API and MCP server* or its place in the token plugin only through Manager, the update to 1.4.0
  took them away. The update now sets on the group itself what it had through Manager, and gives a group that 1.4.0
  already moved back what Manager still allows. A permission that is Denied for the group stays Denied.

## [1.4.0] - 2026-12-26

### Changed

* **The user group "AI Assistant" is now directly under Public, not under Manager.** What the assistant may do comes from
  Site Manager only; nothing is inherited from Joomla's groups. **The update moves an existing group by itself**, once:
  its account, token, settings and Site Manager permissions stay as they are. A group with other members or with groups
  under it is left where it is. The setup button on Connect makes new groups under Public.
* During a request, a user group with a permission on Content, Menus, Modules or Page builders also sees the items with
  the access levels Joomla's Manager group sees (Registered and Special on a standard site), so nobody needs to set
  access levels in Joomla. A level for Super Users only is never added.

## [1.3.2] - 2026-12-25

### Fixed

* The Permissions block on the Dashboard no longer shows a scrollbar beside "Per permission". The hidden table captions
  that caused it are now labels for screen readers, also on Logs, Backups and Users.
* "Last 10 actions" fits its column on tablets without scrolling sideways.

## [1.3.1] - 2026-12-25

### Changed

* **A new installation starts with every permission Off, for Super Users too.** Before, Super Users had *Site information*
  and *Health check* on *Read*. Updating keeps the permissions each group has.

## [1.3.0] - 2026-12-25

### Changed

* **The admin screens use Joomla's own cards and styles.** Card headers, the tiles at the top of the Dashboard (Joomla's
  quick icons), tables, list groups, tabs and buttons are the ones Joomla's own dashboards and lists use, so the screens
  follow the look of the administrator template.
* **Logs, Backups and Users have Joomla's search bar**, Logs and Backups also its Filter Options. Backups can now be
  searched by target and action. On Logs and Backups the permission is shown under the action, so the whole table fits on the screen.
* On the Dashboard, "Per permission" is a table with the risk and the position of each permission.

## [1.2.0] - 2026-12-25

### Added
- **A Users screen** (*Components › Site Manager › Users*): every user with an active Joomla API token, whether the
  token works now and why not, what it reaches in Site Manager, and its last use. *Disable token* switches off the
  token of one user or of all ticked users; only a Super User can do that for a Super User. Each is logged. The screen
  also shows which user groups Joomla accepts tokens from.

### Security
- **The Users permission could be used to take over an Administrator's account.** With Users on Write, an assistant could
  put an Administrator in its own user group, whose "Denied" hid the administrator login, change the password, and take
  the group away again. Super Users were not affected. Site Manager now looks at every group of the account by itself:
  the sign-in details and groups of an account in a group that opens the administrator are not changed through the API.
- A user group that opens the administrator (or holds one that does) is not moved or deleted through the API.
- An Undo through the API follows the same rules for accounts and groups.
- Accounts are not put in, and not changed in, a user group with more Site Manager permissions than the assistant has.
- **Only an API token is accepted.** With Joomla's Basic authentication plugin for web services enabled (off by default),
  a username and password also worked. They are refused now, and the assistant cannot enable a sign-in plugin.
- Giving a template style to menu items, or taking it away, needs *Menus* on Write for the menus of those items.
- Language associations of articles, categories, contacts and menu items reach only records inside "Limited to".
- The list of YOOtheme pages follows the categories chosen for *Content*. A page someone has open in SP Page Builder is
  not changed or deleted.
- A menu item's parent must be in the same menu.

### Fixed
- **"Who has access" listed users Joomla refuses.** After a group (for example Super Users) was removed from the plugin
  *User - Joomla API Token*, its users stayed on the Dashboard's list and in its count, and the warning about a Super
  User's token stayed too. The list now holds only users who can connect; the others are folded below with the reason.
- **Disabling the plugin "User - Joomla API Token" was shown as stopping all tokens.** It does not: Joomla then falls
  back to its default and keeps accepting the tokens of Super Users. The Dashboard and the checks now say so.
- An account that is not activated or must reset its password is no longer shown as able to connect.

## [1.1.4] - 2026-12-23

### Changed
- **PHP 8.6 is supported and tested.** The syntax check and the unit tests run on PHP 8.6 too (8.6.1), and a
  compatibility scan for PHP 8.1 to 8.6 is clean.
- **Trimming behaves the same on every PHP version.** PHP 8.6 makes `trim()` also strip the form-feed character
  by default. Every `trim()`, `ltrim()` and `rtrim()` call now names its characters (the PHP 8.6 set), so a value
  is read the same way on PHP 8.1 and on 8.6.
- CI: the syntax check also fails on anything a PHP version deprecates at compile time.

## [1.1.3] - 2026-12-23

The remaining findings of the 1.1.2 audit, and one bug found while testing them.

### Security
- **The API is closed while the plugin "System - Site Manager" is disabled.** The plugin guards the security
  options, refuses Joomla's own config route for Site Manager and, on Joomla 4, keeps the assistant's token off
  Joomla's own web services. With it disabled, requests are now answered with `503 plugin_off`, and the Dashboard
  says so.
- **A database UPDATE that sets `state` or `published` to -2 needs Modify,** like every other way to trash.
- **Deleting a menu needs Modify on Modules for the menu modules it removes** (Joomla deletes the modules that show
  the menu), for each module's position when Modules is limited.
- **Deleting, a workflow transition and assigning a module respect a check-out by someone else,** as updating
  already did (`409 checked_out`).

### Fixed
- **`menus_delete` failed with a server error** ("column published does not exist"): a menu has no state column.
  Deleting a menu works again, with its items and menu modules backed up for Undo.

## [1.1.2] - 2026-12-23

Fixes from a fresh audit and a live test on Joomla 4.4, 5.4 and 6.2 sites.

### Security
- **Uninstalling closes the AI assistant's account.** The user "ai" and its group used to stay as they were, with a
  working API token. On Joomla 4, where Joomla's own web services have no per-component permission, that token
  could then read the user list and the site configuration through Joomla's API (seen on a Joomla 4.4 test site).
  The uninstaller now blocks the user, removes its token and takes the web services login from its group. The user
  and the group are kept; a later installation takes them over, and *Complete the setup* unblocks the account
  with a new token.
- **Write could move things to the trash with an unusual spelling of the state.** Trashing needs Modify, but an
  update with the state `"-2.0"`, `"-02"` or `"-2e0"` passed as an ordinary change and Joomla read it as -2
  (seen on the test site). Every spelling that can end as -2 now needs Modify.
- **A workflow transition that trashes needs Modify.** `content_articles_transition` with a transition whose
  publishing state is "trashed" worked on Write.
- **An Undo that deletes needs Modify.** Undoing a change that created a file, a folder or database rows removes
  them, whatever is at that place by now: with Write, a file could be removed by writing a new file, moving another
  one over it and undoing the write. Such an Undo now needs Modify through the API; an Undo that puts an earlier
  version back still needs Write, and the Logs screen is unchanged.
- **The Super User check on the security options could be passed by leaving options out.** A save by a user with
  *Configure Options* that did not send an option at all made Joomla drop it, so it fell back to its default: an
  emptied IP allowlist, the default file types. The stored value is now kept. Email alerts and the number of days
  the log and the backups are kept are security options too now.

### Fixed
- The setup checklist on the Connect screen showed a blocked "ai" account as ready. A blocked account now shows as
  not ready, and *Complete the setup* unblocks it and gives it a new token.

## [1.1.1] - 2026-12-16

Fixes from an audit against the Joomla developer manual (manual.joomla.org): security, extension structure, and the
accessibility and interface-text guidelines.

### Security
- **Approval requests no longer store the request's parameters.** Passwords sent to `users_create` or
  `users_update`, and other values, were kept in the approvals table until the request was purged. Only who asked
  and from where are kept; a request is matched by the hash of its parameters, and the administrator sees the
  masked summary as before.
- **Site Manager's security options need a Super User.** Joomla lets anyone with *Configure Options* save a
  component's options. For the options that loosen Site Manager's protection (allowed folders and file types,
  console commands, the PHP program, the IP allowlist, HTTP, the confirmation mode and the limits) the system
  plugin now refuses the save unless a Super User makes it.
- **Who has access and Check a user** show user accounts only to administrators who may manage users (*Users*) or
  configure Site Manager.

### Fixed
- **A broken error message:** "The menu … does not exist" showed `_QQ_` around the menu name on every Joomla
  version. All double quotes in the language files are now written as the manual asks (`\"`).
- **Text contrast:** the "Read" badges, the orange "Write" buttons and text, and the Restore buttons now reach the
  4.5:1 contrast WCAG AA asks for.
- **Screen readers:** the Connect checklist says "Done" or "Missing", the user groups list says what the number on
  each group means, Critical permissions in *Check a user* are named, the risk headings read "Low risk" and so on,
  the password box is announced when it appears, and *Copied* is announced after a Copy button.
- **Plurals:** "Restored (one backup)" and the Super User token warning use Joomla's plural strings.
- **Logs and Backups** show the permission's name, not its internal key.

### Changed
- Language files are also installed in the extensions' own folders, as the manual recommends, so they stay when an
  administrator removes a site language.
- The admin script declares its dependency on Joomla's `core` script.
- The package install script parses on old PHP versions, so it shows "Site Manager needs PHP 8.1 or newer" instead of
  failing.

## [1.1.0] - 2026-12-15

### Added
- **Joomla 4.4 and Joomla 5 are supported**, besides Joomla 6. Tested on Joomla 4.4.14, 5.4.12 and 6.2.2 (MariaDB,
  PHP 8.3): every permission's tools through the API, the admin screens and the one-click account setup.
- **PHP 8.1 and 8.2 are supported** (before: 8.3 or newer). The code is checked and unit-tested on PHP 8.1, 8.2, 8.3
  and 8.4 for every change.
- **Joomla 4 and older Joomla 5 releases: the assistant's token opens Site Manager only.** Those versions have no
  per-component permission for their web services, so a token would have opened Joomla's own API (users,
  configuration, articles…) as far as the account's Joomla rights go. Site Manager's system plugin now refuses the
  token of the account the setup button made everywhere but on Site Manager's own API, as Joomla 6.2.1 and recent
  Joomla 5 releases do by themselves.
- **"Use the Site Manager API and MCP server" is checked by Site Manager itself** (`403 api_not_allowed`), so it also
  counts on Joomla versions that do not check it.

### Fixed
- **Menu items: a duplicate alias** answered a server error (Joomla builds an administrator link into its message,
  which its API application cannot do). It now answers `422 save_failed` with a clear message, on every Joomla version.

### Changed
- For Joomla 4: menus are saved through the menu model's own form (it is not an administrator model there), the
  toolbar of the Logs and Approvals screens uses Joomla 4's shared toolbar, the plugins are constructed the Joomla 4
  way, and the two event classes Joomla 4 lacks are no longer needed.
- The update file offers new versions to Joomla 4.4, 5 and 6 sites.

## [1.0.2] - 2026-12-15

### Changed
- **Dashboard, Who has access:** each user's *Permissions* column shows how many permissions that user has on *Off*,
  *Read*, *Write* and *Modify*, in place of "N can change" and "N read only". A user with a Critical permission on
  keeps a red note under the counts.
- **Dashboard:** the counts above *Per permission* (added in 1.0.1) are removed.

## [1.0.1] - 2026-12-15

### Changed
- **Counts of Off, Read, Write and Modify:** the text is centred in each badge, and the badges have the same width.
- **Dashboard:** the Permissions block shows the same four counts above *Per permission*. There they count each
  permission's highest position across all user groups.

## [1.0.0] - 2026-12-15

### Added
- **Permissions screen: counts per position.** Above a group's permissions, four badges show how many are *Off*,
  *Read*, *Write* and *Modify*. They follow your changes before you save.

## [0.9.2] - 2026-12-15

### Changed
- **The change of 0.9.1 is reversed.** The Connect screen and the Dashboard again show the API addresses without
  `index.php` (`…/api/v1/sitemanager/mcp`) when **Use URL Rewriting** is on and the site's `.htaccess` rewrites
  `/api/`, and with `index.php` otherwise. The Connect screen again names the form with `index.php` as the one that
  works on every server.

## [0.9.1] - 2026-12-15

### Changed
- **The API addresses are always shown with `index.php`** (`…/api/index.php/v1/sitemanager/mcp`) on the Connect
  screen and the Dashboard, also when URL rewriting is on. The rule that left it out when URL rewriting and the .htaccess allowed it is removed. The long form works on every server, and a firewall in front
  of the site is less likely to redirect it. The shorter form without `index.php` keeps working where it worked
  before; connections already set up with it need no change.

## [0.9.0] - 2026-12-15

### Changed
- **Four positions per permission: Off, Read, Write and Modify.**
  - *Read* (was *Read only*): list and read.
  - *Write*: Read, plus add and change. It covers creating, editing, publishing and unpublishing, archiving,
    enabling and disabling, installing and updating, overwriting a file, clearing the cache and Undo. Nothing can be
    deleted or trashed.
  - *Modify*: Write, plus delete. It covers every delete tool, moving something to the trash (a state change, or an
    update that sets the state to trashed), and SQL `DELETE` in the database tool.
- **Deleting needs Modify on everything it touches.** While a call that deletes runs, the checks it makes on a
  limited category, folder, template, table or other permission ask for Modify too. A user on *Write* is refused with
  `403 feature_no_delete`, or `item_no_delete` for a limited item, also on a dry run. Delete tools are listed in MCP only
  with *Modify*.
- **Modify only where something can be deleted.** Cache, Extension settings, Scheduled tasks, Global Configuration, Maintenance mode,
  Extension updates, Joomla update and Console have no delete or trash tool, so *Write* stays their highest position.
- **Joomla's own delete right** is given during a request only with *Modify*; create and edit come with *Write*.
- **The assistant sees where it may delete:** *describe_site* lists the items reachable with Modify (`limited_to.modify`).
- **Permissions screen:** four choices per permission, *Modify* shown in red. The user check adds "Can delete and
  trash". Raising Write to Modify on a permission that needs a password asks for the password.

### Upgrade
- **Nobody loses a right.** Every permission saved as *Read and write* (which also deleted) becomes *Modify* once, the
  first time 0.9.0 reads the permissions. A *Write* chosen afterwards stays *Write*. The old name `read_write` is still
  read as Modify.

## [0.8.1] - 2026-12-14

### Security
Fixes from the second independent review (settings, database, files, page builders).
- **Extension settings cannot open the site to new accounts.** With *Extension settings* on Read and write, these
  are no longer changed through the API: who may register and which group new users join (Users component), where
  Joomla updates come from (Joomla Update), upload paths and file-type rules (Media), and the settings of sign-in
  plugins. Before, "new users join Administrator, no activation" could be set, letting any visitor register an
  account that opens the administrator.
- **Global configuration cannot send stored passwords elsewhere.** The mail server (mailer, SMTP host, port, security,
  user), the session handler and the session, Redis and Memcached hosts are read-only through the API: another host
  would have received the stored SMTP password with the next e-mail. *Force HTTPS* is not lowered.
- **Database: every table a query names is checked.** `FROM (table)`, `STRAIGHT_JOIN`, `DESCRIBE table`,
  `EXPLAIN table` and `SHOW … IN` could name a table that is not ticked, or another application's table in the same
  database. They are refused now.
- **PHP files through folders need confirmation.** For a user with *PHP files* on Read and write, unzipping and
  copying or moving a folder is confirmed like writing a PHP file, since a zip or a folder can carry one.
- **Whole-site file access limited to folders:** PHP files can be written only inside the chosen folders (and the
  template folders), not in other areas.
- **YOOtheme pages follow the Content limits.** When Content is limited to chosen categories, a YOOtheme page can be
  read, changed or deleted only if its article is in one of them, and not while someone has it open in the editor.
- **Addresses:** an internal address written as IPv4 inside IPv6 (`::ffff:7f00:1`, `64:ff9b::…`) is no longer taken
  for a public one when installing from a URL.

## [0.8.0] - 2026-12-14

### Security
Fixes from an independent review of the request path, approvals and account handling.
- **User groups cannot be moved to where they gain the administrator login.** With Users on Read and write, a group
  can no longer be created under, or moved under, a group that can sign in to the Joomla administrator (everyone
  already in it would have inherited that). The groups the assistant's own account is in, or under, cannot be moved.
- **Undo through the API no longer skips the account guards.** Taking the administrator group away from an account,
  changing its email address or password, and then undoing the first step is refused. An Undo an administrator
  starts on the Logs screen works as before.
- **Undo through the API is for your own changes.** Other users' changes are undone on the Logs screen or by a
  Super User.
- **"Every change" approval covers Undo:** undoing a change of a permission set to *Every change* needs approval too.
- **Password for more permissions:** turning on, raising or widening *Users and groups*, *Global configuration*,
  *Install and uninstall* and the *Joomla core update* needs a Super User's password, like the Critical permissions.
- **An account's API token cannot be set through the users tools.**
- **HTTPS check:** port 443 alone no longer counts as HTTPS (on some Apache setups it follows the Host header).
  Sites behind a proxy that ends HTTPS need Joomla's *Behind Load Balancer* option on, as before.

### Added
- **Database permission: "Tick tables starting with…"** ticks every table whose name starts with the chosen word,
  for example all tables of one extension. Nothing changes until you save.

## [0.7.3] - 2026-12-13

### Changed
- **Connect › AI assistant account:** the account gets the email address `ai@` + the site's domain (`ai-1@`… if that
  is taken) instead of `ai-assistant@`. Accounts set up earlier keep their address.
- **Connect, step 1:** the two Joomla plugins an API token needs, *API Authentication - Web Services Joomla Token* and
  *User - Joomla API Token*, are shown again on the page with their state (enabled or disabled) and a link to open
  each, instead of only inside *Set it up by hand*.

## [0.7.2] - 2026-12-12

### Changed
- **Permissions page, user groups:** the column is 320 px wide on wide screens; the group list is white instead of
  grey, and the chosen group is light blue with a dark edge instead of black.

## [0.7.1] - 2026-12-12

### Changed
- **Permissions page:** the column with the user groups and *Check what a user can reach* is 300 px wide on wide
  screens, so its titles fit on one line.
- **Permissions page:** the save bar at the bottom ("You have changes that are not saved yet") is removed; the
  *Save* button in the toolbar saves the group's permissions.

## [0.7.0] - 2026-12-12

### Changed
- **Permissions page:** the column with the user groups and *Check what a user can reach* is narrower on wide
  screens (about 250 px instead of about 290 px), leaving more room for the permissions.

## [0.6.1] - 2026-12-12

### Changed
- **Redesigned Permissions page.**
  - Permissions are grouped by risk (Low, Medium, High, Critical), each section with a short explanation.
  - One row per permission: name and description, the Off / Read only / Read and write buttons, and *Limited to*
    and *Approval* beside them. A permission that is Off shows *No access* instead of its settings.
  - A summary at the top shows how many permissions the group has on and whether a Critical one is on.
  - *Show only permissions that are on* hides the others.
  - A save bar stays at the bottom of the window, says when there are unsaved changes and names the group it saves.

## [0.6.0] - 2026-12-12

### Added
- **Choose which changes need approval, per user group and permission.** On the Permissions screen, each permission
  on *Read and write* has an **Approval** choice:
  - **Risky changes only** (default): Site Manager's built-in rules, as before, for example deleting a user or a
    folder;
  - **Every change**: every change of that permission waits for approval (or a confirmation code, as set in Options);
  - **No approval**: changes go through straight away. Choosing it needs your password, like turning on a Critical
    permission.

  PHP files, Whole-site file access, Database, Console commands, Install and uninstall, and the Joomla core update
  always need approval, and so do file changes that touch PHP files, `.htaccess`, `web.config` or paths outside the
  usual folders: *No approval* is not offered there and is refused if stored by other means. A user in several groups
  gets the strictest choice of the groups that give the permission. *Check a user* shows the approval that applies.

## [0.5.1] - 2026-12-12

### Security
Fixes from an independent security review of 0.5.0.
- **The setup button no longer takes over a group or user it did not make.** Site Manager now remembers the group
  and user it set up. An "AI Assistant" group that it did not set up, or that has other members or groups under it,
  is refused and left as it is. A user "ai" it did not set up (including one made by 0.5.0) gets a new random
  password and a new token when the setup runs, so a password or token someone else knew stops working.
- **The assistant's account signs in with its token only.** The setup denies the "AI Assistant" group Joomla's
  administrator and site login (Manager allows the administrator login). The Connect checklist shows it.
- **The assistant cannot make itself another way in.** With Users on Read and write it may no longer:
  - put anyone into a user group that can sign in to the Joomla administrator;
  - change the email address, username or password of an account that can sign in to the administrator, or of
    its own account (a new address followed by "Forgot password" would hand it that account).
  Names, blocking and other fields stay as they were.
- **The extra Joomla rights of 0.5.0 last only while Site Manager handles the request.** They are taken away again
  straight after, also for Joomla's session user, and a scheduled task run through Site Manager runs without them.

### Upgrading
- Accounts set up with 0.5.0: open **Site Manager › Connect** and click **Complete the setup**. The user "ai" gets a
  new token: put it into your AI app.

## [0.5.0] - 2026-12-12

### Changed
- **Site Manager's permissions are enough: Joomla's permission screens are never needed.** Joomla checks create,
  edit, publish and delete on every change. Before, a permission set to Read and write in Site Manager was still
  refused ("Your Joomla permissions do not allow this") when the account's group lacked the same right in Joomla.
  Now, while Site Manager handles a request of the assistant, a group with **Read and write** on a Site Manager
  permission has these Joomla rights on the components of that permission:
  - Content: articles, categories, contacts, tags, custom fields and workflow transitions;
  - Menus, Modules, Users, Templates, Redirects, Language overrides, Scheduled tasks (including *Run*).

  Nothing is written to Joomla's permissions, so people in the same group get no extra rights on the site, and the
  assistant gets them only through Site Manager (master switch, *Limited to*, confirmations, backups and log). Super
  User rights, the administrator login, Joomla's own API (*Access Web Services*), component options and access to
  the admin screens are never given this way. Read only gives no Joomla right: Site Manager refuses changes anyway.
- **Complete the setup:** when something is missing on an AI assistant account set up earlier, the button on the
  Connect screen reads *Complete the setup*, adds what is missing and keeps the token the assistant has.

## [0.4.1] - 2026-12-12

### Changed
- **Master switch ON is green**, not orange: the ON badge, the word ON in the figure at the top of the Dashboard and the border of the master switch card. The reminder to turn it off when the assistant
  has finished stays yellow.
- **The sentence at the top of each screen fits on one line** on screens 1280 px wide and wider: the sentences are
  shorter and use the full width.

## [0.4.0] - 2026-12-12

### Changed
- **One design on every admin screen**, the same as the Connect screen:
  - a sentence at the top that says what the screen is for;
  - every part in a card with an icon and a title, and its buttons or count on the right;
  - longer explanations folded away ("How permissions work", "What is logged", "How backups work", "What the
    columns mean"), open on demand;
  - friendly empty states instead of plain text;
  - addresses with a Copy button (Dashboard, Connect).
- **Dashboard:** four figures at the top (master switch, who has access, pending approvals, last action), each
  linking to its place; connection details with Copy buttons.
- **Permissions:** the permissions table is in a card; on screens narrower than 1200 px the user groups and *Check a
  user* sit above it instead of in a squeezed column.
- **Logs and Backups:** filters and the list each in their own card, with the number of entries; the backup folder
  in its own card.
- **Approvals:** *Waiting for your decision* and *Earlier requests* as cards.

### Fixed
- Wide tables (Logs, Backups, Approvals, Permissions) made the whole admin page scroll sideways; they now scroll
  inside their card. The page number list wraps on narrow screens.
- The Logs filters *Result* and *User* were too narrow to read on wide screens.
- Error messages in the Logs showed `&quot;` instead of quotes.
- The copy buttons share one script for every screen.

## [0.3.14] - 2026-12-12

### Added
- **One-click setup of the AI assistant account** on the Connect screen (Super Users, with their password). It
  creates the group *AI Assistant* under Manager and the user *ai* in that group only, allows the group *Web
  Services Login*, adds it to the *User - Joomla API Token* plugin (and turns both token plugins on), allows *Use
  the Site Manager API and MCP server* on Site Manager only, and makes a new API token, shown once. Only what is
  missing is created; nothing else on the site changes; no email is sent (the account is created without the user
  plugins, so Joomla does not mail it a password). A user called *ai* that is in other groups is left alone, and
  the setup stops before changing anything. The same button later replaces the token. Site Manager's permissions
  for the group start Off.

### Changed
- **Connect screen redesigned:** the connection details (MCP address, REST address, header) at the top with Copy
  buttons; a *Ready to connect?* checklist (account, permissions, master switch, HTTPS); then four numbered steps:
  the account, permissions and master switch, the AI app (one tab per app, every command with a Copy button) and
  the check. Right after a token is made it is filled into every command and setting on the page. The long
  explanations and the manual steps fold away.

### Fixed
- **Editing an article failed for an account that may edit but not publish** ("Invalid field: Start Publishing").
  Joomla locks the publishing fields (state, start and finish publishing, featured, ordering) for a user without its
  *Edit State* permission, and Site Manager sent their stored values back with every change. They are now left out,
  and Joomla keeps them as they are.
- **Changing a locked field** (unpublishing without *Edit State*) answered "ok" while Joomla dropped the change. It is
  now refused with the reason.

## [0.3.13] - 2026-12-12

### Changed
- **Permissions screen:** *Check what a user can reach* is now in the left column, under *User groups*, instead of
  below the permissions table. Its result is a list (permission, position, given by, can read, can change) that fits
  the narrow column; critical permissions are marked in red.

## [0.3.12] - 2026-12-12

Fixes from a second independent review, of 0.3.11. It confirmed the fixes of the first review, except two (the
database rule on PostgreSQL, and zips made of a folder), and found the gaps below.

### Security
- **Zipping a folder handed out archives inside it.** A zip with `configuration.php` in it is refused when read, but
  zipping the folder it lies in returned it as it was. Archives inside a folder are now opened and checked the same
  way; what cannot be opened or checked is left out. Large files that are not media are left out too.
- **PostgreSQL could rename the settings column:** `FROM #__modules AS x(c1, c2, …)` gave `params` another name, and
  `m.row_to_json` read a whole row as if it were a column. Both are refused, and `alias.name` on modules, menu items
  and template styles must be a real column of that table.
- **A configuration value ending in a backslash** (`'C:\site\tmp\'`) made the mask skip the setting after it, and
  left both out of the filter for known values. Values are now matched with their escapes.
- **Download keys of paid extensions** were readable in the `updates` table (`extra_query`). The table is no longer
  read through the database permission, and the keys are in the filter for known values.
- **Objects in a response** (the layout of a YOOtheme page) were skipped by the filter for known values and by the
  mask by name. They are walked now.
- **Masks that give up do not hand the content back.** A file built to exhaust a pattern came back unmasked. The
  configuration mask falls back to line by line, and a file or line that cannot be checked is not shown.
- **A save no longer confirms a guess of a hidden value.** For a file with hidden values the answer has no
  "unchanged", no diff and no previous size, the size is the size that was sent, and only the hash of what a read
  shows is accepted as `expected_sha256`.
- **YAML and JSON:** lines with Windows line endings or a trailing comment are masked; a value with an escaped quote
  no longer leaks its end.
- **One table cannot crowd out the others:** at most 500 values per table go into the filter for known values,
  longest first.

### Fixed
- The database rule refused harmless statements: `c.*` and `c.params` of another table joined to modules, menu items
  or template styles are allowed again.
- A YAML file of long dash lines, and a log line of many kilobytes, took seconds to check.

## [0.3.11] - 2026-12-12

Fixes from an independent review of 0.3.10. Each was reproduced, fixed, and tested.

### Security
- **The filter for known secret values could be switched off.** It was one large pattern, and with a few hundred
  secrets the pattern was too large to run: the text then went out as it was. A group with *Database* on Read and
  write could cause that on purpose. It is now a plain search and replace with no size limit that cannot fail open.
  A secret that is not valid UTF-8 no longer breaks every response.
- **Database, whole settings in one query:** `CONCAT(' ', params)`, two `SUBSTRING` halves, `REPLACE` and similar
  returned the settings of modules, menu items and template styles past the masks. The `params` column of those
  three tables is no longer reached through the database permission: a query must name plain columns, and
  `params`, `*` and the row as a whole are refused. The Modules, Menus and Templates tools show the settings.
- **Database, reading through a write:** `UPDATE … SET x = (SELECT … FROM #__scheduler_tasks)` copied a never-read
  table into a readable column. Writes are now checked against the never-read tables too.
- **Copy and move:** a credentials file could be copied to another name and read, a JSON file with keys saved as
  `.txt`, a log file taken out of the log folder. A copy or move is refused when the file would show more in its
  new place.
- **The code mask could be switched off from inside the file:** by the text `class JConfig` in a JSON file, or by
  padding the file past two megabytes. It now always runs. Old-style configuration files (`var $password`, typed
  properties) are masked.
- **Zips:** text files over 5 MB were added to a zip unchecked. A zip with another archive inside, a renamed
  configuration (`conf.bak`) or a large entry was handed out. Entries are now checked by content, and what cannot be
  checked is refused.
- **Private keys** in PEM form are hidden in any text. Unquoted YAML (`api_key: abc`) is masked.
- **Credential files:** more names (`.git-credentials`, `prod.env`, `.pypirc`, `firebase-adminsdk-*.json`,
  `config.inc.php`) and their backups (`auth.json.bak`, `wp-config.php.old`).
- **Saving a masked file** no longer answers with the hash or "unchanged" of the real content, which could
  confirm a guess of a hidden value. Error details are filtered like error messages.

### Fixed
- **`expected_sha256`** never matched for a file read with hidden values, so every such save answered "changed".
  The hash of what was shown is accepted now.
- **False positives:** `"license": "GPL-2.0-or-later"` (in every `composer.json`) and a bare `key` were treated as
  secrets in code files, which hid those files in search and left them out of zips.
- Dates, colours, version numbers and dotted names under a secret-looking setting are no longer replaced in every
  response.
- A hidden value is not put back when lines with the same name were added or removed: it could have landed in the
  wrong place. The save is refused instead.

### Changed
- `SELECT *` on modules, menu items and template styles now answers `column_protected`: name the columns.

### Not covered (SECURITY.md, "What masking cannot promise")
- *PHP files* on Read and write is the power to run code on the server, and code can read anything.
- Secrets in forms the masks do not recognise, and secrets in an extension's own tables.

## [0.3.10] - 2026-12-12

Passwords, keys and tokens are kept out of every response. Found and checked with marked secrets planted in every
place a Joomla 6.2 test site keeps one (configuration, extension and module settings, mail templates, tasks, users,
sessions, log files, PHP and JSON files), then read back through every tool as a user with every permission.

### Security
- **Global configuration:** every setting whose name says it is a secret is hidden, not only Joomla's own list.
  Before, `smtp_oauth2_client_secret`, `smtp_oauth2_refresh_token` and settings added by others (a `..._key`, a
  `...password`) were shown when `configuration.php` was read as a file, and some in *Site information* and
  `config_get`.
- **Copies of the configuration:** a file with a Joomla configuration in it is masked whatever it is called. Before,
  `configuration.php.bak` or a copy saved as `.txt` showed the database password.
- **Search:** `files_search` showed the matching lines of `configuration.php`, including the database password and
  the site secret. Search results now go through the same masks as reading the file.
- **Secrets by value:** the site's secrets are replaced by `[secret]` in every response and error message, also in
  another letter case, backwards or as hexadecimal.
- **Settings:** more names count as secrets (`pwd`, `passcode`, `salt`, `bearer`, `dsn`, `connection_string`,
  `webhook…`, `authKey`, `pin`, `..._iv`). Before, those were shown in extension, module, menu item, template style
  and task settings.
- **Database:** settings were masked only in a column called `params`; `SELECT params AS p` showed them. JSON is now
  masked in every column. Mail templates (their own SMTP password) and scheduled tasks (request keys) are no longer
  read through the database permission. `HEX`, `ENCODE`, `TO_BASE64` and similar functions are refused.
- **Log files:** the Joomla logs in *Health check*, and log files read as files, lose `password=…`, `token: …`,
  Bearer and Basic headers, passwords in addresses and the arguments of stack traces. Log files are left out of zips.
- **PHP, JSON and YAML files:** passwords and keys written into them are shown as `[secret]`. Saving the file puts
  the real values back; a write that would destroy a hidden value is refused (`secrets_hidden`).
- **Credential files** (`auth.json`, `.env`, `secrets.json`, service-account files, `wp-config.php`) are never read.
- **Zips:** files that are masked when read alone are left out of zips made by Site Manager, and a zip that holds a
  configuration, a credentials file or a database dump is not handed out.

### Not covered
- A secret Site Manager does not know (in an extension's own table, or in a file in a form the masks do not
  recognise) is read like other content by a group with *Database*, *PHP files* or *Whole-site file access*.
- With *Database*, a secret in a readable table can still be worked out a few characters at a time.
- SECURITY.md has a new section, "What masking cannot promise".

## [0.3.9] - 2026-12-12

### Added
- **Warning about Super User tokens.** Site Manager uses Joomla's own API tokens, and such a token also opens
  Joomla's own Web Services API, which the master switch does not close.
  - **Dashboard:** a warning names every Super User (not blocked) who has an active API token, with a link to the
    setup below. The master switch block now says that it closes Site Manager only.
  - **Connect screen:** a new first block explains why the AI assistant should have its own account and how to set
    it up: a group `AI Assistant` under Manager, a user `ai` in that group only, *Web Services Login* for the group,
    the group added to the token plugin's allowed groups, and *Use the Site Manager API and MCP server* on Site
    Manager only. On a Joomla 6.2 test site this account could use Site Manager while Joomla's own API refused its
    token.
  - **README:** the same explanation and steps.
- **Check a user** and the Dashboard's *Who has access* list now also check Joomla's *Web Services Login* permission.
  Without it Joomla answers "Forbidden", and a user was shown as ready although they could not connect.

## [0.3.8] - 2026-12-10

### Fixed
- **Dashboard › Last 10 actions** did not fit its new, narrower place: the *Result* column was cut off and the
  *Full log* button pushed into the table. The button is now called *Full logs*, like the *Logs* screen it opens. The user is now shown under the date, long action names wrap at their
  underscores, and the title and the button sit side by side without overlapping. The *Permissions* block's *Change*
  button is placed the same way.

## [0.3.7] - 2026-12-10

### Added
- **Update address:** the package now has a Joomla update server, so new versions appear in **System › Update ›
  Extensions** and can be installed from there. Every GitHub release publishes `update.xml` (version, download
  address, SHA-256 and SHA-512 checksums), and sites read it from
  `https://github.com/aboarken/joomla-sitemanager/releases/latest/download/update.xml`. Sites on an older version need
  this version installed by hand once.

### Changed
- **Dashboard layout:** *Pending approvals* is now under *Permissions* (left column), and *Last 10 actions* is under
  *Detected on this site* (right column).

## [0.3.6] - 2026-12-10

### Added
- **YOOtheme Pro pages:** the Pages tools now work with YOOtheme Pro builder pages (builder id `yootheme`), as well as
  SP Page Builder. YOOtheme is found when its `yootheme` site template is installed and enabled. A YOOtheme page is a
  Joomla article whose text starts with the builder layout, stored as JSON in an HTML comment at the start of the
  article's `fulltext`.
  - **List and read:** builder pages are listed with their state, language and access. Reading one returns the layout
    tree (layout › section › row › column › elements, each `{type, props, children}`) and a count of sections, rows,
    columns and elements by type.
  - **Change:** the layout, title, state (`published`: 1, 0, 2 archived, -2 trashed), language and access can be
    changed, with the same dry run, backup, Undo and approvals as other changes. Only the layout comment is replaced
    (empty `props` are written as `{}`, as YOOtheme expects);
    the rest of the article is kept as it is. YOOtheme's cache folders (`media/yootheme/cache` and the older
    `templates/yootheme/cache`) are emptied afterwards.
  - **Checks before saving:** the layout must be one `layout` node whose children are nodes with a `type`, `props` an
    object and `children` a list, at most 32 levels deep. `<`, `>` and `&` in the layout are written as JSON `\u`
    escapes, so no text can end the comment early.
  - **Create and delete:** new pages are refused, because they are articles: create the article with the Content
    tools and open it once in the YOOtheme builder. Deleting a page moves its article to the trash.
  - **Not yet verified on a live YOOtheme Pro site:** the storage format comes from published documentation of
    YOOtheme tools, and YOOtheme Pro itself was not available for testing. The plain copy of the page that YOOtheme
    keeps for blog lists and search is not regenerated; opening the page in the YOOtheme builder once updates it.

## [0.3.5] - 2026-12-10

### Added
- **Dashboard › Permissions › Who has access:** every user (not blocked) whose groups give at least one permission,
  parent groups included. For each user it shows:
  - the groups the access comes from;
  - how many permissions they can change and how many they can only read (red when a critical permission can be
    changed);
  - whether they can connect now, and if not what is missing (a token plugin is off, no active API token, their group
    may not have a token, or the Joomla permission to use the API is missing);
  - when they last used the REST API or the MCP server.

  A name opens the user's full check on the Permissions screen. Blocked users are counted but not listed, and after 25
  users the list says how many more there are.

- **Shorter API addresses:** the Connect screen and the Dashboard show the REST and MCP addresses without `index.php`
  (`/api/v1/sitemanager/`) when all of these hold: "Use URL Rewriting" is on in the Global Configuration, the site has a
  `.htaccess` file, and that file has Joomla's active rule sending this site's `/api/` requests to `api/index.php`. If
  any is missing, the full form with `index.php` is shown as before. With the short form, the Connect screen also shows
  the full form for apps that cannot reach the short one.

### Fixed
- **Dark mode:** the Dashboard's permission list and the code boxes on the Connect screen had a light background with
  white text. They now use the admin template's own background colour.

## [0.3.4] - 2026-12-10

### Added
- **Connect screen:** three more ways to connect, each with its own steps and the site's own address filled in:
  - **ChatGPT and Codex:** the settings for Codex's `config.toml`, which the ChatGPT desktop app, the Codex CLI and the
    Codex code-editor extension share. The screen also says that ChatGPT in a web browser cannot connect, because it
    signs in to MCP servers only with OAuth and cannot send a token.
  - **Gemini CLI:** one `gemini mcp add` command.
  - **DeepSeek:** how to use DeepSeek's models inside Claude Code, Codex or another assistant that can connect to MCP
    servers, with a link to DeepSeek's guide.

## [0.3.3] - 2026-12-10

### Fixed
- **SP Page Builder:** a page with a row inside a column (a nested row, which the SP Page Builder editor can make) was
  refused with "Add-on … has no name". Nested rows are accepted now, and their columns and add-ons are checked like the
  page's own. Rows can be nested up to 3 levels deep; a deeper one is refused with a clear message.

## [0.3.2] - 2026-12-09

Found by testing every permission on a real Joomla 6.2 site (Off, Read only, Read and write, and each kind of
*Limited to* list, through the API and the Permissions screen).

### Added
- **Check a user** now also answers "Can this user connect?": whether both Joomla token plugins are on, the user has
  an active API token, Joomla's token plugin accepts the user's groups (Super Users only by default) and the user has
  the Joomla permission *Use the Site Manager API and MCP server*.

### Fixed
- The list of user notes was empty for a group limited to chosen user groups, although its notes could be opened.
- `modules_positions` listed every module position to a group limited to chosen positions.
- The save button on the Permissions screen said "Save & Close"; it says "Save" now, because the screen stays open.

## [0.3.1] - 2026-12-09

### Security
- **Links:** a symbolic link already on the site can no longer lead out of the chosen folders: the folder it really
  leads to must be chosen too (Whole-site file access and PHP files).
- **Tags:** creating a tag while saving an article, contact or category (a tag given as text) needs "Tags" under
  Limited to.
- **Home page:** making a menu item the home page needs the menu of the current home item too, because Joomla takes
  the home page away from it.
- **User notes:** notes follow the user they are about: they can be listed, read, written and deleted only for users
  within the chosen user groups.

## [0.3.0] - 2026-12-09

### Added
- **Every permission can now be limited** on the Permissions screen (*Limited to*), per user group:
  Site information (sections), Health check, Redirects, Maintenance mode, Install and uninstall and Joomla core update
  (tools), Cache (site, administrator, page builders), Content (categories, tags, custom fields, workflows), Menus
  (menus), Modules (positions), Page builders (builders), Language overrides (languages), Scheduled tasks (tasks),
  Users and groups (user groups, access levels, user notes), Global configuration (groups of settings), Extension
  updates (extensions), PHP files and Whole-site file access (folders of the site, two levels deep) and Joomla
  console commands (commands).
- A chosen category includes its subcategories; a chosen folder includes the folders inside it.
- Users: an account can be changed only when all its groups are chosen, so a limited group never reaches a
  Super User; groups given to users must be chosen too.
- **Check a user** on the Permissions screen: pick a user to see what they can reach through all their groups,
  inherited ones included, and which group gives each permission.

### Security
- PHP files limited to folders are enforced for every file tool, not only the PHP tools.
- Whole-table actions (rebuilding a category or menu tree, recursive listing, zipping or searching of the whole site)
  need the permission without a limit.
- From an independent review of the limits:
  - A group with unlimited Read only no longer lifts the user-group limit of another group with Read and write.
  - User notes can be listed only when "User notes" is chosen.
  - Copying or moving a folder needs its PHP files to be in a chosen PHP folder.
  - Undoing a change to database records needs the permission without a limit.
  - A category given as text instead of a number is refused unless every category is allowed.
  - The PHP file list from the main folder follows the Whole-site folders.
- A test now fails when an action of a limited permission does not apply the limit.

### Fixed
- A limited list returned the same records many times when there were exactly 500 or 1000 of them.
- A chosen category could not be edited when its parent category was not chosen.

## [0.2.0] - 2026-12-09

### Changed
- **Permissions per user group** replace the switchboard and its presets. The *Features* screen is now called
  *Permissions*; it lists every Joomla user group, and for each group every permission (formerly "feature") has its own
  position: Off, Read only or Read and write. A user gets the highest position of all their groups. A group with every
  permission Off has no access to the API.
- The *Allowed user groups* setting is gone: a group has access when it has at least one permission.
- Updating keeps what you had: each group that was allowed by *Allowed user groups* and by a feature gets that
  feature's position. New installs give Super Users *Site information* and *Health check* on Read only.

### Added
- **Limits per permission**: *Media and files* can be limited to chosen folders, *Templates* to chosen templates,
  *Extension settings* to chosen extensions and *Database* to chosen tables. Anything outside the choice is not listed
  and refused with `outside_permission`; an item that is Read only for all of the user's groups refuses writes with
  `item_read_only`.
- `describe_site` shows, for each limited permission, which items you may read and write.
- Widening the limit of a Critical permission needs a Super User's password, like turning it on.

### Removed
- The presets (View only, Content editor, Designer, Full control).

## [0.1.17] - 2026-12-07

### Changed
- Logs: the *From* and *To* filters are date pickers in the form dd-mm-yyyy, the same form as the dates in the list.
  Before, they were the browser's own date boxes, which show mm/dd/yyyy in many browsers.

## [0.1.16] - 2026-12-07

### Fixed
- Template styles of Helix Ultimate: a change to a setting was still reported as saved while nothing changed. The
  framework puts its stored settings back whenever a style is saved through Joomla, so that Joomla's own Save button
  cannot empty them. After the save, Site Manager now stores the settings the request changed itself. This only
  covers settings that were already stored and that Joomla's form does not know; the style is backed up first, as
  before.

## [0.1.15] - 2026-12-07

### Fixed
- Template styles of framework templates (for example Helix Ultimate): a change to a setting was reported as saved
  but nothing changed. Such a style has no settings section in Joomla's form, so the settings in the request were
  dropped. Site Manager now changes the stored settings the request names and keeps all the others. Settings that
  are not stored yet are still left out.

## [0.1.14] - 2026-12-07

### Fixed
- Database feature on MySQL servers: every read and write ended with "This command is not supported in the prepared
  statement protocol yet". MySQL refuses to prepare `START TRANSACTION`, and Joomla prepares every statement. Site
  Manager now sends the transaction commands directly. MariaDB and PostgreSQL sites were not affected.

## [0.1.13] - 2026-12-07

### Fixed
- Saving a menu item, module, article or other item through Site Manager no longer drops the settings that other
  extensions keep inside it. Joomla only keeps the settings its own form knows, so a change to one setting (for
  example hiding a search box on a menu item) removed a template framework's settings for that item, such as the mega
  menu layout and the page title options of Helix Ultimate. Site Manager now puts back every stored setting that the
  request did not mention, and changes such a stored setting when the request names it. Settings that are neither
  stored nor known to Joomla's form are still left out.

## [0.1.12] - 2026-12-06

### Changed
- Approvals: the list of earlier requests splits the old *Status* column in two.
  - *Decision*: Approved, Rejected, or the new **Expired** when nobody decided in time. Before, such a request kept
    showing as *Pending*, or was not listed at all.
  - *Applied*: whether the AI assistant then carried out the approved request. It shows **Applied** (with the date and
    a link to its log entry), **Failed** (carried out but ended in an error), **Waiting for the assistant**, or
    **Not applied (expired)**.
- The list also shows who asked and which administrator decided (*Asked by*, *Decided by*), with a short explanation
  under the table. It is now called *Earlier requests*.

### Database
- `#__sitemanager_confirmations` gets the columns `used` (when an approved request was carried out) and `log_id` (its
  log entry). Requests used before this update show as Applied, without a date or a link.

## [0.1.11] - 2026-12-06

### Changed
- Two-step confirmation: *Approval in the Joomla admin* is now the default. Risky requests wait in
  Components › Site Manager › Approvals until an administrator approves them. *Confirmation code (5 minutes)* can
  still be chosen in Options.
- Email alerts to Super Users are now off by default. They can be turned on in Options.
- Sites that already saved their Options keep the choices saved there; the new defaults apply to new installs and to
  sites that never saved Options.

## [0.1.10] - 2026-12-06

### Changed
- Dates on the admin screens (Dashboard, Logs, Backups, Approvals) are shown as DD-MM-YYYY, for example
  06-12-2026 19:30:00, in your own time zone. The API and the CSV export keep the standard YYYY-MM-DD format, so
  scripts and spreadsheets can read them.

## [0.1.9] - 2026-12-06

### Changed
- Connect screen: explains each way to connect (Claude Code, the Claude desktop app, other AI apps with remote MCP,
  the REST API): who it is for, what you need and the steps, with a table to choose from. It also says how to keep
  the token safe and adds a *Check that it works* step with what to do when the connection fails.
- Features: the *Look only* preset is now called *View only*.

## [0.1.8] - 2026-12-06

### Security
- Backup folder: it can no longer be typed in Options. Before, any server path PHP could write to was accepted, so
  backups could be written anywhere on the server. Backups now always go into the folder `sitemanager` next to the
  site folder (for example `/home/account/sitemanager` beside `/home/account/public_html`), straight into that folder.
  When PHP cannot create it, a protected folder inside `administrator/` is used and Options, the Dashboard and the
  Backups screen say how to fix it. Links are not followed, and an existing `sitemanager` folder that holds other
  files is never taken over.

### Changed
- Existing backups are moved on the first backup after the update, so Undo keeps working: the automatic folder of
  earlier versions (`sitemanager-backups-<random>` next to the site) is renamed to `sitemanager`, and backups that
  earlier versions kept in `sitemanager/sitemanager-backups-<random>` are moved up into `sitemanager`. Backups in a
  different folder typed in Options before stay on disk but no longer show up for Undo.

## [0.1.7] - 2026-12-06

### Changed
- Approvals: *Approve all* and *Reject all* are now always shown in the toolbar of the Approvals screen (before, only
  when two or more requests were waiting). With nothing waiting they only say so.

## [0.1.6] - 2026-12-06

### Changed
- Approvals: *Approve all* and *Reject all* moved into the toolbar at the top of the screen, in the same bar as
  *Options*.
- Backup folder setting: the help text now explains what to type, and the setting shows the paths of your own server
  (where backups are stored now, your site folder, an example). The Dashboard and Backups screens show the full path
  of the backup folder, and all three warn when the folder typed in Options cannot be used, instead of silently
  falling back to the automatic folder.

## [0.1.5] - 2026-12-06

### Added
- Approvals: *Approve all* and *Reject all* buttons when more than one request is waiting. They act on the requests
  shown on the page (not on ones that arrive afterwards), ask for confirmation first, and follow the same rules as the
  single buttons: approving needs a Super User.

## [0.1.4] - 2026-12-06

### Security
- Settings of template styles, extensions, modules, menu items and tasks no longer show secrets: licence keys, API
  keys, passwords and tokens come back as `********`, also in change lists, dry runs and database rows. An empty
  secret stays empty, so "not set" is still visible.
- A masked value sent back in an update keeps the stored value, so reading settings and saving them again cannot
  overwrite a key.

### Changed
- Admin: the *Pending approvals* screen and menu item are now called *Approvals*, and *Activity log* is now
  called *Logs*.

## [0.1.3] - 2026-12-06

### Fixed
- Extensions list: the `core` filter (`true`: only Joomla core, `false`: only third-party) was ignored and every
  extension was returned.

### Changed
- Admin: the *How to connect* screen and menu item are now called *Connect*.

## [0.1.2] - 2026-12-06

Security and code audit. Upgrading keeps every setting, switch, log entry and backup; the update only adds indexes.

### Security
- **Critical** – list sorting (`ordering`) could carry SQL into Joomla's list query; it now only accepts plain column
  names that the Joomla list itself accepts.
- **Critical** – the SQL checker could be bypassed with database-specific quoting (double-quoted strings and
  backslashes on MySQL, doubled quotes and odd identifiers on PostgreSQL), comma-joined tables, `SHOW` variants,
  user variables and PostgreSQL server functions. All refused now.
- **High** – Undo: a restore now needs the same switch, groups, allowed area, file-type rules and confirmation as the
  change it undoes; restoring a restore can no longer be used to get around a switch that was turned off; a folder
  restore checks its archive before it deletes anything.
- **High** – `configuration.php` could be copied to a readable place; PHP files could be written to `images/` and other
  non-template areas through copy, move or unzip. Copy, move, zip, unzip and search now run the same checks as a write.
- **High** – the backup folder setting could point at an existing folder, which uninstalling would then delete.
  Backups now live in a marked subfolder and only marked folders are ever removed.
- **High** – Joomla's own permissions (ACL) are checked on the server for content, menus, modules, template styles,
  redirects, language overrides and scheduled tasks; before, a switch alone was enough.
- **High** – API token seeds, extension settings, update sites and Site Manager's own tables can no longer be read or
  written with the Database feature; an empty table prefix is handled.
- **High** – Global Configuration: `sendmail` path, mailer type, cache/session paths and proxy/load-balancer settings
  cannot be changed through the API.
- Rate limit is counted atomically and per user; every message of an MCP batch counts (at most 20 per batch).
- `X-Forwarded-For` and forwarded HTTPS headers are only trusted when *Behind Load Balancer* is on; a forwarded
  request never counts as "localhost".
- Install from URL and update downloads refuse private, loopback and link-local addresses; packages that would
  replace Site Manager, login plugins or Joomla core extensions are refused.
- Admin: Super User and password needed to widen a Critical feature's groups or use the Full control preset;
  password check locks after 5 wrong tries; backup download/restore and approvals need a Super User.
- File names with Windows-only tricks (short names, device names, `: * ? " < > |`) are refused; `<?php` is refused in
  every non-PHP file type; zip contents are checked in full.
- Log text is cleaned of control characters and broken UTF-8.

### Fixed
- Changing a template style no longer removes its menu assignments; they are backed up and returned as `assigned`.
- Deleting an item that Joomla then refuses to delete puts it back in its old state instead of leaving it trashed.
- Category, menu-item and tag changes back up the whole branch, so Undo brings back children too.
- Items checked out by someone else are refused instead of overwritten.
- Menus and modules lists default to the site (`client_id` 0); the administrator menu type `main` is protected.
- Dates are stored in UTC. Settings with all boxes unticked stay empty instead of falling back to the defaults.
- Uninstall removes `sitemanager.stop`.

### Changed
- Database: the row limit also applies to an explicit `LIMIT`; `INSERT … SELECT` is refused.
- New indexes on the log, backup and confirmation tables (update file `0.1.2.sql` for MySQL and PostgreSQL).
- Admin CSS uses logical properties for right-to-left languages.

### Tests
- Unit tests for the SQL checker, request information, file rules and the audit fixes.

## [0.1.1] - 2026-12-06

First published release. The code is the same as 0.1.0; the `v0.1.0` tag points at an earlier commit that still
carried version 1.0.0 and has no package.

### Added
- CI workflow: PHP syntax check and PHPUnit on PHP 8.3 and 8.4, package build and content check.
- Release workflow: when a new version reaches `main`, checks the version, runs the tests, creates the tag and
  publishes the GitHub release with `pkg_sitemanager-<version>.zip` and its SHA-256 checksum (also on a `v*` tag, a
  release published by hand, or a manual run).
- `build/version.sh` checks that every version number agrees with the package version (and a release tag).

### Changed
- README heading: *Joomla Site Manager (pkg_sitemanager)*; download from the Releases page; how to release.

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
