"""Admissions pages: one combined Registration page and one combined Transportation page, three designs each
(A Guide, B Explorer, C Board), built only from the existing Admissions sub-pages, forms and FAQ.
usage: v15_build.py <topic: registration|transportation> <design: a|b|c>"""
import sys, os, json, re
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
_ARGS = sys.argv[1:3]
_src = open(W + 'v13_build.py').read().split('\n# page 175: every section gets a readable ID')[0]
_g = {'__name__': 'v15', 'sys': sys, 'os': os}; sys.argv = ['v13_build.py', 'a']; exec(compile(_src, 'v13', 'exec'), _g); globals().update({k: v for k, v in _g.items() if not k.startswith('__')})
S.clear()
TOPIC, DESIGN = _ARGS
A_ = lambda n: f'images/about/about-{n}.jpg'; HM = lambda n: f'images/home/{n}'; OLD = lambda n: f'images/old/Admission/{n}'
def tick(items): return '<ul class="ts-ticks">' + ''.join(f'<li>{i}</li>' for i in items) + '</ul>'
def chips(items): return '<ul class="ts-chips">' + ''.join(f'<li>{c}</li>' for c in items) + '</ul>'
def tip(t): return f'<p class="ts-tip"><span>Good to know</span>{t}</p>'
NEWTAB = DESIGN not in 'abc'      # from sample D on, every form opens on its own page in a new tab
FORM_PATHS = {'/admissions/registration/register-now', '/admissions/registration/make-an-enquiry', '/admissions/registration/tuition-fees',
              '/admissions/registration/entrance-exam', '/admissions/registration/back-to-school'}
def nt(u): return NEWTAB and u in FORM_PATHS
def lnk(u, t, cls=''):
    ext = u.startswith('http') or nt(u)
    return f'<a href="{u}"' + (f' class="{cls}"' if cls else '') + (' target="_blank" rel="noopener"' if ext else '') + f'>{t}</a>'
def docbtns(items):  # [(label, url, primary)]
    return '<p class="ts-docs">' + ''.join(lnk(u, f'<i class="fas fa-file-arrow-down" aria-hidden="true"></i>{t}', 'ts-doc' + (' ts-doc-p' if pr else '')) for t, u, pr in items) + '</p>'
def contact_list(items):  # [(icon, title, value, url)]
    return '<ul class="ts-contact">' + ''.join(
        f'<li><a href="{u}"' + (' target="_blank" rel="noopener"' if u.startswith('http') or nt(u) else '') + f'><span class="ts-fi"><i class="{ic}" aria-hidden="true"></i></span><strong>{t}</strong><em>{v}</em></a></li>'
        for ic, t, v, u in items) + '</ul>'

# ------------------------------------------------------------------ forms: the existing RSForm! Pro forms, shown in place (Raw HTML addon)
FORM_JS = ('<script>(function(){document.querySelectorAll("iframe.ts-form-if:not([data-fit])").forEach(function(f){f.setAttribute("data-fit","1");'
           'function fit(){try{var d=f.contentDocument;if(!d||!d.body)return;var s=d.createElement("style");'
           's.textContent="#sp-cookie-consent,.sp-cookie-consent,.eb-inst,#sp-header,#sp-footer,#sp-bottom,.sp-scroll-up{display:none!important}html,body{background:transparent!important}body{padding:2px!important}";'
           'd.head.appendChild(s);var last=0;var h=function(){var m=0;for(var i=0;i<d.body.children.length;i++){var c=d.body.children[i];if(c.offsetHeight){m=Math.max(m,c.getBoundingClientRect().bottom+(d.documentElement.scrollTop||0))}}m=Math.ceil(m)+16;if(Math.abs(m-last)>2){last=m;f.style.height=m+"px"}};h();if(window.ResizeObserver){new ResizeObserver(h).observe(d.body)}setTimeout(h,600);setTimeout(h,2000)}catch(e){}}'
           'f.addEventListener("load",fit);if(f.contentDocument&&f.contentDocument.readyState==="complete")fit()})})();</script>')
FORMS = {'register': (1, 'Register Now', 'Online application form'), 'enquiry': (3, 'Make an Enquiry', 'Questions about admission'), 'fees': (30, 'Tuition Fees', 'Request the tuition fees')}
def form_html(k):
    fid, t, _ = FORMS[k]
    return (f'<div class="ts-formframe"><iframe class="ts-form-if" src="/index.php?option=com_rsform&amp;view=rsform&amp;formId={fid}&amp;tmpl=component" '
            f'title="{t} form" loading="lazy"></iframe><p class="ts-form-alt">Having trouble with the form? {lnk(PG[k], "Open it on its own page")}.</p></div>' + FORM_JS)
def form_addon(key, k, cls='ts-form-w'):
    return raw(key, form_html(k), cls)

PG = dict(register='/admissions/registration/register-now', enquiry='/admissions/registration/make-an-enquiry', fees='/admissions/registration/tuition-fees',
          exam='/admissions/registration/entrance-exam', bts='/admissions/registration/back-to-school', faq='/admissions/faq')
SP = 'https://thamerinternationalschool.sharepoint.com/'
DOC_EN = SP + 'sites/FL/Shared%20Documents/Forms/AllItems.aspx?id=%2Fsites%2FFL%2FShared%20Documents%2Fwww%2Etis%2Eedu%2Esa%2FPublic%2FAdmission%2FAdmission%20Requirements%20%2D%20English%2Epdf&amp;parent=%2Fsites%2FFL%2FShared%20Documents%2Fwww%2Etis%2Eedu%2Esa%2FPublic%2FAdmission&amp;p=true&amp;ga=1'
DOC_AR = SP + 'sites/FL/Shared%20Documents/Forms/AllItems.aspx?id=%2Fsites%2FFL%2FShared%20Documents%2Fwww%2Etis%2Eedu%2Esa%2FPublic%2FAdmission%2FAdmission%20Requirements%20%2D%20Arabic%2Epdf&amp;parent=%2Fsites%2FFL%2FShared%20Documents%2Fwww%2Etis%2Eedu%2Esa%2FPublic%2FAdmission&amp;p=true&amp;ga=1'
SYL = [('Primary School Syllabus', 'images/academics/icon-1.svg', 'For the Primary School Entrance Exam, students should focus on mastering foundational concepts. Emphasis will be on basic skills in subjects such as Mathematics, English, Arabic and General Knowledge. The exam aims to assess a broad understanding of fundamental principles and everyday knowledge.', SP + ':f:/s/FL/EsaOgTw0hhhDl1xs0A6fjssBeR_UPBT0doraH9HqrEU_jQ?e=1nWAKa'),
       ('Middle School Syllabus', 'images/academics/icon-2.svg', 'The Middle School Entrance Exam requires a deeper understanding of various subjects. Students should prepare for more complex concepts in Mathematics, English and Arabic. The exam aims to evaluate students’ academic readiness for the challenges of the middle school curriculum.', SP + ':f:/s/FL/Ei5MI3GpwfRLt2loEJn1I2IBa65vMIy7Sw8SUkzyuJIIMA?e=Qj4R3l'),
       ('Senior School Syllabus', 'images/academics/icon-3.svg', 'The Senior School Entrance Exam is designed to evaluate students’ knowledge and preparedness for advanced studies. Expectations include a solid grasp of advanced concepts. The exam may cover a range of topics, ensuring students are well equipped for the rigours of senior school academics.', SP + ':f:/s/FL/EhHkqmx0Wl9JiHe4lDp3efkBeocIJg7UI4MEus_7_hkYqQ?e=4CUgmT')]
AGES = [('Pre-K', 3), ('KG1', 4), ('KG2', 5), ('Grade 1', 6), ('Grade 2', 7), ('Grade 3', 8), ('Grade 4', 9), ('Grade 5', 10), ('Grade 6', 11), ('Grade 7', 12), ('Grade 8', 13), ('Grade 9', 14), ('Grade 10', 15), ('Grade 11', 16), ('Grade 12', 17)]
def age_table():
    rows = ''.join(f'<tr><th scope="row">{g}</th><td>{a} years</td></tr>' for g, a in AGES)
    return ('<p>Student age eligibility follows the rules and regulations set by the Saudi Ministry of Education.</p>'
            f'<div class="ts-age-w"><table class="ts-age"><caption>Age by grade</caption><thead><tr><th scope="col">Grade</th><th scope="col">Age</th></tr></thead><tbody>{rows}</tbody></table></div>')
def age_grid():
    return ('<p>Student age eligibility follows the rules and regulations set by the Saudi Ministry of Education.</p><ul class="ts-agegrid">' +
            ''.join(f'<li><strong>{g}</strong><span>{a} years</span></li>' for g, a in AGES) + '</ul>')

# ------------------------------------------------------------------ the FAQ: the questions parents ask most when applying (text as on the FAQ page)
FAQ_ALL = json.load(open(W + '../adm/faq/all.json'))
def _clean(h):
    h = re.sub(r'\s(style|class|dir|lang)="[^"]*"', '', h); h = re.sub(r'</?span>', '', h); h = re.sub(r'<p>\s*(A:\s*)?', '<p>', h, count=1)
    return re.sub(r'\s+', ' ', h).strip()
FAQ = [(FAQ_ALL[i]['title'], _clean(FAQ_ALL[i]['answer_html'])) for i in (0, 5, 2, 4, 3, 1, 10, 21)]

# ------------------------------------------------------------------ content (from the Admissions sub-pages only)
T = {}
T['registration'] = dict(
    title='Registration', tag='Your journey to T.I.S. starts here',
    intro='Admission policy, entrance exams, fees and the application forms, together with the answers to the questions parents ask most.',
    banner=(HM('admissions-info-campus.jpg'), 'The Thamer International Schools building with its school sign', 1668, 659),
    figs=[(8, ':00', 'Admission Office opens, Sunday to Thursday'), (3, '', 'Entrance exam syllabi to download'), (4, '', 'Tuition instalments a year'), (2, '\u00a0weeks', 'Notice for a withdrawal')],
    items=[
     dict(k='admission-office', t='Admission Office', ic='fas fa-door-open', pic=(HM('slide-27.jpg'), 'Staff and students in white coats standing together behind a table', 1920, 900),
          lead='Our Admission Office is open Sunday to Thursday, from 8:00 a.m. to 3:00 p.m. throughout the school year. We warmly invite parents to visit the Admission Office to meet our registrar or schedule a school tour.',
          facts=['Telephone: +966-12-6392400 | +966-12-6986400', 'Fax: +966-12-2579250', 'Email: <a href="mailto:registrar@tis.edu.sa">registrar@tis.edu.sa</a>', 'Ext: 313'],
          tip='<span dir="rtl" lang="ar">فضلاً <a href="images/old/Admission/AdmissionPolicy_Arabic.pdf">إضغط هنا</a> لقراءة سياسة القبول باللغة العربية</span>',
          more=f'<p><img src="{OLD("admission-policy.jpg")}" alt="T.I.S. Admission Policy" width="328" height="150" class="ts-old-img"></p>'),
     dict(k='admission-process', t='Admission Process', ic='fas fa-list-check', pic=(HM('slide-21.jpg'), 'Young pupils at their tables while their teacher uses the classroom screen', 1920, 900),
          lead='At Thamer International Schools, we strive to provide a supportive and enriching learning environment tailored to each student’s needs. Our admissions process ensures the best possible academic and social fit for every applicant.',
          facts=['A fully completed application', 'Entrance assessment and interview', 'Placement in the best interest of the student'],
          tip='Priority is given to returning students and their siblings. Applications received after the general registration period are processed on a first-come, first-served basis.',
          steps=[('Complete Application', 'All applicants must submit a fully completed application, providing accurate information on academic history, social and behavioural development, and any medical or psychological considerations. Relevant supporting documents, such as assessment reports, should accompany the application.'),
                 ('Selective Admission', 'Admission to T.I.S. is competitive and selective. Students are considered only after submitting all required documents and successfully completing the entrance assessment and interview. Final admission and grade placement decisions are made in the best interest of the student. The school reserves the right to decline testing or placement if necessary.'),
                 ('Evaluation and Placement', 'After the entrance assessment, the Admission Committee reviews academic records, including transcripts and report cards, to determine eligibility and appropriate grade placement. Students must meet grade-level standards to be considered for enrolment.'),
                 ('Special Educational Needs', 'Parents are asked to inform the registrar of any special educational needs at the time of application. If further support is required, the school may request independent professional assessments before final admission or placement decisions.'),
                 ('Admission Priority', 'Priority is given to returning students and their siblings. Applications received after the general registration period are processed on a first-come, first-served basis. Once classes are full, applicants may be placed on a waiting list; placement on the list does not guarantee admission.')]),
     dict(k='required-documents', t='Records and Required Documents', ic='fas fa-folder-open', pic=(HM('slide-22.jpg'), 'Girls in school uniform talking on benches in a shaded courtyard', 1920, 900),
          lead='To ensure a smooth and accurate placement, applicants must submit official records from their previous schools prior to acceptance. This includes report cards, transcripts and standardised test results.',
          facts=['Thamer International Schools may also contact previous schools as part of the admission review process', 'We recommend that families begin the admission process in February each year', 'Entrance assessments are conducted regularly throughout the admission period'],
          tip='All application forms must be fully completed and submitted along with the necessary supporting documents. No admission steps will be initiated until all documentation has been received.',
          docs=[('English Version (All Grades)', DOC_EN, True), ('Arabic Version (All Grades)', DOC_AR, False)]),
     dict(k='entrance-exam', t='Digitized Entrance Exam', ic='fas fa-laptop-file', pic=(HM('slide-2.jpg'), 'Smiling boys in green T-shirts holding a Saudi flag', 2080, 1150),
          lead='Explore Thamer International Schools’ comprehensive resources, carefully crafted to equip students for success in the entrance exams.',
          facts=['Primary School: Mathematics, English, Arabic and General Knowledge', 'Middle School: more complex concepts in Mathematics, English and Arabic', 'Senior School: readiness for advanced studies'],
          tip='Enrol now and actively explore the diverse study options at Thamer International Schools.'),
     dict(k='fees-and-payment', t='Tuition Fees and Payment', ic='fas fa-file-invoice-dollar', pic=(HM('slide-8.jpg'), 'Senior girls sitting together on the grass of the school field', 1920, 900),
          lead='Tuition fees for each academic year are payable in instalments. Students are not permitted to attend classes at the start of any term unless arrangements for full payment have been completed within the deadlines announced by the school.',
          facts=['First Instalment: placement fees for both new and returning students. These fees are deducted from the annual tuition and are not eligible for any school discounts.', 'Second Instalment: full First Term tuition fees, payable by the deadline announced by the school.',
                 'Third Instalment: full Second Term tuition fees, payable by the deadline announced by the school.', 'Fourth Instalment: the remainder of the Second Term tuition fees, payable by the deadline announced by the school.'],
          tip='Only students with a zero outstanding balance are eligible for any school discounts, and only they may re-enrol for the following academic year.',
          notes=['All fees listed above are non-refundable.', 'Full annual tuition fees are payable in all cases, even if a student withdraws from the school during the academic year.',
                 'IGCSE and GCE A Level students must settle Term II fees by the announced deadline to register for CIE examinations.',
                 'If a student does not attend school during the first 45 days of any term without prior written notification, the school reserves the right to cancel his/her registration without a refund.',
                 'No refunds will be issued for any reason if a student is withdrawn.', 'All fees must be fully settled before releasing academic files and report cards.',
                 'Tuition fees cannot be transferred between student accounts, including between siblings or family members.', 'Purchased textbooks and educational materials are non-refundable and non-exchangeable.'],
          rules=['Only students with a zero outstanding balance are eligible for any school discounts.', 'Only students with a zero outstanding balance may re-enrol for the following academic year.', 'Any student who withdraws and later wishes to return will be treated as a new applicant.'],
          more=f'<p><img src="{OLD("payment-policy.png")}" alt="T.I.S. Payment Policy" width="328" height="150" class="ts-old-img"></p>'),
     dict(k='withdrawal', t='Withdrawal and Late Admissions', ic='fas fa-person-walking-arrow-right', pic=(HM('slide-5.jpg'), 'Smiling pupils waving from the doorway of a colourful classroom', 1920, 900),
          lead='Parents are requested to notify the school during the pre-registration period if they intend to withdraw their child for the following academic year.',
          facts=['Complete the official Withdrawal Form, available from the Registrar’s Office, and submit it to the Head of School at least two weeks prior to the intended withdrawal date.',
                 'The Head of School will notify the Registrar’s Office of the student’s departure date to verify any outstanding financial obligations.',
                 'Exit or transfer documents will only be released once the student has completed the checkout process and returned all school property.',
                 'All tuition fees and outstanding charges must be fully settled before exit documents are issued.'],
          tip='If a student withdraws during the academic year, full annual tuition fees remain payable.',
          late=['The student is transferring from outside Jeddah.', 'Official approval has been obtained from the Ministry of Education.', 'Transferring from another school in Saudi Arabia.', 'Available places exist in the appropriate grade.'],
          late_note='During the second term, admissions are accepted only within the first two weeks. No admission will be accepted after this period.')])
T['transportation'] = dict(
    title='Transportation', tag='Safe and reliable, every school day',
    intro='Thamer International Schools is committed to providing safe and reliable transportation services for all students.',
    banner=(HM('admissions-info-campus.jpg'), 'The Thamer International Schools building with its school sign', 1668, 659),
    figs=[(1, '', 'Qualified bus attendant on every bus'), (5, '', 'Rules every rider follows'), (5, '', 'Steps in the discipline procedure'), (112, '', 'Transportation Office extension')],
    items=[
     dict(k='safety', t='Safety Measures', ic='fas fa-shield-halved', pic=(OLD('transportation.jpg'), 'A row of white school buses parked at the school', 328, 246),
          lead='Student safety is a top priority, and strict procedures are followed throughout the transportation process.',
          facts=['School buses are operated by trained and experienced drivers.', 'Each bus is supervised by a qualified bus attendant.', 'Buses are regularly inspected and maintained to meet safety standards.',
                 'Students are supervised during boarding and drop-off.', 'Emergency and safety procedures are in place.'],
          tip='Parents are encouraged to review and discuss bus rules with their children before the start of the school year.'),
     dict(k='route-coverage', t='Route Coverage', ic='fas fa-route', pic=(OLD('route-covered.jpg'), 'Map of Jeddah showing the areas covered by the school bus routes', 2409, 2497),
          lead='School transportation services cover selected residential areas within Jeddah based on student demand and safety considerations.',
          facts=['Routes and pick-up points are organised to ensure efficiency and student safety.', 'For detailed route information, schedules and availability, contact the Transportation Office.'],
          tip='Transportation Office: +966-12-6392400 | +966-12-6986400, extension 112.'),
     dict(k='fees', t='Transportation Fees', ic='fas fa-bus', pic=(HM('slide-22.jpg'), 'Girls in school uniform talking on benches in a shaded courtyard', 1920, 900),
          lead='School transportation is provided to students for a specified fee upon application. Thamer International Schools makes every effort to ensure student safety during transportation, with clear procedures in place to maintain the highest safety standards.',
          facts=['Use of the school bus service is considered a privilege.', 'The school reserves the right to suspend or revoke this service at any time if a student fails to comply with the established rules of conduct.'],
          tip='Transportation fees are non-refundable in cases of suspension or expulsion.'),
     dict(k='rules', t='Rules on the Bus', ic='fas fa-user-check', pic=(HM('home-2.jpg'), 'Boys in school uniform working together at a table', 990, 655),
          lead='Students are expected to behave responsibly and follow all safety rules from the moment they leave home until they return.',
          facts=['Always follow the bus driver’s instructions, as they are given for student safety.', 'Remain seated, face forward, and keep seat belts fastened at all times.', 'Never extend their head, arms or hands outside the bus windows.',
                 'Refrain from fighting, bullying, harassment, foul language or inappropriate gestures.', 'Keep the bus clean and avoid damaging school property.'],
          tip='Failure to comply with these rules will result in disciplinary action.'),
     dict(k='discipline', t='Disciplinary Procedures', ic='fas fa-scale-balanced', pic=(HM('slide-8.jpg'), 'Senior girls sitting together on the grass of the school field', 1920, 900),
          lead='In cases of serious rule violations, or when repeated minor violations occur, a School Bus Incident Report will be issued. The purpose of this process is to ensure student safety and to inform parents of misconduct.',
          facts=['First Offence: verbal warning and parent notification.', 'Second Offence: written warning.', 'Third Offence: suspension of bus privileges for five school days.',
                 'Fourth Offence: suspension of bus privileges for ten school days.', 'Fifth Offence: termination of bus privileges for the remainder of the school year, with no refund of fees.'],
          tip='If a student is expelled from the school bus service, they will not be permitted to use transportation for the remainder of the current academic year or the following school year.')])
D = T[TOPIC]; IT = D['items']; NAMES = {}
SHORT = {'admission-office': 'Open Sunday to Thursday, 8:00 a.m. to 3:00 p.m. Visit us to meet our registrar or schedule a school tour.'}
IX = {it['k']: it for it in IT}
CONTACT = {'registration': [('fas fa-phone', 'Admission Office', '+966-12-6392400 | +966-12-6986400, ext. 313', 'tel:+966126392400'), ('fas fa-envelope', 'Email the registrar', 'registrar@tis.edu.sa', 'mailto:registrar@tis.edu.sa'),
                            ('fas fa-fax', 'Fax', '+966-12-2579250', 'tel:+966122579250'), ('fas fa-suitcase', 'Back to School', 'Files for families (sign-in required)', PG['bts'])],
           'transportation': [('fas fa-phone', 'Transportation Office', '+966-12-6392400, ext. 112', 'tel:+966126392400'), ('fas fa-phone-volume', 'Second line', '+966-12-6986400, ext. 112', 'tel:+966126986400'),
                              ('fas fa-route', 'Routes and schedules', 'Ask the office for details and availability', 'tel:+966126392400')]}[TOPIC]

def sec(key, *a, **k):
    s = section(TOPIC[0] + DESIGN + '-' + key, *a, **k); NAMES[s['id']] = key; return s
def img(key, pic, cls, a=True):
    src, alt, w, h = pic; return image(TOPIC[0] + DESIGN + key, src, alt, 'tis-img ' + cls, w, h, a=a)
def K(x): return TOPIC[0] + DESIGN + '-' + x
BTNS = {'registration': ([('Apply Now', '#apply', 'primary', False), ('Make an Enquiry', '#apply', 'outline', False)] if DESIGN in 'abc' else
                         [('Register Now', PG['register'], 'primary', True), ('Make an Enquiry', PG['enquiry'], 'outline', True)]),
        'transportation': [('Call the Office', 'tel:+966126392400', 'primary', False), ('Make an Enquiry', PG['enquiry'], 'outline', NEWTAB)]}[TOPIC]

# ------------------------------------------------------------------ shared blocks
def bg_banner():
    src, alt, w, h = D['banner']
    s = sec('banner', '12', [col(K('bn-c'), W12, [text(K('bn-k'), '<p>Admissions</p>', 'tis-k'), heading(K('bn-h'), D['title'], 'h1', 'tis-h ts-h1'),
            text(K('bn-s'), f'<p class="ts-tag">{D["tag"]}</p><p>{D["intro"]}</p>', 'ts-bn-t'), buttons(K('bn-b'), BTNS)], 'col-md-12', 'ts-bn-c')],
            'tis-r-ts ts-banner tis-dark ts-a', pad=P(170, 130), label='Banner')
    return bgimg(s, src)
def split_banner():
    src, alt, w, h = D['banner']
    return sec('banner', '6,6', [
        col(K('bn-a'), W6, [text(K('bn-k'), '<p>Admissions</p>', 'tis-k'), heading(K('bn-h'), D['title'], 'h1', 'tis-h ts-h1'),
                            text(K('bn-s'), f'<p class="ts-tag">{D["tag"]}</p><p>{D["intro"]}</p>', 'ts-bn-t'), buttons(K('bn-b'), BTNS)], 'col-md-6', 'ts-bn-text'),
        col(K('bn-b2'), W6, [image(K('bn-i'), src, alt, 'tis-img ts-bn-photo', w, h)], 'col-md-6', 'ts-bn-pic')],
        'tis-r-ts ts-banner-split tis-dark', bg='#17426f', pad=P(150, 120), label='Banner', center=True)
def links(extra=(), items=None):
    items = items if items is not None else [(it['k'], it['t'].split(' and ')[0]) for it in IT]
    lis = ''.join(f'<li><a href="#{k}">{t}</a></li>' for k, t in list(items) + list(extra))
    return sec('page-links', '12', [col(K('ch-c'), W12, [text(K('ch-t'), f'<nav aria-label="On this page"><ul class="ts-chapters">{lis}</ul></nav>', 'ts-chap-w', a=False)], 'col-md-12')],
               'tis-r-ts ts-chap ts-chap-a', pad=P0, label='Page links')
EXTRA_LINKS = {'registration': [('age-requirement', 'Age Requirement'), ('apply', 'Apply'), ('faq', 'FAQ')], 'transportation': [('contact', 'Contact')]}[TOPIC]
def cta_full():
    t = {'registration': 'Discover how Thamer International Schools can support your child’s journey', 'transportation': 'Questions about routes, schedules or availability?'}[TOPIC]
    b = BTNS if TOPIC == 'transportation' else [('Register Now', '#apply' if DESIGN in 'abc' else PG['register'], 'primary', NEWTAB), ('Contact Us', URL['contact'], 'outline', False)]
    return sec('join-our-community', '7,5', [
        col(K('ct-a'), W7, [text(K('ct-k'), '<p>' + ('Join Our Community' if TOPIC == 'registration' else 'Transportation Office') + '</p>', 'tis-k'), heading(K('ct-h'), t, 'h2', 'tis-h ts-ctaf-h'), buttons(K('ct-b'), b)], 'col-md-7', 'ts-ctaf-text'),
        col(K('ct-b2'), W5, [img('ct-i', (HM('slide-26.jpg'), 'Smiling young pupils in yellow school uniforms lined up in a colourful school corridor', 1920, 900), 'ts-ctaf-img')], 'col-md-5', 'ts-ctaf-pic')],
        'tis-r-ts ts-cta-full tis-dark', bg='#17426f', pad=P(110, 70), label='Join our community', center=True)
def figs(cls='ts-figs'):
    s = figbar(K('figs'), D['figs'], cls, 'Key figures'); NAMES[s['id']] = 'key-figures'; return s
def contact_sec(label, bg='#eef4f0', pad=None):
    return sec('contact', '12', [col(K('cn-c'), W12, [text(K('cn-k'), '<p>Get in touch</p>', 'tis-k'), heading(K('cn-h'), 'We are here to help', 'h3', 'tis-h'),
        text(K('cn-l'), contact_list(CONTACT), 'ts-contact-w')], 'col-md-12', 'ts-contact-c')], 'tis-r-ts ts-contact-s', bg=bg, pad=pad or P(110, 110), label=label)

# registration only
def syllabus_cards(prefix, cls='ts-card'):
    return [col(K(f'{prefix}c{i}'), W4, [feature(K(f'{prefix}f{i}'), t, u, img=ic, alt='', body=f'<p>{b}</p>', cls=cls + ' ts-syl', pos='before', new_tab=True, btn='Download', delay=90 * i)], 'col-md-4')
            for i, (t, ic, b, u) in enumerate(SYL)]
def exam_sec(label, bg=None):
    it = IX['entrance-exam']
    return [sec('entrance-exam-heading', '12', [head(K('ex'), 'Entrance Exam', it['t'], it['lead'])], 'tis-r-ts ts-values-h', bg=bg, pad=P(110, 36), label=label + ': heading'),
            sec('entrance-exam', '4,4,4', syllabus_cards('sy'), 'tis-r-ts ts-pillars ts-syl-s', bg=bg, pad=P(0, 110), label=label + ' (Feature addons)')]
def age_sec(label, bg='#eef4f0', grid=True, dark=False):
    return sec('age-requirement', '5,7', [
        col(K('ag-a'), W5, [text(K('ag-k'), '<p>Age Requirement</p>', 'tis-k'), heading(K('ag-h'), 'Which grade, at which age?'), text(K('ag-t'), '<p>Use the table to find the right grade for your child. If your child’s current placement is different, the Placement Committee will give its recommendation.</p>' + tip('We recommend that families begin the admission process in February each year.'))], 'col-md-5', 'ts-age-a'),
        col(K('ag-b'), W7, [text(K('ag-l'), age_grid() if grid else age_table(), 'ts-age-l')], 'col-md-7', 'ts-age-b')],
        'tis-r-ts ts-age-s tr-slant' + (' tis-dark' if dark else ''), bg=bg, pad=P(110, 110), label=label, center=True)
def apply_sec(label, bg=None):
    panes = [(FORMS[k][1], FORMS[k][2], f'<p class="ts-form-intro">{d}</p>' + form_html(k)) for k, d in
             [('register', 'Fill in the application form for your child. Fields marked (*) are required.'), ('enquiry', 'Send us your questions and we will get back to you, usually within a day.'), ('fees', 'Tell us about your child and we will send you the tuition fees for the grade you are applying for.')]]
    t = tabs(K('ap-tabs'), panes, 'tr-tabs ts-form-tabs')
    for it in t['settings']['sp_tab_item']:          # the forms go in Raw HTML addons inside the tabs, so the frame and its script are kept as they are
        for a in it['content']: a['name'] = 'raw_html'; a['settings']['html'] = a['settings'].pop('text')
    return sec('apply', '12', [head(K('ap'), 'Apply', 'Apply or ask a question', 'Choose a form below. Each one is the same form as on its own page, so nothing changes in how we receive it.'),
        col(K('ap-c'), W12, [t], 'col-md-12', 'ts-apply')], 'tis-r-ts ts-apply-s', bg=bg, pad=P(110, 110), label=label)
def faq_sec(label, bg='#eef4f0', cols2=True):
    if cols2:
        h = len(FAQ) // 2
        return sec('faq', '4,8', [
            col(K('fq-a'), W4, [text(K('fq-k'), '<p>FAQ</p>', 'tis-k'), heading(K('fq-h'), 'Questions parents ask most'), text(K('fq-t'), f'<p>Short answers to the questions we hear most often during admission. {lnk(PG["faq"], "See all frequently asked questions")}.</p>'),
                                img('fq-i', (HM('admissions-portrait.jpg'), 'A smiling girl in front of a chalkboard that reads It’s Crazy Hair in the air', 1500, 1500), 'ts-va-img')], 'col-md-4', 'ts-va-a'),
            col(K('fq-b'), W8, [anim(accordion(K('fq-acc'), FAQ, 'tr-acc ts-acc ts-faq-acc'))], 'col-md-8', 'ts-va-b')],
            'tis-r-ts ts-faq-s tr-slant', bg=bg, pad=P(120, 110), label=label)
    return sec('faq', '12', [head(K('fq'), 'FAQ', 'Questions parents ask most', f'Short answers to the questions we hear most often during admission. {lnk(PG["faq"], "See all frequently asked questions")}.'),
        col(K('fq-c'), W12, [anim(accordion(K('fq-acc'), FAQ, 'tr-acc ts-acc ts-faq-acc ts-faq-2'))], 'col-md-12', 'ts-dt')], 'tis-r-ts ts-faq-s', bg=bg, pad=P(110, 110), label=label)

def item_body(it, full=True):
    """everything an item holds, as HTML (used in tabs, accordions and guide sections)"""
    h = f'<p class="tis-lead">{it["lead"]}</p>'
    if it.get('steps'): h += '<ol class="ts-proc">' + ''.join(f'<li><strong>{t}</strong><span>{b}</span></li>' for t, b in it['steps']) + '</ol>'
    elif it['k'] == 'fees-and-payment':
        h += '<p class="ts-sub">Payment Schedule</p><ol class="ts-inst">' + ''.join(f'<li><span>{f.split(":")[0]}</span>{f.split(": ", 1)[1]}</li>' for f in it['facts']) + '</ol>'
    elif it['k'] == 'discipline':
        h += '<ol class="ts-ladder">' + ''.join(f'<li><strong>{f.split(":")[0]}</strong><span>{f.split(": ", 1)[1]}</span></li>' for f in it['facts']) + '</ol>'
    else: h += tick(it['facts'])
    if it.get('docs'): h += '<p class="ts-sub">Required Documents</p>' + docbtns(it['docs'])
    if full:
        if it.get('notes'): h += '<p class="ts-sub">Note</p>' + tick(it['notes'])
        if it.get('rules'): h += '<p class="ts-sub">Re-enrolment Rules</p>' + tick(it['rules'])
        if it.get('late'): h += '<p class="ts-sub">Late Admissions</p><p>Admission after the start of the academic year is considered only under specific conditions:</p>' + tick(it['late']) + f'<p>{it["late_note"]}</p>'
        if it['k'] == 'entrance-exam': h += ''.join(f'<p class="ts-sub">{t}</p><p>{b}</p><p>{lnk(u, "Download", "ts-dl")}</p>' for t, _, b, u in SYL)
        h += it.get('more', '')
    return h
def guide_more(it, split_notes=False, original=True):
    """what goes in the guide's "More details" accordion"""
    parts = []
    if it.get('notes') and split_notes:   # the eight notes in two shorter items
        n = it['notes']
        parts.append(('Refunds', tick([n[0], n[1], n[4], n[3], n[7]])))
        parts.append(('Deadlines and accounts', tick([n[2], n[5], n[6]])))
    elif it.get('notes'): parts.append(('Notes on fees', tick(it['notes'])))
    if it.get('rules'): parts.append(('Re-enrolment rules', tick(it['rules'])))
    if it.get('late'): parts.append(('Late admissions', '<p>Admission after the start of the academic year is considered only under specific conditions:</p>' + tick(it['late']) + f'<p>{it["late_note"]}</p>'))
    if it.get('more') and original: parts.append(('From the original page', it['more']))
    return parts

# ------------------------------------------------------------------ A · GUIDE: one calm scroll, a split section per topic
T_GROUPS = [('bus-service', 'Bus Service', ['safety', 'route-coverage', 'fees']), ('on-the-bus', 'On the Bus', ['rules', 'discipline'])]
def tips_merged(tips): return '<div class="ts-tip ts-tip-m"><span>Good to know</span><ul>' + ''.join(f'<li>{t}</li>' for t in tips) + '</ul></div>'
def tcard(it, with_lead=True):
    body = item_body(it, full=False) if with_lead else tick(it['facts'])
    return f'<div class="ts-tcard"><div class="ts-tc-h"><span class="ts-tc-i"><i class="{it["ic"]}" aria-hidden="true"></i></span><h3>{it["t"]}</h3></div>{body}</div>'
def design_a_transport():
    """page 190: the five topics in two sections; each opens with a photo, an introduction and one Good to know box, then the topics as cards"""
    S.append(bg_banner()); S.append(links(EXTRA_LINKS, [(k, t) for k, t, _ in T_GROUPS]))
    for i, (k, t, keys) in enumerate(T_GROUPS):
        left = i % 2 == 0
        its = [IX[x] for x in keys]
        bg = '#eef4f0' if i == 0 else None   # grey, white, then the grey Contact section
        wp, wt, cp, ct, lay = (W5, W7, 'col-md-5', 'col-md-7', '5,7') if left else (W6, W6, 'col-md-6', 'col-md-6', '6,6')   # On the Bus: the photo as wide as the Disciplinary Procedures card below
        pic = col(K(f'g{i}-p'), wp, [img(f'g{i}-i', IT[i]['pic'], 'ts-g-img'), text(K(f'g{i}-n'), f'<p class="ts-g-num">{i + 1:02d}</p>', 'ts-g-numw', a=False)], cp, 'ts-g-pic')
        body = [text(K(f'g{i}-k'), f'<p>{D["title"]}</p>', 'tis-k'), heading(K(f'g{i}-h'), t), text(K(f'g{i}-l'), f'<p class="tis-lead">{its[0]["lead"]}</p>'),
                text(K(f'g{i}-tip'), tips_merged([x['tip'] for x in its]), 'ts-tip-w')]
        txt = col(K(f'g{i}-t'), wt, body, ct, 'ts-g-txt')
        S.append(sec(k, lay, [pic, txt] if left else [txt, pic], 'tis-r-ts ts-guide ts-g-hd ' + ('ts-g-l' if left else 'ts-g-r') + (' tr-slant' if i == 0 else ' tr-slant ts-slant-white'),
                     bg=bg, pad=P(110, 56), label=f'A · {t}', center=True))
        n = len(its); w, cls = (W4, 'col-md-4') if n == 3 else (W6, 'col-md-6')
        cards = [col(K(f'g{i}-c{j}'), w, [anim(text(K(f'g{i}-cd{j}'), tcard(it, j > 0), 'ts-tcard-w', a=False), 90 * j)], cls) for j, it in enumerate(its)]
        S.append(sec(f'{k}-topics', ','.join(['4'] * 3) if n == 3 else '6,6', cards, 'tis-r-ts ts-tcards', bg=bg, pad=P(0, 110), label=f'A · {t}: topics (cards)'))
    S.append(contact_sec('A · Contact'))
    S.append(cta_full())

def design_a():
    if TOPIC == 'transportation': return design_a_transport()
    S.append(bg_banner()); S.append(links(EXTRA_LINKS))
    for i, it in enumerate(IT):
        if TOPIC == 'registration' and it['k'] == 'entrance-exam':
            S.extend(exam_sec('A · Entrance exam', bg='#eef4f0' if i % 2 else None)); continue
        if TOPIC == 'registration' and it['k'] == 'fees-and-payment': S.append(age_sec('A · Age requirement'))
        left = i % 2 == 0
        pic = col(K(f'g{i}-p'), W5, [img(f'g{i}-i', it['pic'], 'ts-g-img'), text(K(f'g{i}-n'), f'<p class="ts-g-num">{i + 1:02d}</p>', 'ts-g-numw', a=False)], 'col-md-5', 'ts-g-pic')
        body = [text(K(f'g{i}-k'), f'<p>{D["title"]}</p>', 'tis-k'), heading(K(f'g{i}-h'), it['t']), text(K(f'g{i}-l'), item_body(it, full=False)), text(K(f'g{i}-tip'), tip(it['tip']), 'ts-tip-w')]
        more = guide_more(it)
        if more: body.append(anim(accordion(K(f'g{i}-acc'), more, 'tr-acc ts-acc ts-g-more')))
        txt = col(K(f'g{i}-t'), W7, body, 'col-md-7', 'ts-g-txt')
        S.append(sec(it['k'], '5,7' if left else '7,5', [pic, txt] if left else [txt, pic], 'tis-r-ts ts-guide ' + ('ts-g-l' if left else 'ts-g-r') + (' tr-slant' if i % 2 else ''),
                     bg='#eef4f0' if i % 2 else None, pad=P(110, 100), label=f'A · {it["t"]}', center=True))
    if TOPIC == 'registration':
        S.append(apply_sec('A · Apply (Tab addon with the three forms)', bg='#eef4f0')); S.append(faq_sec('A · FAQ (Accordion addon)', bg=None, cols2=False)); S.append(contact_sec('A · Contact'))
    else: S.append(contact_sec('A · Contact'))
    S.append(cta_full())

# ------------------------------------------------------------------ B · EXPLORER: tabs per topic, flip cards, questions
def design_b():
    S.append(split_banner()); S.append(figs())
    panes = [(it['t'], '', f'<div class="tr-pane"><div class="tr-pane-i">{rimg(*it["pic"], i > 0)}</div><div class="tr-pane-b"><span class="ts-fi"><i class="{it["ic"]}" aria-hidden="true"></i></span><h3>{it["t"]}</h3>{item_body(it)}' + tip(it['tip']) + '</div></div>')
             for i, it in enumerate(IT) if not (TOPIC == 'registration' and it['k'] == 'entrance-exam')]
    S.append(sec('explore', '12', [head(K('ex'), D['title'], 'Everything in one place', 'Choose a tab to read each part in full.'),
        col(K('ex-c'), W12, [anim(tabs(K('ex-tabs'), panes, 'tr-tabs ts-who-tabs ts-adm-tabs'))], 'col-md-12', 'tr-tabs-c')], 'tis-r-ts ts-who-b', pad=P(110, 90), label='B · Explore (Tab addon)'))
    if TOPIC == 'registration':
        S.extend(exam_sec('B · Entrance exam', bg='#eef4f0'))
        S.append(age_sec('B · Age requirement', bg=None, grid=False))
    fl = IT[:3] if TOPIC == 'transportation' else [IX['admission-process'], IX['fees-and-payment'], IX['withdrawal']]
    cards = []
    for i, it in enumerate(fl):
        front = f'<span class="tr-fi"><i class="{it["ic"]}" aria-hidden="true"></i></span><p class="tr-fk">Good to know</p><h3>{it["t"]}</h3><p class="tr-fh" aria-hidden="true">Hover to read</p>'
        back = f'<h3>{it["t"]}</h3><p>{it["tip"]}</p>'
        x = flip(K(f'fl{i}'), front, back, cls='tr-flip ts-flip', delay=90 * i); x['settings']['height'] = R(320, 320, 340, 300, 340)
        cards.append(col(K(f'flc{i}'), W4, [x], 'col-md-4'))
    S.append(sec('good-to-know-heading', '12', [head(K('gk'), 'Good to know', 'Three things families ask about', 'Turn each card for one key point.')], 'tis-r-ts ts-values-h', bg='#eef4f0', pad=P(110, 36), label='B · Good to know: heading'))
    S.append(sec('good-to-know', '4,4,4', cards, 'tis-r-ts tr-flips ts-flips', bg='#eef4f0', pad=P(0, 110), label='B · Good to know (Flip Box addons)'))
    if TOPIC == 'registration':
        S.append(apply_sec('B · Apply (Tab addon with the three forms)')); S.append(faq_sec('B · FAQ (Accordion addon)', bg='#eef4f0', cols2=True))
    S.append(contact_sec('B · Contact', bg=None))
    S.append(cta_full())

# ------------------------------------------------------------------ C · BOARD: fanned photos, bento tiles, vertical tabs
def design_c():
    pics = [it['pic'] for it in IT if it['pic'][2] >= 900][:3]
    S.append(sec('banner', '6,6', [
        col(K('bn-a'), W6, [text(K('bn-k'), '<p>Admissions</p>', 'tis-k'), heading(K('bn-h'), D['title'], 'h1', 'tis-h ts-h1'),
                            text(K('bn-s'), f'<p class="ts-tag">{D["tag"]}</p><p>{D["intro"]}</p>', 'ts-bn-t'), buttons(K('bn-b'), BTNS)], 'col-md-6', 'ts-bn-text'),
        col(K('bn-b2'), W6, [img(f'bn-{n}', pc, f'ts-fan ts-fan{n + 1}', a=False) for n, pc in enumerate(pics)], 'col-md-6', 'ts-fan-c')],
        'tis-r-ts ts-banner-fan', bg='#eef4f0', pad=P(160, 110), label='C · Banner (three photos)', center=True))
    tiles = [text(K('bt-intro'), f'<p class="ts-bk">{D["title"]}</p><h2>{D["tag"]}</h2><p>{D["intro"]}</p>', 'ts-bento-t ts-bt-navy')]
    for i, it in enumerate(IT):
        tiles.append(anim(text(K(f'bt{i}'), f'<a class="ts-bt-a" href="#details"><span class="ts-fi"><i class="{it["ic"]}" aria-hidden="true"></i></span><h3>{it["t"]}</h3><p>{SHORT.get(it["k"], it["tip"])}</p></a>', f'ts-bento-t ts-bt-{i % 4}', a=False), 80 * i))
    if TOPIC == 'registration': tiles.insert(2, img('bt-p1', IT[1]['pic'], 'ts-bento-p ts-bp1'))   # six topics + one photo fill the grid
    else: tiles.insert(2, img('bt-p1', IX['rules']['pic'], 'ts-bento-p ts-bp1')); tiles.insert(5, img('bt-p2', IX['route-coverage']['pic'], 'ts-bento-p ts-bp2'))
    S.append(sec('at-a-glance', '12', [col(K('bg-c'), W12, tiles, 'col-md-12', 'ts-bento')], 'tis-r-ts ts-bento-s ts-b5', pad=P(110, 110), label='C · At a glance (bento grid)'))
    vt = [(it['t'], '', f'<div class="ts-vt">{item_body(it)}{tip(it["tip"])}</div>') for it in IT]
    S.append(sec('details', '4,8', [
        col(K('va-a'), W4, [text(K('va-k'), '<p>In detail</p>', 'tis-k'), heading(K('va-h'), 'Choose a topic'), text(K('va-t'), '<p>Everything families need to know, one topic at a time.</p>'),
                             img('va-i', IT[2]['pic'] if IT[2]['pic'][2] >= 900 else IT[0]['pic'], 'ts-va-img')], 'col-md-4', 'ts-va-a'),
        col(K('va-b'), W8, [anim(tabs(K('va-tabs'), vt, 'tr-tabs tr-vision-tabs ts-vtabs ts-dtabs'))], 'col-md-8', 'ts-va-b')],
        'tis-r-ts ts-values-c tr-slant', bg='#eef4f0', pad=P(120, 110), label='C · In detail (Tab addon)'))
    if TOPIC == 'registration':
        S.append(age_sec('C · Age requirement', bg=None))
        S.append(apply_sec('C · Apply (Tab addon with the three forms)', bg='#eef4f0')); S.append(faq_sec('C · FAQ (Accordion addon)', bg=None, cols2=False))
    else:
        S.append(sec('route-map', '12', [head(K('rm'), 'Route Coverage', 'Where our buses go', IX['route-coverage']['lead']),
            col(K('rm-c'), W12, [lightbox(img('rm-i', IX['route-coverage']['pic'], 'ts-map'))], 'col-md-12', 'ts-map-c')], 'tis-r-ts ts-map-s', pad=P(110, 110), label='C · Route map (Image addon)'))
    S.append(contact_sec('C · Contact', bg='#eef4f0' if TOPIC == 'transportation' else '#eef4f0'))
    S.append(cta_full())


# ================================================================== D, E, F: every form is a button that opens the form's own page
ACTIONS = {'registration': [('fas fa-user-plus', 'Register Now', 'Fill in the online application form for your child.', PG['register'], 'Open the form'),
                            ('fas fa-laptop-file', 'Entrance Exam', 'Syllabi and preparation for the digitized entrance exam.', PG['exam'], 'Go to the exam page'),
                            ('fas fa-file-invoice-dollar', 'Tuition Fees', 'Request the tuition fees for the grade you are applying for.', PG['fees'], 'Request the fees'),
                            ('fas fa-comments', 'Make an Enquiry', 'Ask the Admission Office a question. We usually reply within a day.', PG['enquiry'], 'Send an enquiry')],
           'transportation': [('fas fa-pen-to-square', 'Apply for the Bus', 'Transportation is provided for a specified fee upon application. Tell us what you need.', PG['enquiry'], 'Make an enquiry'),
                              ('fas fa-phone', 'Transportation Office', '+966-12-6392400 | +966-12-6986400, extension 112.', 'tel:+966126392400', 'Call the office'),
                              ('fas fa-route', 'Route Coverage', 'Selected residential areas within Jeddah, based on demand and safety.', '#route-coverage', 'See the map'),
                              ('fas fa-user-check', 'Rules on the Bus', 'Five rules every rider follows, from home and back again.', '#rules', 'Read the rules')]}[TOPIC]
def action_cards(prefix, cls='ts-act', delay=80):
    return [col(K(f'{prefix}c{i}'), W3, [feature(K(f'{prefix}f{i}'), t, u, icon=ic, body=f'<p>{b}</p>', cls=cls, pos='before', btn=bt, new_tab=nt(u), delay=delay * i)], 'col-md-3')
            for i, (ic, t, b, u, bt) in enumerate(ACTIONS)]
def form_buttons(*keys):
    lab = {'register': 'Register Now', 'enquiry': 'Make an Enquiry', 'fees': 'Request Tuition Fees', 'exam': 'Entrance Exam', 'bts': 'Back to School'}
    return [(lab[k], PG[k], 'primary' if n == 0 else 'outline', nt(PG[k])) for n, k in enumerate(keys)]
SYL_ICONS = ['fas fa-shapes', 'fas fa-book-open', 'fas fa-graduation-cap']   # one icon per school stage
def exam_cards_btn(label, bg=None, dark=False, icons=False, ids=('entrance-exam-heading', 'entrance-exam'), btn_keys=('exam', 'register')):
    it = IX['entrance-exam']
    if icons:   # Font Awesome icons and a green pill Download button
        sy = [col(K(f'xc{i}'), W4, [feature(K(f'xf{i}'), t, u, icon=SYL_ICONS[i], body=f'<p>{b}</p>', cls='ts-card ts-syl ts-syl-pill', pos='before', new_tab=True, btn='Download', delay=90 * i)], 'col-md-4') for i, (t, ic, b, u) in enumerate(SYL)]
    else:
        sy = [col(K(f'xc{i}'), W4, [feature(K(f'xf{i}'), t, u, img=ic, alt='', body=f'<p>{b}</p>', cls='ts-card ts-syl', pos='before', new_tab=True, btn='Download', delay=90 * i)], 'col-md-4') for i, (t, ic, b, u) in enumerate(SYL)]
    head_cols = ([col(K('xh-a'), W8, [text(K('xh-k'), '<p>Entrance Exam</p>', 'tis-k'), heading(K('xh-h'), it['t']), text(K('xh-t'), f'<p>{it["lead"]}</p>')], 'col-md-8'),
                  col(K('xh-b'), W4, [buttons(K('xh-btn'), form_buttons(*btn_keys), 'tis-bg ts-right')], 'col-md-4', 'ts-xh-b')] if btn_keys else
                 [col(K('xh-a'), W12, [text(K('xh-k'), '<p>Entrance Exam</p>', 'tis-k'), heading(K('xh-h'), it['t']), text(K('xh-t'), f'<p>{it["lead"]}</p>')], 'col-md-12')])
    return [sec(ids[0], '8,4' if btn_keys else '12', head_cols,
                'tis-r-ts ts-values-h' + (' tis-dark' if dark else ''), bg=bg, pad=P(110, 36), label=label + ': heading', center=True),
            sec(ids[1], '4,4,4', sy, 'tis-r-ts ts-pillars ts-syl-s' + (' tis-dark' if dark else ''), bg=bg, pad=P(0, 110), label=label + ' (Feature addons)')]
def policy_html(k):
    it = IX[k]; return item_body(it) + tip(it['tip'])

# ------------------------------------------------------------------ D · JOURNEY: action cards over the banner, a step-by-step path, then the policies
def closed(acc):
    acc['settings']['openitem'] = 'hide'; return acc   # every item starts closed
def design_d():
    S.append(bg_banner())
    if TOPIC == 'registration':   # the page-links box of sample A (page 187) in place of the action cards
        pl = [('admission-process', 'Admission Process'), ('required-documents', 'Required Documents'), ('entrance-exam', 'Entrance Exam'), ('age-requirement', 'Age Requirement'),
              ('tuition-fees', 'Tuition Fees'), ('withdrawal', 'Withdrawal'), ('faq', 'FAQ'), ('admission-office', 'Admission Office')]
        lis = ''.join(f'<li><a href="#{a}">{t}</a></li>' for a, t in pl)
        S.append(sec('page-links', '12', [col(K('ch-c'), W12, [text(K('ch-t'), f'<nav aria-label="On this page"><ul class="ts-chapters">{lis}</ul></nav>', 'ts-chap-w', a=False)], 'col-md-12')],
                     'tis-r-ts ts-chap ts-chap-a', pad=P0, label='D · Page links'))
    else:
        S.append(sec('quick-actions', '3,3,3,3', action_cards('qa'), 'tis-r-ts ts-acts', pad=P(0, 70), label='D · Quick actions (Feature addons with buttons)'))
    if TOPIC == 'registration':
        pr = IX['admission-process']
        # right-hand side as in sample I (page 201): the paragraph, the five numbered step boxes and the Good to know tip
        S.append(sec('admission-process', '5,7', [
            col(K('pr-a'), W5, [text(K('pr-k'), '<p>How to apply</p>', 'tis-k'), heading(K('pr-h'), pr['t']), text(K('pr-t'), f'<p class="tis-lead">{pr["lead"]}</p>'),
                                text(K('pr-enq'), '<div class="ts-enq-plain"><p class="ts-enq-k">First step</p><p>Start by filling in the Make an Enquiry form. Based on the details you share, we will send you information to help you explore your child’s study options, usually within a day.</p></div>'),
                                text(K('pr-tip'), tip(pr['steps'][4][1]), 'ts-tip-w'),   # Admission Priority, in full, as the tip
                                text(K('pr-b'), '<p class="ts-docs">' + lnk(PG['enquiry'], 'Make an Enquiry', 'ts-doc ts-doc-p') + lnk('#entrance-exam', 'Entrance Exam', 'ts-doc') + '</p>', 'ts-pr-btns')], 'col-md-5', 'ts-jr-a'),   # same buttons as Admission Documents
            col(K('pr-b2'), W7, [text(K('pr-l'), '<ol class="ts-proc">' + ''.join(f'<li><strong>{t}</strong><span>{b}</span></li>' for t, b in pr['steps'][:4]) + '</ol>')], 'col-md-7', 'ts-split-b')],
            'tis-r-ts ts-jr-s tr-slant', bg='#eef4f0', pad=P(110, 110), label='D · Admission process'))
        rd = IX['required-documents']
        S.append(sec('required-documents', '7,5', [
            col(K('rd-a'), W7, [text(K('rd-k'), '<p>Admission Documents</p>', 'tis-k'), heading(K('rd-h'), rd['t']), text(K('rd-t'), item_body(rd) + tip(rd['tip']))], 'col-md-7', 'ts-g-txt'),
            col(K('rd-b'), W5, [img('rd-i', rd['pic'], 'ts-g-img')], 'col-md-5', 'ts-g-pic')], 'tis-r-ts ts-guide ts-g-r', pad=P(110, 100), label='D · Records and documents', center=True))
        S.extend(exam_cards_btn('D · Entrance exam', bg='#eef4f0', icons=True, ids=('entrance-exam', 'entrance-exam-syllabi'), btn_keys=()))   # its Register Now button moved to Visit us
        S.append(age_sec('D · Age requirement', bg='#17426f', dark=True))
        fp = IX['fees-and-payment']
        S.append(sec('tuition-fees', '6,6', [
            col(K('fp-a'), W6, [text(K('fp-k'), '<p>Fees</p>', 'tis-k'), heading(K('fp-h'), fp['t']), text(K('fp-t'), f'<p class="tis-lead">{fp["lead"]}</p><p class="ts-sub">Payment Schedule</p><ol class="ts-inst">' + ''.join(f'<li><span>{f.split(":")[0]}</span>{f.split(": ", 1)[1]}</li>' for f in fp['facts']) + '</ol>'),
                                buttons(K('fp-b'), form_buttons('fees', 'bts'))], 'col-md-6', 'ts-eqp'),
            col(K('fp-b2'), W6, [text(K('fp-tip'), tip(fp['tip']), 'ts-tip-w'), anim(accordion(K('fp-acc'), guide_more(fp, split_notes=True, original=False), 'tr-acc ts-acc'))], 'col-md-6', 'ts-fp-b ts-eqp')],
            'tis-r-ts ts-fp-s ts-eq-s tr-slant', bg='#eef4f0', pad=P(110, 110), label='D · Tuition fees and payment'))
        wd = IX['withdrawal']   # the same section as sample A (page 187): photo beside the text, the steps, the tip and the Late admissions accordion
        wtxt = col(K('wd-t'), W7, [text(K('wd-k'), f'<p>{D["title"]}</p>', 'tis-k'), heading(K('wd-h'), wd['t']), text(K('wd-l'), item_body(wd, full=False)),
                                   text(K('wd-tip'), tip(wd['tip']), 'ts-tip-w'), anim(accordion(K('wd-acc'), guide_more(wd), 'tr-acc ts-acc ts-g-more'))], 'col-md-7', 'ts-g-txt')
        wpic = col(K('wd-p'), W5, [img('wd-i', wd['pic'], 'ts-g-img')], 'col-md-5', 'ts-g-pic')
        S.append(sec('withdrawal', '7,5', [wtxt, wpic], 'tis-r-ts ts-guide ts-g-r tr-slant ts-slant-white', pad=P(110, 100), label='D · Withdrawal and late admissions (as in sample A)', center=True))
        fq = faq_sec('D · FAQ (Accordion addon)', bg='#eef4f0', cols2=False)   # no photo: the questions under the title and sentence, full width
        fq['settings']['class'] += ' ts-faq-full'
        for col_ in fq['columns']:
            for a_ in col_['addons']:
                if a_['name'] == 'accordion': a_['settings']['openitem'] = 'hide'   # all closed, so every card is the same size
        S.append(fq)
        ao = IX['admission-office']
        S.append(sec('admission-office', '5,7', [
            col(K('ao-a'), W5, [text(K('ao-k'), '<p>Visit us</p>', 'tis-k'), heading(K('ao-h'), ao['t']), text(K('ao-t'), f'<p class="tis-lead">{ao["lead"]}</p>' + tip('Planning to apply? Fill in the ' + lnk(PG['enquiry'], 'Make an Enquiry') + ' form, contact our Admission Office, chat with us on ' + lnk('https://wa.me/+966126977033', 'WhatsApp') + ' or visit us to find out more.')), buttons(K('ao-btn'), form_buttons('register'))], 'col-md-5', 'ts-ao-a'),
            col(K('ao-b'), W7, [text(K('ao-l'), contact_list([c if c[1] != 'Fax' else ('fab fa-whatsapp', 'WhatsApp', '+966-12-6977033', 'https://wa.me/+966126977033') for c in CONTACT]), 'ts-contact-w ts-contact-2')], 'col-md-7')], 'tis-r-ts ts-contact-s', pad=P(110, 110), label='D · Admission Office', center=True))
    else:
        sm = IX['safety']
        cards = [col(K(f'sm{i}'), W4 if i < 3 else W6, [feature(K(f'smf{i}'), f, '', icon=ic, cls='ts-card ts-mini', pos='before', delay=70 * i)], 'col-md-4' if i < 3 else 'col-md-6')
                 for i, (f, ic) in enumerate(zip(sm['facts'], ['fas fa-id-card', 'fas fa-user-shield', 'fas fa-screwdriver-wrench', 'fas fa-people-arrows', 'fas fa-kit-medical']))]
        S.append(sec('safety-heading', '7,5', [col(K('sh-a'), W7, [text(K('sh-k'), '<p>Safety first</p>', 'tis-k'), heading(K('sh-h'), sm['t']), text(K('sh-t'), f'<p class="tis-lead">{sm["lead"]}</p>')], 'col-md-7'),
            col(K('sh-b'), W5, [img('sh-i', sm['pic'], 'ts-g-img ts-small-pic')], 'col-md-5')], 'tis-r-ts ts-values-h', pad=P(110, 30), label='D · Safety: heading', center=True))
        S.append(sec('safety', '4,4,4,6,6', cards, 'tis-r-ts ts-pillars ts-mini-s', pad=P(0, 110), label='D · Safety measures (Feature addons)'))
        rc = IX['route-coverage']
        S.append(sec('route-coverage', '6,6', [
            col(K('rc-a'), W6, [text(K('rc-k'), '<p>Where we go</p>', 'tis-k'), heading(K('rc-h'), rc['t']), text(K('rc-t'), item_body(rc) + tip(rc['tip'])), buttons(K('rc-b'), [('Call the Office', 'tel:+966126392400', 'primary', False), ('Make an Enquiry', PG['enquiry'], 'outline', NEWTAB)])], 'col-md-6'),
            col(K('rc-b2'), W6, [lightbox(img('rc-i', rc['pic'], 'ts-map'))], 'col-md-6')], 'tis-r-ts ts-rc-s tr-slant', bg='#eef4f0', pad=P(110, 110), label='D · Route coverage', center=True))
        fe, ru = IX['fees'], IX['rules']
        S.append(sec('rules', '6,6', [
            col(K('fe-a'), W6, [text(K('fe-c'), f'<div class="ts-panel"><p class="ts-bk">Fees</p><h3>{fe["t"]}</h3><p>{fe["lead"]}</p>' + tick(fe['facts']) + tip(fe['tip']) + '</div>')], 'col-md-6'),
            col(K('ru-a'), W6, [text(K('ru-c'), f'<div class="ts-panel ts-panel-navy"><p class="ts-bk">On board</p><h3>{ru["t"]}</h3><p>{ru["lead"]}</p>' + tick(ru['facts']) + f'<p>{ru["tip"]}</p></div>')], 'col-md-6')],
            'tis-r-ts ts-wd-s', pad=P(110, 110), label='D · Fees and rules'))
        di = IX['discipline']
        S.append(sec('discipline', '5,7', [
            col(K('di-a'), W5, [text(K('di-k'), '<p>Discipline</p>', 'tis-k'), heading(K('di-h'), di['t']), text(K('di-t'), f'<p class="tis-lead">{di["lead"]}</p>' + tip(di['tip']))], 'col-md-5'),
            col(K('di-b'), W7, [text(K('di-l'), '<ol class="ts-ladder">' + ''.join(f'<li><strong>{f.split(":")[0]}</strong><span>{f.split(": ", 1)[1]}</span></li>' for f in di['facts']) + '</ol>')], 'col-md-7')],
            'tis-r-ts ts-di-s tr-slant', bg='#eef4f0', pad=P(110, 110), label='D · Disciplinary procedures', center=True))
        S.append(contact_sec('D · Contact', bg=None))
    S.append(cta_full())

# ------------------------------------------------------------------ E · MAGAZINE: photo banner, an action bar, a tab per policy
def design_e():
    S.append(split_banner())
    acts = ''.join(f'<li><a href="{u}"' + (' target="_blank" rel="noopener"' if nt(u) else '') + f'><span class="ts-fi"><i class="{ic}" aria-hidden="true"></i></span><strong>{t}</strong><em>{bt} →</em></a></li>' for ic, t, b, u, bt in ACTIONS)
    S.append(sec('quick-actions', '12', [col(K('ab-c'), W12, [text(K('ab-l'), f'<nav aria-label="Forms and quick links"><ul class="ts-actbar">{acts}</ul></nav>', 'ts-actbar-w', a=False)], 'col-md-12')],
                 'tis-r-ts ts-actbar-s', pad=P0, label='E · Action bar (links to the forms)'))
    if TOPIC == 'registration':
        groups = [('Admission Policy', 'Office, process and documents', ['admission-office', 'admission-process', 'required-documents'], ('register', 'enquiry')),
                  ('Payment Policy', 'Instalments and rules', ['fees-and-payment'], ('fees', 'enquiry')),
                  ('Withdrawal Policy', 'Leaving and late admissions', ['withdrawal'], ('enquiry',))]
        panes = []
        for t, sub, ks, fb in groups:
            h = ''.join(f'<div class="ts-tabpart"><h3>{IX[k]["t"]}</h3>{policy_html(k)}</div>' for k in ks)
            h += '<p class="ts-tabbtns">' + ''.join(lnk(PG[f], {'register': 'Register Now', 'enquiry': 'Make an Enquiry', 'fees': 'Request Tuition Fees'}[f], 'ts-doc' + (' ts-doc-p' if n == 0 else '')) for n, f in enumerate(fb)) + '</p>'
            panes.append((t, sub, h))
        S.append(sec('policies', '12', [head(K('po'), 'Our policies', 'Admission, payment and withdrawal', 'Everything families need before applying, as written in our policies.'),
            col(K('po-c'), W12, [anim(tabs(K('po-tabs'), panes, 'tr-tabs ts-form-tabs ts-pol-tabs'))], 'col-md-12', 'tr-tabs-c')], 'tis-r-ts ts-pol-s', pad=P(110, 100), label='E · Policies (Tab addon)'))
        S.append(age_sec('E · Age requirement', bg='#eef4f0', grid=True))
        S.extend(exam_cards_btn('E · Entrance exam', bg='#17426f', dark=True))
        S.append(faq_sec('E · FAQ (Accordion addon)', bg=None, cols2=True))
        S.append(contact_sec('E · Contact'))
    else:
        panes = [(it['t'], '', f'<div class="tr-pane"><div class="tr-pane-i">{rimg(*it["pic"], i > 0)}</div><div class="tr-pane-b"><span class="ts-fi"><i class="{it["ic"]}" aria-hidden="true"></i></span><h3>{it["t"]}</h3>{item_body(it)}' + tip(it['tip']) + '</div></div>')
                 for i, it in enumerate(IT) if it['k'] != 'route-coverage']
        S.append(sec('policies', '12', [head(K('po'), 'Transportation', 'Safety, fees and rules', 'Choose a tab to read each part in full.'),
            col(K('po-c'), W12, [anim(tabs(K('po-tabs'), panes, 'tr-tabs ts-who-tabs ts-adm-tabs'))], 'col-md-12', 'tr-tabs-c')], 'tis-r-ts ts-who-b', pad=P(110, 100), label='E · Transportation (Tab addon)'))
        rc = IX['route-coverage']
        S.append(sec('route-coverage', '5,7', [
            col(K('rc-a'), W5, [text(K('rc-k'), '<p>Route Coverage</p>', 'tis-k'), heading(K('rc-h'), 'Where our buses go', 'h2', 'tis-h', a=True), text(K('rc-t'), item_body(rc) + tip(rc['tip'])),
                                buttons(K('rc-b'), [('Make an Enquiry', PG['enquiry'], 'primary', NEWTAB), ('Call the Office', 'tel:+966126392400', 'outline', False)])], 'col-md-5'),
            col(K('rc-b2'), W7, [lightbox(img('rc-i', rc['pic'], 'ts-map'))], 'col-md-7')], 'tis-r-ts ts-rc-s tis-dark', bg='#17426f', pad=P(110, 110), label='E · Route map', center=True))
        S.append(contact_sec('E · Contact'))
    S.append(cta_full())

# ------------------------------------------------------------------ F · DASHBOARD: hero with form tiles, key figures, flip cards, everything else in an accordion
def design_f():
    tiles = [feature(K(f'ht{i}'), t, u, icon=ic, body=f'<p>{b}</p>', cls='ts-htile', pos='left', btn='', new_tab=nt(u), delay=70 * i) for i, (ic, t, b, u, bt) in enumerate(ACTIONS)]
    S.append(sec('banner', '5,7', [
        col(K('hf-a'), W5, [text(K('bn-k'), '<p>Admissions</p>', 'tis-k'), heading(K('bn-h'), D['title'], 'h1', 'tis-h ts-h1'),
                            text(K('bn-s'), f'<p class="ts-tag">{D["tag"]}</p><p>{D["intro"]}</p>', 'ts-bn-t'), buttons(K('bn-b'), BTNS)], 'col-md-5', 'ts-bn-text'),
        col(K('hf-b'), W7, tiles, 'col-md-7', 'ts-htiles')], 'tis-r-ts ts-banner-split ts-hero-tiles tis-dark', bg='#17426f', pad=P(160, 120), label='F · Banner with form tiles (Feature addons)', center=True))
    S.append(figs())
    if TOPIC == 'registration':
        fl = [IX['admission-process'], IX['required-documents'], IX['fees-and-payment']]
        steps = IX['admission-process']['steps']
        S.append(sec('admission-process', '12', [col(K('ps-c'), W12, [text(K('ps-k'), '<p>How to apply</p>', 'tis-k'), heading(K('ps-h'), 'Five steps to a place at T.I.S.', 'h2', 'tis-h ts-cv-bh')] +
            [anim(text(K(f'ps{i}'), f'<div class="ts-step"><span class="ts-step-n" aria-hidden="true">{i + 1:02d}</span><h3>{t}</h3><p>{b}</p></div>', 'ts-step-w ts-step-long', a=False), 60 * i) for i, (t, b) in enumerate(steps)] +
            [buttons(K('ps-b'), form_buttons('register', 'exam', 'enquiry'), 'tis-bg ts-steps-btns')], 'col-md-12', 'ts-steps ts-steps-6')],
            'tis-r-ts ts-cv ts-cv-bel tr-slant', bg='#eef4f0', pad=P(110, 110), label='F · Admission process (numbered cards)'))
    else:
        fl = [IX['safety'], IX['fees'], IX['discipline']]
        S.append(sec('rules', '12', [col(K('ps-c'), W12, [text(K('ps-k'), '<p>On board</p>', 'tis-k'), heading(K('ps-h'), 'Five rules every rider follows', 'h2', 'tis-h ts-cv-bh')] +
            [anim(text(K(f'ps{i}'), f'<div class="ts-step"><span class="ts-step-n" aria-hidden="true">{i + 1:02d}</span><p>{b}</p></div>', 'ts-step-w', a=False), 60 * i) for i, b in enumerate(IX['rules']['facts'])] +
            [text(K('ps-tip'), tip(IX['rules']['tip'] + ' ' + IX['safety']['tip']), 'ts-tip-w ts-steps-btns')], 'col-md-12', 'ts-steps ts-steps-6')],
            'tis-r-ts ts-cv ts-cv-bel tr-slant', bg='#eef4f0', pad=P(110, 110), label='F · Rules (numbered cards)'))
    cards = []
    for i, it in enumerate(fl):
        front = f'<span class="tr-fi"><i class="{it["ic"]}" aria-hidden="true"></i></span><p class="tr-fk">Good to know</p><h3>{it["t"]}</h3><p class="tr-fh" aria-hidden="true">Hover to read</p>'
        x = flip(K(f'fl{i}'), front, f'<h3>{it["t"]}</h3><p>{it["tip"]}</p>', cls='tr-flip ts-flip', delay=90 * i); x['settings']['height'] = R(320, 320, 340, 300, 340)
        cards.append(col(K(f'flc{i}'), W4, [x], 'col-md-4'))
    S.append(sec('good-to-know-heading', '12', [head(K('gk'), 'Good to know', 'Three things families ask about', 'Turn each card for one key point.')], 'tis-r-ts ts-values-h', pad=P(110, 36), label='F · Good to know: heading'))
    S.append(sec('good-to-know', '4,4,4', cards, 'tis-r-ts tr-flips ts-flips', pad=P(0, 110), label='F · Good to know (Flip Box addons)'))
    if TOPIC == 'registration':
        S.extend(exam_cards_btn('F · Entrance exam', bg='#eef4f0'))
        items = []
        for k, fb in [('admission-office', ('enquiry',)), ('required-documents', ('register',)), ('fees-and-payment', ('fees',)), ('withdrawal', ('enquiry',))]:
            h = policy_html(k) + '<p class="ts-tabbtns">' + ''.join(lnk(PG[f], {'register': 'Register Now', 'enquiry': 'Make an Enquiry', 'fees': 'Request Tuition Fees'}[f], 'ts-doc ts-doc-p') for f in fb) + '</p>'
            items.append((IX[k]['t'], h))
        items.insert(2, ('Age Requirement', age_table()))
        S.append(sec('details', '4,8', [
            col(K('dt-a'), W4, [text(K('dt-k'), '<p>In detail</p>', 'tis-k'), heading(K('dt-h'), 'Our policies in full'), text(K('dt-t'), '<p>Open any topic to read it in full, with the right form one click away.</p>'),
                                img('dt-i', IX['withdrawal']['pic'], 'ts-va-img')], 'col-md-4', 'ts-va-a'),
            col(K('dt-b'), W8, [anim(accordion(K('dt-acc'), items, 'tr-acc ts-acc ts-dt-acc'))], 'col-md-8', 'ts-va-b')], 'tis-r-ts ts-values-c', pad=P(110, 110), label='F · Policies (Accordion addon)'))
        S.append(faq_sec('F · FAQ (Accordion addon)', bg='#eef4f0', cols2=False))
    else:
        items = [(IX[k]['t'], policy_html(k)) for k in ('route-coverage', 'fees', 'discipline')]
        S.append(sec('details', '4,8', [
            col(K('dt-a'), W4, [text(K('dt-k'), '<p>In detail</p>', 'tis-k'), heading(K('dt-h'), 'Routes, fees and discipline'), text(K('dt-t'), '<p>Open any topic to read it in full.</p>'),
                                lightbox(img('dt-i', IX['route-coverage']['pic'], 'ts-map ts-map-s'))], 'col-md-4', 'ts-va-a'),
            col(K('dt-b'), W8, [anim(accordion(K('dt-acc'), items, 'tr-acc ts-acc ts-dt-acc'))], 'col-md-8', 'ts-va-b')], 'tis-r-ts ts-values-c tr-slant', bg='#eef4f0', pad=P(110, 110), label='F · Details (Accordion addon)'))
    S.append(contact_sec('F · Contact', bg=None))
    S.append(cta_full())

# ================================================================== G, H, I: more designs, every form a button that opens in a new tab
FORM_FOR = {'registration': {'admission-office': ('enquiry',), 'admission-process': ('register', 'exam'), 'required-documents': ('register',), 'entrance-exam': ('exam', 'register'), 'fees-and-payment': ('fees', 'enquiry'), 'withdrawal': ('enquiry',)}, 'transportation': {}}[TOPIC]
def item_btns(k, key):
    fb = FORM_FOR.get(k)
    if fb: return [buttons(K(key), form_buttons(*fb))]
    if TOPIC == 'transportation': return [buttons(K(key), [('Make an Enquiry', PG['enquiry'], 'primary', True), ('Call the Office', 'tel:+966126392400', 'outline', False)])]
    return []
def big_cards(prefix, cls):
    return [col(K(f'{prefix}c{i}'), W3, [feature(K(f'{prefix}f{i}'), t, u, icon=ic, body=f'<p>{b}</p>', cls=cls, pos='before', btn=bt, new_tab=nt(u), delay=80 * i)], 'col-md-3')
            for i, (ic, t, b, u, bt) in enumerate(ACTIONS)]

# ------------------------------------------------------------------ G · SPOTLIGHT: a centred banner, four big form cards, then the content in calm blocks
def design_g():
    S.append(sec('banner', '12', [col(K('sg-c'), W12, [text(K('bn-k'), '<p>Admissions</p>', 'tis-k ts-center'), heading(K('bn-h'), D['title'], 'h1', 'tis-h ts-h1 ts-center'),
        text(K('bn-s'), f'<p class="ts-tag">{D["tag"]}</p><p>{D["intro"]}</p>', 'ts-bn-t ts-center ts-narrow')], 'col-md-12', 'ts-spot-c')],
        'tis-r-ts ts-spot', bg='#eef4f0', pad=P(170, 150), label='G · Banner (centred)'))
    S.append(sec('forms', '3,3,3,3', big_cards('fc', 'ts-fbig'), 'tis-r-ts ts-fbig-s', pad=P(0, 90), label='G · Forms (Feature addons, open in a new tab)'))
    if TOPIC == 'registration':
        pr = IX['admission-process']
        S.append(sec('admission-process', '7,5', [
            col(K('pr-a'), W7, [text(K('pr-k'), '<p>How to apply</p>', 'tis-k'), heading(K('pr-h'), pr['t']), text(K('pr-t'), item_body(pr))], 'col-md-7', 'ts-g-txt'),
            col(K('pr-b'), W5, [img('pr-i', pr['pic'], 'ts-g-img'), text(K('pr-tip'), tip(pr['tip']), 'ts-tip-w')] + item_btns('admission-process', 'pr-btn'), 'col-md-5', 'ts-g-side')],
            'tis-r-ts ts-guide ts-g-r', pad=P(100, 150), label='G · Admission process'))
        rd = IX['required-documents']
        S.append(sec('required-documents', '6,6', [
            col(K('rd-a'), W6, [text(K('rd-c'), f'<div class="ts-panel"><p class="ts-bk">Before you apply</p><h3>{rd["t"]}</h3>{item_body(rd)}{tip(rd["tip"])}</div>')], 'col-md-6'),
            col(K('rd-b'), W6, [text(K('rd-c2'), f'<div class="ts-panel ts-panel-navy" id="age-requirement"><p class="ts-bk">Age Requirement</p><h3>Which grade, at which age?</h3>{age_grid()}</div>')], 'col-md-6')],
            'tis-r-ts ts-wd-s tr-slant', bg='#eef4f0', pad=P(110, 110), label='G · Documents and age requirement'))
        S.extend(exam_cards_btn('G · Entrance exam'))
        fp = IX['fees-and-payment']
        S.append(sec('fees-and-payment', '6,6', [
            col(K('fp-a'), W6, [text(K('fp-k'), '<p>Fees</p>', 'tis-k'), heading(K('fp-h'), fp['t']), text(K('fp-t'), f'<p class="tis-lead">{fp["lead"]}</p><p class="ts-sub">Payment Schedule</p><ol class="ts-inst">' + ''.join(f'<li><span>{f.split(":")[0]}</span>{f.split(": ", 1)[1]}</li>' for f in fp['facts']) + '</ol>')] + item_btns('fees-and-payment', 'fp-btn'), 'col-md-6'),
            col(K('fp-b'), W6, [text(K('fp-tip'), tip(fp['tip']), 'ts-tip-w'), anim(accordion(K('fp-acc'), guide_more(fp), 'tr-acc ts-acc'))], 'col-md-6')],
            'tis-r-ts ts-fp-s tr-slant', bg='#eef4f0', pad=P(110, 110), label='G · Tuition fees and payment'))
        wd = IX['withdrawal']
        S.append(sec('withdrawal', '6,6', [
            col(K('wd-a'), W6, [text(K('wd-c1'), f'<div class="ts-panel"><p class="ts-bk">Withdrawal</p><h3>Leaving the school</h3><p>{wd["lead"]}</p>' + tick(wd['facts']) + tip(wd['tip']) + '</div>')], 'col-md-6'),
            col(K('wd-b'), W6, [text(K('wd-c2'), '<div class="ts-panel"><p class="ts-bk">Late Admissions</p><h3>Joining after the year starts</h3><p>Admission after the start of the academic year is considered only under specific conditions:</p>' + tick(wd['late']) + f'<p>{wd["late_note"]}</p></div>')], 'col-md-6')],
            'tis-r-ts ts-wd-s', pad=P(110, 110), label='G · Withdrawal and late admissions'))
        S.append(faq_sec('G · FAQ (Accordion addon)', bg='#eef4f0', cols2=False))
        ao = IX['admission-office']
        S.append(sec('admission-office', '5,7', [
            col(K('ao-a'), W5, [text(K('ao-k'), '<p>Visit us</p>', 'tis-k'), heading(K('ao-h'), ao['t']), text(K('ao-t'), f'<p class="tis-lead">{ao["lead"]}</p>' + tip(ao['tip']) + ao['more'])], 'col-md-5'),
            col(K('ao-b'), W7, [text(K('ao-l'), contact_list(CONTACT), 'ts-contact-w ts-contact-2')], 'col-md-7')], 'tis-r-ts ts-contact-s', pad=P(110, 110), label='G · Admission Office', center=True))
    else:
        for i, k in enumerate(['safety', 'route-coverage', 'rules', 'fees', 'discipline']):
            it = IX[k]; left = i % 2 == 0
            pic = col(K(f'g{i}-p'), W5, [lightbox(img(f'g{i}-i', it['pic'], 'ts-map' if k == 'route-coverage' else 'ts-g-img'))], 'col-md-5', 'ts-g-pic')
            txt = col(K(f'g{i}-t'), W7, [text(K(f'g{i}-k'), f'<p>{D["title"]}</p>', 'tis-k'), heading(K(f'g{i}-h'), it['t']), text(K(f'g{i}-l'), item_body(it)), text(K(f'g{i}-tip'), tip(it['tip']), 'ts-tip-w')]
                      + (item_btns(k, f'g{i}-btn') if k in ('route-coverage', 'fees') else []), 'col-md-7', 'ts-g-txt')
            S.append(sec(k, '5,7' if left else '7,5', [pic, txt] if left else [txt, pic], 'tis-r-ts ts-guide ' + ('ts-g-l' if left else 'ts-g-r') + (' tr-slant' if i % 2 else ''),
                         bg='#eef4f0' if i % 2 else None, pad=P(100, 100), label=f'G · {it["t"]}', center=True))
        S.append(contact_sec('G · Contact', bg=None))
    S.append(cta_full())

# ------------------------------------------------------------------ H · NAVY BAND: photo banner, a navy band of form cards, topic cards, a tab per topic
def design_h():
    S.append(bg_banner())
    S.append(sec('forms-heading', '12', [head(K('fh'), 'Forms', 'Apply, ask or request the fees' if TOPIC == 'registration' else 'Apply for the bus or call us', 'Each button opens the form on its own page, in a new tab.')],
                 'tis-r-ts ts-values-h tis-dark', bg='#17426f', pad=P(100, 36), label='H · Forms: heading'))
    S.append(sec('forms', '3,3,3,3', big_cards('fn', 'ts-fnavy'), 'tis-r-ts ts-fnavy-s tis-dark', bg='#17426f', pad=P(0, 110), label='H · Forms (Feature addons, open in a new tab)'))
    ov = [it for it in IT if it['pic'][2] >= 900][:4]
    S.append(sec('overview-heading', '12', [head(K('ov'), D['title'], 'At a glance', 'Choose a topic to jump to it.')], 'tis-r-ts ts-values-h', pad=P(110, 36), label='H · Overview: heading'))
    S.append(sec('overview', '3,3,3,3', [col(K(f'ov{i}'), W3, [feature(K(f'ovf{i}'), it['t'], '#details', img=it['pic'][0], alt=it['pic'][1], body=f'<p>{SHORT.get(it["k"], it["tip"])}</p>', cls='ts-card ts-ovcard', pos='after', delay=80 * i)], 'col-md-3')
                                         for i, it in enumerate(ov)], 'tis-r-ts ts-pillars ts-ov-s', pad=P(0, 110), label='H · Overview (Feature addons with photos)'))
    panes = []
    for it in IT:
        b = FORM_FOR.get(it['k'], ('enquiry',) if TOPIC == 'transportation' else ())
        bl = {'register': 'Register Now', 'enquiry': 'Make an Enquiry', 'fees': 'Request Tuition Fees', 'exam': 'Entrance Exam'}
        btns = ('<p class="ts-tabbtns">' + ''.join(lnk(PG[f], bl[f], 'ts-doc' + (' ts-doc-p' if n == 0 else '')) for n, f in enumerate(b)) + '</p>') if b else ''
        panes.append((it['t'], '', f'<div class="ts-vt">{item_body(it)}{tip(it["tip"])}{btns}</div>'))
    if TOPIC == 'registration': panes.insert(3, ('Age Requirement', '', f'<div class="ts-vt">{age_table()}</div>'))
    S.append(sec('details', '12', [head(K('dt'), 'In detail', 'Everything in one place', 'Choose a topic to read it in full.'),
        col(K('dt-c'), W12, [anim(tabs(K('dt-tabs'), panes, 'tr-tabs ts-form-tabs ts-pol-tabs'))], 'col-md-12', 'tr-tabs-c')], 'tis-r-ts ts-pol-s tr-slant', bg='#eef4f0', pad=P(110, 110), label='H · Details (Tab addon)'))
    if TOPIC == 'registration':
        S.extend(exam_cards_btn('H · Entrance exam'))
        S.append(faq_sec('H · FAQ (Accordion addon)', bg='#eef4f0', cols2=True))
    else:
        rc = IX['route-coverage']
        S.append(sec('route-coverage', '12', [head(K('rm'), 'Route Coverage', 'Where our buses go', rc['lead']),
            col(K('rm-c'), W12, [lightbox(img('rm-i', rc['pic'], 'ts-map'))], 'col-md-12', 'ts-map-c')], 'tis-r-ts ts-map-s', pad=P(110, 110), label='H · Route map'))
    S.append(contact_sec('H · Contact', bg=None))
    S.append(cta_full())

# ------------------------------------------------------------------ I · SPLIT SCREEN: a label column with the right form button, the text beside it
def design_i():
    S.append(bg_banner())   # full-width photo banner under the see-through header, as on the About pages
    acts = ''.join(f'<li><a href="{u}"' + (' target="_blank" rel="noopener"' if nt(u) else '') + f'><span class="ts-fi"><i class="{ic}" aria-hidden="true"></i></span><strong>{t}</strong><em>{bt} →</em></a></li>' for ic, t, b, u, bt in ACTIONS)
    bar = [col(K('ab-c'), W12, [text(K('ab-l'), f'<nav aria-label="Forms and quick links"><ul class="ts-actbar">{acts}</ul></nav>', 'ts-actbar-w', a=False)], 'col-md-12')]
    if TOPIC == 'registration':
        # under the banner: the page-links box of the About pages; the forms box moves to the middle of the page
        pl = [('admission-office', 'Admission Office'), ('admission-process', 'Admission Process'), ('required-documents', 'Documents'), ('entrance-exam-heading', 'Entrance Exam'),
              ('forms', 'Forms'), ('age-requirement', 'Age Requirement'), ('fees-and-payment', 'Tuition Fees'), ('withdrawal', 'Withdrawal'), ('faq', 'FAQ'), ('contact', 'Contact')]
        lis = ''.join(f'<li><a href="#{a}">{t}</a></li>' for a, t in pl)
        S.append(sec('page-links', '12', [col(K('ch-c'), W12, [text(K('ch-t'), f'<nav aria-label="On this page"><ul class="ts-chapters">{lis}</ul></nav>', 'ts-chap-w', a=False)], 'col-md-12')],
                     'tis-r-ts ts-chap ts-chap-a', pad=P0, label='I · Page links'))
    else:
        S.append(sec('quick-actions', '12', bar, 'tis-r-ts ts-actbar-s', pad=P0, label='I · Action bar (links to the forms, new tab)'))
    order = [it['k'] for it in IT]
    for i, k in enumerate(order):
        it = IX[k]
        if TOPIC == 'registration' and k == 'entrance-exam':
            S.extend(exam_cards_btn('I · Entrance exam', bg='#eef4f0' if i % 2 else None)); continue
        if TOPIC == 'registration' and k == 'fees-and-payment':
            S.append(sec('forms', '12', [head(K('fm'), 'Forms', 'Apply, ask or prepare for the exam', 'Each link opens on its own page, in a new tab.')] + bar,
                         'tis-r-ts ts-actbar-s ts-actbar-mid', pad=P(90, 90), label='I · Forms and entrance exam (links, new tab)'))
            S.append(age_sec('I · Age requirement', bg='#eef4f0' if i % 2 == 0 else None, grid=True))
        left = [text(K(f's{i}-k'), f'<p>{D["title"]}</p>', 'tis-k'),
                heading(K(f's{i}-h'), it['t'])] + item_btns(k, f's{i}-btn')
        right = [text(K(f's{i}-l'), item_body(it)), text(K(f's{i}-tip'), tip(it['tip']), 'ts-tip-w')]
        more = guide_more(it)
        if more and it['k'] != 'admission-office': right = [text(K(f's{i}-l'), item_body(it, full=False)), text(K(f's{i}-tip'), tip(it['tip']), 'ts-tip-w'), anim(accordion(K(f's{i}-acc'), more, 'tr-acc ts-acc'))]
        S.append(sec(k, '4,8', [col(K(f's{i}-a'), W4, left, 'col-md-4', 'ts-split-a'), col(K(f's{i}-b'), W8, right, 'col-md-8', 'ts-split-b')],
                     'tis-r-ts ts-split' + (' tr-slant' if i % 2 else ''), bg='#eef4f0' if i % 2 else None, pad=P(100, 100), label=f'I · {it["t"]}'))
    if TOPIC == 'registration': S.append(faq_sec('I · FAQ (Accordion addon)', bg=None, cols2=False))
    S.append(contact_sec('I · Contact'))
    S.append(cta_full())

{'a': design_a, 'b': design_b, 'c': design_c, 'd': design_d, 'e': design_e, 'f': design_f, 'g': design_g, 'h': design_h, 'i': design_i}[DESIGN]()
for s_ in S:                       # readable section IDs
    if s_.get('id') in NAMES: s_['settings']['id'] = NAMES[s_['id']]
finish(W + '../out/v15' + TOPIC[0] + DESIGN, ['v6.css', 'vr.css', 'v13.css', 'v14.css', 'v15.css'])
