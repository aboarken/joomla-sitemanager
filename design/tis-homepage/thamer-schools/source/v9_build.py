# Designs D, E, F share this head: helpers and approved wording. Design D "Heritage" is built below.
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
exec(open(W + 'v7_build.py').read().split("\nif __name__ == '__main__':")[0])
W4 = R('33.333333%', '33.333333%', '100%', '100%', '100%'); W8 = R('66.666667%', '66.666667%', '100%', '100%', '100%')
W3r = R('25%', '25%', '100%', '100%', '100%'); W9 = R('75%', '75%', '100%', '100%', '100%')
def P(t, b):
    f = lambda k: f'{round(t * k)}px 0px {round(b * k)}px 0px'
    return PAD(f(1), f(.9), f(.76), f(.6), f(.5))
LEAD = 'Thamer International Schools (T.I.S.) is a private, independent day school in Jeddah, serving both the local and the expatriate communities.'
ABOUT2 = 'As an international, selective and non-discriminative school, T.I.S. brings academic excellence, character development, leadership and innovation together. It is co-educational from Pre-K to Grade 4 and segregated from Grade 5 until the year of graduation.'
WHY = 'T.I.S. is highly committed to providing students with the best level of education: an international environment, dedicated educators, modern facilities and a culture of leadership and student empowerment.'
JOUR = 'T.I.S. initiates learners on an exciting journey to acquire academic knowledge through a well-studied curriculum, one connected stage at a time.'
PROGT = 'Students follow internationally recognised programmes and assessments, with a choice between the British and American routes in the upper years.'
PATH = 'Admission to T.I.S. is competitive and selective. Our admissions process ensures the best possible academic and social fit for every applicant.'
CTA = 'Discover an inspiring learning environment where knowledge, character and leadership come together to prepare students for a successful future.'
WORDS = ['Leaders Community', 'Global Learners', 'Unique Experience', 'Pre-K to Grade 12']
MOTTO = '<p><span>Our motto</span> “Students &amp; Staff First”</p>'
OFFICE_HEAD = '<p class="tis-k">Admission Office</p><h3>We would love to meet you</h3>'
CONTACT = (f'<ul class="tx-contact"><li>Thamer International Schools, Jeddah, Saudi Arabia</li><li><a href="{URL["whatsapp"]}" target="_blank" rel="noopener">WhatsApp +966 12 697 7033'
           f'<span class="tis-sr"> (opens in a new tab)</span></a></li><li><a href="{URL["contact"]}">Send us a message</a></li></ul>')
BTN_ABOUT = [('Learn More About T.I.S.', URL['about'], 'primary', False), ('Our Core Values', URL['values'], 'outline', False)]
BTN_WHY = [('Message from the Principal', URL['principal'], 'primary', False), ('Student Council', URL['council'], 'outline', False)]
BTN_CTA = [('Make an Enquiry', URL['enquiry'], 'primary', False), ('Explore Admissions', URL['admissions'], 'outline', False)]
PHOTO = {'about-42.jpg': 'Girls reading at a table in the school library', 'about-61.jpg': 'A young pupil smiling beside a chalkboard drawing that reads “It’s crazy hair in the air”',
         'slide-21.jpg': 'Young pupils in a bright classroom answering their teacher beside an interactive screen',
         'slide-24.jpg': 'A student in boxing gloves training in front of a “Start training” wall mural',
         'slide-5.jpg': 'Smiling girls giving a thumbs-up as they crowd into a classroom doorway',
         'slide-26.jpg': 'Young pupils in yellow uniforms smiling in a corridor decorated with a jungle mural',
         'slide-22.jpg': 'Girls in school uniform chatting on a bench in the school garden', 'home-4.jpg': 'The Thamer International Schools building with its sign and the Saudi flag'}
def photo(key, name, cls, a=True, w=1920, h=900):
    return image(key, HOME(name), PHOTO[name], 'tis-img ' + cls, w, h, a=a)
def step_body(body, url, label):
    return f'<p>{body}</p>' + (f'<p><a class="tx-more" href="{url}">{label}</a></p>' if url else '')
def words(key, cls):
    ul = ''.join(f'<li>{w_}</li>' for w_ in WORDS * 2)
    return text(key, f'<div class="tx-track"><ul>{ul}</ul><ul aria-hidden="true">{ul}</ul></div>', cls, a=False)
def native(name, key, cls, **settings):
    s = {"title": "", "heading_selector": "h3", "class": cls, "admin_label": "", "hidden_xl": 0, "hidden_lg": 0, "hidden_md": 0, "hidden_sm": 0, "hidden_xs": 0}
    s.update(settings); return {"id": uid(key), "name": name, "visibility": True, "settings": s}
def inner(key, html):
    """Content of a Tab or Accordion item in the editor's own format: a list of nested add-ons (here one Text Block)."""
    return [{"id": uid(key), "name": "text_block", "visibility": True,
             "settings": {"text": html, "class": "", "admin_label": "", "hidden_xl": 0, "hidden_lg": 0, "hidden_md": 0, "hidden_sm": 0, "hidden_xs": 0}}]
def accordion(key, items, cls):
    """Native Accordion addon: items = [(title, html)]. First item open."""
    return native('accordion', key, cls, style='panel-default', openitem='', icon_position='right', keep_item_open=0,
                  sp_accordion_item=[{"title": t, "content": inner(f'{key}-i{n}', h), "visual_item_type": "icon", "icon": "", "item_visibility": True} for n, (t, h) in enumerate(items)])
def tabs(key, items, cls):
    """Native Tab addon: items = [(title, subtitle, html)]."""
    return native('tab', key, cls, style='pills', nav_position='nav-top',
                  sp_tab_item=[{"title": t, "subtitle": sub, "image_or_icon": "icon", "icon": "", "content": inner(f'{key}-i{n}', h), "item_visibility": True} for n, (t, sub, h) in enumerate(items)])
def tiles(prefix):
    return [feature(f'{prefix}{i}', t, u, icon=ic, cls='tis-tile', pos='left', delay=50 * i) for i, (u, t, ic) in enumerate(TILES)]
def accred(prefix, sec_cls, bg=None, btn=True):
    return section(prefix + 'acc', '12', [col(prefix + 'acc-c', W12, [text(prefix + 'ac-k', '<p>Accreditations and Recognition</p>', 'tis-k'),
        heading(prefix + 'ac-h', 'Recognised by leading international bodies')] + logo_images(prefix + 'lg', 9) +
        ([buttons(prefix + 'ac-b', [('View Our Accreditations', URL['accred'], 'outline', False)])] if btn else []), 'col-md-12', 'tx-logos')],
        sec_cls, bg=bg, pad=P(84, 96), label='Accreditations')

if __name__ == '__main__':
    # D1 WELCOME: statement on the left, off-grid photos with a floating figure on the right
    S.append(section('d-intro', '5,7', [
        col('d-in-a', W5, [text('d-in-k', '<p>Who We Are</p>', 'tis-k'), heading('d-in-h', 'A community of leaders and learners'),
            text('d-in-t', '<p class="td-state">Thamer International Schools (T.I.S.) is a <strong>private, independent day school</strong> in Jeddah, serving both '
                 f'<strong>the local and the expatriate communities</strong>.</p><p>{ABOUT2}</p>'), buttons('d-in-b', BTN_ABOUT)], 'col-md-5', 'td-intro-a'),
        col('d-in-c', W7, [photo('d-in-i1', 'about-42.jpg', 'td-i1', w=1500, h=2000), interact(photo('d-in-i2', 'slide-21.jpg', 'td-i2', a=False), [(0, {'move': 70}), (100, {'move': -70})]),
            counter('d-in-n', *FIGS[0], cls='td-fig')], 'col-md-7', 'td-collage'),
    ], 'tis-r-d-intro', bg='#eef4f0', pad=P(120, 120), label='D · Welcome', center=True))
    # D2 WORDS: large outlined words moving slowly
    S.append(section('d-words', '12', [col('d-wd-c', W12, [words('d-wd', 'td-words')], 'col-md-12')], 'tis-r-d-words', pad=P(44, 44), label='D · Words'))
    # D3 WHY: heading, then two staggered photo and text rows; the figures float on the photos
    S.append(section('d-why', '12', [col('d-wh-c', W12, [text('d-wh-k', '<p>Why Choose T.I.S.?</p>', 'tis-k'), heading('d-wh-h', 'Students are our highest priority'),
        text('d-wh-t', f'<p>{WHY}</p>', 'tis-intro')], 'col-md-12', 'tis-head')], 'tis-r-d-why', pad=P(70, 56), label='D · Why heading'))
    rs = [feature(f'd-r{i}', t, '', icon=ic, body=b, cls='td-reason', pos='left', delay=80 * (i % 2)) for i, (ic, t, b) in enumerate(REASONS)]
    S.append(section('d-why-a', '7,5', [
        col('d-wa-p', W7, [interact(photo('d-wa-i', 'slide-5.jpg', 'td-ph', a=False), [(0, {'move': 54, 'opacity': 0.35}), (28, {'move': 0, 'opacity': 1}), (100, {'move': 0})]), counter('d-wa-n', *FIGS[1], cls='td-fig')], 'col-md-7', 'td-shot td-shot-l'),
        col('d-wa-t', W5, rs[:2], 'col-md-5', 'td-reasons')], 'tis-r-d-why-a', pad=P(0, 70), label='D · Why row 1', center=True))
    S.append(section('d-why-b', '5,7', [
        col('d-wb-t', W5, rs[2:] + [text('d-wb-m', MOTTO, 'td-motto'), buttons('d-wb-b', BTN_WHY)], 'col-md-5', 'td-reasons'),
        col('d-wb-p', W7, [interact(photo('d-wb-i', 'slide-24.jpg', 'td-ph', a=False), [(0, {'move': 54, 'opacity': 0.35}), (28, {'move': 0, 'opacity': 1}), (100, {'move': 0})]), counter('d-wb-n1', *FIGS[2], cls='td-fig'), counter('d-wb-n2', *FIGS[3], cls='td-fig td-fig2')],
            'col-md-7', 'td-shot td-shot-r')], 'tis-r-d-why-b', pad=P(0, 110), label='D · Why row 2', center=True))
    # D4 JOURNEY: four tall photo panels side by side; the one under the pointer widens
    S.append(section('d-jt', '12', [col('d-jt-c', W12, [text('d-jt-k', '<p>Our Educational Journey</p>', 'tis-k'), heading('d-jt-h', 'From first steps to graduation'),
        text('d-jt-p', f'<p>{JOUR}</p>', 'tis-intro')], 'col-md-12', 'tx-center')], 'tis-r-d-jt', bg='#eef4f0', pad=P(100, 48), label='D · Journey heading'))
    S.append(section('d-jour', '12', [col('d-jo-c', W12, [
        feature(f'd-j{i}', t, u, img=HOME(f), alt=alt, body=f'<span class="td-tag">{tag}</span><p>{b}</p>', cls='td-panel', btn=f'Explore {t}', a=False)
        for i, (t, tag, f, alt, u, b, w_, h_) in enumerate(STAGES)], 'col-md-12', 'td-panels')], 'tis-r-d-jour', bg='#eef4f0', pad=P(0, 110), label='D · Journey panels'))
    # D5 PROGRAMMES: sticky heading, hairline rows
    S.append(section('d-prog', '4,8', [
        col('d-pr-a', W4, [text('d-pr-k', '<p>Academic Programmes</p>', 'tis-k'), heading('d-pr-h', 'International pathways, recognised qualifications'),
            text('d-pr-t', f'<p>{PROGT}</p>')], 'col-md-4', 'tx-sticky'),
        col('d-pr-b', W8, [feature(f'd-p{i}', t, u, icon=ic, body=f'<p>{tag}</p>', cls='td-prog', pos='left', delay=60 * i) for i, (t, tag, u, ic) in enumerate(PROGS)],
            'col-md-8', 'td-progs')], 'tis-r-d-prog', pad=P(110, 110), label='D · Programmes'))
    # D6 ADMISSIONS: office card and a native accordion with the five steps
    S.append(section('d-path', '5,7', [
        col('d-pa-a', W5, [text('d-pa-k', '<p>Admissions Information</p>', 'tis-k'), heading('d-pa-h', 'Your path to T.I.S.'), text('d-pa-p', f'<p>{PATH}</p>'),
            text('d-pa-o', OFFICE_HEAD + OFFICE, 'td-office'), buttons('d-pa-b', [('Register Now', URL['register'], 'primary', False)])], 'col-md-5', 'tx-sticky'),
        col('d-pa-b2', W7, [accordion('d-pa-acc', [(t, step_body(b, u, l)) for t, b, u, l in STEPS], 'tx-acc')] , 'col-md-7', 'td-acc-c')],
        'tis-r-d-path', bg='#eef4f0', pad=P(110, 56), label='D · Admissions'))
    S.append(section('d-tiles', '12', [col('d-ti-c', W12, tiles('d-t'), 'col-md-12', 'tx-tiles')], 'tis-r-d-tiles', bg='#eef4f0', pad=P(0, 110), label='D · Policies'))
    S.append(news_section('tis-r-news tis-r-d-news', None))
    # D8 CALL TO ACTION: text and a portrait with one large rounded corner
    S.append(section('d-cta', '6,6', [
        col('d-ct-a', W6, [text('d-ct-k', '<p>Admissions</p>', 'tis-k'), heading('d-ct-h', 'Your child’s journey to excellence starts here'), text('d-ct-t', f'<p>{CTA}</p>'),
            buttons('d-ct-b', BTN_CTA), text('d-ct-c', CONTACT, 'tx-contact-w')], 'col-md-6', 'td-cta-a'),
        col('d-ct-p', W6, [interact(photo('d-ct-i', 'about-61.jpg', 'td-leaf', a=False, w=1500, h=2000), [(0, {'move': 54, 'opacity': 0.35}), (28, {'move': 0, 'opacity': 1}), (100, {'move': 0})])], 'col-md-6', 'td-cta-p')],
        'tis-r-d-cta', bg='#eef4f0', pad=P(110, 110), label='D · Call to action', center=True))
    S.append(accred('d-', 'tis-r-d-acc'))
    finish('/tmp/claude-0/s/203032586177/scratchpad/out/v9', ['v6.css', 'vx.css', 'v9.css'])
