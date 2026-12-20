import json, re, sys
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
sys.argv = ['x']
src = open(W + 'about_map.py').read().split("out, unknown = {}, collections.Counter()")[0]
src = src.replace("OKA = set(", "OKA = set(")   # keep target(), target2()
g = {}; exec(compile(src.replace("hits = json.load(open(W + 'about_hits.json'))", "hits = {}").replace(
    "for l in open(W + 'about_status.txt'):\n    c, p = l.rstrip('\\n').split(' ', 1); status[p] = c", ""), 'about_map', 'exec'), g)
about_target = g['target2']
REG, BUS = '/admissions/school-registration', '/admissions/bus-transportation'
def adm_target(p):
    segs = [s for s in p.split('/')[1:] if s]
    keep = []
    for s in segs:
        if re.match(r'^\d+(-|$)', s): break
        keep.append(s)
    rest = '/'.join(keep)
    R = [(r'frequently|(^|/)faq', '/admissions/faq'),
         (r'entrance', REG + '#entrance-exam'),
         (r'admission-policy', '/admissions/information/admission-policy'),
         (r'payment-policy', '/admissions/information/payment-policy'),
         (r'withdraw', '/admissions/information/withdrawal-policy'),
         (r'register-now|apply-now|(^|/)apply$|(^|/)register$', '/admissions/register-now'),
         (r'enquir|inquir', '/admissions/make-an-enquiry'),
         (r'tuition|(^|/)fees$', '/admissions/tuition-fees'),
         (r'back-to-school', '/admissions/back-to-school'),
         (r'transpor|(^|/)bus', None),
         (r'dress|uniform', '/about/school-policies#uniform-and-appearance'),
         (r'book|store|order-now', '/about/student-services#store'),
         (r'documents', '/admissions/documents')]
    for pat, to in R:
        if re.search(pat, rest):
            if to: return to
            return BUS + ('#bus-service' if re.search(r'safety|route', rest) else '#on-the-bus' if re.search(r'disciplin', rest) else '')
    first = keep[0] if keep else ''
    if first in ('registration', 'information', 'school-registration', '') or not keep: return REG
    return None
BAD = re.compile(r'https?:|https?%3a|&quot|%26quot|[()=:,;@!*|^$\[\]<>"\'{}\\]|\.\.|sleep|select|sysdate|/xhr|receiver|iframe|ajax|isplainobject|/image/|/images?(/|$)|/internals|/utils|polyfill|node_modules|/vendor/|/src/|/lib/|/dist/|www\.tis|\.(php\d?|jsp|asp|aspx|cgi|env|xml|txt|js|css|zip|bak|sql|json|ya?ml|jpe?g|png|gif|svg|webp|ico|pdf|old|swp|log|ini)$', re.I)
def target(rel):   # rel: path without leading slash, as visited
    p = rel
    if p.lower().startswith('index.php/'): p = p[10:]
    k = '/' + re.sub(r'\.html$', '', p.rstrip('/').lower())
    if BAD.search(rel): return None
    if k == '/about' or k.startswith('/about/'): return about_target(k)
    if re.match(r'^/admissions?(/|$)', k): return adm_target(k)
    return None
