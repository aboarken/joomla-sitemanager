import json, subprocess, sys
B = '/tmp/claude-0/s/203032586177/scratchpad/'; W = B + 'work/'
ins = json.load(open(W + 'rsseo_ins_final.json'))
q = lambda s: "'" + s.replace('\\', '\\\\').replace("'", "''") + "'"
T = 'https://www.tis.edu.sa'
fix = {13: T + '/about/thamer-schools#accreditations', 12: T + '/admissions/school-registration#entrance-exam', 47: T + '/admissions/school-registration#entrance-exam',
       48: T + '/admissions/register-now', 49: T + '/admissions/tuition-fees', 51: T + '/admissions/bus-transportation#bus-service', 52: T + '/admissions/bus-transportation#on-the-bus',
       46: T + '/admissions/faq', 50: T + '/admissions/make-an-enquiry', 16: T + '/connect/contact/file-a-complaint'}
upd = "UPDATE #__rsseo_redirects SET `to` = CASE id " + ' '.join(f"WHEN {i} THEN {q(t)}" for i, t in fix.items()) + " END WHERE id IN (" + ','.join(map(str, fix)) + ")"
insq = "INSERT INTO #__rsseo_redirects (`from`,`to`,`type`,`track_referrals`,`hits`,`published`) VALUES " + ','.join(f"({q(f)},{q(t)},'301',1,0,1)" for f, t, h in ins)
SQL = {'update': upd, 'insert': insq}
pend = json.load(open(W + 'rsseo_pending.json')) if len(sys.argv) > 2 else {}
def post(name, confirm=None):
    a = {'sql': SQL[name]}
    if confirm: a['confirm'] = confirm
    json.dump({'jsonrpc': '2.0', 'id': 1, 'method': 'tools/call', 'params': {'name': 'db_execute', 'arguments': a}}, open(W + 'rsseo_req.json', 'w'))
    r = subprocess.run(['curl', '-s', '-m', '300', '-X', 'POST', 'https://www.tis.edu.sa/api/v1/sitemanager/mcp', '-H', 'Content-Type: application/json',
                        '-H', 'Accept: application/json, text/event-stream', '-H', 'Authorization: Bearer ' + open(B + '.smtok_www').read().strip(),
                        '--data-binary', '@' + W + 'rsseo_req.json'], capture_output=True, text=True).stdout
    d = json.loads(r)
    if 'error' in d: return d['error']
    return json.loads(d['result']['content'][0]['text'])
mode = sys.argv[1]
if mode == 'request':
    out = {}
    for name in ('update', 'insert'):
        t = post(name); det = (t.get('error') or {}).get('details') or t
        out[name] = {'confirm': det.get('confirm_code'), 'approval': det.get('approval_id'), 'expires': det.get('expires_at')}
        print(name, len(SQL[name]), out[name], (det.get('summary') or json.dumps(t))[:300].replace('\n', ' '))
    json.dump(out, open(W + 'rsseo_pending.json', 'w'))
elif mode == 'confirm':
    for name in ('update', 'insert'):
        t = post(name, pend[name]['confirm'])
        print(name, json.dumps(t)[:500])
