# News articles: samples for the SP Page Builder content (not live)

17 published News articles share one structure: introduction (text block), post or video (raw HTML or video), then two or three titles (heading) each with a text block. Three samples, drawn over the Job Fair and Silver Jubilee stories with the text unchanged. `base.css` is common, `s1.css` to `s3.css` are the samples.

Site Manager's page tools only open normal SP Page Builder pages, not the layouts stored for articles (`extension = com_content` in `#__sppagebuilder`), so the layouts can't be read or saved yet.

**Chosen: sample 1.** `tis-n.css` is added at the end of `tis-article.css` (live on www). `tf.py` makes the new layouts: classes, native sizes and colours, titles as H2, and the last section in its own row with the green panel. Text, links, videos, posts and photos are not changed.

`before/` holds the 17 original layouts (checked with a checksum), `after/` the new ones; the first number is the SP Page Builder id. They are saved with `db_execute` on `#__sppagebuilder` (administrator approval each time): first id 156 (Job Fair), then the other 16 in one statement.

Status: Job Fair (id 156) is live (www log 6503, backup 2229). The other 16 wait for approval 61.
