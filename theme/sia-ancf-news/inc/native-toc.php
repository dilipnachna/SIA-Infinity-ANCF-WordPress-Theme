<?php
/** In-content guide navigation with native HTML disclosure. */
if (!defined('ABSPATH')) {
    exit;
}

add_action('init', static function (): void {
    if (!shortcode_exists('toc')) {
        add_shortcode('toc', static function (): string { return ''; });
    }
    if (!shortcode_exists('no_toc')) {
        add_shortcode('no_toc', static function (): string { return '<!-- sia-native-no-toc -->'; });
    }
}, 20);

/** Use language signals first, then exact assigned category slugs. */
function sia_ancf_guide_toc_labels(string $title, array $category_slugs, array $terms = []): array {
    $hindi = (bool) preg_match('/\p{Devanagari}/u', $title);
    foreach (array_merge($category_slugs, $terms) as $term) {
        $decoded = rawurldecode($term);
        if (preg_match('/\p{Devanagari}/u', $decoded) || preg_match('/(?:^|-)(?:hi|hindi)(?:-|$)/i', $decoded)) {
            $hindi = true;
            break;
        }
    }
    if ($hindi) {
        return ['इस लेख में', 'विषय सूची'];
    }

    $types = [
        'In this guide'   => ['travel', 'guide', 'guides', 'travel-guide', 'travel-guides'],
        'In this story'   => ['news', 'jaisalmer-news', 'local-news'],
        'In this profile' => ['biography', 'biographies', 'profile', 'profiles'],
    ];
    foreach ($types as $label => $slugs) {
        if (array_intersect($slugs, $category_slugs)) {
            return [$label, 'Table of Contents'];
        }
    }
    return ['On this page', 'Table of Contents'];
}

function sia_ancf_guide_toc_is_quick_summary(array $heading): bool {
    return in_array($heading['id'], ['at-a-glance', 'quick-hotel-comparison'], true)
        || (bool) preg_match('/^at\s+a\s+glance[.!:]?$/iu', trim($heading['text']));
}

/** Build navigation from rendered H2s without reserializing the rest of the article. */
function sia_ancf_guide_toc(string $content, ?WP_Post $post = null): string {
    $opt_out = '<!-- sia-native-no-toc -->';
    if (str_contains($content, $opt_out)) {
        return str_replace($opt_out, '', $content);
    }
    if (!method_exists('WP_HTML_Tag_Processor', 'next_token') || stripos($content, '<h2') === false
        || str_contains($content, 'data-sia-toc-insert=')
        || preg_match('~<nav\b[^>]*\bclass=["\'][^"\']*\bsite-toc\b~i', $content)) {
        return $content;
    }

    $scan = new WP_HTML_Tag_Processor($content);
    $headings = [];
    $reserved = [];
    $active = null;
    $template_depth = 0;
    $ordinal = 0;
    while ($scan->next_token()) {
        $tag = $scan->get_tag();
        if ($tag === 'TEMPLATE') {
            $template_depth = max(0, $template_depth + ($scan->is_tag_closer() ? -1 : 1));
            continue;
        }
        if ($tag === 'H2' && !$scan->is_tag_closer()) {
            ++$ordinal;
        }
        if ($template_depth > 0) {
            continue;
        }
        if ($tag && !$scan->is_tag_closer()) {
            $id = $scan->get_attribute('id');
            $name = $tag === 'A' ? $scan->get_attribute('name') : null;
            foreach ([$id, $name] as $target) {
                if (is_string($target) && $target !== '') {
                    $reserved[$target] = true;
                }
            }
            if ($tag === 'H2') {
                $active = $ordinal;
                $headings[$active] = ['id' => $id, 'text' => ''];
            } elseif ($active !== null && $tag === 'BR') {
                $headings[$active]['text'] .= ' ';
            } elseif ($active !== null && $tag === 'IMG') {
                $alt = $scan->get_attribute('alt');
                if (is_string($alt)) {
                    $headings[$active]['text'] .= ' ' . $alt . ' ';
                }
            }
        } elseif ($tag === 'H2') {
            $active = null;
        } elseif ($active !== null && $scan->get_token_type() === '#text') {
            $headings[$active]['text'] .= $scan->get_modifiable_text();
        }
    }
    if (count($headings) < 4) {
        return $content;
    }

    // A leading summary table is part of the introduction, even if it has an H2.
    $placement = null;
    foreach ($headings as $i => $heading) {
        if (!sia_ancf_guide_toc_is_quick_summary($heading)) {
            $placement = $i;
            break;
        }
    }
    $placement = $placement ?? array_key_first($headings);

    $new_ids = [];
    $items = [];
    $linked = [];
    foreach ($headings as $i => $heading) {
        $text = trim((string) preg_replace('/\s+/u', ' ', $heading['text']));
        $id = $heading['id'];
        if ($id === null) {
            // Decode WordPress's percent-encoded non-Latin slug for the HTML id.
            // Fragment links below encode it once, keeping the link standards-compliant.
            $base = rawurldecode(sanitize_title(wp_strip_all_tags($text)));
            $base = $base !== '' ? $base : 'section';
            $id = $base;
            for ($n = 2; isset($reserved[$id]); ++$n) {
                $id = $base . '-' . $n;
            }
            $reserved[$id] = true;
            $new_ids[$i] = $id;
        }
        // Never rewrite existing even malformed or duplicate IDs.
        if (sia_ancf_guide_toc_is_quick_summary($heading) || !is_string($id) || $id === '' || isset($linked[$id])) {
            continue;
        }
        $linked[$id] = true;
        $label = $text !== '' ? $text : __('Untitled section', 'sia-ancf-news');
        $items[] = '<li><a href="#' . esc_attr(rawurlencode($id)) . '">' . esc_html($label) . '</a></li>';
    }
    if (!$items) {
        return $content;
    }

    $category_slugs = [];
    $language_terms = [];
    if ($post !== null) {
        foreach (get_the_category($post->ID) as $category) {
            $category_slugs[] = $category->slug;
            $language_terms[] = $category->name;
        }
        $tags = get_the_tags($post->ID);
        if (is_array($tags)) {
            foreach ($tags as $tag) {
                $language_terms[] = $tag->slug;
                $language_terms[] = $tag->name;
            }
        }
    }
    [$label, $aria] = sia_ancf_guide_toc_labels($post ? $post->post_title : '', $category_slugs, $language_terms);
    $nav = '<nav class="site-toc" aria-label="' . esc_attr($aria)
        . '"><details><summary>' . esc_html($label) . '</summary><ol>'
        . implode('', $items) . '</ol></details></nav>' . "\n";
    $editor = new WP_HTML_Tag_Processor($content);
    $ordinal = 0;
    while ($editor->next_tag('H2')) {
        ++$ordinal;
        if (isset($new_ids[$ordinal])) {
            $editor->set_attribute('id', $new_ids[$ordinal]);
        }
        if ($ordinal === $placement) {
            $editor->set_attribute('data-sia-toc-insert', '1');
        }
    }
    $result = preg_replace_callback(
        '~<h2\b(?:[^<>"\']|"[^"]*"|\'[^\']*\')*>~i',
        static function (array $match) use ($nav): string {
            $marker = ' data-sia-toc-insert="1"';
            $tag = str_replace($marker, '', $match[0], $count);
            return $count === 1 ? $nav . $tag : $match[0];
        },
        $editor->get_updated_html()
    );
    return is_string($result) && str_contains($result, $nav) ? $result : $content;
}

add_filter('the_content', static function (string $content): string {
    if (is_admin() || is_feed() || (defined('REST_REQUEST') && REST_REQUEST)
        || !is_singular('post') || !in_the_loop() || !is_main_query() || post_password_required()) {
        return $content;
    }
    $post = get_post();
    return sia_ancf_guide_toc($content, $post instanceof WP_Post ? $post : null);
}, 20);
