import json,hashlib
B='/tmp/claude-0/s/203032586177/scratchpad/work/bl/'
H='https://www.tis.edu.sa/'
G='Thamer International Schools, ';J=', Jeddah, Saudi Arabia'
N={ # id: title, alias (None = keep), description, keywords
153:('Two Students Earn Top in the World Awards in June 2010','two-students-earn-top-in-the-world-awards-in-june-2010','Thamer International School students earned two Top in the World awards and the top three Best Across A Level places in the June 2010 Cambridge exams.','Top in the World, Top in Saudi Arabia, Top in Jeddah, Cambridge Examinations June 2010, A Level, AS Level, IGCSE, British Council, Student Achievement'),
154:('Two Students Top the World in Cambridge ICT and Mathematics','two-students-top-the-world-in-cambridge-ict-and-mathematics','Rowaa Ibrahim Ibrahim and Abdelrahman Al-Acer of Thamer International School earned the highest scores worldwide in A Level ICT and AS Level Mathematics.','Rowaa Ibrahim Ibrahim, Abdelrahman Al-Acer, Top in the World, Cambridge International Examinations, A Level ICT, AS Level Mathematics, Student Achievement'),
152:('Official Cambridge Examination Centre for Boys Since 2012','official-cambridge-examination-centre-for-boys-since-2012','Appointed by the British Council in 2012, Thamer International School hosted more than 600 boys from schools across Jeddah for IGCSE, AS, and A Level exams.','Cambridge Examination Centre, CIE Exams 2012, IGCSE, AS Level, A Level, British Council, Boys Examination Centre, International Schools'),
151:('Our Contribution to the CUSU Guide to Excellence','our-contribution-to-the-cusu-guide-to-excellence','Thamer International School is featured in The Guide to Excellence, the 50th anniversary book of the Cambridge University Students’ Union.','The Guide to Excellence, CUSU, Cambridge University Students’ Union, 50th Anniversary Book, Cambridge Inspiring Leadership and Innovation, Educational Excellence'),
199:('T.I.S. Student Among 15 Winners of Top Cambridge Awards','tis-student-among-15-winners-of-top-cambridge-awards','Ammar Aboagwa of Thamer International School scored top in the world in AS Mathematics, among 15 Saudi Arabia winners of the June 2015 Cambridge awards.','Ammar Anas Alsayed Mohamed Aboagwa, Outstanding Cambridge Learner Awards, Top in the World, AS Level Mathematics, Cambridge International Examinations, June 2015'),
198:('Thamer International School Honors Its High Achievers','thamer-international-school-honors-its-high-achievers','Thamer International School honored its top IGCSE and A Level students, including Ammar Aboagwa, first in Saudi Arabia in math, physics, and chemistry.','High Achievers, IGCSE, A Level, AS Level, Top in the World, First in Saudi Arabia, Cambridge Exam Center, Award Ceremony, Student Achievement'),
201:('116 Outstanding Lebanese Students Honored in Jeddah','116-outstanding-lebanese-students-honored-in-jeddah','The Consulate General of Lebanon in Jeddah honored 116 outstanding high school students from nine schools with certificates and recognition shields.','Outstanding Lebanese Students, Consulate General of Lebanon, Ziad Atallah, High School Students, Certificates of Honor, Student Recognition, Schools in Jeddah'),
202:(None,None,'The British Consulate General and British Council in Jeddah honored 67 students from 15 schools for excellent results in Cambridge IGCSE and A Level exams.','British Consulate General, British Council, Cambridge IGCSE, A Level, Top in the World, Best Across Awards, Rehab Mohammed Amro, Ammar Aboagwa, Student Achievement'),
200:(None,None,'British Consul General Mohammed Shokat honored 67 students from 15 schools for outstanding 2015 Cambridge exam results at the UK Consulate in Jeddah.','UK Consulate Jeddah, Mohammed Shokat, British Council, Cambridge International Examinations 2015, Outstanding Learners, British Curriculum Schools, Student Achievement'),
226:('Eleven Students Win Outstanding Cambridge Awards in 2016','eleven-students-win-outstanding-cambridge-awards-in-2016','Eleven Thamer International School students won Outstanding Cambridge Learner Awards in the May/June 2016 series, ranking high in Saudi Arabia and worldwide.','Outstanding Cambridge Learner Awards, May/June 2016, Cambridge International Examinations, Top Results, IGCSE, A Level, Prince Faisal Bin Thamer, Student Achievement'),
264:('Ten Outstanding Cambridge Learner Awards in 2017','ten-outstanding-cambridge-learner-awards-in-2017','Thamer International School students earned ten Outstanding Cambridge Learner Awards in May/June 2017, including Top in Country in Physics and Business.','Outstanding Cambridge Learner Awards, May/June 2017, Top in Country, Top in Region, High Achievement, A Level Physics, AS Business, A Level Biology, Student Achievement'),
}
A=json.load(open(B+'pub2.json'));T=json.load(open(B+'tz.json'));R=json.load(open(B+'rs.json'));D=json.load(open(B+'rr.json'))
q=lambda s:"'"+str(s).replace('\\','\\\\').replace("'","''")+"'"
by={a['id']:a for a in A}
FIX={588:json.loads(T['588']['params'])['fb_description'],584:json.loads(T['584']['params'])['fb_description']}
for a in A:
    a['oalias']=a['alias'];a['t']=a['title'].strip();a['k']=a['key'];a['old']=a['new']
    if a['id'] in N:
        t,al,d,k=N[a['id']];a['t']=t or a['t'];a['alias']=al or a['alias'];a['desc']=d;a['k']=G+k+J
        a['new']='multimedia/achievements/'+a['alias']
    if a['id'] in FIX: a['desc']=FIX[a['id']]
IM={int(i):v['image_fulltext'].split('#')[0] for i,v in json.load(open(B+'../oa/images.json')).items()}
S=' - Thamer International Schools'
# 1 redirects
moved={a['old']:a['new'] for a in A if a['old']!=a['new']}
upd={}
for d in D:
    t=d['to'].replace(H,'')
    if t in moved: upd[d['id']]=(d,H+moved[t])
    elif d['from'].split('/')[-1].replace('.html','') in ('15-students-win-top-cambridge-awards','outstanding-learner-awards-for-the-may-june-2017-session') and '/achievements/' in d['from'] and '93-about' not in d['from'] and (t in('multimedia/achievements','about/thamer-schools#awards')):
        upd[d['id']]=(d,H+by[199 if '15-stud' in d['from'] else 264]['new'])
SQL={}
SQL['redirects_update']="UPDATE #__rsseo_redirects SET `to` = CASE id "+' '.join(f"WHEN {i} THEN {q(t)}" for i,(d,t) in upd.items())+" ELSE `to` END WHERE id IN ("+','.join(str(i) for i in upd)+")"
SQL['redirects_insert']="INSERT INTO #__rsseo_redirects (`from`,`to`,`type`,`track_referrals`,`hits`,`published`) VALUES "+','.join(f"({q(o)},{q(H+n)},'301',1,0,1)" for o,n in moved.items())
# 2 rsseo pages
P={}
for a in A:
    if a['id']==599: continue
    old=R.get(a['pubu'],[]);new=R.get(a['old'],[])
    main=next((r for r in old if int(r['published'])),None) or (new or old)[0]
    can=main['canonical'] or ''
    P[main['id']]=dict(url=a['new'],title=a['t']+S,description=a['desc'],keywords=a['k'],canonical=H+a['new'] if can else '',published=1)
    for r in new:
        if r['id']!=main['id'] and a['new']==a['old']: P[r['id']]=dict(url=a['pubu'],title=r['title'],description=r['description'],keywords=r['keywords'],canonical=r['canonical'],published=0)
for v in P.values(): v['hash']=hashlib.md5(v['url'].encode()).hexdigest()
cols=['url','hash','title','description','keywords','canonical']
SQL['rsseo_pages']="UPDATE #__rsseo_pages SET "+', '.join(f"{c} = CASE id "+' '.join(f"WHEN {i} THEN {q(v[c])}" for i,v in P.items())+f" ELSE {c} END" for c in cols)+" WHERE id IN ("+','.join(map(str,P))+")"
# 3 tagz
Z={}
for a in A:
    if a['id'] in N or a['id']==587:
        p=json.loads(T[str(a['id'])]['params'])
        if a['id'] in N: p={'title':a['t'],**p};p['fb_title']=p['twitter_title']=a['t'];p['fb_image']=p['twitter_image']=IM[a['id']]
        p['fb_description']=p['twitter_description']=a['desc'];Z[T[str(a['id'])]['id']]=json.dumps(p,ensure_ascii=False,separators=(',',':'))
SQL['tagz']="UPDATE #__tagz SET params = CASE id "+' '.join(f"WHEN {i} THEN {q(v)}" for i,v in Z.items())+" ELSE params END, lock_tag = 1 WHERE id IN ("+','.join(map(str,Z))+")"
UNPUB=[i for i,v in P.items() if v['published']==1 and not any(int(r['published']) for l in R.values() for r in l if r['id']==i)]
SQL['links']="UPDATE #__sppagebuilder SET content = REPLACE(REPLACE(content,'/"+by[198]['old']+"','/"+by[198]['new']+"'),'/"+by[153]['old']+"','/"+by[153]['new']+"') WHERE id IN (238,243)"
if __name__=='__main__':
    for i in N: a=by[i];print(i,len(a['t']),len(a['desc']),len(a['k']),a['t'])
    print({k:len(v) for k,v in SQL.items()},'upd',len(upd),'ins',len(moved),'pages',len(P),'tagz',len(Z))
    urls=[v['url'] for v in P.values()];print('dup urls',len(urls)-len(set(urls)),'max url',max(map(len,urls)))
    for i,(d,t) in list(upd.items())[:3]: print(d['from'],'->',t)
    assert not any(a['new'] in moved for a in A);print(set(len(v['title'])>255 or len(v['canonical'])>500 for v in P.values()))
