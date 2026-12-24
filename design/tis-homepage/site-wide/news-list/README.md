# News list

Template override for https://www.tis.edu.sa/multimedia/news (category 96 only).

- `tisnews.php` -> `templates/thamerschools/html/com_content/category/`
- `blog.php`: the existing override plus a short block that loads `tisnews.php` for News (`blog.before.php` is the old file)
- `tis-news.css` -> `templates/thamerschools/css/` (uploaded, backup 2044)
- `test-run.php`, `mock.js`: local checks

Live since 24 December 2026. Backups: 2045 (`tisnews.php`), 2046 (`blog.php`, restores the old list). After a change, clear the cache groups `page` and `com_content`.

Second version (24 December 2026): no News/Blog/Events/Achievements bar, and the standard page title banner. CSS uploaded (backup 2047); `tisnews.php` waits for approval (request 47).
The web server caches CSS files for 7 days: raise the `version` in `tisnews.php` whenever `tis-news.css` changes.

Request 47 is live (backup 2048). Third version: leading stories side by side (a single one takes the full width), and the CSS version follows the file date. CSS uploaded (backup 2049); `tisnews.php` waits for approval (request 48).

Request 48 is live (backup 2054).

## Version 3 (chosen sample 3, three leading stories)

`tisnews.php` and `tis-news.css` here are the new version. Live since 24 December 2026 (backups 2059-2062). Go-live order: `tisnews.php`, `tis-news.css`,
then News menu item 315 `num_leading_articles` = 3 (the site-wide value stays), then clear the cache groups `page` and `com_content`.

More News: sample 1 of `samples/more-news` is live (CSS only, backup id in Site Manager: [2063]).

The small title "News Archive" above Earlier Stories is in `tis-news.css` (backup 2064).

## Blog and Achievements (same layout)

`tisnews.php` now serves News (96), Blog (118) and Achievements (93), with its own words for each; `blog.php` includes it for these three.
Go-live order after approval: `tisnews.php`, `blog.php`, `tis-news.css` (scoped to menu items 315, 282 and 281), then `num_leading_articles` = 3
on menu items 282 and 281, then clear the cache groups `page` and `com_content`.

Blog and Achievements are live since 24 December 2026 (backups 2066-2072).

Old achievements (2010-2017, pages 4 and 5) have no intro image: `tisnews.php` takes the first photo of their text and shortens
introductions over 320 characters. Waiting for approval; until then `tis-news.css` (backup 2073) hides the empty photo boxes.

Spaces above and below the leading stories and the green band: 56px, phones 40px (was 80/88 and 48/52/56). backup_ids: [2074]

Space under the archive heading matches the other headings: 34px, phones 24px (was 57 and 47). Backup 2075.

Photos and short introductions of the old achievements: live since 24 December 2026 (request 52, backup 2076).
