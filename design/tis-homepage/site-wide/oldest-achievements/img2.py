from PIL import Image,ImageFilter
B='/tmp/claude-0/s/203032586177/scratchpad/work/oa/'
W,H=950,595
def cov(f,x,y,w,name):
    a=Image.open(B+f).convert('RGB');h=round(w*H/W);assert x+w<=a.width and y+h<=a.height,(a.size,x+w,y+h)
    c=a.crop((x,y,x+w,y+h)).resize((W,H),Image.LANCZOS)
    if w<W: c=c.filter(ImageFilter.UnsharpMask(1.2,40,3))
    c.save(B+'img/out2/'+name,quality=88,optimize=True);return c
import os;os.makedirs(B+'img/out2',exist_ok=True)
r=[cov('img/c/admissions-info-campus.jpg',0,0,992,'thamer-international-schools-building.jpg'),
cov('src/ph/a202.jpg',0,20,800,'british-consulate-honors-67-students-large.jpg'),
cov('src/ph/a198.jpg',140,0,646,'jeddah-school-felicitates-high-achievers-large.jpg')]
S=Image.new('RGB',(1910,1200),'#999')
for n,c in enumerate(r): S.paste(c,((n%2)*960,(n//2)*602))
a=Image.open(B+'src/ph/a198.jpg').convert('RGB');S.paste(a.resize((950,481)),(960,602));S.save(B+'img/out2.png')
a=Image.open(B+'src/ph/a198.jpg').convert('RGB').crop((70,0,782,405));r=a.resize((950,540),Image.LANCZOS).filter(ImageFilter.UnsharpMask(1.2,40,3))
c=Image.new('RGB',(W,H));top=r.crop((0,0,950,40)).transpose(Image.FLIP_TOP_BOTTOM).filter(ImageFilter.GaussianBlur(5));bot=r.crop((0,500,950,540)).transpose(Image.FLIP_TOP_BOTTOM).filter(ImageFilter.GaussianBlur(5))
c.paste(top,(0,27-40));c.paste(bot,(0,567));c.paste(r,(0,27));c.save(B+'img/out2/jeddah-school-felicitates-high-achievers-large.jpg',quality=88,optimize=True)
