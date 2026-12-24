"""Curriculum (www page 226): links bar and fuller sections on the minimalist layout. Text from the original page only. python3 cur4_build.py"""
import json
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
P = lambda c: json.loads(c) if isinstance(c, str) else c
n_ = lambda x: json.dumps(x, sort_keys=True, ensure_ascii=False).replace('"title_font_style": []', '"title_font_style": {}')
_l = json.load(open(W + 'bk_p226_before_details.json'))['data']; _r = json.load(open(W + 'req_226_minimal.json'))['params']['arguments']['data']
print('user edits since last save:', n_(P(_l['content'])) != n_(P(_r['content'])) or _l['css'].strip() != _r['css'].strip())
src = open(W + 'cur3_build.py').read()
def rep(a, b):
    global src
    assert src.count(a) == 1, (src.count(a), a[:70]); src = src.replace(a, b)
rep(", ('Character', '#character', 'outline', False)])['settings']", "])['settings']")
rep("def stage(i, p, grades, title, body, facts, extra=(), after=()):", "def stage(i, p, grades, title, body, facts, extra=(), after=(), aid=''):")
rep("""f'<p class="r7-gr">{grades}</p><h3>{title}</h3><p>{body}</p>'""", """f'<div class="r7-an" id="{aid}"><p class="r7-gr">{grades}</p><h3>{title}</h3>{paras(body)}</div>'""")
rep("""'Interactive, meaningful activities nurture curiosity and build <strong>strong foundations in language, numeracy and scientific inquiry</strong>.', [
        ('Subjects', 'English, Mathematics, Science, ICT, Arabic, Islamic Studies, Social Studies, STEM, Art and Physical Education'),""",
"""['Students develop knowledge, skills and understanding through <strong>interactive, meaningful activities</strong> that nurture curiosity and a love of learning.',
         'A balanced approach supports their intellectual, creative, physical and social development. With a strong emphasis on <strong>language, numeracy and scientific inquiry</strong>, they learn to communicate confidently, think critically and apply their knowledge.'], [
        ('Core subjects', 'English, Mathematics, Science, ICT, Arabic, Islamic Studies and Social Studies'), ('Enriching programmes', 'STEM, Art and Physical Education'),""")
rep("('Assessments', 'American MAP® and Cambridge Primary Checkpoint')]) +", "('Assessments', 'American MAP® and Cambridge Primary Checkpoint, which give parents and teachers clear, reliable insight into achievement against global standards')], aid='primary') +")
rep("""'Students develop <strong>academic skills, critical thinking and confidence</strong> across all subjects, ready for a successful move to Senior School.', [""",
"""['These years prepare students for a <strong>smooth and successful move to Senior School</strong>.',
         'The curriculum gives teachers a flexible platform to develop each student’s <strong>academic skills, critical thinking and confidence</strong> across all subjects.'], [""")
rep("('Assessments', 'American MAP® and Cambridge Lower Secondary exams'),", "('Assessments', 'American MAP® and Cambridge Lower Secondary exams, which show parents their child’s strengths, areas for growth and future learning pathways'),")
rep("university requirements worldwide')]) +", "university requirements worldwide')], aid='lower-secondary') +")
rep("""'Students follow <strong>one of two academic pathways</strong>, each designed around their goals and a successful future.', [
        ('Pathways', 'British Programme or American Programme')], [],""",
"""['We inspire students to reach their full potential through <strong>two distinguished academic pathways</strong>, each designed around their goals and a successful future.'], [
        ('British Programme', 'Cambridge IGCSE in Grades 9–10, followed by GCE A Levels'), ('American Programme', 'A four-year, 32-credit curriculum, with SAT and SAT II')], [],""")
rep("[buttons(K('vs-l'), [('Compare the Pathways', '#pathways', 'outline', False)])]),", "[buttons(K('vs-l'), [('Compare the Pathways', '#pathways', 'outline', False)])], aid='upper-secondary'),")
i = src.index("        prog('fa-crown'"); j = src.index(" + '</div>', 'r7-pwt')")
src = src[:i] + """        prog('fa-crown', 'British Programme', 'The prestigious Cambridge Upper Secondary Curriculum, which prepares students for internationally recognised qualifications.', [
            ('Examinations', '<strong>Cambridge IGCSE</strong> (Grades 9–10), then <strong>GCE A Levels</strong>'),
            ('Subjects', 'English as a First and Second Language, Arabic as a First Language, Mathematics, Chemistry, Biology, Physics, Business Studies, Accounting and ICT'),
            ('Approach', 'A broad and balanced education, guided by learner-centred and enquiry-based approaches. It suits learners seeking rigorous academic preparation with a global perspective.'),
            ('Outcome', 'Qualifications recognised by top universities worldwide, so the education students receive is valued both locally and internationally')]) +
        prog('fa-flag-usa', 'American Programme', 'A four-year, 32-credit curriculum for Grades 9–12 that emphasises diversity, creativity and critical thinking.', [
            ('Examinations', '<strong>SAT</strong> and <strong>SAT II</strong>'),
            ('Subjects', 'Mathematics, Biology, Chemistry, Physics, World History, Psychology, English and more'),
            ('Approach', 'A pathway that nurtures well-rounded students with the knowledge, skills and character to thrive in a global community'),
            ('Outcome', 'Confident, adaptable and capable learners, ready to succeed in higher education and beyond')])""" + src[j:]
rep("+ '</div>', 'r7-pwt')]", """+ '</div>', 'r7-pwt'),
        text(K('vp-o'), '<div class="r7-ob"><h3>American Programme objectives</h3>' + ticks(['Develop critical thinking and combine knowledge with essential skills', 'Promote communication and the collaborative expression of ideas', 'Foster creativity, perseverance and technological skill', 'Strengthen teamwork and social skills', 'Build character, self-esteem and global awareness', 'Encourage respect and appreciation for diverse cultures', 'Instil confidence and resilience', 'Show that education is a joyful journey and a lifelong investment'], 'r7-obl') + '</div>', 'r7-obt')]""")
rep("for x in (st, pw):", """def chx(x):
    if isinstance(x, dict):
        s = x.get('settings') or {}
        if isinstance(s, dict) and isinstance(s.get('text'), str):
            if 'From the early years' in s['text']: s['text'] = '<p>Many essential soft skills begin to emerge in Primary, and they continue to shape our students’ personalities through every stage. Our students grow into individuals who are:</p>'
            if 'ac-traits' in s['text']: s['text'] += '<p class="r7-end">Our students proudly carry <strong>Thamer’s values and soft skills</strong> wherever they go, ready to make their mark on the world.</p>'
        for v in list(x.values()): chx(v)
    elif isinstance(x, list): [chx(v) for v in x]
chx(ch); assert 'r7-end' in json.dumps(ch) and 'begin to emerge' in json.dumps(ch)
bar = chap([('primary', 'Primary'), ('lower-secondary', 'Lower Secondary'), ('upper-secondary', 'Upper Secondary'), ('pathways', 'Senior Pathways'), ('character', 'Character')]); bar['settings']['id'] = 'page-links'
for x in (st, pw):""")
rep("L['sample-switcher'], bn, st,", "L['sample-switcher'], bn, bar, st,")
rep("open(W + 'cur3.css').read()", "open(W + 'cur3.css').read() + '\\n' + open(W + 'cur4.css').read()")
exec(compile(src, 'cur4', 'exec'))
