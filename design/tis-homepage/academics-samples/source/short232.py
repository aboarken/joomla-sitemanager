"""Student Life (www page 232): shorter text in the Elections section, same design. python3 short232.py"""
import json, re
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
d = json.load(open(W + 'bk_p232_before_short.json'))['data']; c = d['content']; c = json.loads(c) if isinstance(c, str) else c
def li(n, title, p, note=''):
    return f'<li><span class="ac-step-n">{n}</span><div><em>Stage {n}</em><h3>{title}</h3><p>{p}</p>' + (f'<p class="ac-note">{note}</p>' if note else '') + '</div></li>'
STEPS = '<ol class="ac-steps ac-steps-row">' + li('I', 'Nominations and class vote',
    'Students <strong>nominate themselves</strong>, and each class votes for <strong>two nominees among their classmates</strong>. The Heads of Schools count the ballots.', 'Two students from each class move on to Stage II.') + \
  li('II', 'Campaigns and Election Day', 'Nominees <strong>run campaigns</strong> and prepare a speech for <strong>Election Day</strong>. Every student, except the nominees themselves, votes.', 'The winners become the official members of the Student Council.') + \
  li('III', 'Officers chosen', 'A <strong>core committee</strong> of experienced teachers unanimously chooses the <strong>President, Vice President, Secretary and Treasurer</strong>.') + '</ol>'
CLOSE = '<p class="ac-close">Every member has a name tag with the <strong>Student Council logo</strong>. Members meet several times to plan <strong>events for the school year</strong>.</p>'
hits = []
def walk(x):
    if isinstance(x, dict):
        t = x.get('text')
        if isinstance(t, str):
            for k, new in (('ac-steps-row', STEPS), ('ac-close', CLOSE)):
                if k in t:
                    w = lambda s: len(re.sub('<[^>]+>', ' ', s).split()); hits.append((k, w(t), w(new))); x['text'] = new; break
        for v in x.values(): walk(v)
    elif isinstance(x, list): [walk(v) for v in x]
walk(next(s for s in c if s['settings'].get('id') == 'elections')); print('words before/after', hits); assert len(hits) == 2
json.dump({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": "pages_update", "arguments": {"builder": "sppagebuilder", "id": 232, "data": {"content": c, "css": d['css']}}}}, open(W + 'req_232.json', 'w'), ensure_ascii=False)
