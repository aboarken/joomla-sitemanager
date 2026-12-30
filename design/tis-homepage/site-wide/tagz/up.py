import json,sys
sys.path.insert(0,'/tmp/claude-0/s/203032586177/scratchpad/work/wm');sys.path.insert(0,'/tmp/claude-0/s/203032586177/scratchpad/work/tz')
from lib import call
from rd import tz
S='/tmp/claude-0/s/203032586177/scratchpad/work/tz/'
q=lambda s:"'"+s.replace('\\','\\\\').replace("'","''")+"'"
L=[599,530,531,532,533,534,535,537,538,247]
def sql():
    P=[];B={int(r['component_id']):r for r in tz() if r['component_type']=='content'};O={int(r['component_id']):r for r in json.load(open(S+'before.json')) if r['component_type']=='content'}
    for i in L:
        r=B[i];assert i==599 or r['m']==O[i]['m'],i;p=json.loads(r['params']);d=json.load(open(S+f'a/{i}.json'))['metadesc'].strip();p['fb_description']=p['twitter_description']=d
        if i==599: v='images/multimedia/achievements/alma-hawwa-digital-sat-results-2026.jpg';p['fb_image']=p['twitter_image']=v
        P.append((r['id'],json.dumps(p,separators=(',',':'))));
    return "UPDATE #__tagz SET lock_tag = 1, params = CASE id "+' '.join(f"WHEN {a} THEN {q(b)}" for a,b in P)+f" ELSE params END WHERE id IN ({','.join(str(a) for a,_ in P)})",P
if __name__=='__main__':
    s,P=sql();r=call('db_execute',{'sql':s,'dry_run':True});print(r.get('ok'),(r.get('error')or{}).get('message'),(r.get('data')or{}).get('affected_rows'))
    if sys.argv[1]=='ask' and r.get('ok'):
        d=call('db_execute',{'sql':s});open(S+'sent.sql','w').write(s);json.dump(P,open(S+'sent.json','w'));json.dump(d,open(S+'ask.json','w'));print(d.get('approval_id'),d.get('expires_at'))
