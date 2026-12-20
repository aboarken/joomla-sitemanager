import json, subprocess, time, re, sys
B = '/tmp/claude-0/s/203032586177/scratchpad/'
NB = r'(?<!images/)(?<![\w-])'
R = [(NB + r'admissions?/registration/make-an-(?:en|in)quiry(?![\w.-])', 'admissions/make-an-enquiry'),
     (NB + r'admissions?/registration/register-now(?![\w.-])', 'admissions/register-now'),
     (NB + r'admissions?/registration/tuition-fees(?![\w.-])', 'admissions/tuition-fees'),
     (NB + r'admissions?/registration/back-to-school(?![\w.-])', 'admissions/back-to-school'),
     (NB + r'admissions?/registration/entrance-exam(?![\w./-])', 'admissions/school-registration#entrance-exam'),
     (NB + r'admissions?/school-registration/(make-an-enquiry|back-to-school|register-now|tuition-fees)(?![\w.-])', r'admissions/\1'),
     (NB + r'admissions?/information/faq(?![\w.-])', 'admissions/faq'),
     (NB + r'admissions?/transportation(?:/[a-z-]+)?(?![\w.-])', 'admissions/bus-transportation'),
     (NB + r'admissions/bus-transport(?![\w.-])', 'admissions/bus-transportation'),
     (NB + r'about/information/who-we-are(?![\w.-])', 'about/thamer-schools#who-we-are'),
     (NB + r'about/information/core-values(?![\w.-])', 'about/thamer-schools#core-values'),
     (NB + r'about/information/message-from-(?:the-)?principal(?![\w.-])', 'about/thamer-schools#principal-message'),
     (NB + r'about/information/accreditations?(?![\w.-])', 'about/thamer-schools#accreditations')]
def call(t, a):
    for _ in range(6):
        time.sleep(0.6)
        json.dump({'jsonrpc': '2.0', 'id': 1, 'method': 'tools/call', 'params': {'name': t, 'arguments': a}}, open(B + 'req.json', 'w'))
        r = subprocess.run(['curl', '-s', '-m', '300', '-X', 'POST', 'https://www.tis.edu.sa/api/v1/sitemanager/mcp', '-H', 'Content-Type: application/json',
                            '-H', 'Accept: application/json, text/event-stream', '-H', 'Authorization: Bearer ' + open(B + '.smtok_www').read().strip(),
                            '--data-binary', '@' + B + 'req.json'], capture_output=True, text=True).stdout
        j = json.loads(r)
        d = j['error'] if 'error' in j else json.loads(j['result']['content'][0]['text'])
        if d.get('code') == -32001: time.sleep(20); continue
        if (d.get('error') or {}).get('code') == -32001: time.sleep(20); continue
        return d
for pid in map(int, sys.argv[1:]):
    d = call('pages_get', {'builder': 'sppagebuilder', 'id': pid}); data = d['data']
    assert isinstance(data.get('content'), (list, dict)) or len(str(data.get('content'))) > 200, 'content not loaded'
    json.dump(data, open(B + f'work/bk_urls_page{pid}.json', 'w'))
    upd = {}
    for k in ('content', 'text', 'css'):
        n = 0
        v = data.get(k)
        if not v: continue
        isj = not isinstance(v, str); s = json.dumps(v) if isj else v
        s2 = s.replace('\\\\/', '/') if isj else s.replace('\\/', '/')
        for pat, rep in R:
            s2, c = re.subn(pat, rep, s2); n += c
        if n and s2 != s: upd[k] = json.loads(s2) if isj else s2
    if not upd: print(pid, 'nothing'); continue
    r = call('pages_update', {'builder': 'sppagebuilder', 'id': pid, 'data': upd})
    print(pid, data.get('title'), 'updated', 'in', list(upd), r.get('ok'), r.get('error'))
