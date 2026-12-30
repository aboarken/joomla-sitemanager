import sys,json,copy,glob,re,hashlib
for p in('/tmp/claude-0/s/203032586177/scratchpad/work/na','/tmp/claude-0/s/203032586177/scratchpad/work/wm','/tmp/claude-0/s/203032586177/scratchpad/work/ti'): sys.path.insert(0,p)
import tf;from lib import call;from titles import T
S='/tmp/claude-0/s/203032586177/scratchpad/work/ti/';BA='/tmp/claude-0/s/203032586177/scratchpad/work/ba/'
R=call('db_query',{'sql':"SELECT id,view_id,MD5(content) m FROM #__sppagebuilder WHERE extension='com_content' AND view_id>0",'limit':300})['data']['rows'];V={int(r['view_id']):r for r in R}
HD=json.load(open(BA+'new/sat.json'))[0]['columns'][0]['addons'][0];assert HD['settings']['class']=='tis-n-h tis-n-h0'
NA='/tmp/claude-0/s/203032586177/scratchpad/work/na/new/';M={}
for v,t in T.items():
    i=int(V[v]['id']);c=[f for f in (BA+f'new/{i}.json',BA+f'new/old{v}.json',NA+f'{i}.json') if glob.glob(f)]
    f=[f for f in c if hashlib.md5(open(f).read().encode()).hexdigest()==V[v]['m']];assert f,(v,i,c)
    o=json.loads(open(f[0]).read());n=copy.deepcopy(o);hit=0
    for r in n:
        for k in r['columns']:
            for j,a in enumerate(k.get('addons',[])):
                if not hit and 'tis-n-lead' in str(a.get('settings',{}).get('class')):
                    h=copy.deepcopy(HD);h['id']=tf.uid(f'title-{v}');h['settings']['title']=t;k['addons'].insert(j,h);hit=1;break
    assert hit,v
    H=[a['settings']['title'].lower() for r in o for k in r['columns'] for a in k.get('addons',[]) if a.get('name')=='heading'];assert t.lower() not in H,(v,t)
    s=json.dumps(n,separators=(',',':'));assert s.isascii();open(S+f'new/{i}.json','w').write(s);M[i]={'view':v,'old':V[v]['m'],'src':f[0]}
json.dump(M,open(S+'map.json','w'));print(len(M),'layouts with a title; longest',max(map(len,T.values())),'unique',len(set(T.values())))
