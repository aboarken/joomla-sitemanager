# News list

Template override for https://www.tis.edu.sa/multimedia/news (category 96 only).

- `tisnews.php` -> `templates/thamerschools/html/com_content/category/`
- `blog.php`: the existing override plus a short block that loads `tisnews.php` for News (`blog.before.php` is the old file)
- `tis-news.css` -> `templates/thamerschools/css/` (uploaded, backup 2044)
- `test-run.php`, `mock.js`: local checks

Live since 24 December 2026. Backups: 2045 (`tisnews.php`), 2046 (`blog.php`, restores the old list). After a change, clear the cache groups `page` and `com_content`.
