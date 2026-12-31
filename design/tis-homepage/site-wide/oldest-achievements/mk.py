import json,re,copy,uuid,html,os
from par import *
A1='/multimedia/achievements/'
def split(h,*marks):
    """split one <p> before each marker, keeping <strong> balanced"""
    inner=h[3:-4];out=[]
    for m in marks:
        i=inner.index(m);L=inner[:i];R=inner[i:]
        if L.count('<strong>')>L.count('</strong>'): L=L.rstrip()+'</strong>';R='<strong>'+R
        if L.rstrip().endswith('<strong>'): L=L.rstrip()[:-8];R='<strong>'+R
        L=re.sub(r'<strong>\s*</strong>','',L);out.append(L.rstrip());inner=R
    return ['<p>'+x.strip()+'</p>' for x in out+[inner]]
def B(v,r=1,k=0,a=0): return blocks(load(v)[r]['columns'][k]['addons'][a]['settings']['text'])
P=lambda *x:''.join('<p>'+t+'</p>' for t in x)
S={}   # article: (new lead or None, [sections])
b=B('264')
S['264']=(None,[('Ten Awards of Distinction',b[0]+b[1]),
 ('About the Cambridge Learner Awards','*'+P('The <strong>Outstanding Cambridge Learner Awards</strong> celebrate exceptional results in Cambridge examinations. A <strong>Top in Country</strong> award goes to the highest mark in a subject across the whole country, while <strong>High Achievement</strong> honors an outstanding result in a subject that is less widely taken.','The <strong>Best Across</strong> awards look at the full picture. They reward the highest total marks over several subjects, such as three A Levels, and show that a student has excelled in more than one field.')),
 ('Honoring Our Students at School',b[2]+b[3]+b[4]+b[5]+b[6]+b[7])])
b=B('226');ar=B('226',1,0,1);src=B('226',1,0,3)
S['226']=(None,[('Congratulations from the Chairperson',b[0]),('A Record of Consistent Excellence',b[1]),
 ('Eleven Students Among the Best','*'+P('<strong>Eleven T.I.S. students</strong> earned leading places among schools in Saudi Arabia and around the world in this examination series. The <strong>Outstanding Cambridge Learner Awards</strong> recognize learners like them, whose marks are among the highest in their country or in the world.','Results at this level come from <strong>years of steady work</strong>: careful preparation in class, regular practice, and close cooperation between students, teachers, and parents.')),
 ('A School Ceremony for Our Top Learners',b[2]),('Arabic Version',''.join(ar)),('Other Sources:',''.join(src))])
b=B('202')
S['202']=(B('202',0,1,1)[0].replace('from from','from'),[('Award Categories and Guests of Honor',b[0]),('A Partnership of 30 Years',b[1]),('A Path to Higher Learning',b[2]+b[3]),('Nine Students at the Top of the World',b[4]+b[5]),
 ('What Top in the World Means','*'+P('<strong>Top in the World</strong> is one of the highest honors in the Cambridge awards. It goes to the student with the <strong>highest mark worldwide</strong> in a subject. When several students share the same top mark, each of them receives the award.',f'For Ammar Anas Alsayed Mohamed Aboagwa, it was one of several honors. In the same period, Thamer International School also celebrated him as <strong>first in Saudi Arabia in math, physics, and chemistry</strong>. Read more in <a href="{A1}jeddah-school-felicitates-high-achievers">Jeddah School Felicitates High Achievers</a>.'))])
b=B('201');l=split(B('201',0,1,1)[0],'Consul General Ziad Atallah awarded','Ali Al-Ayashi')
S['201']=(l[0],[('116 Students from Nine Schools',l[1]+l[2]),('Words of Thanks and Loyalty',b[0]),('Advice for University and Future Life',b[1]),('The Participating Schools',b[2]+b[3]),
 ('A Shared Moment of Pride','*'+P('For Thamer International School, the ceremony was a chance to see its <strong>Lebanese students</strong> honored beside their peers from eight other schools in Jeddah.','Moments like this bring <strong>families, schools, and the community</strong> together. They remind students that their effort is seen and valued, and encourage them as they prepare for <strong>university and the years ahead</strong>.'))])
b=[x.replace('Schoo<','School<') for x in B('200')];l=split(B('200',0,1,1)[0],'Addressing the guests');m=split(b[0],'Congratulating the students','Philip Rylah,');q=split(b[1],'Nine students in the western')
S['200']=(l[0],[('Education Opens Every Door',l[1]),('Strengthening Ties Between Two Kingdoms',m[0]+m[1]),('A Partnership of 30 Years',m[2]),('Encouragement for the Future',q[0]),('Nine Students at the Top of the World',q[1]+b[2]+b[3]),
 ('About the British Council','*'+P('The <strong>British Council</strong> is the United Kingdom’s organization for cultural relations and educational opportunities. In Saudi Arabia, it works with schools on <strong>international examinations</strong>, including the Cambridge IGCSE, AS Level, and A Level.','Events such as this one give students a chance to meet others who share their ambitions, and give schools a chance to <strong>thank the teachers and parents</strong> behind each result.'))])
b=B('199')
S['199']=(None,[('Pride in Learners Across Saudi Arabia',b[0]+b[1]),('Top in the World in AS Mathematics',b[2]+b[3]),('Success in Information Technology',b[4]+b[5]),('More Awards Across the Kingdom',b[6]+b[7]),('Recognizing High Achievement',b[8]+b[9]),
 ('About Cambridge Qualifications','*'+P('<strong>Cambridge IGCSE</strong> is designed for students aged 14 to 16 and builds a broad base of knowledge across many subjects. <strong>AS and A Levels</strong> follow, and let students study fewer subjects in greater depth as they prepare for university.','Students in many countries sit the <strong>same examinations</strong> in the same series. This is why an award for the highest mark in the world is such a rare distinction.'))])
b=B('198')
S['198']=(None,[('First in Saudi Arabia, Top in the World',b[0]),('More Outstanding Results',b[1]+b[2]+b[3]+b[4]),
 ('What the Best Across Award Means','*'+P('Most Cambridge awards honor a result in one subject. The <strong>Best Across</strong> award is different: it goes to the students with the <strong>highest total marks over several subjects</strong>. It rewards balance as well as talent, because every subject counts.','To win it at AS Level, a student has to prepare for <strong>several demanding examinations</strong> in the same period and perform at the highest standard in all of them.')),
 ('A Main Cambridge Exam Center',b[5]+b[6])])
b=B('154')
S['154']=(None,[('A Source of Pride for the Kingdom',b[0]),
 ('What Top in the World Means','*'+P('The <strong>Top in the World</strong> award goes to the student with the highest mark worldwide in a Cambridge subject. An <strong>AS Level</strong> covers the first part of an advanced course, and the full <strong>A Level</strong> takes the subject further, so both awards reflect a very high command of the subject.',f'The full list of award winners is in <a href="{A1}a-felicitation-for-the-achievers">A Felicitation for the Achievers</a>.')),
 ('Thanks to Teachers, Staff, and Parents',b[1])])
b=B('153')
S['153']=(None,[('Top in the World, the Kingdom, and Jeddah',b[0]),('Recognition from the British Council',b[1]),('Our Award-Winning Students',b[2]),
 ('What These Awards Mean','*'+P('Each award has its own meaning. <strong>Top in the World</strong> and <strong>Top in Saudi Arabia</strong> go to the highest mark in one subject, worldwide or across the Kingdom. The <strong>Best Across</strong> awards honor the highest total marks over a group of subjects.','The table shows strength in both. T.I.S. students stood out in <strong>Applied ICT, Mathematics, Physics, Chemistry, and Biology</strong>, and also took <strong>all three places</strong> in Best Across Three Cambridge A Levels.')),
 ('A Ceremony to Celebrate Success',b[3]+b[4])])
b=B('152')
S['152']=(None,[('An Officially Appointed Centre',b[0]),
 ('About the Examinations','*'+P('<strong>Cambridge IGCSE</strong> is designed for students aged 14 to 16, and <strong>AS and A Levels</strong> are the next step on the way to university. Students around the world sit these examinations and receive qualifications that are <strong>recognized internationally</strong>.')),
 ('The Role of an Examination Centre','*'+P('An examination centre does more than provide a hall. It keeps the papers <strong>secure</strong>, checks the identity of each candidate, and makes sure that everyone works under the <strong>same fair conditions</strong>.','Welcoming more than <strong>600 candidates</strong> from different schools takes careful planning and teamwork. It also gives students a calm and organized place in which to <strong>show their best work</strong>.'))])
b=B('151');rf=B('151',2,0,0)
S['151']=(None,[('A Special 50th Anniversary Edition',b[0]),
 ('About the Book','*'+P('<strong>The Guide to Excellence</strong> was issued by the Cambridge University Students’ Union and looks at <strong>global education and opportunities</strong>. It presents excellence as a balance between the strengths of <strong>tradition</strong> and an open mind about <strong>innovation and the future</strong>.','For Thamer International School, taking part was a chance to share its experience with <strong>educators and readers around the world</strong>.')),
 ('A Proud Team',b[1]),('Where to Find Our Contribution','@')])
plain=lambda s:re.sub(r'\s+','',html.unescape(re.sub('<[^>]+>','',s)))
def newid(o):
    if isinstance(o,dict):
        for k in o:
            if k=='id' and o[k]: o[k]=str(uuid.uuid4()) if isinstance(o[k],str) else o[k]
            else: newid(o[k])
    elif isinstance(o,list): [newid(x) for x in o]
rep=['# New content in the 11 oldest achievement articles','','All original text stays word for word. Only the passages below are new.'];T=json.load(open(W+'t.json'));out={}
os.makedirs(W+'new',exist_ok=True)
t595=[a for r in json.load(open(M['595']['f'])) for k in r['columns'] for a in k['addons'] if a['settings'].get('class')=='tis-n-tx'][0]
LINKS=[(r'<p><strong>Note: </strong>For <strong>ARABIC</strong>(?:(?!</p>).)*ARABIC-OutstandingStudents\.pdf(?:(?!</p>).)*</p>',''),
(r'<a href=\\"http://www\.(?:tawwater\.com|gulfeyes\.net)/[^>]*>([^<]*)</a>',r'\1'),
(r'http://www\.almowaten\.net/','https://www.almowaten.net/'),
(r'http://www\.okaz\.com\.sa/article/1513872/[^"\\]*','https://www.okaz.com.sa/people-situations/na/1513872'),
(r'http://www\.arabnews\.com/saudi-arabia/news/895331','https://www.arabnews.com/saudi-arabia/british-consulate-honors-67-students-for-achievement-895331'),
(r'http://www\.arabnews\.com/saudi-arabia/news/885421','https://www.arabnews.com/saudi-arabia/15-students-win-top-cambridge-awards-885421'),
(r'http://www\.arabnews\.com/saudi-arabia/news/888506','https://www.arabnews.com/saudi-arabia/jeddah-school-felicitates-high-achievers-888506'),
(r'http://saudigazette\.com\.sa/saudi-arabia/outstanding-lebanese-students-honored/','https://saudigazette.com.sa/article/150716'),
(r'http://saudigazette\.com\.sa/saudi-arabia/uk-consulate-honors-outstanding-achievers-cambridge-exams/','https://saudigazette.com.sa/article/151139')]
R595=json.load(open(M['595']['f']))[0];HD0,LEAD=R595['columns'][0]['addons'][:2]
hd=[a for r in json.load(open(M['595']['f'])) for k in r['columns'] for a in k['addons'] if a['settings'].get('class')=='tis-n-h'][0]
for v,(lead,sec) in S.items():
    c=load(v)
    if v in('198','154'): sec=[x for x in sec if x[1][0]!='*']+[x for x in sec if x[1][0]=='*']
    tx=c[1]['columns'][0]['addons'][0]
    before=''.join(plain(a['settings']['text']) for r in c for k in r['columns'] for a in k['addons'] if a['name']=='text_block')
    if lead: c[0]['columns'][1]['addons'][1]['settings']['text']=lead
    L=[];rep+=['',f"## {T[v][0].strip()}"];lst=[t for t,_ in sec]
    def H(t):
        h=copy.deepcopy(hd);newid(h);h['settings']['title']=t;return h
    def X(t):
        x=copy.deepcopy(t595);newid(x);x['settings']['text']=t;return x
    new='';tail=[]
    for t,h in sec:
        L.append(H(t))
        if h=='@': continue
        srcb=''
        if '|' in h: h,srcb=h.rsplit('|',1)
        if h[0]=='*':
            h=h[1:];new+=plain(h);rep+=['',f'**{t}**','']+[re.sub(r'<a [^>]*>(.*?)</a>',r'\1',x).replace('<strong>','**').replace('</strong>','**')+'\n' for x in re.findall('<p>(.*?)</p>',h)]
        L.append(X(h))
        if srcb: L.append(X(srcb))
    first=c[0]['columns'][1]['addons'];assert [a['name'] for a in first]==['heading','text_block'] and c[0]['columns'][0]['addons'][0]['name']=='image'
    f0=copy.deepcopy(LEAD);newid(f0);f0['settings']['text']=first[1]['settings']['text']
    h0=copy.deepcopy(HD0);newid(h0);h0['settings']['title']=first[0]['settings']['title']
    row=copy.deepcopy(R595);newid(row);row['columns'][0]['addons']=[h0,f0]+L
    c=[row]+c[2:]
    j=json.dumps(c,ensure_ascii=False)
    for a,b in LINKS: j=re.sub(a,b,j)
    c=json.loads(j)
    after=''.join(plain(a['settings']['text']) for r in c for k in r['columns'] for a in k['addons'] if a['name']=='text_block')
    from collections import Counter
    d=Counter(after);d.subtract(Counter(before+new));d={k:n for k,n in d.items() if n}
    print(v,'sections',1+len(sec),'words',len(re.sub('<[^>]+>',' ',' '.join(a['settings']['text'] for r in c for k in r['columns'] for a in k['addons'] if a['name']=='text_block')).split()),'letters changed',d)
    open(W+f"new/{M[v]['id']}.json",'w').write(json.dumps(c,ensure_ascii=True));out[str(M[v]['id'])]={'view':int(v),'old':M[v]['m']}
    ti=[a['settings']['title'] for r in c for k in r['columns'] for a in k['addons'] if a['name']=='heading'];assert len(ti)==len(set(ti)),ti
json.dump(out,open(W+'map2.json','w'));open(W+'new-content.md','w').write('\n'.join(rep))
