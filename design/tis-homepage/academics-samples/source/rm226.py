"""Page 226: remove the four stage cards ('our-stages')."""
import json,re
W='/tmp/claude-0/s/203032586177/scratchpad/work/'
d=json.load(open(W+'g226b.json'))['data'];c=json.loads(d['content']) if isinstance(d['content'],str) else d['content']
r=json.load(open(W+'req_226.json'))['params']['arguments']['data']
n=lambda x:json.dumps(x,sort_keys=True,ensure_ascii=False).replace('"title_font_style": []','"title_font_style": {}')
print('user edits since last save:',n(c)!=n(r['content']) or d['css'].strip()!=r['css'].strip())
k=[x for x in c if x['settings'].get('id')!='our-stages'];assert len(k)==len(c)-1
print('links to removed section:',json.dumps(k).count('#our-stages'),[x['settings'].get('id') for x in k])
json.dump({"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"pages_update","arguments":{"builder":"sppagebuilder","id":226,"data":{"content":k,"css":d['css']}}}},open(W+'req_226.json','w'),ensure_ascii=False)
