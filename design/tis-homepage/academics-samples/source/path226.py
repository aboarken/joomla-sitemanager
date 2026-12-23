"""Page 226: British + American sections -> page 214's side-by-side 'pathways' section."""
import json,re,copy
W='/tmp/claude-0/s/203032586177/scratchpad/work/'
L=lambda i:json.load(open(W+f'h{i}.json'))['data']
C=lambda d:json.loads(d['content']) if isinstance(d['content'],str) else d['content']
a,b=L(214),L(226);cb=C(b);I=[x['settings'].get('id') for x in cb]
new=copy.deepcopy(next(x for x in C(a) if x['settings'].get('id')=='pathways'))
s=new['settings'];s['class']+=' tr-slant x2-path';s['background_type']='color';s['background_color']='#eef4f0'
i=I.index('british-programme');cb[i:i+2]=[new]
ch=next(x for x in cb if x['settings'].get('id')=='character')['settings']      # white again, so it alternates with the green pathways
ch['background_color']='#ffffff';ch['class']+=' ts-slant-white'
up=next(x for x in cb if x['settings'].get('id')=='upper-secondary');n0=json.dumps(up).count('ts-tip-w')
for c in up['columns']: c['addons']=[z for z in c['addons'] if z['settings'].get('class')!='ts-tip-w']   # same sentence opens the pathways section
t=json.dumps(cb,ensure_ascii=False)
A='<li><a href=\\"#british-programme\\">British Programme</a></li>';B='<li><a href=\\"#american-programme\\">American Programme</a></li>'
print('nav',t.count(A),t.count(B),'tip',n0)
t=t.replace(A,'<li><a href=\\"#pathways\\">Senior Pathways</a></li>').replace(B,'')
print('other links',re.findall(r'.{0,40}#(?:british|american)-programme',t));t=re.sub(r'#(british|american)-programme','#pathways',t)
cb=json.loads(t);css=b['css'].rstrip()+"\n/* pathways side by side on green; character white below it */\n.sp-page-builder .x2-path .ac-path-b p{margin:0 0 14px!important}\n.sp-page-builder .x2-path .ac-path-b p.ac-sub{margin:20px 0 10px!important}\n.sp-page-builder .x2-path .ac-path-b ul{margin-bottom:20px!important}\n.sp-page-builder .x2-path .ac-path-b p:last-child{margin-bottom:0!important}\n@media (min-width:992px){.sp-page-builder .x2-path .sppb-row{align-items:stretch!important}.sp-page-builder .x2-path :is([class*=sppb-col-],.sppb-column,.sppb-column-addons,.sppb-addon-wrapper):has(.ac-path){display:flex!important;flex-direction:column;flex-grow:1}.sp-page-builder .x2-path .sppb-addon-wrapper:has(.ac-path) :has(.ac-path),.sp-page-builder .x2-path .ac-path{flex:1 1 auto;display:flex;flex-direction:column}.sp-page-builder .x2-path .ac-path-b{flex:1 1 auto}}\n.sp-page-builder #upper-secondary .ts-chips{margin-top:18px!important}\n.sp-page-builder .sppb-section.x2-path{padding-bottom:calc(var(--tis-slant) + 80px)!important}\n.sp-page-builder .sppb-section#join-our-community::before{background:#fff}\n"
json.dump({"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"pages_update","arguments":{"builder":"sppagebuilder","id":226,"data":{"content":cb,"css":css}}}},open(W+'req_226.json','w'),ensure_ascii=False)
print([x['settings'].get('id') for x in cb])
