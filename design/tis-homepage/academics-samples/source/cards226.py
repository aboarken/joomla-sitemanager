"""Curriculum (www page 226): Our Schools as four photo cards, two in a row. python3 cards226.py"""
import json
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'; P = lambda c: json.loads(c) if isinstance(c, str) else c
n = lambda x: json.dumps(x, sort_keys=True, ensure_ascii=False).replace('"title_font_style": []', '"title_font_style": {}')
d = json.load(open(W + 'bk_p226_before_cards.json'))['data']; c = P(d['content']); b = json.load(open(W + 'bk_p226_before_photos.json'))['data']
print('edited since my last save:', n(c) != n(P(b['content'])) or d['css'].strip() != b['css'].strip())
s = next(x for x in c if x['settings'].get('id') == 'stages'); k = s['columns']; assert len(k) == 13
w = {'xl': '50%', 'lg': '50%', 'md': '50%', 'sm': '100%', 'xs': '100%'}; out = [k[0]]
for i in range(4):
    a, m, f = k[1 + 3 * i:4 + 3 * i]
    a['addons'] = a['addons'] + m['addons'] + f['addons']; a['class_name'] = 'col-md-6'; a['width'] = dict(w); a['settings']['width'] = dict(w); a['settings']['class'] = 'r8-card'; out.append(a)
s['columns'] = out; s['layout'] = '12,6,6,6,6'; s['settings']['class'] += ' r8'
json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": "pages_update", "arguments": {"builder": "sppagebuilder", "id": 226, "data": {"content": c, "css": d['css'].rstrip() + '\n' + open(W + 'cards226.css').read()}}}}, open(W + 'req_226.json', 'w'), ensure_ascii=False)
