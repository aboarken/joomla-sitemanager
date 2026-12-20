import json, subprocess, sys, time, concurrent.futures as cf
B = '/tmp/claude-0/s/203032586177/scratchpad/'; W = B + 'work/'
todo = json.load(open(W + 'redir_todo2.json'))
def one(kv):
    old, new = kv
    a = json.dumps({'data': {'old_url': old, 'new_url': 'https://www.tis.edu.sa' + new, 'published': 1, 'header': 301, 'comment': 'Old About link to new About page (2026-12)'}})
    for _ in range(6):
        try:
            time.sleep(0.55)
            d = json.loads(subprocess.run([B + 'smw.sh', 'redirects_create', a], capture_output=True, text=True, timeout=90).stdout)
            if (d.get('error') or {}).get('code') == -32001: time.sleep(20); continue
            return old, d.get('ok'), (d.get('data') or {}).get('id') if d.get('ok') else (d.get('error') or {}).get('code')
        except Exception as e: err = str(e)[:80]
    return old, False, err
res = []
with cf.ThreadPoolExecutor(1) as ex:
    for i, r in enumerate(ex.map(one, todo)):
        res.append(r)
        if i % 100 == 0: print(i, r, flush=True)
json.dump(res, open(W + 'redir_done2.json', 'w'))
print('ok', sum(1 for r in res if r[1]), 'failed', [r for r in res if not r[1]][:20])
