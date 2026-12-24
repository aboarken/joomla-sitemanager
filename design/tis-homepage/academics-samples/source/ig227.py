"""Examinations (www page 227): IGCSEs and A Levels photo -> Cambridge achievers. python3 ig227.py"""
import json, base64, subprocess
B = '/tmp/claude-0/s/203032586177/scratchpad/'; W = B + 'work/'; F = 'images/academics/exams-cambridge-achievers.jpg'
P = lambda c: json.loads(c) if isinstance(c, str) else c
n_ = lambda x: json.dumps(x, sort_keys=True, ensure_ascii=False).replace('"title_font_style": []', '"title_font_style": {}')
d = json.load(open(W + 'bk_p227_before_igcse.json'))['data']; c = P(d['content']); r = json.load(open(W + 'req_227.json'))['params']['arguments']['data']
print('user edits since last save:', n_(c) != n_(P(r['content'])) or d['css'].strip() != r['css'].strip())
def call(name, args, f): json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": name, "arguments": args}}, open(f, 'w'), ensure_ascii=False)
call('files_write', {"path": F, "content": base64.b64encode(open(W + 'exams227/exams-cambridge-achievers.jpg', 'rb').read()).decode(), "encoding": "base64"}, W + 'req_pic.json')
o = subprocess.run(['curl', '-s', '-m', '40', '-X', 'POST', 'https://www.tis.edu.sa/api/v1/sitemanager/mcp', '-H', 'Content-Type: application/json', '-H', 'Accept: application/json, text/event-stream', '-H', 'Authorization: Bearer ' + open(B + '.smtok_www').read().strip(), '--data-binary', '@' + W + 'req_pic.json'], capture_output=True, text=True).stdout
q = json.loads(json.loads(o)['result']['content'][0]['text']); print('upload', q.get('ok'), q.get('error')); assert q.get('ok')
s = next(x for x in c if x['settings'].get('id') == 'igcse-and-a-levels'); hits = 0
def walk(x):
    global hits
    if isinstance(x, dict):
        if x.get('name') == 'image':
            t = x['settings']; ks = [k for k in t if 'about-51' in json.dumps(t[k])]; print('image fields', ks, {k: v for k, v in t.items() if 'alt' in k})
            for k in ks: t[k] = json.loads(json.dumps(t[k]).replace('images/about/about-51.jpg', F).replace('"height": 1000', '"height": 899').replace('"width": 1500', '"width": 1200'))
            A = 'Students holding their certificates at an awards event for Cambridge exam achievers'
            if isinstance(t.get('image'), dict) and 'alt' in t['image']: t['image']['alt'] = A
            if 'alt_text' in t: t['alt_text'] = A
            hits += 1
        for v in list(x.values()): walk(v)
    elif isinstance(x, list): [walk(v) for v in x]
walk(s); assert hits == 1 and 'about-51' not in json.dumps(s)
call('pages_update', {"builder": "sppagebuilder", "id": 227, "data": {"content": c, "css": d['css']}}, W + 'req_227.json')
