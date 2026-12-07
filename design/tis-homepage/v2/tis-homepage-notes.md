# T.I.S. homepage redesign, version 2: notes for `tis-homepage-redesign.json`

Version 2 takes its design language from the Admin Portal (admin.tis.edu.sa). Its stylesheet, components and build method were read directly from that live page and reused, then extended for the public homepage.

The JSON has not been imported or rendered in Joomla. Import it into a **copy** of the homepage first. `tis-homepage-preview.html` is a close approximation built from the same JSON.

## How it is built
- Same method as the Admin Portal: **Text Block** addons holding simple structured HTML (headings, paragraphs, lists, links), styled by one page stylesheet in the page's CSS field. Editors change text in the normal Text Block editor.
- Native addons kept from your export: **Articles** (latest news, same categories 93 and 96) and **Modal** (the school video).
- **Raw HTML** addon (×2), as on the Admin Portal: the hero showreel video and a small page script. No libraries.
- Every style rule is scoped to sections whose class starts with `tis-r-`, so the Helix header and footer cannot be affected.

## Page structure (10 sections)
| # | Section | Admin Portal source of the look |
|---|---|---|
| 1 | **Hero**: showreel video behind a navy gradient, live greeting with Gregorian and Hijri date, H1, buttons, pause control, gold-icon Quick Access bar (Schools' Portal, Microsoft 365, Academic Calendar, Admissions Enquiry, Tuition Fees, Contact Us) | Admin hero and quick bar |
| 2 | **Who We Are**: dotted-ring eyebrow, intro, highlight chip, two rotating photo cards | Admin "Welcome to" |
| 3 | **Educational Journey**: new dotted timeline with numbered stops 01–04 (vertical on phones) | New, built from the dotted-ring motif |
| 4 | **Academic Programmes**: four outlined cards with link rows and faded numbers | Light version of the Admin's role cards |
| 5 | **Why Choose T.I.S.**: navy band, gold figures that count up, two buttons | Admin "Start your day here" |
| 6 | **Accreditations**: four official logos on white tiles | New |
| 7 | **Student Life**: expanding photo panels (Clubs, Sports, Science, Technology, Celebrations) | Admin "News, events and media" gallery |
| 8 | **News and Achievements**: Articles addon restyled as cards, plus View All News / Events / Achievements | New |
| 9 | **Quick Access Hub: "Pick who you are"**: Parents, Students, Staff role cards on navy | Admin "Pick who you are" |
| 10 | **Admissions + Contact**: school video card, call to action, contact line | New |

The hub now uses role cards instead of the Tabs addon, so every link shows at once and no unconfirmed addon is needed.

## Colours (all from the Admin Portal's CSS)
Navy `#17426f`, green `#2b6843` (hover `#235638`), gold `#ffc125`, mint `#6fbf8e`, text `#4b5f77`, soft background `#f4f6f9`, pale green `#eef4f0`. Font: Roboto.

**Departure from the original brief.** The brief ruled out blue section backgrounds and gold. The Admin Portal you asked me to follow uses both: navy is its main band colour and gold its accent. Version 2 follows the Admin Portal. Navy is used for 3 of the 10 sections; gold appears only on navy.

## Action needed before go-live
| Type | Item | Where | Action |
|---|---|---|---|
| Addon to confirm | **Raw HTML** (`raw_html`): not in your export, though the Admin Portal uses it. The JSON uses the setting name `html`, written from memory of the addon's format | Hero video, page script | After import, open both Raw HTML addons. If either is empty, paste in its content from the JSON. |
| Video file | The showreel (9.1 MB) loads from `admin.tis.edu.sa/files/other/2024-2025/showreel-web-light.mp4` | Hero | Copy it to the main site and update the URL. It does not download for visitors with Data Saver on or reduced motion set; they see the poster photo. |
| Hero poster | `images/home/slide-22.jpg` is about 716 KB | Hero | Compress (target under 300 KB). |
| Photos | Only 13 photos are in the export, so some appear twice (for example in the hero, journey and gallery) | Several | The Admin Portal has eight more landing photos (`landing-photo-1…8`). Copying those, or new ones, to the main site would add variety. |
| Link behind login | School Handbooks redirects to Microsoft sign-in | Hub – Parents | Confirm parents can sign in, or remove. |
| Link to confirm | Staff Portal → admin.tis.edu.sa (already public in the EServices menu) | Hub – Staff | Confirm it should stay public. |
| Links not checked | portal, bookings, surveys, emails, Outlook, Teams, OneDrive, Qubits, Clever, MyMaths, MyiMaths, Kerboodle, NWEA, wa.me (blocked from my environment) | Quick bar, hub | Click through once. |
| Content approval | New wording: Kindergarten intro, programme card lines, Student Life panel captions, Why Choose descriptions (shortened from the existing figure texts) | Journey, Programmes, Life, Why | Approve. Confirm grade ranges. |
| Content approval | Photos reused in new places | Throughout | Confirm consent. |
| Contact | +966 12 697 7033 (WhatsApp link taken from the live site) | Admissions | Confirm. |
| Arabic | Not produced | – | Separate page if needed. |

## Removed, with reason
- Seven-slide slideshow → hero showreel video (as on the Admin Portal). All seven photos are still used elsewhere.
- Decorative `dot-path.png` and six unused `images/2020/02/20/*.png` references (set on icon-type boxes, never displayed).
- The four link boxes (Who We Are, Accreditations, Admissions, Contact Us): their links now sit in the matching sections.
- Lorem-ipsum filler inside the video modal.
- Off-brand colours from the old page (orange, bright green, bright blue).

## Validation
| Check | Result |
|---|---|
| JSON parses; same top-level keys; SEO, title and language untouched | Pass |
| 59 section / column / addon IDs, all unique | Pass |
| Addon types in the export | Pass, except `raw_html` (flagged above) |
| Image paths all from the export | Pass |
| No header or footer elements | Pass |
| One H1; no skipped heading levels | Pass |
| Every image has alt text; new-tab links have `rel="noopener"` and a hidden "(opens in a new tab)" label | Pass |
| Contrast (WCAG AA): gold on navy 6.3, mint on navy 4.7, white on green 6.6, green on white 6.6, body text on soft grey 6.1 | Pass |
| Touch targets of 44 px or more on buttons and links | Applied |
| Reduced-motion setting respected (no autoplay, no animation) | Applied |
| Preview at 1440, 820 and 390 px: no horizontal overflow, no script errors | Pass (preview only) |
| Import into SP Page Builder | Not performed |
