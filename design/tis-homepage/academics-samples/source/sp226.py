"""Page 226: less white space above and below the character section."""
import json
W='/tmp/claude-0/s/203032586177/scratchpad/work/'
d=json.load(open(W+'g226c.json'))['data'];c=json.loads(d['content']) if isinstance(d['content'],str) else d['content']
r=json.load(open(W+'req_226.json'))['params']['arguments']['data']
n=lambda x:json.dumps(x,sort_keys=True,ensure_ascii=False).replace('"title_font_style": []','"title_font_style": {}')
print('user edits since last save:',n(c)!=n(r['content']) or d['css'].strip()!=r['css'].strip())
M='/* character: tighter top and bottom */'
css=d['css'].split(M)[0].rstrip()+'\n'+M+"\n.sp-page-builder .sppb-section.x2-char.tr-slant{padding-top:44px!important;padding-bottom:calc(var(--tis-slant) + 34px)!important}\n@media (max-width:767px){.sp-page-builder .sppb-section.x2-char.tr-slant{padding-top:36px!important;padding-bottom:calc(var(--tis-slant) + 28px)!important}}\n"
json.dump({"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"pages_update","arguments":{"builder":"sppagebuilder","id":226,"data":{"content":c,"css":css}}}},open(W+'req_226.json','w'),ensure_ascii=False)
