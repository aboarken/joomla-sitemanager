import json, re, collections
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
hits = json.load(open(W + 'about_hits.json'))
status = {}
for l in open(W + 'about_status.txt'):
    c, p = l.rstrip('\n').split(' ', 1); status[p] = c
TS, SP, SS, CF = '/about/thamer-schools', '/about/school-policies', '/about/student-services', '/about/campus-facilities'
ACH = '/multimedia/publications/achievements'
def kw(rest, table, default):
    for pat, to in table:
        if re.search(pat, rest): return to
    return default
POL = [(r'safety', SP + '#safety-and-security'), (r'parent', SP + '#parents-access'), (r'arriv|dismiss', SP + '#arrival-and-dismissal'),
       (r'attend|late', SP + '#attendance-and-lateness'), (r'uniform|appear', SP + '#uniform-and-appearance')]
SRV = [(r'counsel', SS + '#counseling'), (r'clinic|health|nurse', SS + '#clinic'), (r'canteen|food', SS + '#canteens'),
       (r'universit|advis|college', SS + '#university-advising'), (r'store|shop', SS + '#store')]
FAC = [(r'library', CF + '#library'), (r'computer', CF + '#computer-labs'), (r'science|laborator', CF + '#science-labs'),
       (r'gym', CF + '#gymnasiums'), (r'court|stadium|sport|field|pitch', CF + '#courts')]
INF = [(r'core-?values?', TS + '#core-values'), (r'principal', TS + '#principal-message'), (r'accredit', TS + '#accreditations'),
       (r'award', TS + '#awards'), (r'achiev', ACH), (r'who-we-are|welcome|structure|anthem|history|vision|mission', TS + '#who-we-are')]
def target(path):
    p = path.lower()
    if p.endswith('.html'): p = p[:-5]
    segs = [s for s in p.split('/')[2:] if s]
    keep = []
    for s in segs:
        if re.match(r'^\d+(-|$)', s): break      # old Joomla "92-about" style junk and anything after it
        keep.append(s)
    if not keep: return TS
    g, rest = keep[0], '/'.join(keep[1:])
    if g == 'schools': return target('/about/' + rest) if rest else TS
    if g in ('contact-us',): return '/connect/contact/send-a-message'
    if g == 'feedback': return '/connect/contact/file-a-complaint'
    if g == 'jobs': return '/connect/careers/vacancies'
    if g == 'leadership': return TS + '#principal-message'
    if g in ('our-team', 'about-tis', 'thamerschools'): return TS + '#who-we-are'
    if g == 'campuses': return CF
    if g in ('policies', 'school-policies', 'schools-policies'): return kw(rest, POL, SP)
    if g in ('services', 'student-services', 'school-services'): return kw(rest, SRV, SS)
    if g in ('facilities', 'campus-facilities', 'school-facilities'): return kw(rest, FAC, CF)
    if g in ('information', 'school-information', 'schools-information', 'about-us', 'who-we-are', 'thamer-schools'):
        if rest.startswith('policies'): return kw(rest, POL, SP)
        return kw(rest, INF + POL, TS)
    if g == 'careers': return '/connect/careers/apply-now' if 'apply' in rest else '/connect/careers/vacancies'
    if g == 'contact': return '/connect/contact/file-a-complaint' if 'complain' in rest else '/connect/contact/send-a-message'
    if g in ('core-values', 'accreditation', 'accreditations', 'achievements', 'message-from-principal', 'welcome', 'awards'): return kw(g, INF, TS)
    for t in (POL, SRV, FAC):
        r = kw(g, t, None)
        if r: return r
    return None
OKA = set(open(W + 'ach_ok.txt').read().split())
def target2(p):
    t = target(p)
    if t == ACH:
        a = re.sub(r'^\d+-', '', re.sub(r'\.html$', '', p.lower()).rstrip('/').split('/')[-1])
        if a in OKA: return ACH + '/' + a
    return t
out, unknown = {}, collections.Counter()
for p, h in hits.items():
    if status.get(p, '303') != '303': continue
    t = target2(p)
    if t: out[p] = t
    else: unknown['/'.join(p.split('/')[:3])] += h
json.dump(out, open(W + 'about_map.json', 'w'), indent=0)
print(len(out), 'mapped;', sum(unknown.values()), 'hits unmapped in', len(unknown), 'groups')
for k, v in unknown.most_common(40): print('  ?', v, k)
c = collections.Counter(re.sub(r'#.*', '', t) for t in out.values()); print(c.most_common())
