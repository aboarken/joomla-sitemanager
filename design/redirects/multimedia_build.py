import json,re,collections
W='/tmp/claude-0/s/203032586177/scratchpad/work/rd/'
T='https://www.tis.edu.sa/multimedia/'
cat={96:'news',118:'blog',93:'achievements'};pub={}
for i,c in cat.items():
    for x in json.load(open(W+f'a{i}_0.json'))['data']['items']:
        if x['state']==1: pub[x['alias']]=c
S=['news','blog','events','achievements','newsletters','tags','yearbooks'];M=['posts','videos']
ins=[(f'multimedia/publications/{s}',T+s) for s in S]+[(f'multimedia/social-media/{s}',T+s) for s in M]+[('multimedia/publications',T+'news'),('multimedia/social-media',T+'posts')]
for a,c in sorted(pub.items(),key=lambda x:(x[1],x[0])):
    ins.append((f'multimedia/publications/{c}/{a}',f'{T}{c}/{a}'))
    if c=='blog': ins.append((f'multimedia/publications/news/{a}',f'{T}blog/{a}'))
e=sum((json.load(open(W+f'top{o}.json'))['data']['rows'] for o in (0,500,1000)),[])
R={'british-council-future-ready-schools-conference-article':'british-council-future-ready-schools-conference',
'thamer-international-schools-at-the-launch-of-monarchy-and-democracy-a-history-of-leadership':'thamer-international-schools-at-the-launch-of-monarchy-and-democracy',
'three-perfect-scores-in-cambridge-mathematics-an-exceptional-academic-milestone':'three-perfect-scores-in-cambridge-mathematics','three-perfect-scores-in-cambridge-mathematics-2':'three-perfect-scores-in-cambridge-mathematics',
'amal-mirza-wins-second-place-in-future-artist-2026':'amal-mirza-wins-second-place-in-future-artist',
'tis-student-represents-saudi-arabia-at-the-international-astronomy-olympiad':'ellen-azhari-represents-saudi-arabia-at-the-astronomy-olympiad',
'tis-achieves-excellence-in-national-accreditation-program':'excellence-award-in-the-national-accreditation-program','t-i-s-achieves-excellence-in-national-accreditation-program':'excellence-award-in-the-national-accreditation-program',
'recognized-among-the-top-20-in-nafs-2024':'recognized-among-the-top-20-schools-in-nafs-2024'}
for x in e:
    m=re.match(r'https://www.tis.edu.sa/multimedia/publications/achievements/(celebrating-creativity-amal-mirza[^/?&]*)$',x['url'])
    if m: R[m[1]]='amal-mirza-wins-second-place-in-future-artist'
for k,v in R.items(): assert v in pub,v; ins.append((f'multimedia/publications/achievements/{k}',f'{T}{pub[v]}/{v}'))
ex=json.load(open(W+'r.json'))['data']['rows'];have={x['from'] for x in ex if x['published']}
ins=[x for x in ins if x[0] not in have]
wild=[('multimedia/publications/news/{*}',T+'news'),('multimedia/publications/news.html',T+'news')]+[(f'multimedia/publications/{s}{{*}}',T+s) for s in S if s!='news']+[(f'multimedia/social-media/{s}{{*}}',T+s) for s in M]
upd=[]
for x in ex:
    if x['id'] in (5,14): continue
    m=re.search(r'multimedia/(publications|social-media)/',x['to'])
    if m:
        t=x['to'].replace(m[0],'multimedia/')
        if x['id']==37: t=T+'news/hosting-the-artificial-intelligence-and-computer-vision-workshop'
        upd.append((x['id'],t))
assert len({f for f,_ in ins+wild})==len(ins+wild)
json.dump({'ins':ins+wild,'upd':upd},open(W+'plan.json','w'),indent=1)
print('exact',len(ins),'wild',len(wild),'upd',len(upd));open(W+'targets.txt','w').write('\n'.join(sorted({t for _,t in ins+wild+upd}))+'\n')
print({k:v for k,v in pub.items() if 'jubilee' in k or 'racing' in k or 'baz' in k}, [x['url'][-90:] for x in e if 'elo-jeddah' in x['url']],[a for a in pub if 'elo' in a])
for a in ('hosting-the-artificial-intelligence-and-computer-vision-workshop',): print(a,pub.get(a))
