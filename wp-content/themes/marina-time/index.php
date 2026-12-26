<?php get_header(); ?>
<main id="main" class="mt-page">
	<header class="mt-page__head">
		<div class="mt-wrap">
			<h1 class="mt-display"><?php echo is_search() ? esc_html(sprintf(__('Results for “%s”', 'marina-time'), get_search_query())) : esc_html(wp_strip_all_tags(get_the_archive_title() ?: get_bloginfo('name'))); ?></h1>
		</div>
	</header>
	<div class="mt-wrap mt-page__body">
		<?php if (have_posts()) : ?>
			<div class="mt-posts">
			<?php while (have_posts()) : the_post(); ?>
				<article <?php post_class('mt-post'); ?>>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<div class="mt-prose"><?php is_singular() ? the_content() : the_excerpt(); ?></div>
				</article>
			<?php endwhile; ?>
			</div>
			<?php the_posts_pagination(); ?>
		<?php else : ?>
			<div class="mt-empty-state">
				<h2 class="mt-display"><?php esc_html_e('Nothing found', 'marina-time'); ?></h2>
				<p><?php esc_html_e('Try another search, or explore the collection.', 'marina-time'); ?></p>
				<a class="mt-btn" href="<?php echo esc_url(mt_shop()); ?>"><?php esc_html_e('View all watches', 'marina-time'); ?></a>
			</div>
		<?php endif; ?>
	</div>
</main>
<?php get_footer(); ?>
