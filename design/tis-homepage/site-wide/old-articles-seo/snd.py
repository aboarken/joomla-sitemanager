import sys,json
sys.path.insert(0,'/tmp/claude-0/s/203032586177/scratchpad/work/wm');sys.path.insert(0,'.')
from lib import call
import plan
if sys.argv[1]=='dry':
    for k,s in plan.SQL.items():
        r=call('db_execute',{'sql':s,'dry_run':True});print(k,len(s),r.get('ok'),(r.get('error') or {}).get('message'),json.dumps(r.get('data'))[:220])
if sys.argv[1]=='art':
    go=sys.argv[2]=='go'
    for a in plan.A:
        if a['id'] in plan.N or a['id'] in plan.FIX:
            d={'metadesc':a['desc']}
            if a['id'] in plan.N: d.update(title=a['t'],alias=a['alias'],metakey=a['k'])
            r=call('content_articles_update',{'id':a['id'],'data':d,**({} if go else {'dry_run':True})});print(a['id'],r.get('ok'),(r.get('error') or {}).get('message'),'' if go else sorted((r.get('data') or {}).get('changes',{})))
if sys.argv[1]=='ask':
    o={}
    for k,s in plan.SQL.items():
        r=call('db_execute',{'sql':s});o[k]={'sql':s,'code':r.get('confirm_code') or ((r.get('error') or {}).get('details') or {}).get('confirm_code'),'id':r.get('approval_id'),'exp':r.get('expires_at')};print(k,o[k]['id'],o[k]['exp'],bool(o[k]['code']))
    json.dump(o,open('ask.json','w'))
