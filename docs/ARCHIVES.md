# Archive controls

**Appearance → Customize → Archives** controls Category, Tag, Author and the configured Posts page cards. By default, dates and excerpts are shown. The date is the last update if it is later than publication, otherwise publication; the **Published** option always shows the publication date. Date, search and front-page cards are unaffected.

Archive headers display the WordPress term description or author bio. The Posts page uses its saved excerpt or first intro paragraph. Archive descriptions and card labels use the theme text domain.

The normal theme SEO head owns archive meta descriptions. It uses explicit term/page SEO metadata first, then the term description, author bio or Posts page excerpt, with a short generic fallback for an empty source. Plain text is shortened to about 155 characters. The existing native SEO detection defers to supported SEO plugins. Turn **Output archive meta descriptions** off for an unrecognized producer; this does not hide the visible intro.

## Hooks

| Hook | Value | Context argument |
| --- | --- | --- |
| `sia_ancf_archive_show_date` | Boolean | Card post ID |
| `sia_ancf_archive_date_type` | `updated` or `published` | Card post ID |
| `sia_ancf_archive_show_excerpt` | Boolean | Card post ID |
| `sia_ancf_archive_meta_description_enabled` | Boolean, affects the HTML meta tag only | Queried object |

A child theme can disable archive excerpts with `add_filter('sia_ancf_archive_show_excerpt', '__return_false');`.
