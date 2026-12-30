# News articles: samples for the SP Page Builder content (not live)

17 published News articles share one structure: introduction (text block), post or video (raw HTML or video), then two or three titles (heading) each with a text block. Three samples, drawn over the Job Fair and Silver Jubilee stories with the text unchanged. `base.css` is common, `s1.css` to `s3.css` are the samples.

The layouts are stored with `extension = com_content` in `#__sppagebuilder`. The page tools of Site Manager do not open them, so they are read and saved with the database tools (the table is ticked under Database for www).

**Chosen: sample 1.** `tis-n.css` is added at the end of `tis-article.css` (live on www). `tf.py` makes the new layouts: classes, native sizes and colours and titles as H2. The last section has no box (asked 30 December). Text, links, videos, posts and photos are not changed.

`before/` holds the 17 original layouts (checked with a checksum), `after/` the new ones; the first number is the SP Page Builder id. They are saved with `db_execute` on `#__sppagebuilder` (administrator approval each time), all 17 in one statement.

Status: all 17 are live since 30 December 2026 (www log 6551, backup 2234; styles backup 2235). Checked live: text, links and media as before, one H1, no overflow.
