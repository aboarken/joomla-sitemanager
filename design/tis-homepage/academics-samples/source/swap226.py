"""Page 226: replace the numbered 'character' section with page 216's icon-card one, on page 226's light green."""
import json,copy
W='/tmp/claude-0/s/203032586177/scratchpad/work/'
L=lambda i:json.load(open(W+f'g{i}.json'))['data']
C=lambda d:json.loads(d['content']) if isinstance(d['content'],str) else d['content']
a,b=L(216),L(226);ca,cb=C(a),C(b)
new=copy.deepcopy(next(x for x in ca if x['settings'].get('id')=='character'))
i=next(n for n,x in enumerate(cb) if x['settings'].get('id')=='character')
s=new['settings'];s['class']+=' tr-slant x2-char';s['background_type']='color';s['background_color']='#eef4f0'
cb[i]=new
css=b['css'].rstrip()+"\n/* Thamer character cards: space under the title, clear of the slanted edge below */\n.sp-page-builder .x2-char .ac-traits{margin-top:34px!important}\n.sp-page-builder .sppb-section.x2-char{padding-bottom:calc(var(--tis-slant) + 80px)!important}\n@media (max-width:991px){.sp-page-builder .x2-char .ac-traits{margin-top:24px!important}}\n"
json.dump({"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"pages_update","arguments":{"builder":"sppagebuilder","id":226,"data":{"content":cb,"css":css}}}},open(W+'req_226.json','w'),ensure_ascii=False)
print([x['settings'].get('id') for x in cb])
