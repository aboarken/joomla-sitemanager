import json,glob,copy,uuid
SRC=glob.glob('/root/.claude/uploads/*/fd03eea4*.json')[0]
d=json.load(open(SRC)); T=json.loads(d['template'])
NS=uuid.UUID('6f1d2c1e-0000-4000-8000-0000000000a2')
def uid(k): return str(uuid.uuid5(NS,k))
def find(i):
    for s in T:
        for c in s['columns']:
            for a in c['addons']:
                if str(a['id'])==str(i): return a
def R(xl,lg=None,md=None,sm=None,xs=None):
    lg=xl if lg is None else lg; md=lg if md is None else md; sm=md if sm is None else sm; xs=sm if xs is None else xs
    return {'xl':xl,'lg':lg,'md':md,'sm':sm,'xs':xs}
E5=R('')
TB=find(1647309824963); SEC=T[3]; COL=T[3]['columns'][0]
def clean(a):
    s=a['settings']
    s['global_margin']=copy.deepcopy(E5); s['global_padding']=copy.deepcopy(E5); s['global_custom_css']=''
    s['global_custom_position']=0; s['global_seclect_position']='relative'; s['use_global_width']=0
    for k in ('global_width',): 
        if k in s: s[k]=copy.deepcopy(E5)
    for k in ('global_addon_position_left','global_addon_position_top'):
        if k in s: s[k]={**E5,'unit':'px'}
    s['global_text_color']=''; s['global_background_type']='none'; s.pop('global_background_color',None)
    s['global_use_animation']=0; s['while_scroll_view'][0]['enable_while_scroll_view']=0
    s['instFormId']=a['id']; return a
def tb(key,cls,html,keep_id=None):
    a=copy.deepcopy(TB); a['id']=keep_id if keep_id is not None else uid(key); clean(a); s=a['settings']
    s['text']=html; s['class']=cls; s['alignment']=''
    s['text_fontsize']=copy.deepcopy(E5); s['text_lineheight']=copy.deepcopy(E5)
    for k in ('xl','lg','md','sm','xs'):
        s['text_typography']['size'][k]={'value':'','unit':'px'}; s['text_typography']['line_height'][k]={'value':'','unit':'px'}
    return a
def raw(key,html):
    a=tb(key,'',''); s=a['settings']; a['name']='raw_html'
    for k in ('text','text_fontsize','text_lineheight','text_typography','dropcap','text_fontweight','alignment','title','heading_selector','title_typography','title_fontsize','title_lineheight','title_letterspace'): s.pop(k,None)
    s['html']=html; return a
def column(key,width,addons,cls):
    c=copy.deepcopy(COL); c['id']=uid(key); c['class_name']=cls; c['width']=dict(width); c['addons']=addons
    s=c['settings']; s['width']=dict(width); s['sm_col']=''; s['xs_col']=''; s['instFormId']=c['id']; s['padding']=copy.deepcopy(E5); s['margin']=copy.deepcopy(E5)
    return c
def section(key,layout,cols,cls,bg=None,pad=None,label='',center=False):
    s=copy.deepcopy(SEC); s['id']=uid(key); s['layout']=layout; s['parent']=False; s['columns']=cols
    st=s['settings']; st['admin_label']=label; st['class']=cls; st['id']=''; st['instFormId']=s['id']
    st['padding']=pad or R('100px 0px 100px 0px','88px 0px 88px 0px','72px 0px 72px 0px','56px 0px 56px 0px','48px 0px 48px 0px')
    st['margin']=copy.deepcopy(E5); st['columns_align_center']=1 if center else 0; st['fit_columns']=R(False)
    if bg: st['background_type']='color'; st['background_color']=bg
    else: st['background_type']='none'; st.pop('background_color',None)
    return s
W12=R('100%'); W6=R('50%','50%','100%','100%','100%')
SITE='https://www.tis.edu.sa'; U=lambda p:SITE+p
def ext(url,label): return f'<a href="{url}" target="_blank" rel="noopener">{label}<span class="tis-sr"> (opens in a new tab)</span></a>'
def lnk(url,label): return f'<a href="{url}">{label}</a>'
IMG=lambda n:'/images/home/'+n
def im(n,alt): return f'<img src="{IMG(n)}" alt="{alt}" loading="lazy" decoding="async">'
URL=dict(about=U('/about/information/who-we-are'),values=U('/about/information/core-values'),principal=U('/about/information/message-from-principal'),
 accred=U('/about/information/accreditations'),admissions=U('/admissions/information/admission-policy'),enquiry=U('/admissions/registration/make-an-enquiry'),
 contact=U('/connect/contact/send-a-message'),fees=U('/admissions/registration/tuition-fees'),transport=U('/admissions/transportation/safety-and-route-covered'),
 calendar=U('/academics/downloads/calendars'),handbooks=U('/academics/student/handbooks'),counselling=U('/about/services/counseling'),
 primary=U('/academics/curriculum/primary-kg1-5'),lower=U('/academics/curriculum/lower-secondary-6-8'),upper=U('/academics/curriculum/upper-secondary-stage-9-12'),
 checkpoint=U('/academics/exams/british-program/cambridge-checkpoint'),igcse=U('/academics/exams/british-program/igcses-a-levels'),american=U('/academics/exams/american-program'),
 map=U('/academics/exams/map'),delf=U('/academics/exams/delf'),activities=U('/academics/student/curricular-activities'),council=U('/academics/student/student-council'),
 gym=U('/about/facilities/gymnasiums'),science=U('/about/facilities/science-labs'),computer=U('/about/facilities/computer-labs'),
 videos=U('/multimedia/social-media/videos'),news=U('/multimedia/publications/news'),events=U('/multimedia/publications/events'),achievements=U('/multimedia/publications/achievements'),
 request=U('/eservices/support/submit-a-request'),portal='https://portal.tis.edu.sa/',agendas='https://portal.tis.edu.sa/course/view.php?id=676',
 m365='https://login.microsoftonline.com/?whr=tis.edu.sa&amp;sso_reload=true',outlook='https://outlook.office.com/owa/?realm=tis.edu.sa',teams='https://teams.microsoft.com/',
 onedrive='https://thamerinternationalschool-my.sharepoint.com',qubits='https://qubitslearn.me/',mcgraw='https://clever.com/in/thamer-schools',
 mymaths='https://www.mymaths.co.uk/',myimaths='https://www.myimaths.com/',kerboodle='https://www.kerboodle.com/users/login',mapprac='https://practice.mapnwea.org/',
 admin='https://admin.tis.edu.sa/',bookings='https://bookings.tis.edu.sa/',surveys='https://surveys.tis.edu.sa/',emails='https://emails.tis.edu.sa/',whatsapp='https://wa.me/+966126977033')
VIDEO='https://admin.tis.edu.sa/files/other/2024-2025/showreel-web-light.mp4'
S=[]
# 1 HERO
S.append(section('hero','12',[column('hero-c',W12,[
 raw('hero-video',f'<video class="tis-reel" muted loop playsinline preload="none" poster="{IMG("slide-22.jpg")}" aria-hidden="true"><source src="{VIDEO}" type="video/mp4"></video>'),
 tb('hero-text','tis-hero','<p class="tis-k">Welcome to T.I.S.</p><h1>Inspiring Excellence.<br><span>Shaping Tomorrow.</span></h1><p class="tis-pill">Thamer International Schools · Jeddah</p>'
    '<p>Empowering students with knowledge, character, creativity and the confidence to shape a better future.</p>'
    f'<p class="tis-btns">{lnk(URL["about"],"Explore Our School")} {lnk(URL["enquiry"],"Admissions Enquiry")}</p>'),
 tb('hero-quick','tis-quick','<ul>'+''.join(f'<li>{x}</li>' for x in [ext(URL['portal'],'Schools’ Portal'),ext(URL['m365'],'Microsoft 365'),lnk(URL['calendar'],'Academic Calendar'),
    lnk(URL['enquiry'],'Admissions Enquiry'),lnk(URL['fees'],'Tuition Fees'),lnk(URL['contact'],'Contact Us')])+'</ul>'),
],'col-md-12')],'tis-r-hero',bg='#17426f',pad=R('0px 0px 0px 0px'),label='Hero + Quick Access strip'))
# 2 WELCOME
S.append(section('welcome','6,6',[
 column('wel-a',W6,[tb('wel-intro','tis-intro','<p class="tis-k">Who We Are</p><h2>A Community of Leaders and Learners</h2>'
   '<p>Welcome to Thamer International Schools (T.I.S.), a private, independent day school in Jeddah. As an international, selective and non-discriminative school, T.I.S. serves both the local and the expatriate communities.</p>'
   '<p>Academic excellence, character development, leadership and innovation come together here, in an international learning environment that prepares students for the future.</p>'
   '<p>T.I.S. is co-educational from Pre-K to Grade 4 and segregated from Grade 5 until the year of graduation.</p>'
   '<p class="tis-chip"><strong>Pre-K–12</strong> Leaders Community · Global Learners · Unique Experience</p>'
   f'<p class="tis-btns">{lnk(URL["about"],"Learn More About T.I.S.")} {lnk(URL["values"],"Our Core Values")}</p>')],'col-md-6'),
 column('wel-b',W6,[
   tb('wel-ph1','tis-ph','<p>'+im('slide-23.jpg','Students reading together in the school library')+im('slide-21.jpg','Kindergarten pupils joining in an interactive lesson')+im('slide-26.jpg','Young pupils smiling in a decorated school corridor')+'</p>'),
   tb('wel-ph2','tis-ph','<p>'+im('slide-22.jpg','Students talking together on a bench in the school garden')+im('slide-25.jpg','Primary pupils following a lesson on an interactive screen')+im('slide-27.jpg','Upper secondary students in lab coats in a science laboratory')+'</p>'),
 ],'col-md-6'),
],'tis-r-welcome',label='Who We Are',center=True))
# 3 JOURNEY
stages=[('Kindergarten','Early years','slide-21.jpg','Kindergarten pupils joining in an interactive lesson with their teacher',URL['primary'],'The first steps of the T.I.S. journey: a caring, playful start where our youngest learners build curiosity and confidence.'),
 ('Primary','Up to Grade 5','slide-25.jpg','Primary pupils in a classroom following a lesson on an interactive screen',URL['primary'],'The primary curriculum develops each learner’s skills in the core subjects.'),
 ('Lower Secondary','Grades 6–8','slide-23.jpg','Students reading and studying together in the school library',URL['lower'],'Prepares students for the senior school, combining both American and British standards.'),
 ('Upper Secondary','Grades 9–12','slide-27.jpg','Upper secondary students in lab coats in a science laboratory',URL['upper'],'Two programmes, British and American; each learner chooses to be placed in one of them.')]
S.append(section('journey','12',[column('jour-c',W12,[tb('jour-head','tis-head','<p class="tis-k">Our Educational Journey</p><h2>From first steps to graduation</h2><p>T.I.S. initiates learners on an exciting journey to acquire academic knowledge through a well-studied curriculum, one connected stage at a time.</p>')]+
 [tb(f'jour-{i}','tis-stage',f'<p>{im(n,alt)}</p><p class="tis-tag">{tag}</p><h3>{t}</h3><p>{tx}</p><p class="tis-go">{lnk(u,"Explore "+t)}</p>') for i,(t,tag,n,alt,u,tx) in enumerate(stages)],'col-md-12')],
 'tis-r-journey',bg='#f4f6f9',label='Our Educational Journey'))
# 4 PROGRAMMES
progs=[('British Programme','Cambridge Checkpoint, followed by IGCSE and A Levels.',[lnk(URL['checkpoint'],'Cambridge Checkpoint'),lnk(URL['igcse'],'IGCSEs and A Levels')]),
 ('American Programme','One of the two programmes students choose between in the upper secondary stage.',[lnk(URL['american'],'American Programme')]),
 ('MAP Assessments','NWEA MAP assessments that follow each student’s progress over time.',[lnk(URL['map'],'About MAP'),ext(URL['mapprac'],'MAP practice tests')]),
 ('DELF','The internationally recognised French-language diploma.',[lnk(URL['delf'],'About DELF')])]
S.append(section('programmes','12',[column('prog-c',W12,[tb('prog-head','tis-head','<p class="tis-k">Academic Programmes</p><h2>International pathways, recognised qualifications</h2><p>Students follow internationally recognised programmes and assessments, with a choice between the British and American routes in the upper years.</p>')]+
 [tb(f'prog-{i}','tis-prog',f'<h3>{t}</h3><p>{tx}</p><ul>'+''.join(f'<li>{x}</li>' for x in ls)+'</ul>') for i,(t,tx,ls) in enumerate(progs)],'col-md-12')],'tis-r-prog',label='Academic Programmes'))
# 5 WHY (navy)
S.append(section('why','12',[column('why-c',W12,[
 tb('why-head','tis-cta',f'<p class="tis-k">Why Choose T.I.S.?</p><h2>Students are our highest priority</h2><p>T.I.S. is highly committed to providing students with the best level of education: an international environment, dedicated educators, modern facilities and a culture of leadership and student empowerment.</p><p class="tis-btns">{lnk(URL["principal"],"Message from the Principal")} {lnk(URL["values"],"Our Core Values")}</p>'),
 tb('why-figs','tis-figs','<ul><li><strong>25+</strong> Years of experience<span>A caring environment that nurtures academic, creative and personal skills.</span></li>'
   '<li><strong>15,000+</strong> Students and alumni<span>Students come first, with excellence in teaching and well-provisioned services.</span></li>'
   '<li><strong>50+</strong> Clubs and activities<span>Leadership, teamwork and personal growth beyond the classroom.</span></li>'
   '<li><strong>450+</strong> Employees and teachers<span>Well-qualified, professionally trained teachers.</span></li></ul>'),
],'col-md-12')],'tis-r-why tis-dark',bg='#17426f',label='Why Choose T.I.S. (figures)'))
# 6 ACCREDITATIONS
logos=[('icon-3.png','Cambridge International Examinations, Cambridge International School logo','Cambridge International','Examinations centre'),
 ('icon-1.png','Cognia accredited logo','Cognia','Accredited'),('icon-5.png','Edexcel Approved Centre from Pearson logo','Pearson Edexcel','Approved centre'),
 ('icon-7.gif','Oxford International AQA Examinations Approved Centre logo','Oxford International AQA','Examinations')]
S.append(section('accred','12',[column('acc-c',W12,[tb('acc-head','tis-head','<p class="tis-k">Accreditations and Recognition</p><h2>Recognised by leading international bodies</h2><p>T.I.S. perseveres to acquire the accreditations needed to reach the pinnacle of academic excellence.</p>'),
 tb('acc-logos','tis-logos','<ul>'+''.join(f'<li><a href="{URL["accred"]}"><img src="{IMG(f)}" alt="{alt}" loading="lazy"><span><strong>{n}</strong> {dsc}</span></a></li>' for f,alt,n,dsc in logos)+'</ul>')],'col-md-12')],
 'tis-r-accred',bg='#f4f6f9',pad=R('88px 0px 88px 0px','80px 0px 80px 0px','64px 0px 64px 0px','52px 0px 52px 0px','44px 0px 44px 0px'),label='Accreditations'))
# 7 STUDENT LIFE (expanding panels)
panels=[('slide-22.jpg','Students talking together on a bench in the school garden','Clubs and Activities','Clubs, societies and extracurricular activities.',URL['activities']),
 ('slide-24.jpg','A student training with boxing gloves in the gymnasium','Sports and PE','Physical education in our gymnasiums and courts.',URL['gym']),
 ('slide-27.jpg','Students in lab coats in a science laboratory','Science','Hands-on learning in our science labs.',URL['science']),
 ('home-3.jpg','Students working together on a hands-on technology project','Technology','Computer labs and hands-on projects.',URL['computer']),
 ('home-1.jpg','A student in traditional costume at a cultural celebration','Celebrations','Cultural days, ceremonies and school occasions.',URL['events'])]
S.append(section('life','12',[column('life-c',W12,[tb('life-head','tis-head',f'<p class="tis-k">Student Life</p><h2>Beyond the classroom</h2><p>From the {lnk(URL["council"],"Student Council")} to sport, science, technology and the arts, life at T.I.S. gives every learner room to lead, create and belong. {lnk(URL["videos"],"Watch our videos")}.</p>')]+
 [tb(f'life-{i}','tis-panel',f'<p>{im(n,alt)}</p><h3>{t}</h3><p>{tx}</p><p>{lnk(u,"Explore")}</p>') for i,(n,alt,t,tx,u) in enumerate(panels)],'col-md-12')],'tis-r-life',label='Student Life (expanding panels)'))
# 8 NEWS
art=copy.deepcopy(find('6a4b9990-40fa-44a5-9ef2-3879f66f1238')); s=art['settings']
s.update(article_heading_selector='h3',show_intro=1,intro_limit=120,intro_color='#4b5f77',article_title_text_color='#17426f',article_title_text_color_hover='#2b6843',
 date_color='#4b5f77',readmore_text='Read more',readmore_color='#2b6843',readmore_color_hover='#235638',readmore_status='normal',border=0,border_width=0,border_color='',
 radius=14,border_radius=14,content_radius=14,image_radius=0,show_boxshadow=0,background_color='#ffffff',link_articles=0,class_='')
s.pop('class_'); s['class']='tis-news'; s['global_text_color']=''; s['article_title_margin_top']=R('0')
S.append(section('news','12',[column('news-c',W12,[
 tb('news-head','tis-head','<p class="tis-k">Latest News</p><h2>News and achievements</h2><p>T.I.S. continues to demonstrate its commitment to academic excellence through recent achievements and ongoing efforts to secure prestigious educational accreditations.</p>',keep_id='0eef2afd-6365-40a9-bbd7-87af1c255a7b'),
 art,
 tb('news-more','tis-more',f'<p class="tis-btns">{lnk(URL["news"],"View All News")} {lnk(URL["events"],"Events")} {lnk(URL["achievements"],"Achievements")}</p>'),
],'col-md-12')],'tis-r-news',bg='#f4f6f9',label='News and Achievements (Articles addon)'))
# 9 HUB (navy role cards)
def card(t,sub,items): return f'<h3>{t}</h3><p>{sub}</p><ul>'+''.join(f'<li>{x}</li>' for x in items)+'</ul>'
S.append(section('hub','12',[column('hub-c',W12,[
 tb('hub-head','tis-head','<p class="tis-k">Quick Access Hub</p><h2>Pick who you are</h2><p>Parents, students and staff: reach the T.I.S. services and learning platforms you use most, in one or two taps.</p>'),
 tb('hub-parents','tis-card',card('Parents','Family services and information',[ext(URL['portal'],'Schools’ Portal'),lnk(URL['calendar'],'Academic Calendar'),ext(URL['agendas'],'Agendas and Notifications'),
   lnk(URL['handbooks'],'School Handbooks'),lnk(URL['enquiry'],'Admissions Enquiry'),lnk(URL['fees'],'Tuition Fees'),lnk(URL['transport'],'Transportation'),lnk(URL['counselling'],'Student Support'),lnk(URL['contact'],'Contact the School')])),
 tb('hub-students','tis-card',card('Students','Learning tools and platforms',[ext(URL['m365'],'Microsoft 365'),ext(URL['outlook'],'Outlook'),ext(URL['teams'],'Microsoft Teams'),ext(URL['onedrive'],'OneDrive'),
   ext(URL['portal'],'Schools’ Portal'),ext(URL['qubits'],'Qubits'),ext(URL['mcgraw'],'McGraw Hill'),ext(URL['mymaths'],'Oxford MyMaths (Grades 1–5)'),ext(URL['myimaths'],'Oxford MyiMaths (Grades 6–12)'),ext(URL['kerboodle'],'Oxford Kerboodle'),ext(URL['mapprac'],'NWEA MAP')])),
 tb('hub-staff','tis-card',card('Staff','Workspace and support',[ext(URL['admin'],'Staff Portal'),ext(URL['m365'],'Microsoft 365'),ext(URL['outlook'],'Outlook'),ext(URL['teams'],'Microsoft Teams'),
   ext(URL['emails'],'Emails Portal'),ext(URL['bookings'],'Bookings'),ext(URL['surveys'],'Surveys'),lnk(URL['request'],'IT Service Desk')])),
],'col-md-12')],'tis-r-hub tis-dark',bg='#17426f',label='Quick Access Hub (role cards)'))
# 10 ADMISSIONS + CONTACT
modal=copy.deepcopy(find(1647309824951)); clean(modal); ms=modal['settings']
ms.update(modal_content_text='',class_='x'); ms.pop('class_'); ms['class']='tis-film'
ms['global_background_type']='image'; ms['global_background_image']={'src':'images/home/home-4.jpg','alt':'The Thamer International Schools building in Jeddah','height':659,'width':1668}
ms['global_background_size']='cover'; ms['global_background_position']='0% 50%'; ms['selector_icon_background']='#2b6843'; ms['selector_icon_color']='#ffffff'
ms['button_text']='Play the T.I.S. video'; ms['global_padding']=R('0px 0px 0px 0px')
SCRIPT=open('/tmp/claude-0/s/203032586177/scratchpad/work/v2_script.js').read()
S.append(section('admit','6,6',[
 column('adm-a',W6,[modal,tb('adm-cap','tis-cap','<p>A look inside Thamer International Schools</p>')],'col-md-6'),
 column('adm-b',W6,[tb('adm-text','tis-intro tis-admit','<p class="tis-k">Admissions</p><h2>Your Child’s Journey to Excellence Starts Here.</h2>'
   '<p>Discover an inspiring learning environment where knowledge, character and leadership come together to prepare students for a successful future.</p>'
   '<p>Complete the online enquiry form and we will send you information about your child’s study options. You can expect to hear from us within a day; detailed questions may take a little longer.</p>'
   f'<p class="tis-btns">{lnk(URL["enquiry"],"Make an Enquiry")} {lnk(URL["admissions"],"Explore Admissions")}</p>'
   f'<ul class="tis-contact"><li>Thamer International Schools, Jeddah, Saudi Arabia</li><li>{ext(URL["whatsapp"],"WhatsApp +966 12 697 7033")}</li><li>{lnk(URL["contact"],"Send us a message")}</li></ul>',keep_id=1647309824963),
  raw('page-script','<script>'+SCRIPT+'</script>')],'col-md-6'),
],'tis-r-admit',label='Admissions + Contact',center=True))
CSS=open('/tmp/claude-0/s/203032586177/scratchpad/work/v2.css').read()
res=copy.deepcopy(d); res['template']=json.dumps(S,ensure_ascii=False,separators=(',',':')); res['css']=CSS
json.dump(res,open('/tmp/claude-0/s/203032586177/scratchpad/out/tis-homepage-redesign.json','w'),ensure_ascii=False,separators=(',',':'))
print('sections',len(S))
