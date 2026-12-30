import json,copy,sys,zipfile,re,html
sys.path.insert(0,'/tmp/claude-0/s/203032586177/scratchpad/work/na');import tf
S='/tmp/claude-0/s/203032586177/scratchpad/work/sat/';BA='/tmp/claude-0/s/203032586177/scratchpad/work/ba/'
x=zipfile.ZipFile(S+'dl/a.docx').read('word/document.xml').decode()
P=[t for t in (html.unescape(''.join(re.findall(r'<w:t[^>]*>([^<]*)',p))).strip() for p in re.findall(r'<w:p[ >].*?</w:p>',x,re.S)) if t];assert len(P)==10
c=json.load(open(BA+'new/164.json'));A=c[0]['columns'][0]['addons'];n=[0]
def uid(): n[0]+=1;return tf.uid(f'sat-{n[0]}')
c[0]['id']=uid();c[0]['columns'][0]['id']=uid()
T=[copy.deepcopy(A[2]),A[0],A[1]]+A[2:];txt=[P[1],P[2],None]+P[3:9]
T[0]['settings']['class']='tis-n-h tis-n-h0';T[0]['settings']['global_margin']=tf.size('0px 0px 0px 0px','')
for a,t in zip(T,txt):
    a['id']=uid();s=a['settings']
    if a['name']=='heading': s['title']=t
    elif a['name']=='text_block':
        for k in('Alma Hawwa','1470 out of 1600'): t=t.replace(k,f'<strong>{k}</strong>')
        s['text']=f'<p>{t}</p>'
    else:
        k=[k for k,v in s.items() if isinstance(v,str) and 'tis-soc' in v][0];o=s[k]
        old=re.findall(r'instagram\.com/((?:p|reel)/[\w-]+)/',o)[0];s[k]=o.replace(old,'reel/Dg47vv-Iw0i').replace('?img_index=2','').replace('&img_index=2','').replace('img_index=2&','');print(s[k])
c[0]['columns'][0]['addons']=T;assert len(T)==9;json.dump(c,open(BA+'new/sat.json','w'),separators=(',',':'))
d=dict(title='Thamer Student Achieves Outstanding 1470 in the Digital SAT',metadesc='Alma Hawwa of Thamer International Schools scored 1470 out of 1600 in the Digital SAT on October 3, 2026, a milestone of dedication and academic excellence.',
metakey='Thamer International Schools, Alma Hawwa, Digital SAT, SAT Score 1470, SAT Results 2026, SAT Mathematics, SAT Reading and Writing, Academic Excellence, Student Achievement, Jeddah, Saudi Arabia',
alt='Thamer International Schools Digital SAT results: 44% scored 1200+ and 81% scored 1000+ on October 3, 2026; 22% scored 1200+ and 83% scored 1000+ on November 7, 2026.',
tags=['Achievements','SAT','Academic Excellence','Student Achievement','Mathematics','English'],intro=P[2]);json.dump(d,open(S+'meta.json','w'),indent=1);print(len(d['metadesc']),len(d['title']),len(d['alt']))
