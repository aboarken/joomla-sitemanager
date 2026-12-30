# Article view override (www and admin)

`default.php` goes to `templates/thamerschools/html/com_content/article/default.php`, `tis-article.css` to `templates/thamerschools/css/`. The same two files are used on both sites. `default.before.php` is the earlier file, identical on both sites.

It designs only what is around the content: title, published and modified date, hits, share icons, picture with dots, dotted bottom line, hashtags, Prev / Next. The content is left to the article or SP Page Builder.

- Every part follows the Joomla article options; the share icons follow Social Share in the template options (on for www, off for admin).
- Pages without their own title and picture (policies) show hits and share icons under the bottom line.
- Live on both sites since 29 December 2026 (www approval 58, log 6052, backup 2177; admin approval 118, log 2588, backup 375). To go back, restore those logs or upload `default.before.php`.
- The small category title with the ring was removed from the override on both sites (30 December 2026: www approval 59, log 6066; admin approval 120, log 2625).
- 30 December 2026: Show Modified Date turned on in the global Articles options of both sites (www log 6102, backup 2185; admin log 2641, backup 385).
- Social Share is still off in the admin template styles 21, 26 and 28. Site Manager can't add a template setting that was never saved before, so it has to be ticked once in the template options.
- 30 December 2026: title, dates, hits, share icons, picture, content and hashtags all start at the left edge of one 950px column (before: centred). Only `tis-article.css` changed.
- Later the same day: title, dates, hits, share icons and picture back in the middle; content and hashtags stay on the left.
- Then the content went back to 820px wide in the middle, narrower than the 950px picture.
