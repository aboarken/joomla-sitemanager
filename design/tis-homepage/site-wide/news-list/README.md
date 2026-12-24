# News list

Template override for https://www.tis.edu.sa/multimedia/news (category 96 only).

- `tisnews.php` -> `templates/thamerschools/html/com_content/category/`
- `blog.php`: the existing override plus a short block that loads `tisnews.php` for News (`blog.before.php` is the old file)
- `tis-news.css` -> `templates/thamerschools/css/` (uploaded, backup 2044)
- `test-run.php`, `mock.js`: local checks

The two PHP files wait for approval in Site Manager (requests 45 and 46). After they are saved, clear the cache groups `page` and `com_content`.
