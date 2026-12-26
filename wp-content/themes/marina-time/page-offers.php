<?php
/* Template Name: Watch Offers */
get_header(); ?>
<main id="main" class="mt-page">
	<header class="mt-page__head mt-page__head--dark">
		<div class="mt-wrap">
			<h1 class="mt-display"><?php the_title(); ?></h1>
		</div>
	</header>
	<div class="mt-wrap mt-page__body">
		<?php while (have_posts()) : the_post(); ?><div class="mt-prose"><?php the_content(); ?></div><?php endwhile; ?>
		<?php if (class_exists('WooCommerce') && wc_get_product_ids_on_sale()) : ?>
			<?php echo do_shortcode('[sale_products limit="24" columns="4" paginate="true"]'); ?>
		<?php else : ?>
			<div class="mt-empty-state">
				<h2 class="mt-display"><?php esc_html_e('No offers right now', 'marina-time'); ?></h2>
				<p><?php esc_html_e('Browse the full range instead.', 'marina-time'); ?></p>
				<a class="mt-btn" href="<?php echo esc_url(mt_shop()); ?>"><?php esc_html_e('View all watches', 'marina-time'); ?></a>
			</div>
		<?php endif; ?>
	</div>
</main>
<?php get_footer(); ?>
