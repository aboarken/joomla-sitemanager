import json,sys,time
sys.path.insert(0,'/tmp/claude-0/s/203032586177/scratchpad/work/wm')
from lib import call
import hashlib
S='/tmp/claude-0/s/203032586177/scratchpad/work/bd/';M=json.load(open(S+'map2.json'))
q=lambda s:"'"+s.replace('\\','\\\\').replace("'","''")+"'"
def md(): return {str(r['id']):r['m'] for r in call('db_query',{'sql':f"SELECT id,MD5(content) m FROM #__sppagebuilder WHERE id IN ({','.join(M)})",'limit':200})['data']['rows']}
def new(i): return open(S+f'new/{i}.json').read()
def check(): h=md();b=[i for i in M if h[i]!=M[i]['old']];assert not b,b;print('unchanged since my copy',len(M))
if sys.argv[1]=='ask':
    check();s="UPDATE #__sppagebuilder SET content = CASE id "+' '.join(f"WHEN {i} THEN {q(new(i))}" for i in M)+f" ELSE content END WHERE id IN ({','.join(M)}) AND extension = 'com_content'"
    r=call('db_execute',{'sql':s,'dry_run':True});print(len(s),r.get('ok'),(r.get('error')or{}).get('message'),(r.get('data')or{}).get('affected_rows'))
    if r.get('ok'): d=call('db_execute',{'sql':s});open(S+'sent.sql','w').write(s);json.dump(d,open(S+'ask.json','w'));print('request',d.get('approval_id'),d.get('expires_at'))
if sys.argv[1]=='go':
    check();d=call('db_execute',{'sql':open(S+'sent.sql').read(),'confirm':json.load(open(S+'ask.json'))['confirm_code']});e=d.get('error')or{};print(d.get('ok'),e.get('code'),str(e.get('message'))[:200],d.get('log_id'),d.get('backup_ids'))
    if d.get('ok'):
        for g in('com_sppagebuilder','page','com_content'): call('cache_clear',{'group':g})
        h=md();print('saved exactly',sum(h[i]==hashlib.md5(new(i).encode()).hexdigest() for i in M),'of',len(M))
