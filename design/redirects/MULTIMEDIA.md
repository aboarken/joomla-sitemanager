# Old Multimedia menus: RSSEO redirects (27 December 2026)

RSSEO only, never Joomla Redirect. `multimedia_plan.json` holds the 112 new rows (approval 54, ids from 1713) and the 91 older rows with corrected targets (approval 53).

- `{*}` in the old address stands for any text; RSSEO cannot carry it over to the new address. An exact row wins over a `{*}` row (tested).
- Never use `multimedia/publications/news{*}`: it would also match `newsletters`.
- `news?start=N` is the only form not covered. Row 14 (`subscribe-now`) was left as it is.
- Undo: `log_restore` on the two `db_execute` log entries.
