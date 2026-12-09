import json,copy,uuid
src=open(__import__('os').path.join(__import__('os').path.dirname(__file__),'../../v2/source/v2_build.py')).read().split('\nS=[]')[0]
exec(src)  # reuse the v2 helpers (R, clean, tb, raw, column, section, ext, lnk, URL ...)
NS=uuid.UUID('6f1d2c1e-0000-4000-8000-0000000000a4')   # new namespace: v3 IDs differ from v2
def P(path,alt,cls='',eager=False):  # photo from the tis.edu.sa media library (site-relative path)
    c=f' class="{cls}"' if cls else ''
    return f'<img src="{path}" alt="{alt}"{c} '+('loading="eager" decoding="async"' if eager else 'loading="lazy" decoding="async"')+'>'
A=lambda n:f'/images/about/{n}.jpg'; N=lambda n:f'/images/multimedia/news/{n}.jpg'; H=lambda n:f'/images/home/{n}'
URL.update(library=U('/about/facilities/library'),courts=U('/about/facilities/courts'))
S=[]
URL.update(policy=URL['admissions'])
# 1 HERO (video, H1, Admin-Portal-style quick links)
S.append(section('hero','12',[column('hero-c',W12,[
 raw('hero-video',f'<video class="tis-reel" muted loop playsinline preload="none" poster="{H("slide-22.jpg")}" aria-hidden="true"><source src="{VIDEO}" type="video/mp4"></video>'),
 tb('hero-text','tis-hero','<p class="tis-k">Welcome to T.I.S.</p><h1>Inspiring Excellence. <span>Shaping Tomorrow.</span></h1>'
    '<p>Empowering students with knowledge, character, creativity and the confidence to shape a better future.</p>'
    f'<p class="tis-btns">{lnk(URL["enquiry"],"Admissions Enquiry")} {lnk(URL["about"],"Explore Our School")}</p>'),
 tb('hero-quick','tis-quick','<ul>'+''.join(f'<li>{x}</li>' for x in [ext(URL['m365'],'Microsoft 365'),ext(URL['portal'],'Schools’ Portal'),lnk(URL['admissions'],'Admissions'),
    lnk(URL['calendar'],'Calendars'),lnk(URL['news'],'News'),lnk(URL['events'],'Events'),lnk(URL['contact'],'Contact Us')])+'</ul>'),
],'col-md-12')],'tis-r-hero',bg='#17426f',pad=R('0px 0px 0px 0px'),label='Hero: video + quick links (Admin Portal style)'))
# 2 WELCOME
S.append(section('welcome','6,6',[
 column('wel-a',W6,[tb('wel-grid','tis-grid','<p>'+P(A('about-42'),'Girls reading at a table in the school library')
   +P(A('about-46'),'Girls building a robotics project together in a classroom')+P(A('about-53'),'Students chatting on a bench in the school garden')+'</p>'
   '<p class="tis-badge"><strong>25+</strong> years of experience</p>')],'col-md-6'),
 column('wel-b',W6,[tb('wel-intro','tis-intro','<p class="tis-k">Who We Are</p><h2>A community of leaders and learners</h2>'
   '<p class="tis-lead">Thamer International Schools (T.I.S.) is a private, independent day school in Jeddah, serving both the local and the expatriate communities.</p>'
   '<p>As an international, selective and non-discriminative school, T.I.S. brings academic excellence, character development, leadership and innovation together. It is co-educational from Pre-K to Grade 4 and segregated from Grade 5 until the year of graduation.</p>'
   '<ul class="tis-ticks"><li>Leaders Community</li><li>Global Learners</li><li>Unique Experience</li><li>Pre-K to Grade 12</li></ul>'
   f'<p class="tis-btns">{lnk(URL["about"],"Learn More About T.I.S.")} {lnk(URL["values"],"Our Core Values")}</p>')],'col-md-6'),
],'tis-r-welcome',pad=R('120px 0px 120px 0px','110px 0px 110px 0px','90px 0px 100px 0px','72px 0px 90px 0px','64px 0px 80px 0px'),label='Who We Are (photo grid)',center=True))
# 3 BAND
S.append(section('band','12',[column('band-c',W12,[tb('band-ribbon','tis-ribbon','<ul>'+''.join(f'<li>{x}</li>' for x in
 ['Academic Excellence','Leaders Community','Character','Global Learners','Leadership','Unique Experience','Innovation','Pre-K–12'])+'</ul>')],'col-md-12')],
 'tis-r-band',pad=R('0px 0px 0px 0px'),label='Green ribbon (moving words)'))
# 4 JOURNEY
stages=[('Kindergarten','Early years',A('about-60'),'Kindergarten pupils playing with modelling dough with their teacher',URL['primary'],'A caring, playful start where our youngest learners build curiosity and confidence.'),
 ('Primary','Up to Grade 5',A('about-52'),'Young pupils in yellow school uniform smiling in a colourful corridor',URL['primary'],'The primary curriculum develops each learner’s skills in the core subjects.'),
 ('Lower Secondary','Grades 6–8',H('home-3.jpg'),'Students working together on a hands-on technology project',URL['lower'],'Prepares students for the senior school, combining both American and British standards.'),
 ('Upper Secondary','Grades 9–12',A('about-51'),'Upper secondary students in lab coats in a science laboratory',URL['upper'],'Two programmes, British and American; each learner chooses to be placed in one of them.')]
S.append(section('journey','12',[column('jour-c',W12,[tb('jour-head','tis-head','<p class="tis-k">Our Educational Journey</p><h2>From first steps to graduation</h2><p>T.I.S. initiates learners on an exciting journey to acquire academic knowledge through a well-studied curriculum, one connected stage at a time.</p>'),
 tb('jour-strip','tis-strip','<ul>'+''.join(f'<li>{P(img,alt)}<div class="tis-card3"><p class="tis-tag">{tag}</p><h3>{t}</h3><p>{tx}</p>{lnk(u,"Explore "+t)}</div></li>' for t,tag,img,alt,u,tx in stages)+'</ul>')],'col-md-12')],
 'tis-r-journey tis-dark',bg='#17426f',pad=R('130px 0px 80px 0px','120px 0px 70px 0px','100px 0px 60px 0px','84px 0px 50px 0px','76px 0px 46px 0px'),label='Our Educational Journey (full-width cards)'))
# 5 WHY (version 3 design)
S.append(section('why','6,6',[
 column('why-a',W6,[tb('why-shot','tis-shot','<p>'+P(A('about-47'),'A boys’ football team lined up on the school pitch')+P('/images/old/Academics/student-council.jpg','A student speaking at a Student Council election','tis-frame')+'</p>')],'col-md-6'),
 column('why-b',W6,[tb('why-text','tis-why',f'<p class="tis-k">Why Choose T.I.S.?</p><h2>Students are our highest priority</h2><p>T.I.S. is highly committed to providing students with the best level of education: an international environment, dedicated educators, modern facilities and a culture of leadership and student empowerment.</p><p class="tis-btns">{lnk(URL["principal"],"Message from the Principal")} {lnk(URL["council"],"Student Council")}</p>'),
  tb('why-figs','tis-figs','<ul><li><strong>25+</strong> Years of experience</li><li><strong>15,000+</strong> Students and alumni</li><li><strong>50+</strong> Clubs and activities</li><li><strong>450+</strong> Employees and teachers</li></ul>')],'col-md-6'),
],'tis-r-why',bg='#eef4f0',pad=R('110px 0px 190px 0px','100px 0px 180px 0px','80px 0px 150px 0px','64px 0px 140px 0px','56px 0px 130px 0px'),label='Why Choose T.I.S. (bleeding photo + figures)'))
# 6 PROGRAMMES
progs=[('British Programme','Cambridge Checkpoint, followed by IGCSE and A Levels.',[lnk(URL['checkpoint'],'Cambridge Checkpoint'),lnk(URL['igcse'],'IGCSEs and A Levels')]),
 ('American Programme','One of the two programmes students choose between in the upper secondary stage.',[lnk(URL['american'],'American Programme')]),
 ('MAP Assessments','NWEA MAP assessments that follow each student’s progress over time.',[lnk(URL['map'],'About MAP'),ext(URL['mapprac'],'MAP practice tests')]),
 ('DELF','The internationally recognised French-language diploma.',[lnk(URL['delf'],'About DELF')])]
S.append(section('programmes','12',[column('prog-c',W12,[tb('prog-title','tis-progt','<p class="tis-k">Academic Programmes</p><h2>International pathways</h2><p>Internationally recognised programmes and assessments, with a choice between the British and American routes in the upper years.</p>')]+
 [tb(f'prog-{i}','tis-prog',f'<h3>{t}</h3><p>{tx}</p><ul>'+''.join(f'<li>{x}</li>' for x in ls)+'</ul>') for i,(t,tx,ls) in enumerate(progs)],'col-md-12')],
 'tis-r-prog',pad=R('0px 0px 100px 0px','0px 0px 90px 0px','0px 0px 80px 0px','0px 0px 64px 0px','0px 0px 56px 0px'),label='Academic Programmes'))
# 7 MOMENTS
moments=[(N('tedx-event-2026'),'The TEDx stage at a T.I.S. event in Jeddah','TEDx 2026 at T.I.S.'),
 (N('silver-jubilee-1'),'Guests launching the T.I.S. Silver Jubilee celebration','Silver Jubilee: 25 years'),
 (N('trip-to-spain-2025'),'Students on a school trip in Spain','School trip to Spain'),
 (N('game-development-lab-2025'),'The new game development lab with rows of gaming stations','Our game development lab'),
 (N('collaboration-with-jeddah-snipers-2025'),'Pupils in a sports session with Jeddah Snipers Academy','After-school sport'),
 (N('memorable-alumni-event-2025'),'Graduates at the T.I.S. alumni gathering','Alumni gathering')]
S.append(section('moments','12',[column('mom-c',W12,[tb('mom-head','tis-head',f'<p class="tis-k">Life at T.I.S.</p><h2>Moments from our school year</h2><p>Talks, trips, celebrations and new spaces: a few highlights from recent news. {lnk(URL["videos"],"Watch our videos")}.</p>'),
 tb('mom-pola','tis-pola','<ul>'+''.join(f'<li><a href="{URL["news"]}">{P(img,alt)}<span>{t}</span></a></li>' for img,alt,t in moments)+'</ul>')],'col-md-12')],
 'tis-r-moments',pad=R('100px 0px 90px 0px','90px 0px 80px 0px','72px 0px 64px 0px','56px 0px 52px 0px','48px 0px 48px 0px'),label='Moments (polaroids)'))
# 8 NEWS + moving accreditation logos
art=copy.deepcopy(find('6a4b9990-40fa-44a5-9ef2-3879f66f1238')); s=art['settings']
s.update(article_heading_selector='h3',show_intro=1,intro_limit=120,intro_color='#4b5f77',article_title_text_color='#17426f',article_title_text_color_hover='#2b6843',
 date_color='#4b5f77',readmore_text='Read more',readmore_color='#2b6843',readmore_color_hover='#235638',readmore_status='normal',border=0,border_width=0,border_color='',
 radius=18,border_radius=18,content_radius=18,image_radius=0,show_boxshadow=0,background_color='#ffffff',link_articles=0)
s['class']='tis-news'; s['global_text_color']=''; s['article_title_margin_top']=R('0')
LOGOS=['Pearson Edexcel Approved Centre','College Board','Cambridge International Examinations, Cambridge International School','Saudi Leading Schools','ISO 9001:2015 certified (IAS, BQSR)','AROQA School Accreditation','Cognia accredited','British Council International School Award','Oxford International AQA Examinations Approved Centre']
S.append(section('news','12',[column('news-c',W12,[
 tb('news-head','tis-head','<p class="tis-k">Latest News</p><h2>News and achievements</h2><p>T.I.S. continues to demonstrate its commitment to academic excellence through recent achievements and ongoing efforts to secure prestigious educational accreditations.</p>',keep_id='0eef2afd-6365-40a9-bbd7-87af1c255a7b'),
 art,
 tb('news-more','tis-more',f'<p class="tis-btns">{lnk(URL["news"],"View All News")} {lnk(URL["events"],"Events")} {lnk(URL["achievements"],"Achievements")}</p>'),
 tb('acc-marq','tis-marq','<p>Accredited and recognised by</p><ul>'+''.join(f'<li><a href="{URL["accred"]}"><img src="/images/about/accreditation.jpg" alt="{n}" loading="lazy" decoding="async"></a></li>' for n in LOGOS)+'</ul>'),
],'col-md-12')],'tis-r-news',bg='#f4f6f9',pad=R('100px 0px 70px 0px','90px 0px 64px 0px','72px 0px 56px 0px','56px 0px 48px 0px','48px 0px 44px 0px'),label='News (Articles addon) + moving accreditation logos'))
# 9 PARENTS (new)
def grp(title,desc,items): return f'<div class="tis-pg"><h3>{title}</h3><p>{desc}</p><ul>'+''.join(f'<li class="tis-i-{ic}">{x}</li>' for ic,x in items)+'</ul></div>'
S.append(section('parents','12',[column('par-c',W12,[tb('par-kit','tis-par',
 '<p class="tis-k">For Parents</p><h2>Everything you need, in one place</h2>'
 '<p>From your first enquiry to everyday school life: choose what you need and go straight to it.</p>'
 '<p><img class="tis-plogo" src="/images/other/logo-l.png" alt="" loading="lazy"><img class="tis-pphoto" src="/images/about/about-61.jpg" alt="" loading="lazy"></p>'
 '<div class="tis-pp">'
 +grp('Joining T.I.S.','Admissions, fees and getting to school.',[('policy',lnk(URL['admissions'],'Admission Policy')),('enquiry',lnk(URL['enquiry'],'Make an Enquiry')),('fees',lnk(URL['fees'],'Tuition Fees')),('bus',lnk(URL['transport'],'Transportation'))])
 +grp('Day to day','The portal, notifications and the school year.',[('portal',ext(URL['portal'],'Schools’ Portal')),('bell',ext(URL['agendas'],'Agendas and Notifications')),('cal',lnk(URL['calendar'],'Academic Calendar')),('book',lnk(URL['handbooks'],'School Handbooks'))])
 +grp('Support and contact','Counselling and the quickest ways to reach us.',[('care',lnk(URL['counselling'],'Student Support')),('wa',ext(URL['whatsapp'],'WhatsApp')),('mail',lnk(URL['contact'],'Send a Message')),('values',lnk(URL['values'],'Our Core Values'))])
 +'</div>')],'col-md-12')],
 'tis-r-parents',pad=R('110px 0px 110px 0px','100px 0px 100px 0px','80px 0px 80px 0px','64px 0px 64px 0px','56px 0px 56px 0px'),label='For Parents (tabs + phone)'))
# 10 ADMISSIONS (photo slider + original card)
slides=[(H('home-4.jpg'),'The Thamer International Schools building in Jeddah'),(A('about-41'),'Pupils reading at long tables in the school library'),
 (A('about-43'),'A computer lab with rows of monitors and pupils at work'),(A('about-49'),'Girls exercising in the gymnasium'),(A('about-48'),'A shaded artificial-grass court on campus')]
SCRIPT=open('/tmp/claude-0/s/203032586177/scratchpad/work/v4_script.js').read()
S.append(section('admit','6,6',[
 column('adm-a',W6,[tb('adm-slides','tis-slides','<p>'+''.join(P(i,a) for i,a in slides)+'</p>')],'col-md-6'),
 column('adm-b',W6,[tb('adm-text','tis-admit','<p class="tis-k">Admissions</p><h2>Your child’s journey to excellence starts here</h2>'
   '<p>Discover an inspiring learning environment where knowledge, character and leadership come together to prepare students for a successful future.</p>'
   '<p>Complete the online enquiry form and we will send you information about your child’s study options. You can expect to hear from us within a day; detailed questions may take a little longer.</p>'
   f'<p class="tis-btns">{lnk(URL["enquiry"],"Make an Enquiry")} {lnk(URL["admissions"],"Explore Admissions")}</p>'
   f'<ul class="tis-contact"><li>Thamer International Schools, Jeddah, Saudi Arabia</li><li>{ext(URL["whatsapp"],"WhatsApp +966 12 697 7033")}</li><li>{lnk(URL["contact"],"Send us a message")}</li></ul>',keep_id=1647309824963),
  raw('page-script','<script>'+SCRIPT+'</script>')],'col-md-6'),
],'tis-r-admit',pad=R('120px 0px 120px 0px','110px 0px 110px 0px','90px 0px 90px 0px','72px 0px 72px 0px','64px 0px 64px 0px'),label='Admissions (photo slider + enquiry card)',center=True))
CSS=open('/tmp/claude-0/s/203032586177/scratchpad/work/v4.css').read()
res=copy.deepcopy(d); res['template']=json.dumps(S,ensure_ascii=False,separators=(',',':')); res['css']=CSS
json.dump(res,open('/tmp/claude-0/s/203032586177/scratchpad/out/v4/tis-homepage-redesign.json','w'),ensure_ascii=False,separators=(',',':'))
print('sections',len(S))
