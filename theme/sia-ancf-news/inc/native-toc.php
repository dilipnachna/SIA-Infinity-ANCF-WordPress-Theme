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

/** Keep the number control and public hook within the supported range. */
function sia_ancf_toc_sanitize_min($value): int {
    return is_numeric($value) ? max(1, min(100, (int) $value)) : 4;
}

add_action('customize_register', static function (WP_Customize_Manager $customizer): void {
    $section = 'sia_ancf_toc';
    $customizer->add_section($section, [
        'title'    => __('Table of Contents', 'sia-ancf-news'),
        'priority' => 160,
    ]);
    $customizer->add_setting('sia_ancf_toc_enabled', [
        'type'              => 'theme_mod',
        'default'           => true,
        'sanitize_callback' => 'rest_sanitize_boolean',
    ]);
    $customizer->add_control('sia_ancf_toc_enabled', [
        'section' => $section,
        'label'   => __('Enable automatic ToC on single posts', 'sia-ancf-news'),
        'type'    => 'checkbox',
    ]);
    $customizer->add_setting('sia_ancf_toc_min_headings', [
        'type'              => 'theme_mod',
        'default'           => 4,
        'sanitize_callback' => 'sia_ancf_toc_sanitize_min',
    ]);
    $customizer->add_control('sia_ancf_toc_min_headings', [
        'section'     => $section,
        'label'       => __('Minimum H2 headings', 'sia-ancf-news'),
        'type'        => 'number',
        'input_attrs' => ['min' => 1, 'max' => 100, 'step' => 1],
    ]);
    $customizer->add_setting('sia_ancf_toc_label', [
        'type'              => 'theme_mod',
        'default'           => __('On this page', 'sia-ancf-news'),
        'sanitize_callback' => 'sanitize_text_field',
    ]);
    $customizer->add_control('sia_ancf_toc_label', [
        'section'     => $section,
        'label'       => __('ToC label text', 'sia-ancf-news'),
        'description' => __('Leave blank to use the translated default.', 'sia-ancf-news'),
        'type'        => 'text',
    ]);
});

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

    /** Filters automatic ToC rendering for the current post. */
    $enabled = apply_filters('sia_ancf_toc_enabled', get_theme_mod('sia_ancf_toc_enabled', true), $post);
    if (!rest_sanitize_boolean($enabled)) {
        return $content;
    }

    /** Filters the minimum number of body H2 elements (1–100). */
    $minimum = apply_filters('sia_ancf_toc_min_headings', get_theme_mod('sia_ancf_toc_min_headings', 4), $post);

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
                $headings[$active] = [
                    'id'      => $id,
                    'text'    => '',
                    'exclude' => $scan->has_class('no-toc') || $scan->get_attribute('data-no-toc') === 'true',
                ];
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
    if (count($headings) < sia_ancf_toc_sanitize_min($minimum)) {
        return $content;
    }

    // Leave any leading excluded headings and their content above the navigation.
    $placement = null;
    foreach ($headings as $i => $heading) {
        if (!$heading['exclude']) {
            $placement = $i;
            break;
        }
    }
    if ($placement === null) {
        return $content;
    }

    $new_ids = [];
    $candidates = [];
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
        if ($i < $placement || $heading['exclude'] || !is_string($id) || $id === '' || isset($linked[$id])) {
            continue;
        }
        $linked[$id] = true;
        $label = $text !== '' ? $text : __('Untitled section', 'sia-ancf-news');
        $candidates[] = ['id' => $id, 'title' => $label];
    }

    /**
     * Filter ToC rows after structural exclusions. Each row is ['id' => string, 'title' => string].
     * Callers may remove, reorder or rename rows. IDs must be eligible H2 targets.
     */
    $filtered = apply_filters('sia_ancf_toc_headings', $candidates, $post);
    $rows = is_array($filtered) ? $filtered : $candidates;
    $items = [];
    foreach ($rows as $row) {
        $id = is_array($row) ? ($row['id'] ?? null) : null;
        if (!is_string($id) || !isset($linked[$id]) || !is_string($row['title'] ?? null)) {
            continue;
        }
        unset($linked[$id]);
        $items[] = '<li><a href="#' . esc_attr(rawurlencode($id)) . '">' . esc_html($row['title']) . '</a></li>';
    }
    if (!$items) {
        return $content;
    }

    /** Filters the disclosure summary text for the current post. */
    $default_label = __('On this page', 'sia-ancf-news');
    $label = apply_filters('sia_ancf_toc_label', get_theme_mod('sia_ancf_toc_label', $default_label), $post);
    $label = is_string($label) ? trim(sanitize_text_field($label)) : '';

    $nav = '<nav class="site-toc" aria-label="' . esc_attr__('Table of Contents', 'sia-ancf-news')
        . '"><details><summary>' . esc_html($label !== '' ? $label : $default_label) . '</summary><ol>'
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
