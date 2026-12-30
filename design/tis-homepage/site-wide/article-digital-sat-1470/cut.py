import numpy as np
from PIL import Image,ImageDraw,ImageFilter
B='/tmp/claude-0/s/203032586177/scratchpad/work/sat/'
def mask(size,poly,f=0):
    m=Image.new('L',size,0);ImageDraw.Draw(m).polygon(poly,fill=255);return np.asarray(m.filter(ImageFilter.GaussianBlur(f)) if f else m)/255.
for n in('logo','title','cards'):
    im=Image.open(B+n+'.png').convert('RGB');a=np.asarray(im).astype(float);mn=a.min(2)
    lo,hi=(222,242) if n!='cards' else (214,243)
    t=np.clip((mn-lo)/(hi-lo),0,1)[...,None];o=a+(255-a)*t
    if n=='cards':
        W,H=im.size;m=mask(im.size,[(8,0),(W-6,0),(W-6,H-10),(130,H-10),(60,590),(45,560),(8,120)],7)[...,None];o=255+(o-255)*m
    Image.fromarray(o.clip(0,255).astype('uint8')).save(B+n+'2.png')
im=Image.open(B+'tag.png').convert('RGB');a=np.asarray(im).astype(float);lum=a.max(2)
al=np.clip((lum-105)/(200-105),0,1)*mask(im.size,[(0,0),(122,0),(126,70),(332,74),(474,116),(474,172),(0,172)])
Image.fromarray(np.dstack([a,al*255]).astype('uint8'),'RGBA').save(B+'tag2.png')
