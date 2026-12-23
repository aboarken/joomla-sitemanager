"""Academic Resources links page (www page 229): every resource has its own link. python3 lk229_build.py"""
import sys, json
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
sys.argv = ['ac_build.py', 'resources', 'd']
exec(compile(open(W + 'ac_build.py').read().split('# ------------------------------------------------------------------ build')[0], 'ac', 'exec'))
live = json.load(open(W + 'bk_p229_before_links.json'))['data']['content']; live = json.loads(live) if isinstance(live, str) else live
L = {x['settings'].get('id'): x for x in live}
CAL = AL['calendars']
def head(k, kick, title, body):
    return col(K(f'l{k}-a'), W12, [text(K(f'l{k}-k'), f'<p>{kick}</p>', 'tis-k'), heading(K(f'l{k}-h'), title), text(K(f'l{k}-t'), f'<p class="tis-lead">{body}</p>', 'r3-t')], 'col-md-12', 'r3-head')
def photo_card(i, photo, title, body, btns):
    return col(K(f'lc{i}'), W6, [apic(f'lc{i}-i', photo, 'r3-photo'), heading(K(f'lc{i}-h'), title, 'h3', 'tis-h r3-ct'), text(K(f'lc{i}-t'), f'<p>{body}</p>', 'r3-ctext'), buttons(K(f'lc{i}-b'), btns)], 'col-md-6', 'r3-card')
def row_link(i, title, ic, body, u, nt):
    return col(K(f'lr{i}'), W6, [feature(K(f'lr{i}-f'), title, u, icon=ic, body=f'<p>{body}</p>', cls='ts-card r3-row', pos='before', new_tab=nt, delay=90 * (i % 2))], 'col-md-6', 'r3-rowc')
a = sec('academic-calendars', '6,6', [
    col(K('lc-a'), W6, [apic('lc-i', 'kgline', 'r3-photo r3-round')], 'col-md-6', 'r3-pic'),
    col(K('lc-b'), W6, [text(K('lc-k'), '<p>Academic Calendars</p>', 'tis-k'), heading(K('lc-h'), 'Plan the school year'),
                        text(K('lc-t'), '<p class="tis-lead">Term dates and holidays for every school year, ready to download (PDF).</p>', 'r3-t'),
                        buttons(K('lc-bt'), [('View All Calendars', CAL, 'primary', False), ('2026–2027', cal_url('English', '2026–2027'), 'outline', False), ('2025–2026', cal_url('English', '2025–2026'), 'outline', False)])], 'col-md-6', 'r3-ctxt')],
    'tis-r-ts mc-s r3 r3-cal', pad=P(110, 110), label='Academic calendars', center=True)
h = sec('homework-policy', '12', [col(K('lh-a'), W12, [
    text(K('lh-k'), '<p>Homework Policy</p>', 'tis-k'), heading(K('lh-h'), 'How long is homework each day?'),
    text(K('lh-t'), '<p class="tis-lead">A guide for each grade level. The policy also explains how parents, students and teachers each help.</p>', 'r3-t'),
    text(K('lh-n'), '<dl class="r3-times">' + ''.join(f'<div><dt>{g}</dt><dd><strong>{m}</strong> min</dd></div>' for g, m in HW_TIMES) + '</dl>', 'r3-tw'),
    buttons(K('lh-b'), [('Read the Homework Policy', AL['homework'], 'primary', False)])], 'col-md-12', 'r3-hw')],
    'tis-r-ts mc-s r3 r3-home tr-slant ts-slant-white', pad=P(110, 110), label='Homework policy')
b = sec('school-account', '12,6,6,6,6', [
    head('s', 'Sign-in Required', 'With your school account', 'Our handbooks are shared with the T.I.S. community only. Agendas, stories and software are on the T.I.S. Portal, which opens in a new tab.'),
    row_link(0, 'Handbooks', 'fas fa-book', 'School handbooks for the T.I.S. community.', AL['handbooks'], False),
    row_link(1, 'Agendas &amp; Notifications', 'fas fa-list-check', 'Weekly agendas and notifications.', AL['agendas'], True),
    row_link(2, 'Stories', 'fas fa-book-open-reader', 'Stories to read and enjoy.', AL['stories'], True),
    row_link(3, 'Software', 'fas fa-laptop-code', 'Software and apps used for learning.', AL['software'], True)],
    'tis-r-ts mc-s ts-pillars r3 r3-acc tr-slant', bg='#eef4f0', pad=P(110, 110), label='Links: school account')
for s_ in (a, b, h): s_['settings']['id'] = NAMES[s_['id']]
bn = L['banner']
def setb(x):
    if isinstance(x, dict):
        if x.get('name') == 'button_group':
            x['settings']['sp_button_group_item'] = buttons('tmp', [('Academic Calendars', '#academic-calendars', 'primary', False), ('School Account', '#school-account', 'outline', False), ('Homework Policy', '#homework-policy', 'outline', False)])['settings']['sp_button_group_item']
        for v in list(x.values()): setb(v)
    elif isinstance(x, list): [setb(v) for v in x]
setb(bn)
c = [L['sample-switcher'], bn, a, b, h, L['join-our-community']]
json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": "pages_update", "arguments": {"builder": "sppagebuilder", "id": 229, "data": {"content": c, "css": open(W + '../out/aced/page.css').read() + '\n' + open(W + 'lk229.css').read()}}}}, open(W + 'req_229.json', 'w'), ensure_ascii=False)
print([x['settings'].get('id') for x in c], 'chars', len(json.dumps(c)))
