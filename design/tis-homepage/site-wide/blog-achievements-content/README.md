# Blog and Achievements content, and the social media embeds (www)

Same design as `news-content` (sample 1), made with native SP Page Builder add-ons.

- `build.py`: 40 existing layouts (13 blog, 27 achievements) and one clean embed code for the 35 articles with an Instagram or X post, news included.
- `conv.py`: the 11 older achievements (plain Joomla text, articles 264, 226, 202, 201, 200, 199, 198, 154, 153, 152, 151) as new SP Page Builder layouts. The original article text stays in Joomla.
- `send.py`: one UPDATE for the 54 changed layouts. `ins.py`: one INSERT for the 11 new ones. Both need approval in Site Manager.
- `before/` and `after/`: exact copies. `tis-article.css`: the full article stylesheet, uploaded once the requests are approved.

Embeds: Instagram and YouTube fill the text width (820px on desktop). X limits its own posts to 550px, so the post is centred in a full-width panel.
Undo: put the `before/` content back into `#__sppagebuilder`, and delete the 11 new rows.

Status: live since 30 December 2026 (requests 63 and 64, backups 2285 and 2286; stylesheet backup 2288).
