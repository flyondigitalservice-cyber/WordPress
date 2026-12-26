<?php get_header(); ?>
<main id="main" class="mt-404">
	<div>
		<p class="mt-404__num" aria-hidden="true">404</p>
		<span class="mt-eyebrow mt-eyebrow--gold"><?php esc_html_e('Page not found', 'marina-time'); ?></span>
		<h1 class="mt-display"><?php esc_html_e('This moment has passed.', 'marina-time'); ?></h1>
		<p><?php esc_html_e('The page you are looking for has moved or no longer exists. Let us guide you back to the collection.', 'marina-time'); ?></p>
		<div class="mt-404__cta">
			<a class="mt-btn mt-btn--light" href="<?php echo esc_url(mt_shop()); ?>"><?php esc_html_e('Explore the collection', 'marina-time'); ?></a>
			<a class="mt-link mt-link--light" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Return home', 'marina-time'); ?></a>
		</div>
	</div>
</main>
<?php get_footer(); ?>
