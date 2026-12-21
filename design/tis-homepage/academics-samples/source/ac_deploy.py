"""ac_deploy.py <page> <design>: create (first time) or update the sample page on www. IDs kept in ac_ids.json."""
import json, sys, subprocess, os
B = '/tmp/claude-0/s/203032586177/scratchpad/'; W = B + 'work/'
page, d = sys.argv[1:3]
TITLE = {'curriculum': 'Curriculum', 'exams': 'Examinations', 'life': 'Student Life', 'resources': 'Academic Resources'}[page]
ids = json.load(open(W + 'ac_ids.json')) if os.path.exists(W + 'ac_ids.json') else {}
key = page + d; out = B + f'out/ac{page[0]}{d}/'
c = json.load(open(out + 'content.json')); css = open(out + 'page.css').read()
if key in ids: name, args = 'pages_update', {"builder": "sppagebuilder", "id": ids[key], "data": {"content": c, "css": css}}
else: name, args = 'pages_create', {"builder": "sppagebuilder", "data": {"title": f'{TITLE} – Sample {d.upper()}', "content": c, "css": css, "published": 1, "language": "*", "access": 1}}
json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": name, "arguments": args}}, open(W + 'req_ac.json', 'w'), ensure_ascii=False)
tok = open(B + '.smtok_www').read().strip()
r = subprocess.run(['curl', '-s', '-m', '120', '-X', 'POST', 'https://www.tis.edu.sa/api/v1/sitemanager/mcp', '-H', 'Content-Type: application/json',
                    '-H', 'Accept: application/json, text/event-stream', '-H', 'Authorization: Bearer ' + tok, '--data-binary', '@' + W + 'req_ac.json'], capture_output=True, text=True).stdout
res = json.loads(json.loads(r)['result']['content'][0]['text'])
if res.get('ok') and key not in ids: ids[key] = res['data']['id']; json.dump(ids, open(W + 'ac_ids.json', 'w'))
print(key, name, res.get('ok'), ids.get(key), res.get('error'))
