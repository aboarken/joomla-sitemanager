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
   +P(H('slide-21.jpg'),'Young pupils in a bright classroom answering their teacher beside an interactive screen')+P(H('slide-24.jpg'),'A student in boxing gloves training in front of a “Start training” wall mural')+'</p>'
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
# 5 WHY (version 3 design)
S.append(section('why','6,6',[
 column('why-a',W6,[tb('why-shot','tis-shot','<p>'+P(H('slide-5.jpg'),'Smiling girls giving a thumbs-up as they crowd into a classroom doorway')+'</p>')],'col-md-6'),
 column('why-b',W6,[tb('why-text','tis-why',f'<p class="tis-k">Why Choose T.I.S.?</p><h2>Students are our highest priority</h2><p>T.I.S. is highly committed to providing students with the best level of education: an international environment, dedicated educators, modern facilities and a culture of leadership and student empowerment.</p><p class="tis-btns">{lnk(URL["principal"],"Message from the Principal")} {lnk(URL["council"],"Student Council")}</p>'),
  tb('why-reasons','tis-reasons','<ul><li><h3>Excellence beyond the classroom</h3><p>Academic achievement goes hand in hand with character building, leadership and ethical development.</p></li><li><h3>A balanced and caring environment</h3><p>A safe, supportive and inspiring place for academic, creative, sporting and personal growth.</p></li><li><h3>A diverse and inclusive community</h3><p>Every student is valued, encouraged and supported to reach their full potential.</p></li><li><h3>Dedicated educators, outstanding results</h3><p>Strong results in internal and external examinations, driven by highly qualified, passionate educators.</p></li></ul><p class="tis-motto"><span>Our motto</span> “Students &amp; Staff First”</p>'),
  tb('why-figs','tis-figs','<ul><li><strong>25+</strong> Years of experience</li><li><strong>15,000+</strong> Students and alumni</li><li><strong>50+</strong> Clubs and activities</li><li><strong>450+</strong> Employees and teachers</li></ul>')],'col-md-6'),
],'tis-r-why',bg='#eef4f0',pad=R('240px 0px 120px 0px','225px 0px 110px 0px','150px 0px 88px 0px','124px 0px 72px 0px','112px 0px 64px 0px'),label='Why Choose T.I.S. (bleeding photo + figures)'))
# 6 ADMISSIONS INFORMATION (replaces Academic Programmes): a five-step path, the Admission Office card and policy tiles. All wording from the tis.edu.sa admissions pages.
URL.update(register=U('/admissions/registration/register-now'),entrance=U('/admissions/registration/entrance-exam'),payment=U('/admissions/information/payment-policy'),
 withdrawal=U('/admissions/information/withdrawal-policy'),faq=U('/admissions/information/faq'))
steps=[('Make an enquiry','Share a few details and we will send you information about your child’s study options. You can expect to hear from us within a day.',lnk(URL['enquiry'],'Make an Enquiry')),
 ('Visit and meet us','Visit the Admission Office to meet our registrar or schedule a school tour.',''),
 ('Apply online','Submit a fully completed application, with accurate information and the relevant supporting documents.',lnk(URL['register'],'Register Now')),
 ('Entrance assessment and interview','Students are considered after submitting all required documents and completing the entrance assessment and interview. Syllabus guides are available for Primary, Middle and Senior School.',lnk(URL['entrance'],'Entrance Exam')),
 ('Evaluation and placement','The Admission Committee reviews academic records, including transcripts and report cards, to decide eligibility and grade placement.','')]
tiles=[(URL['admissions'],'Admission Policy'),(URL['fees'],'Tuition Fees'),(URL['payment'],'Payment Policy'),(URL['withdrawal'],'Withdrawal Policy'),(URL['transport'],'Transportation'),(URL['faq'],'FAQ')]
S.append(section('ainfo','12',[column('ainfo-c',W12,[
 tb('ainfo-head','tis-head','<p class="tis-k">Admissions Information</p><h2>Your path to T.I.S.</h2><p>Admission to T.I.S. is competitive and selective. Our admissions process ensures the best possible academic and social fit for every applicant.</p>'),
 tb('ainfo-steps','tis-path','<ol>'+''.join(f'<li><h3>{t}</h3><p>{tx}</p>'+(f'<p class="tis-plink">{l}</p>' if l else '')+'</li>' for t,tx,l in steps)+'</ol>'),
 tb('ainfo-office','tis-office','<p class="tis-k">Admission Office</p><h3>We would love to meet you</h3><ul><li><strong>Sunday to Thursday</strong> 8:00 a.m. to 3:00 p.m., throughout the school year</li><li><strong>Telephone</strong> <a href="tel:+966126392400">+966 12 639 2400</a> or <a href="tel:+966126986400">+966 12 698 6400</a>, extension 313</li></ul>'+f'<p class="tis-btns">{lnk(URL["register"],"Register Now")}</p>'),
 tb('ainfo-tiles','tis-tiles','<p class="tis-sr">Admissions policies and information</p><ul>'+''.join(f'<li>{lnk(u,t)}</li>' for u,t in tiles)+'</ul>'),
 tb('ainfo-pic','tis-apic','<p>'+P(H('home-4.jpg'),'The Thamer International Schools building in Jeddah, home of the Admission Office')+'</p><p class="tis-acap"><strong>Visit us</strong> Meet our registrar or book a school tour</p>'),
],'col-md-12')],'tis-r-ainfo',pad=R('64px 0px 110px 0px','60px 0px 100px 0px','52px 0px 88px 0px','44px 0px 72px 0px','40px 0px 64px 0px'),label='Admissions information'))

# 4 JOURNEY
stages=[('Kindergarten','Early years',A('about-60'),'Kindergarten pupils playing with modelling dough with their teacher',URL['primary'],'A caring, playful start where our youngest learners build curiosity and confidence.'),
 ('Primary','Up to Grade 5',H('slide-22.jpg'),'Girls in school uniform chatting together on a bench in the school garden',URL['primary'],'The primary curriculum develops each learner’s skills in the core subjects.'),
 ('Lower Secondary','Grades 6–8',H('slide-7.jpg'),'Two pupils dressed as characters from a story, holding wands, on a book day',URL['lower'],'Prepares students for the senior school, combining both American and British standards.'),
 ('Upper Secondary','Grades 9–12',H('slide-27.jpg'),'Upper secondary students in lab coats in a science laboratory',URL['upper'],'Two programmes, British and American; each learner chooses to be placed in one of them.')]
S.append(section('journey','12',[column('jour-c',W12,[tb('jour-head','tis-head','<p class="tis-k">Our Educational Journey</p><h2>From first steps to graduation</h2><p>T.I.S. initiates learners on an exciting journey to acquire academic knowledge through a well-studied curriculum, one connected stage at a time.</p>'),
 tb('jour-strip','tis-strip','<ul>'+''.join(f'<li>{P(img,alt)}<div class="tis-card3"><p class="tis-tag">{tag}</p><h3>{t}</h3><p>{tx}</p>{lnk(u,"Explore "+t)}</div></li>' for t,tag,img,alt,u,tx in stages)+'</ul>')],'col-md-12')],
 'tis-r-journey tis-dark',bg='#17426f',pad=R('64px 0px 80px 0px','60px 0px 70px 0px','52px 0px 60px 0px','44px 0px 50px 0px','40px 0px 46px 0px'),label='Our Educational Journey (full-width cards)'))
# 8 NEWS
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
],'col-md-12')],'tis-r-news',bg='#f4f6f9',pad=R('100px 0px 100px 0px','90px 0px 90px 0px','72px 0px 72px 0px','56px 0px 56px 0px','48px 0px 48px 0px'),label='News (Articles addon)'))
# 10 ADMISSIONS (version 3 layout; a photo in place of the video)
SCRIPT=open('/tmp/claude-0/s/203032586177/scratchpad/work/v4_script.js').read()
S.append(section('admit','6,6',[
 column('adm-a',W6,[tb('adm-pic','tis-pic','<p class="tis-pframe">'+P(A('about-61'),'A young pupil smiling beside a chalkboard drawing that reads “It’s crazy hair in the air”')+'</p><p class="tis-chip"><strong>Within a day</strong> Expect a reply to your enquiry</p>')],'col-md-6'),
 column('adm-b',W6,[tb('adm-text','tis-admit','<p class="tis-k">Admissions</p><h2>Your child’s journey to excellence starts here</h2>'
   '<p>Discover an inspiring learning environment where knowledge, character and leadership come together to prepare students for a successful future.</p>'
   '<p>Complete the online enquiry form and we will send you information about your child’s study options. You can expect to hear from us within a day; detailed questions may take a little longer.</p>'
   f'<p class="tis-btns">{lnk(URL["enquiry"],"Make an Enquiry")} {lnk(URL["admissions"],"Explore Admissions")}</p>'
   f'<ul class="tis-contact"><li>Thamer International Schools, Jeddah, Saudi Arabia</li><li>{ext(URL["whatsapp"],"WhatsApp +966 12 697 7033")}</li><li>{lnk(URL["contact"],"Send us a message")}</li></ul>',keep_id=1647309824963),
  raw('page-script','<script>'+SCRIPT+'</script>')],'col-md-6'),
],'tis-r-admit',pad=R('120px 0px 120px 0px','110px 0px 110px 0px','90px 0px 90px 0px','72px 0px 72px 0px','64px 0px 64px 0px'),label='Admissions (photo + tilted photo + enquiry card)',center=True))
# 11 ACCREDITATION LOGOS: a moving strip as the last section (no title shown; a hidden label for screen readers)
S.append(section('accred','12',[column('acc-c',W12,[tb('acc-marq','tis-marq','<p class="tis-sr">Accredited and recognised by</p><ul>'+''.join(f'<li><a href="{URL["accred"]}"><img src="/images/about/accreditation.jpg" alt="{n}" loading="eager" decoding="async"></a></li>' for n in LOGOS)+'</ul>')],'col-md-12')],
 'tis-r-accred',bg='#f4f6f9',pad=R('56px 0px 56px 0px','52px 0px 52px 0px','44px 0px 44px 0px','36px 0px 36px 0px','32px 0px 32px 0px'),label='Accreditation logos (moving)'))
CSS=open('/tmp/claude-0/s/203032586177/scratchpad/work/v4.css').read()
res=copy.deepcopy(d); res['template']=json.dumps(S,ensure_ascii=False,separators=(',',':')); res['css']=CSS
json.dump(res,open('/tmp/claude-0/s/203032586177/scratchpad/out/v4/tis-homepage-redesign.json','w'),ensure_ascii=False,separators=(',',':'))
print('sections',len(S))
