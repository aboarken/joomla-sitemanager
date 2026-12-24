"""Examinations (www page 227): the At a Glance squares become the page-links bar used on School Policies. python3 bar227.py"""
import sys, json, re
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
sys.argv = ['ac_build.py', 'exams', 'd']
exec(compile(open(W + 'ac_build.py').read().split('# ------------------------------------------------------------------ build')[0], 'ac', 'exec'))
d = json.load(open(W + 'bk_p227_before_bar.json'))['data']; c = d['content']; c = json.loads(c) if isinstance(c, str) else c
i = next(n for n, x in enumerate(c) if x['settings'].get('id') == 'at-a-glance')
bar = chap([('cambridge-checkpoint', 'Cambridge Checkpoint'), ('igcse-and-a-levels', 'IGCSEs &amp; A Levels'), ('sat', 'SAT'), ('map', 'MAP Growth'), ('delf', 'DELF')])
bar['settings']['id'] = 'page-links'; c[i] = bar
s = json.dumps(c, ensure_ascii=False); print('links to old section:', s.count('#at-a-glance')); s = s.replace('#at-a-glance', '#cambridge-checkpoint')
assert s.count('<p>Assessment</p>') == 1; s = s.replace('<p>Assessment</p>', '<p>Assessment · Grades K–8</p>')
for k in ('Grades K', 'K–8', 'K-8'): print(k, k in s)
c = json.loads(s)
nx = c[i + 1]['settings']; print(nx['id'], nx['class']); nx['class'] = nx['class'].replace(' tr-slant ts-slant-white', '')
json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": "pages_update", "arguments": {"builder": "sppagebuilder", "id": 227, "data": {"content": c, "css": d['css']}}}}, open(W + 'req_227.json', 'w'), ensure_ascii=False)
print([x['settings'].get('id') for x in c])
