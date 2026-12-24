# Academics – design samples

Four SP Page Builder designs for each of the four planned Academics pages. These four pages replace the current Academics submenus:

- **Curriculum**: Primary KG1–5, Lower Secondary 6–8 and Upper Secondary 9–12.
- **Examinations**: British Programme, American Programme, MAP and DELF.
- **Student Life**: Curricular Activities and Student Council.
- **Academic Resources**: Homework Policy, Handbooks, Agendas & Notifications, Academic Calendars, Stories and Software.

The samples use native addons only: Tabs, Accordion, Timeline, Feature, Button Group, Text, Heading, Image and Raw HTML. They are not in any menu, and the live Academics pages and menu are unchanged.

| Page | A | B | C | D |
|---|---|---|---|---|
| Curriculum | 214 Journey | 215 Tabs | 216 Pathways | 226 Policies style |
| Examinations | 217 Guide | 218 At a glance | 219 By programme | 227 Policies style |
| Student Life | 220 Showcase | 221 Tabs | 222 Timeline | 228 Policies style |
| Academic Resources | 223 Hub | 224 Library | 225 Toolkit | 229 Policies style |

The D samples follow the layout of the School Policies page (/about/school-policies). Each has a photo banner, page links and four Feature cards. Numbered photo-and-text sections follow, each with a "Good to know" note and a "More details" Accordion. A quote band, numbered cards and the Join Our Community band complete the page.

Preview: `https://www.tis.edu.sa/?option=com_sppagebuilder&view=page&id=<id>&preview=1`

Each sample has a "Sample switcher" bar at the top. Remove it before a design goes live.

## Files

- `source/ac_data.py`: all the existing Academics text, links, files and photos (from articles 186–194, 220–222 and the menu).
- `source/ac_build.py <curriculum|exams|life|resources> <a|b|c|d>`: builds `content.json` and `page.css`. It needs the v13 and Media Centre builders and the v6/vr/v13/v14/v15/mm CSS.
- `source/ac_deploy.py`: creates or updates the sample page.
- `source/ac.css`: the Academics styles.
- `screenshots/`: the desktop (1536px) and phone (390px) views.

## Examinations D, second layout (page 227)

`source/ex2_build.py` + `source/ex2.css` rebuild the exam sections of page 227 with each fact stated once: At a Glance
cards at the top, then Cambridge Checkpoint, IGCSEs and A Levels, SAT, MAP Growth and DELF, each with its own layout.
The page-links bar, programme cards, quote band and repeated "Who / When" lists are gone. Page 231 keeps the first D layout.

## Academic Resources D copy (page 233)

`source/cal233.py` removes the Academic Calendars section and links to `/academics/downloads/calendars` (which holds all
14 calendars) instead, with a button in Online learning resources. That section takes the removed one's white background and number 05.

### Second layout (page 233)

`source/res2_build.py` + `source/res2.css` replace the alternating photo/text rows with full-width sections: six resource cards with
buttons, the policy under one wide photo, three role cards with a tips strip, a reading band, and a five-column time chart.
Page 229 keeps the first D layout.

## Curriculum D (page 226)

`source/rm226.py` removes the four stage cards under the banner. `source/swap226.py` replaces the numbered "character" cards with page 216's icon cards (light green background). Page 230 keeps the numbered cards.
`source/path226.py` replaces page 226's separate British and American sections with page 214's side-by-side pathways (light green);
the character section below it is white.
`source/sp226.py` tightens the space above and below the character section.

## Academic Resources links page (page 229)

`source/lk229_build.py` + `source/lk229.css` turn page 229 into a links page: Academic Calendars with a photo, a separate Homework Policy section with the daily times, and four
school-account links (Handbooks, Agendas & Notifications, Stories, Software). The full homework text stays on the live policy page and page 233.

## Student Life (page 232)

`source/el232_build.py` + `source/el232.css` rebuild the Elections section as a vertical timeline (three stages, each with its result).
Not in use: the user asked to reverse it, so the page has its earlier Elections section again.

`source/life2_build.py` + `source/life2.css` (not in use: undone at the user's request) replace the alternating photo/text rows on page 232 with full-width sections:
Co-curricular (three photos), Clubs (wide photo with two cards) and School Trips (navy photo band). The repeated quote band is removed.

`source/short232.py` (not in use: undone at the user's request) shortens the Elections text on page 232; the design is unchanged.

`source/life3_build.py` + `source/life3.css` (in use) give page 232 a compact layout: Activities, Clubs and Trips, Student Council with elections. Each topic appears once, with shorter text.

## Curriculum (page 226)

`source/cur3_build.py` + `source/cur3.css` (in use) give page 226 a minimalist layout: Stages, Senior Pathways, Character. Each fact appears once.

`source/pics227.py` + `source/pics227.css` (not in use: undone at the user's request) replace the Cambridge logos and section photos on page 227 with one school photo per exam (`images/academics/exams-*.jpg` on www).

`source/bar227.py` (in use) replaces the At a Glance squares on page 227 with the page-links bar from School Policies.

`source/ig227.py` (in use) changes the IGCSEs and A Levels photo on page 227 to `images/academics/exams-cambridge-achievers.jpg`.

`source/cur4_build.py` + `source/cur4.css` (in use, on top of `cur3_build.py`) add the links bar and fuller sections to page 226.

`source/cur5_build.py` + `source/cur5.css` (in use, on top of `cur4_build.py`) split page 226 into Lower Primary, Upper Primary, Middle and Senior School.

`source/dots.py` + `source/dots.css` (in use on pages 227, 229 and 232; removed from 226 at the user's request) add gold dots behind the photos.

`source/nochar226.py` (in use, after `cur5_build.py`) takes Character out of the links bar on page 226.

`source/nobar226.py` (in use, after `nochar226.py`) takes the whole links bar out of page 226.

`source/photos226.py` + `source/photos226.css` (not in use: undone at the user's request) add photos to the pathway cards and the character section of page 226.

After saving a page, clear only the page cache (`cache_clear` with `group: page`). Clearing every group also deletes the cached language files, and a visitor who opens a page while Joomla rewrites them can get a 500 error.

`source/cards226.py` + `source/cards226.css` show Our Schools on page 226 as four photo cards (on the test page since backup 2043).
