"""RSFiles design of admin (Handbooks) for www: Newsletters, Back to School and Yearbooks only. Writes rsf.css."""
import re
W='/tmp/claude-0/s/203032586177/scratchpad/work/rf/'
a=open(W+'a_custom.css').read();i=a.index('/* ---------- RSFiles (Handbooks');b=a[i:a.index('/* ---------- RSTickets! Pro (Departments: dashboard',i)]
b=re.sub(r'/\*.*?\*/','',b,flags=re.S)                                   # comments
b,n=re.subn(r'body:not\(\.com-sppagebuilder\) #sp-main-body \{[^}]*\}','',b);assert n==1   # would change every page of www
S='body:is(.itemid-830,.itemid-121,.itemid-10284)'
c=b.count('body .rsfiles-layout');b=b.replace('body .rsfiles-layout',S+' .rsfiles-layout');assert 'body .' not in b
b=re.sub(r'\s*([{};,])\s*',r'\1',b);b=re.sub(r':\s+',':',b);b=re.sub(r'\s+',' ',b).replace(';}','}').replace('}','}\n').replace('\n}','}').strip()
P=S+' .rsfiles-layout .pagination'
b+='\n'+P+'{display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin:24px 0 0!important}\n'+P+' .page-item{flex:0 0 auto!important;width:auto!important;margin:0!important}\n'+P+' .page-link{display:grid;place-items:center;min-width:44px;height:44px;margin:0!important;padding:0 10px;border-radius:999px!important}\n'+P+' .disabled{display:none}'
open(W+'rsf.css','w').write('/* RSFiles lists (Newsletters, Back to School, Yearbooks): same design as Handbooks on admin.tis.edu.sa */\n'+b+'\n')
print(c,'selectors',len(b),'bytes; braces',b.count('{'),b.count('}'))
