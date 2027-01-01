# Site Manager. (C) 2026 Abo Arken. GNU General Public License version 2 or later; see LICENSE.txt
"""The rules that keep an assistant inside its permissions, replayed as an account without Joomla rights of its own.

Each block gives the assistant's group some permissions and tries what they must not allow. These are regression tests
for problems found in reviews: a check here that turns to "ok" is a security bug.
"""
import json
import os
import time

import sm

sm.prepare()
n = str(int(time.time()))
A = lambda method, path, body=None: sm.code(sm.rest('assistant', method, path, body))
admin = lambda name, arguments=None: sm.tool('admin', name, arguments)
ident = lambda got: sm.find(got[1], 'id') if isinstance(got[1], dict) else None
level = lambda sql, want: 'ok' if sm.sql(sql) == want else 'changed'

# Fixtures, made by the administrator
sm.permissions()
category = ident(admin('content_categories_create', {'data': {'title': 'Guard ' + n, 'extension': 'com_content'}}))
other = ident(admin('content_categories_create', {'data': {'title': 'Guard other ' + n, 'extension': 'com_content'}}))
article = ident(admin('content_articles_create', {'data': {'title': 'Guard article ' + n, 'catid': category, 'articletext': '<p>x</p>', 'state': 1}}))
outside = ident(admin('content_articles_create', {'data': {'title': 'Guard outside ' + n, 'catid': other, 'articletext': '<p>x</p>', 'state': 1}}))
module = ident(admin('modules_create', {'data': {'title': 'Guard module ' + n, 'module': 'mod_custom', 'position': 'sidebar-right', 'client_id': 0, 'published': 0}}))
menu = sm.sql('SELECT menutype FROM jos_menu_types LIMIT 1')
super_level = sm.sql("SELECT id FROM jos_viewlevels WHERE rules = '[8]' LIMIT 1") or '6'
sm.check('fixtures made', 'ok' if all([category, other, article, outside, module]) else 'missing', 'ok')

# --- No permission, and the positions
sm.permissions({})
sm.check('no permission: refused', A('GET', 'site'), 'group_not_allowed')
sm.permissions({'content': sm.READ})
sm.check('Read: can read', A('GET', 'content/articles/%d' % article), 'ok')
sm.check('Read: cannot write', A('PATCH', 'content/articles/%d' % article, {'data': {'metadesc': 'x'}}), 'feature_read_only')
sm.check('Read: another permission is off', A('GET', 'modules'), 'feature_off')
sm.permissions({'content': sm.WRITE})
sm.check('Write: can change', A('PATCH', 'content/articles/%d' % article, {'data': {'metadesc': 'x'}}), 'ok')
sm.check('Write: cannot delete', A('DELETE', 'content/articles/%d' % article), 'feature_no_delete')
sm.check('Write: cannot trash', A('PATCH', 'content/articles/%d' % article, {'data': {'state': -2}}), 'feature_no_delete')
sm.check('Write: cannot trash with a coded value', A('PATCH', 'content/articles/%d' % article, {'data': {'state': '&#45;2'}}), 'invalid')

# --- "Limited to" and viewing access levels
sm.permissions({'content': (sm.WRITE, ['cat:%d' % category])})
sm.check('limit: inside', A('GET', 'content/articles/%d' % article), 'ok')
sm.check('limit: outside is refused', A('GET', 'content/articles/%d' % outside), 'outside_permission')
sm.check('limit: cannot move out', A('PATCH', 'content/articles/%d' % article, {'data': {'catid': other}}), 'outside_permission')
sm.permissions({'content': sm.WRITE, 'modules': sm.WRITE})
sm.sql('UPDATE jos_content SET access = %s WHERE id = %d' % (super_level, article))
sm.check('viewing level: not read by id', A('GET', 'content/articles/%d' % article), 'outside_permission')
sm.check('viewing level: not changed', A('PATCH', 'content/articles/%d' % article, {'data': {'metadesc': 'y'}}), 'outside_permission')
sm.check('viewing level: not featured by id', A('PATCH', 'content/articles/featured', {'ids': [article], 'featured': 1}), 'outside_permission')
sm.sql('UPDATE jos_content SET access = 1 WHERE id = %d' % article)
sm.check('viewing level: cannot be given', A('PATCH', 'modules/%d' % module, {'data': {'access': int(super_level)}}), 'outside_permission')

# --- Values and names
sm.check('module: a path as its name', A('POST', 'modules', {'dry_run': True, 'data': {'module': '../images/x', 'title': 'x', 'position': 'sidebar-right'}}), 'invalid')
sm.check('module: a fraction as client', A('PATCH', 'modules/%d' % module, {'data': {'client_id': 0.9}}), 'invalid')
sm.permissions({'menus': sm.WRITE, 'redirects': sm.WRITE})
sm.check('menu link that runs script', A('POST', 'menus/items', {'data': {'menutype': menu, 'title': 'x', 'type': 'url', 'link': 'javascript:alert(1)'}}), 'invalid')
sm.check('menu link with a path as view', A('POST', 'menus/items', {'dry_run': True, 'data': {'menutype': menu, 'title': 'x', 'type': 'component', 'link': 'index.php?option=com_content&view=../../images/x'}}), 'invalid')
sm.check('redirect with a line break', A('POST', 'redirects', {'data': {'old_url': '/g-' + n, 'new_url': '/x\r\nSet-Cookie: a=b', 'published': 1}}), 'invalid')

# --- Users
sm.permissions({'users': sm.MODIFY})
name = 'g' + n[-6:]
account = lambda groups, suffix: {'data': {'name': 'G', 'username': name + suffix, 'email': name + suffix + '@example.com', 'password': 'Xx-12345678901!', 'groups': groups}}
sm.check('users: no account that opens the administrator', A('POST', 'users', account([6], 'm')), 'admin_login_group')
sm.check('users: no account with Joomla content rights', A('POST', 'users', account([5], 'p')), 'joomla_rights_group')
sm.check('users: an ordinary account', A('POST', 'users', account([2], 'r')), 'ok')

# A group whose permission has no list of actions and no time limit gives more than the assistant's own: not joined
sm.sql("INSERT INTO jos_usergroups (parent_id, lft, rgt, title) SELECT 1, 0, 0, 'IT wider %s'" % n)
wider = int(sm.sql("SELECT id FROM jos_usergroups WHERE title = 'IT wider %s'" % n))
mine = {'users': {'mode': sm.MODIFY, 'scope': None}, 'content': {'mode': sm.WRITE, 'scope': None, 'actions': ['content_articles_list']},
        'cache': {'mode': sm.READ, 'scope': None, 'until': int(time.time()) + 3600}}
stored = {'8': {'siteinfo': {'mode': sm.READ, 'scope': None}}, str(sm.ASSISTANT_GROUP): mine, str(wider): {'content': {'mode': sm.WRITE, 'scope': None}}}
sm.state('permissions', json.dumps(stored))
sm.state('group_switch', json.dumps({g: -1 for g in stored}))
sm.check('users: no account in a group with more actions', A('POST', 'users', account([wider], 'w')), 'more_permissions')
stored[str(wider)] = {'cache': {'mode': sm.READ, 'scope': None}}
sm.state('permissions', json.dumps(stored))
sm.check('users: no account in a group without the time limit', A('POST', 'users', account([wider], 'x')), 'more_permissions')
stored[str(wider)] = {'content': {'mode': sm.READ, 'scope': None, 'actions': ['content_articles_list']}}
sm.state('permissions', json.dumps(stored))
sm.check('users: a group with no more than mine is joined', A('POST', 'users', account([wider], 'y')), 'ok')
sm.sql('DELETE FROM jos_usergroups WHERE id = %d' % wider)
sm.permissions({'users': sm.MODIFY})
sm.check('users: no group under Administrator', A('POST', 'users/groups', {'data': {'title': 'G' + n, 'parent_id': 7}}), 'admin_login_group')
sm.check('users: a coded parent', A('POST', 'users/groups', {'data': {'title': 'G' + n, 'parent_id': '&#55;'}}), 'invalid')
administrator = int(sm.sql("SELECT id FROM jos_users WHERE username = 'admin'"))
sm.check('users: a Super User is out of reach', A('PATCH', 'users/%d' % administrator, {'data': {'name': 'x'}}), ['admin_account', 'outside_permission', 'forbidden', 'lockout', 'acl_denied', 'save_failed'])
sm.check('users: and was not changed', level('SELECT name FROM jos_users WHERE id = %d' % administrator, 'Admin'), 'ok')
sm.check('users: own sign-in details', A('PATCH', 'users/%s' % os.environ['SM_ASSISTANT_ID'], {'data': {'email': 'evil@example.com'}}), ['admin_account', 'lockout', 'forbidden'])

# --- Files
sm.permissions({'files': sm.MODIFY, 'templates': sm.MODIFY})
sm.check('files: no PHP', A('PUT', 'file', {'path': 'images/g.php', 'content': '<?php echo 1;'}), 'type_php')
sm.check('files: no XML (a form can run code)', A('PUT', 'file', {'path': 'images/g.xml', 'content': '<a/>'}), 'type_php')
sm.check('files: no page in the media folder', A('PUT', 'file', {'path': 'images/g.html', 'content': '<script>1</script>'}), 'type_area')
sm.check('files: no script in the media folder', A('PUT', 'file', {'path': 'images/g.js', 'content': 'alert(1)'}), 'type_area')
sm.check('files: no server settings', A('PUT', 'file', {'path': 'images/.htaccess', 'content': 'x'}), ['never_write', 'forbidden', 'type_php'])
sm.check('files: no way out of the folder', A('GET', 'file?path=images/../configuration.php'), ['bad_request', 'outside_areas', 'forbidden', 'configuration_file'])
sm.check('files: the configuration is not read', A('GET', 'file?path=configuration.php'), ['outside_areas', 'forbidden', 'configuration_file'])
sm.permissions({'files': sm.MODIFY, 'templates': sm.MODIFY, 'php': sm.MODIFY})
for path in ['templates/cassiopeia/html/g.php', 'templates/cassiopeia/html/g.php ', 'templates/cassiopeia/html/g.php/.']:
    sm.check('php: approval asked for %r' % path, A('PUT', 'file', {'path': path, 'content': '<?php // x\n'}), ['confirmation_required', 'bad_request'])
sm.check('php: nothing was written', 'ok' if not os.path.exists(os.path.join(sm.ROOT, 'templates/cassiopeia/html/g.php')) else 'written', 'ok')

# --- Database
sm.permissions({'database': (sm.READ, ['#__content'])})
Q = lambda query: A('POST', 'db/query', {'sql': query})
sm.check('database: a table inside the limit', Q('SELECT id FROM #__content LIMIT 1'), 'ok')
sm.check('database: a table outside the limit', Q('SELECT id FROM #__categories LIMIT 1'), ['sql_rejected', 'outside_permission'])
sm.check('database: an alias is not a table', Q('SELECT title FROM #__content AS jos_categories UNION SELECT title FROM jos_categories'), 'sql_rejected')
sm.check('database: a list in brackets', Q('SELECT id FROM ((SELECT 1 AS one) a, #__categories)'), 'sql_rejected')
sm.permissions({'database': sm.WRITE})
sm.check('database: no quoted function', Q("SELECT `load_file`('/etc/hostname')"), 'sql_rejected')
sm.check('database: users are never read', Q('SELECT username FROM #__users'), ['table_protected', 'sql_rejected'])
sm.check('database: no settings of modules', Q('SELECT `x`.params FROM #__modules `x`'), 'column_protected')
sm.check('database: Write cannot trash', A('POST', 'db/execute', {'sql': 'UPDATE #__content SET state = 0-2 WHERE id = -1', 'dry_run': True}), 'feature_no_delete')

# --- Approval belongs to one request
sm.permissions({'files': sm.MODIFY})
os.makedirs(os.path.join(sm.ROOT, 'images/g' + n), exist_ok=True)
first = sm.rest('assistant', 'DELETE', 'folder', {'path': 'images/g' + n, 'recursive': True})
sm.check('approval: asked for a folder delete', sm.code(first), 'confirmation_required')
sm.check('approval: not for another request', A('DELETE', 'folder', {'path': 'images', 'recursive': True, 'confirm': first.get('confirm_code', '')}), ['confirmation_mismatch', 'confirmation_invalid'])
sm.check('approval: works for its own request', A('DELETE', 'folder', {'path': 'images/g' + n, 'recursive': True, 'confirm': first.get('confirm_code', '')}), 'ok')
sm.check('approval: only once', A('DELETE', 'folder', {'path': 'images/g' + n, 'recursive': True, 'confirm': first.get('confirm_code', '')}), ['confirmation_used', 'not_found'])

# --- Master switch
sm.permissions({'content': sm.READ})
sm.state('master', '0')
sm.check('master switch off: refused', A('GET', 'site'), 'api_off')
sm.state('master', '1')
sm.check('master switch on: works', A('GET', 'site'), 'ok')

# --- The switch of each user group
sm.permissions({'content': sm.READ})
sm.state('group_switch', '{"8": -1, "%d": 0}' % sm.ASSISTANT_GROUP)
sm.check('group switched off: refused', A('GET', 'site'), 'group_off')
sm.check('group switched off: another group still works', sm.code(sm.rest('admin', 'GET', 'site')), 'ok')
sm.state('group_switch', '{"8": -1, "%d": %d}' % (sm.ASSISTANT_GROUP, int(time.time()) + 3600))
sm.check('group on for an hour: works', A('GET', 'site'), 'ok')
sm.state('group_switch', '{"8": -1, "%d": %d}' % (sm.ASSISTANT_GROUP, int(time.time()) - 5))
sm.check('group: off by itself when the time is over', A('GET', 'site'), 'group_off')
sm.state('group_switch', '{}')
sm.check('group never switched: off', A('GET', 'site'), 'group_off')
sm.check('group never switched: Super Users too', sm.code(sm.rest('admin', 'GET', 'site')), 'group_off')
sm.permissions({'content': sm.READ})
sm.check('group turned on: works', A('GET', 'site'), 'ok')

# --- Least privilege: only some actions, a time limit, and a group that keeps its permissions to its own members
def assistant(record, groups=None):
    stored = {'8': {'siteinfo': {'mode': sm.READ, 'scope': None}}, str(sm.ASSISTANT_GROUP): record}
    stored.update(groups or {})
    sm.state('permissions', json.dumps(stored))
    sm.state('group_switch', json.dumps({g: -1 for g in stored}))


assistant({'content': {'mode': sm.WRITE, 'scope': None, 'actions': ['content_articles_list']}})
sm.check('allowed action: works', A('GET', 'content/articles'), 'ok')
sm.check('action that is not ticked: refused', A('GET', 'content/categories'), 'action_not_allowed')
tools = sm.mcp_tools('assistant')
sm.check('MCP offers only the ticked action', 'ok' if 'content_articles_list' in tools and 'content_categories_list' not in tools else 'listed', 'ok')
# PHP files limited to read actions: a file tool cannot write a PHP file with it
assistant({'files': {'mode': sm.WRITE, 'scope': None}, 'templates': {'mode': sm.WRITE, 'scope': None}, 'php': {'mode': sm.WRITE, 'scope': None, 'actions': ['php_list', 'php_read']}})
php_file = {'path': 'templates/cassiopeia/html/it-limited.php', 'content': '<?php // x\n'}
sm.check('PHP limited to reading: no PHP file through a file tool', A('PUT', 'file', php_file), ['feature_read_only', 'type_php', 'feature_off'])
assistant({'files': {'mode': sm.WRITE, 'scope': None}, 'templates': {'mode': sm.WRITE, 'scope': None}, 'php': {'mode': sm.WRITE, 'scope': None, 'actions': ['php_list', 'php_write']}})
sm.check('PHP with the write action ticked: as before, it asks for the confirmation', A('PUT', 'file', php_file), 'confirmation_required')
sm.check('PHP limited: nothing was written', 'ok' if not os.path.exists(os.path.join(sm.ROOT, 'templates/cassiopeia/html/it-limited.php')) else 'written', 'ok')
assistant({'content': {'mode': sm.READ, 'scope': None, 'until': int(time.time()) + 3600}})
sm.check('time limit not over: works', A('GET', 'content/articles'), 'ok')
assistant({'content': {'mode': sm.READ, 'scope': None, 'until': int(time.time()) - 5}})
sm.check('time limit over: the permission is off', A('GET', 'content/articles'), 'group_not_allowed')
assistant({}, {'1': {'content': {'mode': sm.READ, 'scope': None}}})
sm.check('a group above gives its permission', A('GET', 'content/articles'), 'ok')
sm.state('group_own_only', '[1]')
sm.check('a group above that keeps it to its own members: nothing', A('GET', 'content/articles'), 'group_not_allowed')
sm.state('group_own_only', '[]')
sm.permissions()

# --- Joomla's own API stays closed to the assistant
import json, urllib.error, urllib.request
request = urllib.request.Request(os.environ['SM_URL'].rstrip('/') + '/api/index.php/v1/users', headers={'Authorization': 'Bearer ' + sm.TOKENS['assistant'], 'Accept': 'application/vnd.api+json'})
try:
    urllib.request.urlopen(request, timeout=60)
    core = 'ok'
except urllib.error.HTTPError as error:
    core = 'http_%d' % error.code
sm.check("Joomla's own API: refused", core, ['http_403', 'http_401'])

sm.check('no log entry left "started"', 'ok' if sm.sql("SELECT COUNT(*) FROM jos_sitemanager_log WHERE result = 'started'") == '0' else 'started_left', 'ok')
sm.finish()
