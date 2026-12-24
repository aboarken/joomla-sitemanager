"""New feeds.css in the Custom CSS of styles 20 and 23 (replaces the previous feeds.css block at the end)."""
import json
S='/tmp/claude-0/s/203032586177/scratchpad/';G=S+'work/pv/ar/';P=lambda c:json.loads(c) if isinstance(c,str) else c
n=lambda x:x.replace('\r\n','\n').strip();css=open(G+'feeds.css').read().strip();prev=n(open(S+'work/pv/nl/feeds.css').read())
for i in (20,23):
    t=json.load(open(G+f'style{i}.json'))['data'];t=t.get('item',t);old=P(t['params'])['custom_css'];k=old.index('/* Posts (inGallery, class tis-posts)')
    assert n(old[k:])==prev,('css edited since',i)
    new=old[:k]+css.replace('\n','\r\n' if '\r\n' in old else '\n')
    json.dump({"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":'templates_styles_update',"arguments":{"id":i,"data":{"params":{"custom_css":new}}}}},open(S+f'reqts{i}.json','w'),ensure_ascii=False);print(i,len(old),'->',len(new))
