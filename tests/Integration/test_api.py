# Site Manager. (C) 2026 Abo Arken. GNU General Public License version 2 or later; see LICENSE.txt
"""Every permission's tools, once, as a Super User through the MCP endpoint: does each one work on this Joomla version?"""
import base64
import io
import time
import zipfile

import sm

sm.prepare()
sm.permissions()
n = str(int(time.time()))
C = lambda name, arguments=None: sm.tool('admin', name, arguments)
ident = lambda got: sm.find(got[1], 'id') if isinstance(got[1], dict) else None

sm.check('describe_site', C('describe_site'), 'ok')
for section in ['summary', 'php', 'folders', 'disk', 'languages', 'system']:
    sm.check('siteinfo ' + section, C('siteinfo_get', {'section': section}), ['ok', 'invalid_parameter'])
sm.check('health_check', C('health_check'), 'ok')
sm.check('cache_list', C('cache_list'), 'ok')
sm.check('cache_clear', C('cache_clear'), 'ok')

# Content
category = ident(sm.check('category create', C('content_categories_create', {'data': {'title': 'IT ' + n, 'extension': 'com_content'}}), 'ok'))
article = ident(sm.check('article create', C('content_articles_create', {'data': {'title': 'IT article ' + n, 'catid': category, 'articletext': '<p>Hello <b>there</b></p>'}}), 'ok'))
sm.check('article keeps its HTML', 'ok' if '<b>there</b>' in sm.sql('SELECT introtext FROM jos_content WHERE id = %d' % article) else 'html_lost', 'ok')
sm.check('article list', C('content_articles_list', {'search': 'IT article'}), 'ok')
sm.check('article get', C('content_articles_get', {'id': article}), 'ok')
sm.check('article update', C('content_articles_update', {'id': article, 'data': {'metadesc': 'it'}}), 'ok')
sm.check('article publish', C('content_articles_state', {'ids': [article], 'state': 'published'}), 'ok')
sm.check('tag create', C('content_tags_create', {'data': {'title': 'it-tag-' + n}}), 'ok')
sm.check('field list', C('content_fields_list', {}), 'ok')
contact_category = int(sm.sql("SELECT id FROM jos_categories WHERE extension = 'com_contact' AND level = 1 LIMIT 1") or 0)
sm.check('contact create', C('content_contacts_create', {'data': {'name': 'IT contact ' + n, 'catid': contact_category}}), 'ok')
sm.check('article trash', C('content_articles_state', {'ids': [article], 'state': 'trashed'}), 'ok')
sm.check('article delete', C('content_articles_delete', {'id': article}), 'ok')

# Menus
menu = 'it' + n[-6:]
sm.check('menu create', C('menus_create', {'data': {'menutype': menu, 'title': 'IT menu', 'description': 'x'}}), 'ok')
item = ident(sm.check('menu item create', C('menus_items_create', {'data': {'menutype': menu, 'title': 'IT item ' + n, 'type': 'url', 'link': 'https://example.org', 'published': 1}}), 'ok'))
sm.check('menu item update', C('menus_items_update', {'id': item, 'data': {'note': 'it'}}), 'ok')
sm.check('menu items list', C('menus_items_list', {'menutype': menu}), 'ok')
menu_id = int(sm.sql("SELECT id FROM jos_menu_types WHERE menutype = '%s'" % menu))
sm.check('menu delete (with its items)', C('menus_delete', {'id': menu_id}), 'ok')

# Modules
module = ident(sm.check('module create', C('modules_create', {'data': {'title': 'IT module ' + n, 'module': 'mod_custom', 'position': 'sidebar-right', 'client_id': 0, 'published': 0, 'content': '<p>x</p>', 'assignment': 'all'}}), 'ok'))
sm.check('module update', C('modules_update', {'id': module, 'data': {'note': 'it'}}), 'ok')
sm.check('module assign', C('modules_assign', {'id': module, 'assignment': 'none'}), 'ok')
sm.check('modules list', C('modules_list', {}), 'ok')

# Users
user = ident(sm.check('user create', C('users_create', {'data': {'name': 'IT user', 'username': 'it' + n[-6:], 'email': 'it' + n[-6:] + '@example.com', 'password': 'Xx-12345678901!', 'groups': [2]}}), 'ok'))
sm.check('user update', C('users_update', {'id': user, 'data': {'name': 'IT user 2'}}), 'ok')
sm.check('user block', C('users_block', {'id': user, 'block': True}), 'ok')
group = ident(sm.check('group create', C('groups_create', {'data': {'title': 'IT group ' + n, 'parent_id': 2}}), 'ok'))
sm.check('users list', C('users_list', {}), 'ok')
sm.check('groups list', C('groups_list', {}), 'ok')
sm.check('levels list', C('levels_list', {}), 'ok')
sm.check('user delete', C('users_delete', {'id': user}), 'ok')
sm.check('group delete', C('groups_delete', {'id': group}), 'ok')

# Files, templates, PHP
sm.check('files list', C('files_list', {'path': 'images'}), 'ok')
sm.check('file write', C('files_write', {'path': 'images/it-' + n + '.txt', 'content': 'hello'}), 'ok')
sm.check('file read', C('files_read', {'path': 'images/it-' + n + '.txt'}), 'ok')
buffer = io.BytesIO()
with zipfile.ZipFile(buffer, 'w') as archive:
    archive.writestr('a.txt', 'hi')
sm.check('unzip', C('folders_unzip', {'path': 'images/itz' + n, 'zip_base64': base64.b64encode(buffer.getvalue()).decode()}), 'ok')
sm.check('file in the unzipped folder delete', C('files_delete', {'path': 'images/itz' + n + '/a.txt'}), 'ok')
sm.check('folder delete', C('folders_delete', {'path': 'images/itz' + n}), 'ok')
sm.check('file delete', C('files_delete', {'path': 'images/it-' + n + '.txt'}), 'ok')
sm.check('templates list', C('templates_list', {}), 'ok')
style = int(sm.sql("SELECT id FROM jos_template_styles WHERE client_id = 0 AND home = '1' LIMIT 1"))
sm.check('template style get', C('templates_styles_get', {'id': style}), 'ok')
# A style that is the default for one language has that language's code as its "home": it can still be changed
# (Joomla accepts a language code there on a multilingual site: the language filter plugin is on for this check)
sm.sql("UPDATE jos_extensions SET enabled = 1 WHERE element = 'languagefilter' AND folder = 'system'")
sm.sql("INSERT INTO jos_template_styles (template, client_id, home, title, inheritable, parent, params) SELECT template, 0, 'en-GB', 'IT language default', inheritable, parent, params FROM jos_template_styles WHERE id = %d" % style)
language_style = int(sm.sql("SELECT id FROM jos_template_styles WHERE title = 'IT language default'"))
sm.check('style of a language: update', C('templates_styles_update', {'id': language_style, 'data': {'title': 'IT language default 2'}}), 'ok')
sm.check('style of a language: still its default', 'ok' if sm.sql('SELECT home FROM jos_template_styles WHERE id = %d' % language_style) == 'en-GB' else 'changed', 'ok')
sm.sql('DELETE FROM jos_template_styles WHERE id = %d' % language_style)
sm.sql("UPDATE jos_extensions SET enabled = 0 WHERE element = 'languagefilter' AND folder = 'system'")
sm.check('template file write', C('templates_files_write', {'path': 'templates/cassiopeia/css/user.css', 'content': 'body{}'}), ['ok', 'outside_areas', 'not_found'])
sm.check('php write', C('php_write', {'path': 'templates/cassiopeia/html/it.php', 'content': "<?php\ndefined('_JEXEC') or die;\n"}), ['ok', 'outside_areas'])
sm.check('php delete', C('php_delete', {'path': 'templates/cassiopeia/html/it.php'}), ['ok', 'not_found', 'outside_areas'])

# Extension settings, configuration, overrides, redirects, tasks, maintenance, updates, database, console, log
sm.check('extensions list', C('extensions_list', {'type': 'plugin'}), 'ok')
component = int(sm.sql("SELECT extension_id FROM jos_extensions WHERE element = 'com_content' AND type = 'component'"))
sm.check('extension get', C('extensions_get', {'id': component}), 'ok')
sm.check('extension settings update', C('extensions_update', {'id': component, 'params': {'show_hits': '0'}}), 'ok')
sm.check('config get', C('config_get', {}), 'ok')
sm.check('override save', C('overrides_save', {'key': 'IT_TEST', 'text': 'IT', 'language': 'en-GB', 'client': 'site'}), 'ok')
sm.check('overrides list', C('overrides_list', {'language': 'en-GB', 'client': 'site'}), 'ok')
sm.check('override delete', C('overrides_delete', {'key': 'IT_TEST', 'language': 'en-GB', 'client': 'site'}), 'ok')
redirect = ident(sm.check('redirect create', C('redirects_create', {'data': {'old_url': '/it-old-' + n, 'new_url': '/', 'published': 1}}), 'ok'))
sm.check('redirect delete', C('redirects_delete', {'id': redirect}), ['ok', 'needs_trash'])
sm.check('tasks list', C('tasks_list', {}), 'ok')
sm.check('maintenance status', C('maintenance_status', {}), 'ok')
sm.check('updates list', C('updates_list', {}), 'ok')
sm.check('db query', C('db_query', {'sql': 'SELECT id, title FROM #__content LIMIT 1'}), 'ok')
sm.check('db tables', C('db_tables', {}), 'ok')
sm.check('db execute', C('db_execute', {'sql': 'UPDATE #__content SET hits = hits WHERE id = -1'}), 'ok')
sm.check('console list', C('console_list', {}), 'ok')
sm.check('log list', C('log_list', {'limit': 5}), 'ok')
sm.check('backups list', C('backups_list', {'limit': 5}), 'ok')
entry = int(sm.sql("SELECT MAX(id) FROM jos_sitemanager_log WHERE action = 'extensions_update' AND result = 'ok'"))
sm.check('undo (extension settings)', C('log_restore', {'id': entry}), 'ok')

# The package's plugins are installed and on
plugins = sm.sql("SELECT GROUP_CONCAT(folder ORDER BY folder) FROM jos_extensions WHERE type = 'plugin' AND element = 'sitemanager' AND enabled = 1")
sm.check('plugins installed and enabled', 'ok' if plugins == 'privacy,system,webservices' else plugins, 'ok')

# The safety net: no change is left without an ending in the log, and every backup belongs to a log entry
sm.check('no log entry left "started"', 'ok' if sm.sql("SELECT COUNT(*) FROM jos_sitemanager_log WHERE result = 'started'") == '0' else 'started_left', 'ok')
sm.check('every backup has its log entry', 'ok' if sm.sql('SELECT COUNT(*) FROM jos_sitemanager_backups WHERE log_id = 0') == '0' else 'orphans', 'ok')

sm.finish()
