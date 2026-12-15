#!/bin/bash
# migrate pages 178-186 to section CSS, then add the page-level animations; compare before/after screenshots
B=/tmp/claude-0/s/203032586177/scratchpad; cd $B/work
i=178
for t in p f s; do for d in a b c; do
  id=$i; i=$((i+1))
  timeout 400 node fullN.js before $id >/dev/null 2>&1
  timeout 300 node migrateN.js $id >/dev/null 2>&1
  python3 -I migN.py $id out/v14$t$d/content.json >/dev/null
  python3 -I - $id <<'PY'
import json,sys
B='/tmp/claude-0/s/203032586177/scratchpad/';pid=sys.argv[1]
C=json.load(open(B+f'mig/content{pid}.json'));css=open(B+f'mig/page{pid}.css').read()+open(B+'mig/anim14.css').read()
open(B+f'mig/page{pid}.css','w').write(css)
json.dump({'jsonrpc':'2.0','id':1,'method':'tools/call','params':{'name':'pages_update','arguments':{'builder':'sppagebuilder','id':int(pid),'data':{'content':C,'css':css}}}},open(B+'req14.json','w'),ensure_ascii=False)
PY
  echo "$id $($B/work/smpost14.sh | cut -c1-60)"
  $B/smw.sh cache_clear '{}' >/dev/null
  timeout 400 node fullN.js after $id >/dev/null 2>&1
  python3 -I - $id <<'PY'
import sys
from PIL import Image,ImageChops
B='/tmp/claude-0/s/203032586177/scratchpad/mig/';pid=sys.argv[1]
for w in (1536,820,390):
    a=Image.open(B+f'p{pid}_before_{w}.png').convert('RGB');b=Image.open(B+f'p{pid}_after_{w}.png').convert('RGB')
    h=min(a.size[1],b.size[1]);d=ImageChops.difference(a.crop((0,0,w,h)),b.crop((0,0,w,h))).convert('L').point(lambda v:255 if v>60 else 0)
    print(' ',pid,w,a.size[1],b.size[1],'diff',sum(d.histogram()[255:]))
PY
done; done
