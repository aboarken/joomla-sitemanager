import json,re,html,hashlib,os
S='/tmp/claude-0/s/203032586177/scratchpad/work/bd/';M=json.load(open(S+'map.json'))
K={};v=None
for l in open(S+'key.txt'):
    l=l.rstrip('\n')
    if l[:1]=='#': v=l[1:];K[v]={}
    elif l: n,p=l.split(' ',1);K[v][int(n)]=p.split(';')
plain=lambda s:re.sub(r'\s+',' ',html.unescape(re.sub('<[^>]+>','',s))).strip()
bad=[];done=0;used=0;ch=tot=0
def rx(p):
    o=''
    for c in p:
        o+= r'(?:\s|&nbsp;|\u00a0)+' if c==' ' else r"(?:'|’|&#0?39;|&rsquo;)" if c=="'" else r'(?:&amp;|&)' if c=='&' else re.escape(c)
    return re.compile(o)
def bold(t,ph,v,n):
    global used
    for p in ph:
        parts=re.split(r'(<[^>]+>)',t);hit=False;deep=0
        for i,x in enumerate(parts):
            if x[:1]=='<':
                if re.match(r'<(strong|b)\b',x): deep+=1
                if re.match(r'</(strong|b)>',x): deep-=1
                continue
            m=None if deep else rx(p).search(x)
            if m: parts[i]=x[:m.start()]+'<strong>'+m[0]+'</strong>'+x[m.end():];hit=True;used+=1;break
        if not hit: bad.append((v,n,p,t[:0]))
        t=''.join(parts)
        if not hit:
            y=re.compile(rx(p).pattern.replace(r'(?:\s|','(?:\\s|</?span[^>]*>|')).search(t)
            if y and y[0].count('<span')==y[0].count('</span'): t=t[:y.start()]+'<strong>'+y[0]+'</strong>'+t[y.end():];used+=1;bad.pop()
    return t
for f in os.listdir(S+'new'): os.remove(S+'new/'+f)
out={}
for v,m in M.items():
    if v not in K: continue
    src=open(m['f']).read();assert hashlib.md5(src.encode()).hexdigest()==m['m'];c=json.loads(src);n=0;seen=set()
    for r in c:
        for k in r['columns']:
            for a in k.get('addons',[]):
                if a.get('name')!='text_block': continue
                t0=a['settings'].get('text') or ''
                def f(mm):
                    global n
                    p=mm[0];t=plain(p)
                    if len(t)<60: return p
                    n+=1
                    if n in K[v]:
                        assert not re.search(r'<(strong|b)\b',p),(v,n);seen.add(n);return bold(p,K[v][n],v,n)
                    return p
                t1=re.sub(r'<(?:p|li)\b[^>]*>.*?</(?:p|li)>',f,t0,flags=re.S)
                assert plain(t0)==plain(t1) and re.sub('</?strong>','',t1)==re.sub('</?strong>','',t0),v
                a['settings']['text']=t1
    if set(K[v])-seen: bad.append((v,'missing',set(K[v])-seen))
    new=json.dumps(c,ensure_ascii=True)
    open(S+f"new/{m['id']}.json",'w').write(new);out[str(m['id'])]={'view':int(v),'old':m['m']};done+=len(seen)
json.dump(out,open(S+'map2.json','w'));print('articles',len(out),'passages',done,'phrases',used);print(*bad,sep='\n')
# passages still without bold
import collections
for v,m in M.items():
    f=S+f"new/{m['id']}.json";c=json.load(open(f if os.path.exists(f) else m['f']))
    for r in c:
        for k in r['columns']:
            for a in k.get('addons',[]):
                if a.get('name')=='text_block':
                    for p in re.findall(r'<(?:p|li)\b[^>]*>.*?</(?:p|li)>',a['settings'].get('text') or '',re.S):
                        if len(plain(p))>=60 and not re.search(r'<(strong|b)\b',p): print('no bold',v,plain(p)[:80])
