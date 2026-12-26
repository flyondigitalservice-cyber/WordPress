<?php
if (!defined('ABSPATH')) {
	exit;
}
$slides = mt_slides_v6();
if (!$slides) {
	return;
}
$count    = count($slides);
$autoplay = (bool) get_theme_mod('mt_slider_autoplay', true);
?>
<section class="mt-slider mt-wrap" data-slider data-autoplay="<?php echo $autoplay ? '1' : '0'; ?>" aria-roledescription="carousel" aria-label="<?php esc_attr_e('Featured collections', 'marina-time'); ?>">
	<div class="mt-slider__frame">
		<div class="mt-slider__track" data-slider-track>
			<?php foreach ($slides as $i => $s) : ?>
				<article class="mt-slide<?php echo 0 === $i ? ' is-active' : ''; ?><?php echo $s['contain'] ? ' mt-slide--contain' : ''; ?>" data-slide aria-roledescription="slide" aria-label="<?php echo esc_attr(sprintf(__('%1$d of %2$d', 'marina-time'), $i + 1, $count)); ?>">
					<a class="mt-slide__media" href="<?php echo esc_url($s['url']); ?>" tabindex="<?php echo 0 === $i ? '0' : '-1'; ?>">
						<picture>
							<source media="(max-width: 760px)" srcset="<?php echo esc_url($s['mobile']); ?>">
							<img src="<?php echo esc_url($s['desktop']); ?>" alt="<?php echo esc_attr($s['alt']); ?>" width="1920" height="816" <?php echo 0 === $i ? 'fetchpriority="high"' : 'loading="lazy"'; ?>>
						</picture>
					</a>
					<div class="mt-slide__bar">
						<div class="mt-slide__meta">
							<span class="mt-slide__eyebrow"><?php echo esc_html($s['eyebrow']); ?></span>
							<h2 class="mt-slide__title"><?php echo esc_html($s['title']); ?></h2>
						</div>
						<a class="mt-btn mt-slide__btn" href="<?php echo esc_url($s['url']); ?>" tabindex="<?php echo 0 === $i ? '0' : '-1'; ?>"><?php echo esc_html($s['button']); ?></a>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
	<?php if ($count > 1) : ?>
		<div class="mt-slider__ui">
			<span class="mt-slider__count"><b data-slider-current>01</b> / <?php echo esc_html(str_pad((string) $count, 2, '0', STR_PAD_LEFT)); ?></span>
			<div class="mt-slider__dots" role="group" aria-label="<?php esc_attr_e('Choose slide', 'marina-time'); ?>">
				<?php foreach ($slides as $i => $s) : ?>
					<button type="button" data-slider-dot="<?php echo esc_attr($i); ?>" aria-label="<?php echo esc_attr(sprintf(__('Go to slide %1$d: %2$s', 'marina-time'), $i + 1, $s['title'])); ?>" <?php echo 0 === $i ? 'aria-current="true"' : ''; ?>><span></span></button>
				<?php endforeach; ?>
			</div>
			<div class="mt-slider__btns">
				<button type="button" class="mt-slider__arrow" data-slider-prev aria-label="<?php esc_attr_e('Previous slide', 'marina-time'); ?>">←</button>
				<button type="button" class="mt-slider__arrow" data-slider-next aria-label="<?php esc_attr_e('Next slide', 'marina-time'); ?>">→</button>
			<?php if ($autoplay) : ?>
				<button type="button" class="mt-slider__pause" data-slider-pause aria-label="<?php esc_attr_e('Pause slideshow', 'marina-time'); ?>" aria-pressed="false"><span aria-hidden="true"></span></button>
			<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>
</section>
