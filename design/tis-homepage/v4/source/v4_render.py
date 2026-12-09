import json,base64,io,re
from PIL import Image
new=json.load(open('out/v4/tis-homepage-redesign.json')); T=json.loads(new['template'])
cache={}
import os
def data(name,maxw=1100):
    if name in cache: return cache[name]
    if os.environ.get('ART'):  # online preview: ship the original photo files, untouched, next to the page
        import shutil; src='web/img/'+name if os.path.exists('web/img/'+name) else 'site/'+name
        os.makedirs('out/v4/art/img',exist_ok=True); shutil.copyfile(src,'out/v4/art/img/'+name); cache[name]='img/'+name; return cache[name]
    p='web/img/'+name if os.path.exists('web/img/'+name) else 'site/'+name; im=Image.open(p)
    if name.endswith(('.png','.gif')):
        im=im.convert('RGBA'); im.thumbnail((500,500)); b=io.BytesIO(); im.save(b,'PNG'); u='data:image/png;base64,'
    else:
        im=im.convert('RGB'); im.thumbnail((maxw,maxw)); b=io.BytesIO(); im.save(b,'JPEG',quality=74); u='data:image/jpeg;base64,'
    cache[name]=u+base64.b64encode(b.getvalue()).decode(); return cache[name]
def fix(h):
    h=re.sub(r'/?images/home/([\w.-]+)',lambda m:data(m.group(1)),h)
    return re.sub(r'"/images/([\w./-]+)"',lambda m:'"'+data('images__'+m.group(1).replace('/','__'))+'"',h)
BP=[('xl',None),('lg','(max-width:1199px)'),('md','(max-width:991px)'),('sm','(max-width:767px)'),('xs','(max-width:575px)')]
css={k:[] for k,_ in BP}
def rule(sel,prop,val):
    for k,_ in BP:
        v=(val or {}).get(k)
        if v not in ('',None): css[k].append(f'{sel}{{{prop(v)}}}')
ART=[('ellen-azhari-2026.jpg','Ellen Azhari Represents Saudi Arabia at the Astronomy Olympiad','11 October 2026'),('baz-rasing-2026.jpg','BAZ Racing Team Wins Two World Awards',''),
     ('cambridge-checkpoint-2026.jpg','Exceptional Cambridge Checkpoint Results 2026',''),('remarkable-achievement-2026.jpg','A Remarkable Cambridge Achievement','')]
def addon(a):
    s=a['settings']; i=a['id']; n=a['name']; cls=s.get('class','')
    if n=='text_block': body=f'<div class="sppb-addon sppb-addon-text-block {cls}"><div class="sppb-addon-content ">{fix(s["text"])}</div></div>'
    elif n=='raw_html': body=f'<div class="sppb-addon sppb-addon-raw-html "><div class="sppb-addon-content">{fix(s["html"])}</div></div>'
    elif n=='articles':
        cards=''.join(f'<div class="sppb-addon-article-layout sppb-col-md-3"><div class="sppb-addon-article"><a class="sppb-article-img-wrap" href="#"><img class="sppb-img-responsive" src="https://www.tis.edu.sa/images/multimedia/achievements/{img}" alt=""></a><div class="sppb-article-info-wrap" role="article"><h3><a href="#">{t}</a></h3><div class="sppb-article-meta"><time>{dt or "Date"}</time></div><div class="sppb-article-introtext">The article’s intro text is pulled in live by the Articles addon.</div><a class="sppb-readmore" href="#">Read more</a></div></div></div>' for img,t,dt in ART)
        body=f'<div class="sppb-addon sppb-addon-articles {cls}"><div class="sppb-addon-content"><div class="sppb-row">{cards}</div></div></div>'
    elif n=='modal':
        bg=s['global_background_image']['src']; css['xl'].append(f'#sppb-addon-{i}.clearfix{{background:url({data(bg.split("/")[-1])}) {s["global_background_position"]}/cover}}')
        body=f'<div class="sppb-addon {cls}"><a class="sppb-modal-selector" href="{s["modal_content_video_url"]}" target="_blank" rel="noopener" aria-label="{s["button_text"]}"><span class="sppb-modal-icon-wrap"></span></a></div>'
    else: body=f'<div>[{n}]</div>'
    return f'<div id="sppb-addon-wrapper-{i}" class="sppb-addon-wrapper addon-root-{n.replace("_","-")}"><div id="sppb-addon-{i}" class="clearfix ">{body}</div></div>'
out=[]
for sec in T:
    st=sec['settings']; sid=f'section-id-{sec["id"]}'
    rule('#'+sid,lambda v:'padding:'+v,st['padding'])
    if st.get('background_type')=='color': css['xl'].append(f'#{sid}{{background-color:{st["background_color"]}}}')
    cols=''
    for c in sec['columns']:
        cid=f'column-wrap-id-{c["id"]}'; rule('#'+cid,lambda v:f'flex:0 0 {v};max-width:{v}',c['width'])
        cols+=f'<div class="sppb-{c["class_name"]}" id="{cid}"><div id="column-id-{c["id"]}" class="sppb-column "><div class="sppb-column-addons">{"".join(addon(a) for a in c["addons"])}</div></div></div>'
    ctr=' sppb-section-content-center' if st.get('columns_align_center') else ''
    out.append(f'<section id="{sid}" class="sppb-section {st["class"]}{ctr}"><div class="sppb-row-container"><div class="sppb-row">{cols}</div></div></section>')
gen=''.join(('\n'.join(css[k]) if mq is None else f'\n@media {mq}{{'+'\n'.join(css[k])+'}') for k,mq in BP)
import base64 as _b
FONTS=''.join('@font-face{font-family:"%s";font-style:normal;font-weight:%s;font-display:block;src:url(data:font/woff2;base64,%s) format("woff2")}'%(fam,w,_b.b64encode(open('web/fa/'+f,'rb').read()).decode()) for fam,w,f in [('Font Awesome 6 Free',900,'fa-solid-900-6.woff2'),('Font Awesome 6 Brands',400,'fa-brands-400-6.woff2')])
BASE='''*{box-sizing:border-box}html{-webkit-text-size-adjust:100%}body{margin:0;font-family:Roboto,Arial,sans-serif;background:#fff;color:#4b5f77}
img{max-width:100%;height:auto}
.sppb-row-container{width:100%;margin:0 auto;padding:0 15px;position:relative;z-index:3}@media(min-width:576px){.sppb-row-container{max-width:540px}}@media(min-width:768px){.sppb-row-container{max-width:720px}}@media(min-width:992px){.sppb-row-container{max-width:960px}}@media(min-width:1200px){.sppb-row-container{max-width:1140px}}#sp-page-builder .sppb-section{z-index:1;position:relative}.sppb-column,.sppb-column-addons{position:relative;z-index:1;width:100%}.sppb-row{display:flex;flex-wrap:wrap;margin:0 -15px}[id^=column-wrap-id]{padding:0 15px;min-width:0}
.sppb-section-content-center .sppb-row{align-items:center}
.sppb-addon-articles .sppb-row{margin:0 -8px}.sppb-addon-article-layout{flex:0 0 25%;max-width:25%;padding:0 8px 16px}
@media(max-width:991px){.sppb-addon-article-layout{flex:0 0 50%;max-width:50%}}@media(max-width:575px){.sppb-addon-article-layout{flex:0 0 100%;max-width:100%}}
.sppb-modal-icon-wrap{display:grid;place-items:center;width:96px;height:96px;border-radius:50%;background:#2b6843;color:#fff;font-size:30px;box-shadow:0 0 0 12px rgba(255,255,255,.18);transition:transform .3s}
.sppb-modal-selector:hover .sppb-modal-icon-wrap{transform:scale(1.08)}.sppb-modal-icon-wrap::before{font-family:'Font Awesome 6 Free';font-weight:900;content:'\\f04b';margin-left:5px}
.mock-note{background:#ffc125;color:#17426f;font:500 13px/1.4 Roboto,Arial,sans-serif;padding:8px 16px;text-align:center}
#sp-header{height:60px;left:0;position:relative;top:0;width:100%;z-index:99;background:#17426f;box-shadow:inset 0 -1px 0 rgba(255,255,255,.18);padding:0 15px;color:#fff;font:500 15px Roboto,Arial,sans-serif}#sp-header.header-sticky{position:fixed;z-index:9999}#sp-header>div{max-width:1140px;margin:0 auto;height:60px;display:flex;align-items:center;justify-content:space-between}#sp-header img{height:40px;width:auto}#sp-header nav{display:flex;gap:26px}#sp-header nav span{opacity:.95}@media(max-width:991px){#sp-header nav span{display:none}#sp-header nav::after{content:'\\f0c9';font:900 22px 'Font Awesome 6 Free'}}
.mock-foot{background:#e9eaf1;color:#17426f;text-align:center;padding:48px 16px;font:14px Roboto,Arial,sans-serif}'''
doc=f'''<!DOCTYPE html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>T.I.S. homepage, redesign preview</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
<style>{FONTS}</style>
<style>{BASE}\n{gen}\n{new["css"]}</style></head><body>

<header id="sp-header"><div><img src="{data('logo-l.png')}" alt="Thamer International Schools"><nav aria-label="Mock menu"><span>About</span><span>Admissions</span><span>Academics</span><span>Multimedia</span><span>Connect</span><span>E-Services</span></nav></div></header>
<section id="sp-main-body"><div id="sp-page-builder" class="sp-page-builder"><div class="page-content">{"".join(out)}</div></div></section>
<script>(function(){{var h=document.getElementById("sp-header");addEventListener("scroll",function(){{h.classList.toggle("header-sticky",scrollY>60)}},{{passive:true}})}})()</script>
<div class="mock-note">Preview built from the JSON (version 4). The header here is a stand-in for the Helix header, with the page CSS making it transparent; news cards are placeholders that the Articles addon fills on the site.</div>
<div class="mock-foot">Existing Helix Ultimate footer (unchanged)</div>
</body></html>'''
open('out/v4/art/raw.html' if os.environ.get('ART') else 'out/v4/tis-homepage-preview.html','w').write(doc); print('preview bytes',len(doc))
