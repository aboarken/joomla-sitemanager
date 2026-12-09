import json,os,sys,zipfile,shutil
S='/tmp/claude-0/s/203032586177/scratchpad'
NEW='/images/homepage'
# (section index, old path, new name) in page order
PLAN=[(0,'/images/home/slide-22.jpg','01-hero-video-poster.jpg'),
 (1,'/images/about/about-42.jpg','02-who-we-are-main.jpg'),
 (1,'/images/home/slide-21.jpg','03-who-we-are-classroom.jpg'),
 (1,'/images/home/slide-24.jpg','04-who-we-are-sport.jpg'),
 (3,'/images/home/slide-5.jpg','05-why-choose-tis.jpg'),
 (4,'/images/home/home-4.jpg','06-admissions-info-campus.jpg'),
 (5,'/images/about/about-60.jpg','07-journey-kindergarten.jpg'),
 (5,'/images/home/slide-22.jpg','08-journey-primary.jpg'),
 (5,'/images/home/slide-7.jpg','09-journey-lower-secondary.jpg'),
 (5,'/images/home/slide-27.jpg','10-journey-upper-secondary.jpg'),
 (7,'/images/about/about-61.jpg','11-admissions-portrait.jpg'),
 (8,'/images/about/accreditation.jpg','12-accreditation-logos.jpg')]
d=json.load(open(S+'/out/v4/tis-homepage-redesign.json'))
T=json.loads(d['template'])
for i,s in enumerate(T):
    txt=json.dumps(s,ensure_ascii=False)
    for si,old,new in PLAN:
        if si==i:
            n=txt.count(old); assert n>0,(old,i); txt=txt.replace(old,NEW+'/'+new)
    T[i]=json.loads(txt)
left=[p for _,p,_ in PLAN if p in json.dumps(T)]
assert not left,left
d['template']=json.dumps(T,ensure_ascii=False,separators=(',',':'))
out=S+'/out/v4/upload'
json.dump(d,open(out+'/tis-homepage-redesign.json','w',encoding='utf-8'),ensure_ascii=False)
z=zipfile.ZipFile(out+'/tis-homepage-images.zip','w',zipfile.ZIP_STORED)
for _,old,new in PLAN:
    z.write(S+'/dl_orig/'+old.strip('/').replace('/','__'),'homepage/'+new)
z.close()
print('ok',len(PLAN))
