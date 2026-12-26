<?php if (!defined('ABSPATH')) { exit; } ?>
<footer class="mt-footer">
	<div class="mt-wrap">
		<div class="mt-footer__top">
			<div class="mt-footer__brand">
				<a class="mt-footer__mark" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>">
					<span><?php echo esc_html(mb_substr(get_bloginfo('name'), 0, 1)); ?></span>
				</a>
				<p><?php esc_html_e('An independent multi-brand watch boutique, curated in Dubai Marina.', 'marina-time'); ?></p>
			</div>

			<div class="mt-footer__col">
				<h2><?php esc_html_e('Shop', 'marina-time'); ?></h2>
				<ul>
					<?php foreach (mt_brands() as $brand) : ?>
						<li><a href="<?php echo esc_url(get_term_link($brand)); ?>"><?php echo esc_html($brand->name); ?></a></li>
					<?php endforeach; ?>
					<li><a href="<?php echo esc_url(mt_shop()); ?>"><?php esc_html_e('All watches', 'marina-time'); ?></a></li>
					<li><a href="<?php echo esc_url(mt_offer_url()); ?>"><?php esc_html_e('Offers', 'marina-time'); ?></a></li>
				</ul>
			</div>

			<div class="mt-footer__col">
				<h2><?php esc_html_e('Support', 'marina-time'); ?></h2>
				<?php if (has_nav_menu('footer')) : ?>
					<?php wp_nav_menu(array('theme_location' => 'footer', 'container' => false, 'depth' => 1)); ?>
				<?php else : ?>
					<ul>
						<li><a href="<?php echo esc_url(mt_account_url()); ?>"><?php esc_html_e('My account', 'marina-time'); ?></a></li>
						<li><a href="<?php echo esc_url(mt_account_url()); ?>"><?php esc_html_e('Track your order', 'marina-time'); ?></a></li>
						<li><a href="<?php echo esc_url(home_url('/#finder')); ?>"><?php esc_html_e('Watch finder', 'marina-time'); ?></a></li>
						<?php if (get_privacy_policy_url()) : ?><li><a href="<?php echo esc_url(get_privacy_policy_url()); ?>"><?php esc_html_e('Privacy policy', 'marina-time'); ?></a></li><?php endif; ?>
					</ul>
				<?php endif; ?>
			</div>

			<div class="mt-footer__col">
				<h2><?php esc_html_e('The boutique', 'marina-time'); ?></h2>
				<ul class="mt-footer__contact">
					<li><?php echo esc_html(mt_mod('location', 'Dubai Marina, United Arab Emirates')); ?></li>
					<?php if (mt_mod('hours')) : ?><li><?php echo esc_html(mt_mod('hours')); ?></li><?php endif; ?>
					<?php if (mt_mod('phone')) : ?><li><a href="<?php echo esc_url('tel:' . preg_replace('/[^0-9+]/', '', mt_mod('phone'))); ?>"><?php echo esc_html(mt_mod('phone')); ?></a></li><?php endif; ?>
					<?php if (mt_mod('email')) : ?><li><a href="<?php echo esc_url('mailto:' . mt_mod('email')); ?>"><?php echo esc_html(mt_mod('email')); ?></a></li><?php endif; ?>
				</ul>
			</div>
		</div>

		<div class="mt-footer__bottom">
			<span>© <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(get_bloginfo('name')); ?>. <?php esc_html_e('All rights reserved.', 'marina-time'); ?></span>
			<span><?php esc_html_e('Brand names and trademarks belong to their respective owners.', 'marina-time'); ?></span>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
