"""Policies, Facilities and Services pages: three designs each (A Guide, B Explorer, C Board), built from the sub-menu articles.
usage: v14_build.py <topic: policies|facilities|services> <design: a|b|c>"""
import sys, os, json
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
_ARGS = sys.argv[1:3]
_src = open(W + 'v13_build.py').read().split('\n# page 175: every section gets a readable ID')[0]
_g = {'__name__': 'v14', 'sys': sys, 'os': os}; sys.argv = ['v13_build.py', 'a']; exec(compile(_src, 'v13', 'exec'), _g); globals().update({k: v for k, v in _g.items() if not k.startswith('__')})
S.clear()
TOPIC, DESIGN = _ARGS
A_ = lambda n: f'images/about/about-{n}.jpg'; HM = lambda n: f'images/home/{n}'
def tick(items): return '<ul class="ts-ticks">' + ''.join(f'<li>{i}</li>' for i in items) + '</ul>'
def p(x): return f'<p>{x}</p>'

# ------------------------------------------------------------------ content (from the sub-menu articles only)
T = {}
T['policies'] = dict(
    title='Policies', tag='Safe, fair and clear for every family',
    intro='The rules that keep our campus safe, our days running on time and our community proud of how it looks.',
    banner=(HM('home-6.jpg'), 'A smiling pupil in school uniform saluting beside the Saudi flag', 993, 659),
    figs=[(24, ' h', 'Gates manned by uniformed guards'), (1, ' / month', 'Fire drill, at least'), (90, '%', 'Attendance required'), (10, ' min', 'After this, a late arrival counts as absent')],
    items=[
     dict(k='safety-and-security', t='Safety & Security', ic='fas fa-shield-halved', pic=(HM('slide-11.jpg'), 'Smiling students wearing lanyards giving a thumbs-up in a classroom', 1920, 900),
          lead='Thamer International Schools are committed to providing a safe and secure learning environment for all students. Safety plans cover a wide range of emergencies and are reviewed periodically by the Department of School Safety and Security.',
          facts=['Fire drills at least once a month, at scheduled and unscheduled times', 'All exits, stairways and doors inspected daily', 'Evacuation maps with at least two exit routes in every room', 'Students with specific needs supported by a staff member or student buddy'],
          more=p('After evacuating the building, students and staff assemble at designated areas and remain there until the “all clear” is announced. Attendance rosters are used to confirm that all students are safely accounted for.') + p('Teachers, administrators and staff are trained and familiar with the school’s fire protection systems, including the locations of fire alarm pull stations and sprinkler systems. Families are encouraged to discuss and practise emergency plans together at home.')),
     dict(k='parents-access', t='Parents’ Access', ic='fas fa-id-card', pic=(A_(48), 'The shaded green stadium on the school campus', 1500, 999),
          lead='To ensure the security of the schools’ campuses, access for parents and visitors is limited during instructional time.',
          facts=['Main gates manned by uniformed guards 24 hours a day', 'Visitor access limited during lessons', 'School sticker on the upper right of the car windshield'],
          more=p('All parents must put the school sticker on the upper right side of the windshield of the car.')),
     dict(k='arrival-and-dismissal', t='Arrival & Dismissal', ic='fas fa-clock', pic=(A_(53), 'Girls in school uniform chatting on a bench in the school garden', 1500, 999),
          lead='We have a strict policy on arrival and dismissal. It applies to the normal school day and to any time students are in the school’s care, including special events and sports events outside the schools.',
          facts=['Parents make sure children arrive and are collected on time', 'Only people registered in our files may collect a child', 'Early dismissal needs a permission slip from the Head of School’s office', 'Late collections go to designated waiting areas when the school is told'],
          more=p('The schools will not be responsible for students who are half an hour late after the assigned dismissal times. In an emergency where parents will be late, the schools must be notified.') + p('Parents provide the details and contact numbers of everyone who brings or collects their children, and keep this information up to date. Students are not taken from classes early without a very valid reason and supporting documents.')),
     dict(k='attendance-and-lateness', t='Attendance & Lateness', ic='fas fa-calendar-check', pic=(HM('home-3.jpg'), 'Boys working together on a project at a classroom table', 990, 655),
          lead='T.I.S. puts high priority on attendance. A consistent routine of study and participation is the best way to build a strong academic record. At least 90% attendance throughout the school year is obligatory.',
          facts=['A written excuse after more than two consecutive days of absence', 'Late within the first 5 minutes; after 10 minutes recorded as absent', 'First-period latecomers need a slip from the Head of School’s office', 'Medical appointments: written notice at least one day before'],
          more=p('Parents are asked to make holiday travel arrangements so that children attend every school day and return rested and ready to learn. T.I.S. does not support holidays that result in absence from school.') + p('Weekly exams: after a valid absence, a make-up exam is set on the Thursday after school of the second week. Final exams are never given before the scheduled date, and a missed final exam without a make-up receives 5/20.')),
     dict(k='uniform-and-appearance', t='Uniform & Appearance', ic='fas fa-shirt', pic=(A_(52), 'Young pupils in yellow uniforms smiling in a school corridor', 1500, 1000),
          lead='The school uniform is the pride of every learner and must always be clean and clearly marked. Students wear it daily, and the P.E. uniform on P.E. days.',
          facts=['Closed black or navy shoes with white socks', 'No shorts, Bermudas, jeans or short skirts', 'Girls’ hair tied; boys’ hair short and neat; no make-up or nail varnish', 'Mobiles: not allowed in Primary; collected by floor supervisors in Middle and Senior'],
          more=p('Uniforms and P.E. uniforms are available at the school uniform shop.') + p('Girls may wear one stud per ear; both boys and girls may wear a wristwatch. Valuables such as expensive watches, jewellery, tablets and large sums of money should be left at home.'))])
T['facilities'] = dict(
    title='Facilities', tag='Spaces to read, build, discover and play',
    intro='Libraries, labs, gymnasiums and a green stadium: purpose-built spaces where learning continues well beyond the classroom.',
    banner=(A_(48), 'The shaded green stadium with its artificial grass pitch', 1500, 999),
    figs=[(8, '', 'Computer labs'), (26, '', 'Computers in each lab'), (6, '', 'Science labs, Cambridge certified'), (5, '', 'Gymnasiums')],
    items=[
     dict(k='library', t='Library', ic='fas fa-book-open-reader', pic=(A_(41), 'Pupils reading at long tables in the school library', 1500, 999),
          lead='A great deal of emphasis is placed on reading. The library supports the instructional programme by encouraging supplemental reading in both Arabic and English.',
          facts=['English, Arabic and Islamic books, the Holy Quran and encyclopedias', 'Dictionaries, thesauruses and globes', 'A professional librarian always present', 'Documentaries and films to build speaking and listening'],
          more=p('“If we encounter a man of rare intellect, we should ask him what books he reads.” – Ralph Waldo Emerson') + p('Encyclopedias and reference materials are used for research reports in class, and students prepare reports and class discussions on the characters and themes of the films they watch.')),
     dict(k='computer-labs', t='Computer Labs', ic='fas fa-computer', pic=(A_(43), 'Pupils working at computers in a school computer lab', 1500, 1000),
          lead='Technology has become an integral part of education, and ICT is one of the most essential subjects taught at T.I.S. Eight well-equipped labs serve every stage.',
          facts=['8 computer labs with 26 computers each', 'A data show in every lab', 'Virtual Reality, Robotics and Gaming laboratories', 'Weekly lab time from KG2 and Grades 1 to 3'],
          more=p('One lab is in the Lower Primary School (KG2 every week, KG1 every other week) and one in the Upper Primary School (Grades 1, 2 and 3 weekly). Two labs are in the Middle School Girls section, two in the Middle School Boys section, and one each in the Senior School Girls and Boys sections.')),
     dict(k='science-labs', t='Science Labs', ic='fas fa-flask', pic=(A_(51), 'Science teachers in white lab coats in a school laboratory', 1500, 1060),
          lead='Science labs where students experiment and explore: six educational labs, three in the boys’ section and three in the girls’ section, all certified by the Cambridge Examinations Board.',
          facts=['Science Lab for Grades 1 to 5', 'Physics Lab with oscilloscopes and a Van de Graaff generator', 'Biology Lab for up to 25 students, with digital microscopes', 'Chemistry Lab with a smart board and a fume hood'],
          more=p('Every lab takes safety seriously, with a fire extinguisher, a fire blanket, a safety shower and safety signs. The Chemistry Lab adds safety goggles, lab coats, gloves and a first aid kit.')),
     dict(k='gymnasiums', t='Gymnasiums', ic='fas fa-dumbbell', pic=(A_(49), 'Girls exercising on step platforms in a gymnasium', 1500, 1000),
          lead='Gym halls are very well equipped with the latest sports equipment for all ages, to build body fitness and muscle strength. Our motto: sound bodies have sound minds.',
          facts=['5 fully equipped gymnasiums', 'An aerobics area in the girls’ section', 'A playing area for Upper Primary and KG', 'Open in P.E. classes and for the Thursday club'],
          more=p('One gymnasium is in the boys’ section and another, with an aerobics area, in the girls’ section. A small, well-equipped playing area for Upper Primary and KG students is also in the girls’ section.')),
     dict(k='courts', t='Green Stadium & Courts', ic='fas fa-futbol', pic=(A_(47), 'The boys’ football team lined up on the green stadium pitch', 1500, 1125),
          lead='Student safety is our main concern: the green playground is covered with safe manufactured grass, shaded with umbrellas in the morning and floodlit for evening matches.',
          facts=['Football matches, gymnastics and athletics', 'Courts for basketball, badminton and volleyball', 'Shaded in the morning', 'Floodlit for evening matches'],
          more=p('The stadium is designed to host football matches and professional gymnastics and athletic activities.'))])
T['services'] = dict(
    title='Services', tag='Care, guidance and everyday support',
    intro='From health and wellbeing to healthy snacks, university advice and the school store: the services that support every student and family.',
    banner=(HM('slide-10.jpg'), 'Boys in traditional dress smiling together at a school celebration', 1920, 900),
    figs=[(2, '', 'Clinic staff: a full-time doctor and a nurse'), (3, '', 'Uniforms across the sub-schools'), (3, ' days', 'To exchange uniform items'), (5, ' min', 'Canteens stop selling before dismissal')],
    items=[
     dict(k='counseling', t='Counselling', ic='fas fa-hand-holding-heart', pic=(A_(53), 'Girls in school uniform chatting on a bench in the school garden', 1500, 999),
          lead='Our Social Workers provide social and emotional guidance and counselling to students and their families, helping students build social skills and settle into school life.',
          facts=['Referral by teachers, parents, administration or the student', 'Needs assessed and follow-up coordinated', 'Guidance for parents and teachers', 'Happy to take your call or arrange a meeting'],
          more=p('Upon referral, the Social Worker assesses the needs of the student and takes whatever action is deemed necessary, coordinating follow-up on any recommended action.')),
     dict(k='clinic', t='Clinic', ic='fas fa-stethoscope', pic=(A_(56), 'The school doctor and nurse with a pupil in the school clinic', 1500, 1000),
          lead='Health first. A full-time school doctor and a school nurse run the clinic, with a focus on preventive, curative and educational care.',
          facts=['A health file kept for every student', 'A health status update each school year', 'Class visits and assemblies on hygiene', 'Keep children home with fever, a constant cough or lice'],
          more=p('Please keep your child at home if he or she has a fever or has had one in the previous 24 hours, a heavy nasal discharge, a constant cough, symptoms of a possible communicable disease (sniffles, reddened eyes, sore throat, headache and abdominal pain plus fever) or lice.')),
     dict(k='canteens', t='Canteens', ic='fas fa-apple-whole', pic=(A_(55), 'Pupils at the counter of the school canteen', 1500, 999),
          lead='A well-fed child is always an attentive person, so our canteens offer healthy snacks and drinks.',
          facts=['Open 7:30 a.m. to 2:55 p.m., at break times only', 'No purchases during class, including P.E. and Gym', 'Duty teachers keep the queue moving', 'Sales stop 5 minutes before dismissal'],
          more=p('If you send food from home, choose something healthy in a container marked with your child’s name, and drinks in containers other than glass. Students may drink water in lessons, so please send a personal plastic water bottle.')),
     dict(k='university-advising', t='University Advising', ic='fas fa-graduation-cap', pic=(HM('slide-11.jpg'), 'Smiling students wearing lanyards giving a thumbs-up in a classroom', 1920, 900),
          lead='High school is a transitional phase as students become more independent. Our High School Advisor helps every student plan ahead and achieve more.',
          facts=['Academic planning, including adding and dropping courses', 'Choosing majors and careers', 'Orientations by universities across the Middle East, Europe, the USA and beyond', 'Individual and small-group counselling'],
          more=p('The High School Advisor stays up to date with university requirements in different countries, majors and entrance exams by attending regular workshops.')),
     dict(k='store', t='School Store', ic='fas fa-bag-shopping', pic=(HM('home-1.jpg'), 'A smiling pupil in costume at a school celebration', 1055, 685),
          lead='The Uniform Shop and Book Store supply uniforms and books for every stage. Three uniforms across the sub-schools, first designed in 2000, keep our students proud and smart.',
          facts=['Open Sunday to Thursday, 8:00 a.m. to 2:30 p.m.', 'Payment: cash only', 'Uniform exchanges within 3 days, in original packaging with the invoice', 'Book lists sent by email at the start of every year'],
          more=p('Books can be exchanged within 3 days with the original receipt if there is a defect; no refunds are given once books are purchased. KG students receive their books from their class teachers.') + p('Book Store Department: +966-12-6971865, ext. 116.') + '<p><a class="tr-more" href="https://bookings.tis.edu.sa/" target="_blank" rel="noopener">Order online</a></p>')])

EXTRA = {'safety-and-security': ('Monthly fire drills', 'Practise at home: drills are a model for safety at home, and families are encouraged to discuss and practise emergency plans together.', []), 'parents-access': ('Gates guarded 24/7', 'Collecting your child? Only people registered in our files may collect a child, and an early pick-up needs an Early Dismissal Permission Slip from the Head of School’s office.', ['Uniformed guards', 'Car windshield sticker', 'Limited visits in lesson time']), 'arrival-and-dismissal': ('Registered pick-up only', 'Running late? Let the school know. Children collected late are cared for in designated waiting areas.', []), 'attendance-and-lateness': ('90% minimum attendance', 'Plan ahead: please make medical and dental appointments after school hours whenever possible.', []), 'uniform-and-appearance': ('Closed shoes, white socks', 'Need a uniform? School and P.E. uniforms are available at the school uniform shop.', []), 'library': ('Arabic and English', 'Students watch documentaries and films with suitable themes, then discuss the characters and themes in class to build speaking and listening skills.', ['English books', 'Arabic books', 'Islamic books', 'Holy Quran', 'Encyclopedias', 'Dictionaries', 'Thesauruses', 'Globes']), 'computer-labs': ('8 labs · 26 computers each', 'Every lab has a data show to help teachers guide and teach students.', ['Lower Primary', 'Upper Primary', 'Middle School Girls ×2', 'Middle School Boys ×2', 'Senior Girls', 'Senior Boys']), 'science-labs': ('6 labs, Cambridge certified', 'Safety first: every lab has a fire extinguisher, a fire blanket, a safety shower and safety signs.', ['Science Lab', 'Physics Lab', 'Biology Lab', 'Chemistry Lab']), 'gymnasiums': ('5 fully equipped gyms', 'Our motto: sound bodies have sound minds.', ['Boys’ gym', 'Girls’ gym and aerobics area', 'Upper Primary and KG play area', 'Thursday club']), 'courts': ('Shaded by day, floodlit at night', 'Designed for safety: the playground is covered with safe manufactured grass designed for students.', ['Football', 'Soccer', 'Basketball', 'Badminton', 'Volleyball', 'Gymnastics', 'Athletics']), 'counseling': ('Self-referral welcome', 'We will be more than happy to get your call or arrange a meeting with you.', ['Social skills', 'Settling into school', 'Support for parents', 'Support for teachers']), 'clinic': ('Full-time doctor and nurse', 'Each school year, parents fill out a health status update so your child’s health file stays current.', ['Fever in the last 24 hours', 'Heavy nasal discharge', 'Constant cough', 'Signs of a communicable disease', 'Lice']), 'canteens': ('7:30 a.m. – 2:55 p.m.', 'Please pack a personal plastic water bottle: students may drink water in lessons without leaving the classroom.', ['Healthy snacks', 'Healthy drinks', 'Break times only', 'No glass containers']), 'university-advising': ('Middle East · Europe · USA', 'The High School Advisor attends regular workshops to stay up to date with university requirements, majors and entrance exams.', ['Academic planning', 'Choosing majors', 'Career planning', 'University orientations', 'Small-group counselling']), 'store': ('Sun–Thu, 8:00 a.m. – 2:30 p.m.', 'Order online at bookings.tis.edu.sa, or contact the Book Store Department on +966-12-6971865, ext. 116.', ['Uniform Shop', 'Book Store', 'Cash only', '3-day exchanges'])}
D = T[TOPIC]; IT = D['items']; NAMES = {}
for _it in IT: _it['stat'], _it['tip'], _it['chips'] = EXTRA[_it['k']]
def sec(key, *a, **k):
    s = section(TOPIC[0] + DESIGN + '-' + key, *a, **k); NAMES[s['id']] = key; return s
def img(key, pic, cls, a=True):
    src, alt, w, h = pic; return image(TOPIC[0] + DESIGN + key, src, alt, 'tis-img ' + cls, w, h, a=a)
def K(x): return TOPIC[0] + DESIGN + '-' + x
def bg_banner(extra_cls=''):
    src, alt, w, h = D['banner']
    s = sec('banner', '12', [col(K('bn-c'), W12, [text(K('bn-k'), '<p>About Us</p>', 'tis-k'), heading(K('bn-h'), D['title'], 'h1', 'tis-h ts-h1'),
            text(K('bn-s'), f'<p class="ts-tag">{D["tag"]}</p><p>{D["intro"]}</p>', 'ts-bn-t'), buttons(K('bn-b'), BTN_JOIN)], 'col-md-12', 'ts-bn-c')],
            'tis-r-ts ts-banner tis-dark ts-a ' + extra_cls, pad=P(170, 130), label='Banner')
    return bgimg(s, src)
def links():
    lis = ''.join(f'<li><a href="#{it["k"]}">{it["t"]}</a></li>' for it in IT)
    return sec('page-links', '12', [col(K('ch-c'), W12, [text(K('ch-t'), f'<nav aria-label="On this page"><ul class="ts-chapters">{lis}</ul></nav>', 'ts-chap-w', a=False)], 'col-md-12')],
               'tis-r-ts ts-chap ts-chap-a', pad=P0, label='Page links')
def cta_full():
    return sec('join-our-community', '7,5', [
        col(K('ct-a'), W7, [text(K('ct-k'), '<p>Join Our Community</p>', 'tis-k'), heading(K('ct-h'), 'Discover how Thamer International Schools can support your child’s journey', 'h2', 'tis-h ts-ctaf-h'), buttons(K('ct-b'), BTN_JOIN)], 'col-md-7', 'ts-ctaf-text'),
        col(K('ct-b2'), W5, [img('ct-i', (HM('slide-3.jpg'), 'A smiling young girl in glasses with colourful twisted ribbons in her hair', 1920, 900), 'ts-ctaf-img')], 'col-md-5', 'ts-ctaf-pic')],
        'tis-r-ts ts-cta-full tis-dark', bg='#17426f', pad=P(110, 70), label='Join our community', center=True)
def figs(cls='ts-figs'):
    s = figbar(K('figs'), D['figs'], cls, 'Key figures'); NAMES[s['id']] = 'key-figures'
    for a in json.loads(json.dumps(s))['columns'][0]['addons']: pass
    return s

# ------------------------------------------------------------------ extra designed sections for the A pages (Thamer Schools style)
X = {
 'policies': dict(
   cards=[('fas fa-shield-halved', 'Safe campus', 'Safety plans cover a wide range of emergencies and are reviewed periodically. Fire drills run at least once a month, at scheduled and unscheduled times, and every room shows two exit routes.'),
          ('fas fa-user-shield', 'Secure gates', 'Main gates are manned by uniformed guards 24 hours a day. Visitor access is limited during lessons, and every family car carries the school sticker on its windshield.'),
          ('fas fa-clock', 'Every day on time', 'Students arrive before lessons begin and are collected on time. Only people registered in our files may collect a child, and early pick-ups need a permission slip.'),
          ('fas fa-shirt', 'Proud to wear it', 'The uniform is the pride of every learner: clean, smart and clearly marked. Closed black or navy shoes and white socks complete the look every school day.')],
   quote=('Safe, fair and clear for every family', 'Our policies keep every student safe, every day running on time and our whole community proud of how it looks.', (HM('slide-26.jpg'), 'Young pupils in yellow uniforms smiling in a corridor decorated with a jungle mural', 1920, 900)),
   steps_k='At a glance', steps_h='Six rules every family should know',
   steps=['Arrive before lessons begin and be collected on time.', 'At least 90% attendance across the school year.', 'A written excuse after more than two days of absence.',
          'Closed black or navy shoes with white socks every day.', 'Mobiles collected by floor supervisors in Middle and Senior School.', 'Only people registered in our files may collect a child.']),
 'facilities': dict(
   cards=[('fas fa-computer', '8 computer labs', 'Every lab has 26 computers and a data show to help teachers guide each lesson. Labs serve every stage, from KG2 and Grades 1 to 3 up to the Senior School.'),
          ('fas fa-flask', '6 science labs', 'Three labs for boys and three for girls, all certified by the Cambridge Examinations Board: Science, Physics, Biology and Chemistry.'),
          ('fas fa-dumbbell', '5 gymnasiums', 'Fully equipped halls with the latest sports equipment, an aerobics area in the girls’ section, and a play area for Upper Primary and KG.'),
          ('fas fa-vr-cardboard', 'VR, Robotics and Gaming', 'State-of-the-art laboratories offer immersive, technology-enhanced learning that supports innovation, creativity and future-ready skills.')],
   quote=('“If we encounter a man of rare intellect, we should ask him what books he reads.”', 'Ralph Waldo Emerson', (HM('slide-23.jpg'), 'Girls reading together at a table in the school library', 1920, 900)),
   gallery=[(A_(41), 'Pupils reading at long tables in the school library', 1500, 999), (A_(44), 'A computer lab with rows of computers and colourful wall displays', 1500, 999),
            (A_(45), 'Pupils wearing virtual reality headsets around a table', 1500, 1000), (A_(46), 'Girls building a robotics project in the innovation lab', 1500, 1000),
            (A_(50), 'A colourful indoor play area with mats and tunnels', 1500, 1000), (A_(49), 'Girls exercising on step platforms in a gymnasium', 1500, 1000),
            (A_(48), 'The shaded green stadium with its artificial grass pitch', 1500, 999), (A_(47), 'The boys’ football team lined up on the green stadium pitch', 1500, 1125)],
   steps_k='At a glance', steps_h='Six facts about our campus',
   steps=['8 computer labs, with 26 computers in each.', '6 science labs, all certified by Cambridge.', '5 fully equipped gymnasiums and an aerobics area.',
          'A professional librarian always in the library.', 'Virtual Reality, Robotics and Gaming laboratories.', 'A shaded stadium, floodlit for evening matches.']),
 'services': dict(
   cards=[('fas fa-hand-holding-heart', 'Wellbeing', 'Social Workers guide students and families, from building social skills to settling into school. Students can be referred or ask to see a Social Worker themselves.'),
          ('fas fa-stethoscope', 'Health', 'A full-time doctor and nurse run the clinic, focusing on preventive, curative and educational care, with a health file kept for every student.'),
          ('fas fa-apple-whole', 'Nutrition', 'Healthy snacks and drinks are served at break times between 7:30 a.m. and 2:55 p.m., with duty teachers keeping the queue moving.'),
          ('fas fa-graduation-cap', 'Future', 'The High School Advisor helps with courses, majors and careers, and arranges orientations by universities across the Middle East, Europe and the USA.')],
   quote=('“A well-fed child is always an attentive person.”', 'That is why our canteens offer healthy snacks and drinks every day.', (A_(54), 'Pupils choosing snacks in the school canteen', 1500, 1000)),
   steps_k='Good to know', steps_h='Six things that help every day',
   steps=['Keep your child home with a fever in the last 24 hours.', 'Send a personal plastic water bottle, never glass.', 'Fill out the health status update each school year.',
          'Students can ask to see a Social Worker themselves.', 'The store is open Sunday to Thursday, 8:00 a.m. to 2:30 p.m.', 'Uniform items can be exchanged within 3 days with the invoice.'],
   contact=[('fas fa-phone', 'Book Store', '+966-12-6971865, ext. 116', 'tel:+966126971865'), ('fas fa-cart-shopping', 'Order online', 'bookings.tis.edu.sa', 'https://bookings.tis.edu.sa/'),
            ('fas fa-comments', 'Social Workers', 'Call us or arrange a meeting', URL['contact'])])}
def cards_sec(name, label):
    cs = X[TOPIC]['cards']
    return sec(name, '3,3,3,3', [col(K(f'pc{i}'), W3, [feature(K(f'pf{i}'), t, '', icon=ic, body=f'<p>{b}</p>', cls='ts-card', pos='before', delay=90 * i)], 'col-md-3') for i, (ic, t, b) in enumerate(cs)],
               'tis-r-ts ts-pillars', pad=P(90, 100), label=label)
def quote_sec(name, label):
    q, by, pic = X[TOPIC]['quote']
    html = f'<blockquote class="ts-quote"><p>{q}</p><footer>{by}</footer></blockquote>'
    return sec(name, '6,6', [col(K('qu-a'), W6, [text(K('qu-t'), html, 'ts-quote-w ts-quote-l')], 'col-md-6', 'ts-bn-text'),
                             col(K('qu-b'), W6, [img('qu-i', pic, 'ts-bn-photo')], 'col-md-6', 'ts-bn-pic')],
               'tis-r-ts ts-banner-split ts-quote-split ts-q-after-tint tis-dark', bg='#17426f', pad=P(150, 140), label=label, center=True)
def steps_sec(name, label):
    x = X[TOPIC]
    return sec(name, '12', [col(K('st-c'), W12, [text(K('st-k'), f'<p>{x["steps_k"]}</p>', 'tis-k'), heading(K('st-h'), x['steps_h'], 'h3', 'tis-h ts-cv-bh')] +
        [anim(text(K(f'st{i}'), f'<div class="ts-step"><span class="ts-step-n" aria-hidden="true">{i + 1:02d}</span><p>{b}</p></div>', 'ts-step-w', a=False), 70 * (i % 3)) for i, b in enumerate(x['steps'])],
        'col-md-12', 'ts-steps ts-steps-6')], 'tis-r-ts ts-cv ts-cv-bel tr-slant', bg='#eef4f0', pad=P(110, 110), label=label)
def gallery_sec(name, label):
    g = X[TOPIC]['gallery']
    return sec(name, '12', [head(K('ga'), 'Take a look around', 'Our campus in pictures', 'Select any photo to view it larger.'),
        col(K('ga-c'), W12, [lightbox(anim(img(f'ga{i}', pc, 'ts-gal'), 60 * (i % 4))) for i, pc in enumerate(g)], 'col-md-12', 'ts-gallery')],
        'tis-r-ts ts-gal-s', pad=P(110, 110), label=label)
def contact_sec(name, label):
    cs = X[TOPIC]['contact']
    lis = ''.join(f'<li><a href="{u}"' + (' target="_blank" rel="noopener"' if u.startswith('http') else '') + f'><span class="ts-fi"><i class="{ic}" aria-hidden="true"></i></span><strong>{t}</strong><em>{v}</em></a></li>' for ic, t, v, u in cs)
    return sec(name, '12', [col(K('cn-c'), W12, [text(K('cn-k'), '<p>Get in touch</p>', 'tis-k'), heading(K('cn-h'), 'We are here to help', 'h3', 'tis-h'),
        text(K('cn-l'), f'<ul class="ts-contact">{lis}</ul>', 'ts-contact-w')], 'col-md-12', 'ts-contact-c')], 'tis-r-ts ts-contact-s', bg='#eef4f0', pad=P(10, 110), label=label)

# ------------------------------------------------------------------ A · GUIDE: one calm scroll, a split section per sub-page
def design_a():
    S.append(bg_banner()); S.append(links())
    S.append(cards_sec({'policies': 'our-commitments', 'facilities': 'at-a-glance', 'services': 'how-we-support-you'}[TOPIC], 'A · Cards'))
    for i, it in enumerate(IT):
        if i == 2: S.append(quote_sec({'policies': 'our-promise', 'facilities': 'a-love-of-reading', 'services': 'health-first'}[TOPIC], 'A · Quote band'))
        left = i % 2 == 0
        pic = col(K(f'g{i}-p'), W5, [img(f'g{i}-i', it['pic'], 'ts-g-img'), text(K(f'g{i}-n'), f'<p class="ts-g-num">{i + 1:02d}</p>', 'ts-g-numw', a=False)], 'col-md-5', 'ts-g-pic')
        chips = ('<ul class="ts-chips">' + ''.join(f'<li>{c}</li>' for c in it['chips']) + '</ul>') if it['chips'] else ''
        txt = col(K(f'g{i}-t'), W7, [text(K(f'g{i}-k'), f'<p>{D["title"]}</p>', 'tis-k'), heading(K(f'g{i}-h'), it['t']),
                  *([] if TOPIC == 'policies' else [text(K(f'g{i}-st'), f'<p class="ts-stat"><i class="{it["ic"]}" aria-hidden="true"></i>{it["stat"]}</p>', 'ts-stat-w', a=False)]),
                  text(K(f'g{i}-l'), f'<p class="tis-lead">{it["lead"]}</p>' + tick(it['facts']) + chips),
                  text(K(f'g{i}-tip'), f'<p class="ts-tip"><span>Good to know</span>{it["tip"]}</p>', 'ts-tip-w'),
                  anim(accordion(K(f'g{i}-acc'), [('More details', it['more'])], 'tr-acc ts-acc ts-g-more'))], 'col-md-7', 'ts-g-txt')
        S.append(sec(it['k'], '5,7' if left else '7,5', [pic, txt] if left else [txt, pic], 'tis-r-ts ts-guide ' + ('ts-g-l' if left else 'ts-g-r') + (' tr-slant' if i % 2 else ''),
                     bg='#eef4f0' if i % 2 else None, pad=P(110, 100), label=f'A · {it["t"]}', center=True))
    if TOPIC == 'facilities': S.append(gallery_sec('take-a-look-around', 'A · Gallery'))
    S.append(steps_sec({'policies': 'at-a-glance-rules', 'facilities': 'at-a-glance-facts', 'services': 'good-to-know'}[TOPIC], 'A · Numbered cards'))
    if TOPIC == 'services': S.append(contact_sec('get-in-touch', 'A · Contact'))
    S.append(cta_full())

# ------------------------------------------------------------------ B · EXPLORER: tabs per sub-page, flip cards, questions
def design_b():
    src, alt, w, h = D['banner']
    S.append(sec('banner', '6,6', [
        col(K('bn-a'), W6, [text(K('bn-k'), '<p>About Us</p>', 'tis-k'), heading(K('bn-h'), D['title'], 'h1', 'tis-h ts-h1'),
                            text(K('bn-s'), f'<p class="ts-tag">{D["tag"]}</p><p>{D["intro"]}</p>', 'ts-bn-t'), buttons(K('bn-b'), BTN_JOIN)], 'col-md-6', 'ts-bn-text'),
        col(K('bn-b2'), W6, [image(K('bn-i'), src, alt, 'tis-img ts-bn-photo', w, h)], 'col-md-6', 'ts-bn-pic')],
        'tis-r-ts ts-banner-split tis-dark', bg='#17426f', pad=P(150, 120), label='Banner', center=True))
    S.append(figs())
    panes = [(it['t'], '', f'<div class="tr-pane"><div class="tr-pane-i">{rimg(*it["pic"], i > 0)}</div><div class="tr-pane-b"><span class="ts-fi"><i class="{it["ic"]}" aria-hidden="true"></i></span><h3>{it["t"]}</h3><p>{it["lead"]}</p>{tick(it["facts"][:3])}</div></div>')
             for i, it in enumerate(IT)]
    S.append(sec('explore', '12', [head(K('ex'), D['title'], 'Explore each area', 'Choose a tab to see the essentials at a glance.'),
        col(K('ex-c'), W12, [anim(tabs(K('ex-tabs'), panes, 'tr-tabs ts-who-tabs'))], 'col-md-12', 'tr-tabs-c')], 'tis-r-ts ts-who-b', pad=P(110, 90), label='B · Explore (Tab addon)'))
    fl = IT[:3]; cards = []
    for i, it in enumerate(fl):
        front = f'<span class="tr-fi"><i class="{it["ic"]}" aria-hidden="true"></i></span><p class="tr-fk">Good to know</p><h3>{it["t"]}</h3><p class="tr-fh" aria-hidden="true">Hover to read</p>'
        back = f'<h3>{it["t"]}</h3><p>{it["facts"][-1]}.</p>'
        x = flip(K(f'fl{i}'), front, back, cls='tr-flip ts-flip', delay=90 * i); x['settings']['height'] = R(320, 320, 340, 300, 340)
        cards.append(col(K(f'flc{i}'), W4, [x], 'col-md-4'))
    S.append(sec('good-to-know-heading', '12', [head(K('gk'), 'Good to know', 'Quick facts families ask about', 'Turn each card for one key point.')], 'tis-r-ts ts-values-h', bg='#eef4f0', pad=P(110, 36), label='B · Good to know: heading'))
    S.append(sec('good-to-know', '4,4,4', cards, 'tis-r-ts tr-flips ts-flips', bg='#eef4f0', pad=P(0, 110), label='B · Good to know (Flip Box addons)'))
    S.append(sec('details', '12', [head(K('dt'), 'In detail', 'Everything in one place', 'Open any topic to read more.'),
        col(K('dt-c'), W12, [anim(accordion(K('dt-acc'), [(it['t'], f'<p>{it["lead"]}</p>' + tick(it['facts']) + it['more']) for it in IT], 'tr-acc ts-acc ts-dt-acc'))], 'col-md-12', 'ts-dt')],
        'tis-r-ts ts-details', pad=P(110, 110), label='B · In detail (Accordion addon)'))
    S.append(cta_full())

# ------------------------------------------------------------------ C · BOARD: fanned photos, bento tiles, vertical tabs
def design_c():
    pics = [it['pic'] for it in IT][:3]
    S.append(sec('banner', '6,6', [
        col(K('bn-a'), W6, [text(K('bn-k'), '<p>About Us</p>', 'tis-k'), heading(K('bn-h'), D['title'], 'h1', 'tis-h ts-h1'),
                            text(K('bn-s'), f'<p class="ts-tag">{D["tag"]}</p><p>{D["intro"]}</p>', 'ts-bn-t'), buttons(K('bn-b'), BTN_JOIN)], 'col-md-6', 'ts-bn-text'),
        col(K('bn-b2'), W6, [img(f'bn-{n}', pc, f'ts-fan ts-fan{n + 1}', a=False) for n, pc in enumerate(pics)], 'col-md-6', 'ts-fan-c')],
        'tis-r-ts ts-banner-fan', bg='#eef4f0', pad=P(160, 110), label='C · Banner (three photos)', center=True))
    tiles = [text(K('bt-intro'), f'<p class="ts-bk">{D["title"]}</p><h2>{D["tag"]}</h2><p>{D["intro"]}</p>', 'ts-bento-t ts-bt-navy')]
    for i, it in enumerate(IT):
        tiles.append(anim(text(K(f'bt{i}'), f'<span class="ts-fi"><i class="{it["ic"]}" aria-hidden="true"></i></span><h3>{it["t"]}</h3><p>{it["facts"][0]}.</p>', f'ts-bento-t ts-bt-{i % 4}', a=False), 80 * i))
    tiles.insert(2, img('bt-p1', IT[0]['pic'], 'ts-bento-p ts-bp1')); tiles.insert(5, img('bt-p2', IT[-1]['pic'], 'ts-bento-p ts-bp2'))
    S.append(sec('at-a-glance', '12', [col(K('bg-c'), W12, tiles, 'col-md-12', 'ts-bento')], 'tis-r-ts ts-bento-s ts-b5', pad=P(110, 110), label='C · At a glance (bento grid)'))
    vt = [(it['t'], '', f'<div class="ts-vt"><p class="tis-lead">{it["lead"]}</p>{tick(it["facts"])}{it["more"]}</div>') for it in IT]
    S.append(sec('details', '4,8', [
        col(K('va-a'), W4, [text(K('va-k'), '<p>In detail</p>', 'tis-k'), heading(K('va-h'), 'Choose a topic'), text(K('va-t'), '<p>Everything families need to know, one topic at a time.</p>'),
                             img('va-i', IT[1]['pic'], 'ts-va-img')], 'col-md-4', 'ts-va-a'),
        col(K('va-b'), W8, [anim(tabs(K('va-tabs'), vt, 'tr-tabs tr-vision-tabs ts-vtabs ts-dtabs'))], 'col-md-8', 'ts-va-b')],
        'tis-r-ts ts-values-c tr-slant', bg='#eef4f0', pad=P(120, 110), label='C · In detail (Tab addon)'))
    S.append(cta_full())

{'a': design_a, 'b': design_b, 'c': design_c}[DESIGN]()
for s_ in S:                       # readable section IDs
    if s_.get('id') in NAMES: s_['settings']['id'] = NAMES[s_['id']]
finish(W + '../out/v14' + TOPIC[0] + DESIGN, ['v6.css', 'vr.css', 'v13.css', 'v14.css'])
