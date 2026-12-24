"""Examinations (www page 227): one relevant school photo per Cambridge exam, instead of the logos and the two section photos."""
import json, re, base64, subprocess, sys
B = '/tmp/claude-0/s/203032586177/scratchpad/'; W = B + 'work/'
def call(name, args, f):
    json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": name, "arguments": args}}, open(f, 'w'), ensure_ascii=False)
PICS = [('Primary.png', 'exams-primary-checkpoint', 'Primary pupils sitting at their desks in a classroom'),
        ('Secondary.png', 'exams-secondary-checkpoint', 'Students reading and writing quietly in the library while a teacher supervises'),
        ('IGCSE.png', 'exams-igcse', 'Senior students in lab coats in the school science laboratory'),
        ('ASandA.png', 'exams-as-and-a-level', 'Students holding their certificates at an awards event for Cambridge exam achievers')]
if 'up' in sys.argv:
    tok = open(B + '.smtok_www').read().strip()
    for _, n, _a in PICS:
        call('files_write', {"path": f"images/academics/{n}.jpg", "content": base64.b64encode(open(f'{W}exams227/{n}.jpg', 'rb').read()).decode(), "encoding": "base64"}, W + 'req_pic.json')
        r = subprocess.run(['curl', '-s', '-m', '40', '-X', 'POST', 'https://www.tis.edu.sa/api/v1/sitemanager/mcp', '-H', 'Content-Type: application/json', '-H', 'Accept: application/json, text/event-stream', '-H', 'Authorization: Bearer ' + tok, '--data-binary', '@' + W + 'req_pic.json'], capture_output=True, text=True).stdout
        try: q = json.loads(json.loads(r)['result']['content'][0]['text']); print(n, q.get('ok'), q.get('error'))
        except Exception: print(n, r[:300])
d = json.load(open(W + 'bk_p227_before_pics.json'))['data']; P = lambda c: json.loads(c) if isinstance(c, str) else c; c = P(d['content'])
r = json.load(open(W + 'req_227.json'))['params']['arguments']['data']
n_ = lambda x: json.dumps(x, sort_keys=True, ensure_ascii=False).replace('"title_font_style": []', '"title_font_style": {}')
print('user edits since last save:', n_(c) != n_(P(r['content'])) or d['css'].strip() != r['css'].strip())
done = 0
def walk(x):
    global done
    if isinstance(x, dict):
        t = x.get('text')
        if isinstance(t, str) and 'x2-logo' in t:
            for old, n, alt in PICS:
                t, k = re.subn(r'<div class="x2-logo"><img src="/images/old/Academics/' + re.escape(old) + r'".*?</div>', f'<div class="x2-cp"><img src="/images/academics/{n}.jpg" alt="{alt}" width="1240" height="695" loading="lazy"></div>', t); done += k
            x['text'] = t
        for v in x.values(): walk(v)
    elif isinstance(x, list): [walk(v) for v in x]
for x in c:
    if x['settings'].get('id') in ('cambridge-checkpoint', 'igcse-and-a-levels'):
        walk(x); k = x['columns']; assert len(k) == 3 and 'x2-photo' in json.dumps(k[1])
        for a in ('width', 'class_name'): k[0][a] = json.loads(json.dumps(k[2][a]))
        k[0]['settings']['width'] = json.loads(json.dumps(k[2]['settings']['width']))
        del k[1]; x['layout'] = '12,12'; x['settings']['class'] += ' x2-pics'
assert done == 4
call('pages_update', {"builder": "sppagebuilder", "id": 227, "data": {"content": c, "css": d['css'].rstrip() + '\n' + open(W + 'pics227.css').read()}}, W + 'req_227.json')
