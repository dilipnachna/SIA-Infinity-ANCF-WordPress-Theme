# AI discovery and Markdown (ANCF 0.5.0-rc.20)

The theme's existing `native-discovery.php` module now offers virtual per-article
Markdown in addition to `/llms.txt` and `/llms-full.txt`. This is an optional
agent-readable representation, not a Google indexing or ranking feature.

## Behaviour

- A published, public, indexable WordPress post or page with a pretty canonical URL
  gets a `/path.md` alternate. `/path/index.md` is a compatible secondary URL.
- Each HTTP GET uses current stored editorial content, retaining source links,
  headings, lists, tables and byline/timestamps; no LLM call, no private shortcode
  execution, and no material copied to disk. Live shortcode widgets remain in
  the canonical HTML document. Markdown is sent with `text/markdown; charset=UTF-8`,
  a canonical Link header, noindex and no-cache headers. HEAD has no body.
- `llms.txt` points to the corresponding Markdown representation and always provides
  the original article URL. All public pages and posts are considered; proprietary
  SEO plugin policies can use the `sia_ancf_ai_discovery_public_post` filter.
- Native noindex, Rank Math and Yoast post meta, private/draft/password-protected
  entries and discouraged-public sites are excluded. Public routes cannot preview
  drafts via query strings. Original HTML, robots policy, canonical and XML sitemaps
  are not rewritten or blocked.
- `llms-full.txt` continues to serve a combined public article directory. The
  individual Markdown route lets agents fetch just the article they need.

## Removal

1. **Appearance → Customize → AI discovery** and uncheck **Enable AI discovery
   documents**; Publish. AI alternate/describedby HTML links disappear and the
   theme responds HTTP 404 to `llms.txt`, `llms-full.txt` and per-page Markdown.
2. A deleted, unpublished, password-protected, or noindex post no longer has a
   public Markdown version; the old slug is not used to leak its content.
3. Switching/removing the theme unloads the module and its virtual route handlers.
   No generated files, database tables, scheduled jobs or rewrite rules to clean.
   WordPress may keep the ordinary theme setting for reactivation.
4. Existing physical files, reverse-proxy rules, external crawler snapshots and CDN
   cached responses are outside the theme's control. Check for and purge them as
   appropriate; do not remove unrelated files.
5. To rollback code, restore the previous theme module or the previous release.
   The original robots.txt policy is unchanged and the original HTML posts remain.

## Staging checks

Use the real WordPress disposable integration tests in `tests/wordpress/`.
Check public, password protected, draft, private, noindex, removed and old URL,
HEAD, no-query preview, published site, switch off, article update; ensure HTML
canonical remains unchanged. Confirm Nginx/Apache/LiteSpeed forwards nonexistent
virtual .md and .txt paths to WordPress's normal front controller before deployment.
