"""Student Life (www page 232), compact layout: each topic once, shorter text. python3 life3_build.py"""
import sys, json, re
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
sys.argv = ['ac_build.py', 'life', 'd']
exec(compile(open(W + 'ac_build.py').read().split('# ------------------------------------------------------------------ build')[0], 'ac', 'exec'))
d = json.load(open(W + 'bk_p232_before_compact.json'))['data']; c = d['content']; c = json.loads(c) if isinstance(c, str) else c
L = {x['settings'].get('id'): x for x in c}
W4 = R('33.333333%', '33.333333%', '33.333333%', '100%', '100%')
def head(k, kick, title, body): return [text(K(f'q{k}-k'), f'<p>{kick}</p>', 'tis-k'), heading(K(f'q{k}-h'), title), text(K(f'q{k}-t'), body, 'r6-t')]
# banner: its buttons are the only page navigation
bn = L['banner']
def setb(x):
    if isinstance(x, dict):
        if x.get('name') == 'button_group':
            x['settings']['sp_button_group_item'] = buttons('tmp', [('Activities', '#activities', 'primary', False), ('Clubs and Trips', '#clubs-and-trips', 'outline', False), ('Student Council', '#student-council', 'outline', False)])['settings']['sp_button_group_item']
        for v in list(x.values()): setb(v)
    elif isinstance(x, list): [setb(v) for v in x]
setb(bn)
# 1 activities
SHORT = {'Sports Days': 'Football, running, volleyball and badminton.', 'International Day': 'Celebrating people and cultures from all around the world.',
  'Earth Day': 'Tree planting, with posters and presentations on conserving resources.', 'Spelling Bee': 'Finding the best speller in each class.',
  'Maths Competition': 'Finding the best “mathematician” in each class.', 'Science Fair': 'Projects linked to the year’s units of inquiry.',
  'Arabic Competition': 'Handwriting, grammar or poetry contests.', 'Hat Parade': 'Students design hats and parade them in front of the whole school.',
  'Open Day': 'Own clothes within the dress code: long trousers or long skirts.', 'Art Festival': 'Art projects from the year, shown at the end of each academic year.'}
acts = '<ul class="ac-acts">' + ''.join(f'<li><span class="ac-act-i"><i class="{ic}" aria-hidden="true"></i></span><h3>{t}</h3><p>{SHORT[t]}</p></li>' for ic, t, _ in ACTS) + '</ul>'
a = sec('activities', '12', [col(K('qa'), W12, head('a', 'Co-curricular Activities', 'Something for every student',
    '<p class="tis-lead">Our activities build new skills, <strong>cooperation, self-confidence and respect for others</strong>, and an appreciation of diversity. These are some of them.</p>') +
    [text(K('qa-l'), acts, 'r6-acts')], 'col-md-12')], 'tis-r-ts mc-s r6 r6-act', bg='#eef4f0', pad=P(110, 110), label='Activities')
# 2 clubs and trips: three equal cards
def card(i, p, t, who, pts):
    return col(K(f'qc{i}'), W4, [apic(f'qc-i{i}', p, 'r6-ph'), text(K(f'qc-c{i}'), f'<h3>{t}</h3><p class="r6-who">{who}</p>' + ticks(pts, 'r6-pts'), 'r6-ct')], 'col-md-4', 'r6-card')
b = sec('clubs-and-trips', '12,4,4,4,12', [
    col(K('qb'), W12, head('b', 'Clubs and Trips', 'Beyond the timetable', '<p class="tis-lead">Aerobics, basketball, volleyball, football, martial arts, science clubs, and arts and crafts: activities <strong>vary from year to year</strong>.</p>'), 'col-md-12', 'r6-hd'),
    card(0, 'act3', 'Thursday Activity Club', 'Upper Primary School', ['Thursday mornings', 'Students can join <strong>up to two activities</strong>']),
    card(1, 'gym', 'After School Activities', 'Upper School', ['Between <strong>3:00 p.m. and 4:00 p.m.</strong>', '<strong>One activity</strong> each term']),
    card(2, 'astro', 'School Trips', 'Every term', ['<strong>Two recreational trips and one educational trip</strong>', 'A <strong>signed permission slip</strong> is needed; verbal permission is not accepted']),
    col(K('qn'), W12, [text(K('qn-t'), '<div class="r6-notes"><p><strong>Clubs:</strong> places are first come, first served. Parents are told by email when activities start.</p>'
        '<p><strong>Trips:</strong> without a signed slip, a student stays at school with another teacher. If you do not wish your child to go, please keep them at home that day.</p></div>', 'r6-nw')], 'col-md-12')],
    'tis-r-ts mc-s tr-slant ts-slant-white r6 r6-ct-s', pad=P(110, 110), label='Clubs and trips')
# 3 council and its elections in one section
def st(n, t, p): return f'<li><span class="r6-n" aria-hidden="true">{n}</span><h3><span class="tis-sr">Stage {n}: </span>{t}</h3><p>{p}</p></li>'
s = sec('student-council', '7,5,12', [
    col(K('qs-a'), W7, head('s', 'Student Council', 'Every student has a voice',
        '<p class="tis-lead">Representatives in both the Middle and the Senior School <strong>voice students’ concerns and ideas</strong>, which are addressed at monthly meetings. Members also plan events through the year.</p>') +
        [buttons(K('qs-b'), [('Watch the Student Council Promo', AL['council_video'], 'primary', True)])], 'col-md-7', 'r6-sl'),
    col(K('qs-c'), W5, [apic('qs-i', 'council', 'r6-ph')], 'col-md-5', 'r6-sr'),
    col(K('qs-d'), W12, [text(K('qs-e'), '<div class="r6-el"><p class="r6-elh">Elections in three stages</p><ol>' +
        st('I', 'Class vote', 'Students nominate themselves and vote for two classmates. <strong>Two students from each class</strong> go through.') +
        st('II', 'Election Day', 'Nominees campaign and prepare a speech. The winners become the <strong>official members</strong>.') +
        st('III', 'Officers chosen', 'A committee of teachers chooses the <strong>President, Vice President, Secretary and Treasurer</strong>.') + '</ol></div>', 'r6-elw')], 'col-md-12')],
    'tis-r-ts mc-s tr-slant r6 r6-sc', bg='#eef4f0', pad=P(110, 110), label='Student Council')
for x in (a, b, s): x['settings']['id'] = NAMES[x['id']]
out = [L['sample-switcher'], bn, a, b, s, L['join-our-community']]
words = lambda q: len(re.sub(r'<[^>]+>', ' ', ' '.join(re.findall(r'"(?:text|title)": "((?:[^"\\]|\\.)*)"', json.dumps(q, ensure_ascii=False)))).split())
print('words', words(c[2:-1]), '->', words([a, b, s]), [x['settings'].get('id') for x in out])
json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": "pages_update", "arguments": {"builder": "sppagebuilder", "id": 232, "data": {"content": out, "css": d['css'].rstrip() + '\n' + open(W + 'life3.css').read()}}}}, open(W + 'req_232.json', 'w'), ensure_ascii=False)
