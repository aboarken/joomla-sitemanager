#!/bin/bash
# deploy15.sh <topic> <design> <id|new> <title>
B=/tmp/claude-0/s/203032586177/scratchpad; T=$1; D=$2; ID=$3; TITLE=$4; V=v15${T:0:1}$D
python3 -I $B/work/v15_build.py $T $D >/dev/null || exit 1
V=$V ID=$ID TITLE="$TITLE" python3 -I - <<'PY'
import json,os
B='/tmp/claude-0/s/203032586177/scratchpad/'; V=os.environ['V']; ID=os.environ['ID']
c=json.load(open(B+f'out/{V}/content.json')); css=open(B+f'out/{V}/page.css').read()
if ID=='new': args={"builder":"sppagebuilder","data":{"title":os.environ['TITLE'],"content":c,"css":css,"published":1,"language":"*","access":1}}; name='pages_create'
else: args={"builder":"sppagebuilder","id":int(ID),"data":{"content":c,"css":css}}; name='pages_update'
json.dump({"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":name,"arguments":args}},open(B+'req15.json','w'),ensure_ascii=False)
PY
sed "s#req.json#req15.json#g" $B/work/smpost.sh > $B/work/smpost15.sh; chmod +x $B/work/smpost15.sh
$B/work/smpost15.sh | python3 -I -c "import json,sys;d=json.load(sys.stdin);print(d.get('action'),d.get('ok'),'id',(d.get('data') or {}).get('id'),d.get('error'))"
