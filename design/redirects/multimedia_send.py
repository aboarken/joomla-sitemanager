"""RSSEO redirects for the old Multimedia menus. usage: send.py request | send.py confirm update|insert"""
import json,subprocess,sys,os
W='/tmp/claude-0/s/203032586177/scratchpad/work/rd/';TOK='/tmp/claude-0/s/203032586177/scratchpad/.smtok_www'
p=json.load(open(W+'plan.json'));q=lambda s:"'"+s.replace('\\','\\\\').replace("'","''")+"'"
assert all(len(a)<256 and len(b)<256 for a,b in p['ins'])
SQL={'update':"UPDATE #__rsseo_redirects SET `to` = CASE id "+' '.join(f"WHEN {i} THEN {q(t)}" for i,t in p['upd'])+" END WHERE id IN ("+','.join(str(i) for i,_ in p['upd'])+")",
'insert':"INSERT INTO #__rsseo_redirects (`from`,`to`,`type`,`track_referrals`,`hits`,`published`) VALUES "+','.join(f"({q(f)},{q(t)},'301',1,0,1)" for f,t in p['ins'])}
def post(n,c=None):
    a={'sql':SQL[n]}
    if c:a['confirm']=c
    json.dump({'jsonrpc':'2.0','id':1,'method':'tools/call','params':{'name':'db_execute','arguments':a}},open(W+'req.json','w'))
    d=json.loads(subprocess.run(['curl','-s','-m','100','-X','POST','https://www.tis.edu.sa/api/v1/sitemanager/mcp','-H','Content-Type: application/json','-H','Accept: application/json, text/event-stream','-H','Authorization: Bearer '+open(TOK).read().strip(),'--data-binary','@'+W+'req.json'],capture_output=True,text=True).stdout)
    return d.get('error') or json.loads(d['result']['content'][0]['text'])
if sys.argv[1]=='request':
    o={}
    for n in SQL:
        t=post(n);x=(t.get('error') or {}).get('details') or t;o[n]={'confirm':x.get('confirm_code'),'approval':x.get('approval_id'),'expires':x.get('expires_at')};print(n,len(SQL[n]),o[n],json.dumps(t)[:350])
    json.dump(o,open(W+'pending.json','w'))
else:
    P=json.load(open(W+'pending.json'))
    for n in sys.argv[2:]: print(n,json.dumps(post(n,P[n]['confirm']))[:500])
