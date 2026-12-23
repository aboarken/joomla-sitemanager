"""Curriculum (www page 226), minimalist layout: stages, pathways, character. Each fact once. python3 cur3_build.py"""
import sys, json, re
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
sys.argv = ['ac_build.py', 'curriculum', 'd']
exec(compile(open(W + 'ac_build.py').read().split('# ------------------------------------------------------------------ build')[0], 'ac', 'exec'))
d = json.load(open(W + 'bk_p226_before_minimal.json'))['data']; c = d['content']; c = json.loads(c) if isinstance(c, str) else c
L = {x['settings'].get('id'): x for x in c}
W4 = R('33.333333%', '33.333333%', '33.333333%', '100%', '100%')
def head(k, kick, title, body): return col(K(f'v{k}'), W12, [text(K(f'v{k}-k'), f'<p>{kick}</p>', 'tis-k'), heading(K(f'v{k}-h'), title), text(K(f'v{k}-t'), body, 'r7-t')], 'col-md-12', 'r7-hd')
def dl(rows, cls='r7-dl'): return f'<dl class="{cls}">' + ''.join(f'<div><dt>{a}</dt><dd>{b}</dd></div>' for a, b in rows) + '</dl>'
bn = L['banner']
def setb(x):
    if isinstance(x, dict):
        if x.get('name') == 'button_group':
            x['settings']['sp_button_group_item'] = buttons('tmp', [('Explore the Stages', '#stages', 'primary', False), ('Senior Pathways', '#pathways', 'outline', False), ('Character', '#character', 'outline', False)])['settings']['sp_button_group_item']
        for v in list(x.values()): setb(v)
    elif isinstance(x, list): [setb(v) for v in x]
setb(bn)
# 1 stages: three rows built the same way (photo, summary, facts)
def stage(i, p, grades, title, body, facts, extra=(), after=()):
    return [col(K(f'vs{i}-a'), W4, [apic(f'vs-i{i}', p, 'r7-ph')], 'col-md-4', 'r7-c r7-c1'),
            col(K(f'vs{i}-b'), W4, [text(K(f'vs-b{i}'), f'<p class="r7-gr">{grades}</p><h3>{title}</h3><p>{body}</p>', 'r7-sm')] + list(extra), 'col-md-4', 'r7-c'),
            col(K(f'vs{i}-c'), W4, [text(K(f'vs-c{i}'), dl(facts), 'r7-f')] + list(after), 'col-md-4', 'r7-c')]
st = sec('stages', '12,4,4,4,4,4,4,4,4,4', [head('s', 'The Stages', 'Three stages, one journey', '<p class="tis-lead">American and British standards work together, so students move smoothly from one stage to the next.</p>')] +
    stage(0, 'kg', 'Grades KG1–5', 'Primary', 'Interactive, meaningful activities nurture curiosity and build <strong>strong foundations in language, numeracy and scientific inquiry</strong>.', [
        ('Subjects', 'English, Mathematics, Science, ICT, Arabic, Islamic Studies, Social Studies, STEM, Art and Physical Education'),
        ('Standards', 'American Common Core and General Science Standards; Cambridge Primary Standards'),
        ('Assessments', 'American MAP® and Cambridge Primary Checkpoint')]) +
    stage(1, 'robotics', 'Grades 6–8', 'Lower Secondary', 'Students develop <strong>academic skills, critical thinking and confidence</strong> across all subjects, ready for a successful move to Senior School.', [
        ('Standards', 'American Common Core and Next Generation Science Standards; Cambridge Lower Secondary framework'),
        ('Assessments', 'American MAP® and Cambridge Lower Secondary exams'),
        ('End of Grade 8', 'A full orientation for parents and students on both Senior School pathways and university requirements worldwide')]) +
    stage(2, 'science', 'Grades 9–12', 'Upper Secondary', 'Students follow <strong>one of two academic pathways</strong>, each designed around their goals and a successful future.', [
        ('Pathways', 'British Programme or American Programme')], [], [buttons(K('vs-l'), [('Compare the Pathways', '#pathways', 'outline', False)])]),
    'tis-r-ts mc-s r7 r7-st', pad=P(110, 110), label='Stages')
# 2 pathways: the same four rows for both programmes
def prog(ic, t, lead, rows): return f'<article class="r7-pw"><header><i class="fas {ic}" aria-hidden="true"></i><h3>{t}</h3><p>{lead}</p></header>' + dl(rows) + '</article>'
pw = sec('pathways', '12,12', [head('p', 'Senior School Pathways', 'Two routes to university', '<p class="tis-lead">At the end of Grade 8, families choose the pathway that suits their child best, with guidance from our academic team.</p>'),
    col(K('vp-b'), W12, [text(K('vp-c'), '<div class="r7-pws">' +
        prog('fa-crown', 'British Programme', 'The Cambridge Upper Secondary Curriculum, taught through learner-centred and enquiry-based approaches.', [
            ('Examinations', '<strong>Cambridge IGCSE</strong> (Grades 9–10), then <strong>GCE A Levels</strong>, recognised by top universities worldwide'),
            ('Subjects', 'English as a First and Second Language, Arabic as a First Language, Mathematics, Chemistry, Biology, Physics, Business Studies, Accounting and ICT'),
            ('Focus', 'Rigorous academic preparation with a global perspective')]) +
        prog('fa-flag-usa', 'American Programme', 'A four-year, 32-credit curriculum for Grades 9–12 that emphasises diversity, creativity and critical thinking.', [
            ('Examinations', '<strong>SAT</strong> and <strong>SAT II</strong>'),
            ('Subjects', 'Mathematics, Biology, Chemistry, Physics, World History, Psychology, English and more'),
            ('Focus', 'Communication, teamwork, technological skill, character, confidence, resilience, respect for diverse cultures and lifelong learning')]) + '</div>', 'r7-pwt')], 'col-md-12')],
    'tis-r-ts mc-s tr-slant r7 r7-p', bg='#eef4f0', pad=P(110, 110), label='Pathways')
ch = json.loads(json.dumps(L['character']).replace('<p>Soft skills</p>', '<p>Soft Skills</p>')); assert 'Soft Skills' in json.dumps(ch)
for x in (st, pw): x['settings']['id'] = NAMES[x['id']]
out = [L['sample-switcher'], bn, st, pw, ch, L['join-our-community']]
txt = lambda q: len(re.sub(r'<[^>]+>', ' ', ' '.join(re.findall(r'"(?:text|title)": "((?:[^"\\]|\\.)*)"', json.dumps(q, ensure_ascii=False)))).split())
print('words', txt(c[2:-1]), '->', txt(out[2:-1]), [x['settings'].get('id') for x in out])
json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": "pages_update", "arguments": {"builder": "sppagebuilder", "id": 226, "data": {"content": out, "css": d['css'].rstrip() + '\n' + open(W + 'cur3.css').read()}}}}, open(W + 'req_226.json', 'w'), ensure_ascii=False)
