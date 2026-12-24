# Posts and Videos pages: samples (not live)

Posts = SP Page Builder page 6, shortcode `[ingallery id="1"]` (inGallery). Videos = page 3, shortcode `[mx_youtuber ...]` (YouTubeR).
`feeds.css`: add the class `tis-posts` or `tis-videos` plus `is-a` / `is-b` / `is-c` (samples 1 / 2 / 3) to the page builder section.
Planned home of the CSS: `templates/thamerschools/css/custom.css`. The pages themselves only need the class, the small title and the heading.
Video pictures in the samples are school photos: YouTube pictures could not be loaded in the test environment.
Settings to change with the design: YouTubeR `cols`, `rows`, `size`; inGallery number of posts (sample 2 shows 12).

## Videos page: live since 24 December 2026 (sample 2)

- `videos.css` is in the Custom CSS of template styles 20 and 23 (backups 2078-2081, 2083-2086), not in `custom.css`: browsers keep that file for 7 days.
- Page 3 (backup 2082): section class `tis-videos`, a text block with the small title and the H1, and `size="standard"` in the shortcode (sharp pictures; `maxres` is missing for some videos).
- To use the design elsewhere: add the shortcode to a page builder section and give that section the CSS class `tis-videos`. Keep `cols` at its default (1).

Posts, sample 4 (`is-d`): newest post large, others four in a row; 17 posts per page fill the rows. Not live.

## Posts page: live since 24 December 2026 (sample 4)

- `posts.css` is in the Custom CSS of template styles 20 and 23 (backups 2087-2090); page 6 (backup 2091): section class `tis-posts`, text block with small title and H1, shortcode unchanged.
- Number of posts per page is set in inGallery (gallery 1, not reachable through Site Manager): 20 now, 17 fills the rows on the first view.
- Reuse: add an `[ingallery id="..."]` shortcode to a page builder section and give that section the CSS class `tis-posts`.

Videos: playlist button ("Uploads") removed on 24 December 2026 with `display="header,title,date,channel,description,meta,duration"` in the shortcode (backup 2092); add `playlists` to bring it back.

## Posts and Videos in the News layout: live since 24 December 2026 (replaces the two designs above)

- `news-layout/feeds.css` replaced `videos.css` and `posts.css` in the Custom CSS of styles 20 and 23 (backups 2093-2096); pages 3 and 6 (backups 2097, 2098).
- Items 1-3 = Latest, 4-9 = More (green band), 10 and later = archive list; new items move everything down by themselves.
- Section: class `tis-posts` or `tis-videos`; first text block = small title + H1 `tis-feed-h`, then the shortcode, then two text blocks with `h2.tis-feed-h.is-more` and `h2.tis-feed-h.is-archive`. These headings stay hidden until there are enough items.
- Videos shortcode: `rows="19"` = number of videos at first (3 + 6 + 10); keep `cols` at 1.

Posts archive as cards (picture and title, four in a row, two on phones) since 24 December 2026: `news-layout/feeds.css` updated in styles 20 and 23 (backups 2099-2102). The Videos archive is still a list. 21 posts per page in inGallery fill three archive rows (20 now).

Posts archive shows 4 posts at first, the rest after "Load More" (24 December 2026, styles 20 and 23, backups 2103-2106). It uses inGallery's `data-page` mark: 4, then 28, 48 and all, so rows stay full while more can be loaded. Keep inGallery at 20 posts per page (this replaces the advice of 21).

Videos archive as cards (picture and title, four in a row, two on phones), 8 at first, the rest after "Load more" (24 December 2026; styles 20 and 23, backups 2107-2110; page 3, backup 2111). `rows="20"` in the shortcode; the last three loaded videos wait until the next click, so rows stay full.

Posts archive: 8 posts at first (4 and 4) instead of 4, then 28, 48 and all (24 December 2026; styles 20 and 23, backups 2112-2115).
