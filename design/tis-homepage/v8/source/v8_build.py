"""T.I.S. homepage, design C ("Bold"): same hero, dark navy-and-gold layout with stacked journey cards. Native SP Page Builder addons."""
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
exec(open(W + 'v7_build.py').read().split("\nif __name__ == '__main__':")[0])   # helpers, hero (S == [hero]) and the shared content lists
P = lambda a, b, c, d, e: PAD(a, b, c, d, e)

# C1 WHO WE ARE on deep navy, flowing straight out of the video: text | photo collage, then four glass figure cards
S.append(section('c-about', '6,6', [
    col('c-ab-a', W6, [text('c-ab-k', '<p>Who We Are</p>', 'tis-k'), heading('c-ab-h', 'A community of leaders and learners', 'h2', 'tis-h tc-big'),
                       text('c-ab-t', '<p class="tis-lead">Thamer International Schools (T.I.S.) is a private, independent day school in Jeddah, serving both the local and the expatriate communities.</p>'
                            '<p>As an international, selective and non-discriminative school, T.I.S. brings academic excellence, character development, leadership and innovation together. It is co-educational from Pre-K to Grade 4 and segregated from Grade 5 until the year of graduation.</p>'
                            '<ul class="tc-ticks"><li>Leaders Community</li><li>Global Learners</li><li>Unique Experience</li><li>Pre-K to Grade 12</li></ul>'),
                       buttons('c-ab-btns', [('Learn More About T.I.S.', URL['about'], 'primary', False), ('Our Core Values', URL['values'], 'outline', False)])], 'col-md-6'),
    col('c-ab-b', W6, [image('c-ab-i1', HOME('about-42.jpg'), 'Girls reading at a table in the school library', 'tis-img tc-c1', 1500, 1000),
                       image('c-ab-i2', HOME('slide-21.jpg'), 'Young pupils in a bright classroom answering their teacher beside an interactive screen', 'tis-img tc-c2'),
                       text('c-ab-badge', '<p><strong>25+</strong> years of experience</p>', 'tc-badge', a=False)], 'col-md-6', 'tc-collage'),
], 'tis-r-c-about tis-dark', bg='#10304f', pad=P('110px 0px 70px 0px', '100px 0px 64px 0px', '84px 0px 56px 0px', '64px 0px 44px 0px', '56px 0px 40px 0px'), label='C · Who We Are', center=True))
S.append(section('c-stats', '12', [col('c-st-c', W12, [counter(f'c-st{i}', n, sfx, lab, cls='tis-num tc-num', delay=90 * i) for i, (n, sfx, lab) in enumerate(FIGS)], 'col-md-12', 'tc-stats')],
                 'tis-r-c-stats tis-dark', bg='#10304f', pad=P('0px 0px 110px 0px', '0px 0px 100px 0px', '0px 0px 84px 0px', '0px 0px 64px 0px', '0px 0px 56px 0px'), label='C · Figures'))

# C2 WHY: sticky statement on the left, four numbered reasons on the right
S.append(section('c-why', '5,7', [
    col('c-wh-a', W5, [text('c-wh-k', '<p>Why Choose T.I.S.?</p>', 'tis-k'), heading('c-wh-h', 'Students are our highest priority'),
                       text('c-wh-t', '<p>T.I.S. is highly committed to providing students with the best level of education: an international environment, dedicated educators, modern facilities and a culture of leadership and student empowerment.</p>'),
                       text('c-wh-m', '<p><span>Our motto</span> “Students &amp; Staff First”</p>', 'tc-motto'),
                       buttons('c-wh-btns', [('Message from the Principal', URL['principal'], 'primary', False), ('Student Council', URL['council'], 'outline', False)])], 'col-md-5', 'tc-sticky'),
    col('c-wh-b', W7, [feature(f'c-wh-r{i}', t, '', icon=ic, body=f'<p>{b}</p>', pos='left', cls='tc-reason', delay=100 * i) for i, (ic, t, b) in enumerate(REASONS)], 'col-md-7', 'tc-reasons'),
], 'tis-r-c-why', pad=P('120px 0px 120px 0px', '110px 0px 110px 0px', '88px 0px 88px 0px', '64px 0px 64px 0px', '56px 0px 56px 0px'), label='C · Why Choose T.I.S.'))

# C3 JOURNEY: four wide cards that stack on top of each other while you scroll
S.append(section('c-jour-h', '12', [col('c-jh-c', W12, [
    text('c-jh-k', '<p>Our Educational Journey</p>', 'tis-k'), heading('c-jh-h', 'From first steps to graduation'),
    text('c-jh-p', '<p>T.I.S. initiates learners on an exciting journey to acquire academic knowledge through a well-studied curriculum, one connected stage at a time.</p>', 'tis-intro')],
    'col-md-12', 'tc-center')], 'tis-r-c-jour', bg='#eef4f0', pad=P('110px 0px 48px 0px', '100px 0px 44px 0px', '84px 0px 36px 0px', '64px 0px 28px 0px', '56px 0px 24px 0px'), label='C · Journey: heading'))
cards = []
for i, (t, tag, img, alt, u, tx, w, h) in enumerate(STAGES):
    f = feature(f'c-js{i}', t, u, img=HOME(img), alt=alt, body=f'<p class="tc-tag">{tag}</p><p>{tx}</p>', pos='left', tag='h3', cls='tc-card', btn=f'Explore {t}', a=False)
    f['settings']['feature_image'] = {"src": HOME(img), "alt": alt, "width": w, "height": h}
    cards.append(f)
S.append(section('c-jour', '12', [col('c-js-c', W12, cards, 'col-md-12', 'tc-stack')], 'tis-r-c-jour tis-r-c-jour-stack', bg='#eef4f0',
                 pad=P('0px 0px 110px 0px', '0px 0px 100px 0px', '0px 0px 84px 0px', '0px 0px 64px 0px', '0px 0px 56px 0px'), label='C · Journey: stacked cards'))

# C4 PROGRAMMES: green band with five glass tiles
S.append(section('c-prog', '12', [col('c-pr-c', W12, [
    text('c-pr-k', '<p>Academic Programmes</p>', 'tis-k'), heading('c-pr-h', 'International pathways, recognised qualifications'),
    text('c-pr-t', '<p>Students follow internationally recognised programmes and assessments, with a choice between the British and American routes in the upper years.</p>', 'tis-intro'),
    *[feature(f'c-pr{i}', t, u, icon=ic, body=f'<p>{tag}</p>', pos='after', cls='tc-prog', delay=80 * i) for i, (t, tag, u, ic) in enumerate(PROGS)]],
    'col-md-12', 'tc-progs')], 'tis-r-c-prog tis-dark', bg='#2b6843', pad=P('110px 0px 110px 0px', '100px 0px 100px 0px', '84px 0px 84px 0px', '64px 0px 64px 0px', '56px 0px 56px 0px'), label='C · Academic programmes'))

# C5 ADMISSIONS: sticky office panel on the left, the five steps on the right, policy links underneath
S.append(section('c-path', '5,7', [
    col('c-pa-a', W5, [text('c-pa-k', '<p>Admissions Information</p>', 'tis-k'), heading('c-pa-h', 'Your path to T.I.S.'),
                       text('c-pa-p', '<p>Admission to T.I.S. is competitive and selective. Our admissions process ensures the best possible academic and social fit for every applicant.</p>'),
                       text('c-pa-o', '<p class="tis-k">Admission Office</p><h3>We would love to meet you</h3>' + OFFICE, 'tc-office'),
                       buttons('c-pa-btn', [('Register Now', URL['register'], 'primary', False)], 'tis-bg tc-office-btn')], 'col-md-5', 'tc-sticky'),
    col('c-pa-b', W7, [blocknumber(f'c-pa{i}', f'{i + 1:02d}', t, f'<p>{b}</p>' + (f'<p><a href="{u}">{l}</a></p>' if u else ''), delay=100 * i) for i, (t, b, u, l) in enumerate(STEPS)],
        'col-md-7', 'tis-path'),
], 'tis-r-c-path', pad=P('120px 0px 48px 0px', '110px 0px 44px 0px', '88px 0px 36px 0px', '64px 0px 28px 0px', '56px 0px 24px 0px'), label='C · Admissions: office and steps'))
S.append(section('c-tiles', '12', [col('c-ti-c', W12, [feature(f'c-ti{i}', t, u, icon=ic, pos='left', tag='p', cls='tis-tile', delay=50 * i) for i, (u, t, ic) in enumerate(TILES)], 'col-md-12', 'tc-tiles')],
                 'tis-r-c-path tis-r-c-tiles', pad=P('0px 0px 120px 0px', '0px 0px 110px 0px', '0px 0px 88px 0px', '0px 0px 64px 0px', '0px 0px 56px 0px'), label='C · Admissions: policy links'))

# C6 NEWS on navy
S.append(news_section('tis-r-news tis-r-c-news tis-dark', '#17426f'))

# C7 CLOSING CALL TO ACTION: gold panel with an arched portrait
S.append(section('c-cta', '7,5', [
    col('c-ct-a', W7, [text('c-ct-k', '<p>Admissions</p>', 'tis-k'), heading('c-ct-h', 'Your child’s journey to excellence starts here'),
                       text('c-ct-t', '<p>Discover an inspiring learning environment where knowledge, character and leadership come together to prepare students for a successful future.</p>'
                            '<p>Complete the online enquiry form and we will send you information about your child’s study options. You can expect to hear from us within a day; detailed questions may take a little longer.</p>'),
                       buttons('c-ct-btns', [('Make an Enquiry', URL['enquiry'], 'primary', False), ('Explore Admissions', URL['admissions'], 'outline', False)]),
                       text('c-ct-c', f'<ul class="tc-contact"><li>Thamer International Schools, Jeddah, Saudi Arabia</li><li><a href="{URL["whatsapp"]}" target="_blank" rel="noopener">WhatsApp +966 12 697 7033<span class="tis-sr"> (opens in a new tab)</span></a></li><li><a href="{URL["contact"]}">Send us a message</a></li></ul>')], 'col-md-7', 'tc-cta-text'),
    col('c-ct-b', W5, [image('c-ct-i', HOME('about-61.jpg'), 'A young pupil smiling beside a chalkboard drawing that reads “It’s crazy hair in the air”', 'tis-img tc-arch', 1500, 2000, a=True)], 'col-md-5', 'tc-cta-pic'),
], 'tis-r-c-cta', pad=P('130px 0px 110px 0px', '120px 0px 100px 0px', '96px 0px 84px 0px', '72px 0px 64px 0px', '64px 0px 56px 0px'), label='C · Closing call to action', center=True))

# C8 ACCREDITATIONS: heading and nine plain logos
S.append(section('c-acc', '12', [col('c-ac-c', W12, [text('c-ac-k', '<p>Accreditations and Recognition</p>', 'tis-k', a=False), heading('c-ac-h', 'Recognised by leading international bodies', a=False),
                                                     *logo_images('c-ac', 9), buttons('c-ac-btn', [('View Our Accreditations', URL['accred'], 'outline', False)], a=False)], 'col-md-12', 'tc-logos')],
                 'tis-r-c-acc', pad=P('0px 0px 110px 0px', '0px 0px 100px 0px', '0px 0px 84px 0px', '0px 0px 64px 0px', '0px 0px 56px 0px'), label='C · Accreditation logos'))
finish('/tmp/claude-0/s/203032586177/scratchpad/out/v8', ['v6.css', 'v8.css'])
