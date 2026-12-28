# Even shade over the top banners (28 December 2026)

One even 68% navy (`rgba(23,66,111,.68)`) over the whole banner photo instead of a gradient, at every screen size.

- `www.css`: end of the Custom CSS of www styles 20 and 23 (backups 2144-2147). Covers the page title banner, the photo banner of the builder pages (`.ts-banner`) and removes the menu bar's own dark gradient.
- `admin.css`: end of the Custom CSS of admin styles 21, 26 and 28 (backups 357-362). The dark theme uses the same strength in its own dark blue.
- The two homepages have the same value in their page CSS (www page 166, admin page 27).

Checked live on the 37 public www banners at 1536px and 390px. Admin menu pages are behind the login: the rule was tested there on a public page with a sample title banner.

Phones and tablets were added later the same day (www backups 2148-2152, admin 363-369): the homepage videos now fill the whole section there too.

Homepage videos only (www page 166, admin page 27): 80% above 820px, chosen from samples on 28 December 2026; phones and all other banners stay at 68%.

**Current state of the two homepage videos (end of 28 December 2026):** the earlier gradient is back, only there. Each site has its own gradient on computers again (www 82% left to 12% right; admin 94% to 20%, page CSS exactly as before 28 December, admin log 2546); on phones the video is on top and fades into navy, as before. The www homepage also keeps its menu bar shade (rule at the end of the page 166 CSS). The even 68% stays on all other banners.

**About and Admissions top sections (28 December 2026):** the shared `images/other/header.jpg` photo was tried on pages 175, 178, 181, 184, 190 and 193 and taken back the same day: the user wants each page to keep its own photo. Their shade is the same even 68% from `www.css`; 80% was tried and taken back the same day.

Note: the helper `call()` shares one temporary file, so never run it in parallel threads in one process.

**www homepage video, 28 December 2026 (page 166 Custom CSS, `www-home-video.css`):** from 992px the same shade and menu bar as on admin; 821 to 991px the phone background (video band, text on solid navy). 820px and below not changed.

**admin homepage video, 28 December 2026 (page 27 Custom CSS, `admin-home-video.css`):** the phone background also from 821 to 991px; other widths not changed.
