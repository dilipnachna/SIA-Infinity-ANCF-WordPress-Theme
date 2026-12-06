# Native table of contents

The theme renders a collapsed HTML disclosure on single posts. It adds no frontend JavaScript. The settings in **Appearance → Customize → Table of Contents** are stored as theme mods and default to enabled, a four-H2 minimum, and the translated label “On this page.” A blank label restores the translated default.

An H2 with the `.no-toc` class or `data-no-toc="true"` counts toward the minimum but does not get a list entry. The disclosure is inserted before the first non-excluded H2. Existing heading IDs are preserved.

## Developer hooks

All filters receive the current `WP_Post` as their second argument (or `null` outside normal post rendering). Filter values override Customizer values for that render.

| Filter | Value |
| --- | --- |
| `sia_ancf_toc_enabled` | Boolean. Return false to suppress the ToC. |
| `sia_ancf_toc_min_headings` | Minimum number of body H2s, clamped to 1–100. |
| `sia_ancf_toc_label` | Plain-text disclosure label; an empty value uses the translated default. |
| `sia_ancf_toc_headings` | Ordered rows of `['id' => string, 'title' => string]`. Remove, reorder, or rename entries. IDs must match eligible H2s; duplicate or unknown IDs are ignored. Return an empty array to omit the ToC. |

Example in a child theme:

```php
add_filter('sia_ancf_toc_min_headings', static function ($minimum, $post) {
    return $post instanceof WP_Post && has_category('tutorials', $post) ? 3 : $minimum;
}, 10, 2);
```
