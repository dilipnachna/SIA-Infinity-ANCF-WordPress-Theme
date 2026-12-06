<?php
/** Site-agnostic archive presentation settings and metadata fallbacks. */
if (!defined('ABSPATH')) { exit; }

function sia_ancf_archive_sanitize_date_type($value): string {
    return $value === 'published' ? 'published' : 'updated';
}

add_action('customize_register', static function (WP_Customize_Manager $c): void {
    $section = 'sia_ancf_archives';
    $c->add_section($section, ['title' => __('Archives', 'sia-ancf-news'), 'priority' => 163]);
    foreach ([
        'sia_ancf_archive_show_date' => __('Show date on archive cards', 'sia-ancf-news'),
        'sia_ancf_archive_show_excerpt' => __('Show excerpt on archive cards', 'sia-ancf-news'),
        'sia_ancf_archive_meta_description_enabled' => __('Output archive meta descriptions', 'sia-ancf-news'),
    ] as $key => $label) {
        $c->add_setting($key, ['type'=>'theme_mod', 'default'=>true, 'sanitize_callback'=>'rest_sanitize_boolean']);
        $control = ['section'=>$section, 'label'=>$label, 'type'=>'checkbox'];
        if ($key === 'sia_ancf_archive_meta_description_enabled') {
            $control['description'] = __('The theme defers to supported SEO plugins. Turn this off if another service emits archive descriptions.', 'sia-ancf-news');
        }
        $c->add_control($key, $control);
    }
    $c->add_setting('sia_ancf_archive_date_type', [
        'type' => 'theme_mod', 'default' => 'updated', 'sanitize_callback' => 'sia_ancf_archive_sanitize_date_type',
    ]);
    $c->add_control('sia_ancf_archive_date_type', [
        'section' => $section, 'label' => __('Archive card date type', 'sia-ancf-news'), 'type' => 'select',
        'choices' => [
            'updated' => __('Last Updated (or Published if unchanged)', 'sia-ancf-news'),
            'published' => __('Published', 'sia-ancf-news'),
        ],
    ]);
});

function sia_ancf_archive_supported(): bool {
    return !is_front_page() && (is_category() || is_tag() || is_author() || is_home());
}

function sia_ancf_archive_card_date(int $post_id): string {
    $show = apply_filters('sia_ancf_archive_show_date', get_theme_mod('sia_ancf_archive_show_date', true), $post_id);
    if (!rest_sanitize_boolean($show)) { return ''; }
    $type = sia_ancf_archive_sanitize_date_type(apply_filters('sia_ancf_archive_date_type', get_theme_mod('sia_ancf_archive_date_type', 'updated'), $post_id));
    $published = get_post_datetime($post_id, 'date', 'gmt');
    $modified = get_post_datetime($post_id, 'modified', 'gmt');
    $updated = $type === 'updated' && $published && $modified && $modified > $published;
    $when = $updated ? $modified : $published;
    if (!$when) { return ''; }
    $label = wp_date(get_option('date_format'), $when->getTimestamp());
    return '<time datetime="' . esc_attr($when->format(DATE_W3C)) . '" data-date-type="' . ($updated ? 'updated' : 'published') . '">' . esc_html($label) . '</time>';
}

function sia_ancf_archive_card_show_excerpt(int $post_id): bool {
    return rest_sanitize_boolean(apply_filters('sia_ancf_archive_show_excerpt', get_theme_mod('sia_ancf_archive_show_excerpt', true), $post_id));
}

/** Raw excerpt only: never expose content from a protected Posts page. */
function sia_ancf_archive_posts_page(): ?WP_Post {
    $page = absint(get_option('page_for_posts'));
    $object = $page > 0 ? get_post($page) : null;
    return $object instanceof WP_Post && $object->post_status === 'publish' && $object->post_password === '' ? $object : null;
}

add_filter('get_the_archive_description', static function (string $description): string {
    // An author template calls this before the loop sets the author global.
    if (is_author() && trim($description) === '') {
        $author = get_queried_object();
        if ($author instanceof WP_User) {
            return wpautop(esc_html((string) get_the_author_meta('description', $author->ID)));
        }
    }
    return $description;
});

/** Use an explicit excerpt first, or one introductory paragraph without running blocks or shortcodes. */
function sia_ancf_archive_posts_intro(WP_Post $page): string {
    $excerpt = trim(strip_shortcodes($page->post_excerpt));
    if ($excerpt !== '') {
        return $excerpt;
    }
    if (preg_match_all('~<p(?:\s[^>]*)?>(.*?)</p>~is', $page->post_content, $matches)) {
        foreach ($matches[1] as $candidate) {
            $candidate = trim(strip_shortcodes($candidate));
            if (trim(wp_strip_all_tags($candidate)) !== '') {
                return $candidate;
            }
        }
    }
    return '';
}

function sia_ancf_archive_render_posts_intro(): void {
    $page = sia_ancf_archive_posts_page();
    $intro = $page ? sia_ancf_archive_posts_intro($page) : '';
    if ($intro !== '') {
        echo '<div class="archive-description">' . wp_kses_post(wpautop($intro)) . '</div>';
    }
}

function sia_ancf_archive_meta_text(): string {
    $object = get_queried_object();
    $candidates = [];
    if ((is_category() || is_tag()) && $object instanceof WP_Term) {
        $candidates[] = (string) get_term_meta($object->term_id, '_sia_term_seo_description', true);
        $candidates[] = term_description($object);
        /* translators: %s: category or tag name. */
        $candidates[] = sprintf(is_tag() ? __('Posts tagged “%s”.', 'sia-ancf-news') : __('Browse articles in “%s”.', 'sia-ancf-news'), $object->name);
    } elseif (is_author() && $object instanceof WP_User) {
        $candidates[] = (string) get_the_author_meta('description', $object->ID);
        /* translators: %s: author display name. */
        $candidates[] = sprintf(__('Browse articles by %s.', 'sia-ancf-news'), $object->display_name);
    } elseif (is_home()) {
        $page = sia_ancf_archive_posts_page();
        if ($page) {
            $candidates[] = sia_ancf_seo_post_value($page->ID, '_sia_seo_description');
            $template = sia_ancf_seo_post_value($page->ID, '_sia_seo_description_template', 'rank_math_description');
            $candidates[] = $template !== '' ? sia_ancf_seo_template($template, $page) : '';
            $candidates[] = sia_ancf_archive_posts_intro($page);
        }
        $candidates[] = __('Browse the latest posts, reporting and guides.', 'sia-ancf-news');
    }
    foreach ($candidates as $candidate) {
        $plain = html_entity_decode(wp_strip_all_tags(strip_shortcodes((string) $candidate), true), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = trim((string) preg_replace('/\s+/u', ' ', $plain));
        if ($plain !== '') {
            $cut = wp_html_excerpt($plain, 154, '');
            if ($cut === $plain) { return $plain; }
            $whole_words = preg_replace('/\s+\S*$/u', '', $cut);
            return rtrim(is_string($whole_words) && $whole_words !== '' ? $whole_words : $cut, ' ,;:') . '…';
        }
    }
    return '';
}

function sia_ancf_archive_meta_description_enabled(): bool {
    return rest_sanitize_boolean(apply_filters(
        'sia_ancf_archive_meta_description_enabled',
        get_theme_mod('sia_ancf_archive_meta_description_enabled', true),
        get_queried_object()
    ));
}
