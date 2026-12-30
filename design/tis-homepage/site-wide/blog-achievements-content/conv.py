"""The 11 older achievements (plain Joomla text) as SP Page Builder layouts with native add-ons."""
import sys,json,re,copy,uuid
from bs4 import BeautifulSoup as BS
sys.path.insert(0,'/tmp/claude-0/s/203032586177/scratchpad/work/na');sys.path.insert(0,'/tmp/claude-0/s/203032586177/scratchpad/work/ba');import tf
B='/tmp/claude-0/s/203032586177/scratchpad/work/ba/';tf.O=B+'orig/'
OLD=[264,226,202,201,200,199,198,154,153,152,151]
T=tf.new(93);TA=T[0]['columns'][0]['addons'];P={a['name']:a for a in TA if a['name']!='text_block'};P['lead']=TA[0];P['tx']=[a for a in TA if a['name']=='text_block'][1]
def art(i): d=json.load(open(B+f'old/{i}.json'))['data'];return d.get('item') or d
class L:
    def __init__(s,i): s.i=i;s.n=0;s.rows=[]
    def id(s): s.n+=1;return tf.uid(f'old-{s.i}-{s.n}')
    def add(s,k,**kw):
        a=copy.deepcopy(P[k]);a['id']=s.id();a['settings'].update(kw);return a
    def row(s,cols):
        r=copy.deepcopy({k:v for k,v in T[0].items() if k!='columns'});r['id']=s.id();W={4:'33.333333%',8:'66.666667%',12:'100%'};r['layout']=','.join(str(w) for w,_ in cols);r['columns']=[]
        for w,A in cols:
            c=copy.deepcopy({k:v for k,v in T[0]['columns'][0].items() if k!='addons'});c.update(id=s.id(),class_name=f'col-md-{w}',width={'xl':W[w],'lg':W[w],'md':'100%','sm':'100%','xs':'100%'},addons=A);c['settings']['width']={**c['width'],'unit':'%'};r['columns'].append(c)
        s.rows.append(r)
def clean(h):
    b=BS(h,'html.parser')
    for t in b.find_all(True):
        for a in('style','cellpadding','cellspacing','width','height','border','id'):
            if a in t.attrs and not(a=='style' and 'underline' in t['style']): del t[a]
    for t in b.find_all('span'):
        if not t.attrs: t.unwrap()
    for t in b.find_all(['p','strong']):
        if not t.get_text(strip=True).strip('\u200b\xa0') and not t.find('img'): t.decompose()
    for t in b.find_all('table'):
        f=t.find('tr')
        for c in f.find_all('td'): c.name='th';c['scope']='col'
        for c in t.find_all(['td','th']):
            q=c.find_all('p')
            if len(q)==1 and c.get_text(strip=True)==q[0].get_text(strip=True): q[0].unwrap()
        w=b.new_tag('div');w['class']='tis-n-tbl';t.wrap(w)
    return b
def photo(l,im,link,cls):
    k={k:'' for k in()};s=dict(image={'src':im['src'],'width':im['_w'],'height':im['_h'],'alt':''},alt_text=im['alt'].strip(),**{'class':cls})
    if link: s['link']={**P['image']['settings']['link'],'url':link,'new_tab':True,'noopener':True}
    return l.add('image',**s)
def build(i):
    from PIL import Image
    d=art(i);b=clean((d['introtext']or'')+(d['fulltext']or''));l=L(i);im=[]
    for t in b.find_all('img'):
        a=t.find_parent('a');w,h=Image.open(B+'old/img/'+t['src'].split('/')[-1]).size;im.append(({'src':t['src'],'alt':t['alt'],'_w':w,'_h':h},a['href'] if a else None));(a or t).extract()
    for t in b.find_all(['p','strong']):
        if not t.get_text(strip=True): t.decompose()
    E=[e for e in b.find_all(recursive=False)]
    if i==198 and E[-1].get_text(strip=True)=='.': E.pop()
    top=[]
    if E[0].name=='h3': top.append(l.add('heading',title=E.pop(0).get_text(strip=True),**{'class':'tis-n-h tis-n-h0'}))
    n=1
    while len(''.join(e.get_text() for e in E[:n]))<150: n+=1
    top.append(l.add('lead',text=''.join(str(e) for e in E[:n])));E=E[n:]
    l.row([(4,[photo(l,*im[0],'tis-n-pic')]),(8,top)])
    A=[];buf=[]
    def flush():
        if buf: A.append(l.add('tx',text=''.join(buf)));buf.clear()
    side=None;rt=None
    for e in E:
        x=e.get_text(' ',strip=True)
        if x=='Other Sources:': flush();A.append(l.add('heading',title=x));continue
        if i==151 and x.startswith('1. (CUSU)'): flush();side=len(A)
        if e.get('dir')=='rtl' and buf and 'dir="rtl"' not in buf[0]: flush();rt=len(A)
        buf.append(str(e))
    flush()
    if rt: A[rt]['settings']['global_margin']=tf.size('32px 0px 0px 0px','')
    if side is not None: l.row([(12,A[:side])]);l.row([(8,A[side:]),(4,[photo(l,*im[1],'tis-n-pic')])])
    else: l.row([(12,A)])
    for r in l.rows[1:]:
        for k in r['columns']: k['addons'][0]['settings']['global_margin']=tf.size('32px 0px 0px 0px','')
    return l.rows,im
def words(h): return re.sub(r'[\s\u200b\xa0]+','',BS(h,'html.parser').get_text())
if __name__=='__main__':
    for i in OLD:
        c,im=build(i);d=art(i);o=(d['introtext']or'')+(d['fulltext']or'');n=''
        for r in c:
            for k in r['columns']:
                for a in k['addons']: s=a['settings'];n+=(s.get('title') or '')+(s.get('text') or '') if a['name']!='image' else ''
        lk=lambda h:sorted(a['href'] for a in BS(h,'html.parser').find_all('a') if not a.find('img'));A,N=words(o),words(n)
        if i==198: A=A[:-1] if A.endswith('.') and A[-2]!='.' else A
        json.dump(c,open(B+f'new/old{i}.json','w'),separators=(',',':'));print(i,'text same',A==N,'links same',lk(o)==lk(n),'photos',len(im),[len(k['addons']) for r in c for k in r['columns']])
