import sys,json,time
sys.path.insert(0,'/tmp/claude-0/s/203032586177/scratchpad/work/wm')
from lib import call
B='/tmp/claude-0/s/203032586177/scratchpad/work/ba/';OLD=[264,226,202,201,200,199,198,154,153,152,151];V=','.join(map(str,OLD))
q=lambda s:"'"+str(s).replace('\\','\\\\').replace("'","''")+"'"
def art(i): d=json.load(open(B+f'old/{i}.json'))['data'];return d.get('item') or d
AT='{"meta_description":"","meta_keywords":"","robots":"","seo_spacer":"","author":""}'
def sql():
    R=[]
    for i in OLD:
        d=art(i);c=open(B+f'new/old{i}.json').read();assert c.isascii()
        R.append('('+','.join([q(d['title']),q('[]'),q(c),q('com_content'),q('article'),str(i),'1','1',str(d['catid']),str(d['access']),q(d['created']),str(d['created_by']),'NOW()',str(d['created_by']),q(AT),q('*'),q(''),q('6.10.0')])+')')
    return 'INSERT INTO #__sppagebuilder (title, text, content, extension, extension_view, view_id, active, published, catid, access, created_on, created_by, modified, modified_by, attribs, language, css, version) VALUES '+', '.join(R)
def rows(): return call('db_query',{'sql':f"SELECT id, view_id, active, MD5(content) m FROM #__sppagebuilder WHERE extension='com_content' AND view_id IN ({V})"})['data']['rows']
if __name__=='__main__':
    m=sys.argv[1]
    if m in('dry','ask'):
        print('layouts already there',rows());s=sql();print('sql',len(s));d=call('db_execute',{'sql':s}|({'dry_run':True} if m=='dry' else {}));e=d.get('error')or{}
        print(d.get('ok'),e.get('code'),str(e.get('message'))[:250],d.get('approval_id'),d.get('expires_at'),str(d.get('data'))[:200] if m=='dry' else '')
        if m=='ask': open(B+'sent_ins.sql','w').write(s);json.dump(d,open(B+'ask_ins.json','w'))
    if m=='go':
        import hashlib
        assert not rows(),'already there';s=open(B+'sent_ins.sql').read();c=json.load(open(B+'ask_ins.json'))['confirm_code']
        for t in range(4):
            d=call('db_execute',{'sql':s,'confirm':c});e=d.get('error')or{};print(d.get('ok'),e.get('code'),str(e.get('message'))[:200],d.get('log_id'),d.get('backup_ids'))
            if d.get('ok') or e.get('code')!='approval_pending': break
            time.sleep(12)
        if d.get('ok'):
            for g in('com_sppagebuilder','page','com_content'): call('cache_clear',{'group':g})
            r=rows();print('added',len(r),'saved exactly',sum(x['m']==hashlib.md5(open(B+f"new/old{x['view_id']}.json").read().encode()).hexdigest() for x in r),[(x['id'],x['view_id']) for x in r])
