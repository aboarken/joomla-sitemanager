import sys,json,time
sys.path.insert(0,'/tmp/claude-0/s/203032586177/scratchpad/work/na');sys.path.insert(0,'/tmp/claude-0/s/203032586177/scratchpad/work/wm')
from lib import call
from rd import read,IDS
import glob
B='/tmp/claude-0/s/203032586177/scratchpad/work/ba/';NA='/tmp/claude-0/s/203032586177/scratchpad/work/na/'
BA=sorted(int(f.split('/')[-1].split('.')[0]) for f in glob.glob(B+'orig/*.full.json'));NW=[i for i in IDS if 'tis-soc' in open(B+f'new/{i}.json').read()]
ids=BA+NW;was=lambda i:open(NA+f'new/{i}.json').read() if i in IDS else json.load(open(B+f'orig/{i}.full.json'))['content']
q=lambda s:"'"+s.replace('\\','\\\\').replace("'","''")+"'"
def sql(L): return "UPDATE #__sppagebuilder SET content = CASE id "+' '.join(f"WHEN {i} THEN {q(open(B+f'new/{i}.json').read())}" for i in L)+f" ELSE content END WHERE id IN ({','.join(map(str,L))}) AND extension = 'com_content'"
def check(L):
    for i in L:
        r=read(i);assert r['ok'] and r['content']==was(i),('changed meanwhile',i)
    print('unchanged since my copy:',len(L))
if __name__=='__main__':
    m=sys.argv[1]
    if m in('dry','ask'):
        if m=='dry': check(ids);print('blog+achievements',BA,'\nnews embeds',NW)
        s=sql(ids);print('sql',len(s));d=call('db_execute',{'sql':s}|({'dry_run':True} if m=='dry' else {}))
        if m=='ask': open(B+'sent.sql','w').write(s);json.dump(d,open(B+'ask.json','w'));print(d.get('approval_id'),d.get('expires_at'),(d.get('error')or{}).get('code'))
        else: print(d.get('ok'),(d.get('error')or{}).get('message') or [ (k,v) for k,v in d['data'].items() if k not in('sql','rows','before','sample')][:6].__repr__()[:400])
    if m=='go':
        check(ids);s=open(B+'sent.sql').read();c=json.load(open(B+'ask.json'))['confirm_code']
        for t in range(4):
            d=call('db_execute',{'sql':s,'confirm':c});e=d.get('error')or{};print(d.get('ok'),e.get('code'),str(e.get('message'))[:200],d.get('backup_ids'),d.get('log_id'),(d.get('data')or{}).get('affected_rows'))
            if d.get('ok') or e.get('code')!='approval_pending': break
            time.sleep(12)
        if d.get('ok'):
            for g in('com_sppagebuilder','page','com_content'): call('cache_clear',{'group':g})
            print('saved exactly:',sum(read(i)['content']==open(B+f'new/{i}.json').read() for i in ids),'of',len(ids))
