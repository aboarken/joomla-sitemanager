"""Videos (www page 3): section class tis-videos, heading, larger pictures; CSS into Custom CSS of styles 20 and 23."""
import json,copy
S='/tmp/claude-0/s/203032586177/scratchpad/';G=S+'work/pv/go/';P=lambda c:json.loads(c) if isinstance(c,str) else c
def req(tool,args,f): json.dump({"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":tool,"arguments":args}},open(f,'w'),ensure_ascii=False)
css=open(G+'videos.css').read().rstrip()
for i in (20,23):
    t=json.load(open(G+f'style{i}.json'))['data'];t=t.get('item',t);old=P(t['params'])['custom_css']
    assert 'tis-videos' not in old
    new=old.rstrip()+('\r\n' if '\r\n' in old else '\n')+css.replace('\n','\r\n' if '\r\n' in old else '\n')
    req('templates_styles_update',{"id":i,"data":{"params":{"custom_css":new}}},S+f'reqts{i}.json');print(i,len(old),'->',len(new))
d=json.load(open(G+'p3_before.json'))['data'];c=P(d['content']);s=c[0];s['settings']['class']='tis-videos'
col=s['columns'][0];a=col['addons'][0]
def find(x):
    if isinstance(x,list): return next((r for y in x if (r:=find(y))),None)
    if isinstance(x,dict): return x if x.get('name')=='text_block' else next((r for y in x.values() if (r:=find(y))),None)
t=copy.deepcopy(find(P(json.load(open(S+'work/bk_p226_before_cards.json'))['data']['content'])))
t['id']=1596075384460
t['settings']={k:v for k,v in t['settings'].items() if k in('admin_label','title','heading_selector')}
t['settings'].update(admin_label='Heading',text='<p class="tis-feed-kick">From Our YouTube Channel</p>\n<h1 class="tis-feed-h">Latest Videos</h1>')
assert a['settings']['html']=='[mx_youtuber type="channel" id="UC70fGDkY2bRxTdjfxssCFJw"]'
a['settings']['html']='[mx_youtuber type="channel" id="UC70fGDkY2bRxTdjfxssCFJw" size="standard"]'
col['addons']=[t,a];json.dump(c,open(G+'p3_new.json','w'),ensure_ascii=False)
req('pages_update',{"builder":"sppagebuilder","id":3,"data":{"content":c}},S+'work/req_3.json')
