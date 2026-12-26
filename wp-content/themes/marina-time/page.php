<?php get_header(); ?>
<main id="main" class="mt-page<?php echo (function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page())) ? ' mt-page--commerce' : ''; ?>">
	<?php while (have_posts()) : the_post(); ?>
		<header class="mt-page__head">
			<div class="mt-wrap">
				<h1 class="mt-display"><?php function_exists('is_cart') && is_cart() ? esc_html_e('Your bag', 'marina-time') : the_title(); ?></h1>
				<?php
				if (function_exists('is_cart')) {
					echo mt_ar(is_cart() ? 'حقيبة التسوق' : (is_checkout() ? 'إتمام الطلب' : (is_account_page() ? 'حسابي' : ''))); // phpcs:ignore
				}
				?>
			</div>
		</header>
		<div class="mt-wrap mt-page__body">
			<div class="mt-prose"><?php the_content(); wp_link_pages(); ?></div>
		</div>
	<?php endwhile; ?>
</main>
<?php get_footer(); ?>
