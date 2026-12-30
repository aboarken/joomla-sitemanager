import json,sys,time
sys.path.insert(0,'/tmp/claude-0/s/203032586177/scratchpad/work/wm');sys.path.insert(0,'/tmp/claude-0/s/203032586177/scratchpad/work/ba')
from lib import call
from ins import q,AT
import hashlib
S='/tmp/claude-0/s/203032586177/scratchpad/work/sat/';BA='/tmp/claude-0/s/203032586177/scratchpad/work/ba/';m=json.load(open(S+'meta.json'))
U='multimedia/achievements/thamer-student-achieves-outstanding-1470-in-the-digital-sat'
c=open(BA+'new/sat.json').read();assert c.isascii()
pg=call('db_query',{'sql':f"SELECT id,url,title,keywords,description,published FROM #__rsseo_pages WHERE url LIKE '{U}%'"})['data']['rows'];print(pg)
L="INSERT INTO #__sppagebuilder (title, text, content, extension, extension_view, view_id, active, published, catid, access, created_on, created_by, modified, modified_by, attribs, language, css, version) VALUES ("+','.join([q(m['title']),q('[]'),q(c),q('com_content'),q('article'),'599','1','1','93','1','NOW()','42','NOW()','42',q(AT),q('*'),q(''),q('6.10.0')])+')'
i=[r['id'] for r in pg if r['url']==U]
R=f"UPDATE #__rsseo_pages SET title = {q(m['title']+' - Thamer International Schools')}, keywords = {q(m['metakey'])}, description = {q(m['metadesc'])}, canonical = {q('https://www.tis.edu.sa/'+U)}, robots = 'index, follow', frequency = 'weekly', priority = '0.5', modified = 1, published = 1 WHERE id = {i[0]}" if i else None
for n,s in (('layout',L),('rsseo',R)):
    if not s: print(n,'no row yet');continue
    d=call('db_execute',{'sql':s,'dry_run':True});print(n,'dry',d.get('ok'),(d.get('error')or{}).get('message'),(d.get('data')or{}).get('affected_rows'))
    if d.get('ok') and sys.argv[1]=='ask':
        d=call('db_execute',{'sql':s});open(S+n+'.sql','w').write(s);json.dump(d,open(S+n+'.ask.json','w'));print(n,'request',d.get('approval_id'),d.get('expires_at'))
