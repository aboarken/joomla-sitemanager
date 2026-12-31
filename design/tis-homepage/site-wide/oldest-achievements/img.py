from PIL import Image,ImageFilter
B='/tmp/claude-0/s/203032586177/scratchpad/work/oa/img/'
for f in('TISc.jpg','TISp.png'): print(f,Image.open(B+f).size)
W,H=950,595
L={264:('awards.jpg',.5,'cambridge-learner-awards-2017'),226:('TIS.jpg',.0,'cambridge-learner-awards-2016'),202:('british-consulate-honors-67-students-for-achievement.jpg',.6,'british-consulate-honors-67-students'),201:('outstanding-lebanese-students-honored.jpg',.15,'outstanding-lebanese-students-honored'),200:('outstanding-achievers-in-cambridge-exams.jpg',.9,'uk-consulate-honors-cambridge-achievers'),199:('cambridge-examinations.png',None,'15-students-win-top-cambridge-awards'),198:('jeddah-school-felicitates-high-achievers.jpg',.2,'jeddah-school-felicitates-high-achievers'),154:('A-star-students.jpg',.5,'top-in-the-world'),153:('awards.jpg',.5,'felicitation-for-the-achievers-2010'),152:('offical-CIE-examination-centre.jpg',.0,'official-cie-examination-centre-2012'),151:('CUSU1-1.png',None,'cusu-guide-to-excellence')}
if __name__=='__main__':
    S=Image.new('RGB',(1920,910),'#999')
    for n,(i,(f,o,name)) in enumerate(L.items()):
        a=Image.open(B+f).convert('RGBA');w=Image.new('RGBA',a.size,'white');w.alpha_composite(a);a=w.convert('RGB')
        if i==199: a=a.crop((12,12,a.width-12,a.height-12))
        if o is None:
            k=min(W/a.width,H/a.height);r=a.resize((round(a.width*k),round(a.height*k)),Image.LANCZOS);c=Image.new('RGB',(W,H),'white');c.paste(r,((W-r.width)//2,(H-r.height)//2))
        else:
            h=round(a.width*H/W);t=round((a.height-h)*o);c=a.crop((0,t,a.width,t+h)).resize((W,H),Image.LANCZOS)
            if a.width<600: c=c.filter(ImageFilter.UnsharpMask(2,60,3))
        c.save(B+f'out/{name}.jpg',quality=86,optimize=True);S.paste(c.resize((475,298)),((n%4)*480,(n//4)*303))
    S.save(B+'out.png')
