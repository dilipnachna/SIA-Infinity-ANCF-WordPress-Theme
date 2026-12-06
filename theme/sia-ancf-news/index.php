<?php get_header(); ?>
<div class="sia-archive-shell">
  <?php sia_ancf_breadcrumbs_render(); ?>
  <header class="archive-header">
    <?php $posts_page = is_home() ? sia_ancf_archive_posts_page() : null; ?>
    <h1><?php echo is_home() ? esc_html($posts_page ? get_the_title($posts_page) : __('Latest News', 'sia-ancf-news')) : esc_html(get_bloginfo('name')); ?></h1>
    <?php if (is_home() && !is_front_page()) { sia_ancf_archive_render_posts_intro(); } ?>
  </header>

  <?php if (have_posts()) : ?>
    <div class="sia-archive-grid">
      <?php while (have_posts()) : the_post(); ?>
        <?php sia_ancf_news_render_card(get_the_ID(), 'standard', sia_ancf_archive_supported()); ?>
      <?php endwhile; ?>
    </div>
    <?php the_posts_pagination(); ?>
  <?php else : ?>
    <section class="sia-empty-state"><p><?php esc_html_e('No stories found.', 'sia-ancf-news'); ?></p></section>
  <?php endif; ?>
</div>
<?php get_footer(); ?>
