from PIL import Image
B='/tmp/claude-0/s/203032586177/scratchpad/work/nw/samples/'
for v in 'abcd':
    x=0;S=Image.new('RGB',(1500,1750),'white')
    for f,w in ((f'{v}_1_1536',820),(f'{v}_0_1536',440),(f'{v}_1_390',220)):
        t=Image.open(B+f+'.png').convert('RGB');t=t.resize((w,int(t.size[1]*w/t.size[0])));S.paste(t,(x,0));x+=w+10
    S.save(B+f'sample-{v}.jpg',quality=90)
