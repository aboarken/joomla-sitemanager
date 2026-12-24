"""Gold dots behind the photos on www pages 227, 229 and 232 (page 226 had them until the user asked to remove them) (CSS only). python3 dots.py"""
import json
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
for i in (227, 229, 232):
    d = json.load(open(W + f'bk_p{i}_before_dots.json'))['data']; c = d['content']; c = json.loads(c) if isinstance(c, str) else c
    json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": "pages_update", "arguments": {"builder": "sppagebuilder", "id": i, "data": {"content": c, "css": d['css'].rstrip() + '\n' + open(W + 'dots.css').read()}}}}, open(W + f'req_{i}.json', 'w'), ensure_ascii=False)
