"""Examinations, second layout (www page 227): keeps the live switcher, banner, At a Glance and CTA; rebuilds the exam sections. python3 ex2_build.py"""
import sys, json, os
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
sys.argv = ['ac_build.py', 'exams', 'd']
exec(compile(open(W + 'ac_build.py').read().split('# ------------------------------------------------------------------ build')[0], 'ac', 'exec'))
d = json.load(open(W + 'g227.json'))['data']; live = d['content']; live = json.loads(live) if isinstance(live, str) else live
L = {x['settings'].get('id'): x for x in live}
T7, F5 = 'col-md-7', 'col-md-5'
def facts(rows): return '<dl class="x2-facts">' + ''.join(f'<div><dt>{a}</dt><dd>{b}</dd></div>' for a, b in rows) + '</dl>'
def logo(l): src, alt, w, h = LOGO[l]; return f'<div class="x2-logo"><img src="/{src}" alt="{alt}" width="{w}" height="{h}" loading="lazy"></div>'
def chips(x): return '<ul class="ts-chips">' + ''.join(f'<li>{i}</li>' for i in x) + '</ul>'
def intro(k, kick, title, body, w=W7, c=T7, extra=()):
    return col(K(f'x{k}-a'), w, [text(K(f'x{k}-k'), f'<p>{kick}</p>', 'tis-k'), heading(K(f'x{k}-h'), title), text(K(f'x{k}-t'), body, 'x2-t')] + list(extra), c)
def wide(k, items): return col(K(f'x{k}-w'), W12, items, 'col-md-12')
def exsec(key, lay, cols, label, tint=False, cls=''):
    return sec(key, lay, cols, ('tis-r-ts mc-s ' + cls).strip() + (' tr-slant' if tint else ''), bg='#eef4f0' if tint else None, pad=P(110, 110), label=label, center=True)
N = []
# 1 Cambridge Checkpoint: what both tests share, then one card per stage
N.append(exsec('cambridge-checkpoint', '7,5,12', [
    intro('c', 'British Programme', 'Cambridge Checkpoint',
          '<p class="tis-lead">Tests in English, Mathematics and Science that give an international benchmark for learner performance at the end of Primary and Lower Secondary.</p>'
          '<p>Thamer International Schools is authorised to conduct both Checkpoint examinations, and holds one series of each every year, in <strong>April/May</strong>. The tests are marked by Cambridge.</p>'
          '<p>Each student receives a <strong>statement of achievement</strong> and a <strong>diagnostic feedback report</strong> on their strengths and weaknesses, which gives the school detailed information and parents extra confidence in the feedback they receive.</p>'),
    col(K('xc-b'), W5, [apic('xc-i', 'complab', 'x2-photo')], F5),
    wide('c', [text(K('xc-c'), '<div class="x2-cards">'
        f'<div class="x2-card">{logo("primary")}<h3>Primary Checkpoint</h3><p>Only available to schools that offer Cambridge Primary, and usually taken at the end of the final year of the programme.</p>' +
        facts([('Preparation', 'Starts in Grade 4'), ('Examinations', 'End of Grade 6')]) + '</div>'
        f'<div class="x2-card">{logo("secondary")}<h3>Secondary Checkpoint</h3><p>Covers all major areas of learning in the Cambridge Secondary 1 curriculum frameworks, before students move on to the next stage of education.</p>' +
        facts([('Preparation', 'Starts in Grade 7'), ('Examinations', 'End of Grade 8')]) + '</div></div>', 'x2-w')])], 'Cambridge Checkpoint'))
# 2 IGCSE and A Level: shared sessions, two course cards, three routes
N.append(exsec('igcse-and-a-levels', '7,5,12', [
    intro('i', 'British Programme', 'IGCSEs and A Levels',
          '<p class="tis-lead">International qualifications, widely accepted as prestigious entrance qualifications for university.</p>'
          '<p>The examinations are conducted by the Cambridge Local Examination Syndicate in the United Kingdom, and Thamer International Schools is authorised to hold them.</p>'),
    col(K('xi-b'), W5, [text(K('xi-s'), '<dl class="x2-strip"><div><i class="fas fa-calendar-check" aria-hidden="true"></i><div><dt>Examination sessions</dt><dd>May/June and October/November</dd></div></div>'
        '<div><i class="fas fa-envelope-open-text" aria-hidden="true"></i><div><dt>Results</dt><dd>August and January</dd></div></div></dl>', 'x2-w')], F5),
    wide('i', [text(K('xi-c'), '<div class="x2-cards">'
        f'<div class="x2-card x2-card-l">{logo("igcse")}<h3>Cambridge IGCSE</h3>' +
        facts([('Grade 9', 'Students take all the subjects below'), ('Grade 10', 'Students choose six to nine of them, with assessment at the end of the course')]) +
        '<h4>Subjects</h4>' + chips(['English as a Second Language', 'Mathematics', 'Chemistry', 'Biology', 'Physics', 'Information Technology', 'Business Studies', 'Accounting', 'Arabic', 'Islamic Studies']) +
        '<p>The school offers only the extended curricula, making IGCSE suitable for a wide range of abilities. English is taught as a Second Language, which gives students more opportunities to show their learning when their first language is not English.</p>'
        '<p>Eight internationally recognised grades, <strong>A* to G</strong>, come with clear guidelines explaining the standard of achievement for each one.</p></div>'
        f'<div class="x2-card x2-card-l">{logo("alevel")}<h3>Cambridge International AS and A Level</h3>' +
        facts([('Grade 11', 'AS Level: up to six subjects, typically a one-year course'), ('Grade 12', 'A2: the chosen subjects continue, to complete the A Level, typically a two-year course')]) +
        '<h4>Subjects</h4>' + chips(['Mathematics', 'Biology', 'Chemistry', 'Physics', 'Information Technology', 'Business Studies']) +
        '<p>The minimum number of A Level subjects for a student in any country is two.</p>'
        '<p>Students should aim for at least a <strong>C grade in their IGCSEs</strong>. Grades below C do not give them the opportunity to enrol for AS, so they are advised to retake the subjects they need in the October/November session.</p></div></div>', 'x2-w'),
        text(K('xi-r'), '<div class="x2-routes"><h3 class="x2-sub">Three routes to AS and A Level</h3><ol>'
        '<li><strong>AS Level only</strong>The syllabus content is half a Cambridge International A Level.</li>'
        '<li><strong>Staged</strong>Take the AS Level in one examination series and complete the final A Level in a later series.</li>'
        '<li><strong>All in one session</strong>Take all the A Level papers in the same session, usually at the end of Grade 12.</li></ol></div>', 'x2-w')])], 'IGCSEs and A Levels', tint=True))
# 3 SAT: navy band with the school code
lead, rows = SAT_DATES
acc = accordion(K('xs-acc'), [('Test dates for 2019–2020', sat_dates_html())], 'tr-acc ts-acc ts-g-more'); acc['settings']['openitem'] = 'hide'
N.append(sec('sat', '7,5', [
    intro('s', 'American Programme', 'SAT',
          '<p class="tis-lead">The American Diploma Program prepares students in Grades 9 to 12 for the SAT 1 and SAT 2. Thamer International Schools has been an officially certified SAT test centre since May 2017.</p>'
          '<p>Students register on the College Board website only, using our school code. The code allows the school to receive students’ SAT scores and SAT publications. If the correct code is not used, copies of the student’s score report will not be sent to them.</p>',
          extra=[more('xs-m', [('Register on College Board', AL['collegeboard'], 'primary')]), anim(acc)]),
    col(K('xs-b'), W5, [text(K('xs-c'), f'<div class="x2-codecard"><p>College Board school code</p><p class="x2-code-n">{SAT_CODE["code"]}</p><address>Thamer International Schools<br>PO Box 52799<br>Jeddah, Saudi Arabia 21573</address>'
        '<p>As entered in the National Secondary School List.</p></div>', 'x2-w')], F5)], 'tis-r-ts mc-s mc-navy tis-dark', bg='#17426f', pad=P(110, 110), label='SAT', center=True))
# 4 MAP
N.append(exsec('map', '5,7,12', [
    col(K('xm-b'), W5, [apic('xm-i', 'vr', 'x2-photo x2-photo-r')], F5, 'x2-first'),
    intro('m', 'Assessment', 'MAP Growth',
          '<p class="tis-lead">A computer-adaptive assessment, given three times during the school year, that measures each student’s growth and learning needs.</p>'
          '<p>Measures of Academic Progress (MAP) comes from the Northwest Evaluation Association (NWEA), a global non-profit educational services organisation, and is based on research that supports assessment validity and data interpretation.</p>'
          '<p>Results are precise and immediate. Teachers use them to differentiate instruction, build individual learning plans, help with student placement and measure gains across a range of subjects, without being limited to a particular grade level.</p>'
          '<div class="x2-adapt"><div><i class="fas fa-arrow-trend-up" aria-hidden="true"></i><span><strong>Correct answer</strong>A more challenging question follows.</span></div>'
          '<div><i class="fas fa-arrow-trend-down" aria-hidden="true"></i><span><strong>Incorrect answer</strong>An easier question follows.</span></div></div>'),
    wide('m', [text(K('xm-l'), map_links_html(), 'x2-links')])], 'MAP Growth'))
# 5 DELF
N.append(exsec('delf', '7,5,12', [
    intro('d', 'French', 'DELF', fmt(
          '<p class="tis-lead">Official diplomas, issued by the French Ministry of Education, that certify the French skills of foreign students and of French people from a non-French-speaking country.</p>'
          '<p>Thamer International Schools prepares its students for the <a href="{delfinfo}" target="_blank" rel="noopener"><strong>DELF</strong> (Diploma in French Language Studies) and the <strong>DALF</strong> (Diploma in Advanced French Language Studies)<span class="tis-sr"> (opens in a new tab)</span></a>, with preparation workshops at school.</p>'
          '<p>It was the first school in Jeddah chosen by the French Embassy to host the DELF exams, and has welcomed students from various schools to sit them.</p>')),
    col(K('xd-b'), W5, [apic('xd-i', 'reading', 'x2-photo')], F5),
    wide('d', [text(K('xd-f'), '<dl class="x2-four"><div><dt>Six independent diplomas</dt><dd>Candidates can register directly for the examination of their choice.</dd></div>'
        '<div><dt>Four skills at each level</dt><dd>Oral comprehension, spoken French, written comprehension and written French.</dd></div>'
        '<div><dt>50/100 to pass</dt><dd>The minimum mark to be awarded the diploma. The eliminatory mark is below 5/25.</dd></div>'
        '<div><dt>Starting at DELF A1</dt><dd>The “discovery” stage: learners can speak about themselves and their immediate environment.</dd></div></dl>', 'x2-w')])], 'DELF', tint=True))
for s_ in N: s_['settings']['id'] = NAMES[s_['id']]
bn = json.loads(json.dumps(L['banner'], ensure_ascii=False).replace('#cambridge-checkpoint', '#at-a-glance'))
c = [L['sample-switcher'], bn, L['at-a-glance']] + N + [L['join-our-community']]
base_css = open(W + '../out/aced/page.css').read()
json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": "pages_update", "arguments": {"builder": "sppagebuilder", "id": 227, "data": {"content": c, "css": base_css + '\n' + open(W + 'ex2.css').read()}}}}, open(W + 'req_227.json', 'w'), ensure_ascii=False)
print([x['settings'].get('id') for x in c], 'chars', len(json.dumps(c)))
