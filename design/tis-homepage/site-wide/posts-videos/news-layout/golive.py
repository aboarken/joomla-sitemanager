"""Posts (page 6) and Videos (page 3) in the News layout: feeds.css replaces videos.css + posts.css in styles 20 and 23; two more heading blocks per page."""
import json,copy
S='/tmp/claude-0/s/203032586177/scratchpad/';G=S+'work/pv/nl/';P=lambda c:json.loads(c) if isinstance(c,str) else c
def req(tool,args,f): json.dump({"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":tool,"arguments":args}},open(f,'w'),ensure_ascii=False)
n=lambda x:x.replace('\r\n','\n').strip()
css=open(G+'feeds.css').read().strip();old2=n(open(S+'work/pv/go/videos.css').read())+'\n'+n(open(S+'work/pv/gp/posts.css').read())
for i in (20,23):
    t=json.load(open(G+f'style{i}.json'))['data'];t=t.get('item',t);old=P(t['params'])['custom_css'];k=old.index('/* YouTube videos (YouTubeR')
    assert n(old[k:])==old2,('css edited since',i)
    new=old[:k]+css.replace('\n','\r\n' if '\r\n' in old else '\n')
    req('templates_styles_update',{"id":i,"data":{"params":{"custom_css":new}}},S+f'reqts{i}.json');print(i,len(old),'->',len(new))
for pid,name,code in ((3,'Videos','[mx_youtuber type="channel" id="UC70fGDkY2bRxTdjfxssCFJw" size="standard" rows="19" display="header,title,date,channel,description,meta,duration"]'),(6,'Posts','[ingallery id="1"]')):
    c=P(json.load(open(G+f'p{pid}_before.json'))['data']['content']);a=c[0]['columns'][0]['addons']
    assert len(c)==1 and [x['name'] for x in a]==['text_block','raw_html'] and c[0]['settings']['class']=='tis-'+name.lower(),pid
    a[1]['settings']['html']=code;more=[]
    for k,(kick,title,cl) in enumerate((('From Our Schools','More '+name,'is-more'),(name+' Archive','Earlier '+name,'is-archive')),1):
        t=copy.deepcopy(a[0]);t['id']=a[0]['id']+k;t['settings'].update(admin_label='Heading: '+title,text=f'<p class="tis-feed-kick">{kick}</p>\n<h2 class="tis-feed-h {cl}">{title}</h2>');more.append(t)
    a+=more;assert len({x['id'] for x in a})==4
    req('pages_update',{"builder":"sppagebuilder","id":pid,"data":{"content":c}},S+f'work/req_{pid}.json');print(pid,[x['name'] for x in a])
