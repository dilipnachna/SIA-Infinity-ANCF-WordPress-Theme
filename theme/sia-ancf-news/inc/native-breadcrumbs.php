<?php
/** Site-agnostic, script-free navigation and matching breadcrumb schema. */
if (!defined('ABSPATH')) {
    exit;
}

function sia_ancf_breadcrumbs_clean_separator($value): string {
    return is_string($value) ? wp_html_excerpt(sanitize_text_field($value), 12, '') : '/';
}

add_action('customize_register', static function (WP_Customize_Manager $customizer): void {
    $section = 'sia_ancf_breadcrumbs';
    $customizer->add_section($section, [
        'title' => __('Breadcrumbs', 'sia-ancf-news'), 'priority' => 161,
    ]);
    $controls = [
        'enabled' => [__('Enable breadcrumbs', 'sia-ancf-news'), true, 'checkbox', 'rest_sanitize_boolean'],
        'show_current' => [__('Show the current post or page title', 'sia-ancf-news'), true, 'checkbox', 'rest_sanitize_boolean'],
        'separator' => [__('Separator', 'sia-ancf-news'), '/', 'text', 'sia_ancf_breadcrumbs_clean_separator'],
        'schema_enabled' => [__('Output BreadcrumbList JSON-LD', 'sia-ancf-news'), true, 'checkbox', 'rest_sanitize_boolean'],
    ];
    foreach ($controls as $suffix => [$label, $default, $type, $sanitize]) {
        $id = $section . '_' . $suffix;
        $customizer->add_setting($id, ['type' => 'theme_mod', 'default' => $default, 'sanitize_callback' => $sanitize]);
        $control = ['section' => $section, 'label' => $label, 'type' => $type];
        if ($suffix === 'schema_enabled') {
            $control['description'] = __('The theme suppresses its schema when it detects a supported SEO provider. Turn this off for other schema producers.', 'sia-ancf-news');
        }
        $customizer->add_control($id, $control);
    }
});

function sia_ancf_breadcrumbs_primary_category(int $post_id): ?WP_Term {
    $categories = get_the_category($post_id);
    if (!$categories) {
        return null;
    }
    foreach (['_yoast_wpseo_primary_category', 'rank_math_primary_category', '_rank_math_primary_category'] as $key) {
        $primary = absint(get_post_meta($post_id, $key, true));
        foreach ($categories as $category) {
            if ($primary === (int) $category->term_id) {
                return $category;
            }
        }
    }
    return reset($categories);
}

function sia_ancf_breadcrumbs_term_rows(WP_Term $term): array {
    $trail = [];
    $ids = is_taxonomy_hierarchical($term->taxonomy)
        ? array_reverse(get_ancestors($term->term_id, $term->taxonomy, 'taxonomy'))
        : [];
    foreach (array_merge($ids, [$term->term_id]) as $id) {
        $node = (int) $id === (int) $term->term_id ? $term : get_term((int) $id, $term->taxonomy);
        if ($node instanceof WP_Term) {
            $url = get_term_link($node);
            if (is_string($url)) {
                $trail[] = ['label' => $node->name, 'url' => $url, 'current' => false];
            }
        }
    }
    return $trail;
}

/** Shared item list. Resolve it once per main query so HTML and schema agree. */
function sia_ancf_breadcrumbs_trail(): array {
    global $wp_query;
    if (!$wp_query instanceof WP_Query || is_front_page() || is_404() || is_admin() || is_feed() || is_preview() || is_embed()) {
        return [];
    }
    static $resolved;
    $resolved ??= new WeakMap();
    if (isset($resolved[$wp_query])) {
        return $resolved[$wp_query];
    }

    $object = get_queried_object();
    if (!rest_sanitize_boolean(apply_filters('sia_ancf_breadcrumbs_enabled', get_theme_mod('sia_ancf_breadcrumbs_enabled', true), $object))) {
        return $resolved[$wp_query] = [];
    }
    $home = home_url('/');
    $rows = [['label' => __('Home', 'sia-ancf-news'), 'url' => $home, 'current' => false]];
    $current = null;
    $show_title = rest_sanitize_boolean(get_theme_mod('sia_ancf_breadcrumbs_show_current', true));

    if (is_singular(['post', 'page']) && $object instanceof WP_Post) {
        if (is_single()) {
            $category = sia_ancf_breadcrumbs_primary_category($object->ID);
            if ($category !== null) {
                $rows = array_merge($rows, sia_ancf_breadcrumbs_term_rows($category));
            }
        } else {
            foreach (array_reverse(get_post_ancestors($object)) as $ancestor_id) {
                $ancestor = get_post($ancestor_id);
                if ($ancestor instanceof WP_Post && $ancestor->post_status === 'publish') {
                    $rows[] = ['label' => get_the_title($ancestor), 'url' => get_permalink($ancestor), 'current' => false];
                }
            }
        }
        if ($show_title) {
            $current = ['label' => get_the_title($object) ?: __('Untitled', 'sia-ancf-news'), 'url' => get_permalink($object)];
        }
    } elseif ((is_category() || is_tag()) && $object instanceof WP_Term) {
        $terms = sia_ancf_breadcrumbs_term_rows($object);
        $current = array_pop($terms);
        $rows = array_merge($rows, $terms);
    } elseif (is_author() && $object instanceof WP_User) {
        $current = ['label' => $object->display_name, 'url' => get_author_posts_url($object->ID)];
    } elseif (is_date()) {
        $year = (int) get_query_var('year');
        $month = (int) get_query_var('monthnum');
        $day = (int) get_query_var('day');
        // Plain permalinks can supply these parts together in the m query var.
        $compact = (string) get_query_var('m');
        $year = $year ?: (int) substr($compact, 0, 4);
        $month = $month ?: (int) substr($compact, 4, 2);
        $day = $day ?: (int) substr($compact, 6, 2);
        if (!$year) {
            return $resolved[$wp_query] = [];
        }
        $date_rows = [['label' => (string) $year, 'url' => get_year_link($year), 'current' => false]];
        if (is_month() || is_day()) {
            $month = max(1, min(12, $month));
            $date_rows[] = ['label' => wp_date('F Y', gmmktime(12, 0, 0, $month, 1, $year), new DateTimeZone('UTC')), 'url' => get_month_link($year, $month), 'current' => false];
        }
        if (is_day()) {
            $day = max(1, min(31, $day));
            $date_rows[] = ['label' => wp_date(get_option('date_format'), gmmktime(12, 0, 0, $month, $day, $year), new DateTimeZone('UTC')), 'url' => get_day_link($year, $month, $day)];
        }
        $current = array_pop($date_rows);
        $rows = array_merge($rows, $date_rows);
    } elseif (is_search()) {
        $current = ['label' => __('Search results', 'sia-ancf-news'), 'url' => get_search_link(get_search_query(false))];
    } elseif (is_home()) {
        $current = ['label' => $object instanceof WP_Post ? get_the_title($object) : __('Posts', 'sia-ancf-news'),
            'url' => $object instanceof WP_Post ? get_permalink($object) : get_pagenum_link(1, false)];
    } else {
        return $resolved[$wp_query] = [];
    }

    if (is_array($current)) {
        $current['current'] = true;
        $rows[] = $current;
    }

    /**
     * Filters ordered breadcrumb rows: label (plain text), url (HTTP(S)), current (bool).
     * The second argument is the current queried object, or null.
     */
    $filtered = apply_filters('sia_ancf_breadcrumbs_items', $rows, $object);
    $rows = is_array($filtered) ? $filtered : $rows;
    $out = [];
    $last = null;
    $seen = [];
    foreach ($rows as $row) {
        if (!is_array($row) || !is_string($row['label'] ?? null) || !is_string($row['url'] ?? null)) {
            continue;
        }
        $label = trim(html_entity_decode(wp_strip_all_tags($row['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $url = esc_url_raw($row['url'], ['http', 'https']);
        if ($label === '' || !preg_match('~^https?://~i', $url)) {
            continue;
        }
        $item = ['label' => $label, 'url' => $url, 'current' => !empty($row['current'])];
        if ($item['current']) {
            $last = $item;
        } elseif (!isset($seen[$url])) {
            $seen[$url] = true;
            $out[] = $item;
        }
    }
    if ($last !== null) {
        $out[] = $last;
    }

    return $resolved[$wp_query] = $out;
}

function sia_ancf_breadcrumbs_render(): void {
    $trail = sia_ancf_breadcrumbs_trail();
    if (!$trail) {
        return;
    }
    $separator = sia_ancf_breadcrumbs_clean_separator(apply_filters(
        'sia_ancf_breadcrumbs_separator',
        get_theme_mod('sia_ancf_breadcrumbs_separator', '/'),
        get_queried_object()
    ));
    echo '<nav class="site-breadcrumbs" aria-label="' . esc_attr__('Breadcrumb', 'sia-ancf-news') . '"><ol>';
    foreach ($trail as $position => $row) {
        echo '<li' . ($row['current'] ? ' aria-current="page"' : '') . '>';
        if ($position > 0 && $separator !== '') {
            echo '<span class="site-breadcrumbs__separator" aria-hidden="true">' . esc_html($separator) . '</span>';
        }
        if ($row['current']) {
            echo '<span>' . esc_html($row['label']) . '</span>';
        } else {
            echo '<a href="' . esc_url($row['url']) . '">' . esc_html($row['label']) . '</a>';
        }
        echo '</li>';
    }
    echo '</ol></nav>' . "\n";
}

/** Prefer a known provider when active; the setting also covers unknown ones. */
function sia_ancf_breadcrumbs_other_schema_provider(): bool {
    return defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION')
        || defined('SEOPRESS_VERSION') || defined('THE_SEO_FRAMEWORK_VERSION');
}

function sia_ancf_breadcrumbs_schema(): ?array {
    $trail = sia_ancf_breadcrumbs_trail();
    if (count($trail) < 2 || !(bool) get_option('blog_public')) {
        return null;
    }
    $enabled = rest_sanitize_boolean(get_theme_mod('sia_ancf_breadcrumbs_schema_enabled', true))
        && !sia_ancf_breadcrumbs_other_schema_provider();
    if (!rest_sanitize_boolean(apply_filters('sia_ancf_breadcrumbs_schema_enabled', $enabled, get_queried_object()))) {
        return null;
    }
    $items = [];
    foreach ($trail as $index => $row) {
        $item = ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $row['label']];
        if (!$row['current']) {
            $item['item'] = $row['url'];
        }
        $items[] = $item;
    }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
}

add_action('wp_head', static function (): void {
    $schema = sia_ancf_breadcrumbs_schema();
    if ($schema !== null) {
        $json = wp_json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
        if (is_string($json)) {
            echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
        }
    }
}, 20);
