# Native breadcrumbs

The theme renders semantic breadcrumbs above single-post, page and supported archive/search headers. No frontend JavaScript or separate stylesheet is loaded. The front page, 404s, feeds, preview and embeds are excluded.

In **Appearance → Customize → Breadcrumbs**, turn the trail on or off, show or hide the current post/page title, change the separator (default `/`), or disable the JSON-LD separately. Settings use theme mods. The current item, when shown, is plain text with `aria-current="page"`. Categories use valid Yoast/Rank Math primary-category metadata or the first assigned category, then include its ancestors.

The same resolved trail supplies the visible navigation and one JSON-LD BreadcrumbList. Schema is disabled on private sites and for trails with fewer than two items. The theme defers to common active SEO providers (Yoast SEO, Rank Math, AIOSEO, SEOPress and The SEO Framework); for providers not detected, disable theme schema if they output a BreadcrumbList. If a detected provider has its breadcrumb schema disabled, a child theme can re-enable the theme schema after checking the rendered source. Only one producer should emit it.

## Developer filters

Each filter receives the queried object as the second argument (or `null` where not applicable). Child themes should use these hooks rather than editing the module.

| Filter | Value |
| --- | --- |
| `sia_ancf_breadcrumbs_enabled` | Boolean, default true. |
| `sia_ancf_breadcrumbs_items` | Ordered rows of `['label' => string, 'url' => string, 'current' => bool]`; the same filtered trail drives HTML and schema. Return an empty array to suppress both. |
| `sia_ancf_breadcrumbs_separator` | Plain text (up to 12 characters); an empty string omits the separator. |
| `sia_ancf_breadcrumbs_schema_enabled` | Boolean calculated from the schema setting and provider detection. Return false to disable only theme JSON-LD. |

```php
add_filter('sia_ancf_breadcrumbs_schema_enabled', '__return_false');
```
