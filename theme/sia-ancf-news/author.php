<?php get_header(); ?>
<?php $author = get_queried_object(); ?>
<div class="sia-archive-shell">
  <?php sia_ancf_breadcrumbs_render(); ?>
  <header class="archive-header author-archive-header">
    <p class="sia-eyebrow"><?php esc_html_e('Author', 'sia-ancf-news'); ?></p>
    <?php if ($author instanceof WP_User) { sia_ancf_author_avatar($author, 64); } ?>
    <h1><?php echo esc_html($author->display_name ?? ''); ?></h1>
    <?php the_archive_description('<div class="archive-description">', '</div>'); ?>
    <?php if (have_posts()) : ?>
      <a class="author-archive-header__posts" href="#author-posts"><?php esc_html_e('View posts by this author', 'sia-ancf-news'); ?></a>
    <?php endif; ?>
  </header>

  <?php if (have_posts()) : ?>
    <div class="sia-archive-grid" id="author-posts">
      <?php while (have_posts()) : the_post(); ?>
        <?php sia_ancf_news_render_card(get_the_ID(), 'standard', sia_ancf_archive_supported()); ?>
      <?php endwhile; ?>
    </div>
    <?php the_posts_pagination(); ?>
  <?php else : ?>
    <section class="sia-empty-state"><p><?php esc_html_e('No published stories found for this author.', 'sia-ancf-news'); ?></p></section>
  <?php endif; ?>
</div>
<?php get_footer(); ?>
