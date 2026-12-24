"""Curriculum (www page 226): take Character out of the links bar. python3 nochar226.py"""
import json
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'; P = lambda c: json.loads(c) if isinstance(c, str) else c
n = lambda x: json.dumps(x, sort_keys=True, ensure_ascii=False).replace('"title_font_style": []', '"title_font_style": {}')
d = json.load(open(W + 'bk_p226_before_nochar.json'))['data']; r = json.load(open(W + 'req_226.json'))['params']['arguments']['data']; c = P(d['content'])
print('edited since my last save:', n(c) != n(P(r['content'])) or d['css'].strip() != r['css'].strip())
s = json.dumps(c, ensure_ascii=False); a = '<li><a href=\\"#character\\">Character</a></li>'; assert s.count(a) == 1
json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": "pages_update", "arguments": {"builder": "sppagebuilder", "id": 226, "data": {"content": json.loads(s.replace(a, '')), "css": d['css']}}}}, open(W + 'req_226.json', 'w'), ensure_ascii=False)
