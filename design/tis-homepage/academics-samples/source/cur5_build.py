"""Curriculum (www page 226): four schools - Lower Primary, Upper Primary, Middle, Senior. Builds on cur4_build.py. python3 cur5_build.py"""
import json
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
P = lambda c: json.loads(c) if isinstance(c, str) else c
n_ = lambda x: json.dumps(x, sort_keys=True, ensure_ascii=False).replace('"title_font_style": []', '"title_font_style": {}')
_l = json.load(open(W + 'bk_p226_before_4stages.json'))['data']; _r = json.load(open(W + 'req_226_fuller.json'))['params']['arguments']['data']
print('edited since my last save:', n_(P(_l['content'])) != n_(P(_r['content'])) or _l['css'].strip() != _r['css'].strip())
MORE = r'''
rep("def head(k,", "APH['class'] = ('images/academics/exams-primary-checkpoint.jpg', 'Upper Primary pupils sitting at their desks in a classroom')\ndef head(k,")
rep("'12,4,4,4,4,4,4,4,4,4'", "'12,4,4,4,4,4,4,4,4,4,4,4,4'")
rep("'Three stages, one journey'", "'Four schools, one journey'")
rep("'The Stages'", "'Our Schools'"); rep("('Explore the Stages'", "('Explore Our Schools'")
i = src.index("    stage(0, 'kg'"); j = src.index("        ('Core subjects'")
src = src[:i] + """    stage(0, 'kg', 'Nursery, KG1 and KG2', 'Lower Primary School', ['A <strong>caring, playful start</strong> where our youngest learners build curiosity and confidence.',
         'Interactive, meaningful activities, suited to their age, develop their knowledge, skills and understanding and nurture a <strong>love of learning</strong>.'], [
        ('Curriculum', 'The T.I.S. Primary Curriculum, which runs from KG1 to Grade 5'),
        ('Starting ages', 'KG1 at 4 years and KG2 at 5 years'),
        ('Computer lab', 'Every week for KG2 and every other week for KG1'),
        ('Reading', 'Levelled reading books from KG2, with a session every week')], aid='lower-primary') +
    stage(3, 'class', 'Grades 1–5', 'Upper Primary School', ['Students build <strong>strong foundations across the core subjects</strong>, in a balanced approach that supports their intellectual, creative, physical and social development.',
         'With a strong emphasis on <strong>language, numeracy and scientific inquiry</strong>, they learn to communicate confidently, think critically and apply their knowledge.'], [
""" + src[j:]
rep("aid='primary')", "aid='upper-primary')"); rep("aid='lower-secondary')", "aid='middle-school')"); rep("aid='upper-secondary')", "aid='senior-school')")
rep("'Grades 6–8', 'Lower Secondary'", "'Grades 6–8', 'Middle School'"); rep("'Grades 9–12', 'Upper Secondary'", "'Grades 9–12', 'Senior School'")
rep("('primary', 'Primary'), ('lower-secondary', 'Lower Secondary'), ('upper-secondary', 'Upper Secondary'), ('pathways', 'Senior Pathways')", "('lower-primary', 'Lower Primary'), ('upper-primary', 'Upper Primary'), ('middle-school', 'Middle School'), ('senior-school', 'Senior School'), ('pathways', 'Senior Pathways')")
rep("setb(bn)\n", "setb(bn)\n_b = json.dumps(bn, ensure_ascii=False); assert _b.count('From KG1 to Grade 12') == 1; bn = json.loads(_b.replace('From KG1 to Grade 12', 'From Nursery to Grade 12'))\n")
rep("open(W + 'cur4.css').read()", "open(W + 'cur4.css').read() + '\\n' + open(W + 'cur5.css').read()")
'''
s = open(W + 'cur4_build.py').read(); k = "exec(compile(src, 'cur4', 'exec'))"; assert s.count(k) == 1
exec(compile(s.replace(k, MORE + k), 'cur5', 'exec'))
