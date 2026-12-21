import sys
from PIL import Image
B='/tmp/claude-0/s/203032586177/scratchpad/work/mmshots/'
for id in sys.argv[1:]:
    a=Image.open(B+f'p{id}_1536.png'); a=a.resize((768, int(a.size[1]*768/a.size[0])))
    m=Image.open(B+f'p{id}_390.png'); m=m.resize((195, int(m.size[1]*195/m.size[0])))
    H=max(a.size[1],m.size[1]); S=Image.new('RGB',(768+20+195,H),'white'); S.paste(a,(0,0)); S.paste(m,(788,0))
    # split tall images into parts of max 2000px for viewing
    n=0
    for y in range(0,H,1900):
        S.crop((0,y,S.size[0],min(H,y+1900))).save(B+f'sheet_{id}_{n}.jpg',quality=80); n+=1
    print(id,H,n)
