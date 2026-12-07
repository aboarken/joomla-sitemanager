# T.I.S. homepage redesign, version 3 ("Campus collage"): notes for `tis-homepage-redesign.json`

Version 3 keeps the Admin Portal palette and building blocks from version 2, but the layout is new. It is photo-led, and many elements deliberately break out of their frames. Photos overlap section edges, bleed to the edge of the screen, or hang into the next section. It uses 32 photos from the tis.edu.sa media library, against 13 in version 2. On this page only, the Helix header becomes almost transparent.

The JSON has not been imported or rendered in Joomla. Import it into a **copy** of the homepage first. `tis-homepage-preview.html` is a close approximation built from the same JSON. Its header is a stand-in for the Helix header, styled by the same page CSS.

## What is different from version 2
| | Version 2 | Version 3 |
|---|---|---|
| Header | Unchanged navy bar | Almost transparent over the hero; frosted, semi-transparent navy once it sticks (page CSS only) |
| Hero | Video on the right half, quick bar inside the hero | Full-screen video; a tilted three-photo stack and a white quick-access dock both hang over the next section |
| Who We Are | Two photo carousels | A collage of overlapping photos that spills past its column to the screen edge, plus a gold "25+ years" badge |
| Between sections | Straight edges | Two crossing ribbons (green and gold) with a slow marquee, cutting across the section boundary |
| Journey | Dotted timeline | Navy band; tall photo cards that scroll sideways and bleed off the right edge. Outlined stage numbers sit over the photo tops, and text cards overlap the photo bottoms |
| Facilities | Not shown | New **Our Campus** mosaic: library, computer labs, technology, gymnasiums, science labs and courts. Bleeds to the left edge; labels hang off each tile |
| Why Choose | Navy band with counters | A photo bleeding to the left edge, a second tilted photo, and a navy figures panel overlapping the photo |
| Programmes | Card row in its own section | Cards pulled up over the bottom of the Why section |
| Student life | Expanding panels | **Moments**: overlapping, tilted polaroids of recent news photos, wider than the page |
| Hub | Outlined cards | Each card's photo pops out above the card's top edge |
| Admissions | Two columns side by side | The enquiry card overlaps the video, and a tilted photo hangs below it |

## How it is built
Same method as version 2:
- **Text Block** addons hold simple structured HTML, styled by one page stylesheet in the page's CSS field.
- **Articles** and **Modal** are kept from your export, with their original IDs.
- Two **Raw HTML** addons hold the hero video and a small page script. No libraries are added.
- Body rules are scoped to sections whose class starts with `tis-r-`.

Every break-out effect is CSS only: negative margins, absolute positioning, `margin: calc(50% - 50vw)` bleeds, and rotations.

- **Stacking:** SP Page Builder puts every section on its own layer (`#sp-page-builder .sppb-section{z-index:1}`). The sections that overhang the next one, the hero and the ribbons, are therefore raised with an `#sp-page-builder`-level rule. This is reproduced in the preview.
- **No sideways scrolling:** the page uses `.page-content{overflow-x:clip}`, so the bleeds never create a horizontal scrollbar. The journey and moments rows scroll on purpose, inside their own strips.

### Header (deliberate exception, requested by the school)
The brief said not to touch the header. You asked for it to be almost transparent, so a block of **page CSS** does this. It loads on the homepage only. The template, its settings and every other page are unchanged.
- **At the top of the page:** `#sp-header` is positioned over the hero with a light navy gradient (55% → 18%). The thin white hairline is kept.
- **When Helix adds `.header-sticky` on scroll:** the header becomes 82% navy with a 14 px backdrop blur. Browsers without blur support get 96% navy.
- **No jump on scroll:** the template's 60 px `padding-top` on `#sp-main-body` is removed for this page, so the content does not shift when the header sticks. The hero has 60 px of top space so the menu never covers the content.
- **Menu text contrast:** the hero overlay darkens its top 180 px so white menu text stays readable over the video.

To undo the header change, delete the block marked `HEADER` at the top of the page CSS.

## Page structure (11 sections)
1. Hero, with dock and photo stack (overhang)
2. Who We Are (collage)
3. Crossing ribbons
4. Our Educational Journey
5. Our Campus
6. Why Choose T.I.S.
7. Academic Programmes
8. Moments
9. News and accreditations
10. Quick Access Hub
11. Admissions and contact

There is one H1, in the hero. Every section title is an H2, and every card title is an H3.

## Photos
All photos load from paths on www.tis.edu.sa, and every one was checked (HTTP 200).
- `images/about/about-41` to `about-61`: the facilities photos, used for 18 of the images.
- `images/multimedia/news/*`: 6 news photos.
- `images/old/Academics/student-council.jpg`.
- From your export: `images/home/slide-21`, `22`, `26`, `27`, `home-3` and `home-4`.
- `images/home/icon-*`: the four accreditation logos.

**Departure from the original brief.** The brief said to use only images from the export. You asked for the photos now on tis.edu.sa, so version 3 uses the site's media library. I wrote the alt texts after looking at each photo.

## Action needed before go-live
| Type | Item | Where | Action |
|---|---|---|---|
| Addon to confirm | **Raw HTML** (`raw_html`) is not in your export. The JSON uses the setting name `html`, written from memory of the addon's format | Hero video, page script | After import, open both Raw HTML addons. If either is empty, paste in its content from the JSON. |
| Header | The transparent header has only been tested on the stand-in header in the preview, not on the live Helix header. The selectors (`#sp-header`, `.header-sticky`, `#sp-main-body`) were taken from the live page's HTML | Page CSS | After import, check at the top of the page and after scrolling, on desktop and mobile. Also check the dropdowns and the off-canvas menu. |
| Photo weight | The facilities photos are 1500 px JPEGs. All are lazy-loaded, except the three in the hero stack, which load straight away because they are above the fold | Throughout | Ideally save 900 px WebP copies and swap the paths. |
| Video file | The showreel (9.1 MB) loads from `admin.tis.edu.sa/files/other/2024-2025/showreel-web-light.mp4` | Hero | Copy it to the main site and update the URL. Visitors with Data Saver or reduced motion see the poster photo instead. |
| Moments links | All six polaroids link to the News page. I could not reliably match each photo to its article | Moments | Optionally point each one at its own article. |
| Consent | Photos of students now appear on the homepage | Throughout | Confirm consent for homepage use. |
| Content approval | Short new captions: campus labels, polaroid captions, the "25+ years of experience" badge, and the programmes intro card | Campus, Moments, Who We Are, Programmes | Approve. |
| Links not checked | portal, bookings, surveys, emails, Outlook, Teams, OneDrive, Qubits, Clever, MyMaths, MyiMaths, Kerboodle, NWEA, wa.me (blocked from my environment) | Dock, hub, contact | Click through once. |
| Link behind login | School Handbooks redirects to Microsoft sign-in | Hub – Parents | Confirm, or remove. |
| Arabic | Not produced | – | Separate page if needed. |

## Validation
| Check | Result |
|---|---|
| JSON parses; same top-level keys; SEO, title and language untouched | Pass |
| 58 section / column / addon IDs, all unique (4 original export IDs kept: Articles, Modal and two Text Blocks) | Pass |
| Addon types: `text_block`, `articles` and `modal` are in the export; `raw_html` is not (flagged above) | Flagged |
| 33 image paths and 31 tis.edu.sa page links checked live | Pass (all HTTP 200, no redirects) |
| One H1; no skipped heading levels (H1 → H2 → H3) | Pass |
| 32 images, all with alt text; 23 new-tab links, all with `rel="noopener"` and a hidden "(opens in a new tab)" label | Pass |
| Hero images not lazy-loaded (3 eager); all others lazy (29) | Pass |
| Contrast (WCAG AA) | Pass. Gold on navy 6.3, white on green ribbon 6.6, navy on gold badge 6.3, green on pale green 5.95, body text on pale green 5.9, navy on white 10.3 |
| Touch targets of 44 px or more on buttons, dock links, tile labels, captions and list links | Applied |
| Reduced motion: no video autoplay, no marquee, no counters and no reveal animation; the duplicated marquee text is not added | Applied |
| Marquee duplicate copy hidden from screen readers (`aria-hidden`); decorative outline words use `content: "…" / ""` | Applied |
| Preview at 1440, 820 and 390 px: no horizontal page overflow, no script errors | Pass (preview only) |
| Header transparent at the top and frosted when sticky | Pass in preview only; not tested on Helix |
| Import into SP Page Builder | Not performed |
