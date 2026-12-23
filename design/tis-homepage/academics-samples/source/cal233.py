import json,copy
W='/tmp/claude-0/s/203032586177/scratchpad/work/'
d=json.load(open(W+'g233.json'))['data'];c=d['content'];c=json.loads(c) if isinstance(c,str) else c
URL='/academics/downloads/calendars'
G={x['settings']['id']:x for x in c}
old=G['academic-calendars'];on=G['online-resources']
c=[x for x in c if x is not old]
# next section takes the removed one's place: white, photo on the left, number 05
for k in ('class','background_color','background_type'):
    if k in old['settings']: on['settings'][k]=old['settings'][k]
    else: on['settings'].pop(k,None)
print('old col order',[x['settings'].get('class') for x in old['columns']],old.get('layout'))
pic=[x for x in on['columns'] if 'ts-g-pic' in x['settings'].get('class','')];txt=[x for x in on['columns'] if x not in pic]
on['columns']=pic+txt if 'ts-g-pic' in old['columns'][0]['settings'].get('class','') else txt+pic
if old.get('layout'): on['layout']=old['layout']
n={'num':0,'btn':0,'txt':0,'nav':0}
def walk(x):
    if isinstance(x,dict):
        s=x.get('settings')
        if x.get('name')=='text_block' and s.get('class')=='ts-g-numw': s['text']=s['text'].replace('06','05');n['num']+=1
        if x.get('name')=='text_block' and s.get('class')=='tis-t':
            t=s['text'].replace('Sign in with your school account.</p>','Sign in with your school account. Our academic calendars are open to everyone.</p>');n['txt']+=t!=s['text'];s['text']=t
        if x.get('name')=='button_group':
            it=s['sp_button_group_item'];b=copy.deepcopy(it[1]);b['title']='Academic Calendars';b['url'].update(url=URL,new_tab=False,noopener=False);it.append(b);n['btn']+=1
        for v in x.values(): walk(v)
    elif isinstance(x,list): [walk(v) for v in x]
walk(on['columns'])
s=json.dumps(c,ensure_ascii=False)
li='<li><a href=\\"#academic-calendars\\">Academic Calendars</a></li>'
n['nav']=s.count(li);s=s.replace(li,'')
n['links']=s.count('#academic-calendars');s=s.replace('#academic-calendars',URL)
print(n);c=json.loads(s)
json.dump({"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"pages_update","arguments":{"builder":"sppagebuilder","id":233,"data":{"content":c,"css":d['css']}}}},open(W+'req_233.json','w'),ensure_ascii=False)
