<?php
/** Portable single-post presentation and recommendation policy. */
if (!defined('ABSPATH')) { exit; }

add_action('customize_register', static function (WP_Customize_Manager $c): void {
    $c->add_section('sia_ancf_single_post', ['title' => __('Single Post', 'sia-ancf-news'), 'priority' => 162]);
    foreach ([
        'sia_ancf_reading_time_enabled' => __('Show reading time', 'sia-ancf-news'),
        'sia_ancf_share_buttons_enabled' => __('Show share buttons', 'sia-ancf-news'),
    ] as $key => $label) {
        $c->add_setting($key, ['type' => 'theme_mod', 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean']);
        $c->add_control($key, ['section' => 'sia_ancf_single_post', 'label' => $label, 'type' => 'checkbox']);
    }
});

function sia_ancf_related_posts_count(int $post_id): int {
    $value = apply_filters('sia_ancf_related_posts_count', 3, $post_id);
    return is_numeric($value) ? max(0, min(6, (int) $value)) : 3;
}

/** Topical matches with shared tags first, followed by the exact primary category. */
function sia_ancf_single_related_ids(int $post_id, array $pool, int $limit): array {
    if ($limit < 1) { return []; }
    $tags = wp_get_post_tags($post_id, ['fields' => 'ids']);
    $tags = is_array($tags) ? $tags : [];
    $primary = sia_ancf_breadcrumbs_primary_category($post_id);
    $ranked = apply_filters('sia_ancf_news_related_story_ids', $pool, $post_id, 18, []);
    $selected = [];
    $category_ranked = [];
    $eligible = static function (int $id) use ($post_id): bool {
        return $id > 0 && $id !== $post_id && get_post_type($id) === 'post'
            && get_post_status($id) === 'publish' && get_post_field('post_password', $id) === '';
    };
    if (is_array($ranked)) {
        foreach ($ranked as $id) {
            $id = absint($id);
            if (!$eligible($id)) { continue; }
            if ($tags && has_term($tags, 'post_tag', $id)) {
                $selected[$id] = $id;
            } elseif ($primary && has_category((int) $primary->term_id, $id)) {
                $category_ranked[$id] = $id;
            }
        }
    }
    $selected += $category_ranked;
    if ($primary && count($selected) < $limit) {
        $query = new WP_Query([
            'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false,
            'category__in' => [(int) $primary->term_id], 'post__not_in' => array_merge([$post_id], array_values($selected)),
            'posts_per_page' => $limit - count($selected), 'fields' => 'ids',
            'ignore_sticky_posts' => true, 'no_found_rows' => true, 'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
        ]);
        foreach ($query->posts as $id) {
            $id = absint($id);
            if ($eligible($id)) { $selected[$id] = $id; }
        }
    }
    return array_slice(array_values($selected), 0, $limit);
}

function sia_ancf_reading_time(int $post_id): ?int {
    if (get_post_type($post_id) !== 'post' || !rest_sanitize_boolean(get_theme_mod('sia_ancf_reading_time_enabled', true))) {
        return null;
    }
    $wpm = apply_filters('sia_ancf_reading_time_wpm', 200, $post_id);
    $wpm = is_numeric($wpm) ? max(1, min(1000, (int) $wpm)) : 200;
    $raw = strip_shortcodes((string) get_post_field('post_content', $post_id, 'raw'));
    $plain = html_entity_decode(wp_strip_all_tags(str_replace('><', '> <', $raw), true), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    // Count written words including accents and combining marks.
    $words = preg_match_all("/[\\p{L}\\p{N}][\\p{L}\\p{N}\\p{M}]*(?:[’'-][\\p{L}\\p{N}\\p{M}]+)*/u", $plain);
    return max(1, (int) ceil($words / $wpm));
}

function sia_ancf_single_share_buttons(int $post_id): void {
    if (get_post_type($post_id) !== 'post' || post_password_required($post_id)
        || !rest_sanitize_boolean(apply_filters('sia_ancf_share_buttons_enabled', get_theme_mod('sia_ancf_share_buttons_enabled', true), $post_id))) {
        return;
    }
    $url = (string) get_permalink($post_id);
    if (!$url) { return; }
    $title = html_entity_decode(wp_strip_all_tags(get_the_title($post_id)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $encoded = rawurlencode($url);
    $channels = [
        [__('WhatsApp', 'sia-ancf-news'), 'https://wa.me/?text=' . rawurlencode($title . ' ' . $url), '<path d="M3 21l1.4-4.4a8.5 8.5 0 1 1 3.1 3.1L3 21zM9 8c-2 2 3 7 5 6l1-1m-6-5 1 2m5 3 2 1"/>'],
        [__('X', 'sia-ancf-news'), 'https://twitter.com/intent/tweet?url=' . $encoded . '&text=' . rawurlencode($title), '<path d="M4 3h4l12 18h-4L4 3zm16 0L4 21"/>'],
        [__('Facebook', 'sia-ancf-news'), 'https://www.facebook.com/sharer/sharer.php?u=' . $encoded, '<path d="M14 21v-8h3l.5-4H14V7c0-1 .5-2 2-2h2V2h-3c-4 0-5 2-5 5v2H7v4h3v8"/>'],
    ];
    $svg = '<svg width="17" height="17" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">';
    echo '<div class="sia-share" role="group" aria-label="' . esc_attr__('Share this post', 'sia-ancf-news') . '">';
    foreach ($channels as [$label,$href,$icon]) {
        echo '<a href="' . esc_url($href) . '" target="_blank" rel="noopener noreferrer">' . $svg . $icon . '</svg>' . esc_html($label) . '</a>';
    }
    $copy_id = wp_unique_id('sia-copy-link-');
    echo '<button type="button" hidden id="' . esc_attr($copy_id) . '" data-url="' . esc_attr($url)
        . '" data-copied="' . esc_attr__('Copied', 'sia-ancf-news') . '" data-manual="' . esc_attr__('Copy this link:', 'sia-ancf-news') . '">'
        . $svg . '<path d="M8 16l8-8m-7 2 3-3a4 4 0 0 1 6 6l-3 3m-6-6-3 3a4 4 0 0 0 6 6l3-3"/></svg><span>'
        . esc_html__('Copy Link', 'sia-ancf-news') . '</span></button><span class="screen-reader-text" role="status"></span></div>';
    wp_print_inline_script_tag('(function(){const b=document.getElementById(' . wp_json_encode($copy_id) . ');if(!b)return;'
        . 'b.hidden=false;const l=b.querySelector("span"),s=b.nextElementSibling,t=l.textContent;let timer;'
        . 'b.addEventListener("click",async()=>{try{await navigator.clipboard.writeText(b.dataset.url);'
        . 'clearTimeout(timer);l.textContent=s.textContent=b.dataset.copied;timer=setTimeout(()=>{l.textContent=t;s.textContent="";},1800);'
        . '}catch(e){window.prompt(b.dataset.manual,b.dataset.url);}});})();');
}

function sia_ancf_author_monogram(string $name): string {
    $parts = preg_split('/[^\p{L}\p{N}\p{M}]+/u', $name, -1, PREG_SPLIT_NO_EMPTY);
    $mark = '';
    foreach (array_slice($parts ?: [], 0, 2) as $part) {
        if (preg_match('/^\X/u', $part, $m)) { $mark .= $m[0]; }
    }
    return $mark !== '' ? (function_exists('mb_strtoupper') ? mb_strtoupper($mark, 'UTF-8') : strtoupper($mark)) : '?';
}

function sia_ancf_author_avatar(WP_User $user, int $size = 56): void {
    $avatar = get_option('show_avatars') ? get_avatar($user->ID, $size, '', '', ['loading' => 'lazy', 'decoding' => 'async']) : false;
    echo '<div class="author-box__avatar" aria-hidden="true">';
    if (is_string($avatar) && $avatar !== '') {
        echo wp_kses_post($avatar);
    } else {
        echo esc_html(sia_ancf_author_monogram($user->display_name));
    }
    echo '</div>';
}

function sia_ancf_single_author_box(int $post_id): void {
    $user = get_userdata((int) get_post_field('post_author', $post_id));
    if (!$user instanceof WP_User) { return; }
    echo '<aside class="author-box" aria-label="' . esc_attr__('About the author', 'sia-ancf-news') . '">';
    sia_ancf_author_avatar($user);
    echo '<div class="author-box__details"><strong class="author-box__name">' . esc_html($user->display_name) . '</strong>';
    $bio = trim((string) get_user_meta($user->ID, 'description', true));
    if ($bio !== '') { echo '<p>' . esc_html($bio) . '</p>'; }
    echo '<a href="' . esc_url(get_author_posts_url($user->ID)) . '">' . esc_html__('View all posts by this author', 'sia-ancf-news') . '</a></div></aside>';
}
