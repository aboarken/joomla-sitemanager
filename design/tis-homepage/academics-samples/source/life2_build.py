"""Student Life (www page 232): full-width sections instead of alternating photo/text rows. python3 life2_build.py"""
import sys, json
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
sys.argv = ['ac_build.py', 'life', 'd']
exec(compile(open(W + 'ac_build.py').read().split('# ------------------------------------------------------------------ build')[0], 'ac', 'exec'))
d = json.load(open(W + 'bk_p232_before_nozigzag.json'))['data']; c = d['content']; c = json.loads(c) if isinstance(c, str) else c
W4 = R('33.333333%', '33.333333%', '33.333333%', '100%', '100%')
def head(k, kick, title, body, extra=()):
    return col(K(f'n{k}-a'), W12, [text(K(f'n{k}-k'), f'<p>{kick}</p>', 'tis-k'), heading(K(f'n{k}-h'), title), text(K(f'n{k}-t'), body, 'r5-t')] + list(extra), 'col-md-12', 'r5-head')
print(len(TRIPS), TRIPS[1:], TRIPS_NOTE, CLUBS, EXTRA_P[1:], sep='\n')
GOALS = ['New skills', 'Social development', 'Diversity']
co = sec('co-curricular', '12,4,4,4,12', [
    head('c', 'A. Co-curricular Activities', 'Something for every student', f'<p class="tis-lead">{CO_INTRO}</p>')] +
    [col(K(f'nc{i}'), W4, [apic(f'nc-i{i}', p, 'r5-ph'), text(K(f'nc-g{i}'), f'<h3>{GOALS[i]}</h3><p>{CO_GOALS[i]}</p>', 'r5-goal')], 'col-md-4', 'r5-gc') for i, p in enumerate(('act3', 'act1', 'act2'))] +
    [col(K('nc-z'), W12, [buttons(K('nc-b'), [('See All Activities', '#activities', 'primary', False)])], 'col-md-12', 'r5-head r5-end')],
    'tis-r-ts mc-s r5 r5-co', pad=P(110, 110), label='Co-curricular')
club = lambda c_: f'<div class="r5-club"><i class="{c_[0]}" aria-hidden="true"></i><div><h3>{c_[1]}</h3><p class="r5-who">{c_[2]}</p><p>{c_[3]}</p></div></div>'
ex = sec('extra-curricular', '12,12', [
    head('x', 'B. Extra-curricular Activities', 'Clubs and after-school activities', f'<p class="tis-lead">{EXTRA_P[0]}</p>'),
    col(K('nx-b'), W12, [apic('nx-i', 'gym', 'r5-wide'), text(K('nx-c'), '<div class="r5-clubs">' + ''.join(club(x) for x in CLUBS) + '</div>', 'r5-cw'),
        text(K('nx-n'), f'<div class="r5-info"><div><h3>Choosing an activity</h3>{paras(EXTRA_P[1:])}</div><div><h3>Start dates</h3><p>{CLUBS_NOTE}</p></div></div>', 'r5-iw')], 'col-md-12')],
    'tis-r-ts mc-s tr-slant r5 r5-ex', bg='#eef4f0', pad=P(110, 110), label='Clubs')
a, b = TRIPS_NOTE.split('<strong>If a parent', 1)
tr = sec('school-trips', '12,12', [
    head('t', 'School Trips', 'Three trips every term', f'<p class="tis-lead">{TRIPS[0]}</p>'),
    col(K('nt-b'), W12, [text(K('nt-c'), '<ul class="r5-nums"><li><strong>2</strong><span>recreational trips each term</span></li><li><strong>1</strong><span>educational trip each term</span></li></ul>'
        f'<div class="r5-notes"><div><h3>If the slip is not returned</h3><p>{a.strip()}</p></div><div><h3>If your child is not going</h3><p><strong>If a parent{b}</p></div></div>', 'r5-tw')], 'col-md-12')],
    'tis-r-ts mc-s mc-navy tis-dark r5 r5-tr', pad=P(130, 130), label='School trips')
tr = bgimg(tr, APH['astro'][0], 'rgba(16,48,79,.93)', 'rgba(23,66,111,.82)', '180')
new = {'co-curricular': co, 'extra-curricular': ex, 'school-trips': tr}
out = []
for x in c:
    k = x['settings'].get('id')
    if k == 'student-voice': continue
    if k in new: new[k]['settings']['id'] = k; x = new[k]
    out.append(x)
json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": "pages_update", "arguments": {"builder": "sppagebuilder", "id": 232, "data": {"content": out, "css": d['css'].rstrip() + '\n' + open(W + 'life2.css').read()}}}}, open(W + 'req_232.json', 'w'), ensure_ascii=False)
print([x['settings'].get('id') for x in out])
