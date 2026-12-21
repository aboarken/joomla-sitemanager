"""Media Centre (was Multimedia): three pages, three designs each, native SP Page Builder addons only.
  news         News & Achievements  = News + Events + Achievements + Blog (+ Tags)
  publications Publications         = Emails + Newsletters + Yearbooks
  gallery      Media Gallery        = Posts + Videos + the Official Pages (social icons)
usage: mm_build.py <news|publications|gallery> <a|b|c>   -> out/mm<p><d>/content.json + page.css
Every list of articles is SP Page Builder's own Articles addon, so the pages stay up to date on their own.
The Instagram posts and the YouTube videos keep the shortcodes of the current Posts and Videos pages."""
import sys, os, json, re, copy, html as H
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
_ARGS = sys.argv[1:3]
_src = open(W + 'v13_build.py').read().split('\n# page 175: every section gets a readable ID')[0]
_g = {'__name__': 'mm', 'sys': sys, 'os': os}; sys.argv = ['v13_build.py', 'a']; exec(compile(_src, 'v13', 'exec'), _g)
globals().update({k: v for k, v in _g.items() if not k.startswith('__')})
S.clear()
PAGE, DESIGN = _ARGS
NAMES = {}
P0 = PAD('0px 0px 0px 0px', '0px 0px 0px 0px', '0px 0px 0px 0px', '0px 0px 0px 0px', '0px 0px 0px 0px')
def K(x): return 'mm-' + PAGE[0] + DESIGN + '-' + x
def sec(key, *a, **k):
    s = section(K(key), *a, **k); NAMES[s['id']] = key; return s
def pic(key, p, cls, a=True):
    src, alt = PH[p]; return image(K(key), src, alt, 'tis-img ' + cls, 950, 595, a=a)

# ------------------------------------------------------------------ the existing addresses (all kept)
L = dict(news='/multimedia/publications/news', events='/multimedia/publications/events', achievements='/multimedia/publications/achievements',
         blog='/multimedia/publications/blog', tags='/multimedia/publications/tags', emails='https://emails.tis.edu.sa/',
         newsletters='/multimedia/publications/newsletters', yearbooks='/multimedia/publications/yearbooks',
         posts='/multimedia/social-media/posts', videos='/multimedia/social-media/videos', calendars='/academics/downloads/calendars',
         contact='/connect/contact/send-a-message')
CAT = dict(news='96', achievements='93', blog='118')
SOC = [('X (Twitter)', 'fab fa-x-twitter', 'https://x.com/thamerschools'),
       ('Facebook', 'fab fa-facebook-f', 'https://www.facebook.com/thamerschools'),
       ('Instagram', 'fab fa-instagram', 'https://www.instagram.com/thamerschools/'),
       ('TikTok', 'fab fa-tiktok', 'https://www.tiktok.com/@thamerschools'),
       ('Snapchat', 'fab fa-snapchat', 'https://www.snapchat.com/@thamerschools'),
       ('LinkedIn', 'fab fa-linkedin-in', 'https://www.linkedin.com/company/thamerschools/'),
       ('YouTube', 'fab fa-youtube', 'https://www.youtube.com/@thamerschools')]
POSTS = '[ingallery id="1"]'                                                   # the Posts page, unchanged
VIDEOS = '[mx_youtuber type="channel" id="UC70fGDkY2bRxTdjfxssCFJw"]'         # the Videos page, unchanged
PH = {
    'jubilee': ('images/multimedia/news/silver-jubilee-2.jpg', 'Guests in traditional dress touring the Silver Jubilee exhibition at Thamer International Schools'),
    'jubilee3': ('images/multimedia/news/silver-jubilee-3.jpg', 'Display panels telling the story of Thamer International Schools since 2000'),
    'jubilee5': ('images/multimedia/news/silver-jubilee-5.jpg', 'The Silver Jubilee exhibition with displays of the school’s awards'),
    'spain': ('images/multimedia/news/trip-to-spain-2025.jpg', 'Students smiling together on a school trip in front of mountains'),
    'stem': ('images/multimedia/achievements/jeddah-stem-formula-1-contest-2025.jpg', 'Students and teachers together at a STEM racing competition'),
    'tedx': ('images/multimedia/news/tedx-event-2026.jpg', 'A speaker on the red TEDx Thamer Intl Schools Youth stage'),
    'sport': ('images/multimedia/news/collaboration-with-jeddah-snipers-2025.jpg', 'Young pupils in orange sports kit sitting on a sports hall floor'),
    'alumni': ('images/multimedia/news/memorable-alumni-event-2025.jpg', 'Former students together at the T.I.S. alumni gathering'),
    'lab': ('images/multimedia/news/game-development-lab-2025.jpg', 'Rows of computers in the game development lab'),
    'video': ('images/multimedia/achievements/your-world-video-competition-2025.jpg', 'Students holding their certificates at a video competition'),
}

# ------------------------------------------------------------------ small parts
def social_html(cls='mc-soc', names=True):
    return (f'<ul class="{cls}">' + ''.join(
        f'<li><a href="{u}" target="_blank" rel="noopener" aria-label="{n} (opens in a new tab)"><i class="{ic}" aria-hidden="true"></i>'
        + (f'<span>{n}</span>' if names else '') + '</a></li>' for n, ic, u in SOC) + '</ul>')
def social_tiles():
    return ('<ul class="mc-apps">' + ''.join(
        f'<li><a href="{u}" target="_blank" rel="noopener"><span class="mc-app-i"><i class="{ic}" aria-hidden="true"></i></span>'
        f'<strong>{n}</strong><em>@thamerschools</em><span class="tis-sr"> (opens in a new tab)</span></a></li>' for n, ic, u in SOC) + '</ul>')
def chap(items):
    lis = ''.join(f'<li><a href="#{a}">{t}</a></li>' for a, t in items)
    return sec('page-links', '12', [col(K('ch-c'), W12, [text(K('ch-t'), f'<nav aria-label="On this page"><ul class="ts-chapters">{lis}</ul></nav>', 'ts-chap-w', a=False)], 'col-md-12')],
               'tis-r-ts ts-chap ts-chap-a', pad=P0, label='Page links')

# the native Articles addon, cloned from the one on the home page (News & Achievements section)
_home = json.load(open(W + 'bk_urls_page166.json')); _home = _home.get('content', _home)
_home = json.loads(_home) if isinstance(_home, str) else _home
def _find_articles(x):
    if isinstance(x, dict):
        if x.get('name') == 'articles': return x
        for v in x.values():
            r = _find_articles(v)
            if r: return r
    elif isinstance(x, list):
        for v in x:
            r = _find_articles(v)
            if r: return r
ART = _find_articles(_home)
def arts(key, cats, limit, cols, cls='', intro=True, intro_limit=120, date=True, a=True):
    x = copy.deepcopy(ART); x['id'] = uid(K(key)); s = x['settings']
    s.update({'class': ('tis-news ' + cls).strip(), 'admin_label': 'Articles: ' + ', '.join(cats), 'catid': [CAT[c] for c in cats], 'limit': str(limit),
              'columns': {'xl': str(cols), 'lg': str(cols), 'md': str(min(cols, 2)), 'sm': '1', 'xs': '1'}, 'show_intro': 1 if intro else 0,
              'intro_limit': intro_limit, 'show_date': 1 if date else 0, 'link_articles': 0, 'ordering': 'latest', 'include_subcat': 1})
    s['global_use_animation'] = 0
    return anim(x, 120) if a else x
def anchor(key, aid): return text(K(key), f'<span id="{aid}" class="mc-anchor"></span>', 'mc-anchor-w', a=False)
def more(key, items, cls='tis-bg mc-more'):
    return buttons(K(key), [(t, u, st, u.startswith('http')) for t, u, st in items], cls)

# the live events list (DPCalendar), shown in place: a Raw HTML addon with the list page in a frame, as the admission forms are
EV_JS = ('<script>(function(){document.querySelectorAll("iframe.mc-ev-if:not([data-fit])").forEach(function(f){f.setAttribute("data-fit","1");'
         'function fit(){try{var d=f.contentDocument;if(!d||!d.body)return;if(!d.querySelector("base"))d.head.insertAdjacentHTML("afterbegin","<base target=\\"_top\\">");'
         'var s=d.createElement("style");s.textContent="#sp-cookie-consent,.sp-cookie-consent,.sp-scroll-up,.eb-inst,.dp-filter,.dp-button-bar,.dp-navigation,[class*=whatsapp]{display:none!important}'
         'html,body{background:transparent!important;font-family:Roboto,Segoe UI,Arial,sans-serif;color:#4b5f77}body{padding:2px!important;margin:0!important}'
         'a{color:#17426f}a:hover{color:#2b6843}'
         '.dp-list-unordered__item{list-style:none;margin:0 0 12px!important;padding:14px 16px!important;background:#fff;border:1px solid #e3e9f0;border-radius:12px}'
         '.dp-events{margin:0!important;padding:0!important}.dp-event__title{margin:0 0 6px!important;font-size:17px!important;line-height:1.35!important;font-weight:600!important}'
         '.dp-event__link{text-decoration:none!important;color:#17426f!important}.dp-event__link:hover{color:#2b6843!important}'
         '.dp-event__title-dot{display:none!important}.dp-event__date,.dp-event__calendar{font-size:14px;color:#2b6843}.dp-event__description{font-size:14.5px;line-height:1.6}'
         '.dp-icon{width:14px;height:14px;fill:currentColor;vertical-align:-2px}";d.head.appendChild(s);'
         'var h=function(){var v=d.documentElement.scrollHeight;if(f.offsetParent&&v)f.style.height=Math.max(220,v)+"px"};h();setTimeout(h,400);setTimeout(h,1200);'
         'if(window.ResizeObserver){new ResizeObserver(h).observe(d.body);new ResizeObserver(h).observe(f)}'
         'document.addEventListener("click",function(){setTimeout(h,60);setTimeout(h,400)})}catch(e){}}'
         'f.addEventListener("load",fit);if(f.contentDocument&&f.contentDocument.readyState==="complete")fit()})})();</script>')
def events_live(key):
    return raw(K(key), '<div class="mc-ev"><iframe class="mc-ev-if" src="/multimedia/publications/events?tmpl=component" title="Upcoming school events" loading="lazy"></iframe></div>' + EV_JS, 'mc-ev-w')

# ------------------------------------------------------------------ newsletters (the 22 files of the Newsletters page, same download links)
NL = json.load(open(W + 'mm/newsletters.json'))
def _nl(x):
    n = x['name']; m = re.match(r'(.+?)\s*-?\s*Newsletter\s*-\s*(English|Arabic)\s+(\d{4}-\d{4})', n)
    months, lang, year = (m.group(1).strip(' -'), m.group(2), m.group(3)) if m else (n, '', '')
    size = next((c for c in x['cells'] if c.endswith('MB')), '')
    when = next((c for c in x['cells'] if re.match(r'\d\d-\d\d-\d{4}', c)), '')[:10]
    return dict(months=months.replace('-', '–'), lang=lang, year=year.replace('-', '–'), size=size, url=x['url'], date=when)
NLS = [_nl(x) for x in NL]
YEARS = []
for x in NLS:
    if x['year'] not in YEARS: YEARS.append(x['year'])
def nl_rows(items):
    return ('<ul class="mc-files">' + ''.join(
        f'<li><a href="{x["url"]}"><span class="mc-file-i"><i class="fas fa-file-pdf" aria-hidden="true"></i></span>'
        f'<strong>{x["months"]} Newsletter</strong><em><span class="mc-lang mc-{x["lang"][:2].lower()}">{x["lang"]}</span>{x["year"]} · PDF, {x["size"]}</em>'
        f'<span class="mc-dl"><i class="fas fa-download" aria-hidden="true"></i><span class="tis-sr">Download</span></span></a></li>' for x in items) + '</ul>')
def nl_covers(items):
    return ('<ul class="mc-covers">' + ''.join(
        f'<li><a href="{x["url"]}" class="mc-cv-{x["lang"][:2].lower()}"><span class="mc-cv-top"><span>T.I.S.</span><span>Newsletter</span></span>'
        f'<strong>{x["months"]}</strong><span class="mc-cv-y">{x["year"]}</span>'
        f'<span class="mc-cv-foot"><span class="mc-lang mc-{x["lang"][:2].lower()}">{x["lang"]}</span><span>PDF · {x["size"]}</span></span></a></li>' for x in items) + '</ul>')
NL_COUNT = len(NLS)

# ================================================================== NEWS & ACHIEVEMENTS
NEWS_INTRO = 'School news, upcoming events, student achievements and our blog, all in one place.'
def news_a():
    """A · NEWSROOM: split banner with a photo, page links, then one calm section per kind of story."""
    S.append(sec('banner', '6,6', [
        col(K('bn-a'), W6, [text(K('bn-k'), '<p>Media Centre</p>', 'tis-k'), heading(K('bn-h'), 'News &amp; Achievements', 'h1', 'tis-h ts-h1'),
                            text(K('bn-s'), f'<p class="ts-tag">Stories from our community</p><p>{NEWS_INTRO}</p>', 'ts-bn-t'),
                            buttons(K('bn-b'), [('Latest News', '#news', 'primary', False), ('Upcoming Events', '#events', 'outline', False)])], 'col-md-6', 'ts-bn-text'),
        col(K('bn-b2'), W6, [pic('bn-i', 'jubilee', 'ts-bn-photo mc-photo')], 'col-md-6', 'ts-bn-pic')],
        'tis-r-ts ts-banner-split tis-dark', bg='#17426f', pad=P(150, 120), label='A · Banner', center=True))
    S.append(chap([('news', 'News'), ('events', 'Events'), ('achievements', 'Achievements'), ('blog', 'Blog'), ('topics', 'Topics')]))
    S.append(sec('news', '12', [head(K('nw'), 'Latest News', 'What’s happening at T.I.S.', 'The newest stories from around the school.'),
        col(K('nw-c'), W12, [arts('nw-a', ['news'], 6, 3), more('nw-b', [('See All News', L['news'], 'primary')])], 'col-md-12', 'mc-list')],
        'tis-r-ts mc-s', pad=P(110, 100), label='A · News (Articles addon)'))
    S.append(sec('events', '5,7', [
        col(K('ev-a'), W5, [text(K('ev-k'), '<p>School Calendar</p>', 'tis-k'), heading(K('ev-h'), 'Upcoming events'),
                            text(K('ev-t'), '<p>Exams, breaks and school events for the weeks ahead, straight from the school calendar.</p>'),
                            more('ev-b', [('View All Events', L['events'], 'primary'), ('Academic Calendars', L['calendars'], 'outline')])], 'col-md-5', 'mc-ev-text'),
        col(K('ev-b2'), W7, [events_live('ev-l')], 'col-md-7', 'mc-ev-card')],
        'tis-r-ts mc-s tr-slant', bg='#eef4f0', pad=P(120, 110), label='A · Events (live school calendar)'))
    S.append(sec('achievements', '12', [head(K('ac'), 'Achievements', 'Celebrating our students', 'Awards, competitions and results our students and school are proud of.'),
        col(K('ac-c'), W12, [arts('ac-a', ['achievements'], 6, 3, 'mc-ach'), more('ac-b', [('See All Achievements', L['achievements'], 'primary')])], 'col-md-12', 'mc-list')],
        'tis-r-ts mc-s', pad=P(110, 100), label='A · Achievements (Articles addon)'))
    S.append(sec('blog', '12', [head(K('bl'), 'Blog', 'Ideas worth sharing', 'Lessons inspired by the talks at TEDx Thamer International Schools Youth.'),
        col(K('bl-c'), W12, [arts('bl-a', ['blog'], 3, 3, 'mc-dark-cards'), more('bl-b', [('Read the Blog', L['blog'], 'primary')])], 'col-md-12', 'mc-list')],
        'tis-r-ts mc-s mc-navy tis-dark', bg='#17426f', pad=P(110, 110), label='A · Blog (Articles addon)'))
    S.append(topics_follow('A'))

def news_b():
    """B · MAGAZINE: photo collage banner, the top story, then one Tab addon with News, Achievements, Blog and Events."""
    S.append(collage_banner('News &amp; Achievements', 'Stories from our community', NEWS_INTRO, ['jubilee', 'stem', 'spain'],
                            [('Read the Stories', '#stories', 'primary', False), ('Upcoming Events', '#events', 'outline', False)]))
    S.append(sec('top-story', '12', [head(K('ts'), 'Top Story', 'The latest from T.I.S.'),
        col(K('ts-c'), W12, [arts('ts-a', ['news', 'achievements'], 1, 1, 'mc-top', intro_limit=260)], 'col-md-12', 'mc-list')],
        'tis-r-ts mc-s', pad=P(110, 60), label='B · Top story (Articles addon)'))
    tab_items = []
    for k, t, sub, c, lab in (('news', 'News', 'School news', 'news', 'See All News'), ('achievements', 'Achievements', 'Our students', 'achievements', 'See All Achievements'),
                              ('blog', 'Blog', 'TEDx lessons', 'blog', 'Read the Blog')):
        tab_items.append({"title": t, "subtitle": sub, "image_or_icon": "icon", "icon": "", "item_visibility": True,
                          "content": [arts(f'tb-{k}', [c], 6, 3, a=False), more(f'tb-{k}-b', [(lab, L[k], 'primary')])]})
    tab_items.append({"title": "Events", "subtitle": "School calendar", "image_or_icon": "icon", "icon": "", "item_visibility": True,
                      "content": [events_live('tb-ev'), more('tb-ev-b', [('View All Events', L['events'], 'primary'), ('Academic Calendars', L['calendars'], 'outline')])]})
    t = native('tab', K('tb'), 'tr-tabs mc-tabs', style='pills', nav_position='nav-top', sp_tab_item=tab_items)
    S.append(sec('stories', '12', [head(K('st'), 'Browse', 'News, achievements, blog and events', 'Choose a tab to see the latest in each.'),
        col(K('st-c'), W12, [anim(t, 100)], 'col-md-12', 'mc-tabs-c')], 'tis-r-ts mc-s tr-slant', bg='#eef4f0', pad=P(120, 110), label='B · Tabs (Tab addon with Articles)'))
    S[-1]['settings']['id'] = 'stories'
    S.append(sec('events', '12', [col(K('ev-c'), W12, [text(K('ev-k'), '<p>School Calendar</p>', 'tis-k'), heading(K('ev-h'), 'Never miss a date'),
        text(K('ev-t'), '<p>Term dates, exams and breaks are kept up to date in the school calendar.</p>'),
        more('ev-b', [('View All Events', L['events'], 'primary'), ('Academic Calendars', L['calendars'], 'outline')])], 'col-md-12', 'mc-band')],
        'tis-r-ts mc-s mc-navy tis-dark', bg='#17426f', pad=P(100, 100), label='B · Events band'))
    S.append(topics_follow('B'))

def news_c():
    """C · BOARD: navy banner with four tiles, then a news board, a wall of achievements and the blog as a reading list."""
    tiles = [('fas fa-newspaper', 'News', '#news'), ('fas fa-calendar-days', 'Events', '#events'), ('fas fa-trophy', 'Achievements', '#achievements'), ('fas fa-lightbulb', 'Blog', '#blog')]
    S.append(sec('banner', '12', [col(K('bn-c'), W12, [text(K('bn-k'), '<p>Media Centre</p>', 'tis-k'), heading(K('bn-h'), 'News &amp; Achievements', 'h1', 'tis-h ts-h1'),
        text(K('bn-s'), f'<p class="ts-tag">Stories from our community</p><p>{NEWS_INTRO}</p>', 'ts-bn-t'),
        text(K('bn-t'), '<nav aria-label="Sections"><ul class="mc-tiles">' + ''.join(f'<li><a href="{u}"><i class="{ic}" aria-hidden="true"></i><span>{t}</span></a></li>' for ic, t, u in tiles) + '</ul></nav>', 'mc-tiles-w')],
        'col-md-12', 'mc-bn-c')], 'tis-r-ts mc-banner-c tis-dark', bg='#17426f', pad=P(170, 90), label='C · Banner with tiles'))
    S.append(sec('news', '8,4', [
        col(K('nw-a'), W8, [text(K('nw-k'), '<p>Latest News</p>', 'tis-k'), heading(K('nw-h'), 'What’s happening at T.I.S.'), arts('nw-l', ['news'], 4, 2),
                            more('nw-b', [('See All News', L['news'], 'primary')])], 'col-md-8', 'mc-list'),
        col(K('nw-b2'), W4, [anchor('ev-an', 'events'), text(K('ev-k'), '<p>School Calendar</p>', 'tis-k'), heading(K('ev-h'), 'Upcoming events', 'h3'), events_live('ev-l'),
                             more('ev-b', [('View All Events', L['events'], 'primary')])], 'col-md-4', 'mc-side')],
        'tis-r-ts mc-s mc-board', pad=P(110, 100), label='C · News board and events'))
    S.append(sec('achievements', '12', [head(K('ac'), 'Achievements', 'Wall of achievements', 'Awards, competitions and results our students and school are proud of.'),
        col(K('ac-c'), W12, [arts('ac-a', ['achievements'], 8, 4, 'mc-wall', intro=False), more('ac-b', [('See All Achievements', L['achievements'], 'primary')])], 'col-md-12', 'mc-list')],
        'tis-r-ts mc-s tr-slant', bg='#eef4f0', pad=P(120, 110), label='C · Achievements wall (Articles addon)'))
    S.append(sec('blog', '5,7', [
        col(K('bl-a'), W5, [text(K('bl-k'), '<p>Blog</p>', 'tis-k'), heading(K('bl-h'), 'Ideas worth sharing'),
                            text(K('bl-t'), '<p>Each post shares three lessons inspired by a talk given at TEDx Thamer International Schools Youth.</p>'),
                            pic('bl-i', 'tedx', 'mc-photo mc-photo-sm'), more('bl-b', [('Read the Blog', L['blog'], 'primary')])], 'col-md-5', 'mc-bl-text'),
        col(K('bl-b2'), W7, [arts('bl-l', ['blog'], 4, 1, 'mc-rows', intro_limit=110)], 'col-md-7', 'mc-list')],
        'tis-r-ts mc-s', pad=P(110, 100), label='C · Blog reading list (Articles addon)'))
    S.append(topics_follow('C'))

def topics_follow(d):
    return sec('topics', '6,6', [
        col(K('tp-a'), W6, [text(K('tp-k'), '<p>Topics</p>', 'tis-k'), heading(K('tp-h'), 'Browse by topic', 'h3'),
                            text(K('tp-t'), '<p>Every story is tagged, so you can find all the posts about a subject, a programme or an event.</p>'),
                            more('tp-b', [('Browse Topics', L['tags'], 'outline')])], 'col-md-6', 'mc-tp'),
        col(K('tp-b2'), W6, [text(K('fw-k'), '<p>Follow Us</p>', 'tis-k'), heading(K('fw-h'), '@thamerschools', 'h3'),
                             text(K('fw-t'), '<p>Daily moments from our classrooms, events and celebrations.</p>' + social_html('mc-soc mc-soc-sm', names=False), 'mc-follow')], 'col-md-6', 'mc-fw')],
        'tis-r-ts mc-s mc-topics', bg='#f4f6f9', pad=P(90, 90), label=f'{d} · Topics and follow us')

def collage_banner(title, tag, intro, pics, btns):
    return sec('banner', '6,6', [
        col(K('bn-a'), W6, [text(K('bn-k'), '<p>Media Centre</p>', 'tis-k'), heading(K('bn-h'), title, 'h1', 'tis-h ts-h1'),
                            text(K('bn-s'), f'<p class="ts-tag">{tag}</p><p>{intro}</p>', 'ts-bn-t'), buttons(K('bn-b'), btns)], 'col-md-6', 'ts-bn-text'),
        col(K('bn-b2'), W6, [pic(f'bn-i{i}', p, f'mc-cl mc-cl-{i}', a=False) for i, p in enumerate(pics)], 'col-md-6', 'mc-collage')],
        'tis-r-ts ts-banner-split mc-banner-cl tis-dark', bg='#17426f', pad=P(150, 130), label='Banner (photo collage)', center=True)

# ================================================================== PUBLICATIONS
PUB_INTRO = 'Our school emails, newsletters and yearbooks, gathered in one place.'
PUB = [('fas fa-envelope-open-text', 'Emails', 'Read the emails we send to our school community, on the T.I.S. Emails website.', L['emails'], 'Open Emails'),
       ('fas fa-newspaper', 'Newsletters', f'{NL_COUNT} newsletters in English and Arabic, from 2018 to 2021, ready to download.', '#newsletters', 'Browse Newsletters'),
       ('fas fa-book-open', 'Yearbooks', 'Our yearbooks are for the T.I.S. community: sign in with your school account to view them.', L['yearbooks'], 'View Yearbooks')]
def pub_cards(prefix, cls):
    return [col(K(f'{prefix}{i}'), W4, [feature(K(f'{prefix}f{i}'), t, u, icon=ic, body=f'<p>{b}</p>', cls=cls, pos='before', btn=bt,
                                                new_tab=u.startswith('http'), delay=90 * i)], 'col-md-4') for i, (ic, t, b, u, bt) in enumerate(PUB)]
def yb_band(label, bg='#17426f'):
    return sec('yearbooks', '8,4', [
        col(K('yb-a'), W8, [text(K('yb-k'), '<p>Yearbooks</p>', 'tis-k'), heading(K('yb-h'), 'Memories from every school year'),
                            text(K('yb-t'), '<p>Our yearbooks are shared with the T.I.S. community only. Sign in with your school account to view and download them.</p>')], 'col-md-8'),
        col(K('yb-b'), W4, [text(K('yb-i'), '<p class="mc-lock"><i class="fas fa-lock" aria-hidden="true"></i><span>Sign-in required</span></p>', 'mc-lock-w', a=False),
                            more('yb-bt', [('View Yearbooks', L['yearbooks'], 'primary')])], 'col-md-4', 'mc-yb-act')],
        'tis-r-ts mc-s mc-navy tis-dark', bg=bg, pad=P(100, 100), label=label, center=True)
def emails_band(label, bg='#eef4f0', slant=True):
    return sec('emails', '7,5', [
        col(K('em-a'), W7, [text(K('em-k'), '<p>Emails</p>', 'tis-k'), heading(K('em-h'), 'Our emails, all in one place'),
                            text(K('em-t'), '<p>Missed an email from the school? Find the emails we send to our community on the T.I.S. Emails website.</p>'),
                            more('em-b', [('Open Emails', L['emails'], 'primary')])], 'col-md-7'),
        col(K('em-b2'), W5, [text(K('em-v'), '<div class="mc-mail" aria-hidden="true"><span class="mc-mail-bar"><i></i><i></i><i></i></span>'
                                             '<p><b>From:</b> Thamer International Schools</p><p><b>To:</b> Our school community</p><span class="mc-mail-l"></span><span class="mc-mail-l"></span><span class="mc-mail-l s"></span>'
                                             '<span class="mc-mail-ic"><i class="fas fa-envelope-open-text"></i></span></div>', 'mc-mail-w', a=False)], 'col-md-5')],
        'tis-r-ts mc-s' + (' tr-slant' if slant else ''), bg=bg, pad=P(120, 110), label=label, center=True)

def pub_a():
    """A · SHELF: split banner, three cards, the newsletters in a Tab addon by school year, then Emails and Yearbooks."""
    S.append(sec('banner', '6,6', [
        col(K('bn-a'), W6, [text(K('bn-k'), '<p>Media Centre</p>', 'tis-k'), heading(K('bn-h'), 'Publications', 'h1', 'tis-h ts-h1'),
                            text(K('bn-s'), f'<p class="ts-tag">Read, download and remember</p><p>{PUB_INTRO}</p>', 'ts-bn-t'),
                            buttons(K('bn-b'), [('Browse Newsletters', '#newsletters', 'primary', False), ('Open Emails', L['emails'], 'outline', True)])], 'col-md-6', 'ts-bn-text'),
        col(K('bn-b2'), W6, [pic('bn-i', 'jubilee3', 'ts-bn-photo mc-photo')], 'col-md-6', 'ts-bn-pic')],
        'tis-r-ts ts-banner-split tis-dark', bg='#17426f', pad=P(150, 120), label='A · Banner', center=True))
    S.append(sec('at-a-glance', '4,4,4', pub_cards('pc', 'ts-card mc-pcard'), 'tis-r-ts mc-s mc-pcards', pad=P(100, 70), label='A · Three cards (Feature addons)'))
    t = native('tab', K('nl-t'), 'tr-tabs mc-tabs', style='pills', nav_position='nav-top',
               sp_tab_item=[{"title": y, "subtitle": f'{sum(1 for x in NLS if x["year"] == y)} issues', "image_or_icon": "icon", "icon": "", "item_visibility": True,
                             "content": inner(K(f'nl-t{i}'), nl_rows([x for x in NLS if x['year'] == y]))} for i, y in enumerate(YEARS)])
    S.append(sec('newsletters', '12', [head(K('nl'), 'Newsletters', 'Newsletter archive', 'Choose a school year, then select a newsletter to download it (PDF).'),
        col(K('nl-c'), W12, [anim(t, 100)], 'col-md-12', 'mc-tabs-c')], 'tis-r-ts mc-s tr-slant', bg='#eef4f0', pad=P(120, 110), label='A · Newsletters (Tab addon by year)'))
    S.append(emails_band('A · Emails', bg=None, slant=False))
    S.append(yb_band('A · Yearbooks'))

def pub_b():
    """B · ARCHIVE: collage banner, Emails and Yearbooks as two large photo cards, the newsletters in an Accordion by year."""
    S.append(collage_banner('Publications', 'Read, download and remember', PUB_INTRO, ['jubilee3', 'jubilee5', 'alumni'],
                            [('Browse Newsletters', '#newsletters', 'primary', False), ('View Yearbooks', L['yearbooks'], 'outline', False)]))
    big = [('emails', 'jubilee5', 'Emails', 'Read the emails we send to our school community, on the T.I.S. Emails website.', L['emails'], 'Open Emails'),
           ('yearbooks', 'alumni', 'Yearbooks', 'Memories from every school year, for the T.I.S. community. Sign in with your school account to view them.', L['yearbooks'], 'View Yearbooks')]
    cols = []
    for i, (k, p, t, b, u, bt) in enumerate(big):
        src, alt = PH[p]
        cols.append(col(K(f'bg{i}'), W6, [feature(K(f'bg-f{i}'), t, u, img=src, alt=alt, body=f'<p>{b}</p>', cls='ts-card mc-bigcard', pos='after', btn=bt,
                                                  new_tab=u.startswith('http'), delay=90 * i)], 'col-md-6'))
    S.append(sec('emails-and-yearbooks', '6,6', cols, 'tis-r-ts mc-s mc-big', pad=P(110, 90), label='B · Emails and Yearbooks (Feature addons with photos)'))
    acc = accordion(K('nl-acc'), [(f'{y} · {sum(1 for x in NLS if x["year"] == y)} newsletters', nl_rows([x for x in NLS if x['year'] == y])) for y in YEARS], 'tr-acc ts-acc mc-acc')
    S.append(sec('newsletters', '4,8', [
        col(K('nl-a'), W4, [text(K('nl-k'), '<p>Newsletters</p>', 'tis-k'), heading(K('nl-h'), 'Newsletter archive'),
                            text(K('nl-t'), f'<p>{NL_COUNT} newsletters in English and Arabic. Open a school year, then select a newsletter to download it.</p>'
                                            '<ul class="mc-legend"><li><span class="mc-lang mc-en">English</span></li><li><span class="mc-lang mc-ar">Arabic</span></li></ul>')], 'col-md-4', 'mc-sticky'),
        col(K('nl-b'), W8, [anim(acc, 100)], 'col-md-8')], 'tis-r-ts mc-s tr-slant', bg='#eef4f0', pad=P(120, 110), label='B · Newsletters (Accordion addon by year)'))
    S.append(sec('stay-informed', '12', [col(K('si-c'), W12, [text(K('si-k'), '<p>Stay Informed</p>', 'tis-k'), heading(K('si-h'), 'Follow @thamerschools for the latest'),
        text(K('si-s'), social_html('mc-soc'), 'mc-follow')], 'col-md-12', 'mc-band')], 'tis-r-ts mc-s mc-navy tis-dark', bg='#17426f', pad=P(100, 100), label='B · Follow us'))

def pub_c():
    """C · COVERS: navy banner with three tiles, then every newsletter as a cover, filtered by language with a Tab addon."""
    S.append(sec('banner', '12', [col(K('bn-c'), W12, [text(K('bn-k'), '<p>Media Centre</p>', 'tis-k'), heading(K('bn-h'), 'Publications', 'h1', 'tis-h ts-h1'),
        text(K('bn-s'), f'<p class="ts-tag">Read, download and remember</p><p>{PUB_INTRO}</p>', 'ts-bn-t')], 'col-md-12', 'mc-bn-c')],
        'tis-r-ts mc-banner-c tis-dark', bg='#17426f', pad=P(170, 150), label='C · Banner'))
    S.append(sec('at-a-glance', '4,4,4', pub_cards('pc', 'ts-card mc-pcard mc-lift'), 'tis-r-ts mc-s mc-pcards mc-overlap', pad=P(0, 80), label='C · Three cards over the banner'))
    tabs_ = [('All', NLS), ('English', [x for x in NLS if x['lang'] == 'English']), ('Arabic', [x for x in NLS if x['lang'] == 'Arabic'])]
    t = native('tab', K('nl-t'), 'tr-tabs mc-tabs', style='pills', nav_position='nav-top',
               sp_tab_item=[{"title": n, "subtitle": f'{len(xs)} issues', "image_or_icon": "icon", "icon": "", "item_visibility": True,
                             "content": inner(K(f'nl-t{i}'), nl_covers(xs))} for i, (n, xs) in enumerate(tabs_)])
    S.append(sec('newsletters', '12', [head(K('nl'), 'Newsletters', 'Every issue, one click away', 'Select a cover to download the newsletter (PDF).'),
        col(K('nl-c'), W12, [anim(t, 100)], 'col-md-12', 'mc-tabs-c')], 'tis-r-ts mc-s tr-slant', bg='#eef4f0', pad=P(120, 110), label='C · Newsletter covers (Tab addon by language)'))
    S.append(emails_band('C · Emails', bg=None, slant=False))
    S.append(yb_band('C · Yearbooks'))

# ================================================================== MEDIA GALLERY
GAL_INTRO = 'Photos and videos from life at T.I.S., and every official T.I.S. account in one place.'
def posts_sec(label, bg=None, slant=False, headline='Latest posts'):
    return sec('posts', '12', [head(K('po'), 'Posts', headline, 'Recent photos from our Instagram account.'),
        col(K('po-c'), W12, [raw(K('po-r'), POSTS, 'mc-feed mc-posts'), more('po-b', [('Follow on Instagram', SOC[2][2], 'primary')])], 'col-md-12', 'mc-list')],
        'tis-r-ts mc-s' + (' tr-slant' if slant else ''), bg=bg, pad=P(110, 100), label=label)
def videos_sec(label, bg=None, slant=False, headline='Watch our videos'):
    return sec('videos', '12', [head(K('vi'), 'Videos', headline, 'The latest videos from the T.I.S. YouTube channel.'),
        col(K('vi-c'), W12, [raw(K('vi-r'), VIDEOS, 'mc-feed mc-videos'), more('vi-b', [('Subscribe on YouTube', SOC[6][2], 'primary')])], 'col-md-12', 'mc-list')],
        'tis-r-ts mc-s' + (' tr-slant' if slant else ''), bg=bg, pad=P(110, 100), label=label)

def gal_a():
    """A · STAGE: split banner with the TEDx stage, a strip of social icons, then Posts and Videos."""
    S.append(sec('banner', '6,6', [
        col(K('bn-a'), W6, [text(K('bn-k'), '<p>Media Centre</p>', 'tis-k'), heading(K('bn-h'), 'Media Gallery', 'h1', 'tis-h ts-h1'),
                            text(K('bn-s'), f'<p class="ts-tag">Life at T.I.S. in pictures</p><p>{GAL_INTRO}</p>', 'ts-bn-t'),
                            buttons(K('bn-b'), [('See Posts', '#posts', 'primary', False), ('Watch Videos', '#videos', 'outline', False)])], 'col-md-6', 'ts-bn-text'),
        col(K('bn-b2'), W6, [pic('bn-i', 'tedx', 'ts-bn-photo mc-photo')], 'col-md-6', 'ts-bn-pic')],
        'tis-r-ts ts-banner-split tis-dark', bg='#17426f', pad=P(150, 120), label='A · Banner', center=True))
    S.append(sec('follow-us', '12', [col(K('fw-c'), W12, [text(K('fw-k'), '<p>Official Pages</p>', 'tis-k'), heading(K('fw-h'), 'Follow @thamerschools', 'h2'),
        text(K('fw-s'), social_html('mc-soc mc-soc-lg'), 'mc-follow')], 'col-md-12', 'mc-band mc-band-light')],
        'tis-r-ts mc-s', pad=P(90, 60), label='A · Official pages (social icons)'))
    S.append(posts_sec('A · Posts (Instagram gallery)', bg='#eef4f0', slant=True))
    S.append(videos_sec('A · Videos (YouTube channel)'))

def gal_b():
    """B · STUDIO: collage banner, one Tab addon with Posts and Videos, the official pages as a side card."""
    S.append(collage_banner('Media Gallery', 'Life at T.I.S. in pictures', GAL_INTRO, ['tedx', 'sport', 'video'],
                            [('Open the Gallery', '#gallery', 'primary', False), ('Follow Us', '#follow-us', 'outline', False)]))
    t = native('tab', K('gl-t'), 'tr-tabs mc-tabs', style='pills', nav_position='nav-top', sp_tab_item=[
        {"title": "Posts", "subtitle": "Instagram", "image_or_icon": "icon", "icon": "", "item_visibility": True,
         "content": [raw(K('gl-p'), POSTS, 'mc-feed mc-posts'), more('gl-pb', [('Follow on Instagram', SOC[2][2], 'primary')])]},
        {"title": "Videos", "subtitle": "YouTube", "image_or_icon": "icon", "icon": "", "item_visibility": True,
         "content": [raw(K('gl-v'), VIDEOS, 'mc-feed mc-videos'), more('gl-vb', [('Subscribe on YouTube', SOC[6][2], 'primary')])]}])
    S.append(sec('gallery', '9,3', [
        col(K('gl-a'), W9, [text(K('gl-k'), '<p>Gallery</p>', 'tis-k'), heading(K('gl-h'), 'Posts and videos'), anim(t, 100)], 'col-md-9', 'mc-tabs-c'),
        col(K('gl-b'), W3r, [anchor('fw-an', 'follow-us'), text(K('fw-k'), '<p>Official Pages</p>', 'tis-k'), heading(K('fw-h'), 'Follow us', 'h3'),
                             text(K('fw-s'), social_html('mc-soc mc-soc-list'), 'mc-follow')], 'col-md-3', 'mc-side mc-sticky')],
        'tis-r-ts mc-s', pad=P(110, 110), label='B · Gallery (Tab addon) and official pages'))
    S.append(sec('share', '12', [col(K('sh-c'), W12, [text(K('sh-k'), '<p>Stay Connected</p>', 'tis-k'), heading(K('sh-h'), 'More stories every week'),
        text(K('sh-t'), '<p>Read the latest school news and our students’ achievements in News &amp; Achievements.</p>'),
        more('sh-b', [('News &amp; Achievements', L['news'], 'primary'), ('Publications', L['newsletters'], 'outline')])], 'col-md-12', 'mc-band')],
        'tis-r-ts mc-s mc-navy tis-dark', bg='#17426f', pad=P(100, 100), label='B · Stay connected'))

def gal_c():
    """C · APPS: navy banner with the official pages as app tiles, then Videos first and Posts after."""
    S.append(sec('banner', '12', [col(K('bn-c'), W12, [text(K('bn-k'), '<p>Media Centre</p>', 'tis-k'), heading(K('bn-h'), 'Media Gallery', 'h1', 'tis-h ts-h1'),
        text(K('bn-s'), f'<p class="ts-tag">Life at T.I.S. in pictures</p><p>{GAL_INTRO}</p>', 'ts-bn-t'),
        text(K('bn-a'), '<nav aria-label="Official T.I.S. pages">' + social_tiles() + '</nav>', 'mc-apps-w')], 'col-md-12', 'mc-bn-c')],
        'tis-r-ts mc-banner-c tis-dark', bg='#17426f', pad=P(170, 110), label='C · Banner with official pages'))
    S[-1]['settings']['id'] = 'follow-us'
    S.append(videos_sec('C · Videos (YouTube channel)', headline='Featured videos'))
    S.append(posts_sec('C · Posts (Instagram gallery)', bg='#eef4f0', slant=True, headline='Moments from our community'))
    S.append(sec('share', '6,6', [
        col(K('sh-a'), W6, [pic('sh-i', 'sport', 'mc-photo')], 'col-md-6'),
        col(K('sh-b'), W6, [text(K('sh-k'), '<p>Stay Connected</p>', 'tis-k'), heading(K('sh-h'), 'More stories every week'),
                            text(K('sh-t'), '<p>Read the latest school news and our students’ achievements in News &amp; Achievements.</p>'),
                            more('sh-bt', [('News &amp; Achievements', L['news'], 'primary'), ('Publications', L['newsletters'], 'outline')])], 'col-md-6')],
        'tis-r-ts mc-s', pad=P(110, 110), label='C · Stay connected', center=True))

{('news', 'a'): news_a, ('news', 'b'): news_b, ('news', 'c'): news_c,
 ('publications', 'a'): pub_a, ('publications', 'b'): pub_b, ('publications', 'c'): pub_c,
 ('gallery', 'a'): gal_a, ('gallery', 'b'): gal_b, ('gallery', 'c'): gal_c}[(PAGE, DESIGN)]()
for s_ in S:
    if s_.get('id') in NAMES and not s_['settings'].get('id'): s_['settings']['id'] = NAMES[s_['id']]
out = W + f'../out/mm{PAGE[0]}{DESIGN}'; os.makedirs(out, exist_ok=True)
finish(out, ['v6.css', 'vr.css', 'v13.css', 'v14.css', 'v15.css', 'mm.css'])
