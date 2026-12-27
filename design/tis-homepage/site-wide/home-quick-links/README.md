# Homepage quick links under the video (www, page 166)

Live since 27 December 2026 (backup 2116). `add.css` is at the end of the page's CSS.

- The first icon (Microsoft 365) is centred under the pause button at every width.
- 1200px and wider: equal space on both sides of each upright line; the last link ends at the content edge.
- Tablet: four equal columns in both rows, so the upright lines meet. Phone: two columns.
- Every horizontal line crosses the whole screen.

## Broken links corrected (27 December 2026)

- Page 166 (backup 2117): seven links from `/multimedia/publications/…` to `/multimedia/…` (news, events, achievements, blog, newsletters).
- Footer menu `admsmenu`: item 166 "Entrance Exam" (alias of a menu heading, 404) unpublished; new URL item 10717 in the same place opens `/admissions/school-registration#entrance-exam`.

## Narrow phones and matching www / admin (27 December 2026)

- `narrow-www.css` is at the end of the CSS of www page 166 (backups 2122, 2123); `admin-quick-links.css` is at the end of the CSS of admin page 27 (backups 312, 315).
- Same on both sites: names 14.5px from 1200px and 14px below, same icon size and row height, first icon under the pause button, equal space on both sides of the lines, two columns from 320px and one column below. Admin shows its five links in one row from 768px.
- `every-pixel-test.js <www|adm> <bar|no>` checks each width from 240 to 420px, with and without a scroll bar. `compare-www-admin.js` prints sizes and spaces of both sites.
- **Never save the `content` of admin page 27 through the API**: the text filter of the API user there removes the `<script>` tag and the code shows as text on the home page. Send only `css`. After any change clear the `page` and `com_sppagebuilder` caches.
- Admin footer menu items 166-170 and 193: old `/multimedia/publications/...` and `/multimedia/social-media/...` links corrected. Five links inside admin page 27 still have the old addresses (change them in the page editor).

**Seven icons on admin (27 December 2026):** `admin-seven-links.css` is at the end of the CSS of admin page 27. It applies only when the page has seven quick links (`:has()` + `:nth-last-child(7)`), so five icons keep the earlier layout. The two new icons (Calendars, Software) and the name Schools' Portal must be added in the editor: the API user's text filter removes the page's script when `content` is saved.

**Done on 27 December 2026 (admin log 2376, backup 341):** Calendars and Software added as Feature Box add-ons, Portal icon renamed to Schools' Portal, five Multimedia links corrected. The save removed the script from the Raw HTML add-on, so the greeting, dates and Pause button are missing until a Super User pastes `admin-custom-javascript.js` into Admin - Default > Custom JavaScript. Undo: `log_restore {"id":2376}` (brings the script back, removes the icons).

**Later on 27 December 2026:** log 2376 was undone at the user's request (script back; five icons, name Portal, old Multimedia links again). `admin-icons.css` added to the CSS of page 27: Font Awesome 6 shapes (admin had version 5), same sizes as www. Custom JavaScript of the template is refused for the API user too (`script_not_allowed`).

**Final state, 27 December 2026 (admin log 2454, backup 349):** the script lives in `templates/thamerschools/html/mod_custom/tisgreeting.php` (`admin-tisgreeting.php` here, approval 115), shown by Custom module 213 (layout `thamerschools:tisgreeting`) through a Module add-on that replaced the Raw HTML add-on on page 27. Page 27 has no script of its own any more, so its content can now be saved through the API. Seven icons, name Schools' Portal and the corrected Multimedia links are live. Do not unpublish module 213. Test page 28 is unpublished. www (page 166) keeps its script in the page: API saves keep it there.

**Module on both sites (started 27 December 2026):** admin module 213 renamed "T.I.S. Admin - Homepage greeting and Pause button". For www the same layout file (`www-tisgreeting.php` here) waits for approval 55; then a module "T.I.S. Website - Homepage greeting and Pause button" replaces the Raw HTML add-on on page 166.

**www done (27 December 2026):** module 431 "T.I.S. Website - Homepage greeting and Pause button" (layout file approval 55) replaced the Raw HTML add-on on page 166. Checked identical to the earlier page at five sizes. Test page 234 is unpublished. Do not unpublish module 431 (www) or 213 (admin).

Both modules (www 431, admin 213) are now called "Homepage Greeting".

`www-hero-height.css` (end of the CSS of www page 166, 27 December 2026): from 992px the first-section text starts at the same height as on admin; tested at 19 sizes.

**Greeting clock (live on both sites since 28 December 2026; approvals 116 admin, 56 www; backups 354 admin, 2142 www):** greeting and dates follow the visitor's own clock instead of always Riyadh time. The two `*-tisgreeting.php` files here are the live versions.

**Admin video shade (28 December 2026, admin log 2489, backup 355):** the gradients over the video on page 27 were replaced by one even `rgba(23,66,111,.68)` over the whole section (`.tis-r-hero::after`), and at 820px and below the video fills the section instead of its top half. www page 166 still has its gradient.

Same day: at 820px and below the earlier look came back (video on top, fading into navy); the even 68% applies above 820px.

**www video shade (28 December 2026, www log 5895, backup 2143):** same even `rgba(23,66,111,.68)` on page 166 above 820px; phones unchanged.
