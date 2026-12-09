"""T.I.S. homepage, design B ("Editorial"): same hero as the other designs, light magazine-style layout, native SP Page Builder addons."""
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
exec(open(W + 'v6_build.py').read().split('\n# 2 WHO WE ARE')[0])   # helpers + the hero section (S == [hero])
P0 = PAD('0px 0px 0px 0px', '0px 0px 0px 0px', '0px 0px 0px 0px', '0px 0px 0px 0px', '0px 0px 0px 0px')
FIGS = [(25, '+', 'Years of experience'), (15000, '+', 'Students and alumni'), (50, '+', 'Clubs and activities'), (450, '+', 'Employees and teachers')]
REASONS = [('fas fa-award', 'Excellence beyond the classroom', 'Academic achievement goes hand in hand with character building, leadership and ethical development.'),
           ('fas fa-handshake-angle', 'A balanced and caring environment', 'A safe, supportive and inspiring place for academic, creative, sporting and personal growth.'),
           ('fas fa-users', 'A diverse and inclusive community', 'Every student is valued, encouraged and supported to reach their full potential.'),
           ('fas fa-graduation-cap', 'Dedicated educators, outstanding results', 'Strong results in internal and external examinations, driven by highly qualified, passionate educators.')]
STAGES = [('Kindergarten', 'Early years', 'about-60.jpg', 'Kindergarten pupils playing with modelling dough with their teacher', URL['primary'], 'A caring, playful start where our youngest learners build curiosity and confidence.', 1500, 1000),
          ('Primary', 'Up to Grade 5', 'slide-26.jpg', 'Young pupils in yellow uniforms smiling in a corridor decorated with a jungle mural', URL['primary'], 'The primary curriculum develops each learner’s skills in the core subjects.', 1920, 900),
          ('Lower Secondary', 'Grades 6–8', 'slide-7.jpg', 'Two pupils dressed as characters from a story, holding wands, on a book day', URL['lower'], 'Prepares students for the senior school, combining both American and British standards.', 1920, 900),
          ('Upper Secondary', 'Grades 9–12', 'slide-27.jpg', 'Upper secondary students in lab coats in a science laboratory', URL['upper'], 'Two programmes, British and American; each learner chooses to be placed in one of them.', 1920, 900)]
PROGS = [('Cambridge Checkpoint', 'British Programme', URL['checkpoint'], 'fas fa-clipboard-check'), ('IGCSEs and A Levels', 'British Programme', URL['igcse'], 'fas fa-book-open'),
         ('American Programme', 'Upper secondary', URL['american'], 'fas fa-flag-usa'), ('MAP Assessments', 'NWEA', URL['map'], 'fas fa-chart-line'),
         ('DELF', 'French language', URL['delf'], 'fas fa-language')]
STEPS = [('Make an enquiry', 'Share a few details and we will send you information about your child’s study options. You can expect to hear from us within a day.', URL['enquiry'], 'Make an Enquiry'),
         ('Visit and meet us', 'Visit the Admission Office to meet our registrar or schedule a school tour.', '', ''),
         ('Apply online', 'Submit a fully completed application, with accurate information and the relevant supporting documents.', URL['register'], 'Register Now'),
         ('Entrance assessment and interview', 'Students are considered after submitting all required documents and completing the entrance assessment and interview.', URL['entrance'], 'Entrance Exam'),
         ('Evaluation and placement', 'The Admission Committee reviews academic records, including transcripts and report cards, to decide eligibility and grade placement.', '', '')]
TILES = [(URL['admissions'], 'Admission Policy', 'fas fa-file-lines'), (URL['fees'], 'Tuition Fees', 'fas fa-money-bill-wave'), (URL['payment'], 'Payment Policy', 'fas fa-credit-card'),
         (URL['withdrawal'], 'Withdrawal Policy', 'fas fa-right-from-bracket'), (URL['transport'], 'Transportation', 'fas fa-bus'), (URL['faq'], 'FAQ', 'fas fa-circle-question')]
LOGOS = [('01-pearson-edexcel.png', 'Pearson Edexcel Approved Centre', 699, 220), ('02-college-board.png', 'College Board', 670, 128),
         ('03-cambridge.png', 'Cambridge International School', 772, 256), ('04-saudi-leading-schools.png', 'Saudi Leading Schools', 569, 310),
         ('05-iso-9001-ias.png', 'ISO 9001:2015 certified (IAS, BQSR)', 440, 440), ('06-aroqa.png', 'AROQA School Accreditation', 464, 464),
         ('07-cognia.png', 'Cognia accredited', 455, 452), ('08-british-council.png', 'British Council International School Award', 680, 540),
         ('09-oxfordaqa.png', 'Oxford International AQA Examinations Approved Centre', 633, 560)]
OFFICE = ('<ul><li><strong>Sunday to Thursday</strong> 8:00 a.m. to 3:00 p.m., throughout the school year</li>'
          '<li><strong>Telephone</strong> <a href="tel:+966126392400">+966 12 639 2400</a> or <a href="tel:+966126986400">+966 12 698 6400</a>, extension 313</li></ul>')

def news_section(cls, bg):
    art = copy.deepcopy(find('6a4b9990-40fa-44a5-9ef2-3879f66f1238')); s = art['settings']
    s.update(article_heading_selector='h3', show_intro=1, intro_limit=120, intro_color='#4b5f77', article_title_text_color='#17426f', article_title_text_color_hover='#2b6843',
             date_color='#4b5f77', readmore_text='Read more', readmore_color='#2b6843', readmore_color_hover='#235638', readmore_status='normal', border=0, border_width=0, border_color='',
             radius=18, border_radius=18, content_radius=18, image_radius=0, show_boxshadow=0, background_color='#ffffff', link_articles=0)
    s['class'] = 'tis-news'; s['global_text_color'] = ''; s['article_title_margin_top'] = R('0')
    return section('news', '12', [col('news-c', W12, [
        text('news-k', '<p>Latest News</p>', 'tis-k'), heading('news-h', 'News and achievements'),
        text('news-p', '<p>T.I.S. continues to demonstrate its commitment to academic excellence through recent achievements and ongoing efforts to secure prestigious educational accreditations.</p>', 'tis-intro'),
        art,
        buttons('news-btns', [('View All News', URL['news'], 'primary', False), ('Events', URL['events'], 'outline', False), ('Achievements', URL['achievements'], 'outline', False)])],
        'col-md-12', 'tis-head')], cls, bg=bg, pad=PAD('100px 0px 100px 0px', '90px 0px 90px 0px', '72px 0px 72px 0px', '56px 0px 56px 0px', '48px 0px 48px 0px'), label='News (Articles addon)')

def logo_images(prefix, per_row):
    out = []
    for i, (f, t, w, h) in enumerate(LOGOS):
        x = image(f'{prefix}{i}', LOGO(f), t, 'tis-logo', w, h); x['settings']['link'] = link(URL['accred']); x['settings']['position'] = 'sppb-text-center'
        k = 14 + 2 * (i % per_row) + 2 * (i // per_row)
        out.append(interact(x, [(0, {'rotate': 10, 'opacity': 0}), (k, {'rotate': 0, 'opacity': 1}), (100, {'rotate': 0})]))
    return out

def finish(out_dir, css_files):
    css = '\n'.join(open(W + f).read() for f in css_files)
    json.dump(S, open(out_dir + '/content.json', 'w'), ensure_ascii=False); open(out_dir + '/page.css', 'w').write(css)
    res = copy.deepcopy(d); res['template'] = json.dumps(S, ensure_ascii=False, separators=(',', ':')); res['css'] = css
    json.dump(res, open(out_dir + '/tis-homepage.json', 'w'), ensure_ascii=False, separators=(',', ':'))
    import collections
    print('sections', len(S), dict(collections.Counter(a['name'] for s_ in S for c_ in s_['columns'] for a in c_['addons'])), 'css', len(css))

if __name__ == '__main__':
    # B1 MISSION STATEMENT: large type right after the video, then the four figures
    S.append(section('b-intro', '7,5', [
        col('b-in-a', W7, [text('b-in-k', '<p>Who We Are</p>', 'tis-k'), heading('b-in-h', 'A community of <span>leaders</span> and <span>learners</span>', 'h2', 'tis-h tb-big')], 'col-md-7'),
        col('b-in-b', W5, [text('b-in-t', '<p class="tis-lead">Thamer International Schools (T.I.S.) is a private, independent day school in Jeddah, serving both the local and the expatriate communities.</p>'
                                '<p>As an international, selective and non-discriminative school, T.I.S. brings academic excellence, character development, leadership and innovation together. It is co-educational from Pre-K to Grade 4 and segregated from Grade 5 until the year of graduation.</p>'),
                           buttons('b-in-btns', [('Learn More About T.I.S.', URL['about'], 'primary', False), ('Our Core Values', URL['values'], 'outline', False)])], 'col-md-5'),
    ], 'tis-r-b-intro', pad=PAD('110px 0px 56px 0px', '100px 0px 52px 0px', '84px 0px 44px 0px', '64px 0px 36px 0px', '56px 0px 32px 0px'), label='B · Mission statement'))
    S.append(section('b-stats', '12', [col('b-st-c', W12, [counter(f'b-st{i}', n, sfx, lab, cls='tis-num tb-num', delay=90 * i) for i, (n, sfx, lab) in enumerate(FIGS)], 'col-md-12', 'tb-stats')],
                     'tis-r-b-stats', pad=PAD('0px 0px 110px 0px', '0px 0px 100px 0px', '0px 0px 84px 0px', '0px 0px 64px 0px', '0px 0px 56px 0px'), label='B · Figures'))

    # B2 WHY: heading row, then a bento grid of photos and tiles
    S.append(section('b-why-h', '12', [col('b-wh-c', W12, [
        text('b-wh-k', '<p>Why Choose T.I.S.?</p>', 'tis-k'), heading('b-wh-h', 'Students are our highest priority'),
        text('b-wh-p', '<p>T.I.S. is highly committed to providing students with the best level of education: an international environment, dedicated educators, modern facilities and a culture of leadership and student empowerment.</p>', 'tis-intro')],
        'col-md-12', 'tis-head')], 'tis-r-b-why', bg='#eef4f0', pad=PAD('110px 0px 44px 0px', '100px 0px 40px 0px', '84px 0px 36px 0px', '64px 0px 28px 0px', '56px 0px 24px 0px'), label='B · Why: heading'))
    S.append(section('b-bento', '12', [col('b-be-c', W12, [
        image('b-be-p1', HOME('slide-5.jpg'), 'Smiling girls giving a thumbs-up as they crowd into a classroom doorway', 'tis-img tb-p1', a=True),
        text('b-be-m', '<p class="tb-mk">Our motto</p><p class="tb-mq">“Students &amp; Staff First”</p>', 'tb-motto'),
        *[feature(f'b-be-r{i}', t, '', icon=ic, body=f'<p>{b}</p>', pos='after', cls='tb-tile', delay=90 * i) for i, (ic, t, b) in enumerate(REASONS)],
        image('b-be-p2', HOME('slide-24.jpg'), 'A student in boxing gloves training in front of a “Start training” wall mural', 'tis-img tb-p2', a=True),
        buttons('b-be-btns', [('Message from the Principal', URL['principal'], 'primary', False), ('Student Council', URL['council'], 'outline', False)])],
        'col-md-12', 'tb-bento')], 'tis-r-b-why', bg='#eef4f0', pad=PAD('0px 0px 110px 0px', '0px 0px 100px 0px', '0px 0px 84px 0px', '0px 0px 64px 0px', '0px 0px 56px 0px'), label='B · Why: bento grid'))

    # B3 JOURNEY: four arch-topped photo cards
    S.append(section('b-jour-h', '12', [col('b-jh-c', W12, [
        text('b-jh-k', '<p>Our Educational Journey</p>', 'tis-k'), heading('b-jh-h', 'From first steps to graduation'),
        text('b-jh-p', '<p>T.I.S. initiates learners on an exciting journey to acquire academic knowledge through a well-studied curriculum, one connected stage at a time.</p>', 'tis-intro')],
        'col-md-12', 'tis-head')], 'tis-r-b-jour', pad=PAD('110px 0px 48px 0px', '100px 0px 44px 0px', '84px 0px 36px 0px', '64px 0px 28px 0px', '56px 0px 24px 0px'), label='B · Journey: heading'))
    jc = []
    for i, (t, tag, img, alt, u, tx, w, h) in enumerate(STAGES):
        f = feature(f'b-js{i}', t, u, img=HOME(img), alt=alt, body=f'<p class="tb-tag">{tag}</p><p>{tx}</p>', cls='tb-stage', delay=110 * i, btn=f'Explore {t}')
        f['settings']['feature_image'] = {"src": HOME(img), "alt": alt, "width": w, "height": h}
        jc.append(col(f'b-jc{i}', W3, [f], 'col-md-3'))
    S.append(section('b-jour', '3,3,3,3', jc, 'tis-r-b-jour tis-r-b-jour-row', pad=PAD('0px 0px 120px 0px', '0px 0px 110px 0px', '0px 0px 84px 0px', '0px 0px 64px 0px', '0px 0px 56px 0px'), label='B · Journey: stages'))

    # B4 PROGRAMMES: navy band, sticky title on the left, five link rows on the right
    S.append(section('b-prog', '5,7', [
        col('b-pr-a', W5, [text('b-pr-k', '<p>Academic Programmes</p>', 'tis-k'), heading('b-pr-h', 'International pathways, recognised qualifications'),
                           text('b-pr-t', '<p>Students follow internationally recognised programmes and assessments, with a choice between the British and American routes in the upper years.</p>', 'tis-intro')], 'col-md-5', 'tb-sticky'),
        col('b-pr-b', W7, [feature(f'b-pr{i}', t, u, icon='fas fa-arrow-right', body=f'<p>{tag}</p>', pos='left', cls='tb-row', delay=70 * i) for i, (t, tag, u, ic) in enumerate(PROGS)], 'col-md-7', 'tb-rows'),
    ], 'tis-r-b-prog tis-dark', bg='#17426f', pad=PAD('110px 0px 110px 0px', '100px 0px 100px 0px', '84px 0px 84px 0px', '64px 0px 64px 0px', '56px 0px 56px 0px'), label='B · Academic programmes'))

    # B5 ADMISSIONS PATH: five steps across, then the office and the policy links
    S.append(section('b-path-h', '12', [col('b-ph-c', W12, [
        text('b-ph-k', '<p>Admissions Information</p>', 'tis-k'), heading('b-ph-h', 'Your path to T.I.S.'),
        text('b-ph-p', '<p>Admission to T.I.S. is competitive and selective. Our admissions process ensures the best possible academic and social fit for every applicant.</p>', 'tis-intro')],
        'col-md-12', 'tis-head')], 'tis-r-b-path', bg='#f4f6f9', pad=PAD('110px 0px 48px 0px', '100px 0px 44px 0px', '84px 0px 36px 0px', '64px 0px 28px 0px', '56px 0px 24px 0px'), label='B · Admissions: heading'))
    S.append(section('b-path', '12', [col('b-pa-c', W12, [
        blocknumber(f'b-pa{i}', f'{i + 1:02d}', t, f'<p>{b}</p>' + (f'<p><a href="{u}">{l}</a></p>' if u else ''), cls='tb-step', delay=100 * i) for i, (t, b, u, l) in enumerate(STEPS)],
        'col-md-12', 'tb-steps')], 'tis-r-b-path', bg='#f4f6f9', pad=PAD('0px 0px 44px 0px', '0px 0px 40px 0px', '0px 0px 36px 0px', '0px 0px 28px 0px', '0px 0px 24px 0px'), label='B · Admissions: five steps'))
    S.append(section('b-office', '5,7', [
        col('b-of-a', W5, [text('b-of-t', '<p class="tis-k">Admission Office</p><h3>We would love to meet you</h3>' + OFFICE, 'tb-office'),
                           buttons('b-of-btn', [('Register Now', URL['register'], 'primary', False)], 'tis-bg tb-office-btn')], 'col-md-5', 'tb-office-c'),
        col('b-of-b', W7, [feature(f'b-of{i}', t, u, icon=ic, pos='left', tag='p', cls='tis-tile', delay=50 * i) for i, (u, t, ic) in enumerate(TILES)], 'col-md-7', 'tb-tiles'),
    ], 'tis-r-b-path tis-r-b-office', bg='#f4f6f9', pad=PAD('0px 0px 110px 0px', '0px 0px 100px 0px', '0px 0px 84px 0px', '0px 0px 64px 0px', '0px 0px 56px 0px'), label='B · Admissions: office and policies', center=True))

    # B6 NEWS
    S.append(news_section('tis-r-news tis-r-b-news', None))

    # B7 CLOSING CALL TO ACTION: a photo panel (native section background image with a navy overlay)
    cta = section('b-cta', '7,5', [
        col('b-ct-a', W7, [text('b-ct-k', '<p>Admissions</p>', 'tis-k'), heading('b-ct-h', 'Your child’s journey to excellence starts here'),
                           text('b-ct-t', '<p>Discover an inspiring learning environment where knowledge, character and leadership come together to prepare students for a successful future.</p>', 'tis-intro'),
                           buttons('b-ct-btns', [('Make an Enquiry', URL['enquiry'], 'primary', False), ('Explore Admissions', URL['admissions'], 'outline', False)])], 'col-md-7'),
        col('b-ct-b', W5, [text('b-ct-c', f'<ul class="tb-contact"><li><strong>Visit us</strong>Thamer International Schools, Jeddah, Saudi Arabia</li><li><strong>WhatsApp</strong><a href="{URL["whatsapp"]}" target="_blank" rel="noopener">+966 12 697 7033<span class="tis-sr"> (opens in a new tab)</span></a></li><li><strong>Write to us</strong><a href="{URL["contact"]}">Send us a message</a></li></ul>', 'tb-contact-w')], 'col-md-5'),
    ], 'tis-r-b-cta tis-dark', bg='#10304f', pad=PAD('96px 0px 96px 0px', '88px 0px 88px 0px', '72px 0px 72px 0px', '56px 0px 56px 0px', '48px 0px 48px 0px'), label='B · Closing call to action', center=True)
    cta['settings'].update(background_type='image', background_image={"src": HOME('slide-26.jpg'), "width": 1920, "height": 900}, background_repeat='no-repeat', background_size='cover',
                           background_attachment='scroll', background_position='50% 50%', overlay_type='overlay_gradient',
                           gradient_overlay={"color": "rgba(16, 48, 79, 0.96)", "color2": "rgba(23, 66, 111, 0.55)", "deg": "100", "type": "linear"})
    S.append(cta)

    # B8 ACCREDITATIONS: one row of plain logos
    S.append(section('b-acc', '12', [col('b-ac-c', W12, [text('b-ac-k', '<p>Accreditations and Recognition</p>', 'tis-k', a=False), *logo_images('b-ac', 9),
                                                         buttons('b-ac-btn', [('View Our Accreditations', URL['accred'], 'outline', False)], a=False)], 'col-md-12', 'tb-logos')],
                     'tis-r-b-acc', pad=PAD('90px 0px 100px 0px', '84px 0px 92px 0px', '72px 0px 80px 0px', '56px 0px 64px 0px', '48px 0px 56px 0px'), label='B · Accreditation logos'))
    finish('/tmp/claude-0/s/203032586177/scratchpad/out/v7', ['v6.css', 'v7.css'])
