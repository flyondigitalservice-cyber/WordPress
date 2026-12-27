<?php
/**
 * Homepage: shop by dial colour.
 */
get_header();
$brands  = mt_brands();
$has_wc  = class_exists('WooCommerce');
$shop    = mt_shop();
$leads   = $has_wc ? mt_colour_leads() : array();
$first   = isset($leads['orange']) ? $leads['orange'] : reset($leads);

$house_watch = array('casio' => 614, 'citizen' => 1252, 'seiko' => 1677, 'fossil' => 1988, 'edifice' => 2005);
?>
<main id="main" class="ct-home mt-home mt-retail">
	<?php if ($first) : ?>
	<div data-colour-root style="--c:<?php echo esc_attr($first['bg']); ?>;--i:<?php echo esc_attr($first['ink']); ?>">

	<section class="ct-hero" data-colour-hero>
		<div class="mt-wrap ct-hero__in">
			<div class="ct-hero__copy">
				<h1><?php esc_html_e('Wear your colour', 'marina-time'); ?></h1>
				<?php echo mt_ar('اختر لونك', 'ct-hero__ar'); // phpcs:ignore ?>
				<p class="ct-hero__watch"><a href="<?php echo esc_url($first['link']); ?>" data-c="link"><span data-c="name"><?php echo esc_html($first['name']); ?></span> <b data-c="price"><?php echo esc_html($first['price']); ?></b></a></p>
				<a class="ct-pill" href="<?php echo esc_url($first['url']); ?>" data-c="url"><span data-c="shop"><?php echo esc_html(sprintf(__('Shop %s', 'marina-time'), mb_strtolower($first['label']))); ?></span></a>
			</div>
			<div class="ct-hero__stage" data-c="stage" aria-hidden="true"><?php echo mt_cutout_img($first['id'], 'ct-hero__img', false); // phpcs:ignore ?></div>
			<div class="ct-dialbar">
			<button type="button" class="ct-auto" data-colour-auto data-pause="<?php esc_attr_e('Pause colours', 'marina-time'); ?>" data-play="<?php esc_attr_e('Play colours', 'marina-time'); ?>" aria-label="<?php esc_attr_e('Play colours', 'marina-time'); ?>" hidden></button>
			<div class="ct-dials" role="group" aria-label="<?php esc_attr_e('Choose a dial colour', 'marina-time'); ?>">
				<?php foreach ($leads as $key => $l) : ?>
					<button type="button" data-colour="<?php echo esc_attr($key); ?>" aria-pressed="<?php echo $key === $first['key'] ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr($l['label']); ?>" title="<?php echo esc_attr($l['label']); ?>" style="background-image:url('<?php echo esc_url($l['dial']); ?>')"></button>
				<?php endforeach; ?>
			</div>
			</div>
		</div>
	</section>

	<section class="ct-picked" aria-live="polite">
		<div class="mt-wrap ct-shelf">
			<a class="ct-promo" href="<?php echo esc_url($first['url']); ?>" data-c="url">
				<strong data-c="heading"><?php echo esc_html(sprintf(__('%s dials', 'marina-time'), $first['label'])); ?></strong>
				<span data-c="count"><?php echo esc_html(sprintf(_n('See all %d watch', 'See all %d watches', $first['count'], 'marina-time'), $first['count'])); ?></span>
				<span class="ct-promo__stage" data-c="stage" aria-hidden="true"><?php echo mt_cutout_img($first['id'], 'ct-promo__img'); // phpcs:ignore ?></span>
			</a>
			<div data-colour-rail><?php mt_carousel(mt_colour_rail($first['key'])); ?></div>
		</div>
	</section>
	<script type="application/json" id="ct-data"><?php echo wp_json_encode(array('api' => esc_url_raw(rest_url('marina-time/v1/rail')), 'colours' => array_map(function ($l) {
		return array(
			'bg' => $l['bg'], 'ink' => $l['ink'], 'name' => $l['name'], 'price' => $l['price'], 'link' => $l['link'], 'url' => $l['url'],
			'shop' => sprintf(__('Shop %s', 'marina-time'), mb_strtolower($l['label'])),
			'heading' => sprintf(__('%s dials', 'marina-time'), $l['label']),
			'count' => sprintf(_n('See all %d watch', 'See all %d watches', $l['count'], 'marina-time'), $l['count']),
			'img' => $l['cut'],
		);
	}, $leads))); ?></script>
	</div>

	<section class="ct-wall-sec" id="colours">
		<div class="mt-wrap"><?php mt_title(__('Every dial, by colour', 'marina-time'), '', '', 'كل الألوان'); ?>
		<div class="ct-wall">
			<?php foreach ($leads as $key => $l) : ?>
				<a href="<?php echo esc_url($l['url']); ?>" style="--c:<?php echo esc_attr($l['bg']); ?>;--i:<?php echo esc_attr($l['ink']); ?>">
					<?php echo mt_cutout_img($l['id'], 'ct-wall__img'); // phpcs:ignore ?>
					<span><b><?php echo esc_html($l['label']); ?></b><?php echo mt_ar($l['ar']); // phpcs:ignore ?><small><?php echo esc_html(sprintf(_n('%d watch', '%d watches', $l['count'], 'marina-time'), $l['count'])); ?></small></span>
				</a>
			<?php endforeach; ?>
		</div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ($has_wc) : ?>
	<section class="ct-sec ct-styles">
		<div class="mt-wrap ct-styles__in">
			<div class="ct-style ct-style--retro">
				<h2><?php esc_html_e('Retro and digital', 'marina-time'); ?></h2>
				<?php echo mt_ar('ريترو'); // phpcs:ignore ?>
				<p><?php esc_html_e('Casio screens, steel links and gold tone. Small prices, big personality.', 'marina-time'); ?></p>
				<?php mt_style_picks(array(334, 338, 370, 382)); ?>
				<a class="ct-pill" href="<?php echo esc_url(add_query_arg('for', 'retro', $shop)); ?>"><?php esc_html_e('Shop retro', 'marina-time'); ?></a>
			</div>
			<div class="ct-style ct-style--classic">
				<h2><?php esc_html_e('Automatic and dress', 'marina-time'); ?></h2>
				<?php echo mt_ar('كلاسيك'); // phpcs:ignore ?>
				<p><?php esc_html_e('Clear dials and mechanical movements, for the office, majlis and evening.', 'marina-time'); ?></p>
				<?php mt_style_picks(array(1705, 1116, 1602, 1941)); ?>
				<a class="ct-pill" href="<?php echo esc_url(add_query_arg('for', 'classic', $shop)); ?>"><?php esc_html_e('Shop classics', 'marina-time'); ?></a>
			</div>
		</div>
	</section>

	<section class="ct-seam ct-seam--him">
		<div class="ct-seam__copy">
			<h2><?php esc_html_e('For him', 'marina-time'); ?></h2>
			<?php echo mt_ar('له'); // phpcs:ignore ?>
			<p><?php esc_html_e('Divers, chronographs and everyday automatics.', 'marina-time'); ?></p>
			<a class="ct-pill" href="<?php echo esc_url(add_query_arg('for', 'men', $shop)); ?>"><?php esc_html_e('Shop his', 'marina-time'); ?></a>
		</div>
		<div class="ct-seam__field" aria-hidden="true"></div>
		<?php echo mt_cutout_img(1522, 'ct-seam__img'); // phpcs:ignore ?>
	</section>
	<section class="ct-seam ct-seam--her">
		<div class="ct-seam__copy">
			<h2><?php esc_html_e('For her', 'marina-time'); ?></h2>
			<?php echo mt_ar('لها'); // phpcs:ignore ?>
			<p><?php esc_html_e('Slim bracelets, square cases and soft colour.', 'marina-time'); ?></p>
			<a class="ct-pill" href="<?php echo esc_url(add_query_arg('for', 'women', $shop)); ?>"><?php esc_html_e('Shop hers', 'marina-time'); ?></a>
		</div>
		<div class="ct-seam__field" aria-hidden="true"></div>
		<?php echo mt_cutout_img(1873, 'ct-seam__img'); // phpcs:ignore ?>
	</section>

	<section class="ct-gifts" id="gifts">
		<div class="mt-wrap ct-gifts__in">
			<div>
				<h2><?php esc_html_e('Gifts by budget', 'marina-time'); ?></h2>
				<?php echo mt_ar('هدايا'); // phpcs:ignore ?>
				<div class="ct-gifts__list">
					<?php foreach (mt_budgets() as $b) : ?>
						<a href="<?php echo esc_url($b['url']); ?>"><b><?php echo esc_html($b['label']); ?></b><span><?php echo esc_html(sprintf(_n('%d watch', '%d watches', $b['count'], 'marina-time'), $b['count'])); ?></span></a>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="ct-gifts__stage" aria-hidden="true"><?php echo mt_cutout_img(1898, 'ct-gifts__img'); // phpcs:ignore ?></div>
		</div>
	</section>

	<?php if ($brands) : ?>
	<section class="ct-sec">
		<div class="mt-wrap">
			<?php mt_title(__('Featured brands', 'marina-time'), '', '', 'أبرز العلامات'); ?>
			<div class="ct-houses">
				<?php foreach ($brands as $brand) : ?>
					<a class="ct-house ct-house--<?php echo esc_attr($brand->slug); ?>" href="<?php echo esc_url(get_term_link($brand)); ?>">
						<?php echo isset($house_watch[$brand->slug]) ? mt_cutout_img($house_watch[$brand->slug], 'ct-house__img') : ''; // phpcs:ignore ?>
						<strong><?php echo esc_html($brand->name); ?></strong>
						<?php echo mt_ar(mt_brand_ar($brand->slug)); // phpcs:ignore ?>
						<small><?php echo esc_html(sprintf(_n('%d watch', '%d watches', $brand->count, 'marina-time'), $brand->count)); ?></small>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php ob_start(); ?>
	<div class="mt-tabs" role="group" aria-label="<?php esc_attr_e('Filter by brand', 'marina-time'); ?>" data-tabs>
		<button type="button" class="is-active" aria-pressed="true" data-tab="all"><?php esc_html_e('All', 'marina-time'); ?></button>
		<?php foreach ($brands as $brand) : ?><button type="button" aria-pressed="false" data-tab="<?php echo esc_attr($brand->slug); ?>"><?php echo esc_html($brand->name); ?></button><?php endforeach; ?>
	</div>
	<?php $tabs = ob_get_clean(); ?>
	<section class="ct-sec" id="arrivals">
		<div class="mt-wrap">
			<?php mt_title(__('New arrivals', 'marina-time'), add_query_arg('orderby', 'date', $shop), '', 'وصل حديثاً'); ?>
			<?php mt_carousel(do_shortcode('[products limit="16" columns="4" orderby="date" order="DESC" visibility="visible"]'), $tabs); ?>
		</div>
	</section>
	<?php if (wc_get_product_ids_on_sale()) : ?>
	<section class="ct-sec">
		<div class="mt-wrap">
			<?php mt_title(__('On offer', 'marina-time'), mt_offer_url(), '', 'عروض'); ?>
			<?php mt_carousel(do_shortcode('[sale_products limit="12" columns="4"]')); ?>
		</div>
	</section>
	<?php endif; ?>
	<?php endif; ?>

	<?php if ($has_wc) : ?>
	<section class="mt-rsec" id="finder" data-finder>
		<div class="mt-wrap">
			<?php mt_title(__('Watch finder', 'marina-time'), '', __('Tell us your style, strap and budget. We will match you with watches from every house.', 'marina-time'), 'اعثر على ساعتك'); ?>
			<div class="mt-finder__card">
				<div class="mt-finder__intro">
					<ol class="mt-finder__steps" aria-hidden="true"><li class="is-on">1</li><li>2</li><li>3</li></ol>
				</div>
				<div class="mt-finder__body">
					<fieldset class="mt-finder__q is-on" data-q="type">
						<legend><?php esc_html_e('Which style speaks to you?', 'marina-time'); ?></legend>
						<button type="button" data-v="digital"><?php esc_html_e('Digital', 'marina-time'); ?></button>
						<button type="button" data-v="analogue"><?php esc_html_e('Analogue', 'marina-time'); ?></button>
						<button type="button" data-v=""><?php esc_html_e('Surprise me', 'marina-time'); ?></button>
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
						<button type="button" data-v="250-500"><?php esc_html_e('AED 250 to 500', 'marina-time'); ?></button>
						<button type="button" data-v="500-5000"><?php esc_html_e('AED 500 to 5,000', 'marina-time'); ?></button>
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

	<section class="mt-recent" data-recent hidden>
		<div class="mt-wrap">
			<?php mt_title(__('Recently viewed', 'marina-time')); ?>
			<ul class="mt-recent__list" data-recent-list></ul>
		</div>
	</section>

	<section class="ct-trust" id="help">
		<div class="mt-wrap ct-trust__in">
			<div id="boutique">
				<h2><?php echo esc_html(mt_mod('location', 'Dubai Marina, United Arab Emirates')); ?></h2>
				<?php
				$wa      = mt_whatsapp_url(sprintf(__('Hello %s, I have a question about a watch.', 'marina-time'), get_bloginfo('name')));
				$contact = $wa ? $wa : (mt_mod('email') ? 'mailto:' . mt_mod('email') : '');
				if ($contact) : ?><a class="ct-pill" href="<?php echo esc_url($contact); ?>"><?php esc_html_e('Contact us', 'marina-time'); ?></a><?php else : ?><a class="ct-pill" href="<?php echo esc_url(mt_account_url()); ?>"><?php esc_html_e('Track your order', 'marina-time'); ?></a><?php endif; ?>
			</div>
			<ul>
				<?php
				$defaults = array(1 => 'Delivery across the UAE', 2 => 'Secure checkout', 3 => 'Expert advice', 4 => 'Visit the boutique');
				for ($i = 1; $i <= 4; $i++) :
					$title = mt_mod("usp{$i}_title", $defaults[$i]);
					if ($title) : ?><li><?php echo esc_html($title); ?></li><?php endif;
				endfor; ?>
			</ul>
		</div>
	</section>
</main>
<?php get_footer(); ?>
