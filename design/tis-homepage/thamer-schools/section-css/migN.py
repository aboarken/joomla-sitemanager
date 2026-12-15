import json,re,sys
B='/tmp/claude-0/s/203032586177/scratchpad/'
PID=sys.argv[1] if len(sys.argv)>1 else '175';SRC=sys.argv[2] if len(sys.argv)>2 else 'out/v13a/content.json'
m=json.load(open(B+'mig/m%s.json'%PID));C=json.load(open(B+SRC))

def split_top(sel):
    a=[];d=0;c=''
    for ch in sel:
        if ch in '([': d+=1
        if ch in ')]': d-=1
        if ch==',' and d==0: a.append(c.strip());c=''
        else: c+=ch
    if c.strip(): a.append(c.strip())
    return a
def expand(sel):
    """Remove commas inside :is()/:where()/:has()/:not() so SP Page Builder's selector prefixing can't split them."""
    i=0
    while True:
        m=re.search(r':(is|where|has|not)\(',sel[i:])
        if not m: return [sel]
        st=i+m.start();op=i+m.end()-1;d=0
        for j in range(op,len(sel)):
            if sel[j]=='(': d+=1
            elif sel[j]==')':
                d-=1
                if d==0: break
        inner=sel[op+1:j];parts=split_top(inner)
        if len(parts)<2: i=op+1;continue
        if m.group(1)=='not':
            return expand(sel[:st]+''.join(':not(%s)'%x for x in parts)+sel[j+1:])
        out=[]
        for x in parts:
            rep=(':has(%s)'%x) if m.group(1)=='has' else (x if re.match(r'^[a-z*]',x) is None or sel[st-1:st] in (' ','>','') else ':is(%s)'%x)
            if m.group(1)!='has': rep=':is(%s)'%x
            out+=expand(sel[:st]+rep+sel[j+1:])
        return out
def fix_rule(txt):
    sel,body=txt.split('{',1)
    sels=[]
    for x in split_top(sel):
        for y in expand(x):
            if y not in sels: sels.append(y)
    return ','.join(sels)+'{'+body

esc=lambda s:re.sub(r'[^\x00-\x7e]',lambda c:'\\%x '%ord(c.group(0)) if 0xe000<=ord(c.group(0))<=0xf8ff else c.group(0),s)
def build(rules):
    used={}
    def uq(q):
        # SP Page Builder merges media blocks with the same query, which changes the cascade; give each block its own wording
        n=used.get(q,0);used[q]=n+1
        return q if n==0 else '%s and (min-width:0.%03dpx)'%(q,n)
    out=[];cur=None;buf=[];seen=[]
    for media,txt in rules:
        k=(media,txt)
        if seen and k==seen[-1]: continue   # only drop exact repeats that sit next to each other; later copies can matter for the cascade
        seen=[k]
        if media!=cur:
            if buf: out.append(('@media %s{%s}'%(uq(cur),''.join(buf))) if cur else ''.join(buf))
            cur,buf=media,[]
        buf.append(esc(fix_rule(txt))+'\n')
    if buf: out.append(('@media %s{%s}'%(uq(cur),''.join(buf))) if cur else ''.join(buf))
    return '\n'.join(out)
VARS=[]
for x in m['left']:
    mm=re.match(r'^\.sp-page-builder\{(--[^}]*)\}$',x)
    if mm and mm.group(1) not in VARS: VARS.append(mm.group(1))
varcss=''.join('#addonId{%s}\n'%v for v in VARS)
sizes={}
for r in C:
    sid=r['settings'].get('id') or ('section-id-'+r['id'])
    css=build(m['per'].get(sid,[]))
    css=varcss+css
    r['settings']['row_custom_css']=css;sizes[sid]=len(css)
allcss=' '.join(r['settings']['row_custom_css'] for r in C)
used=set(re.findall(r'animation(?:-name)?:\s*([a-z0-9-]+(?:\s*,\s*[a-z0-9-]+)*)',allcss+' '.join(m['supports'])))
names=set();[names.update(x.replace(' ','').split(',')) for x in used]
kf=[k for k in m['keyframes'] if re.match(r'@keyframes\s+([a-z0-9-]+)',k).group(1) in allcss+' '.join(m['supports'])]
left=[];[left.append(x) for x in m['left'] if x not in left and not re.match(r'^\.sp-page-builder\{--',x)]
# keep one copy of each page-level selector (first, authored form)
seenSel=set();left2=[]
for x in left:
    s=x.split('{')[0]
    if s in seenSel: continue
    seenSel.add(s);left2.append(x)
page='/* Page-level rules only: the page header over the banner, page wrapper, and the animation definitions\n   (SP Page Builder section CSS cannot hold @keyframes or @supports). Every other style is in each section\'s own CSS. */\n'+'\n'.join(left2)+'\n'+'\n'.join(kf)+'\n'+'\n'.join(m['supports'])
json.dump(C,open(B+'mig/content%s.json'%PID,'w'),ensure_ascii=False);open(B+'mig/page%s.css'%PID,'w').write(esc(page))
print(sizes);print('page css',len(page),'keyframes',[re.match(r'@keyframes\s+([a-z0-9-]+)',k).group(1) for k in kf],'left',len(left2))
