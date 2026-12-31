import sys,json
sys.path.insert(0,'/tmp/claude-0/s/203032586177/scratchpad/work/wm')
from lib import call
J=json.load(open('images.json'));go=sys.argv[1]=='go'
for i,im in J.items():
    full={'imgclass_intro':'','float_intro':'','image_intro_caption':'','imgclass_fulltext':'','float_fulltext':'','image_fulltext_caption':'',**im}
    a={'id':int(i),'data':{'images':full}}
    if not go: a['dry_run']=True
    r=call('content_articles_update',a);print(i,r.get('ok'),(r.get('error') or {}).get('message'),'' if go else json.dumps(r.get('data'))[:260])
