import sys, json, base64, subprocess, urllib.request, hashlib
B = '/tmp/claude-0/s/203032586177/scratchpad/'
M = [x for x in [('home/admissions-info-campus.jpg', 'admissions-banner.jpg'),
     ('home/slide-22.jpg', 'registration-required-documents.jpg'),
     ('home/slide-5.jpg', 'registration-withdrawal.jpg'),
     ('home/slide-26.jpg', 'admissions-join-our-community.jpg'),
     ('admissions/transportation-buses.jpg', 'bus-transport-service.jpg'),
     ('old/Admission/route-covered.jpg', 'bus-transport-route-map.jpg')] if x[1] in sys.argv[1:]]
for src, dst in M:
    raw = open(B + 'imgcopy/' + dst, 'rb').read()
    req = {'jsonrpc': '2.0', 'id': 1, 'method': 'tools/call', 'params': {'name': 'files_write', 'arguments': {'path': 'images/admissions/' + dst, 'content': base64.b64encode(raw).decode(), 'encoding': 'base64'}}}
    json.dump(req, open(B + 'req.json', 'w'))
    r = subprocess.run([B + 'work/smpost.sh'], capture_output=True, text=True).stdout
    d = json.loads(r)
    ok = d.get('ok') and d['data'].get('sha256') == hashlib.sha256(raw).hexdigest()
    print(dst, len(raw), ok, d['data'].get('action') if d.get('ok') else d.get('error'))
