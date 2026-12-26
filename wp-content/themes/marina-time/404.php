<?php get_header(); ?>
<main id="main" class="mt-404">
	<div>
		<p class="mt-404__num" aria-hidden="true">404</p>
		<h1 class="mt-display"><?php esc_html_e('This page is not here', 'marina-time'); ?></h1>
		<p><?php esc_html_e('It may have moved or been removed. Every watch is still in the shop.', 'marina-time'); ?></p>
		<div class="mt-404__cta">
			<a class="mt-btn" href="<?php echo esc_url(mt_shop()); ?>"><?php esc_html_e('View all watches', 'marina-time'); ?></a>
			<a class="mt-link" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Return home', 'marina-time'); ?></a>
		</div>
	</div>
</main>
<?php get_footer(); ?>
