"""Sample 1 in the article layouts: classes and native settings only; text, links, videos and photos stay as they are."""
import json,copy,uuid,re
from rd import O,IDS
N='/tmp/claude-0/s/203032586177/scratchpad/work/na/new/'
uid=lambda s:str(uuid.uuid5(uuid.NAMESPACE_URL,'tis-news-'+s))
def size(xl,sm): return {'xl':xl,'lg':'','md':'','sm':sm,'xs':''}
def typo(s,k,fs,lh,sfs,slh,w,ls=''):
    t=copy.deepcopy(s.get(k)) if isinstance(s.get(k),dict) and s[k] else {'font':'','size':{},'line_height':{},'letter_spacing':{},'uppercase':False,'italic':False,'underline':False,'type':'google'}
    v=lambda a,b,u='px':{z:{'value':{'xl':a,'sm':b}.get(z,''),'unit':u} for z in('xl','lg','md','sm','xs')}
    t['size']=v(fs,sfs);t['line_height']=v(lh,slh);t['letter_spacing']=v(ls,'');t['weight']=w;s[k]=t
def new(i):
    c=json.loads(json.load(open(O+f'{i}.full.json'))['content']);A=c[0]['columns'][0]['addons'];first=True;last=max(n for n,a in enumerate(A) if a['name']=='heading')
    for a in A:
        if a.get('type')=='nested_row': continue
        s=a['settings'];n=a['name'];s['global_padding']=size('0px 0px 0px 0px','')
        if n=='text_block':
            f=first;first=False;s['class']='tis-n-lead' if f else 'tis-n-tx'
            p=('20','35','18','31') if f else ('17','31','16','29')
            s['text_fontsize']=size(p[0],p[2]);s['text_lineheight']=size(p[1],p[3]);s['text_fontweight']='400';s['global_text_color']='#17426f' if f else '#3f566e';typo(s,'text_typography',*p,'400')
        elif n=='heading':
            s['class']='tis-n-h';s['heading_selector']='h2';s['title_fontsize']=size('27','22');s['title_letterspace']='0px';s['title_font_style']={'weight':600};typo(s,'title_typography','27','36','22','30','600','0')
        elif n=='raw_html': s['class']='tis-n-post'
        else: s['class']='tis-n-media'
    end=copy.deepcopy({k:v for k,v in c[0].items() if k!='columns'});col=copy.deepcopy({k:v for k,v in c[0]['columns'][0].items() if k!='addons'})
    end['id']=uid(f'{i}-row');col['id']=uid(f'{i}-col');e=end['settings']
    e.update({'class':'tis-n-end','admin_label':'Last section (green panel)','padding':size('36px 40px 36px 40px','26px 22px 26px 22px'),'margin':size('44px 0px 0px 0px',''),'background_type':'color','background_color':'#eef4f0','row_border_radius':28})
    col['addons']=A[last:];del A[last:];end['columns']=[col];c.append(end);return c
def texts(c):
    byid={r['id']:r for r in c};out=[]
    def addon(a):
        if a.get('type')=='nested_row': [addon(x) for k in byid[a['id']]['columns'] for x in k['addons']];return
        s=a['settings'];keep=('title','text','html','url','image','sp_image_carousel_item','title_link','alt_text','link','open_lightbox','video_poster')
        out.append((a['id'],a['name'],{k:s.get(k) for k in keep}))
    for r in c:
        if not r.get('parent'):
            for k in r['columns']:
                for a in k['addons']: addon(a)
    return out
if __name__=='__main__':
    for i in IDS:
        o=json.loads(json.load(open(O+f'{i}.full.json'))['content']);c=new(i);json.dump(c,open(N+f'{i}.json','w'),ensure_ascii=True,separators=(',',':'));print(i,'same text, links, media and order:',texts(o)==texts(c),len(texts(c)))
