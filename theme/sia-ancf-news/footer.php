</main>
<?php
$short_brand = sia_ancf_short_brand_name();
$footer_brand = $short_brand !== '' ? $short_brand : get_bloginfo('name');
$footer_default_description = $short_brand === '' ? get_bloginfo('description') : '';
$footer_description = get_theme_mod('sia_ancf_footer_description', $footer_default_description);
$footer_description = is_string($footer_description) ? trim($footer_description) : $footer_default_description;
$footer_default_menu_heading = __('Information', 'sia-ancf-news');
$footer_menu_heading = get_theme_mod('sia_ancf_footer_menu_heading', $footer_default_menu_heading);
$footer_menu_heading = is_string($footer_menu_heading) && trim($footer_menu_heading) !== '' ? $footer_menu_heading : $footer_default_menu_heading;
?>
<footer class="site-footer">
  <div class="sia-shell sia-footer-grid">
    <section>
      <h2 class="sia-footer-title"><?php echo esc_html($footer_brand); ?></h2>
      <?php if ($footer_description !== '') : ?>
        <p><?php echo esc_html($footer_description); ?></p>
      <?php endif; ?>
    </section>

    <section>
      <h2 class="sia-footer-heading"><?php esc_html_e('Sections', 'sia-ancf-news'); ?></h2>
      <ul class="sia-footer-links">
        <?php foreach (sia_ancf_news_section_categories(6) as $category) : ?>
          <li><a href="<?php echo esc_url(get_category_link($category)); ?>"><?php echo esc_html($category->name); ?></a></li>
        <?php endforeach; ?>
      </ul>
    </section>

    <section>
      <h2 class="sia-footer-heading"><?php echo esc_html($footer_menu_heading); ?></h2>
      <?php if (has_nav_menu('footer')) : ?>
        <?php
        $footer_icons = (bool) get_theme_mod('sia_ancf_footer_social_icons', false);
        $render_social_title = static function ($title, $item, $args) {
            if (($args->theme_location ?? '') !== 'footer') { return $title; }
            $host = preg_replace('/^www\./i', '', strtolower((string) wp_parse_url($item->url, PHP_URL_HOST)));
            $icons = [
                'facebook.com' => '<path d="M14 21v-8h3l.5-4H14V7c0-1 .5-2 2-2h2V2h-3c-4 0-5 2-5 5v2H7v4h3v8"/>',
                'instagram.com' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>',
                'youtube.com' => '<rect x="3" y="5.5" width="18" height="13" rx="3"/><path d="m10 9 5 3-5 3z"/>',
                'x.com' => '<path d="M4 3h4l12 18h-4L4 3zm16 0L4 21"/>',
                'rss' => '<circle cx="5" cy="19" r="1"/><path d="M4 11a9 9 0 0 1 9 9M4 4a16 16 0 0 1 16 16"/>',
            ];
            $host = $host === 'twitter.com' ? 'x.com' : $host;
            $type = untrailingslashit($item->url) === untrailingslashit(get_feed_link()) ? 'rss' : $host;
            if (!isset($icons[$type])) { return $title; }
            $label = wp_strip_all_tags(html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $svg = '<svg width="21" height="21" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">';
            return $svg . $icons[$type] . '</svg><span class="screen-reader-text">' . esc_html($label) . '</span>';
        };
        if ($footer_icons) { add_filter('nav_menu_item_title', $render_social_title, 10, 3); }
        wp_nav_menu([
            'theme_location' => 'footer',
            'container'      => false,
            'menu_class'     => 'sia-footer-links' . ($footer_icons ? ' sia-footer-links--icons' : ''),
            'depth'          => 1,
            'fallback_cb'    => false,
        ]);
        if ($footer_icons) { remove_filter('nav_menu_item_title', $render_social_title, 10); }
        ?>
      <?php else : ?>
        <ul class="sia-footer-links">
          <li><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Home', 'sia-ancf-news'); ?></a></li>
          <?php
          $footer_pages = [
              __('About', 'sia-ancf-news') => ['about-us', 'about'],
              __('Contact', 'sia-ancf-news') => ['contact-us', 'contact'],
              __('Editorial Policy', 'sia-ancf-news') => ['editorial-policy'],
              __('Corrections Policy', 'sia-ancf-news') => ['correction-policy'],
              __('AI Usage Policy', 'sia-ancf-news') => ['ai-usage-disclosure-policy'],
              __('Privacy Policy', 'sia-ancf-news') => [(int) get_option('wp_page_for_privacy_policy'), 'privacy-policy'],
          ];
          $seen_pages = [];
          foreach ($footer_pages as $label => $candidates) :
              foreach ($candidates as $candidate) {
                  $page = is_int($candidate) ? ($candidate > 0 ? get_post($candidate) : null) : get_page_by_path($candidate);
                  if ($page instanceof WP_Post && $page->post_type === 'page'
                      && $page->post_status === 'publish' && $page->post_password === '') {
                      $url = get_permalink($page);
                      if ($url && !isset($seen_pages[$page->ID])) {
                          $seen_pages[$page->ID] = true;
                          ?>
                          <li><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a></li>
                          <?php
                      }
                      break;
                  }
              }
          endforeach;
          ?>
          <li><a href="<?php echo esc_url(get_feed_link()); ?>"><?php esc_html_e('RSS Feed', 'sia-ancf-news'); ?></a></li>
        </ul>
      <?php endif; ?>
    </section>
  </div>
  <div class="sia-shell sia-footer-bottom">
    <span>&copy; <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html($footer_brand); ?></span>
    <span><?php esc_html_e('Independent publishing powered by SIA Infinity ANCF.', 'sia-ancf-news'); ?></span>
  </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
