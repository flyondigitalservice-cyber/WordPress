<?php if (!defined('ABSPATH')) { exit; } ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="mt-skip" href="#main"><?php esc_html_e('Skip to content', 'marina-time'); ?></a>

<div class="mt-utility">
	<div class="mt-wrap mt-utility__in">
		<div class="mt-utility__left">
			<a href="<?php echo esc_url(home_url('/#boutique')); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg><?php esc_html_e('Boutique', 'marina-time'); ?></a>
			<a href="<?php echo esc_url(mt_mod('email') ? 'mailto:' . mt_mod('email') : home_url('/#help')); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 13v-1a8 8 0 0 1 16 0v1M4 13h3v6H5a1 1 0 0 1-1-1v-5ZM20 13h-3v6h2a1 1 0 0 0 1-1v-5Z"/></svg><?php esc_html_e('Support', 'marina-time'); ?></a>
		</div>
		<div class="mt-utility__right"><span><?php esc_html_e('United Arab Emirates', 'marina-time'); ?></span><span>AED</span></div>
	</div>
</div>

<header class="mt-header" data-header>
	<div class="mt-wrap mt-header__main">
		<button type="button" class="mt-icon mt-menu-toggle" aria-controls="mt-nav" aria-expanded="false" aria-label="<?php esc_attr_e('Open menu', 'marina-time'); ?>">
			<span></span><span></span><span></span>
		</button>

		<a class="mt-wordmark" href="<?php echo esc_url(home_url('/')); ?>" rel="home">
			<?php if (has_custom_logo()) : ?>
				<?php echo wp_get_attachment_image(get_theme_mod('custom_logo'), 'full', false, array('class' => 'mt-wordmark__logo', 'alt' => get_bloginfo('name'))); ?>
			<?php else : ?>
				<span class="mt-wordmark__name"><?php echo esc_html(get_bloginfo('name')); ?></span>
				<span class="mt-wordmark__tag"><?php esc_html_e('Watches · Dubai', 'marina-time'); ?></span>
			<?php endif; ?>
		</a>

		<form class="mt-hsearch" action="<?php echo esc_url(home_url('/')); ?>" method="get" role="search" data-live-search>
			<label for="mt-hsearch-input" class="screen-reader-text"><?php esc_html_e('Search for watches or brands', 'marina-time'); ?></label>
			<input id="mt-hsearch-input" type="search" name="s" placeholder="<?php esc_attr_e('Search for watches or brands …', 'marina-time'); ?>" autocomplete="off" aria-autocomplete="list" aria-controls="mt-hsearch-results">
			<input type="hidden" name="post_type" value="product">
			<button type="submit" aria-label="<?php esc_attr_e('Search', 'marina-time'); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></svg></button>
			<div class="mt-hsearch__results" id="mt-hsearch-results" role="listbox" hidden></div>
		</form>

		<div class="mt-actions">
			<button type="button" class="mt-icon mt-wish-head" data-open-wishlist aria-label="<?php esc_attr_e('Saved watches', 'marina-time'); ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.5 2.7c0 5.6-7.5 10.2-7.5 10.2Z"/></svg>
				<span class="mt-wish-count" hidden>0</span>
			</button>
			<a class="mt-icon mt-bag" href="<?php echo esc_url(mt_cart_url()); ?>" aria-label="<?php esc_attr_e('Shopping bag', 'marina-time'); ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 5h2.2l2 10.5h10.6l1.9-7.5H7"/><circle cx="9" cy="19.5" r="1.3"/><circle cx="17" cy="19.5" r="1.3"/></svg>
				<span class="mt-bag-count"><?php echo esc_html(mt_cart_count()); ?></span>
			</a>
			<a class="mt-icon" href="<?php echo esc_url(mt_account_url()); ?>" aria-label="<?php esc_attr_e('My account', 'marina-time'); ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.8"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/></svg>
			</a>
		</div>
	</div>

	<div class="mt-wrap">
		<div class="mt-ticker" aria-label="<?php esc_attr_e('Store news', 'marina-time'); ?>">
			<div class="mt-ticker__track">
				<?php $msgs = mt_ticker_messages(); for ($r = 0; $r < 2; $r++) : foreach ($msgs as $m) : ?>
					<a href="<?php echo esc_url($m[1]); ?>" <?php echo $r ? 'aria-hidden="true" tabindex="-1"' : ''; ?>><?php echo esc_html($m[0]); ?></a>
				<?php endforeach; endfor; ?>
			</div>
		</div>
	</div>

	<nav class="mt-nav" id="mt-nav" aria-label="<?php esc_attr_e('Main navigation', 'marina-time'); ?>">
		<div class="mt-wrap">
			<?php
			if (has_nav_menu('primary')) {
				wp_nav_menu(array('theme_location' => 'primary', 'container' => false, 'menu_class' => 'mt-nav__list', 'depth' => 2));
			} else {
				mt_nav_v7();
			}
			?>
		</div>
	</nav>
</header>
