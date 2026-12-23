"""Student Life (www page 232): elections section as a vertical timeline. python3 el232_build.py"""
import sys, json
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
sys.argv = ['ac_build.py', 'life', 'd']
exec(compile(open(W + 'ac_build.py').read().split('# ------------------------------------------------------------------ build')[0], 'ac', 'exec'))
d = json.load(open(W + 'bk_p232_before_elections.json'))['data']; c = d['content']; c = json.loads(c) if isinstance(c, str) else c
def stage(i, n, title, points, label, result):
    return anim(text(K(f'el{i}'), f'<div class="r4-st"><span class="r4-n" aria-hidden="true">{n}</span><div class="r4-b"><p class="r4-k">Stage {n}</p><h3>{title}</h3>'
        + ticks(points, 'r4-pts') + f'<div class="r4-res"><span>{label}</span>{result}</div></div></div>', 'r4-stw', a=False), 90 * i)
left = col(K('el-a'), W5, [
    text(K('el-k'), '<p>Elections</p>', 'tis-k'), heading(K('el-h'), 'Three stages, chosen fairly')], 'col-md-5', 'r4-left')
after = col(K('el-d'), W5, [
    text(K('el-c'), '<div class="r4-after"><h3>After the elections</h3><p>A <strong>Student Council logo</strong> and name tags are designed for every member, showing the student’s name and photo.</p>'
         '<p>Members meet several times to gather ideas for events and suggest putting them into action. The Student Council plans as many events as possible during the school year, so that this successful and rewarding tradition <strong>continues for many years to come</strong>.</p></div>', 'r4-afterw')], 'col-md-5', 'r4-aft')
right = col(K('el-b'), W7, [
    stage(0, 'I', 'Nominations and class vote', [
        'Students who believe they are eligible to join the Student Council <strong>nominate themselves</strong>, and a list of nominees is made straight away.',
        'Every student in each class votes on a ballot for <strong>two nominees among their classmates</strong>. Nominees may also vote for any two nominees, other than themselves.',
        'The ballots are counted by the <strong>Heads of Schools</strong>.'], 'Result', '<p>Two students from each class are announced as winners and move on to Stage II.</p>'),
    stage(1, 'II', 'Campaigns and Election Day', [
        'Between the first and second stages, <strong>nominees run campaigns</strong> to persuade their peers to vote for them. They design signs and hand out small gifts and treats to win votes.',
        'They prepare a speech for <strong>Election Day</strong>: their name and class, why they should be a Student Council member, what they would do as members, and how they would make school days more interesting for everyone.',
        'Every student, <strong>except the nominees themselves</strong>, votes for their chosen nominees. The votes are counted officially by a team of members.'], 'Result', '<p>The winners are announced the following week and become the official members of the Student Council.</p>'),
    stage(2, 'III', 'Officers chosen', [
        'The <strong>core committee</strong> of experienced teachers decides unanimously which member takes each role, based on their understanding of each member’s personality.'],
        'Roles', '<ul class="ts-chips"><li>President</li><li>Vice President</li><li>Secretary</li><li>Treasurer</li></ul>')], 'col-md-7', 'r4-right')
new = sec('elections', '5,7,5', [left, right, after], 'tis-r-ts mc-s tr-slant ts-slant-white r4', pad=P(110, 110), label='Elections timeline')
new['settings']['id'] = 'elections'
i = next(n for n, x in enumerate(c) if x['settings'].get('id') == 'elections'); c[i] = new
json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": "pages_update", "arguments": {"builder": "sppagebuilder", "id": 232, "data": {"content": c, "css": d['css'].rstrip() + '\n' + open(W + 'el232.css').read()}}}}, open(W + 'req_232.json', 'w'), ensure_ascii=False)
print([x['settings'].get('id') for x in c])
