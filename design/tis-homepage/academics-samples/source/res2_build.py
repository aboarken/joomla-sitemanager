"""Academic Resources, second layout (www page 233): one straight column of full-width sections, no alternating photo/text rows. python3 res2_build.py"""
import sys, json
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
sys.argv = ['ac_build.py', 'resources', 'd']
exec(compile(open(W + 'ac_build.py').read().split('# ------------------------------------------------------------------ build')[0], 'ac', 'exec'))
live = json.load(open(W + 'bk_p233_before_layout.json'))['data']['content']; live = json.loads(live) if isinstance(live, str) else live
L = {x['settings'].get('id'): x for x in live}
W4 = R('33.333333%', '33.333333%', '100%', '100%', '100%')
CAL = '/academics/downloads/calendars'
SR = '<span class="tis-sr"> (opens in a new tab)</span>'
def head(k, kick, title, body, extra=()):
    return col(K(f'r{k}-a'), W12, [text(K(f'r{k}-k'), f'<p>{kick}</p>', 'tis-k'), heading(K(f'r{k}-h'), title), text(K(f'r{k}-t'), body, 'r2-t')] + list(extra), 'col-md-12', 'r2-head')
def rsec(key, lay, cols, label, tint=False, cls='', pad=(110, 110)):
    return sec(key, lay, cols, ('tis-r-ts mc-s r2 ' + cls).strip() + (' tr-slant' if tint else ''), bg='#eef4f0' if tint else None, pad=P(*pad), label=label)
N = []
# 1 every resource in one grid, each with its own button
TILES = [('Homework Policy', 'fas fa-house-laptop', 'How homework works at T.I.S., and how parents, students and teachers each help.', '#homework-policy', False, 'Read the Policy'),
         ('Academic Calendars', 'fas fa-calendar-days', 'Term dates and holidays for every school year, ready to download (PDF).', CAL, False, 'View Calendars'),
         ('Handbooks', 'fas fa-book', 'School handbooks for the T.I.S. community.', AL['handbooks'], False, 'View Handbooks'),
         ('Agendas &amp; Notifications', 'fas fa-list-check', 'Weekly agendas and notifications, on the T.I.S. Portal.', AL['agendas'], True, 'Open Agendas'),
         ('Stories', 'fas fa-book-open-reader', 'Stories to read and enjoy, on the T.I.S. Portal.', AL['stories'], True, 'Open Stories'),
         ('Software', 'fas fa-laptop-code', 'Software and apps used for learning, on the T.I.S. Portal.', AL['software'], True, 'Open Software')]
def tile(i, t, ic, b, u, nt, go):
    a = f'<a class="r2-go" href="{u}"' + (' target="_blank" rel="noopener"' if nt else '') + f'>{go}{SR if nt else ""}<i class="fas fa-{"arrow-up-right-from-square" if nt else "arrow-right"}" aria-hidden="true"></i></a>'
    return col(K(f'rt{i}'), W4, [feature(K(f'rf{i}'), t, '', icon=ic, body=f'<p>{b}</p><p>{a}</p>', cls='ts-card', pos='before', delay=90 * (i % 3))], 'col-md-4', 'r2-tile')
N.append(rsec('our-resources', '12,4,4,4,4,4,4', [
    head('o', 'Our Resources', 'Six resources for students and parents', '<p class="tis-lead">Handbooks and the T.I.S. Portal need your school account. Academic calendars are open to everyone.</p>')] +
    [tile(i, *t) for i, t in enumerate(TILES)], 'Resources grid', cls='ts-pillars r2-res', tint=False))
N[0]['settings'].update(background_type='color', background_color='#eef4f0')
# 2 policy: centred title, one wide photo, the purpose and the policy side by side
N.append(rsec('homework-policy', '12,12', [
    head('p', 'Homework Policy', 'Homework that helps learning', f'<p class="tis-lead">{HW_INTRO[0]}</p>'),
    col(K('rp-b'), W12, [apic('rp-i', 'vr', 'r2-wide'), text(K('rp-c'), f'<div class="r2-two"><div><h3>Why we set homework</h3><p>{HW_INTRO[1]}</p></div><div><h3>What the policy does</h3><p>{HW_INTRO[2]}</p></div></div>', 'r2-w')], 'col-md-12')],
    'Homework policy', cls='tr-slant ts-slant-white'))
# 3 roles: three equal cards, then the tips for parents in one row
def role(r):
    k, t, ic, title, ps, tips = r
    return f'<div class="r2-role"><i class="{ic}" aria-hidden="true"></i><h3>{t}</h3>{paras(ps)}</div>'
tips = HW_ROLES[0][5]
N.append(rsec('roles', '12,12', [
    head('r', 'Homework Policy', 'A team effort', '<p class="tis-lead">Parents, students and teachers each have a part to play.</p>'),
    col(K('rr-b'), W12, [text(K('rr-c'), '<div class="r2-roles">' + ''.join(role(r) for r in HW_ROLES) + '</div>', 'r2-w'),
                         text(K('rr-t'), f'<div class="r2-tips"><h3>{tips[0]}</h3>{ticks(tips[1], "r2-tiplist")}</div>', 'r2-w')], 'col-md-12')],
    'Roles', tint=True))
# 4 time: five columns that grow with the grade, then three short notes
def nb(g): a, _, b = g.partition(' '); return f'{a} <span>{b}</span>' if b else a
mx = max(m for _, m in HW_TIMES)
bars = '<ol class="r2-bars">' + ''.join(f'<li><span class="r2-min"><strong>{m}</strong> min</span><span class="r2-bar" style="height:{round(m / mx * 220)}px" aria-hidden="true"></span><span class="r2-gr">{nb(g)}</span></li>' for g, m in HW_TIMES) + '</ol>'
N.append(rsec('amount-of-homework', '12,12', [
    head('a', 'Amount of Homework', 'How long each day?', '<p class="tis-lead">The chart below <strong>suggests how much time to spend on homework at each grade level</strong>.</p>'),
    col(K('ra-b'), W12, [text(K('ra-c'), bars, 'r2-w'), text(K('ra-n'), '<div class="r2-notes">'
        '<div><h3>Flexible times</h3><p>These times are flexible, because <strong>students work at different rates</strong>. They are guidelines that <strong>promote consistency and fairness</strong>; <strong>teachers may differ in how they set work</strong>. For example, some teachers choose not to set work at <strong>weekends or during holidays</strong>.</p></div>'
        '<div><h3>Planning ahead</h3><p><strong>Many students prefer to do part of their homework in school, during study halls</strong> or other free times. Some prefer to <strong>finish homework in advance</strong> when they have commitments after school, such as sports competitions or family celebrations. <strong>Long-term projects need some planning</strong> by the student, <strong>knowing that other assignments must be completed too</strong>.</p></div>'
        f'<div><h3>Reading is extra</h3><p>{HW_TIMES_NOTE}</p></div></div>', 'r2-w')], 'col-md-12')], 'Time', cls='tr-slant ts-slant-white'))
# 5 reading: full-width library photo under navy, quote, three points
s5 = sec('reading', '12', [col(K('rd-a'), W12, [
    text(K('rd-k'), '<p>Reading</p>', 'tis-k'), heading(K('rd-h'), 'An important activity alongside homework'),
    text(K('rd-q'), '<blockquote class="r2-quote"><p>Students who read regularly are more successful at school and communicate more effectively</p><footer>From the Homework Policy</footer></blockquote>', 'r2-w'),
    text(K('rd-c'), '<div class="r2-three">'
        f'<div><h3>Reading for homework</h3><p>{HW_READING[0]}</p></div>'
        '<div><h3>Grades KG2 to 6</h3><p>Pupils are given <strong>levelled reading books</strong>, with one session a week set aside for them. <strong>Parents should encourage their children to read these books every week and return them on time.</strong></p></div>'
        '<div><h3>Grades 7–12</h3><p>Students have easy access to the library, where <strong>a wealth of books awaits them</strong>.</p></div></div>'
        '<p class="r2-end"><strong>Most importantly</strong>, reading for pleasure is an extremely important pastime with a great impact on a student’s success. It is important for <strong>teachers and parents to keep encouraging students to read more, and often</strong>.</p>', 'r2-w')], 'col-md-12', 'r2-head')],
    'tis-r-ts mc-s mc-navy r2 r2-read tis-dark', pad=P(120, 120), label='Reading')
N.insert(3, bgimg(s5, APH['library'][0], 'rgba(16,48,79,.95)', 'rgba(23,66,111,.86)', '180'))
for s_ in N: s_['settings']['id'] = NAMES[s_['id']]
cta = L['join-our-community']
c = [L['sample-switcher'], L['banner']] + N + [cta]
json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": "pages_update", "arguments": {"builder": "sppagebuilder", "id": 233, "data": {"content": c, "css": open(W + '../out/aced/page.css').read() + '\n' + open(W + 'res2.css').read()}}}}, open(W + 'req_233.json', 'w'), ensure_ascii=False)
print([x['settings'].get('id') for x in c], 'chars', len(json.dumps(c)))
