# Site Manager. (C) 2026 Abo Arken. GNU General Public License version 2 or later; see LICENSE.txt
"""Helpers for the integration tests: talk to a test site's API and look into its database.

The site is set up by setup.sh, which writes its settings to a file named "env". Point SM_ENV at that file.
"""
import json
import os
import subprocess
import sys
import urllib.error
import urllib.request

if os.environ.get('SM_ENV'):
    for line in open(os.environ['SM_ENV']):
        key, _, value = line.strip().partition('=')
        if key:
            os.environ.setdefault(key, value)

URL = os.environ['SM_URL'].rstrip('/') + '/api/index.php/v1/sitemanager/'
ROOT = os.environ.get('SM_ROOT', '')
TOKENS = {'admin': os.environ['SM_ADMIN_TOKEN'], 'assistant': os.environ['SM_ASSISTANT_TOKEN']}
ASSISTANT_GROUP = 2  # Registered: the assistant's account has no Joomla rights of its own to create or edit
PERMISSIONS = ['siteinfo', 'health', 'cache', 'files', 'templates', 'content', 'menus', 'modules', 'pages', 'extensions', 'overrides',
               'redirects', 'tasks', 'users', 'config', 'maintenance', 'updates', 'installer', 'coreupdate', 'php', 'wholesite',
               'database', 'console']
READ, WRITE, MODIFY = 1, 2, 3


def sql(query):
    host = os.environ.get('SM_DB_HOST', '127.0.0.1')
    cmd = ['mysql', '-u' + os.environ.get('SM_DB_USER', 'root'), '-N', '-r']
    cmd += ['--socket=' + host] if host.startswith('/') else ['-h' + host.split(':')[0], '-P' + (host.split(':')[1] if ':' in host else '3306')]
    if os.environ.get('SM_DB_PASS'):
        cmd.append('-p' + os.environ['SM_DB_PASS'])
    out = subprocess.run(cmd + [os.environ.get('SM_DB_NAME', 'sm_test'), '-e', query], capture_output=True, text=True)
    if out.returncode != 0:
        raise RuntimeError(out.stderr.strip()[:300])
    return out.stdout.strip()


def quote(text):
    return text.replace('\\', '\\\\').replace("'", "''")


def state(name, value):
    sql("INSERT INTO jos_sitemanager_state (name, value, modified) VALUES ('%s', '%s', NOW()) ON DUPLICATE KEY UPDATE value = VALUES(value)"
        % (name, quote(str(value))))


def permissions(assistant=None):
    """Super Users get everything; the assistant's group gets what the test gives: {permission: mode or (mode, [items])}."""
    groups = {'8': {p: {'mode': MODIFY, 'scope': None} for p in PERMISSIONS}}
    if assistant:
        groups[str(ASSISTANT_GROUP)] = {
            p: ({'mode': v[0], 'scope': v[1]} if isinstance(v, tuple) else {'mode': v, 'scope': None}) for p, v in assistant.items()}
    state('permissions', json.dumps(groups))
    # A user group is off until an administrator turns it on
    state('group_switch', json.dumps({g: -1 for g in groups}))


def prepare():
    """Master switch on, and Joomla lets the assistant's group use its token on Site Manager's API (nothing else)."""
    state('master', '1')
    # The group Site Manager treats as the assistant's: on Joomla 4 its token is kept off Joomla's own API
    state('assistant_group', ASSISTANT_GROUP)
    root = json.loads(sql('SELECT rules FROM jos_assets WHERE id = 1') or '{}')
    root.setdefault('core.login.api', {})[str(ASSISTANT_GROUP)] = 1
    sql("UPDATE jos_assets SET rules = '%s' WHERE id = 1" % quote(json.dumps(root)))
    own = json.loads(sql("SELECT rules FROM jos_assets WHERE name = 'com_sitemanager'") or '{}')
    own.setdefault('core.api', {})[str(ASSISTANT_GROUP)] = 1
    sql("UPDATE jos_assets SET rules = '%s' WHERE name = 'com_sitemanager'" % quote(json.dumps(own)))
    sql("UPDATE jos_extensions SET params = '{\"allowedUserGroups\":[\"8\",\"%d\"]}' WHERE element = 'token' AND folder = 'user'" % ASSISTANT_GROUP)


def rest(who, method, path, body=None):
    request = urllib.request.Request(URL + path, method=method, data=json.dumps(body).encode() if body is not None else None, headers={
        'Authorization': 'Bearer ' + TOKENS[who], 'Accept': 'application/json', 'Content-Type': 'application/json'})
    try:
        return json.loads(urllib.request.urlopen(request, timeout=120).read())
    except urllib.error.HTTPError as error:
        text = error.read()
        try:
            return json.loads(text)
        except ValueError:
            return {'error': {'code': 'http_%d' % error.code, 'message': text[:300].decode('utf-8', 'replace')}}


def code(answer):
    """ "ok", or the error code of an answer."""
    if answer.get('ok') is True:
        return 'ok'
    if answer.get('confirmation_required'):
        return 'confirmation_required'
    return (answer.get('error') or {}).get('code') or 'error'


def confirmed(who, method, path, body=None):
    """A request, repeated with the confirmation code when one is asked for."""
    answer = rest(who, method, path, body)
    if answer.get('confirm_code'):
        answer = rest(who, method, path, dict(body or {}, confirm=answer['confirm_code']))
    return answer


def find(data, key):
    if isinstance(data, dict):
        if key in data:
            return data[key]
        data = list(data.values())
    if isinstance(data, list):
        for value in data:
            found = find(value, key)
            if found is not None:
                return found
    return None


def tool(who, name, arguments=None, confirm=True):
    """One MCP tool call. Returns (code, data)."""
    request = urllib.request.Request(URL + 'mcp', data=json.dumps({'jsonrpc': '2.0', 'id': 1, 'method': 'tools/call', 'params': {
        'name': name, 'arguments': arguments or {}}}).encode(), headers={
        'Authorization': 'Bearer ' + TOKENS[who], 'Accept': 'application/json, text/event-stream', 'Content-Type': 'application/json'})
    try:
        answer = json.load(urllib.request.urlopen(request, timeout=120))
    except urllib.error.HTTPError as error:
        text = error.read().decode('utf-8', 'replace')
        try:
            answer = json.loads(text)
        except ValueError:
            return ('http_%d' % error.code, text[:300])
    if 'error' in answer:
        return (str((answer['error'].get('data') or {}).get('code') or answer['error'].get('code')), answer['error'])
    result = answer['result']
    data = result.get('structuredContent')
    if data is None:
        try:
            data = json.loads(result['content'][0]['text'])
        except (ValueError, KeyError, IndexError):
            data = result
    if result.get('isError') or (isinstance(data, dict) and data.get('confirmation_required')):
        confirm_code = find(data, 'confirm_code')
        if confirm and confirm_code:
            return tool(who, name, dict(arguments or {}, confirm=confirm_code), False)
        error = data.get('error') if isinstance(data, dict) else None
        return ((error or {}).get('code') or ('confirmation_required' if confirm_code else 'error'), data)
    return ('ok', data)


RESULTS = []


def mcp_tools(who):
    """The names of the tools the MCP server offers this account."""
    request = urllib.request.Request(URL + 'mcp', data=json.dumps({'jsonrpc': '2.0', 'id': 1, 'method': 'tools/list'}).encode(), headers={
        'Authorization': 'Bearer ' + TOKENS[who], 'Accept': 'application/json, text/event-stream', 'Content-Type': 'application/json'})
    return [t['name'] for t in json.load(urllib.request.urlopen(request, timeout=120))['result']['tools']]


def check(label, got, want):
    """got: a code, or (code, data). want: one code or a list of acceptable ones."""
    value, detail = got if isinstance(got, tuple) else (got, '')
    passed = value in want if isinstance(want, (list, tuple, set)) else value == want
    RESULTS.append((passed, label))
    print('PASS' if passed else 'FAIL', label, '->', value, '' if passed else json.dumps(detail, default=str)[:400])
    return got


def finish():
    failed = [label for passed, label in RESULTS if not passed]
    print('\nJoomla %s: %d of %d passed' % (os.environ.get('SM_JOOMLA', '?'), len(RESULTS) - len(failed), len(RESULTS)))
    for label in failed:
        print('  FAILED:', label)
    sys.exit(1 if failed else 0)
