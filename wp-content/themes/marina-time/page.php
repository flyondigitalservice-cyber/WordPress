<?php get_header(); ?>
<main id="main" class="mt-page<?php echo (function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page())) ? ' mt-page--commerce' : ''; ?>">
	<?php while (have_posts()) : the_post(); ?>
		<header class="mt-page__head">
			<div class="mt-wrap">
				<span class="mt-eyebrow mt-eyebrow--gold"><?php echo esc_html(get_bloginfo('name')); ?></span>
				<h1 class="mt-display"><?php the_title(); ?></h1>
			</div>
		</header>
		<div class="mt-wrap mt-page__body">
			<div class="mt-prose"><?php the_content(); wp_link_pages(); ?></div>
		</div>
	<?php endwhile; ?>
</main>
<?php get_footer(); ?>
