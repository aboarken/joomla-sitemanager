"""News, Blog and Achievements: sample 1 in the layouts, and one clean code for every Instagram and X post."""
import sys,json,re,glob
sys.path.insert(0,'/tmp/claude-0/s/203032586177/scratchpad/work/na');import tf
B='/tmp/claude-0/s/203032586177/scratchpad/work/ba/';NA='/tmp/claude-0/s/203032586177/scratchpad/work/na/'
OPEN='<i class="fas fa-arrow-right" aria-hidden="true"></i>'
def top(icon,name,url): return f'''<div class="tis-soc-top">
    <span class="tis-soc-name"><i class="fab fa-{icon}" aria-hidden="true"></i> {name}</span>
    <a class="tis-soc-open" href="{url}" target="_blank" rel="noopener">Open post {OPEN}</a>
  </div>'''
def soc(h):
    if 'instagram-media' in h:
        u=re.search(r'data-instgrm-permalink="([^"]+)"',h)[1];l=u.split('?')[0]
        by='\n    <p>A post shared by Thamer International Schools (@thamerschools)</p>' if 'A post shared by' in h else ''
        return f'''<div class="tis-soc tis-soc-ig">
  {top('instagram','Instagram',l)}
  <blockquote class="instagram-media" data-instgrm-permalink="{u}" data-instgrm-version="14" style="background:#fff;border:0;margin:0 auto;padding:0;width:100%;max-width:100%">
    <p><a href="{l}" target="_blank" rel="noopener">View this post on Instagram</a></p>{by}
  </blockquote>
</div>
<script async src="https://www.instagram.com/embed.js"></script>'''
    q=re.search(r'<blockquote class="twitter-tweet"[^>]*>(.*?)</blockquote>',h,re.S)[1].strip();l=re.findall(r'href="(https://(?:twitter|x)\.com/[^"?]*/status/\d+)',q)[-1]
    return f'''<div class="tis-soc tis-soc-x">
  {top('x-twitter','X',l)}
  <div class="tis-soc-in"><blockquote class="twitter-tweet">
    {q}
  </blockquote></div>
</div>
<script async src="https://platform.x.com/widgets.js" charset="utf-8"></script>'''
def layout(i):
    na=i in tf.IDS;tf.O=(NA if na else B)+'orig/';o=json.loads(json.load(open(tf.O+f'{i}.full.json'))['content']);c=tf.new(i);n=0
    for r in c:
        for k in r['columns']:
            for a in k['addons']:
                if a.get('name')=='raw_html': a['settings']['html']=soc(a['settings']['html']);n+=1
                if a.get('name')=='button_group': a['settings'].update({'class':'','global_margin':tf.size('28px 0px 0px 0px','')})
    A=tf.texts(o);C=tf.texts(c);f=lambda T:[(x,y,{k:v for k,v in z.items() if k!='html'} if y=='raw_html' else z) for x,y,z in T]
    assert f(A)==f(C),i
    return c,n
if __name__=='__main__':
    ids=[int(f.split('/')[-1].split('.')[0]) for f in glob.glob(B+'orig/*.full.json')]+tf.IDS;N=0;ex={}
    for i in sorted(ids): c,n=layout(i);N+=n;open(B+f'new/{i}.json','w').write(json.dumps(c,separators=(',',':')));ex[i]=c
    print(len(ids),'layouts, embeds rebuilt',N)
    for i in(154,156):
        print([a['settings']['html'] for a in ex[i][0]['columns'][0]['addons'] if a['name']=='raw_html'][0],'\n')
    c=ex[68];print([(a['name'],a.get('settings',{}).get('title','') and str(a['settings']['title'])[:40]) for a in c[0]['columns'][0]['addons']])
