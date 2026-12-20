import sys, io, re
BAD = re.compile(rb'<\?(=|php|\s)', re.I)
bad = lambda b: bool(BAD.search(b))
from PIL import Image
B = '/tmp/claude-0/s/203032586177/scratchpad/imgcopy/'
def strip(raw):  # lossless: drop every APPn except APP0 and the ICC profile (APP2), and comments
    out = bytearray(raw[:2]); i = 2
    while i < len(raw):
        if raw[i] != 0xFF: break
        m = raw[i + 1]
        if m == 0xDA: out += raw[i:]; break
        L = int.from_bytes(raw[i + 2:i + 4], 'big'); seg = raw[i:i + 2 + L]
        if not ((0xE1 <= m <= 0xEF and m != 0xE2) or m == 0xFE): out += seg
        i += 2 + L
    return bytes(out)
for f in sys.argv[1:]:
    raw = open(B + f, 'rb').read(); s = strip(raw)
    if not bad(s):
        open(B + f, 'wb').write(s); print(f, 'lossless strip', len(raw), len(s)); continue
    im = Image.open(io.BytesIO(raw)); icc = im.info.get('icc_profile')
    for q in (90, 89, 91, 88, 92, 87):
        buf = io.BytesIO(); im.save(buf, 'JPEG', quality=q, optimize=True, **({'icc_profile': icc} if icc else {}))
        if not bad(buf.getvalue()):
            open(B + f, 'wb').write(buf.getvalue()); print(f, 're-encoded q', q, len(raw), len(buf.getvalue())); break
    else: print(f, 'FAILED')
