from PIL import Image,ImageDraw,ImageFont
import subprocess
B='/tmp/claude-0/s/203032586177/scratchpad/work/bl/'
L=[l.split(':')[0] for l in subprocess.run(['fc-list'],capture_output=True,text=True).stdout.splitlines()]
def pick(*k):
    for q in k:
        for l in sorted(L):
            if q in l: return l
b=pick('Roboto-Medium','Roboto-Bold','OpenSans-Semi','LiberationSans-Bold','DejaVuSans-Bold');r=pick('Roboto-Regular','LiberationSans-Regular','DejaVuSans.ttf');print(b,r)
a=Image.open(B+'im/admissions_admissions-banner.jpg').convert('RGB');p=a.resize((950,375),Image.LANCZOS)
c=Image.new('RGB',(950,595),'#17426f');c.paste(p,(0,0));d=ImageDraw.Draw(c);d.rectangle((0,375,950,380),fill='#ffc125')
f=ImageFont.truetype(b,42);g=ImageFont.truetype(r,25)
d.text((475,455),'Outstanding Cambridge Learner Awards',font=f,fill='white',anchor='mm');d.rectangle((445,489,505,492),fill='#ffc125')
d.text((475,528),'May/June 2016 Examination Series',font=g,fill='#dfe8f1',anchor='mm')
c.save(B+'cambridge-learner-awards-2016-building.jpg',quality=90,optimize=True)
