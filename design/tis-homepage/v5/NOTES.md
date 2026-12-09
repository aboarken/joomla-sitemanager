# T.I.S. homepage, version 5: SP Page Builder native addons

Live on www.tis.edu.sa as SP Page Builder page **165** (written through Site Manager; each write is backed up in Site Manager › Logs).

## What changed from version 4
* No Raw HTML addons and no page script. Every block is a native SP Page Builder 6.10 addon:
  Heading (7), Text Block (21), Feature (21), Image (6), Button Group (6), Block Number (5), Animated Number (4), Articles (1), Clients (1).
* Hero video: the section's own **Video** background (showreel from admin.tis.edu.sa), with the slide-22 photo as the poster.
* Quick links, reason cards and policy tiles: Feature addons with Font Awesome 6 icons.
* Admission steps: Block Number addons. Figures: Animated Number addons (count up once).
* Accreditation logos: Clients addon in carousel mode (autoplay, loop, pause on hover), 9 separate PNG files.
* Entrance animations: SP Page Builder's own animation setting (fadeInUp), as on the live homepage.
* Green ribbon: Text Block moved by CSS only.

## Images
All photos load from `images/home/` (about-42, about-60 and about-61 were copied there from `images/about/`).
Logos: `images/home/logos/01-…09-*.png`, cut from `images/about/accreditation.jpg`.

## Notes
* Animated Number: leave **Fraction** empty. In SP Page Builder 6.10 any value, even 0, shows "25.0".
* Nothing moving has a pause button now (no script). The ribbon and logos pause on hover; all motion stops with
  the visitor's "reduce motion" setting. WCAG 2.2.2 asks for a pause control for motion longer than 5 seconds.
* Editable in the SP Page Builder editor: open page 165, every block opens with its normal settings panel.
