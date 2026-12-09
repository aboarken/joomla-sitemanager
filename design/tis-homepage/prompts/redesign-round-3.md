# Prompt: three new T.I.S. homepage designs (round 3)

You are redesigning the homepage of Thamer International Schools (T.I.S.), Jeddah, at https://www.tis.edu.sa. The site runs Joomla 6 with SP Page Builder Pro 6.10 and the "thamerschools" template. Work through the Site Manager MCP connection. The API token comes from the environment's network secrets; never ask for it in chat.

## Goal

Create three new homepage designs as three new SP Page Builder pages. Each must feel clearly more modern, interactive and alive than the current one, while staying in the same visual style. Earlier attempts (pages 167 to 171: Editorial, Bold, Heritage, Playful, Grid) were rejected. Do not repeat their layouts. They drifted away from the house style and felt flat and static.

## The style to keep

The reference is page 165 (https://www.tis.edu.sa/home-2). Study it before designing.

- Colours: navy `#17426f`, dark navy `#10304f`, green `#2b6843`, gold `#ffc125`, pale green `#eef4f0`, soft grey `#f4f6f9`, white.
- Gold is for text, icons and thin lines only. Never use yellow as a background.
- Mostly light sections. At most one dark section per page, apart from the hero.
- Keep the character of page 165: slanted section edges, rounded photo frames, floating white cards that overlap photos, pill buttons, small uppercase labels above headings, the site's existing fonts.
- Keep the first section exactly as it is: the background video, greeting and dates, headline, two buttons, Pause video button and the seven quick links.

## New content to use

Read the real pages on www.tis.edu.sa first and build new sections from them. Use only wording, numbers and photos that are on the site. Do not invent facts, quotes, statistics or testimonials. Write in British English.

Content available on the site that the homepage does not use yet:

- Vision, Mission and Core Values (About > Core Values)
- Message from the Principal
- Facilities: library, science labs (six labs, certified by Cambridge), computer labs, gymnasiums, courts
- Student services: counselling, clinic, canteens, university advising
- Student life: co-curricular activities, Student Council
- Awards (about 40 award images) and the Achievements articles
- Events calendar, newsletters, videos and social media posts
- Safety and security, transportation
- FAQ topics: admission, transportation, curriculum, technology, communication
- Careers

Already on the homepage and free to reuse: Who We Are, the four figures (25+, 15,000+, 50+, 450+), the four school stages, the five programmes, the five admission steps, the Admission Office details, the accreditation logos, and the news block fed by Joomla categories 93 and 96.

Each design must include at least four sections that page 165 does not have.

## Three different concepts

Give each design a name and one clear idea, and make the three differ in structure, not only in colour. Suggested directions:

1. **A day at T.I.S.** A scroll story that follows a pupil from arrival to after-school clubs, using facilities, services and student life.
2. **Explore the campus.** An interactive tour: tabs or a carousel of facilities, with photos that change as you choose.
3. **Proof first.** Awards, achievements, accreditations and figures lead the page, then the principal's message, vision and admissions.

## Interaction and animation

Every section needs at least one thing the visitor can do or watch.

- Interactive: tabs, accordions, carousels, flip cards, a timeline, a video pop-up, hover reveals, filters for stages or programmes.
- Scroll: staggered entrance animations, photos that glide inside their frames, counters that count up, a pinned column while the other side scrolls, a progress line on the admission steps.
- Small touches: button and card hover states, icons that react, a moving strip used once at most.
- Keep it elegant: short durations, soft easing, nothing that blocks reading.
- Everything must stop for visitors who have "reduce motion" turned on, and the page must stay usable by keyboard.

## Technical rules

- Build with SP Page Builder's native addons: Heading, Text Block, Image, Feature, Button Group, Animated Number, Tab, Accordion, Timeline, Flip Box, Image Carousel, Modal, Video, Articles. Read each addon's `admin.php` and `site.php` on the server before using it.
- When an addon cannot do something, add CSS in the addon, column, section or page CSS. At most one Raw HTML addon per page, for the hero script.
- Scope all CSS to the page. Do not use the CSS `:has()` selector.
- Content width: 1140px from 1200px screens, 1320px from 1400px screens.
- Photos come from `images/home` and other existing folders on the site. Use originals large enough to stay sharp. Never upscale a wide banner into a tall frame.
- One main heading (H1) per page. Meet WCAG 2.2 AA for contrast, focus and alt text.

## Process

1. Read page 165 and the content pages listed above.
2. Send me a short outline for each design: its name, its idea and its section list. Wait for my approval.
3. Build each design as a new page titled "Home 9", "Home 10" and "Home 11". Do not change page 165, the live homepage, the menus or any other page.
4. Test each page at 1920, 1536, 1366, tablet and phone widths by scrolling it like a visitor. Check for script errors, sideways scrolling, clipped content and animations that do not play.
5. Report with the three addresses, a screenshot sheet of each page, what is new in each, what you checked and what you could not check.
