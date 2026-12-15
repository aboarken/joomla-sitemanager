"""T.I.S. homepage, round 3: three designs in the approved style (page 165) with new, interactive sections built from the school's own pages.
DESIGN = 'a' (A Day at T.I.S.), 'b' (Explore the Campus) or 'c' (Proof First). Native SP Page Builder addons; styles in v6.css + vr.css."""
import sys, os
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
DESIGN = os.environ.get('DESIGN') or (sys.argv[1] if len(sys.argv) > 1 else 'a')
# every approved section of page 165, by label, so they can be reused unchanged
_ns = {}; exec(open(W + 'v6_build.py').read().split('\nCSS = open')[0], _ns)
AP = {s_['settings'].get('admin_label') or s_['settings'].get('class'): s_ for s_ in _ns['S']}
exec(open(W + 'v9_build.py').read().split("\nif __name__ == '__main__':")[0])   # helpers, wording constants; S == [hero]
A_ = lambda n: f'images/about/about-{n}.jpg'
H_ = lambda n: f'images/home/slide-{n}.jpg'
PAGE = {k: U(v) for k, v in dict(library='/about/facilities/library', science='/about/facilities/science-labs', computer='/about/facilities/computer-labs',
        gym='/about/facilities/gymnasiums', courts='/about/facilities/courts', clinic='/about/services/clinic', counsel='/about/services/counseling',
        canteen='/about/services/canteens', advising='/about/services/university-advising', activities='/academics/student/curricular-activities',
        safety='/about/policies/safety-and-security', bus='/admissions/transportation/safety-and-route-covered', awards='/about/information/awards',
        faq='/admissions/information/faq').items()}

def ap(label):
    return copy.deepcopy(AP[label])
def rimg(src, alt, w, h, lazy=True):
    return f'<img src="/{src}" alt="{alt}" width="{w}" height="{h}"' + (' loading="lazy"' if lazy else '') + ' decoding="async">'
def more(url, label):
    return f'<p><a class="tr-more" href="{url}">{label}</a></p>'
def head(key, eyebrow, title, intro='', cls='tis-head', tag='h2'):
    return col(key + '-hc', W12, [text(key + '-k', f'<p>{eyebrow}</p>', 'tis-k'), heading(key + '-h', title, tag)] +
               ([text(key + '-p', f'<p>{intro}</p>', 'tis-intro')] if intro else []), 'col-md-12', cls)
def timeline(key, items, cls):
    """Native Timeline addon: items = [(number, title, html, image path, alt)]."""
    return native('timeline', key, cls, bar_color='#2b6843', background_color='#ffffff', image_shape='sppb-image-round',
                  sp_timeline_items=[{"title": t, "content": h, "date": no, "end_date": "", "image": {"src": img, "alt": alt}} for no, t, h, img, alt in items])
def flip(key, front, back, cls='tr-flip', delay=0):
    """Native Flip Box addon: turns on hover; the page CSS also turns it when a link inside it has keyboard focus."""
    x = native('flip_box', key, cls, front_text=front, flip_text=back, flip_bhave='hover', flip_style='rotate_style', rotate='flip_right', text_align=R('left'),
               height=R(300), front_bgcolor='#ffffff', front_textcolor='#17426f', back_bgcolor='#2b6843', back_textcolor='#ffffff', front_bgimg='', back_bgimg='')
    return anim(x, delay)
def icarousel(key, items, cls, n=(3, 3, 2, 2, 1), h=(420, 420, 360, 320, 280), layout='layout2', autoplay=1):
    """Native Image Carousel addon: items = [(image path, alt)]."""
    s = dict(image_carousel_layout=layout, carousel_autoplay=autoplay, carousel_pause_on_hover=1, loop=1, carousel_interval=4200, carousel_speed=900, carousel_bullet=1,
             carousel_arrow=1, arrow_icon='angle', carousel_overlay=0, carousel_fade=0, carousel_margin=22, randomize_carousel=0,
             sp_image_carousel_item=[{"title": alt, "item_title": "", "item_subtitle": "", "item_description": "", "image_carousel_img": {"src": src, "alt": alt}, "item_visibility": True}
                                     for src, alt in items])
    for k, a, b in zip('xl lg md sm xs'.split(), n, h): s[f'carousel_item_number_{k}'] = a; s[f'carousel_height_{k}'] = b
    return native('image_carousel', key, cls, **s)
def figbar(key, figs, sec_cls, label):
    """A white card of counters that floats over the edge between two sections."""
    return section(key, '12', [col(key + '-c', W12, [counter(f'{key}-n{i}', n, sfx, lab, cls='tr-num', delay=90 * i) for i, (n, sfx, lab) in enumerate(figs)], 'col-md-12', 'tr-figbar')],
                   'tis-r-x-figs ' + sec_cls, pad=P0, label=label)
def stage_tabs(key, cls='tr-tabs tr-stage-tabs'):
    items = []
    for i, (t, tag, f, alt, u, b, w_, h_) in enumerate(STAGES):
        items.append((t, tag, f'<div class="tr-pane"><div class="tr-pane-i">{rimg(HOME(f), alt, w_, h_, i > 0)}</div><div class="tr-pane-b"><p class="tr-tag">{tag}</p>'
                              f'<h3>{t}</h3><p>{b}</p>{more(u, "Explore " + t)}</div></div>'))
    return tabs(key, items, cls)
FACTS = [(6, '', 'Science labs'), (8, '', 'Computer labs'), (5, '', 'Gymnasiums'), (26, '', 'Computers in each lab')]
SERVICES = [('fas fa-stethoscope', 'Clinic', 'Health first', 'A full-time school doctor and a school nurse run the school clinic. Their work focuses on preventive, curative and educational matters.', PAGE['clinic']),
            ('fas fa-hands-holding-child', 'Counselling', 'Guidance and care', 'Social workers provide social and emotional guidance and counselling services to our students and their families.', PAGE['counsel']),
            ('fas fa-apple-whole', 'Canteens', 'Healthy snacks and drinks', 'A well-fed child is always an attentive person. The canteens provide students with healthy snacks and drinks during break times.', PAGE['canteen']),
            ('fas fa-building-columns', 'University Advising', 'Planning what comes next', 'The High School Advisor supports academic planning, choosing majors and careers, and arranges orientations presented by prestigious universities.', PAGE['advising'])]
ACTIVITIES = ['Sport Days', 'International Day', 'Earth Day', 'Spelling Bee', 'Math Competition', 'Science Fair', 'Arabic Competition', 'Hat Parade', 'Open Day', 'Art Festival']
def flips(prefix, rows):
    out = []
    for i, (ic, t, k, b, u) in enumerate(rows):
        front = f'<span class="tr-fi"><i class="{ic}" aria-hidden="true"></i></span><p class="tr-fk">{k}</p><h3>{t}</h3><p class="tr-fh" aria-hidden="true">Hover to read more</p>'
        back = f'<h3>{t}</h3><p>{b}</p>' + (f'<p><a href="{u}">Learn more<span class="tis-sr"> about {t}</span></a></p>' if u else '')
        out.append(col(f'{prefix}c{i}', W3, [flip(f'{prefix}{i}', front, back, delay=90 * i)], 'col-md-3'))
    return out
def chips(key, words_, cls='tr-chips'):
    ul = ''.join(f'<li>{w_}</li>' for w_ in words_)
    return text(key, f'<div class="tr-track"><ul>{ul}</ul><ul aria-hidden="true">{ul}</ul></div>', cls, a=False)
def with_cls(sec, extra):
    sec['settings']['class'] = sec['settings'].get('class', '') + ' ' + extra; return sec

# ------------------------------------------------------------------ A · A DAY AT T.I.S.
def design_a():
    S.append(ap('Who We Are'))
    S.append(figbar('a-figs', FIGS, 'tr-figs-a', 'A · Figures'))
    day = [('01', 'A safe journey to school', 'School buses are operated by trained and experienced drivers, and each bus is supervised by a qualified bus attendant. Students are supervised during boarding and drop-off.',
            H_(26), 'Young pupils in yellow uniforms smiling in a corridor decorated with a jungle mural', URL['transport'], 'Transportation'),
           ('02', 'Learning that connects', 'We engage students in the learning process and directly connect their learning to the real world, with teaching approaches that suit various learning styles.',
            H_(25), 'Pupils at their desks facing their teacher and an interactive screen', URL['values'], 'Our core values'),
           ('03', 'Experiment and explore', 'Six educational science labs, three in the boys’ section and three in the girls’ section. All school labs are certified by the Cambridge Examinations Board.',
            A_(51), 'A group in white lab coats behind a bench in a science laboratory', PAGE['science'], 'Science labs'),
           ('04', 'Time to read', 'The school library encourages students to do supplemental reading in both Arabic and English, with a professional librarian always present to help.',
            A_(41), 'Pupils reading at long tables in the school library', PAGE['library'], 'Library'),
           ('05', 'A healthy break', 'A well-fed child is always an attentive person. The school canteens provide students with healthy snacks and drinks during break times.',
            A_(55), 'Pupils at the counter of the school canteen', PAGE['canteen'], 'Canteens'),
           ('06', 'Keeping fit', 'Five fully equipped gymnasiums and a shaded green stadium for football, gymnastics and athletics. Our motto is: sound bodies have sound minds.',
            A_(49), 'Girls exercising on step platforms in a gymnasium', PAGE['gym'], 'Gymnasiums'),
           ('07', 'Beyond lessons', 'Activities such as aerobics, basketball, volleyball, football, martial arts, science clubs, and arts and crafts are offered, so there is something for the interests of all students.',
            A_(46), 'Girls building a robotics project together', PAGE['activities'], 'Co-curricular activities')]
    S.append(section('a-day', '12', [head('a-day', 'A Day at T.I.S.', 'From the school gate to after-school clubs',
        'Follow a school day at T.I.S.: safe transport, engaging lessons, modern facilities and activities that help every student grow.') ,
        col('a-day-tc', W12, [timeline('a-day-tl', [(no, t, f'<p>{b}</p>' + more(u, l), img, alt) for no, t, b, img, alt, u, l in day], 'tr-timeline')], 'col-md-12', 'tr-timeline-c')],
        'tis-r-x-day tr-slant', bg='#eef4f0', pad=P(70, 120), label='A · A day at T.I.S. (Timeline addon)'))
    S.append(section('a-care-h', '12', [head('a-care', 'Student Services', 'Looked after all day',
        'Health, guidance and good food are part of every school day, and our advisers help older students plan what comes next.')],
        'tis-r-x-care', pad=P(110, 40), label='A · Student services: heading'))
    S.append(section('a-care', '3,3,3,3', flips('a-fl', SERVICES), 'tis-r-x-care tr-flips', pad=P(0, 110), label='A · Student services (Flip Box addons)'))
    year = [(H_(9), 'Young pupils in costumes from around the world in front of an aeroplane backdrop'), (A_(58), 'A smiling pupil wearing a paper whale hat'),
            (H_(13), 'Students in traditional dress sitting in a heritage tent'), (A_(59), 'Pupils in astronaut costumes in front of a space display'),
            (H_(16), 'Two girls in traditional dress drawing together at a long table'), (A_(47), 'A boys’ football team lined up on the green stadium'),
            (H_(6), 'A pupil in a top hat speaking into a microphone on stage'), (H_(18), 'Boys in traditional dress standing together')]
    S.append(section('a-year', '12', [head('a-year', 'The School Year', 'A calendar full of moments to remember',
        'Our academic programmes offer a wide variety of co-curricular activities to supplement formal learning.'),
        col('a-year-c', W12, [chips('a-year-ch', ACTIVITIES), icarousel('a-year-ca', year, 'tr-carousel'),
                              buttons('a-year-b', [('Co-Curricular Activities', PAGE['activities'], 'primary', False), ('Events', URL['events'], 'outline', False)])], 'col-md-12', 'tr-year-c')],
        'tis-r-x-year', bg='#f4f6f9', pad=P(100, 100), label='A · The school year (Image Carousel addon)'))
    S.append(section('a-stages', '12', [head('a-st', 'Our Educational Journey', 'From first steps to graduation', JOUR),
        col('a-st-c', W12, [stage_tabs('a-st-tabs')], 'col-md-12', 'tr-tabs-c')], 'tis-r-x-stages', bg='#eef4f0', pad=P(100, 120), label='A · Stages (Tab addon)'))
    S.append(ap('Admissions information: heading')); S.append(ap('Admissions information: steps and office'))
    S.append(ap('News (Articles addon)')); S.append(ap('Admissions')); S.append(ap('Accreditations: text and logos'))

# ------------------------------------------------------------------ B · EXPLORE THE CAMPUS
def design_b():
    S.append(section('b-intro', '12', [col('b-in-c', W12, [text('b-in-k', '<p>Who We Are</p>', 'tis-k'), heading('b-in-h', 'A community of leaders and learners'),
        text('b-in-t', f'<p class="tis-lead">{LEAD}</p><p>{ABOUT2}</p>'), buttons('b-in-b', BTN_ABOUT)], 'col-md-12', 'tr-center')],
        'tis-r-x-intro', pad=P(100, 110), label='B · Welcome'))
    places = [('Library', 'Reading in Arabic and English', 'fas fa-book-open-reader', A_(41), 'Pupils reading at long tables in the school library', 1500, 999,
               'A great deal of emphasis is placed on reading. The school library supports the instructional programme by encouraging students to do supplemental reading in both Arabic and English, with a professional librarian always present to help.',
               ['English, Arabic and Islamic books', 'Encyclopedias and reference materials', 'A professional librarian'], PAGE['library']),
              ('Science Labs', 'Six labs certified by Cambridge', 'fas fa-flask', A_(51), 'A group in white lab coats behind a bench in a science laboratory', 1500, 1060,
               'Science labs where students experiment and explore. T.I.S. provides six educational science labs, three in the boys’ section and three in the girls’ section. All school labs are certified by the Cambridge Examinations Board.',
               ['Science Lab', 'Physics Lab', 'Biology Lab', 'Chemistry Lab'], PAGE['science']),
              ('Computer and Innovation Labs', 'VR, robotics and gaming', 'fas fa-vr-cardboard', A_(45), 'Pupils wearing virtual reality headsets around a table', 1500, 1000,
               'Technology has become an integral part of education. T.I.S. has eight well-equipped computer labs, and state-of-the-art Virtual Reality (VR), Robotics and Gaming laboratories that offer immersive, technology-enhanced learning experiences.',
               ['8 computer labs', '26 computers in each lab', 'VR, Robotics and Gaming'], PAGE['computer']),
              ('Gymnasiums', 'Sound bodies have sound minds', 'fas fa-dumbbell', A_(49), 'Girls exercising on step platforms in a gymnasium', 1500, 1000,
               'Gym halls are very well equipped with the latest sports equipment that serves all ages. There are five fully equipped gymnasiums in the school, open during P.E. classes and on Thursdays after school for the Thursday club.',
               ['5 gymnasiums', 'An area for aerobics', 'Thursday club'], PAGE['gym']),
              ('Green Stadium and Courts', 'Shaded, safe and floodlit', 'fas fa-futbol', A_(48), 'The shaded green stadium with its artificial grass pitch', 1500, 999,
               'A green playground covered with safe manufactured grass, shaded to screen the sunlight in the morning and lit for evening matches. The courts are used for basketball, badminton, football and volleyball.',
               ['Football', 'Basketball', 'Badminton', 'Volleyball'], PAGE['courts']),
              ('Canteens', 'Healthy snacks and drinks', 'fas fa-apple-whole', A_(55), 'Pupils at the counter of the school canteen', 1500, 999,
               'A well-fed child is always an attentive person. Keeping this in mind, the T.I.S. canteens provide students with healthy snacks and drinks during break times.',
               ['Healthy snacks', 'Open at break times', 'Supervised by duty teachers'], PAGE['canteen']),
              ('Clinic', 'Health first', 'fas fa-stethoscope', A_(56), 'The school doctor and nurse with a pupil in the school clinic', 1500, 1000,
               'A full-time school doctor and a school nurse run the school clinic. Their work focuses on preventive, curative and educational matters.',
               ['Full-time doctor', 'School nurse', 'Health education'], PAGE['clinic'])]
    panes = []
    for i, (t, sub, ic, img, alt, w_, h_, body, facts, u) in enumerate(places):
        lis = ''.join(f'<li>{f}</li>' for f in facts)
        panes.append({"title": t, "subtitle": sub, "image_or_icon": "icon", "icon": ic, "item_visibility": True,
                      "content": f'<div class="tr-place"><div class="tr-place-i">{rimg(img, alt, w_, h_, i > 0)}</div><div class="tr-place-b"><p class="tr-tag">{sub}</p><h3>{t}</h3><p>{body}</p>'
                                 f'<ul class="tr-facts">{lis}</ul>{more(u, "Visit the " + t.lower() + " page")}</div></div>'})
    for n, pn in enumerate(panes): pn['content'] = inner(f'b-ex-tabs-i{n}', pn['content'])
    ex = native('tab', 'b-ex-tabs', 'tr-tabs tr-explorer', style='pills', nav_position='nav-top', sp_tab_item=panes)
    S.append(section('b-campus', '12', [head('b-ex', 'Explore the Campus', 'Choose a place and step inside',
        'Modern facilities support learning, sport and wellbeing across the school. Pick one to see it.'), col('b-ex-c', W12, [ex], 'col-md-12', 'tr-tabs-c')],
        'tis-r-x-campus tr-slant', bg='#eef4f0', pad=P(70, 150), label='B · Campus explorer (Tab addon)'))
    S.append(figbar('b-figs', FACTS, 'tr-figs-b', 'B · Campus in numbers'))
    prog_txt = ['Comprehensive feedback on students’ strengths and weaknesses in the key curriculum areas: English, Mathematics and Science.',
                'Qualifications with international credibility, widely accepted as prestigious university entrance qualifications.',
                'The American Diploma Programme for Grades 9 to 12. T.I.S. has been a certified SAT examination centre since May 2017.',
                'Measures of Academic Progress assessments measure our students’ growth and learning needs.',
                'T.I.S. prepares its students to appear for the official French external examination.']
    S.append(section('b-progs-h', '12', [head('b-pr', 'Academic Programmes', 'International pathways, recognised qualifications', PROGT)], 'tis-r-x-progs', pad=P(150, 40), label='B · Programmes: heading'))
    S.append(section('b-progs', '12', [col('b-pr-c', W12, [feature(f'b-p{i}', t, u, icon=ic, body=f'<p class="tr-tag">{tag}</p><p class="tr-reveal">{prog_txt[i]}</p>', cls='tr-prog', delay=70 * i, btn='Explore')
        for i, (t, tag, u, ic) in enumerate(PROGS)], 'col-md-12', 'tr-progs')], 'tis-r-x-progs', pad=P(0, 130), label='B · Programmes (Feature addons)'))
    council = [('I', 'Nomination and class vote', 'Students nominate themselves, and each student votes for two nominees among their classmates. Two students from each class are announced winners.'),
               ('II', 'Campaigns and Election Day', 'Nominees campaign and prepare a speech for Election Day. The winners are declared the official members of the Student Council.'),
               ('III', 'Choosing the officers', 'The President, Vice President, Secretary and Treasurer of the Student Council are selected.')]
    acts = ''.join(f'<li>{a_}</li>' for a_ in ACTIVITIES)
    S.append(section('b-life', '6,6', [
        col('b-li-a', W6, [text('b-li-k', '<p>Student Life</p>', 'tis-k'), heading('b-li-h', 'Students with a voice'),
            text('b-li-t', '<p>Keeping students in the decision-making process ensures that students feel ownership and a connection to the school they attend. Student Council elections take place in three stages.</p>')] +
            [blocknumber(f'b-li-s{i}', no, t, f'<p>{b}</p>', cls='tr-cstep', delay=110 * i) for i, (no, t, b) in enumerate(council)] +
            [buttons('b-li-b', [('Student Council', URL['council'], 'primary', False)])], 'col-md-6', 'tr-life-a'),
        col('b-li-b2', W6, [image('b-li-i', H_(11), 'Boys in school uniform with lanyards smiling together', 'tis-img tr-life-i', 1920, 900, a=True),
            text('b-li-act', f'<p class="tis-k">Co-Curricular Activities</p><h3>Something for every interest</h3><ul class="tr-acts">{acts}</ul>{more(PAGE["activities"], "See all activities")}', 'tr-acts-card')],
            'col-md-6', 'tr-life-b')],
        'tis-r-x-life tis-dark tr-slant', bg='#17426f', pad=P(90, 120), label='B · Student life'))
    safe = [('A safe campus', 'Comprehensive safety plans are in place to address a wide range of potential emergencies. Fire drills are conducted at least once a month while school is in session, and all exits are inspected daily.', PAGE['safety'], 'Safety and security'),
            ('School transport', 'School buses are operated by trained and experienced drivers. Each bus is supervised by a qualified bus attendant, and buses are regularly inspected and maintained to meet safety standards.', PAGE['bus'], 'Transportation'),
            ('Health first', 'A full-time school doctor and a school nurse run the school clinic. Their work focuses on preventive, curative and educational matters.', PAGE['clinic'], 'Clinic'),
            ('Guidance and counselling', 'Social workers provide social and emotional guidance and counselling services to our students and their families.', PAGE['counsel'], 'Counselling')]
    S.append(section('b-safe', '5,7', [
        col('b-sa-a', W5, [text('b-sa-k', '<p>Safe and Cared For</p>', 'tis-k'), heading('b-sa-h', 'A safe and secure learning environment'),
            text('b-sa-t', '<p>Thamer International Schools are committed to providing a safe and secure learning environment for all students.</p>'),
            image('b-sa-i', A_(56), 'The school doctor and nurse with a pupil in the school clinic', 'tis-img tr-safe-i', 1500, 1000, a=True)], 'col-md-5', 'tr-safe-a'),
        col('b-sa-b', W7, [anim(accordion('b-sa-acc', [(t, f'<p>{b}</p>' + more(u, l)) for t, b, u, l in safe], 'tr-acc'))], 'col-md-7', 'tr-safe-b')],
        'tis-r-x-safe', pad=P(120, 120), label='B · Safe and cared for (Accordion addon)'))
    S.append(section('b-steps-h', '12', [head('b-st', 'Admissions Information', 'Your path to T.I.S.', PATH)], 'tis-r-x-steps tr-slant', bg='#eef4f0', pad=P(70, 44), label='B · Admission steps: heading'))
    S.append(section('b-steps', '12', [col('b-st-c', W12, [blocknumber(f'b-st-s{i}', f'{i + 1:02d}', t, step_body(b, u, l).replace('tx-more', 'tr-more'), cls='tr-step', delay=100 * i)
        for i, (t, b, u, l) in enumerate(STEPS)], 'col-md-12', 'tr-steps'),
        ], 'tis-r-x-steps', bg='#eef4f0', pad=P(0, 44), label='B · Admission steps'))
    S.append(section('b-office', '12', [col('b-of-c', W12, [text('b-of-t', OFFICE_HEAD + OFFICE, 'tr-office'),
        buttons('b-of-b', [('Register Now', URL['register'], 'primary', False), ('Admission Policy', URL['admissions'], 'outline', False), ('Tuition Fees', URL['fees'], 'outline', False)])],
        'col-md-12', 'tr-office-c')], 'tis-r-x-steps', bg='#eef4f0', pad=P(0, 110), label='B · Admission Office'))
    S.append(ap('News (Articles addon)')); S.append(ap('Admissions')); S.append(ap('Accreditations: text and logos'))

# ------------------------------------------------------------------ C · PROOF FIRST
def design_c():
    sc = native('articles_scroller', 'c-sp-sc', 'tr-spot', addon_style='carousel', catid=['93'], tagids=[], post_type='', ordering='latest', include_subcat=1, thumb_size='image_thumbnail',
                article_scroll_limit=6, number_of_items=2, carousel_type=1, number_of_items_tab=2, number_of_items_mobile=1, gap=24, move_slide=1, slide_speed=700,
                carousel_autoplay=0, carousel_touch=1, carousel_arrow=1, carousel_indicators=1, show_intro=1, intro_limit=140, image_bg=0)
    S.append(section('c-spot', '12', [head('c-sp', 'Achievements', 'Results that speak for themselves',
        'T.I.S. continues to demonstrate its commitment to academic excellence through recent achievements and ongoing efforts to secure prestigious educational accreditations.'),
        col('c-sp-c', W12, [sc, buttons('c-sp-b', [('All Achievements', URL['achievements'], 'primary', False), ('Awards', PAGE['awards'], 'outline', False)])], 'col-md-12', 'tr-spot-c')],
        'tis-r-x-spot', pad=P(100, 150), label='C · Achievement spotlight (Articles Scroller addon)'))
    S.append(figbar('c-figs', FIGS, 'tr-figs-c', 'C · Figures'))
    S.append(section('c-proof', '12', [col('c-pf-c', W12, [text('c-pf-k', '<p>Accreditations and Recognition</p>', 'tis-k'), heading('c-pf-h', 'Recognised by leading international bodies')] +
        logo_images('c-lg', 9) + [buttons('c-pf-b', [('View Our Accreditations', URL['accred'], 'outline', False)])], 'col-md-12', 'tr-logos')],
        'tis-r-x-proof', bg='#eef4f0', pad=P(150, 100), label='C · Accreditations'))
    beliefs = ['Students are our highest priority.', 'Providing quality education directs the board’s decisions.',
               'Engaging the students in the learning process and directly connecting their learning to the real world.',
               'Diversifying the teaching approaches and strategies to best suit various learning styles.', 'Securing a safe and comfortable physical environment.',
               'Seeking up-to-date technological, instructional and research advances to enhance teaching.',
               'Fostering a multicultural environment to graduate globally broad-minded students.']
    vis = [('Our Vision', '', '<p class="tr-quote">To passionately deliver a unique academic experience that prepares our students to be socially responsible leaders in global communities and highly self-motivated learners in prestigious universities worldwide.</p>'),
           ('Our Mission', '', '<p class="tr-quote tr-quote-s">To create viable educational opportunities to our learners, respect the idiosyncratic needs of our students, secure a safe and innovative learning environment by continually incorporating rapidly evolving technologies in instruction for student benefit which will help evolve a comprehensive development of our learners and engage educators, administrators and stakeholders to constantly enhance our long-cherished “community of leaders and learners”.</p>'),
           ('Our Beliefs', '', '<ul class="tr-beliefs">' + ''.join(f'<li>{b}</li>' for b in beliefs) + '</ul>')]
    S.append(section('c-vision', '5,7', [
        col('c-vi-a', W5, [text('c-vi-k', '<p>Core Values</p>', 'tis-k'), heading('c-vi-h', 'What we stand for'), text('c-vi-m', MOTTO, 'tis-motto tr-motto'),
            image('c-vi-i', H_(8), 'Girls in school uniform sitting together on the grass', 'tis-img tr-vision-i', 1920, 900, a=True),
            buttons('c-vi-b', [('Our Core Values', URL['values'], 'primary', False)])], 'col-md-5', 'tr-vision-a'),
        col('c-vi-b2', W7, [anim(tabs('c-vi-tabs', vis, 'tr-tabs tr-vision-tabs'))], 'col-md-7', 'tr-vision-b')],
        'tis-r-x-vision', pad=P(120, 120), label='C · Vision, mission and beliefs (Tab addon)'))
    S.append(section('c-principal', '5,7', [
        col('c-pr-a', W5, [image('c-pr-i', HOME('home-4.jpg'), PHOTO['home-4.jpg'], 'tis-img tr-principal-i', 1668, 659, a=True)], 'col-md-5', 'tr-principal-a'),
        col('c-pr-b', W7, [text('c-pr-k', '<p>Message from the Principal</p>', 'tis-k'),
            text('c-pr-q', '<blockquote><p>At T.I.S., we are committed to delivering a high-quality international education that prepares students for the challenges and opportunities of a rapidly changing world.</p>'
                 '<p>We strongly believe that a good education is the foundation for life. Alongside academic excellence, we place strong emphasis on character development, ethical values, and essential life skills.</p>'
                 '<footer>Academic Director, Thamer International Schools</footer></blockquote>', 'tr-message'),
            buttons('c-pr-b1', [('Read the Full Message', URL['principal'], 'primary', False)])], 'col-md-7', 'tr-principal-b')],
        'tis-r-x-principal tr-slant', bg='#f4f6f9', pad=P(80, 120), label='C · Message from the Principal', center=True))
    awards = [(A_(n), alt) for n, alt in [(1, 'Cognia certificate of accreditation for Thamer International Schools'), (40, 'Cambridge International Education certificate of registration'),
              (8, 'British Council certificate of appreciation'), (13, 'British Council International School Award certificate'), (39, 'Certificate of accreditation for Thamer International Schools'),
              (5, 'Certificate of thanks and appreciation in Arabic'), (20, 'Certificate of appreciation in Arabic'), (30, 'Certificate of thanks and appreciation in Arabic')]]
    S.append(section('c-awards', '12', [head('c-aw', 'Awards', 'A wall of recognition', 'T.I.S. perseveres to acquire the accreditations needed to reach the pinnacle of academic excellence.'),
        col('c-aw-c', W12, [icarousel('c-aw-ca', awards, 'tr-carousel tr-awards', n=(4, 4, 3, 2, 1), h=(340, 340, 320, 300, 300), autoplay=0),
                            buttons('c-aw-b', [('View All Awards', PAGE['awards'], 'outline', False)])], 'col-md-12', 'tr-year-c')],
        'tis-r-x-awards', pad=P(110, 110), label='C · Awards (Image Carousel addon)'))
    S.append(section('c-why-h', '12', [head('c-wh', 'Why Choose T.I.S.?', 'Students are our highest priority', WHY)], 'tis-r-x-why tr-slant', bg='#eef4f0', pad=P(70, 40), label='C · Why: heading'))
    S.append(section('c-why', '3,3,3,3', flips('c-fl', [(ic, t, 'Why T.I.S.', b, '') for ic, t, b in REASONS]), 'tis-r-x-why tr-flips', bg='#eef4f0', pad=P(0, 110), label='C · Why (Flip Box addons)'))
    prog_links = ''.join(f'<li><a href="{u}"><i class="{ic}" aria-hidden="true"></i><span><strong>{t}</strong><small>{tag}</small></span></a></li>' for t, tag, u, ic in PROGS)
    S.append(section('c-stages', '12', [head('c-st', 'Our Educational Journey', 'From first steps to graduation', JOUR),
        col('c-st-c', W12, [stage_tabs('c-st-tabs'), text('c-st-pr', f'<p class="tr-pl-k">Academic programmes</p><ul class="tr-proglinks">{prog_links}</ul>', 'tr-proglinks-w')], 'col-md-12', 'tr-tabs-c')],
        'tis-r-x-stages tr-white', pad=P(110, 120), label='C · Stages and programmes (Tab addon)'))
    faq = [('Does T.I.S. maintain waiting lists?', 'Yes, when necessary. As an international school, Thamer International Schools has a continuous turnover of students. This means that when you apply, our classes may be full and we will open a waiting list according to the Admissions Policy for the respective grade level concerned.', '/admissions/information/faq/admission/does-tis-maintain-waiting-lists'),
           ('Where are teachers recruited from?', 'Our teaching staff are recruited from some of the top independent schools and from other international schools throughout the world. The school receives a large number of applications for teaching positions and teachers are appointed exclusively on merit.', '/admissions/information/faq/miscellaneous/where-are-teachers-recruited-from'),
           ('How do school and parents communicate with each other?', 'The relationship between home and school is of paramount importance in a child’s education. This makes two-way communication a critical factor in the partnership between parents and the school.', '/admissions/information/faq/communication/how-do-school-and-parents-communicate-with-each-other'),
           ('Is technology used in the classroom?', 'Our students operate in an increasingly digital and global world. To prepare our students as effective 21st century citizens, we need to equip them with the relevant technology skills and teach them how to use them responsibly.', '/admissions/information/faq/technology/is-technology-used-in-the-classroom'),
           ('When does the academic year begin?', 'The start of the academic year is subject to the schedule assigned by the Minister of Education, KSA. School usually commences after a long summer break, during August or September.', '/admissions/information/faq/miscellaneous/when-does-the-academic-year-begin')]
    S.append(section('c-faq', '5,7', [
        col('c-fq-a', W5, [text('c-fq-k', '<p>Frequently Asked Questions</p>', 'tis-k'), heading('c-fq-h', 'Questions parents ask'),
            text('c-fq-t', f'<p>{PATH}</p>'), buttons('c-fq-b', [('Browse All Questions', PAGE['faq'], 'primary', False), ('Make an Enquiry', URL['enquiry'], 'outline', False)])], 'col-md-5', 'tr-safe-a'),
        col('c-fq-b2', W7, [anim(accordion('c-fq-acc', [(q, f'<p>{a_}</p>' + more(U(u), 'Read the full answer')) for q, a_, u in faq], 'tr-acc'))], 'col-md-7', 'tr-safe-b')],
        'tis-r-x-faq', bg='#f4f6f9', pad=P(110, 110), label='C · Questions parents ask (Accordion addon)'))
    S.append(ap('Admissions'))

{'a': design_a, 'b': design_b, 'c': design_c}[DESIGN]()

# Visitors who ask for reduced motion: the native carousels start with autoplay switched off (they read this attribute when they start).
CALM = ('<script>(function(){if(!window.matchMedia||!matchMedia("(prefers-reduced-motion: reduce)").matches)return;'
        'document.addEventListener("DOMContentLoaded",function(){document.querySelectorAll(".sppb-carousel-extended[data-autoplay]").forEach(function(e){e.setAttribute("data-autoplay","0")});'
        'document.querySelectorAll(".sppb-articles-carousel-wrap[data-autoplay]").forEach(function(e){e.setAttribute("data-autoplay","false")})},true)})();</script>')
def _raw(x):
    if isinstance(x, dict):
        if x.get('name') == 'raw_html': return x
        for v in x.values():
            r = _raw(v)
            if r: return r
    elif isinstance(x, list):
        for v in x:
            r = _raw(v)
            if r: return r
_r = _raw(S[0]); assert _r is not None
_r['settings']['html'] += '\n' + CALM
finish('/tmp/claude-0/s/203032586177/scratchpad/out/v12' + DESIGN, ['v6.css', 'vr.css'])
