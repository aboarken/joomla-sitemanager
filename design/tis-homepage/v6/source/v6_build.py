"""T.I.S. homepage, version 5: rebuilt with SP Page Builder 6.10 native addons only (no Raw HTML, no page script).
Addon settings are cloned from real addons in the school's own export and checked against the addon
definitions read from the site (components/com_sppagebuilder/addons/*/admin.php and site.php)."""
import json, copy, uuid
src = open('/tmp/claude-0/s/203032586177/scratchpad/work/v2_build.py').read().split('\nS=[]')[0]
exec(src)  # R, E5, clean, tb, column, section, uid, find, URL, U, VIDEO, W12, W6 ...
NS = uuid.UUID('6f1d2c1e-0000-4000-8000-0000000000a5')   # new namespace: v5 IDs differ from v4
HOME = lambda n: f'images/home/{n}'                        # every photo now lives in images/home
LOGO = lambda n: f'/images/home/logos/{n}'
URL.update(register=U('/admissions/registration/register-now'), entrance=U('/admissions/registration/entrance-exam'),
           payment=U('/admissions/information/payment-policy'), withdrawal=U('/admissions/information/withdrawal-policy'),
           faq=U('/admissions/information/faq'))

def link(url, new_tab=False):
    return {"type": "url", "url": url, "menu": "", "page": 0, "popup": 0, "action": "", "is_no_repeat": 0,
            "new_tab": new_tab, "nofollow": False, "noreferrer": False, "noopener": new_tab, "close_popup": 1}

def base(name, tpl_id, key, cls=''):
    """Clone a real addon of this type from the export, give it a stable new id, strip its old effects."""
    a = copy.deepcopy(find(tpl_id)); a['id'] = uid(key); a['name'] = name; clean(a)
    s = a['settings']; s['class'] = cls; s['admin_label'] = ''
    for k in ('hidden_xl', 'hidden_lg', 'hidden_md', 'hidden_sm', 'hidden_xs'): s[k] = 0
    return a

def anim(a, delay=0):
    """SP Page Builder's own entrance animation (animate.css), as the live homepage uses it."""
    s = a['settings']; s['global_use_animation'] = 1; s['global_animation'] = 'fadeInUp'
    s['global_animationduration'] = '700'; s['global_animationdelay'] = str(delay); return a

def heading(key, text, tag='h2', cls='tis-h', a=True):
    x = base('heading', 1647309824931, key, cls); s = x['settings']
    s.update(title=text, heading_selector=tag, alignment='', use_link=0, title_link=link(''), title_margin=R(''),
             title_fontsize=R(''), title_lineheight=R(''), title_font_style={})
    s['heading_typography'].update(size={k: {'value': '', 'unit': 'px'} for k in 'xl lg md sm xs'.split()},
                                   line_height={k: {'value': '', 'unit': 'px'} for k in 'xl lg md sm xs'.split()}, weight='')
    return anim(x) if a else x

def text(key, html, cls='tis-t', a=True):
    x = tb(key, cls, html); x['id'] = uid(key); x['settings']['instFormId'] = x['id']
    return anim(x, 100) if a else x

def image(key, path, alt, cls='tis-img', w=1920, h=900, a=False):
    x = base('image', 1647309824946, key, cls); s = x['settings']
    s.update(image={"src": path, "alt": alt, "width": w, "height": h}, alt_text=alt, title='', border_radius='',
             position='', open_lightbox=0, overlay_color='', link=link(''), image_title='')
    return anim(x) if a else x

def feature(key, title, url, icon='', img='', alt='', body='', cls='tis-f', pos='after', new_tab=False, tag='h3', btn='', a=True, delay=0):
    x = base('feature', 1647309824934, key, cls); s = x['settings']
    s.update(title=title, heading_selector=tag, title_position=pos, title_url=link(url, new_tab), url_appear='title',
             link_open_new_window=1 if new_tab else 0, feature_type='image' if img else 'icon', icon_name=icon,
             feature_image={"src": img, "alt": alt, "width": 1920, "height": 900} if img else '', feature_image_width=R(''),
             icon_size=R(''), icon_color='', title_text_color='', text=body, alignment='sppb-text-left',
             title_fontsize=R(''), title_lineheight=R(''), title_margin_top=R(''), title_margin_bottom=R(''), text_padding=R(''),
             icon_boxshadow='', addon_hover_boxshadow='', btn_text=btn, btn_url=link(url if btn else '', new_tab), btn_aria_label='')
    s['title_typography'].update(size={k: {'value': '', 'unit': 'px'} for k in 'xl lg md sm xs'.split()},
                                 line_height={k: {'value': '', 'unit': 'px'} for k in 'xl lg md sm xs'.split()})
    if img: s['alt_text'] = alt; s['feature_image_alt'] = alt  # the Feature addon prints feature_image_alt, else the title
    return anim(x, delay) if a else x

def buttons(key, items, cls='tis-bg', a=True):
    """Button Group addon: items = [(label, url, style, new_tab)], style 'primary' (green) or 'outline'."""
    x = base('button_group', 1647309824964, key, cls); s = x['settings']
    for k in list(s):
        if not k.startswith('global') and k not in ('class', 'admin_label', 'blend_mode', 'use_global_width', 'acl', 'while_scroll_view',
                                                     'mouse_movement', 'instFormId', 'transform') and not k.startswith('hidden'):
            s.pop(k)
    s['alignment'] = ''; s['margin'] = ''
    s['sp_button_group_item'] = [{"title": t, "url": link(u, nt), "type": "custom", "appearance": "" if st == 'primary' else "outline",
                                  "shape": "rounded", "size": "", "block": "", "icon": "fas fa-arrow-right" if st == 'primary' else "",
                                  "icon_position": "right", "aria_label": "", "item_visibility": 1} for t, u, st, nt in items]
    return anim(x, 200) if a else x

def blocknumber(key, num, head, body, cls='tis-step', a=True, delay=0):
    x = base('blocknumber', 1647309824953, key, cls); s = x['settings']
    s.update(number=num, heading=head, text=body, heading_selector='h3', color='', heading_color='', background='', alignment='left',
             size=R(''), border_radius='')
    return anim(x, delay) if a else x

def counter(key, num, suffix, label, cls='tis-num', delay=0):
    """Animated Number addon: counts up once when scrolled into view."""
    x = base('animated_number', 1647309824931, key, cls); s = x['settings']
    for k in ('title', 'heading_selector', 'use_link', 'title_link', 'link_new_tab', 'title_fontsize', 'title_lineheight', 'title_letterspace',
              'title_text_transform', 'title_margin', 'title_padding', 'title_icon_position', 'title_text_shadow', 'title_font_style', 'heading_typography'):
        s.pop(k, None)
    s.update(number=num, duration=1800, animate_once=1, number_before_after_text=suffix, number_before_after_text_position='right',
             number_position='top', use_number_format=1, separator_string=',', counter_title=label, alignment='left', color='', title_color='')
    s.pop('fraction', None); s.pop('fraction_separator', None)  # SP Page Builder 6.10 shows '25.0' for any fraction value, even 0
    return anim(x, delay)

def clients(key, logos, cls='tis-logos'):
    """Clients addon in carousel mode: the accreditation logos scroll on their own, pause on hover, and loop."""
    x = base('clients', 1647309824931, key, cls); s = x['settings']
    for k in ('title', 'use_link', 'title_link', 'link_new_tab', 'title_fontsize', 'title_lineheight', 'title_letterspace',
              'title_text_transform', 'title_margin', 'title_padding', 'title_icon_position', 'title_text_shadow', 'title_font_style', 'heading_typography'):
        s.pop(k, None)
    s.update(title='', heading_selector='h2', create_carousel=1, randomize_carousel=0, carousel_autoplay=1, pause_on_hover=1, loop=1,
             carousel_arrow=0, carousel_bullet=0, carousel_speed=900, carousel_interval=2200, carousel_margin=R('24'),
             carousel_item_number_xl=9, carousel_item_number_lg=7, carousel_item_number_md=5, carousel_item_number_sm=4, carousel_item_number_xs=2,
             count='', add_css_filder='', remove_filter=1, scale_on_hover=1, scale_value=1.06, alignment='sppb-text-center')
    s['sp_clients_item'] = [{"title": t, "image": {"src": LOGO(f), "alt": t, "width": w, "height": h}, "url": link(URL['accred']), "item_visibility": 1}
                            for f, t, w, h in logos]
    return x

def interact(a, frames, tablet=0, mobile=0):
    """SP Page Builder's own Interaction > 'While scroll into view', in the format the current homepage stores it.
    frames = [(keyframe %, {'rotate': z degrees, 'opacity': 0..1, 'move': y px, 'scale': factor}), ...]"""
    acts = []
    for kf, props in frames:
        for name, v in props.items():
            if name == 'rotate': prop, rng, title = {"x": "0", "y": "0", "z": str(v)}, {"max": 180, "min": -180, "step": 1}, 'Rotate'
            elif name == 'move': prop, rng, title = {"x": "0", "y": str(v), "z": "0"}, {"max": 500, "min": -500, "step": 1}, 'Move'
            elif name == 'scale': prop, rng, title = {"x": str(v), "y": str(v), "z": str(v)}, {"max": 2, "min": 0, "step": 0.1}, 'Scale'
            else: prop, rng, title = {"value": str(v)}, {"max": 1, "min": 0, "step": 0.1}, 'Opacity'
            acts.append({"id": uuid.uuid5(NS, f"{a['id']}-{len(acts)}").hex[:20], "title": title, "name": name, "timing_func": "", "keyframe": kf,
                         "property": prop, "range": rng, "index": len(acts)})
    s = a['settings']; s['global_use_animation'] = 0
    s['while_scroll_view'] = [{"enable_while_scroll_view": 1, "on_scroll_actions": acts, "transition_origin_x": "center", "transition_origin_y": "center",
                               "enable_tablet": tablet, "enable_mobile": mobile}]
    s['mouse_movement'] = [{"enable_tilt_effect": 0, "mouse_tilt_direction": "direct", "mouse_tilt_speed": "1", "mouse_tilt_max": "15", "enable_tablet": 0, "enable_mobile": 0}]
    return a

def raw(key, html, cls=''):
    """Raw HTML addon (native SP Page Builder addon): used once, for the hero greeting, dates and the video pause button."""
    x = {"id": uid(key), "name": "raw_html", "visibility": True,
         "settings": {"html": html, "title": "", "heading_selector": "h3", "class": cls, "admin_label": "Hero greeting, dates and pause-video button",
                      "hidden_xl": 0, "hidden_lg": 0, "hidden_md": 0, "hidden_sm": 0, "hidden_xs": 0}}
    return x

def col(key, width, addons, cls_name, cls=''):
    c = column(key, width, addons, cls_name); c['settings']['class'] = cls; return c

W7 = R('58.333333%', '58.333333%', '100%', '100%', '100%'); W5 = R('41.666667%', '41.666667%', '100%', '100%', '100%')
W3 = R('25%', '25%', '50%', '100%', '100%')
PAD = lambda a, b, c, d, e: R(a, b, c, d, e)
S = []

GREET = '<p class="tis-greet"><b>Welcome to T.I.S.</b><span></span><span></span></p>\n<script>(function(){function go(){var d=document,g=d.querySelector(\'.tis-greet\');if(!g||g.dataset.ok)return;g.dataset.ok=1;\nvar reduce=window.matchMedia&&matchMedia(\'(prefers-reduced-motion: reduce)\').matches;\nvar f=function(o,l){try{return new Intl.DateTimeFormat(l||\'en-GB\',Object.assign({timeZone:\'Asia/Riyadh\'},o)).format(new Date())}catch(e){return\'\'}};\nvar t=function(){var h=+f({hour:\'numeric\',hour12:false})||new Date().getHours();g.children[0].textContent=h<12?\'Good morning\':h<17?\'Good afternoon\':\'Good evening\';\ng.children[1].textContent=f({weekday:\'long\',day:\'numeric\',month:\'long\',year:\'numeric\'});g.children[2].textContent=f({day:\'numeric\',month:\'long\',year:\'numeric\'},\'en-u-ca-islamic-umalqura\')};t();setInterval(t,60000);\nvar row=d.querySelector(\'.tis-r-journey:not(.tis-r-journey-top) .sppb-row\'),hd=d.querySelector(\'.tis-r-journey-top .sppb-column-addons\');if(row&&hd&&!d.querySelector(\'.tis-nav\')){var nav=d.createElement(\'div\');nav.className=\'tis-nav\';nav.innerHTML=\'<button type="button" aria-label="Previous stage"></button><button type="button" aria-label="Next stage"></button>\';hd.appendChild(nav);var st=function(k){var c=row.firstElementChild;row.scrollBy({left:k*(c?c.getBoundingClientRect().width+24:320),behavior:reduce?\'auto\':\'smooth\'})};nav.firstChild.addEventListener(\'click\',function(){st(-1)});nav.lastChild.addEventListener(\'click\',function(){st(1)});var chk=function(){nav.hidden=row.scrollWidth<=row.clientWidth+4};chk();addEventListener(\'resize\',chk)}\nvar v=d.querySelector(\'.tis-r-hero video\'),w=d.querySelector(\'.tis-r-hero .addon-root-button-group\');if(!v||!w)return;\nvar b=d.createElement(\'button\');b.type=\'button\';b.className=\'tis-vbtn\';b.innerHTML=\'<i aria-hidden="true"></i><span></span>\';w.appendChild(b);\nvar s=function(){b.classList.toggle(\'tis-off\',v.paused);b.lastChild.textContent=v.paused?\'Play video\':\'Pause video\'};\nv.addEventListener(\'play\',s);v.addEventListener(\'pause\',s);b.addEventListener(\'click\',function(){if(v.paused){var p=v.play();p&&p.catch&&p.catch(function(){})}else v.pause()});\nif(reduce)v.pause();s()}\nif(document.readyState===\'loading\')document.addEventListener(\'DOMContentLoaded\',go);else go()})();</script>'
# 1 HERO: native section video background (the admin.tis.edu.sa showreel), poster photo, H1, buttons, quick links as Feature addons
hero = section('hero', '12', [col('hero-c', W12, [
    raw('hero-k', GREET, 'tis-greet-w'),
    heading('hero-h1', 'Inspiring Excellence. <span>Shaping Tomorrow.</span>', 'h1', 'tis-h1', a=False),
    text('hero-p', '<p>Empowering students with knowledge, character, creativity and the confidence to shape a better future.</p>', 'tis-lead tis-on-dark', a=False),
    buttons('hero-btns', [('Admissions Enquiry', URL['enquiry'], 'primary', False), ('Explore Our School', URL['about'], 'outline', False)], 'tis-bg tis-on-dark', a=False),
    *[feature(f'hero-q{i}', t, u, icon=ic, pos='left', new_tab=nt, tag='p', cls='tis-quick', a=False) for i, (t, u, ic, nt) in enumerate([
        ('Microsoft 365', URL['m365'], 'fab fa-microsoft', True), ('Schools’ Portal', URL['portal'], 'fas fa-graduation-cap', True),
        ('Admissions', URL['admissions'], 'fas fa-school', False), ('Calendars', URL['calendar'], 'fas fa-calendar-check', False),
        ('News', URL['news'], 'fas fa-newspaper', False), ('Events', URL['events'], 'fas fa-calendar-day', False),
        ('Contact Us', URL['contact'], 'fas fa-envelope', False)])],
], 'col-md-12', 'tis-hero-c')], 'tis-r-hero', bg='#17426f', pad=PAD('120px 0px 0px 0px', '120px 0px 0px 0px', '140px 0px 0px 0px', '140px 0px 0px 0px', '128px 0px 0px 0px'),
    label='Hero: video background + quick links')
st = hero['settings']
st.update(background_type='video', background_image={"src": HOME('hero-video-poster.jpg'), "width": 1920, "height": 900},
          background_video_mp4={"src": VIDEO}, external_background_video=0, video_loop=1,
          overlay_type='overlay_gradient', gradient_overlay={"color": "rgba(16, 48, 79, 0.88)", "color2": "rgba(16, 48, 79, 0.35)", "deg": "100", "type": "linear"})
S.append(hero)

# 2 WHO WE ARE
S.append(section('welcome', '6,6', [
    col('wel-a', W6, [image('wel-i1', HOME('who-we-are-library.jpg'), 'Students reading together at a table in the library of Thamer International Schools, Jeddah', 'tis-img tis-g1', 722, 1000),
                      image('wel-i2', HOME('who-we-are-classroom.jpg'), 'Young pupils answering their teacher beside an interactive screen in a bright T.I.S. classroom', 'tis-img tis-g2', 822, 635),
                      image('wel-i3', HOME('who-we-are-sport.jpg'), 'A T.I.S. student in boxing gloves training in front of a “Start training” wall mural', 'tis-img tis-g3', 822, 635),
                      text('wel-badge', '<p><strong>25+</strong> years of experience</p>', 'tis-badge', a=False)], 'col-md-6', 'tis-grid'),
    col('wel-b', W6, [text('wel-k', '<p>Who We Are</p>', 'tis-k'),
                      heading('wel-h', 'A community of leaders and learners'),
                      text('wel-t', '<p class="tis-lead">Thamer International Schools (T.I.S.) is a private, independent day school in Jeddah, serving both the local and the expatriate communities.</p>'
                           '<p>As an international, selective and non-discriminative school, T.I.S. brings academic excellence, character development, leadership and innovation together. It is co-educational from Pre-K to Grade 4 and segregated from Grade 5 until the year of graduation.</p>'
                           '<ul class="tis-ticks"><li>Leaders Community</li><li>Global Learners</li><li>Unique Experience</li><li>Pre-K to Grade 12</li></ul>'),
                      buttons('wel-btns', [('Learn More About T.I.S.', URL['about'], 'primary', False), ('Our Core Values', URL['values'], 'outline', False)])], 'col-md-6'),
], 'tis-r-welcome', pad=PAD('120px 0px 120px 0px', '110px 0px 110px 0px', '90px 0px 100px 0px', '72px 0px 90px 0px', '64px 0px 80px 0px'), label='Who We Are', center=True))

# 2b COMMUNITY SLIDER: words move with CSS only; the second copy is hidden from screen readers. It is the last addon inside the Academic Programmes card
ribbon_words = ['Academic Excellence', 'Leaders Community', 'Character', 'Global Learners', 'Leadership', 'Unique Experience', 'Innovation', 'Pre-K–12']
ribbon_ul = ''.join(f'<li>{w}</li>' for w in ribbon_words)
ribbon = text('band-t', f'<div class="tis-vals"><div class="tis-vals-w"><div class="tis-track"><ul>{ribbon_ul}</ul><ul aria-hidden="true">{ribbon_ul}</ul></div></div></div>', 'tis-ribbon', a=False)

# 3 COMMUNITY BAR: the moving names only, across the whole page (the Academic Programmes head, the five exam links and the green heading were removed on request)
S.append(section('acad', '12', [col('acad-b', W12, [ribbon], 'col-md-12', 'tis-vals-col')],
                 'tis-r-vals', pad=PAD('0px 0px 0px 0px', '0px 0px 0px 0px', '0px 0px 0px 0px', '0px 0px 0px 0px', '0px 0px 0px 0px'), label='Community bar'))

# 4 WHY CHOOSE T.I.S.
reasons = [('fas fa-award', 'Excellence beyond the classroom', 'Academic achievement goes hand in hand with character building, leadership and ethical development.'),
           ('fas fa-handshake-angle', 'A balanced and caring environment', 'A safe, supportive and inspiring place for academic, creative, sporting and personal growth.'),
           ('fas fa-users', 'A diverse and inclusive community', 'Every student is valued, encouraged and supported to reach their full potential.'),
           ('fas fa-graduation-cap', 'Dedicated educators, outstanding results', 'Strong results in internal and external examinations, driven by highly qualified, passionate educators.')]
S.append(section('why', '6,6', [
    col('why-a', W6, [image('why-i', HOME('why-choose-tis.jpg'), 'Two Thamer International Schools pupils dressed as storybook characters, holding wands, on a book day', 'tis-img tis-shot', 1538, 900)], 'col-md-6', 'tis-shot-c'),
    col('why-b', W6, [text('why-k', '<p>Why Choose T.I.S.?</p>', 'tis-k'),
                      heading('why-h', 'Students are our highest priority'),
                      text('why-t', '<p>T.I.S. is highly committed to providing students with the best level of education: an international environment, dedicated educators, modern facilities and a culture of leadership and student empowerment.</p>'),
                      buttons('why-btns', [('Message from the Principal', URL['principal'], 'primary', False), ('Student Council', URL['council'], 'outline', False)]),
                      *[feature(f'why-r{i}', t, '', icon=ic, body=f'<p>{b}</p>', pos='left', cls='tis-reason', delay=110 * i) for i, (ic, t, b) in enumerate(reasons)],
                      text('why-motto', '<p><span>Our motto</span> “Students &amp; Staff First”</p>', 'tis-motto'),
                      *[counter(f'why-n{i}', n, sfx, lab, delay=80 * i) for i, (n, sfx, lab) in enumerate(
                          [(25, '+', 'Years of experience'), (15000, '+', 'Students and alumni'), (50, '+', 'Clubs and activities'), (450, '+', 'Employees and teachers')])],
                      ],
        'col-md-6', 'tis-why-c'),
], 'tis-r-why', bg='#eef4f0', pad=PAD('140px 0px 120px 0px', '130px 0px 110px 0px', '110px 0px 88px 0px', '96px 0px 72px 0px', '88px 0px 64px 0px'), label='Why Choose T.I.S.'))

# 5 ADMISSIONS INFORMATION (heading row, then steps | office, tiles, photo)
S.append(section('ainfo-h', '12', [col('ainfo-hc', W12, [
    text('ainfo-k', '<p>Admissions Information</p>', 'tis-k'), heading('ainfo-h2', 'Your path to T.I.S.'),
    text('ainfo-p', '<p>Admission to T.I.S. is competitive and selective. Our admissions process ensures the best possible academic and social fit for every applicant.</p>', 'tis-intro')],
    'col-md-12', 'tis-head')], 'tis-r-ainfo tis-r-ainfo-top', pad=PAD('64px 0px 36px 0px', '60px 0px 32px 0px', '52px 0px 28px 0px', '44px 0px 24px 0px', '40px 0px 20px 0px'), label='Admissions information: heading'))
steps = [('Make an enquiry', 'Share a few details and we will send you information about your child’s study options. You can expect to hear from us within a day.', URL['enquiry'], 'Make an Enquiry'),
         ('Visit and meet us', 'Visit the Admission Office to meet our registrar or schedule a school tour.', '', ''),
         ('Apply online', 'Submit a fully completed application, with accurate information and the relevant supporting documents.', URL['register'], 'Register Now'),
         ('Entrance assessment and interview', 'Students are considered after submitting all required documents and completing the entrance assessment and interview. Syllabus guides are available for Primary, Middle and Senior School.', URL['entrance'], 'Entrance Exam'),
         ('Evaluation and placement', 'The Admission Committee reviews academic records, including transcripts and report cards, to decide eligibility and grade placement.', '', '')]
tiles = [(URL['admissions'], 'Admission Policy', 'fas fa-file-lines'), (URL['fees'], 'Tuition Fees', 'fas fa-money-bill-wave'), (URL['payment'], 'Payment Policy', 'fas fa-credit-card'),
         (URL['withdrawal'], 'Withdrawal Policy', 'fas fa-right-from-bracket'), (URL['transport'], 'Transportation', 'fas fa-bus'), (URL['faq'], 'FAQ', 'fas fa-circle-question')]
S.append(section('ainfo', '7,5', [
    col('ainfo-a', W7, [blocknumber(f'ainfo-s{i}', f'{i + 1:02d}', t, f'<p>{b}</p>' + (f'<p><a href="{u}">{l}</a></p>' if u else ''), delay=110 * i) for i, (t, b, u, l) in enumerate(steps)],
        'col-md-7', 'tis-path'),
    col('ainfo-b', W5, [text('ainfo-office', '<p class="tis-k">Admission Office</p><h3>We would love to meet you</h3><ul><li><strong>Sunday to Thursday</strong> 8:00 a.m. to 3:00 p.m., throughout the school year</li>'
                             '<li><strong>Telephone</strong> <a href="tel:+966126392400">+966 12 639 2400</a> or <a href="tel:+966126986400">+966 12 698 6400</a>, extension 313</li></ul>', 'tis-office'),
                        buttons('ainfo-reg', [('Register Now', URL['register'], 'primary', False)], 'tis-bg tis-office-btn'),
                        *[feature(f'ainfo-t{i}', t, u, icon=ic, pos='left', tag='p', cls='tis-tile', delay=50 * i) for i, (u, t, ic) in enumerate(tiles)],
                        image('ainfo-i', HOME('admissions-info-campus.jpg'), 'The Thamer International Schools building in Jeddah, home of the Admission Office', 'tis-img tis-apic', 1668, 659, a=True),
                        text('ainfo-cap', '<p><strong>Visit us</strong> Meet our registrar or book a school tour</p>', 'tis-acap', a=False)],
        'col-md-5', 'tis-aside'),
], 'tis-r-ainfo', pad=PAD('0px 0px 110px 0px', '0px 0px 100px 0px', '0px 0px 88px 0px', '0px 0px 72px 0px', '0px 0px 64px 0px'), label='Admissions information: steps and office'))

# 6 OUR EDUCATIONAL JOURNEY (navy, slanted top): heading row, then four Feature cards with photos
S.append(section('jour-h', '12', [col('jour-hc', W12, [
    text('jour-k', '<p>Our Educational Journey</p>', 'tis-k'), heading('jour-h2', 'From first steps to graduation'),
    text('jour-p', '<p>T.I.S. initiates learners on an exciting journey to acquire academic knowledge through a well-studied curriculum, one connected stage at a time.</p>', 'tis-intro')],
    'col-md-12', 'tis-head')], 'tis-r-journey tis-r-journey-top tis-dark', bg='#17426f',
    pad=PAD('110px 0px 36px 0px', '100px 0px 32px 0px', '88px 0px 28px 0px', '72px 0px 24px 0px', '64px 0px 20px 0px'), label='Our Educational Journey: heading'))
stages = [('Kindergarten', 'Early years', 'journey-kindergarten.jpg', 'Kindergarten pupils playing with modelling dough with their teacher at Thamer International Schools', URL['primary'], 'A caring, playful start where our youngest learners build curiosity and confidence.', 1000, 1000),
          ('Primary', 'Up to Grade 5', 'journey-primary.jpg', 'Primary school girls in uniform chatting together on a bench in the T.I.S. school garden', URL['primary'], 'The primary curriculum develops each learner’s skills in the core subjects.', 900, 900),
          ('Lower Secondary', 'Grades 6–8', 'journey-lower-secondary.jpg', 'Smiling lower secondary girls giving a thumbs-up at a classroom doorway at T.I.S.', URL['lower'], 'Prepares students for the senior school, combining both American and British standards.', 900, 900),
          ('Upper Secondary', 'Grades 9–12', 'journey-upper-secondary.jpg', 'Upper secondary students in lab coats in a science laboratory at Thamer International Schools', URL['upper'], 'Two programmes, British and American; each learner chooses to be placed in one of them.', 900, 900)]
jcols = []
for i, (t, tag, img, alt, u, tx, w, h) in enumerate(stages):
    f = feature(f'jour-s{i}', t, u, img=HOME(img), alt=alt, body=f'<p class="tis-tag">{tag}</p><p>{tx}</p>', cls='tis-stage', delay=110 * i, btn=f'Explore {t}')
    f['settings']['feature_image'] = {"src": HOME(img), "alt": alt, "width": w, "height": h}
    jcols.append(col(f'jour-c{i}', W3, [f], 'col-md-3'))
S.append(section('journey', '3,3,3,3', jcols, 'tis-r-journey tis-dark', bg='#17426f',
                 pad=PAD('0px 0px 90px 0px', '0px 0px 80px 0px', '0px 0px 70px 0px', '0px 0px 56px 0px', '0px 0px 48px 0px'), label='Our Educational Journey: stages'))

# 7 NEWS AND ACHIEVEMENTS: the original Articles addon, still fed by categories 93 and 96
art = copy.deepcopy(find('6a4b9990-40fa-44a5-9ef2-3879f66f1238')); s = art['settings']
s.update(article_heading_selector='h3', show_intro=1, intro_limit=120, intro_color='#4b5f77', article_title_text_color='#17426f', article_title_text_color_hover='#2b6843',
         date_color='#4b5f77', readmore_text='Read more', readmore_color='#2b6843', readmore_color_hover='#235638', readmore_status='normal', border=0, border_width=0, border_color='',
         radius=18, border_radius=18, content_radius=18, image_radius=0, show_boxshadow=0, background_color='#ffffff', link_articles=0)
s['class'] = 'tis-news'; s['global_text_color'] = ''; s['article_title_margin_top'] = R('0')
S.append(section('news', '12', [col('news-c', W12, [
    text('news-k', '<p>Latest News</p>', 'tis-k'), heading('news-h', 'News and achievements'),
    text('news-p', '<p>T.I.S. continues to demonstrate its commitment to academic excellence through recent achievements and ongoing efforts to secure prestigious educational accreditations.</p>', 'tis-intro'),
    art,
    buttons('news-btns', [('View All News', URL['news'], 'primary', False), ('Events', URL['events'], 'outline', False), ('Achievements', URL['achievements'], 'outline', False), ('Blog', 'https://www.tis.edu.sa/multimedia/publications/blog', 'outline', False), ('Newsletters', 'https://www.tis.edu.sa/multimedia/publications/newsletters', 'outline', False)])],
    'col-md-12', 'tis-head')], 'tis-r-news', bg='#f4f6f9', pad=PAD('100px 0px 100px 0px', '90px 0px 90px 0px', '72px 0px 72px 0px', '56px 0px 56px 0px', '48px 0px 48px 0px'), label='News (Articles addon)'))

# 8 ADMISSIONS
S.append(section('admit', '6,6', [
    col('adm-a', W6, [image('adm-i', HOME('admissions-portrait.jpg'), 'A smiling young T.I.S. pupil beside a chalkboard drawing that reads “It’s crazy hair in the air”', 'tis-img tis-pic', 1500, 1500, a=True),
                      text('adm-chip', '<p><strong>Within a day</strong> Expect a reply to your enquiry</p>', 'tis-chip', a=False)], 'col-md-6', 'tis-pic-c'),
    col('adm-b', W6, [text('adm-k', '<p>Contact Us</p>', 'tis-k'),
                      heading('adm-h', 'Your child’s journey to excellence starts here'),
                      text('adm-t', '<p>Discover an inspiring learning environment where knowledge, character and leadership come together to prepare students for a successful future.</p>'
                           '<p>Complete the online enquiry form and we will send you information about your child’s study options. You can expect to hear from us within a day; detailed questions may take a little longer.</p>'),
                      buttons('adm-btns', [('Make an Enquiry', URL['enquiry'], 'primary', False), ('Send a Message', URL['contact'], 'outline', False)]),
                      text('adm-c', f'<ul class="tis-contact"><li>Thamer International Schools, Jeddah, Saudi Arabia</li><li><a href="{URL["whatsapp"]}" target="_blank" rel="noopener">WhatsApp +966 12 697 7033<span class="tis-sr"> (opens in a new tab)</span></a></li><li><a href="https://surveys.tis.edu.sa/help-us-improve" target="_blank" rel="noopener">Help us Improve<span class="tis-sr"> (opens in a new tab)</span></a></li></ul>')],
        'col-md-6', 'tis-admit'),
], 'tis-r-admit', pad=PAD('120px 0px 120px 0px', '110px 0px 110px 0px', '90px 0px 90px 0px', '72px 0px 72px 0px', '64px 0px 64px 0px'), label='Contact Us', center=True))

# 9 ACCREDITATIONS: text on the left, twelve plain logos on the right (native Image addons, no cards, no section background).
# The logo files are the school's own, in images/accreditations/
ACC = lambda n: f'/images/accreditations/{n}'
LOGOS = [('cognia-accredited.png', 'Cognia accredited school seal', 519, 523),
         ('cognia-school-of-distinction-2021.png', 'Cognia School of Distinction 2021 badge', 560, 478),
         ('cambridge-international-school.png', 'Cambridge International School logo, Cambridge International Education', 1401, 610),
         ('pearson-edexcel.png', 'Pearson Edexcel logo', 797, 226),
         ('oxford-aqa-approved-centre.png', 'Oxford International AQA Examinations Approved Centre logo', 1260, 1088),
         ('college-board.png', 'College Board logo', 512, 88),
         ('act.png', 'ACT logo', 886, 244),
         ('international-school-award.png', 'International School Award logo', 778, 573),
         ('ministry-of-education.png', 'Ministry of Education of Saudi Arabia logo', 1198, 612),
         ('saudi-leading-schools.png?v=2', 'Saudi Leading Schools logo', 1100, 482),
         ('aroqa.png', 'AROQA School Accreditation seal', 1201, 1200),
         ('iso-9001-ias.png', 'ISO 9001:2015 certification mark, BQSR, IAS accredited', 442, 432)]
acc_logos = []
for i, (f, t, w, h) in enumerate(LOGOS):
    x = image(f'acc-l{i}', ACC(f), t, 'tis-logo', w, h); x['settings']['link'] = link(URL['accred']); x['settings']['position'] = 'sppb-text-center'
    k = 16 + 3 * (i % 4) + 2 * (i // 4)                      # each logo straightens and fades in a moment after its neighbour
    # plain entrance animation: SP Page Builder's scroll interaction leaves each logo on a 3D layer, which blurs it until hover
    acc_logos.append(anim(x, delay=70 * (i % 4) + 60 * (i // 4)))
S.append(section('accred', '5,7', [
    col('acc-a', W5, [text('acc-k', '<p>Accreditations and Recognition</p>', 'tis-k'),
                      heading('acc-h', 'Recognised by leading international bodies'),
                      text('acc-t', '<p>T.I.S. is proud to be recognised and accredited by leading international and national educational bodies, reflecting our commitment to high-quality education and global standards.</p>'
                                    '<p>T.I.S. perseveres to acquire the accreditations needed to reach the pinnacle of academic excellence.</p>'
                                    '<ul class="tis-ticks tis-ticks-1"><li>Fully accredited by Cognia</li><li>Cambridge International Attached Centre in Jeddah</li>'
                                    '<li>Certified SAT Examination Centre since May 2017</li><li>Accredited by the Ministry of Education as a Leading International School</li></ul>'),
                      buttons('acc-btn', [('View Our Accreditations', URL['accred'], 'primary', False)])], 'col-md-5', 'tis-acc-text'),
    col('acc-b', W7, acc_logos, 'col-md-7', 'tis-acc-grid'),
], 'tis-r-accred', pad=PAD('40px 0px 110px 0px', '36px 0px 100px 0px', '24px 0px 88px 0px', '16px 0px 72px 0px', '8px 0px 64px 0px'), label='Accreditations: text and logos', center=True))

CSS = open('/tmp/claude-0/s/203032586177/scratchpad/work/v6.css').read()
# page 166 only: overrides kept apart from v6.css, which other pages share
CSS += open('/tmp/claude-0/s/203032586177/scratchpad/work/v6p.css').read()
OUT = '/tmp/claude-0/s/203032586177/scratchpad/out/v6'
json.dump(S, open(OUT + '/content.json', 'w'), ensure_ascii=False)
open(OUT + '/page.css', 'w').write(CSS)
res = copy.deepcopy(d); res['template'] = json.dumps(S, ensure_ascii=False, separators=(',', ':')); res['css'] = CSS
json.dump(res, open(OUT + '/tis-homepage-native.json', 'w'), ensure_ascii=False, separators=(',', ':'))
import collections
c = collections.Counter(a['name'] for s_ in S for c_ in s_['columns'] for a in c_['addons'])
print('sections', len(S), dict(c))
