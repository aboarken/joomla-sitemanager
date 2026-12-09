# T.I.S. homepage redesign, version 4: notes for `tis-homepage-redesign.json`

Version 4 is version 3 revised to the school's feedback. The JSON has not been imported or rendered in Joomla. Import it into a **copy** of the homepage first. `tis-homepage-preview.html` is a close approximation built from the same JSON. Its header is a stand-in for the Helix header, styled by the same page CSS.

## Changes requested and made
| Feedback | What changed |
|---|---|
| Remove the images above the video | The hero photo stack is gone; the hero is now the video, the H1 and the buttons. |
| Quick links like admin.tis.edu.sa | Rebuilt as the Admin Portal's strip: a hairline across the screen, five columns with thin dividers, large gold icons and white labels, and a lift plus gold underline on hover. Seven links, each with a gold icon beside its label: Microsoft 365, Schools' Portal, Admissions (the admission policy page), Calendars, News, Events and Contact Us. They sit in one row on wide screens (1200 px and up), two rows (4 + 3) on laptops and tablets, and two columns on phones with Microsoft 365 across the top. |
| Who We Are: more organised images | An aligned grid: one tall photo and two stacked photos, with equal gaps, no rotation, and the gold "25+ years" badge where they meet. |
| Moving slider: green background | One solid green ribbon with gold stars (the gold ribbon is removed). |
| Journey slider: move left, full screen | The card row now runs the full width of the screen from the left edge. On wide screens all four stages fit, and the arrows only appear when the row is too wide to fit. |
| Remove Our Campus | Removed. |
| Remove Life at T.I.S. (Moments from our school year) | Removed, with its six news-photo polaroids. |
| Why Choose T.I.S.: use the version 3 design | Restored from version 3. A football photo bleeds to the left edge, a framed Student Council photo overlaps it, and the navy figures panel (25+, 15,000+, 50+, 450+, with counters that animate) overlaps from the right. The programme cards are pulled up over the foot of the section, as in version 3. |
| News and achievements: keep; add about 10 accreditation logos, moving | News is unchanged. A moving strip of **9** accreditation logos now ends the section. |
| Remove Quick Access Hub | Removed. Its parent links moved into the new Parents section; the staff and student platforms remain reachable from the site menu. |
| Admissions: image slider on the left, keep the right | The left side is now a photo slideshow (5 photos, fading) with arrows, position markers, a caption and a pause button. The right card is unchanged. |
| Something creative for parents | New **For Parents** section (below). |

## For Parents (new)
On the left are three large tabs: **Joining T.I.S.**, **Day to day** and **Support and contact**. On the right, a phone shows the chosen tab's links as app tiles. The phone has a live Riyadh clock, the school logo, and a "Chat with us on WhatsApp" button. It tilts slightly and overhangs the top of the section, with a framed photo behind it.
- **Joining T.I.S.:** Admission Policy, Make an Enquiry, Tuition Fees, Transportation.
- **Day to day:** Schools' Portal, Agendas and Notifications, Academic Calendar, School Handbooks.
- **Support and contact:** Student Support, WhatsApp, Send a Message, Our Core Values.

It is accessible. The tabs follow the WAI-ARIA tabs pattern, and the arrow keys, Home and End work. Without JavaScript, the three groups show as three cards with every link visible.

## Accreditation logos
The site has no separate logo files, so the strip uses the existing banner `images/about/accreditation.jpg`. Each card shows just one logo from that image (CSS cropping), so no new files are needed.

The banner contains **9** logos:
- Pearson Edexcel
- College Board
- Cambridge International
- Saudi Leading Schools
- ISO 9001:2015 (IAS, BQSR)
- AROQA
- Cognia
- British Council International School Award
- Oxford International AQA

To reach 10 or more, upload separate logo files and I will switch the strip to them. That would also make it easier to keep up to date.

## Page structure (9 sections)
1. Hero
2. Who We Are
3. Green ribbon
4. Our Educational Journey
5. Why Choose T.I.S.
6. Academic Programmes
7. News and moving logos
8. For Parents
9. Admissions

There is one H1. Section titles are H2 and card titles are H3.

## Moving content and WCAG 2.2.2
Everything that moves on its own has a visible pause button: the ribbon, the logo strip, the slideshow and the hero video. The ribbon and logos also pause on hover, and the slideshow pauses on hover and on keyboard focus. With reduced motion set, nothing moves or autoplays.

## Header (unchanged from version 3)
On this page only, the header is almost transparent over the hero, and frosted navy once Helix makes it sticky. To undo this, delete the `HEADER` block at the top of the page CSS.

## Action needed before go-live
| Type | Item | Action |
|---|---|---|
| Addon removed | The **Modal** video addon from your export (`1647309824951`) is no longer used, because the Admissions left side is now the slideshow you asked for | If you want the YouTube film on the page, I can add a "Watch our film" button to the slider. |
| Addon to confirm | **Raw HTML** (`raw_html`) is not in your export. Its setting name `html` was written from memory | After import, open both Raw HTML addons and check they hold the video and the script. |
| Header | Tested only on the stand-in header | Check at the top of the page and after scrolling, on desktop and mobile, including the dropdowns and the off-canvas menu. |
| Logos | 9 logos, cropped from one banner image | Upload individual logo files if you want 10 or more. |
| Content approval | New short wording: the For Parents intro, the tab descriptions and the WhatsApp prompt | Approve. |
| Link behind login | School Handbooks redirects to Microsoft sign-in | Confirm parents can sign in, or remove. |
| Links not checked | portal, Microsoft 365, wa.me (blocked from my environment) | Click through once. |
| Consent | Student photos on the homepage | Confirm. |
| Video | The showreel loads from admin.tis.edu.sa (9.1 MB) | Copy it to the main site. |

## Validation
| Check | Result |
|---|---|
| JSON parses; same top-level keys; title, language and SEO untouched | Pass |
| 48 section / column / addon IDs, all unique | Pass |
| Addon types: `text_block` and `articles` are in the export; `raw_html` is not (flagged) | Flagged |
| 25 image paths and 25 tis.edu.sa links checked live | Pass (all HTTP 200). School Handbooks redirects to Microsoft sign-in, as before |
| One H1; no skipped heading levels | Pass |
| 33 images, all with an `alt`. Six are intentionally empty (decorative): the four figure tiles, whose text is beside them, the phone logo and the photo behind the phone | Pass |
| 7 new-tab links, all with `rel="noopener"` and a hidden "(opens in a new tab)" label | Pass |
| Contrast | Pass. gold on navy 6.3, white on navy 10.3, body text on pale green 5.9, navy on soft grey 9.5 |
| Tabs: arrow keys move focus and selection; one panel visible at a time | Pass (scripted test) |
| Slideshow: arrows, dots and pause work | Pass (scripted test) |
| Reduced motion: no marquee copies, no animation, video not loaded | Pass (scripted test) |
| Preview at 1440, 820 and 390 px: no horizontal overflow, no script errors | Pass (preview only) |
| Import into SP Page Builder | Not performed |
