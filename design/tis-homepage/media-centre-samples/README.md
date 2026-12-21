# Media Centre – design samples

Three SP Page Builder designs for each of the three planned Media Centre pages (they replace the Multimedia menu).
Built with native addons only (Articles, Tabs, Accordion, Feature, Button Group, Text, Heading, Image, Raw HTML).
They are not in any menu; the live Multimedia menu and footer are unchanged.

| Page | A | B | C |
|---|---|---|---|
| News & Achievements (News, Events, Achievements, Blog) | 205 Newsroom | 206 Magazine (tabs) | 207 Board |
| Publications (Emails, Newsletters, Yearbooks) | 208 Shelf (year tabs) | 209 Archive (year accordion) | 210 Covers |
| Media Gallery (Posts, Videos, official pages) | 211 Stage | 212 Studio (tabs + side card) | 213 Apps |

Preview: `https://www.tis.edu.sa/?option=com_sppagebuilder&view=page&id=<id>&preview=1`

- `source/mm_build.py <news|publications|gallery> <a|b|c>` builds `content.json` and `page.css` (needs the v13 builder and v6/vr/v13/v14/v15 CSS).
- `source/mm_deploy.py` creates or updates the sample page.
- `source/mm.css` holds the Media Centre styles.
- `screenshots/` has the desktop (1536px) and phone (390px) views.
