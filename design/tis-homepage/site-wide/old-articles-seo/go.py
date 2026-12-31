import sys,json,time
sys.path.insert(0,'/tmp/claude-0/s/203032586177/scratchpad/work/wm');sys.path.insert(0,'.')
from lib import call
import plan
K=json.load(open('ask.json'));done=json.load(open('done.json')) if __import__('os').path.exists('done.json') else {}
def run(k):
    if k in done: return True
    r=call('db_execute',{'sql':K[k]['sql'],'confirm':K[k]['code']});e=r.get('error') or {}
    print(k,K[k]['id'],r.get('ok'),e.get('code'),r.get('log_id'),r.get('backup_ids'),str(e.get('message') or '')[:120])
    if r.get('ok'): done[k]=[r.get('log_id'),r.get('backup_ids')];json.dump(done,open('done.json','w'))
    return r.get('ok')
if not run('tagz'): sys.exit('not approved yet')
if 'art' not in done:
    ok=[]
    for a in plan.A:
        if a['id'] in plan.N or a['id'] in plan.FIX:
            d={'metadesc':a['desc']}
            if a['id'] in plan.N: d.update(title=a['t'],alias=a['alias'],metakey=a['k'])
            r=call('content_articles_update',{'id':a['id'],'data':d});ok.append(bool(r.get('ok')));
            if not r.get('ok'): print(a['id'],r.get('error'))
    print('articles',sum(ok),len(ok))
    if all(ok): done['art']=1;json.dump(done,open('done.json','w'))
for k in('redirects_insert','redirects_update','rsseo_pages','links'): run(k)
for g in('com_sppagebuilder','page','com_content','_system','com_rsseo'): print(g,call('cache_clear',{'group':g}).get('ok'),end=' ')
