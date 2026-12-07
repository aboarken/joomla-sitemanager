import json,copy,uuid
src=open(__import__('os').path.join(__import__('os').path.dirname(__file__),'../../v2/source/v2_build.py')).read().split('\nS=[]')[0]
exec(src)  # reuse the v2 helpers (R, clean, tb, raw, column, section, ext, lnk, URL ...)
NS=uuid.UUID('6f1d2c1e-0000-4000-8000-0000000000a3')   # new namespace: v3 IDs differ from v2
def P(path,alt,cls='',eager=False):  # photo from the tis.edu.sa media library (site-relative path)
    c=f' class="{cls}"' if cls else ''
    return f'<img src="{path}" alt="{alt}"{c} '+('loading="eager" decoding="async"' if eager else 'loading="lazy" decoding="async"')+'>'
A=lambda n:f'/images/about/{n}.jpg'; N=lambda n:f'/images/multimedia/news/{n}.jpg'; H=lambda n:f'/images/home/{n}'
URL.update(library=U('/about/facilities/library'),courts=U('/about/facilities/courts'))
S=[]
# 1 HERO
S.append(section('hero','12',[column('hero-c',W12,[
 raw('hero-video',f'<video class="tis-reel" muted loop playsinline preload="none" poster="{H("slide-22.jpg")}" aria-hidden="true"><source src="{VIDEO}" type="video/mp4"></video>'),
 tb('hero-text','tis-hero','<p class="tis-k">Welcome to T.I.S.</p><h1>Inspiring Excellence. <span>Shaping Tomorrow.</span></h1>'
    '<p>Empowering students with knowledge, character, creativity and the confidence to shape a better future.</p>'
    f'<p class="tis-btns">{lnk(URL["enquiry"],"Admissions Enquiry")} {lnk(URL["about"],"Explore Our School")}</p>'),
 tb('hero-stack','tis-stack tis-frame','<p>'+P(A('about-46'),'Girls building a robotics project together in a classroom',eager=True)
    +P(A('about-53'),'Students chatting on a bench in the school garden',eager=True)
    +P(A('about-58'),'A smiling pupil wearing a paper whale hat on a school activity day',eager=True)+'</p>'),
 tb('hero-dock','tis-dock','<ul>'+''.join(f'<li>{x}</li>' for x in [ext(URL['portal'],'Schools’ Portal'),ext(URL['m365'],'Microsoft 365'),lnk(URL['calendar'],'Academic Calendar'),
    lnk(URL['enquiry'],'Admissions Enquiry'),lnk(URL['fees'],'Tuition Fees'),lnk(URL['contact'],'Contact Us')])+'</ul>'),
],'col-md-12')],'tis-r-hero',bg='#17426f',pad=R('0px 0px 0px 0px'),label='Hero: video, photo stack and quick-access dock (overhang)'))
# 2 WELCOME
S.append(section('welcome','6,6',[
 column('wel-a',W6,[tb('wel-collage','tis-collage tis-frame','<p>'+P(A('about-42'),'Girls reading at a table in the school library')
   +P(A('about-61'),'A young pupil in front of a chalkboard drawing')+P(A('about-54'),'Boys gathered at the T.I.S. canteen')+'</p>'
   '<p class="tis-badge"><strong>25+</strong> years of experience</p>')],'col-md-6'),
 column('wel-b',W6,[tb('wel-intro','tis-intro','<p class="tis-k">Who We Are</p><h2>A community of leaders and learners</h2>'
   '<p class="tis-lead">Thamer International Schools (T.I.S.) is a private, independent day school in Jeddah, serving both the local and the expatriate communities.</p>'
   '<p>As an international, selective and non-discriminative school, T.I.S. brings academic excellence, character development, leadership and innovation together. It is co-educational from Pre-K to Grade 4 and segregated from Grade 5 until the year of graduation.</p>'
   '<ul class="tis-ticks"><li>Leaders Community</li><li>Global Learners</li><li>Unique Experience</li><li>Pre-K to Grade 12</li></ul>'
   f'<p class="tis-btns">{lnk(URL["about"],"Learn More About T.I.S.")} {lnk(URL["values"],"Our Core Values")}</p>')],'col-md-6'),
],'tis-r-welcome',pad=R('180px 0px 120px 0px','170px 0px 110px 0px','120px 0px 100px 0px','110px 0px 90px 0px','100px 0px 80px 0px'),label='Who We Are (collage)',center=True))
# 3 BAND
S.append(section('band','12',[column('band-c',W12,[tb('band-ribbon','tis-ribbon','<ul>'+''.join(f'<li>{x}</li>' for x in
 ['Academic Excellence','Leaders Community','Character','Global Learners','Leadership','Unique Experience','Innovation','Pre-K–12'])+'</ul>')],'col-md-12')],
 'tis-r-band',pad=R('0px 0px 0px 0px'),label='Crossing ribbons (decorative marquee)'))
# 4 JOURNEY
stages=[('Kindergarten','Early years',A('about-60'),'Kindergarten pupils playing with modelling dough with their teacher',URL['primary'],'A caring, playful start where our youngest learners build curiosity and confidence.'),
 ('Primary','Up to Grade 5',A('about-52'),'Young pupils in yellow school uniform smiling in a colourful corridor',URL['primary'],'The primary curriculum develops each learner’s skills in the core subjects.'),
 ('Lower Secondary','Grades 6–8',H('home-3.jpg'),'Students working together on a hands-on technology project',URL['lower'],'Prepares students for the senior school, combining both American and British standards.'),
 ('Upper Secondary','Grades 9–12',A('about-51'),'Upper secondary students in lab coats in a science laboratory',URL['upper'],'Two programmes, British and American; each learner chooses to be placed in one of them.')]
S.append(section('journey','12',[column('jour-c',W12,[tb('jour-head','tis-head','<p class="tis-k">Our Educational Journey</p><h2>From first steps to graduation</h2><p>T.I.S. initiates learners on an exciting journey to acquire academic knowledge through a well-studied curriculum, one connected stage at a time.</p>'),
 tb('jour-strip','tis-strip','<ul>'+''.join(f'<li>{P(img,alt)}<div class="tis-card3"><p class="tis-tag">{tag}</p><h3>{t}</h3><p>{tx}</p>{lnk(u,"Explore "+t)}</div></li>' for t,tag,img,alt,u,tx in stages)+'</ul>')],'col-md-12')],
 'tis-r-journey tis-dark',bg='#17426f',pad=R('140px 0px 90px 0px','130px 0px 80px 0px','110px 0px 70px 0px','90px 0px 60px 0px','80px 0px 56px 0px'),label='Our Educational Journey (side-scrolling cards)'))
# 5 CAMPUS
tiles=[(A('about-41'),'Pupils reading at long tables in the school library','Library',URL['library']),
 (A('about-43'),'A computer lab with rows of monitors and pupils at work','Computer Labs',URL['computer']),
 (A('about-45'),'Pupils exploring virtual reality headsets in a technology room','Technology',URL['computer']),
 (A('about-49'),'Girls exercising with steps in a gymnasium','Gymnasiums',URL['gym']),
 (H('slide-27.jpg'),'Students in lab coats in a science laboratory','Science Labs',URL['science']),
 (A('about-48'),'A shaded artificial-grass court on campus','Courts',URL['courts'])]
S.append(section('campus','12',[column('camp-c',W12,[tb('camp-head','tis-head','<p class="tis-k">Our Campus</p><h2>Spaces built for learning</h2><p>Libraries, labs, gymnasiums and courts: modern facilities where students read, experiment, create and compete.</p>'),
 tb('camp-mosaic','tis-mosaic','<ul>'+''.join(f'<li><a href="{u}">{P(img,alt)}<span>{t}</span></a></li>' for img,alt,t,u in tiles)+'</ul>')],'col-md-12')],
 'tis-r-campus',pad=R('110px 0px 120px 0px','100px 0px 110px 0px','80px 0px 90px 0px','64px 0px 72px 0px','56px 0px 64px 0px'),label='Our Campus (mosaic)'))
# 6 WHY
S.append(section('why','6,6',[
 column('why-a',W6,[tb('why-shot','tis-shot','<p>'+P(A('about-47'),'A boys’ football team lined up on the school pitch')+P('/images/old/Academics/student-council.jpg','A student speaking at a Student Council election','tis-frame')+'</p>')],'col-md-6'),
 column('why-b',W6,[tb('why-text','tis-why',f'<p class="tis-k">Why Choose T.I.S.?</p><h2>Students are our highest priority</h2><p>T.I.S. is highly committed to providing students with the best level of education: an international environment, dedicated educators, modern facilities and a culture of leadership and student empowerment.</p><p class="tis-btns">{lnk(URL["principal"],"Message from the Principal")} {lnk(URL["council"],"Student Council")}</p>'),
  tb('why-figs','tis-figs','<ul><li><strong>25+</strong> Years of experience</li><li><strong>15,000+</strong> Students and alumni</li><li><strong>50+</strong> Clubs and activities</li><li><strong>450+</strong> Employees and teachers</li></ul>')],'col-md-6'),
],'tis-r-why',bg='#eef4f0',pad=R('110px 0px 190px 0px','100px 0px 180px 0px','80px 0px 150px 0px','64px 0px 140px 0px','56px 0px 130px 0px'),label='Why Choose T.I.S. (bleeding photo + figures)'))
# 7 PROGRAMMES
progs=[('British Programme','Cambridge Checkpoint, followed by IGCSE and A Levels.',[lnk(URL['checkpoint'],'Cambridge Checkpoint'),lnk(URL['igcse'],'IGCSEs and A Levels')]),
 ('American Programme','One of the two programmes students choose between in the upper secondary stage.',[lnk(URL['american'],'American Programme')]),
 ('MAP Assessments','NWEA MAP assessments that follow each student’s progress over time.',[lnk(URL['map'],'About MAP'),ext(URL['mapprac'],'MAP practice tests')]),
 ('DELF','The internationally recognised French-language diploma.',[lnk(URL['delf'],'About DELF')])]
S.append(section('programmes','12',[column('prog-c',W12,[tb('prog-title','tis-progt','<p class="tis-k">Academic Programmes</p><h2>International pathways</h2><p>Internationally recognised programmes and assessments, with a choice between the British and American routes in the upper years.</p>')]+
 [tb(f'prog-{i}','tis-prog',f'<h3>{t}</h3><p>{tx}</p><ul>'+''.join(f'<li>{x}</li>' for x in ls)+'</ul>') for i,(t,tx,ls) in enumerate(progs)],'col-md-12')],
 'tis-r-prog',pad=R('0px 0px 100px 0px','0px 0px 90px 0px','0px 0px 80px 0px','0px 0px 64px 0px','0px 0px 56px 0px'),label='Academic Programmes (cards pulled up)'))
# 8 MOMENTS
moments=[(N('tedx-event-2026'),'The TEDx stage at a T.I.S. event in Jeddah','TEDx 2026 at T.I.S.'),
 (N('silver-jubilee-1'),'Guests launching the T.I.S. Silver Jubilee celebration','Silver Jubilee: 25 years'),
 (N('trip-to-spain-2025'),'Students on a school trip in Spain','School trip to Spain'),
 (N('game-development-lab-2025'),'The new game development lab with rows of gaming stations','Our game development lab'),
 (N('collaboration-with-jeddah-snipers-2025'),'Pupils in a sports session with Jeddah Snipers Academy','After-school sport'),
 (N('memorable-alumni-event-2025'),'Graduates at the T.I.S. alumni gathering','Alumni gathering')]
S.append(section('moments','12',[column('mom-c',W12,[tb('mom-head','tis-head',f'<p class="tis-k">Life at T.I.S.</p><h2>Moments from our school year</h2><p>Talks, trips, celebrations and new spaces: a few highlights from recent news. {lnk(URL["videos"],"Watch our videos")}.</p>'),
 tb('mom-pola','tis-pola','<ul>'+''.join(f'<li><a href="{URL["news"]}">{P(img,alt)}<span>{t}</span></a></li>' for img,alt,t in moments)+'</ul>')],'col-md-12')],
 'tis-r-moments',pad=R('100px 0px 90px 0px','90px 0px 80px 0px','72px 0px 64px 0px','56px 0px 52px 0px','48px 0px 48px 0px'),label='Moments (polaroids)'))
# 9 NEWS + ACCREDITATIONS
art=copy.deepcopy(find('6a4b9990-40fa-44a5-9ef2-3879f66f1238')); s=art['settings']
s.update(article_heading_selector='h3',show_intro=1,intro_limit=120,intro_color='#4b5f77',article_title_text_color='#17426f',article_title_text_color_hover='#2b6843',
 date_color='#4b5f77',readmore_text='Read more',readmore_color='#2b6843',readmore_color_hover='#235638',readmore_status='normal',border=0,border_width=0,border_color='',
 radius=18,border_radius=18,content_radius=18,image_radius=0,show_boxshadow=0,background_color='#ffffff',link_articles=0)
s['class']='tis-news'; s['global_text_color']=''; s['article_title_margin_top']=R('0')
logos=[('icon-3.png','Cambridge International Examinations, Cambridge International School logo','Cambridge International','Examinations centre'),
 ('icon-1.png','Cognia accredited logo','Cognia','Accredited'),('icon-5.png','Edexcel Approved Centre from Pearson logo','Pearson Edexcel','Approved centre'),
 ('icon-7.gif','Oxford International AQA Examinations Approved Centre logo','Oxford International AQA','Examinations')]
S.append(section('news','12',[column('news-c',W12,[
 tb('news-head','tis-head','<p class="tis-k">Latest News</p><h2>News and achievements</h2><p>T.I.S. continues to demonstrate its commitment to academic excellence through recent achievements and ongoing efforts to secure prestigious educational accreditations.</p>',keep_id='0eef2afd-6365-40a9-bbd7-87af1c255a7b'),
 art,
 tb('news-more','tis-more',f'<p class="tis-btns">{lnk(URL["news"],"View All News")} {lnk(URL["events"],"Events")} {lnk(URL["achievements"],"Achievements")}</p>'),
 tb('acc-logos','tis-logos','<ul>'+''.join(f'<li><a href="{URL["accred"]}"><img src="{H(f)}" alt="{alt}" loading="lazy"><span><strong>{n}</strong> {dsc}</span></a></li>' for f,alt,n,dsc in logos)+'</ul>'),
],'col-md-12')],'tis-r-news',bg='#f4f6f9',label='News (Articles addon) + Accreditations'))
# 10 HUB
def card(img,alt,t,sub,items): return f'<p>{P(img,alt,"tis-frame")}</p><h3>{t}</h3><p>{sub}</p><ul>'+''.join(f'<li>{x}</li>' for x in items)+'</ul>'
S.append(section('hub','12',[column('hub-c',W12,[
 tb('hub-head','tis-head','<p class="tis-k">Quick Access Hub</p><h2>Pick who you are</h2><p>Parents, students and staff: reach the T.I.S. services and learning platforms you use most, in one or two taps.</p>'),
 tb('hub-parents','tis-card',card(H('slide-26.jpg'),'Young pupils smiling in a decorated school corridor','Parents','Family services and information',[ext(URL['portal'],'Schools’ Portal'),lnk(URL['calendar'],'Academic Calendar'),ext(URL['agendas'],'Agendas and Notifications'),
   lnk(URL['handbooks'],'School Handbooks'),lnk(URL['fees'],'Tuition Fees'),lnk(URL['transport'],'Transportation'),lnk(URL['counselling'],'Student Support'),lnk(URL['contact'],'Contact the School')])),
 tb('hub-students','tis-card',card(N('game-development-lab-2025'),'Gaming stations in the game development lab','Students','Learning tools and platforms',[ext(URL['m365'],'Microsoft 365'),ext(URL['teams'],'Microsoft Teams'),ext(URL['onedrive'],'OneDrive'),
   ext(URL['portal'],'Schools’ Portal'),ext(URL['qubits'],'Qubits'),ext(URL['mcgraw'],'McGraw Hill'),ext(URL['mymaths'],'Oxford MyMaths (Grades 1–5)'),ext(URL['myimaths'],'Oxford MyiMaths (Grades 6–12)'),ext(URL['kerboodle'],'Oxford Kerboodle'),ext(URL['mapprac'],'NWEA MAP')])),
 tb('hub-staff','tis-card',card(H('slide-21.jpg'),'A teacher leading an interactive lesson with kindergarten pupils','Staff','Workspace and support',[ext(URL['admin'],'Staff Portal'),ext(URL['m365'],'Microsoft 365'),ext(URL['outlook'],'Outlook'),ext(URL['teams'],'Microsoft Teams'),
   ext(URL['emails'],'Emails Portal'),ext(URL['bookings'],'Bookings'),ext(URL['surveys'],'Surveys'),lnk(URL['request'],'IT Service Desk')])),
],'col-md-12')],'tis-r-hub tis-dark',bg='#17426f',label='Quick Access Hub (role cards, photos pop out)'))
# 11 ADMISSIONS
modal=copy.deepcopy(find(1647309824951)); clean(modal); ms=modal['settings']
ms.update(modal_content_text=''); ms['class']='tis-film'
ms['global_background_type']='image'; ms['global_background_image']={'src':'images/home/home-4.jpg','alt':'The Thamer International Schools building in Jeddah','height':659,'width':1668}
ms['global_background_size']='cover'; ms['global_background_position']='0% 50%'; ms['selector_icon_background']='#2b6843'; ms['selector_icon_color']='#ffffff'
ms['button_text']='Play the T.I.S. video'; ms['global_padding']=R('0px 0px 0px 0px')
SCRIPT=open('/tmp/claude-0/s/203032586177/scratchpad/work/v3_script.js').read()
S.append(section('admit','6,6',[
 column('adm-a',W6,[modal,tb('adm-tilt','tis-tilt tis-frame','<p>'+P(A('about-50'),'A colourful kindergarten gymnasium with play tunnels and mats')+'</p>')],'col-md-6'),
 column('adm-b',W6,[tb('adm-text','tis-admit','<p class="tis-k">Admissions</p><h2>Your child’s journey to excellence starts here</h2>'
   '<p>Discover an inspiring learning environment where knowledge, character and leadership come together to prepare students for a successful future.</p>'
   '<p>Complete the online enquiry form and we will send you information about your child’s study options. You can expect to hear from us within a day; detailed questions may take a little longer.</p>'
   f'<p class="tis-btns">{lnk(URL["enquiry"],"Make an Enquiry")} {lnk(URL["admissions"],"Explore Admissions")}</p>'
   f'<ul class="tis-contact"><li>Thamer International Schools, Jeddah, Saudi Arabia</li><li>{ext(URL["whatsapp"],"WhatsApp +966 12 697 7033")}</li><li>{lnk(URL["contact"],"Send us a message")}</li></ul>',keep_id=1647309824963),
  raw('page-script','<script>'+SCRIPT+'</script>')],'col-md-6'),
],'tis-r-admit',pad=R('130px 0px 120px 0px','120px 0px 110px 0px','90px 0px 90px 0px','72px 0px 72px 0px','64px 0px 64px 0px'),label='Admissions + Contact (overlapping card)',center=True))
CSS=open('/tmp/claude-0/s/203032586177/scratchpad/work/v3.css').read()
res=copy.deepcopy(d); res['template']=json.dumps(S,ensure_ascii=False,separators=(',',':')); res['css']=CSS
json.dump(res,open('/tmp/claude-0/s/203032586177/scratchpad/out/v3/tis-homepage-redesign.json','w'),ensure_ascii=False,separators=(',',':'))
print('sections',len(S))
