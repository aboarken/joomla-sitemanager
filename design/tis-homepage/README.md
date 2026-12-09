# T.I.S. homepage redesign

Design work for the Thamer International Schools homepage body (SP Page Builder). Not part of the Site Manager extension package.

| Version | Folder | Summary |
|---|---|---|
| 2 | `v2/` | Admin Portal (admin.tis.edu.sa) design language: navy bands, showreel hero with gold quick-access bar, dotted-ring eyebrows, journey timeline, "Pick who you are" role cards. |
| 3 | `v3/` | "Campus collage": photo-led layout (32 tis.edu.sa photos) with elements that break out of their frames (overhanging hero stack and dock, crossing ribbons, bleeding mosaic and photos, overlapping cards and polaroids); almost-transparent header on this page only. `v3_build.py` reuses the helpers from `v2/source/v2_build.py`. |
| 4 | `v4/` | Version 3 revised to feedback: clean video hero with Admin-Portal-style quick links, orderly Who We Are grid, green ribbon, full-width journey row, redesigned Why Choose (photo figure tiles), moving accreditation logos, new For Parents tabs-and-phone section, Admissions photo slideshow. Campus and Quick Access Hub removed. |

Each version folder holds:
- `tis-homepage-redesign.json`: import-ready SP Page Builder page export.
- `tis-homepage-preview.html`: self-contained preview; open in a browser.
- `tis-homepage-notes.md`: design summary, go-live checklist and validation report.
- `source/`: the stylesheet, page script and the scripts that generated the JSON and preview.

## Native SP Page Builder designs on www.tis.edu.sa

Four homepage designs built from native SP Page Builder 6.10 addons, with styling in the page CSS. All share the same video hero.

| Page | Folder | Design |
|---|---|---|
| 165 (`/home-2`) | `v5/` | Approved design: green ribbon, logo carousel, 1140px sections. |
| 166 | `v6/` | Copy of 165 with wider sections (1320px), an Academic Programmes bar instead of the ribbon and a 3x3 accreditation grid. |
| 167 | `v7/` | "Editorial": white space, large type, bento Why grid, arched journey photos, horizontal admissions timeline, photo call to action. |
| 168 | `v8/` | "Bold": navy and green colour blocks, photo collage, stacking journey cards, sticky columns. |
| 169 | `v9/` | "Heritage": pale sage canvas, off-grid photos with floating figures, moving outlined words, expanding photo panels, native Accordion for the admission steps. |
| 170 | `v10/` | "Playful": white canvas, pastel cards, round figures around a wide photo, native Tab addon for the journey. |
| 171 | `v11/` | "Grid": white canvas, hairlines, numbered section rail, light type, photos with one large rounded corner. |
| 172 | `v12/` (design a) | "Home 9: A Day at T.I.S.": approved style; native Timeline of the school day, Flip Boxes for student services, moving chips and Image Carousel for the school year, stages as Tabs. |
| 173 | `v12/` (design b) | "Home 10: Explore the Campus": approved style; campus explorer (Tab addon), facility figures, programme cards with hover reveal, Student Council stages, safety Accordion, admission steps in a row. |
| 174 | `v12/` (design c) | "Home 11: Proof First": approved style; achievements carousel (Articles Scroller), figures and accreditation logos, Vision/Mission/Beliefs Tabs, Principal's message, awards Image Carousel, Why T.I.S. Flip Boxes, FAQ Accordion. |

Pages 166-174 have no menu item; open them with `index.php?option=com_sppagebuilder&view=page&id=N`.
No yellow backgrounds in v7 to v11; v9 to v11 use light backgrounds throughout (gold is used for text, icons and lines only).
`v7_build.py` and `v8_build.py` reuse the helpers and hero from `v6/source/v6_build.py`; the build scripts expect the working folder layout they were written in.

`v9/source/vx.css` is shared by v9, v10 and v11; `v10_build.py` and `v11_build.py` reuse the head of `v9_build.py`.
