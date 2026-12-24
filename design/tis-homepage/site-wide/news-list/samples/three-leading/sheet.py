from PIL import Image
B='/tmp/claude-0/s/203032586177/scratchpad/work/nw/bl/three/'
for v in '1234':
    T=[]
    for f,w in ((1536,900),(768,360),(390,220)):
        t=Image.open(B+f'l{v}_{f}.png').convert('RGB');T.append(t.resize((w,int(t.size[1]*w/t.size[0]))))
    S=Image.new('RGB',(1500,max(T[0].size[1],T[1].size[1])),'white');x=0
    for t in T: S.paste(t,(x,0));x+=t.size[0]+10
    S.save(B+f'news-3-leading-{v}.jpg',quality=90);print(v,S.size)
