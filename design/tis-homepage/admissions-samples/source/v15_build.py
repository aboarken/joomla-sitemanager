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
def lnk(u, t, cls=''):
    ext = u.startswith('http')
    return f'<a href="{u}"' + (f' class="{cls}"' if cls else '') + (' target="_blank" rel="noopener"' if ext else '') + f'>{t}</a>'
def docbtns(items):  # [(label, url, primary)]
    return '<p class="ts-docs">' + ''.join(lnk(u, f'<i class="fas fa-file-arrow-down" aria-hidden="true"></i>{t}', 'ts-doc' + (' ts-doc-p' if pr else '')) for t, u, pr in items) + '</p>'
def contact_list(items):  # [(icon, title, value, url)]
    return '<ul class="ts-contact">' + ''.join(
        f'<li><a href="{u}"' + (' target="_blank" rel="noopener"' if u.startswith('http') else '') + f'><span class="ts-fi"><i class="{ic}" aria-hidden="true"></i></span><strong>{t}</strong><em>{v}</em></a></li>'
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
          exam='/admissions/registration/entrance-exam', bts='/admissions/registration/back-to-school', faq='/admissions/information/faq')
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
                              ('fas fa-route', 'Routes and schedules', 'Ask the office for details and availability', 'tel:+966126392400'), ('fas fa-pen-to-square', 'Apply for the bus', 'Make an enquiry', PG['enquiry'])]}[TOPIC]

def sec(key, *a, **k):
    s = section(TOPIC[0] + DESIGN + '-' + key, *a, **k); NAMES[s['id']] = key; return s
def img(key, pic, cls, a=True):
    src, alt, w, h = pic; return image(TOPIC[0] + DESIGN + key, src, alt, 'tis-img ' + cls, w, h, a=a)
def K(x): return TOPIC[0] + DESIGN + '-' + x
BTNS = {'registration': [('Apply Now', '#apply', 'primary', False), ('Make an Enquiry', '#apply', 'outline', False)],
        'transportation': [('Call the Office', 'tel:+966126392400', 'primary', False), ('Make an Enquiry', PG['enquiry'], 'outline', False)]}[TOPIC]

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
def links(extra=()):
    lis = ''.join(f'<li><a href="#{k}">{t}</a></li>' for k, t in [(it['k'], it['t'].split(' and ')[0]) for it in IT] + list(extra))
    return sec('page-links', '12', [col(K('ch-c'), W12, [text(K('ch-t'), f'<nav aria-label="On this page"><ul class="ts-chapters">{lis}</ul></nav>', 'ts-chap-w', a=False)], 'col-md-12')],
               'tis-r-ts ts-chap ts-chap-a', pad=P0, label='Page links')
EXTRA_LINKS = {'registration': [('age-requirement', 'Age Requirement'), ('apply', 'Apply'), ('faq', 'FAQ')], 'transportation': [('contact', 'Contact')]}[TOPIC]
def cta_full():
    t = {'registration': 'Discover how Thamer International Schools can support your child’s journey', 'transportation': 'Questions about routes, schedules or availability?'}[TOPIC]
    b = BTNS if TOPIC == 'transportation' else [('Register Now', '#apply', 'primary', False), ('Contact Us', URL['contact'], 'outline', False)]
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
def age_sec(label, bg='#eef4f0', grid=True):
    return sec('age-requirement', '5,7', [
        col(K('ag-a'), W5, [text(K('ag-k'), '<p>Age Requirement</p>', 'tis-k'), heading(K('ag-h'), 'Which grade, at which age?'), text(K('ag-t'), '<p>Use the table to find the right grade for your child. If your child’s current placement is different, the Placement Committee will give its recommendation.</p>' + tip('We recommend that families begin the admission process in February each year.'))], 'col-md-5', 'ts-age-a'),
        col(K('ag-b'), W7, [text(K('ag-l'), age_grid() if grid else age_table(), 'ts-age-l')], 'col-md-7', 'ts-age-b')],
        'tis-r-ts ts-age-s tr-slant', bg=bg, pad=P(110, 110), label=label, center=True)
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
def guide_more(it):
    """what goes in the guide's "More details" accordion"""
    parts = []
    if it.get('notes'): parts.append(('Notes on fees', tick(it['notes'])))
    if it.get('rules'): parts.append(('Re-enrolment rules', tick(it['rules'])))
    if it.get('late'): parts.append(('Late admissions', '<p>Admission after the start of the academic year is considered only under specific conditions:</p>' + tick(it['late']) + f'<p>{it["late_note"]}</p>'))
    if it.get('more'): parts.append(('From the original page', it['more']))
    return parts

# ------------------------------------------------------------------ A · GUIDE: one calm scroll, a split section per topic
def design_a():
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

{'a': design_a, 'b': design_b, 'c': design_c}[DESIGN]()
for s_ in S:                       # readable section IDs
    if s_.get('id') in NAMES: s_['settings']['id'] = NAMES[s_['id']]
finish(W + '../out/v15' + TOPIC[0] + DESIGN, ['v6.css', 'vr.css', 'v13.css', 'v14.css', 'v15.css'])
