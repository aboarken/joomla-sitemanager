"""Multimedia dropdown (www): same look as About/Admissions, in two columns with a short description each. Writes mm_menu.css."""
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
src = open(W + 'mm_ts20_custom_before.css').read().split('\n')
base = [l for l in src if 'a[href^="/admissions/"])' in l and '::after{content:' not in l]; assert len(base) == 8, len(base)
o = ['/* Multimedia dropdown: two columns, each link with a short description */'] + [l.replace('a[href^="/admissions/"])', 'a[href^="/multimedia/"])') for l in base]
o[1] = o[1].replace('width:320px', 'width:600px'); S = '.sp-megamenu-parent > li > .sp-dropdown:has(a[href^="/multimedia/"])'
o += [S + ' .sp-dropdown-items{display:grid!important;grid-template-columns:1fr 1fr}',
      S + ' .sp-dropdown-items>li:nth-child(2){border-top:0}',
      S + ' .sp-dropdown-items>li:nth-child(odd):not(:last-child){border-right:1px solid rgba(255,255,255,.08)}']
for k, t in (('news', 'The latest news from our schools'), ('blog', 'Articles on learning and growth'), ('events', 'Exams, breaks and other school dates'), ('achievements', 'Awards and successes of our students'),
             ('newsletters', 'School newsletters in Arabic and English'), ('yearbooks', 'Memories from each school year'), ('posts', 'Our latest social media posts'), ('videos', 'Watch our school videos')):
    o.append(f'{S} a[href$="/multimedia/{k}"]::after{{content:"{t}"}}')
o.append(S + '{left:50%!important;right:auto!important;margin-left:-300px!important}')   # centred under the menu title
open(W + 'mm_menu.css', 'w').write('\n'.join(o) + '\n'); print(len(o), 'rules')
