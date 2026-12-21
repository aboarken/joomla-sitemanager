"""Academics: four pages, three designs each, native SP Page Builder addons only.
  curriculum  Curriculum          = Primary KG1-5 + Lower Secondary 6-8 + Upper Secondary 9-12
  exams       Examinations        = British Program (Cambridge Checkpoint, IGCSEs & A Levels) + American Program + MAP + DELF
  life        Student Life        = Curricular Activities + Student Council
  resources   Academic Resources  = Homework Policy + Handbooks + Agendas & Notifications + Academic Calendars + Stories + Software
usage: ac_build.py <curriculum|exams|life|resources> <a|b|c>   -> out/ac<p><d>/content.json + page.css
Each sample starts with a small 'sample switcher' (test pages only) to move between the twelve samples."""
import sys, os, json
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
_PAGE, _DESIGN = sys.argv[1:3]
sys.argv = ['mm_build.py', 'news', _DESIGN]
_src = open(W + 'mm_build.py').read().split('# ================================================================== NEWS & ACHIEVEMENTS')[0]
_g = {'__name__': 'ac', '__file__': W + 'mm_build.py'}; exec(compile(_src, 'mm', 'exec'), _g)
globals().update({k: v for k, v in _g.items() if not k.startswith('__')})
exec(open(W + 'ac_data.py').read())
PAGE, DESIGN = _PAGE, _DESIGN
S.clear(); NAMES.clear()
def K(x): return 'ac-' + PAGE[0] + DESIGN + '-' + x
def sec(key, *a, **k):
    s = section(K(key), *a, **k); NAMES[s['id']] = key; return s
def apic(key, p, cls='', a=True):
    src, alt = APH[p]; return image(K(key), src, alt, ('tis-img ' + cls).strip(), 1500, 1000, a=a)
def alogo(key, l, cls='ac-logo'):
    src, alt, w, h = LOGO[l]; return image(K(key), src, alt, cls, w, h, a=False)
def img_html(p, cls=''):
    src, alt = APH[p]; return f'<img src="/{src}" alt="{alt}" width="1500" height="1000" loading="lazy"' + (f' class="{cls}"' if cls else '') + '>'
def logo_html(l):
    src, alt, w, h = LOGO[l]; return f'<span class="ac-logo-chip' + (' ac-logo-photo' if l == 'sat' else '') + '"><img src="/{src}" alt="{alt}" width="{w}" height="{h}"></span>'
def ticks(items, cls='ts-ticks'): return f'<ul class="{cls}">' + ''.join(f'<li>{i}</li>' for i in items) + '</ul>'
def tipbox(t, label='Good to know'): return f'<p class="ts-tip"><span>{label}</span>{t}</p>'
def paras(ps): return ''.join(f'<p>{p}</p>' for p in ps)
def fmt(s): return s.format(**AL)
def ext(u): return u.startswith('http')
def kicker(t): return text(K('k-' + t[:6].lower().replace(' ', '')), f'<p>{t}</p>', 'tis-k')
TITLES = {'curriculum': 'Curriculum', 'exams': 'Examinations', 'life': 'Student Life', 'resources': 'Academic Resources'}
INTROS = {'curriculum': CUR_INTRO, 'exams': EX_INTRO, 'life': SL_INTRO, 'resources': AR_INTRO}
TAGS = {'curriculum': 'From KG1 to Grade 12', 'exams': 'Benchmarked against the world', 'life': 'Beyond the classroom', 'resources': 'Everything in one place'}
DESIGN_NAMES = {
    'curriculum': {'a': 'Journey', 'b': 'Tabs', 'c': 'Pathways'},
    'exams': {'a': 'Guide', 'b': 'At a glance', 'c': 'By programme'},
    'life': {'a': 'Showcase', 'b': 'Tabs', 'c': 'Timeline'},
    'resources': {'a': 'Hub', 'b': 'Library', 'c': 'Toolkit'}}

# ------------------------------------------------------------------ sample switcher (test pages only)
IDS = json.load(open(W + 'ac_ids.json')) if os.path.exists(W + 'ac_ids.json') else {}
def purl(p, d):
    i = IDS.get(p + d); return f'/?option=com_sppagebuilder&amp;view=page&amp;id={i}&amp;preview=1' if i else '#'
def switcher():
    rows = ''
    for p in ('curriculum', 'exams', 'life', 'resources'):
        links = ''.join(f'<a href="{purl(p, d)}"' + (' aria-current="page" class="on"' if (p, d) == (PAGE, DESIGN) else '') +
                        f'>{d.upper()}<span> · {DESIGN_NAMES[p][d]}</span></a>' for d in 'abc')
        rows += f'<li class="{"on" if p == PAGE else ""}"><strong>{TITLES[p]}</strong>{links}</li>'
    return sec('sample-switcher', '12', [col(K('sw-c'), W12, [text(K('sw-t'),
        f'<nav class="ac-switch" aria-label="Design samples"><p><i class="fas fa-flask" aria-hidden="true"></i> Design sample (test page, not in the menu)</p><ul>{rows}</ul></nav>', 'ac-switch-w', a=False)], 'col-md-12')],
        'tis-r-ts ac-switch-s', bg='#10304f', pad=P0, label='Sample switcher (remove before going live)')

# ------------------------------------------------------------------ banners
def banner_split(photo, btns, label):
    return sec('banner', '6,6', [
        col(K('bn-a'), W6, [text(K('bn-k'), '<p>Academics</p>', 'tis-k'), heading(K('bn-h'), TITLES[PAGE], 'h1', 'tis-h ts-h1'),
                            text(K('bn-s'), f'<p class="ts-tag">{TAGS[PAGE]}</p><p>{INTROS[PAGE]}</p>', 'ts-bn-t'), buttons(K('bn-b'), btns)], 'col-md-6', 'ts-bn-text'),
        col(K('bn-b2'), W6, [apic('bn-i', photo, 'ts-bn-photo mc-photo')], 'col-md-6', 'ts-bn-pic')],
        'tis-r-ts ts-banner-split tis-dark', bg='#17426f', pad=P(150, 120), label=label, center=True)
def banner_collage(photos, btns, label):
    return sec('banner', '6,6', [
        col(K('bn-a'), W6, [text(K('bn-k'), '<p>Academics</p>', 'tis-k'), heading(K('bn-h'), TITLES[PAGE], 'h1', 'tis-h ts-h1'),
                            text(K('bn-s'), f'<p class="ts-tag">{TAGS[PAGE]}</p><p>{INTROS[PAGE]}</p>', 'ts-bn-t'), buttons(K('bn-b'), btns)], 'col-md-6', 'ts-bn-text'),
        col(K('bn-b2'), W6, [apic(f'bn-i{i}', p, f'mc-cl mc-cl-{i}', a=False) for i, p in enumerate(photos)], 'col-md-6', 'mc-collage')],
        'tis-r-ts ts-banner-split mc-banner-cl tis-dark', bg='#17426f', pad=P(150, 130), label=label, center=True)
def banner_navy(tiles, label, extra=None, pad=(170, 90)):
    t = '<nav aria-label="On this page"><ul class="mc-tiles ac-tiles">' + ''.join(
        f'<li><a href="{u}"><i class="{ic}" aria-hidden="true"></i><span>{tt}</span></a></li>' for ic, tt, u in tiles) + '</ul></nav>'
    return sec('banner', '12', [col(K('bn-c'), W12, [text(K('bn-k'), '<p>Academics</p>', 'tis-k'), heading(K('bn-h'), TITLES[PAGE], 'h1', 'tis-h ts-h1'),
        text(K('bn-s'), f'<p class="ts-tag">{TAGS[PAGE]}</p><p>{INTROS[PAGE]}</p>', 'ts-bn-t')] + ([extra] if extra else []) +
        [text(K('bn-t'), t, 'mc-tiles-w')], 'col-md-12', 'mc-bn-c')], 'tis-r-ts mc-banner-c tis-dark', bg='#17426f', pad=P(*pad), label=label)

# ================================================================== CURRICULUM
def traits_html(cls='ac-traits'):
    return f'<ul class="{cls}">' + ''.join(f'<li><span class="ac-tr-i"><i class="{ic}" aria-hidden="true"></i></span><span>{t}</span></li>' for ic, t in TRAITS) + '</ul>'
def traits_sec(label, bg='#17426f', dark=True, title='The Thamer character', variant=''):
    return sec('character', '12', [head(K('tr'), 'Soft skills', title,
        'From the early years, our students grow into individuals who are:'),
        col(K('tr-c'), W12, [text(K('tr-l'), traits_html('ac-traits ' + variant))], 'col-md-12')],
        'tis-r-ts mc-s ac-tr-s' + (' mc-navy tis-dark' if dark else ''), bg=bg, pad=P(110, 110), label=label)
def stage_text(st):
    if st['k'] == 'upper-secondary':
        return (f'<p class="tis-lead">{st["lead"]}</p><p>Students choose the <strong>British Programme</strong> (Cambridge IGCSE and GCE A Levels) '
                f'or the <strong>American Programme</strong> (a four-year, 32-credit curriculum).</p>')
    return f'<p class="tis-lead">{st["lead"]}</p>' + ''.join(st['body'])
def stage_facts(st):
    return ('<dl class="ac-facts">'
            f'<div><dt><i class="fas fa-compass" aria-hidden="true"></i>Standards</dt><dd>{st["standards"]}</dd></div>'
            f'<div><dt><i class="fas fa-chart-simple" aria-hidden="true"></i>Progress measured by</dt><dd>{", ".join(st["assess"])}</dd></div></dl>')
def pathway_html(pw, kind):
    body = ''.join(f'<p>{p}</p>' for p in pw['p'])
    if kind == 'british':
        body += '<p class="ac-sub">Our subjects include</p>' + ticks(pw['subjects'])
    else:
        body += '<p class="ac-sub">Programme objectives</p>' + ticks(pw['goals'])
    return body + f'<p>{pw["close"]}</p>'
def pathway_card(pw, kind):
    return (f'<div class="ac-path ac-path-{kind}"><div class="ac-path-h"><span class="ac-path-i"><i class="{pw["icon"]}" aria-hidden="true"></i></span>'
            f'<div><h3>{pw["t"]}</h3><p>{pw["sub"]}</p></div></div><div class="ac-path-b">{pathway_html(pw, kind)}</div></div>')
def cur_exams_band(label, bg='#eef4f0'):
    return sec('assessments', '12', [col(K('as-c'), W12, [text(K('as-k'), '<p>Examinations</p>', 'tis-k'), heading(K('as-h'), 'Measured against international benchmarks'),
        text(K('as-t'), '<p>MAP®, Cambridge Checkpoint, IGCSE, A Levels, SAT and DELF: see how our students are assessed at every stage.</p>'),
        more('as-b', [('Cambridge Checkpoint', AL['checkpoint'], 'primary'), ('IGCSEs &amp; A Levels', AL['igcse'], 'outline'),
                      ('American Programme', AL['american'], 'outline'), ('MAP', AL['map'], 'outline')])], 'col-md-12', 'mc-band')],
        'tis-r-ts mc-s tr-slant', bg=bg, pad=P(110, 100), label=label)

def cur_a():
    """A · JOURNEY: split banner, three stage cards, one photo-and-text section per stage, the two pathways, then the Thamer character."""
    S.append(banner_split('vr', [('Explore the Stages', '#stages', 'primary', False), ('Senior Pathways', '#pathways', 'outline', False)], 'A · Banner'))
    S.append(chap([('stages', 'Stages'), ('primary', 'Primary KG1–5'), ('lower-secondary', 'Lower Secondary 6–8'), ('upper-secondary', 'Upper Secondary 9–12'),
                   ('pathways', 'Pathways'), ('character', 'Character')]))
    S.append(sec('stages', '4,4,4', [head(K('stg'), 'One Journey', 'Three stages, one connected curriculum',
                                         'Each stage builds on the last, so students move up without academic gaps.')] +
        [col(K(f'sc{i}'), W4, [feature(K(f'sc-f{i}'), f'{st["t"]}', '#' + st['k'], icon=st['icon'], body=f'<p class="ac-grade">{st["sub"]}</p><p>{st["lead"]}</p>',
                                       cls='ts-card mc-pcard ac-stage-card', pos='before', btn='Read more', delay=90 * i)], 'col-md-4') for i, st in enumerate(STAGES)],
        'tis-r-ts mc-s mc-pcards', pad=P(110, 80), label='A · Three stages (Feature addons)'))
    for i, st in enumerate(STAGES):
        txt = col(K(f'st{i}-a'), W6, [text(K(f'st{i}-k'), f'<p>Stage {st["n"]} · Grades {st["grades"]}</p>', 'tis-k'), heading(K(f'st{i}-h'), st['t']),
                                        text(K(f'st{i}-t'), stage_text(st) + stage_facts(st), 'ac-stage-t')], 'col-md-6')
        ph = col(K(f'st{i}-b'), W6, [apic(f'st{i}-i', st['ph'], 'mc-photo ac-st-photo')], 'col-md-6', 'ac-st-pic' + (' ac-st-left' if i % 2 else ''))
        S.append(sec(st['k'], '6,6', [ph, txt] if i % 2 else [txt, ph], 'tis-r-ts mc-s' + (' tr-slant' if i % 2 else ''),
                     bg='#eef4f0' if i % 2 else None, pad=P(110, 110), label=f'A · {st["t"]}', center=True))
    S.append(sec('pathways', '6,6', [head(K('pw'), 'Senior School Pathways', 'Two routes to university',
                                          'At the end of Grade 8, families choose the pathway that suits their child best, with guidance from our academic team.'),
        col(K('pw-a'), W6, [text(K('pw-at'), pathway_card(BRITISH, 'british'))], 'col-md-6'),
        col(K('pw-b'), W6, [text(K('pw-bt'), pathway_card(AMERICAN, 'american'))], 'col-md-6')],
        'tis-r-ts mc-s ac-pw-s', bg='#f4f6f9', pad=P(110, 110), label='A · Pathways'))
    S.append(traits_sec('A · Thamer character (soft skills)'))
    S.append(cur_exams_band('A · Examinations link', bg=None))

def cur_b():
    """B · TABS: photo collage banner, a band of grade numbers, the three stages in one Tab addon, pathways side by side, the character as a grid."""
    S.append(banner_collage(['kg', 'robotics', 'science'], [('Explore the Stages', '#stages', 'primary', False), ('Senior Pathways', '#pathways', 'outline', False)], 'B · Banner (collage)'))
    stats = '<ul class="ac-stats">' + ''.join(f'<li><a href="#stages"><strong>{st["grades"]}</strong><span>{st["t"]}</span></a></li>' for st in STAGES) + \
            '<li><a href="#pathways"><strong>2</strong><span>Senior pathways</span></a></li></ul>'
    S.append(sec('at-a-glance', '12', [col(K('gl-c'), W12, [text(K('gl-t'), stats, 'ac-stats-w')], 'col-md-12')], 'tis-r-ts mc-s ac-stats-s', pad=P(70, 40), label='B · Key numbers'))
    items = []
    for i, st in enumerate(STAGES):
        h = (f'<div class="ac-tabgrid"><figure>{img_html(st["ph"])}</figure><div><p class="tis-k-in">Stage {st["n"]} · Grades {st["grades"]}</p>'
             f'<h3>{st["t"]}</h3>{stage_text(st)}{stage_facts(st)}</div></div>')
        items.append({"title": st['t'].replace(' Stage', ''), "subtitle": f'Grades {st["grades"]}', "image_or_icon": "icon", "icon": "", "item_visibility": True,
                      "content": inner(K(f'tb{i}'), h)})
    t = native('tab', K('tb'), 'tr-tabs mc-tabs', style='pills', nav_position='nav-top', sp_tab_item=items)
    S.append(sec('stages', '12', [head(K('stg'), 'The Stages', 'Choose a stage', 'From KG1 to Grade 12, each stage builds on the last.'),
        col(K('stg-c'), W12, [anim(t, 100)], 'col-md-12', 'mc-tabs-c')], 'tis-r-ts mc-s tr-slant', bg='#eef4f0', pad=P(120, 110), label='B · Stages (Tab addon)'))
    S.append(sec('pathways', '6,6', [head(K('pw'), 'Senior School Pathways', 'British or American?',
                                          'At the end of Grade 8, T.I.S. holds an orientation for parents and students on both pathways and university requirements worldwide.'),
        col(K('pw-a'), W6, [text(K('pw-at'), pathway_card(BRITISH, 'british'))], 'col-md-6'),
        col(K('pw-b'), W6, [text(K('pw-bt'), pathway_card(AMERICAN, 'american'))], 'col-md-6')],
        'tis-r-ts mc-s ac-pw-s ac-pw-solid', pad=P(110, 110), label='B · Pathways'))
    S.append(traits_sec('B · Thamer character', bg='#2b6843', title='Ten qualities of a Thamer student', variant='ac-traits-num'))
    S.append(cur_exams_band('B · Examinations link'))

def cur_c():
    """C · PATHWAYS: navy banner with stage tiles, the stages in an Accordion beside a photo, pathways in a Tab addon, character chips."""
    S.append(banner_navy([(st['icon'], f'{st["t"].replace(" Stage", "")}<em>Grades {st["grades"]}</em>', '#stages') for st in STAGES] +
                         [('fas fa-route', 'Pathways<em>British or American</em>', '#pathways')], 'C · Banner with tiles'))
    acc = accordion(K('st-acc'), [(f'{st["n"]} · {st["t"]} (Grades {st["grades"]})', stage_text(st) + stage_facts(st)) for st in STAGES], 'tr-acc ts-acc ac-acc')
    S.append(sec('stages', '5,7', [
        col(K('st-a'), W5, [text(K('st-k'), '<p>The Stages</p>', 'tis-k'), heading(K('st-h'), 'Learning that grows with your child'),
                            text(K('st-t'), f'<p>{CUR_INTRO}</p>'), apic('st-i', 'kgline', 'mc-photo ac-photo-tall')], 'col-md-5', 'mc-sticky'),
        col(K('st-b'), W7, [anim(acc, 100)], 'col-md-7')], 'tis-r-ts mc-s', pad=P(110, 110), label='C · Stages (Accordion addon)'))
    t = native('tab', K('pw-t'), 'tr-tabs mc-tabs', style='pills', nav_position='nav-top', sp_tab_item=[
        {"title": BRITISH['t'], "subtitle": 'IGCSE · A Levels', "image_or_icon": "icon", "icon": "", "item_visibility": True,
         "content": inner(K('pw-t0'), f'<div class="ac-tabgrid ac-tabgrid-r"><div>{pathway_html(BRITISH, "british")}</div><figure>{img_html("science")}</figure></div>')},
        {"title": AMERICAN['t'], "subtitle": '32 credits · SAT', "image_or_icon": "icon", "icon": "", "item_visibility": True,
         "content": inner(K('pw-t1'), f'<div class="ac-tabgrid ac-tabgrid-r"><div>{pathway_html(AMERICAN, "american")}</div><figure>{img_html("ictlab")}</figure></div>')}])
    S.append(sec('pathways', '12', [head(K('pw'), 'Senior School Pathways', 'Two pathways, one goal',
                                         'Families choose the British or the American pathway at the end of Grade 8, after an orientation with our academic team.'),
        col(K('pw-c'), W12, [anim(t, 100)], 'col-md-12', 'mc-tabs-c')], 'tis-r-ts mc-s tr-slant', bg='#eef4f0', pad=P(120, 110), label='C · Pathways (Tab addon)'))
    S.append(traits_sec('C · Thamer character', bg=None, dark=False, title='Growing the Thamer character', variant='ac-traits-light'))
    S.append(cur_exams_band('C · Examinations link', bg='#f4f6f9'))

# ================================================================== EXAMINATIONS
def ex_by(k): return next(e for e in EXAMS if e['k'] == k)
def ex_facts(e):
    return ('<dl class="ac-facts ac-facts-card">'
            f'<div><dt><i class="fas fa-user-graduate" aria-hidden="true"></i>Who</dt><dd>{e["who"]}</dd></div>'
            f'<div><dt><i class="fas fa-calendar-check" aria-hidden="true"></i>When</dt><dd>{e["when"]}</dd></div>'
            f'<div><dt><i class="fas fa-stamp" aria-hidden="true"></i>Good to know</dt><dd>{e["by"]}</dd></div></dl>')
def sat_code_html():
    return ('<div class="ac-code"><p class="ac-code-k">College Board school code</p><p class="ac-code-n">' + SAT_CODE['code'] + '</p><ul>' +
            ''.join(f'<li>{l}</li>' for l in SAT_CODE['lines']) + '</ul></div>')
def sat_dates_html():
    lead, rows = SAT_DATES
    return (f'<p>{lead}</p><table class="ac-table"><thead><tr><th scope="col">Test date</th><th scope="col">Registration deadline</th></tr></thead><tbody>' +
            ''.join(f'<tr><td>{a}</td><td>{b}</td></tr>' for a, b in rows) + '</tbody></table>')
def map_links_html():
    return '<ul class="ac-links">' + ''.join(
        f'<li><a href="{AL[u]}" target="_blank" rel="noopener"><span class="ac-links-i"><i class="{ic}" aria-hidden="true"></i></span>'
        f'<span><strong>{t}</strong><em>{d}</em></span><i class="fas fa-arrow-up-right-from-square ac-links-x" aria-hidden="true"></i>'
        f'<span class="tis-sr"> (opens in a new tab)</span></a></li>' for t, d, u, ic in ex_by('map')['links']) + '</ul>'
def exam_body(e, logos_inline=True):
    """full text of one exam, as HTML"""
    h = ''
    if e.get('intro'): h += f'<p>{e["intro"]}</p>'
    for title, lg, ps in e.get('parts', []):
        h += f'<h3 class="ac-part">{title}</h3>' + (f'<p class="ac-part-logo">{logo_html(lg)}</p>' if logos_inline else '') + paras(ps)
    if e.get('options'):
        lead, items = e['options']; h += f'<p class="ac-sub">{lead}</p><ol class="ac-ol">' + ''.join(f'<li>{i}</li>' for i in items) + '</ol>'
    if e['k'] == 'sat':
        h += '<h3 class="ac-part">A. Registration</h3>' + paras([fmt(p) for p in SAT_REG]) + sat_code_html() + '<h3 class="ac-part">B. Testing dates</h3>' + sat_dates_html()
    if e['k'] == 'map':
        h += paras(e['p']) + f'<blockquote class="ac-quote"><p>{e["quote"]}</p></blockquote><p>{e["p2"]}</p>' + map_links_html()
    if e['k'] == 'delf':
        h += paras([fmt(p) for p in e['p']])
    return h
def ex_tiles_html(cls='ac-ex-tiles'):
    return f'<ul class="{cls}">' + ''.join(
        f'<li><a href="#{e["k"]}"><span class="ac-ex-i"><i class="{e["icon"]}" aria-hidden="true"></i></span><em>{e["prog"]}</em><strong>{e["t"]}</strong>'
        f'<span>{e["who"]}</span></a></li>' for e in EXAMS) + '</ul>'
def glance_table(target=None):
    return ('<div class="ac-table-w"><table class="ac-table ac-table-lg"><thead><tr><th scope="col">Exam</th><th scope="col">Programme</th><th scope="col">Who</th>'
            '<th scope="col">When</th><th scope="col">Good to know</th></tr></thead><tbody>' +
            ''.join(f'<tr><th scope="row"><a href="#{target or e["k"]}"><i class="{e["icon"]}" aria-hidden="true"></i> {e["t"]}</a></th><td>{e["prog"]}</td>'
                    f'<td>{e["who"]}</td><td>{e["when"]}</td><td>{e["by"]}</td></tr>' for e in EXAMS) + '</tbody></table></div>')

def ex_a():
    """A · GUIDE: split banner, five exam tiles, then one section per exam: logos and key facts beside the full text."""
    S.append(banner_split('library', [('Find an Exam', '#exams', 'primary', False), ('SAT School Code', '#sat', 'outline', False)], 'A · Banner'))
    S.append(sec('exams', '12', [head(K('ex'), 'At a Glance', 'Five exams and assessments', 'Choose one to read how it works at T.I.S.'),
        col(K('ex-c'), W12, [text(K('ex-t'), ex_tiles_html(), 'ac-ex-tiles-w')], 'col-md-12')], 'tis-r-ts mc-s', pad=P(110, 80), label='A · Exam tiles'))
    for i, e in enumerate(EXAMS):
        side = [text(K(f'e{i}-lg'), '<div class="ac-logos">' + ''.join(logo_html(l) for l in e['logo']) + '</div>', 'ac-logos-w', a=False)] if e['logo'] else \
               [text(K(f'e{i}-lg'), f'<div class="ac-logos ac-logos-icon"><span class="ac-big-i"><i class="{e["icon"]}" aria-hidden="true"></i></span></div>', 'ac-logos-w', a=False)]
        side += [text(K(f'e{i}-f'), ex_facts(e))]
        S.append(sec(e['k'], '4,8', [
            col(K(f'e{i}-a'), W4, side, 'col-md-4', 'mc-sticky ac-ex-side'),
            col(K(f'e{i}-b'), W8, [text(K(f'e{i}-k'), f'<p>{e["prog"]}</p>', 'tis-k'), heading(K(f'e{i}-h'), e['t']),
                                   text(K(f'e{i}-t'), f'<p class="tis-lead">{e["short"]}</p>' + exam_body(e, logos_inline=False), 'ac-ex-t')], 'col-md-8')],
            'tis-r-ts mc-s' + (' tr-slant' if i % 2 else ''), bg='#eef4f0' if i % 2 else None, pad=P(110, 110), label=f'A · {e["t"]}'))
    S.append(cur_help('A'))

def ex_b():
    """B · AT A GLANCE: navy banner with every exam logo, a comparison table, then every exam in one Accordion addon."""
    logos = text(K('bn-l'), '<div class="ac-logo-strip">' + ''.join(logo_html(l) for l in ('primary', 'secondary', 'igcse', 'alevel', 'sat', 'delf')) + '</div>', 'ac-logo-strip-w', a=False)
    S.append(banner_navy([(e['icon'], f'{e["t"]}<em>{e["who"]}</em>', '#details') for e in EXAMS], 'B · Banner with exam tiles', extra=logos))
    S.append(sec('at-a-glance', '12', [head(K('gl'), 'At a Glance', 'Compare the exams', 'Who takes each exam, and when.'),
        col(K('gl-c'), W12, [text(K('gl-t'), glance_table('details'), 'ac-table-wrap')], 'col-md-12')], 'tis-r-ts mc-s', pad=P(110, 80), label='B · Comparison table'))
    acc = accordion(K('ex-acc'), [(f'{e["t"]} · {e["prog"]}', f'<p class="tis-lead">{e["short"]}</p>' + exam_body(e)) for e in EXAMS],
                    'tr-acc ts-acc ac-acc ac-acc-ex')
    S.append(sec('details', '4,8', [
        col(K('dt-a'), W4, [text(K('dt-k'), '<p>In Detail</p>', 'tis-k'), heading(K('dt-h'), 'How each exam works'),
                            text(K('dt-t'), '<p>Open an exam to read about its sessions, subjects, results and how students prepare.</p>' + sat_code_html())], 'col-md-4', 'mc-sticky'),
        col(K('dt-b'), W8, [anim(acc, 100)], 'col-md-8')], 'tis-r-ts mc-s tr-slant', bg='#eef4f0', pad=P(120, 110), label='B · Exams (Accordion addon)'))
    S.append(cur_help('B'))

def ex_c():
    """C · BY PROGRAMME: collage banner, one Tab addon by programme (British, American, MAP, DELF), MAP links as cards."""
    S.append(banner_collage(['library', 'science', 'ictlab'], [('British Programme', '#programmes', 'primary', False), ('MAP Practice Tests', '#map-links', 'outline', False)],
                            'C · Banner (collage)'))
    cp, ig, sat, mp, df = (ex_by(k) for k in ('cambridge-checkpoint', 'igcse-and-a-levels', 'sat', 'map', 'delf'))
    def pane(es):
        return ''.join(f'<section class="ac-pane"><span id="{e["k"]}" class="mc-anchor"></span><div class="ac-pane-h"><h3>{e["t"]}</h3>{ex_facts(e)}</div>{exam_body(e)}</section>' for e in es)
    items = [('British Programme', 'Checkpoint · IGCSE · A Level', pane([cp, ig])), ('American Programme', 'SAT', pane([sat])),
             ('MAP Growth', 'Grades K–8', pane([mp])), ('DELF', 'French diplomas', pane([df]))]
    t = native('tab', K('pg-t'), 'tr-tabs mc-tabs ac-tabs-ex', style='pills', nav_position='nav-top', sp_tab_item=[
        {"title": a, "subtitle": b, "image_or_icon": "icon", "icon": "", "item_visibility": True, "content": inner(K(f'pg-t{i}'), h)} for i, (a, b, h) in enumerate(items)])
    S.append(sec('programmes', '12', [head(K('pg'), 'By Programme', 'Exams for every pathway', 'Choose a programme to see its exams.'),
        col(K('pg-c'), W12, [anim(t, 100)], 'col-md-12', 'mc-tabs-c')], 'tis-r-ts mc-s', pad=P(110, 110), label='C · Programmes (Tab addon)'))
    S.append(sec('map-links', '12', [head(K('ml'), 'MAP Growth', 'NWEA quick links', 'For teachers and students.'),
        col(K('ml-c'), W12, [text(K('ml-t'), map_links_html(), 'ac-links-w')], 'col-md-12')], 'tis-r-ts mc-s mc-navy tis-dark', bg='#17426f', pad=P(100, 100), label='C · MAP links'))
    S.append(cur_help('C'))

def cur_help(d):
    return sec('questions', '12', [col(K('hq-c'), W12, [text(K('hq-k'), '<p>Questions?</p>', 'tis-k'), heading(K('hq-h'), 'We are here to help'),
        text(K('hq-t'), '<p>Our academic team is happy to answer questions about exams, pathways and results.</p>'),
        more('hq-b', [('Contact Us', AL['contact'], 'primary'), ('Curriculum', AL['primary'], 'outline')])], 'col-md-12', 'mc-band')],
        'tis-r-ts mc-s', bg='#f4f6f9', pad=P(90, 90), label=f'{d} · Questions')

# ================================================================== STUDENT LIFE
def acts_html(cls='ac-acts'):
    return f'<ul class="{cls}">' + ''.join(f'<li><span class="ac-act-i"><i class="{ic}" aria-hidden="true"></i></span><h3>{t}</h3><p>{d}</p></li>' for ic, t, d in ACTS) + '</ul>'
def clubs_html():
    return '<ul class="ac-clubs">' + ''.join(f'<li><span class="ac-act-i"><i class="{ic}" aria-hidden="true"></i></span><div><em>{w}</em><h3>{t}</h3><p>{d}</p></div></li>'
                                           for ic, t, w, d in CLUBS) + '</ul>'
def stages_html(cls='ac-steps'):
    return f'<ol class="{cls}">' + ''.join(f'<li><span class="ac-step-n">{n.split()[1]}</span><div><em>{n}</em><h3>{t}</h3><p>{d}</p>' + (f'<p class="ac-note">{note}</p>' if note else '') + '</div></li>'
                                           for n, t, d, note in COUNCIL_STAGES) + '</ol>'
def video_btn(key):
    return more(key, [('Watch the Student Council Promo', AL['council_video'], 'primary')])
def extra_text(): return paras(EXTRA_P[:1]) + clubs_html() + paras(EXTRA_P[1:]) + tipbox(CLUBS_NOTE)
def trips_text(): return paras(TRIPS) + tipbox(TRIPS_NOTE, 'Please note')

def life_a():
    """A · SHOWCASE: split banner, co-curricular aims beside a photo trio, ten activity cards, clubs and trips, then the Student Council steps."""
    S.append(banner_split('team', [('Activities', '#activities', 'primary', False), ('Student Council', '#student-council', 'outline', False)], 'A · Banner'))
    S.append(chap([('co-curricular', 'Co-curricular'), ('activities', 'Activities'), ('extra-curricular', 'Clubs'), ('school-trips', 'School Trips'), ('student-council', 'Student Council')]))
    S.append(sec('co-curricular', '6,6', [
        col(K('co-a'), W6, [text(K('co-k'), '<p>A. Co-curricular Activities</p>', 'tis-k'), heading(K('co-h'), 'Something for every student'),
                            text(K('co-t'), f'<p>{CO_INTRO}</p>' + ticks(CO_GOALS))], 'col-md-6'),
        col(K('co-b'), W6, [apic(f'co-i{i}', p, f'ac-trio ac-trio-{i}', a=False) for i, p in enumerate(['act3', 'act1', 'act2'])], 'col-md-6', 'ac-trio-c')],
        'tis-r-ts mc-s', pad=P(110, 110), label='A · Co-curricular', center=True))
    S.append(sec('activities', '12', [head(K('ac'), 'Through the Year', 'Co-curricular activities include',
                                           'These are some of the activities, but not all of them.'),
        col(K('ac-c'), W12, [text(K('ac-t'), acts_html())], 'col-md-12')], 'tis-r-ts mc-s tr-slant', bg='#eef4f0', pad=P(120, 110), label='A · Ten activities'))
    S.append(sec('extra-curricular', '6,6', [
        col(K('ex-a'), W6, [apic('ex-i', 'gym', 'mc-photo')], 'col-md-6'),
        col(K('ex-b'), W6, [text(K('ex-k'), '<p>B. Extra-curricular Activities</p>', 'tis-k'), heading(K('ex-h'), 'Clubs and after-school activities'),
                            text(K('ex-t'), extra_text())], 'col-md-6')], 'tis-r-ts mc-s', pad=P(110, 110), label='A · Extra-curricular', center=True))
    S.append(sec('school-trips', '8,4', [
        col(K('tp-a'), W8, [text(K('tp-k'), '<p>School Trips</p>', 'tis-k'), heading(K('tp-h'), 'Three trips every term'), text(K('tp-t'), trips_text())], 'col-md-8'),
        col(K('tp-b'), W4, [text(K('tp-n'), '<ul class="ac-trip-n"><li><strong>2</strong><span>recreational trips</span></li><li><strong>1</strong><span>educational trip</span></li></ul>'
                                            '<p class="ac-trip-f">every term</p>', 'ac-trip-w')], 'col-md-4')],
        'tis-r-ts mc-s mc-navy tis-dark', bg='#17426f', pad=P(100, 100), label='A · School trips', center=True))
    S.append(sec('student-council', '7,5', [
        col(K('sc-a'), W7, [text(K('sc-k'), '<p>Student Council</p>', 'tis-k'), heading(K('sc-h'), 'Every student has a voice'), text(K('sc-t'), paras(COUNCIL_P)), video_btn('sc-v')], 'col-md-7'),
        col(K('sc-b'), W5, [apic('sc-i', 'council', 'mc-photo ac-portrait')], 'col-md-5')], 'tis-r-ts mc-s', pad=P(110, 60), label='A · Student Council', center=True))
    S.append(sec('elections', '12', [head(K('el'), 'Elections', 'Three stages, chosen fairly'),
        col(K('el-c'), W12, [text(K('el-t'), stages_html('ac-steps ac-steps-row')), text(K('el-x'), f'<p class="ac-close">{COUNCIL_CLOSE}</p>')], 'col-md-12')],
        'tis-r-ts mc-s tr-slant', bg='#eef4f0', pad=P(110, 110), label='A · Election stages'))

def life_b():
    """B · TABS: collage banner, one Tab addon with Activities, Clubs, Trips and Student Council, then a photo strip."""
    S.append(banner_collage(['act1', 'astro', 'act2'], [('Explore Student Life', '#student-life', 'primary', False), ('Student Council', '#student-life', 'outline', False)], 'B · Banner (collage)'))
    council = paras(COUNCIL_P) + f'<p><a class="ac-btn-link" href="{AL["council_video"]}" target="_blank" rel="noopener"><i class="fas fa-circle-play" aria-hidden="true"></i> Watch the Student Council Promo</a></p>' + \
              stages_html() + f'<p>{COUNCIL_CLOSE}</p>'
    items = [('Activities', 'Co-curricular', f'<p>{CO_INTRO}</p>' + ticks(CO_GOALS) + '<p class="ac-sub">Co-curricular activities include, but are not limited to:</p>' + acts_html('ac-acts ac-acts-2')),
             ('Clubs', 'Extra-curricular', extra_text()), ('School Trips', 'Every term', trips_text()), ('Student Council', 'Elections', council)]
    t = native('tab', K('sl-t'), 'tr-tabs mc-tabs', style='pills', nav_position='nav-top', sp_tab_item=[
        {"title": a, "subtitle": b, "image_or_icon": "icon", "icon": "", "item_visibility": True, "content": inner(K(f'sl-t{i}'), h)} for i, (a, b, h) in enumerate(items)])
    S.append(sec('student-life', '12', [head(K('sl'), 'Student Life', 'Learning beyond the classroom', 'Choose a tab to explore.'),
        col(K('sl-c'), W12, [anim(t, 100)], 'col-md-12', 'mc-tabs-c')], 'tis-r-ts mc-s', pad=P(110, 110), label='B · Student life (Tab addon)'))
    S.append(sec('moments', '3,3,3,3', [col(K(f'mo{i}'), W3, [apic(f'mo-i{i}', p, 'ac-strip')], 'col-md-3') for i, p in enumerate(['gym', 'friends', 'team', 'kgline'])],
                 'tis-r-ts mc-s ac-strip-s', bg='#eef4f0', pad=P(80, 80), label='B · Photo strip'))
    S.append(sec('join', '12', [col(K('jn-c'), W12, [text(K('jn-k'), '<p>Join Us</p>', 'tis-k'), heading(K('jn-h'), 'Be part of the T.I.S. community'),
        text(K('jn-t'), '<p>Find out how to join Thamer International Schools.</p>'),
        more('jn-b', [('Make an Enquiry', AL['enquiry'], 'primary'), ('Contact Us', AL['contact'], 'outline')])], 'col-md-12', 'mc-band')],
        'tis-r-ts mc-s mc-navy tis-dark', bg='#17426f', pad=P(100, 100), label='B · Join us'))

def life_c():
    """C · TIMELINE: navy banner with tiles, activities as a numbered list beside photos, clubs and trips cards, the election stages in a Timeline addon."""
    S.append(banner_navy([('fas fa-masks-theater', 'Activities<em>Co-curricular</em>', '#activities'), ('fas fa-people-group', 'Clubs<em>Extra-curricular</em>', '#clubs-and-trips'),
                          ('fas fa-bus', 'School Trips<em>Every term</em>', '#clubs-and-trips'), ('fas fa-check-to-slot', 'Student Council<em>Elections</em>', '#student-council')], 'C · Banner with tiles'))
    S.append(sec('activities', '7,5', [
        col(K('ac-a'), W7, [text(K('ac-k'), '<p>A. Co-curricular Activities</p>', 'tis-k'), heading(K('ac-h'), 'A year full of moments'),
                            text(K('ac-t'), f'<p>{CO_INTRO}</p>' + ticks(CO_GOALS) + '<p class="ac-sub">Co-curricular activities include, but are not limited to:</p>' + acts_html('ac-acts ac-acts-list'))], 'col-md-7'),
        col(K('ac-b'), W5, [apic('ac-i0', 'act1', 'mc-photo ac-portrait', a=False), apic('ac-i1', 'astro', 'mc-photo ac-portrait', a=False)], 'col-md-5', 'mc-sticky ac-stack')],
        'tis-r-ts mc-s', pad=P(110, 110), label='C · Activities'))
    S.append(sec('clubs-and-trips', '6,6', [
        col(K('cl-a'), W6, [text(K('cl-t'), '<div class="ac-panel"><p class="tis-k-in">B. Extra-curricular Activities</p><h3>Clubs and after-school activities</h3>' + extra_text() + '</div>')], 'col-md-6'),
        col(K('cl-b'), W6, [text(K('tr-t'), '<div class="ac-panel"><p class="tis-k-in">School Trips</p><h3>Three trips every term</h3>' + trips_text() + '</div>')], 'col-md-6')],
        'tis-r-ts mc-s tr-slant ac-panels', bg='#eef4f0', pad=P(120, 110), label='C · Clubs and trips'))
    tl = timeline(K('el-tl'), [(n, t, f'<p>{d}</p>' + (f'<p><em>{note}</em></p>' if note else ''), APH[p][0], APH[p][1])
                               for (n, t, d, note), p in zip(COUNCIL_STAGES, ['council', 'friends', 'reading'])], 'ac-tl')
    S.append(sec('student-council', '12', [head(K('sc'), 'Student Council', 'Every student has a voice', ' '.join(COUNCIL_P).replace('<strong>', '').replace('</strong>', '')),
        col(K('sc-c'), W12, [video_btn('sc-v'), anim(tl, 100), text(K('sc-x'), f'<p class="ac-close">{COUNCIL_CLOSE}</p>')], 'col-md-12', 'ac-tl-c')],
        'tis-r-ts mc-s', pad=P(110, 110), label='C · Student Council (Timeline addon)'))

# ================================================================== ACADEMIC RESOURCES
def res_cards(prefix, cls):
    cols = []
    for i, (k, t, ic, d, u, nt, badge) in enumerate(RES):
        body = (f'<p class="ac-badge">{badge}</p>' if badge else '') + f'<p>{d}</p>'
        btn = 'Download' if k == 'calendars' else ('Read the Policy' if k == 'homework-policy' else 'Open')
        cols.append(col(K(f'{prefix}{i}'), W4, [feature(K(f'{prefix}f{i}'), t, u, icon=ic, body=body, cls=cls, pos='before', btn=btn, new_tab=nt, delay=60 * i)], 'col-md-4'))
    return cols
def hw_time_html():
    mx = max(m for _, m in HW_TIMES)
    return ('<ul class="ac-bars">' + ''.join(f'<li><span class="ac-bar-l">{g}</span><span class="ac-bar"><span style="width:{round(m / mx * 100)}%"></span></span>'
                                             f'<strong>{m} min</strong></li>' for g, m in HW_TIMES) + '</ul>' + f'<p class="ac-note">Daily, as a guide. {HW_TIMES_NOTE}</p>')
def role_html(r, with_title=True):
    k, t, ic, title, ps, tips = r
    h = (f'<h3>{title}</h3>' if with_title else '') + paras(ps)
    if tips: h += f'<div class="ac-tips"><p class="ac-sub"><i class="fas fa-lightbulb" aria-hidden="true"></i> {tips[0]}</p>' + ticks(tips[1]) + '</div>'
    return h
def cal_rows(items, cls='mc-files'):
    return (f'<ul class="{cls}">' + ''.join(
        f'<li><a href="{cal_url(l, y)}"><span class="mc-file-i"><i class="fas fa-file-pdf" aria-hidden="true"></i></span>'
        f'<strong>Academic Calendar {y}</strong><em><span class="mc-lang mc-{l[:2].lower()}">{l}</span>PDF</em>'
        f'<span class="mc-dl"><i class="fas fa-download" aria-hidden="true"></i><span class="tis-sr">Download</span></span></a></li>' for l, y in items) + '</ul>')
def cal_covers(items):
    return ('<ul class="mc-covers ac-cal-covers">' + ''.join(
        f'<li><a href="{cal_url(l, y)}" class="mc-cv-{l[:2].lower()}"><span class="mc-cv-top"><span>T.I.S.</span><span>Calendar</span></span>'
        f'<strong>{y}</strong><span class="mc-cv-y">Academic Calendar</span><span class="mc-cv-foot"><span class="mc-lang mc-{l[:2].lower()}">{l}</span><span>PDF</span></span></a></li>'
        for l, y in items) + '</ul>')
def portal_band(d, bg='#17426f'):
    tiles = [r for r in RES if r[5]]
    html = '<ul class="mc-apps ac-portal">' + ''.join(f'<li><a href="{u}" target="_blank" rel="noopener"><span class="mc-app-i"><i class="{ic}" aria-hidden="true"></i></span>'
                                                     f'<strong>{t}</strong><em>T.I.S. Portal</em><span class="tis-sr"> (opens in a new tab)</span></a></li>' for k, t, ic, dd, u, nt, b in tiles) + '</ul>'
    return sec('portal', '12', [col(K('pt-c'), W12, [text(K('pt-k'), '<p>T.I.S. Portal</p>', 'tis-k'), heading(K('pt-h'), 'Online learning resources'),
        text(K('pt-t'), '<p>Agendas and notifications, stories and software are on the T.I.S. Portal. Sign in with your school account.</p>'),
        text(K('pt-l'), html, 'mc-apps-w')], 'col-md-12', 'mc-band')], 'tis-r-ts mc-s mc-navy tis-dark', bg=bg, pad=P(100, 100), label=f'{d} · T.I.S. Portal')
def handbooks_band(d):
    return sec('handbooks', '8,4', [
        col(K('hb-a'), W8, [text(K('hb-k'), '<p>Handbooks</p>', 'tis-k'), heading(K('hb-h'), 'School handbooks'),
                            text(K('hb-t'), '<p>Our handbooks are shared with the T.I.S. community only. Sign in with your school account to view and download them.</p>')], 'col-md-8'),
        col(K('hb-b'), W4, [text(K('hb-i'), '<p class="mc-lock"><i class="fas fa-lock" aria-hidden="true"></i><span>Sign-in required</span></p>', 'mc-lock-w', a=False),
                            more('hb-bt', [('View Handbooks', AL['handbooks'], 'primary')])], 'col-md-4', 'mc-yb-act')],
        'tis-r-ts mc-s ac-hb', bg='#f4f6f9', pad=P(90, 90), label=f'{d} · Handbooks', center=True)

def res_a():
    """A · HUB: split banner, six resource cards, the homework policy (roles in a Tab addon, time chart, reading), calendars as file rows, portal tiles."""
    S.append(banner_split('reading', [('Homework Policy', '#homework-policy', 'primary', False), ('Academic Calendars', '#academic-calendars', 'outline', False)], 'A · Banner'))
    S.append(sec('resources', '4,4,4', [head(K('rs'), 'Resources', 'Find what you need', 'Six resources for students and parents.')] + res_cards('rc', 'ts-card mc-pcard ac-res'),
                 'tis-r-ts mc-s mc-pcards', pad=P(110, 80), label='A · Six resources (Feature addons)'))
    t = native('tab', K('hw-t'), 'tr-tabs mc-tabs', style='pills', nav_position='nav-top', sp_tab_item=[
        {"title": r[1], "subtitle": 'Role and responsibilities', "image_or_icon": "icon", "icon": "", "item_visibility": True, "content": inner(K(f'hw-t{i}'), role_html(r))}
        for i, r in enumerate(HW_ROLES)])
    S.append(sec('homework-policy', '12', [head(K('hw'), 'Homework Policy', 'Homework that helps learning', ''),
        col(K('hw-i'), W12, [text(K('hw-it'), paras(HW_INTRO), 'ac-cols2')], 'col-md-12'),
        col(K('hw-c'), W12, [anim(t, 100)], 'col-md-12', 'mc-tabs-c')], 'tis-r-ts mc-s tr-slant', bg='#eef4f0', pad=P(120, 110), label='A · Homework policy (Tab addon by role)'))
    S.append(sec('amount-of-homework', '6,6', [
        col(K('am-a'), W6, [text(K('am-k'), '<p>Amount of Homework</p>', 'tis-k'), heading(K('am-h'), 'How long each day?'), text(K('am-t'), paras(HW_AMOUNT))], 'col-md-6'),
        col(K('am-b'), W6, [text(K('am-c'), hw_time_html(), 'ac-bars-w')], 'col-md-6')], 'tis-r-ts mc-s', pad=P(110, 100), label='A · Amount of homework', center=True))
    S.append(sec('reading', '5,7', [
        col(K('rd-a'), W5, [apic('rd-i', 'library', 'mc-photo')], 'col-md-5'),
        col(K('rd-b'), W7, [text(K('rd-k'), '<p>Reading</p>', 'tis-k'), heading(K('rd-h'), 'An important activity alongside homework'), text(K('rd-t'), paras(HW_READING))], 'col-md-7')],
        'tis-r-ts mc-s', bg='#f4f6f9', pad=P(110, 110), label='A · Reading', center=True))
    S.append(sec('academic-calendars', '12', [head(K('cl'), 'Academic Calendars', 'Plan the school year', 'Select a calendar to download it (PDF).'),
        col(K('cl-c'), W12, [text(K('cl-t'), cal_rows(CALS), 'ac-cal-w')], 'col-md-12')], 'tis-r-ts mc-s', pad=P(110, 100), label='A · Academic calendars'))
    S.append(handbooks_band('A'))
    S.append(portal_band('A'))

def res_b():
    """B · LIBRARY: collage banner, resources as app tiles, the homework policy as an Accordion addon beside a sticky time chart, calendars in an Accordion."""
    S.append(banner_collage(['library', 'complab', 'vr'], [('Homework Policy', '#homework-policy', 'primary', False), ('Academic Calendars', '#academic-calendars', 'outline', False)],
                            'B · Banner (collage)'))
    tiles = '<ul class="mc-apps ac-res-apps">' + ''.join(
        f'<li><a href="{u}"' + (' target="_blank" rel="noopener"' if nt else '') + f'><span class="mc-app-i"><i class="{ic}" aria-hidden="true"></i></span><strong>{t}</strong>'
        f'<em>{b or ("PDF downloads" if k == "calendars" else "On this page")}</em></a></li>' for k, t, ic, d, u, nt, b in RES) + '</ul>'
    S.append(sec('resources', '12', [head(K('rs'), 'Resources', 'Everything students and parents need', ''),
        col(K('rs-c'), W12, [text(K('rs-t'), tiles, 'mc-apps-w')], 'col-md-12')], 'tis-r-ts mc-s', pad=P(110, 80), label='B · Resource tiles'))
    roles = [(f'{["A", "C", "D"][i]}. {r[3]}', role_html(r, False)) for i, r in enumerate(HW_ROLES)]
    acc = accordion(K('hw-acc'), [('Why homework matters', paras(HW_INTRO))] + roles +
                    [('E. Amount of homework', paras(HW_AMOUNT) + hw_time_html()), ('Reading: an important activity alongside homework', paras(HW_READING))], 'tr-acc ts-acc ac-acc')
    S.append(sec('homework-policy', '4,8', [
        col(K('hw-a'), W4, [text(K('hw-k'), '<p>Homework Policy</p>', 'tis-k'), heading(K('hw-h'), 'Homework that helps learning'),
                            text(K('hw-c'), '<p class="ac-sub">Daily homework time, as a guide</p>' + hw_time_html(), 'ac-bars-w ac-bars-sm')], 'col-md-4', 'mc-sticky'),
        col(K('hw-b'), W8, [anim(acc, 100)], 'col-md-8')], 'tis-r-ts mc-s tr-slant', bg='#eef4f0', pad=P(120, 110), label='B · Homework policy (Accordion addon)'))
    cal = accordion(K('cl-acc'), [('This year and next', cal_rows(CALS[:2])), ('2021–2024', cal_rows(CALS[2:7])), ('Archive: 2014–2021', cal_rows(CALS[7:]))], 'tr-acc ts-acc mc-acc')
    S.append(sec('academic-calendars', '4,8', [
        col(K('cl-a'), W4, [text(K('cl-k'), '<p>Academic Calendars</p>', 'tis-k'), heading(K('cl-h'), 'Plan the school year'),
                            text(K('cl-t'), '<p>Term dates and holidays for every school year. Select a calendar to download it (PDF).</p>'), apic('cl-i', 'kgline', 'mc-photo')], 'col-md-4'),
        col(K('cl-b'), W8, [anim(cal, 100)], 'col-md-8')], 'tis-r-ts mc-s', pad=P(110, 110), label='B · Calendars (Accordion addon)'))
    S.append(handbooks_band('B'))
    S.append(portal_band('B', bg='#2b6843'))

def res_c():
    """C · TOOLKIT: navy banner with six tiles, the latest calendars as covers, the homework policy as three role cards, the time chart, then the portal."""
    S.append(banner_navy([(ic, f'{t}<em>{b or ("PDF" if k == "calendars" else "Policy")}</em>', u if u.startswith('#') else u) for k, t, ic, d, u, nt, b in RES],
                         'C · Banner with six tiles'))
    S.append(sec('academic-calendars', '12', [head(K('cl'), 'Academic Calendars', 'Plan the school year', 'Select a calendar to download it (PDF).'),
        col(K('cl-c'), W12, [text(K('cl-t'), cal_covers(CALS), 'ac-cal-w')], 'col-md-12')], 'tis-r-ts mc-s', pad=P(110, 100), label='C · Calendars as covers'))
    S.append(sec('homework-policy', '12', [head(K('hw'), 'Homework Policy', 'Homework is a team effort', ''),
        col(K('hw-i'), W12, [text(K('hw-it'), paras(HW_INTRO), 'ac-cols2')], 'col-md-12')], 'tis-r-ts mc-s tr-slant', bg='#eef4f0', pad=P(120, 40), label='C · Homework intro'))
    S.append(sec('roles', '4,4,4', [col(K(f'rl{i}'), W4, [text(K(f'rl-t{i}'), f'<div class="ac-role"><span class="ac-role-i"><i class="{r[2]}" aria-hidden="true"></i></span>'
                                                                            f'<p class="tis-k-in">{r[1]}</p>{role_html(r)}</div>')], 'col-md-4') for i, r in enumerate(HW_ROLES)],
                 'tis-r-ts mc-s ac-roles', bg='#eef4f0', pad=P(30, 110), label='C · Three roles'))
    S.append(sec('amount-of-homework', '6,6', [
        col(K('am-a'), W6, [text(K('am-c'), hw_time_html(), 'ac-bars-w ac-bars-dark')], 'col-md-6'),
        col(K('am-b'), W6, [text(K('am-k'), '<p>Amount of Homework</p>', 'tis-k'), heading(K('am-h'), 'How long each day?'), text(K('am-t'), paras(HW_AMOUNT))], 'col-md-6')],
        'tis-r-ts mc-s mc-navy tis-dark ac-rev-m', bg='#17426f', pad=P(110, 110), label='C · Amount of homework', center=True))
    S.append(sec('reading', '12', [head(K('rd'), 'Reading', 'An important activity alongside homework', ''),
        col(K('rd-c'), W12, [text(K('rd-t'), paras(HW_READING), 'ac-cols2')], 'col-md-12')], 'tis-r-ts mc-s', pad=P(110, 100), label='C · Reading'))
    S.append(handbooks_band('C'))
    S.append(portal_band('C'))

# ------------------------------------------------------------------ build
S.append(switcher())
{('curriculum', 'a'): cur_a, ('curriculum', 'b'): cur_b, ('curriculum', 'c'): cur_c,
 ('exams', 'a'): ex_a, ('exams', 'b'): ex_b, ('exams', 'c'): ex_c,
 ('life', 'a'): life_a, ('life', 'b'): life_b, ('life', 'c'): life_c,
 ('resources', 'a'): res_a, ('resources', 'b'): res_b, ('resources', 'c'): res_c}[(PAGE, DESIGN)]()
for s_ in S:
    if s_.get('id') in NAMES and not s_['settings'].get('id'): s_['settings']['id'] = NAMES[s_['id']]
out = W + f'../out/ac{PAGE[0]}{DESIGN}'; os.makedirs(out, exist_ok=True)
finish(out, ['v6.css', 'vr.css', 'v13.css', 'v14.css', 'v15.css', 'mm.css', 'ac.css'])
