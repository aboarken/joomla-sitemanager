# T.I.S. homepage redesign, version 4: notes for `tis-homepage-redesign.json`

Version 4 is version 3 revised to the school's feedback. The JSON has not been imported or rendered in Joomla. Import it into a **copy** of the homepage first. `tis-homepage-preview.html` is a close approximation built from the same JSON. Its header is a stand-in for the Helix header, styled by the same page CSS.

## Changes requested and made
| Feedback | What changed |
|---|---|
| Remove the images above the video | The hero photo stack is gone; the hero is now the video, the H1 and the buttons. |
| Quick links like admin.tis.edu.sa | Rebuilt as the Admin Portal's strip: a hairline across the screen, thin dividers, gold icons and white labels, and a lift plus gold underline on hover. Seven links, each with a gold icon beside its label: Microsoft 365, Schools' Portal, Admissions (the admission policy page), Calendars, News, Events and Contact Us. They sit in one row on wide screens (1200 px and up), two rows (4 + 3) on laptops and tablets, and two columns on phones with Microsoft 365 across the top. |
| Who We Are: more organised images | An aligned grid: one tall photo and two stacked photos, with equal gaps, no rotation, and the gold "25+ years" badge where they meet. |
| Moving slider: green background | One solid green ribbon with gold stars (the gold ribbon is removed). |
| Journey slider: move left, full screen | The card row now runs the full width of the screen from the left edge. On wide screens all four stages fit, and the arrows only appear when the row is too wide to fit. |
| Remove Our Campus | Removed. |
| Remove Life at T.I.S. (Moments from our school year) | Removed, with its six news-photo polaroids. |
| Why Choose T.I.S.: use the version 3 design | Restored from version 3. A football photo bleeds to the left edge, a framed Student Council photo overlaps it, and the navy figures panel (25+, 15,000+, 50+, 450+, with counters that animate) overlaps from the right. The programme cards are pulled up over the foot of the section, as in version 3. |
| News and achievements: keep; add about 10 accreditation logos, moving | News is unchanged. A moving strip of **9** accreditation logos now ends the section. |
| Remove Quick Access Hub | Removed. Its links remain reachable from the hero quick links and the site menu. |
| Admissions: use the version 3 section, with an image in place of the video | The version 3 layout is restored. On the left, the school-building photo sits in the same rounded frame and at the same size the video occupied, with the enquiry card overlapping it from the right and a tilted kindergarten photo hanging below. There is no play button. The right card is unchanged. |
| Remove For Parents | Removed (it had been added in this version). Parent links remain in the hero quick links, the site menu and the Admissions card. |
| Move Why Choose T.I.S. below the slider | Moved directly under the green ribbon, above Our Educational Journey. Academic Programmes now sits on its own (it no longer overlaps the section above), and the ribbon's pause button is now solid green so it stays visible on the pale background. |
| Remove the small picture from Why Choose T.I.S. | Removed the tilted Student Council photo; the football photo and the figures panel remain. The Student Council button still links to its page. |
| Slanted top on Our Educational Journey | The navy section now starts with a straight slanted edge at the same 2° angle as the green ribbon, rising to the right. The bottom edge stays straight. |
| A better Academic Programmes section | Redesigned: the heading and intro sit side by side, as in the other sections. British and American are two large cards, each with a campus photo (the library and the computer lab) and a white panel overlapping it; the British card shows its route as steps (Cambridge Checkpoint, IGCSE, A Levels). MAP and DELF sit below as two smaller cards with a navy icon and a gold top edge. Same wording and links as before. |
| Admissions: one left image only, portrait | The tilted second photo is removed. The single photo of the school building is now portrait (3:4), with its right edge tucked under the Admissions card. On phones the card overlaps the bottom of the photo. |
| Accreditation logos as the last section, no title, no pause button | The logo strip is now its own section at the very end, after Admissions. The visible title is removed (a hidden label stays for screen readers), and so is the pause button. |
| Move Why Choose T.I.S. a little down; remove the slider pause button | Why now starts further below the green ribbon (more space above the photo and text). The ribbon's pause button is removed. |
| Top image angle like the slider | The Why Choose T.I.S. photo now has a slanted top edge at the same 2° angle as the green ribbon, so the two run parallel. On phones and tablets the photo sits directly under the ribbon. |
| 25+ years badge in the site blue | The Who We Are badge is now navy (#17426f) with a gold "25+" and white text (previously gold). |
| 25+ in green | The Who We Are badge is now green (#2b6843) with a gold "25+" and white text. |
| Replace Academic Programmes with Admissions information | New section "Your path to T.I.S." on a light dotted background. Left: five numbered steps on a green-to-gold line (make an enquiry, visit and meet us, apply online, entrance assessment and interview, evaluation and placement), each with its link where the site has one. Right: a green Admission Office card (Sunday to Thursday, 8:00 a.m. to 3:00 p.m.; +966 12 639 2400 or +966 12 698 6400, extension 313; Register Now) and six icon tiles: Admission Policy, Tuition Fees, Payment Policy, Withdrawal Policy, Transportation, FAQ. All wording is taken from the tis.edu.sa Admission Policy, Entrance Exam, Make an Enquiry and Transportation pages; all seven new links returned HTTP 200. The programme links (Checkpoint, IGCSE, American, MAP, DELF) remain in the site menu. |
| Admissions: replace the left image, portrait, good design | New portrait photo (the pupil in the whale hat, `about-58`, natively portrait). It has a gold offset frame, a dotted green block behind it and a floating white chip, "Within a day: Expect a reply to your enquiry" (from the Make an Enquiry page). |
| Admissions: more portrait, another photo | Replaced with the pupil beside the "crazy hair" chalkboard (`about-61`, natively portrait) and made taller and narrower (9:16), so it runs the full height of the Admissions card. The crop keeps the pupil clear of the card's edge. |
| Hero background video as on admin.tis.edu.sa | Already the same file (showreel-web-light.mp4 on admin.tis.edu.sa, checked against the live admin page). The online preview now carries its own copy so it plays there; the JSON streams it from admin.tis.edu.sa. |
| Move Admissions Information below Why Choose T.I.S. | Done; Our Educational Journey now follows it, and its slanted navy top cuts into the bottom of the Admissions Information section. |
| Wider Admissions photo | The photo now fills the left column (up to 540 px wide, 3:4 portrait), level with the Admissions card; on phones it runs the full width. |
| Why Choose T.I.S.: photo top back to normal, more space from the slider | The slanted top edge is removed (straight top again), and the photo and text now start further below the green ribbon on all screen sizes. |
| Angled separator between Why Choose T.I.S. and Admissions Information | The pale green of Why now ends in a slanted edge at the same 2° angle as the green ribbon, rising to the right. |
| Image at the bottom right of Admissions Information | Added the library photo (`about-41`, pupils reading at long tables) under the policy tiles. On desktop it fills the space down to the end of the five steps; it has a green-to-gold bottom edge. On phones it follows the tiles. |
| Why Choose T.I.S.: an attractive image from the homepage slider | Replaced the football photo with homepage slide 26 (`/images/home/slide-26.jpg`): smiling pupils in yellow uniforms in front of the jungle mural. |
| Replace images 2 and 3 | Why Choose T.I.S. has only one photo, so this was applied to the two smaller photos in Who We Are, just above it: now homepage slide 21 (young pupils with their teacher at the interactive screen) and slide 24 (a student boxing-training). The large photo and the 25+ badge are unchanged. |
| Quick links: height like the admin website | Matched admin.tis.edu.sa: 68 px tall, equal-width links, 28 px gold icons, and the hero now fills the whole screen so the strip sits on the bottom edge, as on the admin site. |
| 25+ badge: green to blue | Back to navy (#17426f) with a gold "25+". |
| Rename "Pause background video" | Now "Pause video" / "Play video". |
| Why Choose T.I.S.: more content, more attractive photo | Added four reason cards with icons, worded from the Who We Are page (Excellence beyond the classroom; A balanced and caring environment; A diverse and inclusive community; Dedicated educators, outstanding results), plus the school motto "Students & Staff First" from the Core Values page. New photo: homepage slide 22 (girls in uniform chatting on a garden bench). |
| Admissions Information photo: lower, related to admissions | Now the school building with its sign (`/images/home/home-4.jpg`), 190 px tall, with a "Visit us: Meet our registrar or book a school tour" label (from the Admission Policy page). |
| Change the 2nd, 3rd and 4th images | Admissions Information has a single photo, so this was applied to the next section's cards, Our Educational Journey: Primary is now pupils in astronaut costumes (`about-59`), Lower Secondary girls building a robotics project (`about-46`), Upper Secondary students on the school trip to Spain (news image `trip-to-spain-2025`). |
| Admissions: wider and creative | The section is wider than the rest (up to 1320 px). The card sits on a large navy-to-green gradient panel with a soft gold glow; the portrait photo overlaps the panel's left edge, and a slowly turning dashed gold ring decorates the top-right corner. On phones the panel sits behind the card. |
| Animation: make it alive | The hero text and quick links rise in on load; every section's blocks fade up as they scroll into view, with the items inside (steps, tiles, reason cards, journey cards, figures, news cards) following one after another; the 25+ badge and the white notes float gently; the dotted rings turn slowly; step numbers turn green on hover. All movement stops for visitors with "reduce motion" turned on. |
| Why Choose T.I.S. photo not clear | Slide 22 is a wide 1920×900 slide; filling the tall photo frame (about 690×1185 px on desktop) magnified a narrow slice of it, so it looked soft. Replaced with a native portrait original (`about-58`, 1500×2000, the pupil in the whale hat), which is larger than the frame, so it stays sharp, also on high-density screens. The photo is also no longer part of the scroll reveal, so it can never stay hidden. |
| Why Choose T.I.S.: another photo | Now `about-52` (young pupils in yellow uniforms smiling in front of the jungle mural, 1500×1000 original). The frame is capped at 780 px tall so the photo is shown smaller than its original size and stays sharp, and it stays in view (sticky) while the visitor scrolls through the section's text. |
| Admissions Information photo level with step 5 | On desktop the school-building photo now stretches so its bottom edge lines up with the bottom of step 5 (minimum 190 px tall). On phones it stays 200 px tall under the tiles. |
| Less space at the top of Admissions Information | Top padding reduced from 110 px to 64 px on desktop (and proportionally on smaller screens), still clear of the angled edge above. |
| Admissions photo wider to the left | The photo now extends left past the content edge, up to about 16 px from the screen edge (at most 110 px on very wide screens), and is square, so it is about as tall as the card. The gold frame and the "Within a day" note always stay on screen. Phones and tablets unchanged. |
| Why Choose T.I.S.: use slide 5 or slide 9 | Used slide 5 (`/images/home/slide-5.jpg`, 1920×900): girls giving a thumbs-up in a classroom doorway. The group sits in the middle of the photo, so it crops well into the tall frame; the frame is capped at 780 px, so the photo is shown slightly smaller than its original and stays sharp. Slide 9 (pupils in Egyptian costumes) is a wide group across the whole photo, which a tall frame would cut off. |
| Our Educational Journey: less top space | Top padding reduced from 130 px to 64 px on desktop (and proportionally on smaller screens); the heading still clears the slanted navy top. |
| Journey images 2, 3 and 4 | As requested: Primary uses slide 22 (girls on a garden bench), Lower Secondary slide 7 (two pupils in costume with wands), Upper Secondary slide 27 (students in lab coats). The cards are portrait (4:5), so each shows the middle of the wide slide, centred on the pupils. |
| Why Choose T.I.S. photo looked low quality | Cause: the online preview shrank every photo to 1100 px and compressed it, to keep the page small. The JSON always used the original HD file. The online preview now ships the original photo files untouched (slide 5 at 1920×900). On high-density (retina) screens a 1920×900 photo shown in a 780 px tall frame is still enlarged slightly, because the file itself is 900 px tall. |
| News and achievements fed by two Joomla categories | Kept exactly as in the export: the original Articles addon (same ID) with `catid` 93 and 96, subcategories included, latest 4 articles. Only its colours, radius and intro length were styled. The preview shows placeholder cards; the live site fills them from those categories. |
| 25+ badge green again | The Who We Are badge is green (#2b6843) again, with a gold "25+" and white text. |
| Journey image 3: less zoom | The journey cards' photos are now square instead of portrait (4:5), so each wide slide is shown about a quarter less zoomed in; image 3 now shows both girls in full. All four cards stay the same shape. |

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

1. Hero with the quick links (background video: the admin.tis.edu.sa showreel)
2. Who We Are
3. Green ribbon
4. Why Choose T.I.S.
5. Admissions Information
6. Our Educational Journey
7. News and achievements
8. Admissions
9. Accreditation logos (moving strip)

## Moving content and WCAG 2.2.2
Only the hero video has a pause button now; the green ribbon and the logo strip pause on hover (the logos also on keyboard focus) and stop for "reduce motion". See the accessibility note at the end.

## Header (unchanged from version 3)
On this page only, the header is almost transparent over the hero, and frosted navy once Helix makes it sticky. To undo this, delete the `HEADER` block at the top of the page CSS.

## Action needed before go-live
| Type | Item | Action |
|---|---|---|
| Addon removed | The **Modal** video addon from your export (`1647309824951`) is no longer used: you asked for a photo in the video's place | If you want the YouTube film back, I can add a "Watch our film" link to the card. |
| Addon to confirm | **Raw HTML** (`raw_html`) is not in your export. Its setting name `html` was written from memory | After import, open both Raw HTML addons and check they hold the video and the script. |
| Header | Tested only on the stand-in header | Check at the top of the page and after scrolling, on desktop and mobile, including the dropdowns and the off-canvas menu. |
| Logos | 9 logos, cropped from one banner image | Upload individual logo files if you want 10 or more. |
| Link behind login | School Handbooks redirects to Microsoft sign-in | Confirm parents can sign in, or remove. |
| Links not checked | portal, Microsoft 365, wa.me (blocked from my environment) | Click through once. |
| Consent | Student photos on the homepage | Confirm. |
| Video | The showreel loads from admin.tis.edu.sa (9.1 MB) | Copy it to the main site. |

## Validation
| Check | Result |
|---|---|
| JSON parses; same top-level keys; title, language and SEO untouched | Pass |
| Section, column and addon IDs are all unique | Pass |
| Addon types: `text_block` and `articles` are in the export; `raw_html` is not (flagged) | Flagged |
| 14 image paths and 24 tis.edu.sa links checked live | Pass (all HTTP 200). School Handbooks redirects to Microsoft sign-in, as before |
| One H1; no skipped heading levels | Pass |
| Every image in the designed sections has a meaningful `alt` (news card images are output by the Articles addon on the live site) | Pass |
| 7 new-tab links, all with `rel="noopener"` and a hidden "(opens in a new tab)" label | Pass |
| Contrast | Pass. gold on navy 6.3, white on navy 10.3, body text on pale green 5.9, navy on soft grey 9.5 |
| Reduced motion: no marquee copies, no animation, video not loaded | Pass (scripted test) |
| Preview at 1440, 820 and 390 px: no horizontal overflow, no script errors | Pass (preview only) |
| Import into SP Page Builder | Not performed |

## Accessibility note: moving content without a pause button

At your request the pause buttons on the green ribbon and the logo strip are removed. WCAG 2.2 criterion 2.2.2 (Pause, Stop, Hide) asks for a way to pause anything that moves automatically for more than five seconds, so the page no longer fully meets AA here. What remains: both strips pause while the mouse is over them, the logo strip also pauses while a logo has keyboard focus, and both stop completely for visitors who have "reduce motion" turned on. If AA conformance is required (for example by policy), restore the pause buttons.

## Content to confirm (Admissions information)

The telephone numbers, office hours and extension 313 are copied from the Admission Policy page. Please confirm they are current. The "Tuition Fees" link goes to the site's Tuition Fees page, which currently shows an enquiry form rather than a fee table.

## Accreditation logos: HD files still needed

The nine logos are cut from `/images/about/accreditation.jpg` (2997 px wide, the sharpest copy on tis.edu.sa; admin.tis.edu.sa has no separate logo files). This environment's network blocks image sites such as Wikimedia, and the badges the school may display ("accredited", "approved centre") come from each body's member logo pack rather than the internet. Recommended: upload the official files to `/images/accreditations/` in Joomla, and the strip can switch to them.
