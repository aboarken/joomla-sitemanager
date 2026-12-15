"""Thamer Schools page (About > Thamer Schools): the five Information pages merged into one SP Page Builder page.
DESIGN = 'a' (Our Story), 'b' (Milestones) or 'c' (Bento). Native addons; styles: v6.css + vr.css + v13.css."""
import sys, os, json, copy
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
DESIGN = os.environ.get('DESIGN') or (sys.argv[1] if len(sys.argv) > 1 else 'a')
exec(open(W + 'v12_build.py').read().split('\n# ------------------------------------------------------------------ A · A DAY AT T.I.S.')[0])
S.clear()
ACC = lambda n: f'/images/accreditations/{n}'
LOGOS = _ns['LOGOS']
def sid(key): return 'section-id-' + uid(key)           # SP Page Builder prints each section as id="section-id-<id>"
def lightbox(x): x['settings']['open_lightbox'] = 1; return x

# ---------------------------------------------------------------- wording, from the five Information pages (unchanged)
WHO_LEAD = ('Established in 2000, Thamer International Schools (T.I.S.) is a private, independent day school in Jeddah, Saudi Arabia, proudly owned by '
            'H.R.H. Faisal Bin Thamer Bin Abdulaziz Al Saud. We serve both local and expatriate communities in a diverse, inclusive, and internationally focused learning environment.')
WHO_2 = 'T.I.S. is co-educational from Pre-K till Grade 4 and segregated from Grade 5 till the year of graduation, ensuring age-appropriate settings that support academic excellence and personal development.'
PILLARS = [('fas fa-medal', 'Excellence Beyond the Classroom', 'At Thamer International Schools, academic achievement goes hand in hand with character building, leadership, and ethical development. We are committed to nurturing confident, independent learners who are prepared to succeed in a rapidly changing world.'),
           ('fas fa-hand-holding-heart', 'A Balanced & Caring Environment', 'We provide a safe, supportive, and inspiring environment that promotes academic, creative, sporting, and personal growth. Our approach encourages lifelong learning and empowers students to contribute positively to their communities as responsible global citizens.'),
           ('fas fa-earth-americas', 'A Diverse & Inclusive Community', 'Our multicultural community, welcoming local and expatriate families, reflects our belief in equality, respect and opportunity for all. Every student is valued and supported to reach their full potential, guided by our belief that the sky is the limit.'),
           ('fas fa-chalkboard-user', 'Dedicated Educators, Outstanding Results', 'Renowned for academic excellence, T.I.S. achieves strong results in internal and external examinations, driven by highly qualified, passionate educators, dedicated staff and strong leadership who place students at the heart of everything we do.')]
QUOTE = '<blockquote class="ts-quote"><p>“Intelligence plus Character, that is the goal of true education.”</p><footer>Martin Luther King Jr.</footer></blockquote>'
VISION = 'To passionately deliver a unique academic experience that prepares our students to be socially responsible leaders in global communities and highly self-motivated learners in prestigious universities worldwide.'
MISSION = ('To create viable educational opportunities to our learners, respect the idiosyncratic needs of our students, secure a safe and innovative learning environment by continually incorporating rapidly evolving '
           'technologies in instruction for student benefit which will help evolve a comprehensive development of our learners and engage educators, administrators and stakeholders to constantly enhance our long-cherished “community of leaders and learners”.')
BELIEFS = ['Students are our highest priority.', 'Providing quality education directs the board’s decisions.',
           'Engaging the students in the learning process and directly connecting their learning to the real world.',
           'Diversifying the teaching approaches and strategies to best suit various learning styles.', 'Securing a safe and comfortable physical environment.',
           'Seeking up-to-date technological, instructional, and research advances to enhance teaching.',
           'Fostering a multicultural environment to graduate globally broad-minded students.']
LETTER = ['Welcome to the official website of Thamer International Schools (T.I.S.). We are pleased to have you here and invite you to explore our vibrant learning community.',
          'At T.I.S., we are committed to delivering a high-quality international education that prepares students for the challenges and opportunities of a rapidly changing world. Through rigorous academics, critical thinking, and meaningful learning experiences, we nurture confident, responsible, and curious learners.',
          'Our culturally diverse community is a source of great pride. We provide a safe, inclusive, and supportive environment where every student is valued and encouraged to grow academically, socially, and personally. Leadership development is embedded in school life, with opportunities such as the T.I.S. Student Council fostering responsibility, collaboration, and active participation.',
          'We strongly believe that a good education is the foundation for life. Alongside academic excellence, we place strong emphasis on character development, ethical values, and essential life skills. Supported by a balanced programme of academic, extracurricular, sports, and cultural activities, our students grow into well-rounded individuals who embody the values of the Prosperous Student.',
          'T.I.S. offers internationally recognised external examinations, providing pathways to leading universities worldwide. Our dedicated staff work in close partnership with families to support each student’s holistic development and success.',
          'We warmly invite you to visit our campus and experience the spirit of T.I.S. firsthand.']
SIGN = '<p class="ts-sign"><strong>Academic Director</strong><span>Thamer International Schools</span></p>'
ACC_INTRO = 'Thamer International Schools (T.I.S.) are proud to be recognized and accredited by leading international and national educational bodies, reflecting our commitment to high-quality education and global standards.'
ACC_KEY = [('fas fa-award', 'Cognia', 'T.I.S. is fully accredited by Cognia, with internationally benchmarked standards in teaching, learning and school governance. Next step: Cognia AER.'),
           ('fas fa-school-flag', 'Ministry of Education', 'Officially accredited by the Ministry of Education in KSA as a Leading International School in Jeddah, and honoured with the ETEC Excellence Award.'),
           ('fas fa-graduation-cap', 'Cambridge International', 'An officially assigned Cambridge International Attached Centre in Jeddah, running Cambridge exams for boys and girls, from Checkpoint to A-Level.'),
           ('fas fa-pen-to-square', 'SAT Examination Centre', 'An officially certified SAT Examination Centre since May 2017, so students can sit the SAT at school on their way to international universities.')]
def ul(items): return '<ul class="ts-ticks">' + ''.join(f'<li>{i}</li>' for i in items) + '</ul>'
CURRIC = ul(['IGCSE / GCE A-Level (British Curriculum)', 'American High School Diploma (College Board / SAT)'])
ASSESS = ul(['Cambridge Checkpoint Examinations (Primary and Secondary, British Curriculum)', 'MAP (Measures of Academic Progress), American Curriculum',
             'DELF (Diplôme d’Études en Langue Française), Diploma in French Language Proficiency', 'ACT (American College Test)'])
NATIONAL = '<p>T.I.S. has earned the Excellence Award from the Education and Training Evaluation Commission (ETEC).</p>'
FUTURE = ul(['COBIS, Council of British International Schools', 'Cognia AER, Accreditation for Excellence & Recognition', 'STEM Accreditation'])
ACC_MORE = [('Curriculum authorisation', '<p>T.I.S. offers both British and American curricula, including:</p>' + CURRIC),
            ('International assessments offered', '<p>T.I.S. provides students with access to a range of internationally recognized assessments, including:</p>' + ASSESS),
            ('National recognition', NATIONAL),
            ('Future planned accreditations', '<p>As part of our strategic development plan, T.I.S. is working towards earning additional international recognitions, including:</p>' + FUTURE)]
# the 38 certificates of the Awards page, in its order; captions written from what each certificate shows
AW = json.load(open('/tmp/claude-0/s/203032586177/scratchpad/ts/awards.json'))
CAP = {20: 'Certificate of thanks from the International and Foreign Education Office in Jeddah, Ministry of Education',
       23: 'Certificate of thanks from the Jeddah North Education Office (Girls) for taking part in coronavirus awareness, 1442–1443 AH',
       27: 'Certificate of thanks from the International and Foreign Education Office in Jeddah for Saudi National Day 91 activities, 1443 AH',
       31: 'Certificate of thanks for supporting the “Kulluna Mus’if” initiative, 2019',
       17: 'Certificate of thanks for taking part in World Environment Day, 2018',
       37: 'AROQA distinguished school accreditation, 2020–2025',
       21: 'Ministry of Education honour for distinction in the TIMSS international test, 2021',
       24: 'Certificate of thanks from the Talent Department for the National Week of Talent and Creativity, 2019',
       28: 'Certificate of thanks from the International and Foreign Education Office in Jeddah for Saudi National Day 92 celebrations, 1444 AH',
       25: 'Certificate of thanks from the Private Education Office in Jeddah for the “Kulluna Mus’if” initiative, 1439–1440 AH',
       29: 'Certificate of thanks from the Jeddah North Education Office (Girls), 2018',
       33: 'Certificate of thanks from the General Administration of Education in Jeddah for the 3rd Jeddah International Book Fair, 1439 AH',
       36: 'Certificate of thanks to H.R.H. Prince Faisal Bin Thamer Bin Abdulaziz Al Saud for hosting EduDay, 1441 AH',
       18: 'British Council Partner Schools “Your World 2022–23”: first runner-up in the western region of KSA',
       19: 'Certificate of thanks from a faculty of education for hosting student teachers’ practical training',
       22: 'Certificate of thanks from Al Aoun Help Center',
       30: 'Certificate of thanks from the Talent Department for the National Week of Talent and Creativity, 1440 AH',
       34: 'Certificate of thanks to Thamer International Kindergarten for the Jeddah International Book Fair, 2016',
       35: 'Certificate of thanks from the General Administration of Education in Jeddah for the World Diabetes Day awareness campaign, 2021',
       32: 'Certificate of thanks to H.R.H. Prince Faisal Bin Thamer Bin Abdulaziz Al Saud for the National Week of Talent and Creativity, 2018'}
from PIL import Image as _I
AWARDS = []
for src, alt, _t in AW:
    n = int(src.split('-')[-1].split('.')[0]); im = _I.open('/tmp/claude-0/s/203032586177/scratchpad/ts/img/' + src.replace('/', '_'))
    AWARDS.append((src, (alt or CAP[n]).replace('Girls2018', 'Girls 2018'), im.size[0], im.size[1], bool(alt)))
CHAPTERS = [('who', 'Who We Are'), ('values', 'Core Values'), ('principal', 'Principal’s Message'), ('accred', 'Accreditations'), ('awards', 'Awards')]
BTN_JOIN = [('Apply Now', URL['enquiry'], 'primary', False), ('Contact Us', URL['contact'], 'outline', False)]

# ---------------------------------------------------------------- shared blocks
def bgimg(sec, path, c1='rgba(16,48,79,.94)', c2='rgba(23,66,111,.45)', deg='90'):
    """Native section background photo with SP Page Builder's own gradient overlay."""
    st = sec['settings']; st.update(background_type='image', background_image=path, background_parallax=0, background_repeat='no-repeat', background_size='cover',
        background_attachment='scroll', background_position='custom', background_position_custom_x={**R('50'), 'unit': '%'}, background_position_custom_y={**R('50'), 'unit': '%'},
        overlay_type='overlay_gradient', gradient_overlay={'color': c1, 'color2': c2, 'deg': deg, 'type': 'linear'})
    st.pop('background_color', None); return sec
def banner(p, layout_cls, photo_name, title_extra=''):
    return bgimg(section(p + 'banner', '12', [col(p + 'bn-c', W12, [
        text(p + 'bn-k', '<p>About Us</p>', 'tis-k'),
        heading(p + 'bn-h', 'Thamer International Schools', 'h1', 'tis-h ts-h1'),
        text(p + 'bn-s', '<p class="ts-tag">A Community of Leaders and Learners</p>' + title_extra, 'ts-bn-t'),
        buttons(p + 'bn-b', BTN_JOIN)], 'col-md-12', 'ts-bn-c')], 'tis-r-ts ts-banner tis-dark ' + layout_cls, pad=P(170, 130), label='Banner'), HOME(photo_name))
def chapters(p, cls, ids):
    lis = ''.join(f'<li><a href="#{ids[k]}">{t}</a></li>' for k, t in CHAPTERS)
    return section(p + 'chap', '12', [col(p + 'ch-c', W12, [text(p + 'ch-t', f'<nav aria-label="On this page"><ul class="ts-chapters">{lis}</ul></nav>', 'ts-chap-w', a=False)], 'col-md-12')],
                   'tis-r-ts ts-chap ' + cls, pad=P0, label='Chapter links')
def letter_html(): return '<div class="ts-letter">' + ''.join(f'<p>{x}</p>' for x in LETTER) + SIGN + '</div>'
def logo_grid(p, cls='tis-acc-grid ts-logos'):
    out = []
    for i, (f, t, w, h) in enumerate(LOGOS):
        x = image(f'{p}lg{i}', ACC(f), t, 'tis-logo', w, h); x['settings']['position'] = 'sppb-text-center'
        out.append(anim(x, delay=60 * (i % 4)))
    return out
def award_imgs(p, items, cls='ts-award'):
    out = []
    for i, (src, alt, w, h, _en) in enumerate(items):
        x = lightbox(image(f'{p}aw{i}', src, alt, 'tis-img ' + cls, w, h)); out.append(anim(x, delay=40 * (i % 6)))
    return out
def cta(p, cls=''):
    return section(p + 'cta', '12', [col(p + 'ct-c', W12, [text(p + 'ct-k', '<p>Join Our Community</p>', 'tis-k'),
        heading(p + 'ct-h', 'Discover how Thamer International Schools can support your child’s journey'), buttons(p + 'ct-b', BTN_JOIN)], 'col-md-12', 'ts-cta-c')],
        'tis-r-ts ts-cta ' + cls, pad=P(40, 110), label='Join our community')

# ---------------------------------------------------------------- A · OUR STORY: one long, calm scroll, closest to the homepage
# photos for page 175 only, none of them used on the homepage
PICS = {'images/about/about-46.jpg': ('Girls building a robotics project in front of a wall that reads “Robotics, Innovate”', 1500, 1000),
        'images/home/home-2.jpg': ('Boys reading together at a classroom table', 990, 655),
        'images/home/slide-8.jpg': ('Smiling girls sitting together on the school’s artificial grass pitch', 1920, 900),
        'images/about/about-51.jpg': ('Science teachers in white lab coats standing together in a school laboratory', 1500, 1060),
        'images/home/slide-9.jpg': ('Girls in Egyptian and traditional costumes posing in front of an aeroplane mural', 1920, 900),
        'images/home/slide-17.jpg': ('Three smiling pupils dressed as grandparents, with grey wigs and glasses, for a school costume day', 1920, 900),
        'images/home/slide-3.jpg': ('A smiling young girl in glasses with colourful twisted ribbons in her hair', 1920, 900),
        'images/home/slide-16.jpg': ('Smiling girls in traditional embroidered dresses colouring crafts at an outdoor table', 1920, 900),
        'images/about/about-58.jpg': ('A smiling young pupil wearing a whale hat at school', 1500, 2000)}
def pic(key, path, cls, a=True):
    alt, w, h = PICS[path]; return image(key, path, alt, 'tis-img ' + cls, w, h, a=a)
# page 175: every section gets a readable ID instead of section-id-<number>
NAMES_A = {'a-banner': 'about-us', 'a-chap': 'page-links', 'a-who': 'who-we-are', 'a-pill': 'what-makes-us-different', 'a-quote': 'our-inspiration',
           'a-values': 'core-values', 'a-vm': 'vision-and-mission', 'a-bel': 'our-beliefs', 'a-principal': 'principal-message',
           'a-accred': 'accreditations', 'a-acc-k': 'key-accreditations', 'a-acc-more': 'accreditation-details', 'a-awards': 'awards', 'a-cta': 'join-our-community'}
def name_sections(names):
    by_uid = {uid(k): v for k, v in names.items()}
    for s_ in S:
        if s_.get('id') in by_uid: s_['settings']['id'] = by_uid[s_['id']]
def design_a():
    ids = {k: NAMES_A['a-' + k] for k, _ in CHAPTERS}
    S.append(banner('a-', 'ts-a', 'home-4.jpg', '<p>A private, independent day school in Jeddah, Saudi Arabia, welcoming students from Pre-K to graduation.</p>'))
    S.append(chapters('a-', 'ts-chap-a', ids))
    S.append(section('a-who', '5,7', [
        col('a-wh-a', W5, [text('a-wh-k', '<p>Who We Are</p>', 'tis-k'), heading('a-wh-h', 'A school for every stage, from Pre-K to graduation'),
                           text('a-wh-t', f'<p class="tis-lead">{WHO_LEAD}</p><p class="tis-lead">{WHO_2}</p>')], 'col-md-5'),
        col('a-wh-b', W7, [pic('a-wh-p1', 'images/about/about-46.jpg', 'ts-p1'), pic('a-wh-p2', 'images/home/home-2.jpg', 'ts-p2'),
                           counter('a-wh-n', 2000, '', 'Established', cls='tis-num ts-since')], 'col-md-7', 'ts-collage')],
        'tis-r-ts ts-who', pad=P(110, 60), label='A · Who we are', center=True))
    S[-1]['settings']['id'] = ''
    S.append(section('a-pill', '3,3,3,3', [col(f'a-pl{i}', W3, [feature(f'a-pf{i}', t, '', icon=ic, body=f'<p>{b}</p>', cls='ts-card', pos='before', delay=90 * i)], 'col-md-3')
                                           for i, (ic, t, b) in enumerate(PILLARS)], 'tis-r-ts ts-pillars', pad=P(10, 110), label='A · Four pillars'))
    S.append(section('a-quote', '6,6', [
        col('a-qu-a', W6, [text('a-qu-t', QUOTE, 'ts-quote-w ts-quote-l')], 'col-md-6', 'ts-bn-text'),
        col('a-qu-b', W6, [pic('a-qu-i', 'images/home/slide-8.jpg', 'ts-bn-photo')], 'col-md-6', 'ts-bn-pic')],
        'tis-r-ts ts-banner-split ts-quote-split tis-dark', bg='#17426f', pad=P(150, 140), label='A · Quote (same design as the banner of sample B)', center=True))
    # Core Values: one tinted block — heading, a photo with the motto badge beside the vision and mission, then the beliefs as numbered steps
    S.append(section('a-values', '12', [head('a-va', 'Core Values', 'What we stand for', 'Our vision, mission, motto and beliefs guide every decision we make for our students.')],
                     'tis-r-ts ts-cv ts-cv-top tr-slant', bg='#eef4f0', pad=P(110, 40), label='A · Core values: heading'))
    vm = lambda k, ic, t, body, cls, d: anim(text(k, f'<div class="ts-cv-card {cls}"><span class="ts-cv-ic"><i class="{ic}" aria-hidden="true"></i></span><div><p class="ts-cv-k">{t}</p><p class="ts-cv-t">{body}</p></div></div>', 'ts-cv-w', a=False), d)
    S.append(section('a-vm', '5,7', [
        col('a-vm-a', W5, [pic('a-vm-i', 'images/home/slide-9.jpg', 'ts-cv-img'),
                           text('a-vm-mo', '<p class="ts-cv-motto"><span>Our Motto</span>“Students &amp; Staff First”</p>', 'ts-cv-motto-w', a=False)], 'col-md-5', 'ts-cv-pic'),
        col('a-vm-b', W7, [vm('a-vm-v', 'fas fa-binoculars', 'Our Vision', VISION, 'ts-cv-vision', 0),
                           vm('a-vm-m', 'fas fa-compass', 'Our Mission', MISSION, 'ts-cv-mission', 120)], 'col-md-7', 'ts-cv-cards')],
        'tis-r-ts ts-cv ts-cv-vm', bg='#eef4f0', pad=P(10, 70), label='A · Vision, mission and motto', center=True))
    S.append(section('a-bel', '12', [col('a-be-c', W12, [text('a-be-k', '<p>Our Beliefs</p>', 'tis-k'), heading('a-be-h', 'Seven beliefs that shape every day at T.I.S.', 'h3', 'tis-h ts-cv-bh')] +
        [anim(text(f'a-b{i}', f'<div class="ts-step"><span class="ts-step-n" aria-hidden="true">{i + 1:02d}</span><p>{b_}</p></div>', 'ts-step-w', a=False), 70 * (i % 4)) for i, b_ in enumerate(BELIEFS)],
        'col-md-12', 'ts-steps')], 'tis-r-ts ts-cv ts-cv-bel', bg='#eef4f0', pad=P(30, 120), label='A · Beliefs'))
    S.append(section('a-principal', '5,7', [
        col('a-pr-a', W5, [text('a-pr-k', '<p>Message from the Principal</p>', 'tis-k'),
                           heading('a-pr-h', 'Welcome to our vibrant learning community'), pic('a-pr-i', 'images/home/slide-16.jpg', 'ts-pr-img')], 'col-md-5', 'ts-pr-a'),
        col('a-pr-b', W7, [text('a-pr-t', letter_html(), 'ts-letter-w')], 'col-md-7', 'ts-pr-b')],
        'tis-r-ts ts-principal tr-slant', bg='#f4f6f9', pad=P(120, 120), label='A · Message from the Principal'))
    S.append(section('a-accred', '12', [head('a-ac', 'Accreditations', 'Recognised by leading international bodies', ACC_INTRO)], 'tis-r-ts ts-acc-h', pad=P(110, 30), label='A · Accreditations: heading'))
    S.append(section('a-acc-k', '3,3,3,3', [col(f'a-ak{i}', W3, [feature(f'a-akf{i}', t, '', icon=ic, body=f'<p>{b}</p>', cls='ts-card ts-card-acc', pos='before', delay=90 * i)], 'col-md-3')
                                            for i, (ic, t, b) in enumerate(ACC_KEY)], 'tis-r-ts ts-acc-k', pad=P(10, 50), label='A · Key accreditations'))
    S.append(section('a-acc-more', '7,5', [
        col('a-am-a', W7, logo_grid('a-'), 'col-md-7', 'tis-acc-grid ts-logos'),
        col('a-am-b', W5, [anim(accordion('a-am-acc', ACC_MORE, 'tr-acc ts-acc'))], 'col-md-5')],
        'tis-r-ts ts-acc-more', pad=P(10, 110), label='A · Logos and details (Accordion addon)', center=True))
    LATEST = ['about-40.jpg', 'about-38.jpg', 'about-39.jpg', 'about-6.jpg', 'about-9.jpg', 'about-37.jpg', 'about-12.jpg', 'about-7.jpg', 'about-14.jpg', 'about-10.jpg', 'about-8.jpg', 'about-13.jpg']   # the 12 most recent accreditation certificates, newest first
    latest = [next(a_ for a_ in AWARDS if a_[0].endswith('/' + f)) for f in LATEST]
    S.append(section('a-awards', '12', [head('a-aw', 'Awards', 'Latest recognition', 'Our most recent accreditation certificates and approvals. Select any certificate to view it larger.'),
        col('a-aw-c', W12, award_imgs('a-', latest), 'col-md-12', 'ts-award-grid ts-award-latest')],
        'tis-r-ts ts-awards tr-slant', bg='#eef4f0', pad=P(120, 110), label='A · Awards (Image addons with lightbox)'))
    S.append(section('a-cta', '7,5', [
        col('a-ct-a', W7, [text('a-ct-k', '<p>Join Our Community</p>', 'tis-k'),
                           heading('a-ct-h', 'Discover how Thamer International Schools can support your child’s journey', 'h2', 'tis-h ts-ctaf-h'),
                           buttons('a-ct-b', BTN_JOIN)], 'col-md-7', 'ts-ctaf-text'),
        col('a-ct-b2', W5, [pic('a-ct-i', 'images/home/slide-3.jpg', 'ts-ctaf-img')], 'col-md-5', 'ts-ctaf-pic')],
        'tis-r-ts ts-cta-full tis-dark', bg='#17426f', pad=P(110, 70), label='A · Join our community (full width)', center=True))
    for k in ids:  # make the chapter links land on the right sections
        pass

# ---------------------------------------------------------------- B · MILESTONES: interactive, tabs, flip boxes, a timeline and a carousel
TIMELINE = [('2013', 'British Council International School Award', '<p>T.I.S. received the British Council International School Award.</p>', A_(13), 'British Council International School Award 2013'),
            ('2015', 'British Council examination venue', '<p>T.I.S. became a British Council school examination venue.</p>', A_(8), 'British Council School Examination Venue 2015'),
            ('2016', 'Advanced accreditation', '<p>T.I.S. received an advanced certificate of accreditation.</p>', A_(2), 'Advanced Certificate of Accreditation 2016'),
            ('2017', 'Cambridge and SAT', '<p>Cambridge Assessment International Education certificate, and since May 2017 an officially certified SAT Examination Centre.</p>', A_(10), 'Cambridge Assessment International Education 2017'),
            ('2018', 'Pearson Edexcel approved centre', '<p>Edexcel approved centre certificates for the boys’ and girls’ schools.</p>', A_(7), 'Edexcel Approved Centre Certificate Boys 2018'),
            ('2020', 'AROQA accreditation with excellence', '<p>AROQA certificate of accreditation with excellence, and the AROQA distinguished school accreditation for 2020–2025.</p>', A_(12), 'Aroqa Certificate of Accreditation with Excellence 2020'),
            ('2021', 'Cognia accreditation', '<p>Cognia certificate of accreditation, renewed Edexcel approved centre status, and a Ministry of Education honour for distinction in TIMSS.</p>', A_(1), 'Cognia Certificate of Accreditation 2021'),
            ('2022–23', 'British Council “Your World”', '<p>First runner-up in the western region of KSA in the British Council “Your World” video-making competition.</p>', A_(18), CAP[18]),
            ('2024', 'Cambridge International Education', '<p>Cambridge Assessment International Education certificate.</p>', A_(38), 'Cambridge Assessment International Education 2024'),
            ('2025', 'Cambridge registration', '<p>Cambridge registration certificate.</p>', A_(40), 'Cambridge Registration Certificate 2025')]
FIGS_B = [(2000, '', 'Established in Jeddah'), (2, '', 'Curricula: British and American'), (4, '', 'International assessments'), (38, '', 'Certificates and awards')]
def design_b():
    ids = {k: sid('b-' + k) for k, _ in CHAPTERS}
    S.append(section('b-banner', '6,6', [
        col('b-bn-a', W6, [text('b-bn-k', '<p>About Us</p>', 'tis-k'), heading('b-bn-h', 'Thamer International Schools', 'h1', 'tis-h ts-h1'),
                           text('b-bn-s', f'<p class="ts-tag">A Community of Leaders and Learners</p><p>{WHO_LEAD}</p>', 'ts-bn-t'), buttons('b-bn-b', BTN_JOIN)], 'col-md-6', 'ts-bn-text'),
        col('b-bn-b2', W6, [photo('b-bn-i', 'home-4.jpg', 'ts-bn-photo', a=False)], 'col-md-6', 'ts-bn-pic')],
        'tis-r-ts ts-banner-split tis-dark', bg='#17426f', pad=P(150, 120), label='B · Banner', center=True))
    S.append(figbar('b-figs', FIGS_B, 'ts-figs', 'B · Figures'))
    S.append(chapters('b-', 'ts-chap-b', ids))
    S.append(section('b-who', '12', [head('b-wh', 'Who We Are', 'A community of leaders and learners', WHO_2),
        col('b-wh-c', W12, [anim(tabs('b-wh-tabs', [(t, '', f'<div class="tr-pane"><div class="tr-pane-i">{rimg(HOME(f), PHOTO[f], 1920, 900, i > 0)}</div>'
                                                     f'<div class="tr-pane-b"><span class="ts-fi"><i class="{ic}" aria-hidden="true"></i></span><h3>{t}</h3><p>{b}</p></div></div>')
                                                    for i, ((ic, t, b), f) in enumerate(zip(PILLARS, ['slide-21.jpg', 'slide-24.jpg', 'slide-5.jpg', 'about-42.jpg']))], 'tr-tabs ts-who-tabs'))], 'col-md-12', 'tr-tabs-c')],
        'tis-r-ts ts-who-b', pad=P(110, 90), label='B · Who we are (Tab addon)'))
    S.append(section('b-quote', '12', [col('b-qu-c', W12, [text('b-qu-t', QUOTE, 'ts-quote-w')], 'col-md-12')], 'tis-r-ts ts-quote-band ts-quote-green tis-dark', pad=P(80, 80), label='B · Quote'))
    fl = [('fas fa-binoculars', 'Our Vision', 'Where we are heading', VISION), ('fas fa-compass', 'Our Mission', 'How we get there', MISSION),
          ('fas fa-people-group', 'Our Motto', '“Students & Staff First”', 'Everything we do starts with our students and the staff who serve them.')]
    fl[2] = ('fas fa-people-group', 'Our Motto', 'In three words', '“Students &amp; Staff First”')
    S.append(section('b-values', '12', [head('b-va', 'Core Values', 'What we stand for', 'Turn each card to read our vision, our mission and our motto.')], 'tis-r-ts ts-values-h', bg='#eef4f0', pad=P(110, 36), label='B · Core values: heading'))
    cards = []
    for i, (ic, t, k, b) in enumerate(fl):
        front = f'<span class="tr-fi"><i class="{ic}" aria-hidden="true"></i></span><p class="tr-fk">{k}</p><h3>{t}</h3><p class="tr-fh" aria-hidden="true">Hover to read</p>'
        back = f'<h3>{t}</h3><p class="{"ts-flip-s" if t == "Our Mission" else ""}">{b}</p>'
        x = flip(f'b-fl{i}', front, back, cls='tr-flip ts-flip', delay=90 * i); x['settings']['height'] = R(360, 360, 380, 340, 400)
        cards.append(col(f'b-flc{i}', W4, [x], 'col-md-4'))
    S.append(section('b-flips', '4,4,4', cards, 'tis-r-ts tr-flips ts-flips', bg='#eef4f0', pad=P(0, 40), label='B · Vision, mission, motto (Flip Box addons)'))
    S.append(section('b-bel', '12', [col('b-be-c', W12, [text('b-be-k', '<p>Our Beliefs</p>', 'tis-k'),
        text('b-be-t', '<ol class="ts-belief-list">' + ''.join(f'<li>{b}</li>' for b in BELIEFS) + '</ol>', 'ts-belief-w')], 'col-md-12')],
        'tis-r-ts ts-beliefs-b', bg='#eef4f0', pad=P(20, 110), label='B · Beliefs'))
    S.append(section('b-principal', '12', [col('b-pr-c', W12, [text('b-pr-k', '<p>Message from the Principal</p>', 'tis-k'),
        text('b-pr-q', f'<p class="ts-big-q">“{LETTER[1].split(". ")[0]}.”</p>', 'ts-bigq-w'),
        anim(accordion('b-pr-acc', [('Read the full message', letter_html())], 'tr-acc ts-acc ts-letter-acc'))], 'col-md-12', 'ts-pr-centre')],
        'tis-r-ts ts-principal-b', pad=P(110, 110), label='B · Message from the Principal'))
    S.append(section('b-accred', '12', [head('b-ac', 'Accreditations', 'Recognised by leading international bodies', ACC_INTRO),
        col('b-ac-c', W12, [anim(tabs('b-ac-tabs', [('Accreditation', '', ''.join(f'<div class="ts-acc-item"><span class="ts-fi"><i class="{ic}" aria-hidden="true"></i></span><div><h3>{t}</h3><p>{b}</p></div></div>' for ic, t, b in ACC_KEY)),
                                                     ('Curricula', '', '<p>T.I.S. offers both British and American curricula, including:</p>' + CURRIC),
                                                     ('Assessments', '', '<p>T.I.S. provides students with access to a range of internationally recognized assessments, including:</p>' + ASSESS),
                                                     ('Recognition', '', NATIONAL), ('What is next', '', '<p>As part of our strategic development plan, T.I.S. is working towards earning additional international recognitions, including:</p>' + FUTURE)],
                                    'tr-tabs ts-acc-tabs'))] + logo_grid('b-'), 'col-md-12', 'tr-tabs-c ts-acc-b tis-acc-grid ts-logos')],
        'tis-r-ts ts-acc-b-s tr-slant', bg='#f4f6f9', pad=P(120, 100), label='B · Accreditations (Tab addon) and logos'))
    S.append(section('b-mile', '12', [head('b-mi', 'Milestones', 'Our journey of recognition', 'A selection of the certificates T.I.S. has earned, year by year.'),
        col('b-mi-c', W12, [anim(timeline('b-mi-tl', TIMELINE, 'tr-timeline ts-timeline'))], 'col-md-12')],
        'tis-r-ts ts-mile', pad=P(110, 90), label='B · Milestones (Timeline addon)'))
    S.append(section('b-awards', '12', [head('b-aw', 'Awards', 'Every certificate, in one place', 'Use the arrows to browse all 38 certificates.'),
        col('b-aw-c', W12, [icarousel('b-aw-ca', [(s_, a_) for s_, a_, *_ in AWARDS], 'tr-carousel tr-awards ts-aw-car', n=(4, 4, 3, 2, 1), h=(320, 320, 300, 280, 300), autoplay=0)], 'col-md-12', 'tr-year-c')],
        'tis-r-ts ts-awards-b', bg='#eef4f0', pad=P(110, 110), label='B · Awards (Image Carousel addon)'))
    S.append(cta('b-', 'ts-cta-b'))

# ---------------------------------------------------------------- C · BENTO: a magazine grid, values in vertical tabs, two award walls
def design_c():
    ids = {k: sid('c-' + k) for k, _ in CHAPTERS}
    S.append(section('c-banner', '6,6', [
        col('c-bn-a', W6, [text('c-bn-k', '<p>About Us</p>', 'tis-k'), heading('c-bn-h', 'Thamer International Schools', 'h1', 'tis-h ts-h1'),
                           text('c-bn-s', f'<p class="ts-tag">A Community of Leaders and Learners</p><p>{WHO_LEAD}</p>', 'ts-bn-t'), buttons('c-bn-b', BTN_JOIN)], 'col-md-6', 'ts-bn-text'),
        col('c-bn-b2', W6, [photo('c-bn-1', 'slide-5.jpg', 'ts-fan ts-fan1', a=False), photo('c-bn-2', 'about-42.jpg', 'ts-fan ts-fan2', a=False),
                            photo('c-bn-3', 'slide-24.jpg', 'ts-fan ts-fan3', a=False)], 'col-md-6', 'ts-fan-c')],
        'tis-r-ts ts-banner-fan', bg='#eef4f0', pad=P(160, 110), label='C · Banner (three photos)', center=True))
    S.append(chapters('c-', 'ts-chap-c', ids))
    tiles = [text('c-bt-intro', f'<p class="ts-bk">Who We Are</p><h2>A community of leaders and learners</h2><p>{WHO_LEAD}</p><p>{WHO_2}</p>', 'ts-bento-t ts-bt-navy')]
    for i, (ic, t, b) in enumerate(PILLARS):
        tiles.append(anim(text(f'c-bt{i}', f'<span class="ts-fi"><i class="{ic}" aria-hidden="true"></i></span><h3>{t}</h3><p>{b}</p>', f'ts-bento-t ts-bt-{i}', a=False), 80 * i))
    tiles.insert(2, photo('c-bt-p1', 'slide-21.jpg', 'ts-bento-p ts-bp1'))
    tiles.insert(5, photo('c-bt-p2', 'slide-26.jpg', 'ts-bento-p ts-bp2'))
    tiles.append(text('c-bt-q', QUOTE, 'ts-bento-t ts-bt-quote'))
    S.append(section('c-who', '12', [col('c-wh-c', W12, tiles, 'col-md-12', 'ts-bento')], 'tis-r-ts ts-bento-s', pad=P(110, 110), label='C · Who we are (bento grid)'))
    vt = [('Vision', '', f'<p class="tr-quote">{VISION}</p>'), ('Mission', '', f'<p class="tr-quote tr-quote-s">{MISSION}</p>'),
          ('Motto', '', '<p class="tr-quote">“Students &amp; Staff First”</p>'), ('Beliefs', '', '<ul class="tr-beliefs">' + ''.join(f'<li>{b}</li>' for b in BELIEFS) + '</ul>')]
    S.append(section('c-values', '4,8', [
        col('c-va-a', W4, [text('c-va-k', '<p>Core Values</p>', 'tis-k'), heading('c-va-h', 'What we stand for'),
                           text('c-va-t', '<p>Choose a value to read it.</p>'), photo('c-va-i', 'slide-22.jpg', 'ts-va-img')], 'col-md-4', 'ts-va-a'),
        col('c-va-b', W8, [anim(tabs('c-va-tabs', vt, 'tr-tabs tr-vision-tabs ts-vtabs'))], 'col-md-8', 'ts-va-b')],
        'tis-r-ts ts-values-c tr-slant', bg='#eef4f0', pad=P(120, 110), label='C · Core values (Tab addon)'))
    S.append(section('c-principal', '12', [col('c-pr-c', W12, [text('c-pr-k', '<p>Message from the Principal</p>', 'tis-k'),
        heading('c-pr-h', 'A letter to our families'), text('c-pr-t', letter_html(), 'ts-letter-w ts-letter-paper')], 'col-md-12', 'ts-pr-paper')],
        'tis-r-ts ts-principal-c', pad=P(110, 110), label='C · Message from the Principal'))
    lists = [('Curricula', '<p>T.I.S. offers both British and American curricula, including:</p>' + CURRIC),
             ('Assessments', '<p>Internationally recognized assessments, including:</p>' + ASSESS),
             ('Recognition and next steps', NATIONAL + '<p>T.I.S. is working towards:</p>' + FUTURE)]
    S.append(section('c-accred', '12', [head('c-ac', 'Accreditations', 'Recognised by leading international bodies', ACC_INTRO),
        col('c-ac-c', W12, [text('c-ac-key', '<ul class="ts-acc-row">' + ''.join(f'<li><span class="ts-fi"><i class="{ic}" aria-hidden="true"></i></span><h3>{t}</h3><p>{b}</p></li>' for ic, t, b in ACC_KEY) + '</ul>', 'ts-acc-row-w')]
            + logo_grid('c-') + [text('c-ac-l', '<div class="ts-cols3">' + ''.join(f'<div><h3>{t}</h3>{h}</div>' for t, h in lists) + '</div>', 'ts-cols3-w')], 'col-md-12', 'tis-acc-grid ts-logos ts-logos-c')],
        'tis-r-ts ts-acc-c tis-dark', bg='#10304f', pad=P(120, 110), label='C · Accreditations (navy)'))
    en = [a_ for a_ in AWARDS if a_[4]]; ar = [a_ for a_ in AWARDS if not a_[4]]
    S.append(section('c-awards', '12', [head('c-aw', 'Awards', 'A wall of recognition', 'Accreditation certificates and approvals first, then certificates of thanks. Select any certificate to view it larger.'),
        col('c-aw-c', W12, [text('c-aw-k1', '<p class="ts-sub">Accreditations and approvals</p>', 'ts-sub-w')] + award_imgs('c-e', en, 'ts-award ts-award-lg'), 'col-md-12', 'ts-award-grid ts-award-grid-lg'),
        col('c-aw-c2', W12, [text('c-aw-k2', '<p class="ts-sub">Certificates of thanks and appreciation</p>', 'ts-sub-w'),
                             icarousel('c-aw-ca', [(s_, a_) for s_, a_, *_ in ar], 'tr-carousel tr-awards ts-aw-car', n=(5, 4, 3, 2, 1), h=(260, 260, 260, 240, 280), autoplay=0)], 'col-md-12', 'tr-year-c')],
        'tis-r-ts ts-awards-c', pad=P(110, 110), label='C · Awards: two walls'))
    S.append(cta('c-', 'ts-cta-c'))

{'a': design_a, 'b': design_b, 'c': design_c}[DESIGN]()
if DESIGN == 'a': name_sections(NAMES_A)
def _years(o):  # years are shown without a thousands separator
    if isinstance(o, dict):
        if o.get('name') == 'animated_number' and str(o['settings'].get('number')) == '2000': o['settings']['use_number_format'] = 0
        for v in o.values(): _years(v)
    elif isinstance(o, list):
        for v in o: _years(v)
_years(S)
finish('/tmp/claude-0/s/203032586177/scratchpad/out/v13' + DESIGN, ['v6.css', 'vr.css', 'v13.css'])
