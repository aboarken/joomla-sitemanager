"""Curriculum (www page 226): photos on the two pathway cards and a row of three in the character section. python3 photos226.py [up]"""
import sys, json, base64, subprocess
B = '/tmp/claude-0/s/203032586177/scratchpad/'; W = B + 'work/'; UP = 'up' in sys.argv
sys.argv = ['ac_build.py', 'curriculum', 'd']
exec(compile(open(W + 'ac_build.py').read().split('# ------------------------------------------------------------------ build')[0], 'ac', 'exec'))
P_ = lambda c: json.loads(c) if isinstance(c, str) else c
n_ = lambda x: json.dumps(x, sort_keys=True, ensure_ascii=False).replace('"title_font_style": []', '"title_font_style": {}')
if UP:
    for n in ('curriculum-american-programme', 'curriculum-character-friends', 'curriculum-character-confidence', 'curriculum-character-teamwork'):
        json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": "files_write", "arguments": {"path": f"images/academics/{n}.jpg", "content": base64.b64encode(open(f'{W}cur226/{n}.jpg', 'rb').read()).decode(), "encoding": "base64"}}}, open(W + 'req_pic.json', 'w'))
        o = subprocess.run(['curl', '-s', '-m', '30', '-X', 'POST', 'https://www.tis.edu.sa/api/v1/sitemanager/mcp', '-H', 'Content-Type: application/json', '-H', 'Accept: application/json, text/event-stream', '-H', 'Authorization: Bearer ' + open(B + '.smtok_www').read().strip(), '--data-binary', '@' + W + 'req_pic.json'], capture_output=True, text=True).stdout
        q = json.loads(json.loads(o)['result']['content'][0]['text']); print(n, q.get('ok'), q.get('error')); assert q.get('ok')
d = json.load(open(W + 'bk_p226_before_photos.json'))['data']; c = P_(d['content']); r = json.load(open(W + 'req_226_nobar.json'))['params']['arguments']['data']
print('edited since my last save:', n_(c) != n_(P_(r['content'])) or d['css'].strip() != r['css'].strip())
# pathway cards
pic = lambda n, alt, w, h: f'<div class="r7-pwi"><img src="/images/academics/{n}.jpg" alt="{alt}" width="{w}" height="{h}" loading="lazy"></div>'
PC = {'British Programme': pic('exams-as-and-a-level', 'Students holding their certificates at an awards event for Cambridge exam achievers', 1240, 695),
      'American Programme': pic('curriculum-american-programme', 'Students in school uniform sitting together on the school pitch', 1300, 620)}
done = 0
def cards(x):
    global done
    if isinstance(x, dict):
        t = (x.get('settings') or {}).get('text') if isinstance(x.get('settings'), dict) else None
        if isinstance(t, str) and '<article class="r7-pw">' in t:
            a = t.split('<article class="r7-pw">'); assert len(a) == 3
            x['settings']['text'] = a[0] + ''.join('<article class="r7-pw">' + next(v for k, v in PC.items() if f'<h3>{k}</h3>' in s) + s for s in a[1:]); done += 1
        for v in list(x.values()): cards(v)
    elif isinstance(x, list): [cards(v) for v in x]
cards(c); assert done == 1
# character row
APH.update({'c1': ('images/academics/curriculum-character-friends.jpg', 'Smiling boys in school uniform standing together at a school event'),
            'c2': ('images/academics/curriculum-character-confidence.jpg', 'A boy in a top hat singing into a microphone on stage'),
            'c3': ('images/academics/curriculum-character-teamwork.jpg', 'Pupils working together on a hands-on activity with their teacher')})
W4 = R('33.333333%', '33.333333%', '33.333333%', '100%', '100%')
s = next(x for x in c if x['settings'].get('id') == 'character'); k = s['columns']; assert len(k) == 2
s['columns'] = [k[0]] + [col(K(f'cp-c{i}'), W4, [apic(f'cp-i{i}', p, 'r7-chp')], 'col-md-4', f'r7-chc r7-chw{i + 1}') for i, p in enumerate(('c1', 'c2', 'c3'))] + [k[1]]
s['layout'] = '12,4,4,4,12'; s['settings']['class'] += ' r7-chs'
json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": "pages_update", "arguments": {"builder": "sppagebuilder", "id": 226, "data": {"content": c, "css": d['css'].rstrip() + '\n' + open(W + 'photos226.css').read()}}}}, open(W + 'req_226.json', 'w'), ensure_ascii=False)
