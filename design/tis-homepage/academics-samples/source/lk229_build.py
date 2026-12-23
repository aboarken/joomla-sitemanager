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
a = sec('open-resources', '12,6,6', [
    head('o', 'Open to Everyone', 'Homework and calendars', 'Read our homework policy and download the calendar for any school year.'),
    photo_card(0, 'complab', 'Homework Policy', 'How homework works at T.I.S., and how parents, students and teachers each help.', [('Read the Homework Policy', AL['homework'], 'primary', False)]),
    photo_card(1, 'kgline', 'Academic Calendars', 'Term dates and holidays for every school year, ready to download (PDF).',
               [('View All Calendars', CAL, 'primary', False), ('2026–2027', cal_url('English', '2026–2027'), 'outline', False), ('2025–2026', cal_url('English', '2025–2026'), 'outline', False)])],
    'tis-r-ts mc-s r3 r3-open', pad=P(110, 110), label='Links: open to everyone')
b = sec('school-account', '12,6,6,6,6', [
    head('s', 'Sign-in Required', 'With your school account', 'Our handbooks are shared with the T.I.S. community only. Agendas, stories and software are on the T.I.S. Portal, which opens in a new tab.'),
    row_link(0, 'Handbooks', 'fas fa-book', 'School handbooks for the T.I.S. community.', AL['handbooks'], False),
    row_link(1, 'Agendas &amp; Notifications', 'fas fa-list-check', 'Weekly agendas and notifications.', AL['agendas'], True),
    row_link(2, 'Stories', 'fas fa-book-open-reader', 'Stories to read and enjoy.', AL['stories'], True),
    row_link(3, 'Software', 'fas fa-laptop-code', 'Software and apps used for learning.', AL['software'], True)],
    'tis-r-ts mc-s ts-pillars r3 r3-acc tr-slant', bg='#eef4f0', pad=P(110, 110), label='Links: school account')
for s_ in (a, b): s_['settings']['id'] = NAMES[s_['id']]
bn = json.loads(json.dumps(L['banner'], ensure_ascii=False).replace('#homework-policy', '#open-resources').replace('"Homework Policy"', '"Open Resources"').replace('#academic-calendars', '#school-account').replace('"Academic Calendars"', '"School Account Links"'))
c = [L['sample-switcher'], bn, a, b, L['join-our-community']]
json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": "pages_update", "arguments": {"builder": "sppagebuilder", "id": 229, "data": {"content": c, "css": open(W + '../out/aced/page.css').read() + '\n' + open(W + 'lk229.css').read()}}}}, open(W + 'req_229.json', 'w'), ensure_ascii=False)
print([x['settings'].get('id') for x in c], 'chars', len(json.dumps(c)))
