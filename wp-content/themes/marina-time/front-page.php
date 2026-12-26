<?php
get_header();
$brands  = mt_brands();
$has_wc  = class_exists('WooCommerce');
$on_sale = $has_wc ? wc_get_product_ids_on_sale() : array();
$stories = mt_stories();
$shop    = mt_shop();

/** Centred retail section title: "TITLE ›" + optional intro. */
function mt_title($title, $link = '', $intro = '') {
	echo '<header class="mt-rtitle reveal">';
	echo '<h2>' . ($link ? '<a href="' . esc_url($link) . '">' . esc_html($title) . ' <span aria-hidden="true">›</span></a>' : esc_html($title)) . '</h2>';
	if ($intro) {
		echo '<p>' . esc_html($intro) . '</p>';
	}
	echo '</header>';
}
/** Product carousel with arrows + dots. */
function mt_carousel($shortcode, $tabs = '') {
	echo '<div class="mt-carousel" data-carousel>' . $tabs; // phpcs:ignore
	echo '<div class="mt-rail" data-rail data-tab-panel>' . do_shortcode($shortcode) . '<p class="mt-empty" hidden>' . esc_html__('New pieces from this house are arriving soon.', 'marina-time') . '</p></div>'; // phpcs:ignore
	echo '<button type="button" class="mt-carousel__arrow mt-carousel__arrow--prev" data-rail-prev aria-label="' . esc_attr__('Previous', 'marina-time') . '">←</button>';
	echo '<button type="button" class="mt-carousel__arrow mt-carousel__arrow--next" data-rail-next aria-label="' . esc_attr__('Next', 'marina-time') . '">→</button>';
	echo '<div class="mt-carousel__dots" data-rail-dots aria-hidden="true"></div></div>';
}
/** Small uppercase "SHOP NOW" link with accent underline. */
function mt_shopnow($url, $label = '') {
	return '<a class="mt-shopnow" href="' . esc_url($url) . '">' . esc_html($label ? $label : __('Shop now', 'marina-time')) . '</a>';
}
?>
<main id="main" class="mt-home mt-retail">
	<h1 class="screen-reader-text"><?php echo esc_html(get_bloginfo('name')); ?> — <?php esc_html_e('Multi-brand watch boutique in Dubai', 'marina-time'); ?></h1>

	<?php if ($stories) : ?>
	<section class="mt-stories" aria-label="<?php esc_attr_e('Stories', 'marina-time'); ?>">
		<div class="mt-wrap">
			<ul class="mt-stories__list">
				<?php foreach ($stories as $i => $st) : ?>
					<li><button type="button" class="mt-story-dot" data-story-open="<?php echo esc_attr($i); ?>" data-story-id="<?php echo esc_attr($st['id']); ?>">
						<span class="mt-story-dot__ring"><img src="<?php echo esc_url($st['thumb']); ?>" alt="" width="72" height="72" decoding="async"></span>
						<span class="mt-story-dot__label"><?php echo esc_html($st['label']); ?></span>
					</button></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<script type="application/json" id="mt-stories-data"><?php echo wp_json_encode(array_map(function ($st) { unset($st['thumb']); return $st; }, $stories)); ?></script>
	</section>
	<?php endif; ?>

	<?php get_template_part('template-parts/slider'); ?>

	<?php if ($on_sale) : ?>
	<section class="mt-rsec mt-rsec--tight">
		<div class="mt-wrap"><?php mt_carousel('[sale_products limit="16" columns="4" orderby="rand"]'); ?></div>
	</section>
	<?php
		$tiers = mt_cached('tiers', 'mt_discount_tiers');
		if ($tiers) : ?>
	<section class="mt-rsec mt-rsec--tight">
		<div class="mt-wrap">
			<div class="mt-circles">
				<?php foreach ($tiers as $pct => $n) : ?>
					<a class="mt-circle reveal" href="<?php echo esc_url(add_query_arg(array('on_sale' => 1, 'min_discount' => $pct), $shop)); ?>">
						<small><?php esc_html_e('Up to', 'marina-time'); ?></small>
						<strong><?php echo esc_html($pct); ?><sup>%</sup><em><?php esc_html_e('off', 'marina-time'); ?></em></strong>
						<span><?php echo esc_html(sprintf(_n('%d watch', '%d watches', $n, 'marina-time'), $n)); ?></span>
					</a>
				<?php endforeach; ?>
				<a class="mt-circle mt-circle--all reveal" href="<?php echo esc_url(mt_offer_url()); ?>"><small><?php esc_html_e('Shop', 'marina-time'); ?></small><strong><?php esc_html_e('All', 'marina-time'); ?></strong><span><?php esc_html_e('offers', 'marina-time'); ?></span></a>
			</div>
		</div>
	</section>
	<?php endif; endif; ?>

	<section class="mt-rsec">
		<div class="mt-wrap">
			<?php mt_title(__('Featured campaigns', 'marina-time'), mt_brand_url('casio'), __('Discover the latest stories from our houses — crafted classics, everyday icons and pieces made for two.', 'marina-time')); ?>
			<div class="mt-promos__grid">
				<?php foreach (array(array('crafted', __('Crafted for excellence', 'marina-time')), array('admirably', __('Admirably you', 'marina-time'))) as $pr) : ?>
					<a class="mt-promo reveal" href="<?php echo esc_url(mt_brand_url('casio')); ?>">
						<picture><source media="(max-width: 760px)" srcset="<?php echo esc_url(mt_img('campaign/' . $pr[0] . '-m.jpg')); ?>"><img src="<?php echo esc_url(mt_img('campaign/' . $pr[0] . '-d.jpg')); ?>" alt="<?php echo esc_attr('Casio — ' . $pr[1]); ?>" loading="lazy" width="1920" height="816"></picture>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<?php if ($has_wc) :
		ob_start(); ?>
		<div class="mt-tabs mt-tabs--center" role="group" aria-label="<?php esc_attr_e('Filter by brand', 'marina-time'); ?>" data-tabs>
			<button type="button" class="is-active" aria-pressed="true" data-tab="all"><?php esc_html_e('All', 'marina-time'); ?></button>
			<?php foreach ($brands as $brand) : ?><button type="button" aria-pressed="false" data-tab="<?php echo esc_attr($brand->slug); ?>"><?php echo esc_html($brand->name); ?></button><?php endforeach; ?>
		</div>
		<?php $tabs = ob_get_clean(); ?>
	<section class="mt-rsec" id="arrivals">
		<div class="mt-wrap">
			<?php mt_title(__('New arrivals', 'marina-time'), add_query_arg('orderby', 'date', $shop), __('The latest pieces to arrive in the boutique, from everyday icons to considered classics.', 'marina-time')); ?>
			<?php mt_carousel('[products limit="16" columns="4" orderby="date" order="DESC" visibility="visible"]', $tabs); ?>
		</div>
	</section>
	<?php endif; ?>

	<?php if ($brands) : ?>
	<section class="mt-rsec">
		<div class="mt-wrap">
			<?php mt_title(__('Explore our houses', 'marina-time'), $shop); ?>
			<div class="mt-logos">
				<?php foreach ($brands as $brand) : ?>
					<a class="mt-logo reveal" href="<?php echo esc_url(get_term_link($brand)); ?>"><span><?php echo esc_html($brand->name); ?></span><small><?php echo esc_html(sprintf(_n('%d watch', '%d watches', $brand->count, 'marina-time'), $brand->count)); ?></small></a>
				<?php endforeach; ?>
			</div>
			<div class="mt-center-link"><?php echo mt_shopnow($shop, __('View all brands', 'marina-time')); // phpcs:ignore ?></div>
		</div>
	</section>
	<?php endif; ?>

	<section class="mt-rsec">
		<div class="mt-wrap mt-duo">
			<?php foreach (array(array(__('Analogue', 'marina-time'), 'citizen.jpg', add_query_arg('filter_display-type', 'analogue', $shop)), array(__('Digital', 'marina-time'), 'campaign/ae1200-d.jpg', add_query_arg('filter_display-type', 'digital', $shop))) as $d) : ?>
				<a class="mt-duo__tile reveal" href="<?php echo esc_url($d[2]); ?>">
					<img src="<?php echo esc_url(mt_img($d[1])); ?>" alt="" loading="lazy">
					<span class="mt-duo__box"><strong><?php echo esc_html($d[0]); ?></strong><span class="mt-shopnow"><?php esc_html_e('Shop now', 'marina-time'); ?></span></span>
				</a>
			<?php endforeach; ?>
		</div>
	</section>

	<?php
	$spot = get_term_by('slug', mt_mod('spotlight_brand', 'citizen'), 'product_cat');
	if ($spot && !is_wp_error($spot) && $has_wc && function_exists('mt_brand_live_count') && mt_brand_live_count($spot->slug) > 0) : ?>
	<section class="mt-rsec">
		<div class="mt-wrap">
			<?php mt_title(sprintf(__('Spotlight on: %s', 'marina-time'), $spot->name), get_term_link($spot), mt_mod('spotlight_text', 'Discover pieces that balance quiet design with precise, dependable movements.')); ?>
			<a class="mt-banner reveal" href="<?php echo esc_url(get_term_link($spot)); ?>">
				<picture>
					<?php if (in_array($spot->slug, array('citizen', 'seiko'), true)) : ?><source media="(max-width: 760px)" srcset="<?php echo esc_url(mt_img('campaign/' . $spot->slug . '-m.jpg')); ?>"><?php endif; ?>
					<img src="<?php echo esc_url(in_array($spot->slug, array('citizen', 'seiko'), true) ? mt_img('campaign/' . $spot->slug . '-d.jpg') : mt_brand_image($spot, 'full')['url']); ?>" alt="<?php echo esc_attr($spot->name); ?>" loading="lazy">
				</picture>
			</a>
			<?php mt_carousel('[products limit="8" columns="4" category="' . esc_attr($spot->slug) . '"]'); ?>
		</div>
	</section>
	<?php endif; ?>

	<?php $cols = mt_cached('collections', 'mt_collections'); if ($cols) : ?>
	<section class="mt-rsec">
		<div class="mt-wrap">
			<?php mt_title(__('Shop by collection', 'marina-time'), $shop, __('From slim retro digitals to bold octagons — find the silhouette that suits you.', 'marina-time')); ?>
			<div class="mt-carousel" data-carousel>
				<div class="mt-rail" data-rail>
					<ul class="products mt-cols">
						<?php foreach ($cols as $c) : ?>
							<li class="mt-col">
								<a href="<?php echo esc_url($c['url']); ?>">
									<span class="mt-col__img"><?php if ($c['img']) : ?><img src="<?php echo esc_url($c['img']); ?>" alt="" loading="lazy"><?php endif; ?></span>
									<span class="mt-col__name"><?php echo esc_html($c['label']); ?></span>
									<span class="mt-shopnow"><?php echo esc_html(sprintf(_n('%d piece', '%d pieces', $c['count'], 'marina-time'), $c['count'])); ?></span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
				<button type="button" class="mt-carousel__arrow mt-carousel__arrow--prev" data-rail-prev aria-label="<?php esc_attr_e('Previous', 'marina-time'); ?>">←</button>
				<button type="button" class="mt-carousel__arrow mt-carousel__arrow--next" data-rail-next aria-label="<?php esc_attr_e('Next', 'marina-time'); ?>">→</button>
				<div class="mt-carousel__dots" data-rail-dots aria-hidden="true"></div>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ($has_wc) : ?>
	<section class="mt-rsec" id="finder" data-finder>
		<div class="mt-wrap">
			<?php mt_title(__('Watch finder', 'marina-time'), '', __('Tell us your style, strap and budget — we will match you with pieces from every house in three taps.', 'marina-time')); ?>
			<div class="mt-finder__card">
				<div class="mt-finder__intro">
					<ol class="mt-finder__steps" aria-hidden="true"><li class="is-on">1</li><li>2</li><li>3</li></ol>
				</div>
				<div class="mt-finder__body">
					<fieldset class="mt-finder__q is-on" data-q="type">
						<legend><?php esc_html_e('Which style speaks to you?', 'marina-time'); ?></legend>
						<button type="button" data-v="digital"><b>◧</b><?php esc_html_e('Digital', 'marina-time'); ?></button>
						<button type="button" data-v="analogue"><b>◷</b><?php esc_html_e('Analogue', 'marina-time'); ?></button>
						<button type="button" data-v=""><b>✦</b><?php esc_html_e('Surprise me', 'marina-time'); ?></button>
					</fieldset>
					<fieldset class="mt-finder__q" data-q="strap">
						<legend><?php esc_html_e('Bracelet or strap?', 'marina-time'); ?></legend>
						<button type="button" data-v="steel"><?php esc_html_e('Steel bracelet', 'marina-time'); ?></button>
						<button type="button" data-v="leather"><?php esc_html_e('Leather strap', 'marina-time'); ?></button>
						<button type="button" data-v="resin,fabric"><?php esc_html_e('Resin or fabric', 'marina-time'); ?></button>
						<button type="button" data-v=""><?php esc_html_e('No preference', 'marina-time'); ?></button>
					</fieldset>
					<fieldset class="mt-finder__q" data-q="budget">
						<legend><?php esc_html_e('Your budget', 'marina-time'); ?></legend>
						<button type="button" data-v="0-250"><?php esc_html_e('Under AED 250', 'marina-time'); ?></button>
						<button type="button" data-v="250-500"><?php esc_html_e('AED 250 – 500', 'marina-time'); ?></button>
						<button type="button" data-v="500-5000"><?php esc_html_e('AED 500 – 5,000', 'marina-time'); ?></button>
						<button type="button" data-v="5000-"><?php esc_html_e('AED 5,000+', 'marina-time'); ?></button>
					<button type="button" data-v=""><?php esc_html_e('Show me everything', 'marina-time'); ?></button>
					</fieldset>
					<div class="mt-finder__result" data-finder-result hidden>
						<p class="mt-finder__count" data-finder-count aria-live="polite"></p>
						<ul class="mt-finder__list" data-finder-list></ul>
						<div class="mt-finder__actions">
							<a class="mt-btn" data-finder-link href="<?php echo esc_url($shop); ?>"><?php esc_html_e('See all matches', 'marina-time'); ?></a>
							<button type="button" class="mt-shopnow" data-finder-reset><?php esc_html_e('Start again', 'marina-time'); ?></button>
						</div>
					</div>
					<button type="button" class="mt-finder__back" data-finder-back hidden>← <?php esc_html_e('Back', 'marina-time'); ?></button>
				</div>
			</div>
		</div>
		<script type="application/json" id="mt-finder-data"><?php echo wp_json_encode(array('shop' => $shop, 'api' => esc_url_raw(rest_url('marina-time/v1/finder')))); ?></script>
	</section>
	<?php endif; ?>

	<section class="mt-rsec">
		<div class="mt-wrap">
			<?php mt_title(__('Moments', 'marina-time'), '', __('Worn, loved and lived in — tap a moment to explore the story behind it.', 'marina-time')); ?>
			<ul class="mt-mosaic">
				<?php
				$ids = wp_list_pluck($stories, 'id');
				foreach (array_slice(mt_lookbook(), 0, 6) as $i => $lb) :
					$idx = array_search($lb[2], $ids, true); $idx = false === $idx ? 0 : $idx; ?>
					<li class="reveal"><button type="button" class="mt-look" data-story-open="<?php echo esc_attr($idx); ?>"><img src="<?php echo esc_url(mt_img($lb[0])); ?>" alt="" loading="lazy"><span class="mt-look__cap"><?php echo esc_html($lb[1]); ?></span></button></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>

	<section class="mt-rsec">
		<div class="mt-wrap mt-chapter">
			<a class="mt-chapter__img reveal" href="<?php echo esc_url($shop); ?>" tabindex="-1" aria-hidden="true"><img src="<?php echo esc_url(mt_img('citizen-detail.jpg')); ?>" alt="" loading="lazy"></a>
			<div class="mt-chapter__copy reveal">
				<h2><?php esc_html_e('Chosen for the wrist, not the window', 'marina-time'); ?></h2>
				<p><?php esc_html_e('We bring together watchmakers we believe in — icons of everyday design alongside considered mechanical pieces — so you can compare, try and choose with confidence.', 'marina-time'); ?></p>
				<?php echo mt_shopnow($shop, __('Explore the collection', 'marina-time')); // phpcs:ignore ?>
			</div>
			<a class="mt-chapter__img2 reveal" href="<?php echo esc_url(mt_offer_url()); ?>" tabindex="-1" aria-hidden="true"><img src="<?php echo esc_url(mt_img('srpe53-side.jpg')); ?>" alt="" loading="lazy"></a>
		</div>
	</section>

	<section class="mt-recent" data-recent hidden>
		<div class="mt-wrap">
			<?php mt_title(__('Recently viewed', 'marina-time')); ?>
			<ul class="mt-recent__list" data-recent-list></ul>
		</div>
	</section>

	<section class="mt-rsec" id="help">
		<div class="mt-wrap">
			<?php mt_title(__('May we help you?', 'marina-time')); ?>
			<div class="mt-help">
				<div><p><?php esc_html_e('Track your order status and see your purchase history in your account.', 'marina-time'); ?></p><?php echo mt_shopnow(mt_account_url(), __('Track your order', 'marina-time')); // phpcs:ignore ?></div>
				<div><p><?php esc_html_e('Not sure which watch suits you? Answer three quick questions.', 'marina-time'); ?></p><?php echo mt_shopnow(home_url('/#finder'), __('Watch finder', 'marina-time')); // phpcs:ignore ?></div>
				<div id="boutique"><p><?php echo esc_html(sprintf(__('Speak with our team or visit us in %s.', 'marina-time'), mt_mod('location', 'Dubai Marina, United Arab Emirates'))); ?></p><?php
					$wa = mt_whatsapp_url(sprintf(__('Hello %s, I have a question about a watch.', 'marina-time'), get_bloginfo('name')));
					echo mt_shopnow($wa ? $wa : (mt_mod('email') ? 'mailto:' . mt_mod('email') : home_url('/#boutique')), __('Contact us', 'marina-time')); // phpcs:ignore ?></div>
			</div>
			<ul class="mt-services">
				<?php
				$icons    = array(
					'M3 7h11v9H3zM14 10h4l3 3v3h-7zM6.5 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3ZM17.5 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z',
					'M6 10V8a6 6 0 0 1 12 0v2M5 10h14v11H5zM12 14v3',
					'M4 5h16v11H8l-4 4z',
					'M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11ZM12 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z',
				);
				$defaults = array(1 => 'Delivery across the UAE', 2 => 'Secure checkout', 3 => 'Expert advice', 4 => 'Visit the boutique');
				for ($i = 1; $i <= 4; $i++) :
					$title = mt_mod("usp{$i}_title", $defaults[$i]);
					if (!$title) { continue; } ?>
					<li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?php echo esc_attr($icons[$i - 1]); ?>"/></svg><span><?php echo esc_html($title); ?></span></li>
				<?php endfor; ?>
			</ul>
		</div>
	</section>
</main>
<?php get_footer(); ?>
