<?php
/**
 * Demo pages. Content is block markup; tokens are replaced on import:
 *  {{img:file}}  URL of an imported demo editorial image
 *  {{page:key}}  URL of another demo page
 *  {{cat:slug}}  product category URL
 *  {{shop}}      shop URL
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

$legal_note = '<!-- wp:paragraph {"className":"ma-legal-note"} --><p class="ma-legal-note">This is demonstration text for a fictional brand. Replace it with policies reviewed for your business and jurisdiction.</p><!-- /wp:paragraph -->';

$h2 = static fn( string $text ): string => '<!-- wp:heading --><h2 class="wp-block-heading">' . $text . '</h2><!-- /wp:heading -->';
$p  = static fn( string $text ): string => '<!-- wp:paragraph --><p>' . $text . '</p><!-- /wp:paragraph -->';
$faq = static fn( string $q, string $a ): string => '<!-- wp:details {"className":"ma-faq"} --><details class="wp-block-details ma-faq"><summary>' . $q . '</summary><!-- wp:paragraph --><p>' . $a . '</p><!-- /wp:paragraph --></details><!-- /wp:details -->';

return array(
	'home'          => array(
		'title'    => 'Home',
		'template' => '',
		'excerpt'  => '',
		'content'  => '',
	),
	'journal'       => array(
		'title'    => 'Journal',
		'template' => '',
		'content'  => '',
	),
	'new-arrivals'  => array(
		'title'    => 'New Arrivals',
		'template' => 'page-templates/template-collection.php',
		'excerpt'  => 'The latest pieces from the atelier bench, released in small numbers.',
		'image'    => 'collection-new.webp',
		'content'  => '<!-- wp:shortcode -->[products limit="12" columns="4" orderby="date" order="DESC" paginate="true"]<!-- /wp:shortcode -->',
	),
	'best-sellers'  => array(
		'title'    => 'Best Sellers',
		'template' => 'page-templates/template-collection.php',
		'excerpt'  => 'The pieces our clients return to, season after season.',
		'image'    => 'collection-bestsellers.webp',
		'content'  => '<!-- wp:shortcode -->[products limit="12" columns="4" best_selling="true" paginate="true"]<!-- /wp:shortcode -->',
	),
	'about'         => array(
		'title'    => 'About the Maison',
		'template' => 'page-templates/template-about.php',
		'excerpt'  => 'A Paris jewellery house making fewer jewels, more slowly, since 1994.',
		'image'    => 'about-hero.webp',
		'content'  =>
			'<!-- wp:paragraph {"className":"ma-lead"} --><p class="ma-lead">Maison Aurelle was founded in 1994 by Hélène Aurelle, a setter trained in the workshops around the Palais-Royal, with a single bench, a loupe and the conviction that a jewel is finished only when it disappears into the person who wears it.</p><!-- /wp:paragraph -->'
			. '<!-- wp:media-text {"align":"wide","mediaType":"image","className":"is-style-ma-editorial"} --><div class="wp-block-media-text alignwide is-stacked-on-mobile is-style-ma-editorial"><figure class="wp-block-media-text__media"><img src="{{img:about-1.webp}}" alt="The founder at her setting bench"/></figure><div class="wp-block-media-text__content"><!-- wp:paragraph {"className":"ma-eyebrow"} --><p class="ma-eyebrow">1994 — Paris</p><!-- /wp:paragraph --><!-- wp:heading --><h2 class="wp-block-heading">One bench, one loupe</h2><!-- /wp:heading --><!-- wp:paragraph --><p>The first Aurelle pieces were commissions for friends: an engagement ring, a pair of studs, a signet re-cut from a grandfather’s gold. Word travelled from hand to hand, and the atelier grew one artisan at a time.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Today twelve master jewellers, setters and polishers work above our salon in the first arrondissement. We still make every piece in-house, and we still make it slowly.</p><!-- /wp:paragraph --></div></div><!-- /wp:media-text -->'
			. '<!-- wp:quote {"className":"is-style-ma-pull"} --><blockquote class="wp-block-quote is-style-ma-pull"><!-- wp:paragraph --><p>We do not follow seasons. We follow light — where it enters a stone, and where it leaves.</p><!-- /wp:paragraph --><cite>Hélène Aurelle, founder</cite></blockquote><!-- /wp:quote -->'
			. '<!-- wp:columns {"align":"wide","className":"ma-values"} --><div class="wp-block-columns alignwide ma-values">'
			. '<!-- wp:column --><div class="wp-block-column"><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Made by one pair of hands</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Each jewel is carried from wax to final polish by a single master jeweller, who signs the inside when it is done.</p><!-- /wp:paragraph --></div><!-- /wp:column -->'
			. '<!-- wp:column --><div class="wp-block-column"><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Responsibly sourced</h3><!-- /wp:heading --><!-- wp:paragraph --><p>We work exclusively in recycled gold and platinum, and with diamonds traceable to their country of origin.</p><!-- /wp:paragraph --></div><!-- /wp:column -->'
			. '<!-- wp:column --><div class="wp-block-column"><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Cared for, for life</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Every piece receives a lifetime of complimentary cleaning, inspection and re-polishing at the atelier.</p><!-- /wp:paragraph --></div><!-- /wp:column -->'
			. '</div><!-- /wp:columns -->'
			. '<!-- wp:image {"align":"wide","sizeSlug":"large"} --><figure class="wp-block-image alignwide size-large"><img src="{{img:about-2.webp}}" alt="The Aurelle salon in Paris"/></figure><!-- /wp:image -->'
			. '<!-- wp:heading --><h2 class="wp-block-heading">A short history</h2><!-- /wp:heading -->'
			. '<!-- wp:list {"className":"ma-timeline"} --><ul class="ma-timeline"><!-- wp:list-item --><li><strong>1994</strong> Hélène Aurelle opens her bench in the first arrondissement.</li><!-- /wp:list-item --><!-- wp:list-item --><li><strong>2003</strong> The first Lumière solitaire, with its cut-away gallery, is drawn.</li><!-- /wp:list-item --><!-- wp:list-item --><li><strong>2011</strong> The salon opens beneath the atelier, by appointment only.</li><!-- /wp:list-item --><!-- wp:list-item --><li><strong>2015</strong> The Maison moves entirely to recycled gold and platinum.</li><!-- /wp:list-item --><!-- wp:list-item --><li><strong>2026</strong> Lumière is re-imagined for a new generation, with the Aube bridal collection.</li><!-- /wp:list-item --></ul><!-- /wp:list -->'
			. '<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{page:craftsmanship}}">Inside the atelier</a></div><!-- /wp:button --></div><!-- /wp:buttons -->',
	),
	'craftsmanship' => array(
		'title'    => 'Our Craftsmanship',
		'template' => 'page-templates/template-craftsmanship.php',
		'excerpt'  => 'From the first drawing to the final polish, every jewel passes through one pair of hands.',
		'image'    => 'craft-hero.webp',
		'content'  =>
			'<!-- wp:paragraph {"className":"ma-lead"} --><p class="ma-lead">A Maison Aurelle jewel takes between forty and one hundred and twenty hours to make. These are the five stages it passes through before it reaches you.</p><!-- /wp:paragraph -->'
			. '<!-- wp:media-text {"align":"wide","mediaType":"image","className":"ma-step is-style-ma-editorial"} --><div class="wp-block-media-text alignwide is-stacked-on-mobile ma-step is-style-ma-editorial"><figure class="wp-block-media-text__media"><img src="{{img:craft-1.webp}}" alt="Gouache drawing of a ring"/></figure><div class="wp-block-media-text__content"><!-- wp:paragraph {"className":"ma-step__num"} --><p class="ma-step__num">01</p><!-- /wp:paragraph --><!-- wp:heading --><h2 class="wp-block-heading">The drawing</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Every piece begins as a gouache drawing at actual size, painted in layers so the designer can study how light will fall on metal and stone before a single gram of gold is used.</p><!-- /wp:paragraph --></div></div><!-- /wp:media-text -->'
			. '<!-- wp:media-text {"align":"wide","mediaPosition":"right","mediaType":"image","className":"ma-step is-style-ma-editorial"} --><div class="wp-block-media-text alignwide has-media-on-the-right is-stacked-on-mobile ma-step is-style-ma-editorial"><div class="wp-block-media-text__content"><!-- wp:paragraph {"className":"ma-step__num"} --><p class="ma-step__num">02</p><!-- /wp:paragraph --><!-- wp:heading --><h2 class="wp-block-heading">The wax</h2><!-- /wp:heading --><!-- wp:paragraph --><p>The form is carved by hand in jeweller’s wax. For the Sillage collection the carving alone can take three days: the dome must feel soft, but never vague.</p><!-- /wp:paragraph --></div><figure class="wp-block-media-text__media"><img src="{{img:craft-2.webp}}" alt="Carving a wax model"/></figure></div><!-- /wp:media-text -->'
			. '<!-- wp:media-text {"align":"wide","mediaType":"image","className":"ma-step is-style-ma-editorial"} --><div class="wp-block-media-text alignwide is-stacked-on-mobile ma-step is-style-ma-editorial"><figure class="wp-block-media-text__media"><img src="{{img:craft-3.webp}}" alt="Recycled gold being cast"/></figure><div class="wp-block-media-text__content"><!-- wp:paragraph {"className":"ma-step__num"} --><p class="ma-step__num">03</p><!-- /wp:paragraph --><!-- wp:heading --><h2 class="wp-block-heading">The casting</h2><!-- /wp:heading --><!-- wp:paragraph --><p>We cast exclusively in recycled 18k gold and platinum 950, alloyed to our own recipes so that our yellow gold keeps its soft, warm colour for generations.</p><!-- /wp:paragraph --></div></div><!-- /wp:media-text -->'
			. '<!-- wp:media-text {"align":"wide","mediaPosition":"right","mediaType":"image","className":"ma-step is-style-ma-editorial"} --><div class="wp-block-media-text alignwide has-media-on-the-right is-stacked-on-mobile ma-step is-style-ma-editorial"><div class="wp-block-media-text__content"><!-- wp:paragraph {"className":"ma-step__num"} --><p class="ma-step__num">04</p><!-- /wp:paragraph --><!-- wp:heading --><h2 class="wp-block-heading">The setting</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Under the microscope, our setters raise each claw from the metal and bring it over the stone. A Lumière rivière holds forty-one diamonds and takes around one hundred and twenty hours to set.</p><!-- /wp:paragraph --></div><figure class="wp-block-media-text__media"><img src="{{img:craft-4.webp}}" alt="Setting a diamond under the microscope"/></figure></div><!-- /wp:media-text -->'
			. '<!-- wp:media-text {"align":"wide","mediaType":"image","className":"ma-step is-style-ma-editorial"} --><div class="wp-block-media-text alignwide is-stacked-on-mobile ma-step is-style-ma-editorial"><figure class="wp-block-media-text__media"><img src="{{img:craft-5.webp}}" alt="Polishing the finished jewel"/></figure><div class="wp-block-media-text__content"><!-- wp:paragraph {"className":"ma-step__num"} --><p class="ma-step__num">05</p><!-- /wp:paragraph --><!-- wp:heading --><h2 class="wp-block-heading">The finish</h2><!-- /wp:heading --><!-- wp:paragraph --><p>The last hours belong to the polisher. Brushed, satin or mirror — each surface is finished by hand before the jeweller engraves the Aurelle hallmark and their own initials inside.</p><!-- /wp:paragraph --></div></div><!-- /wp:media-text -->'
			. '<!-- wp:quote {"className":"is-style-ma-pull"} --><blockquote class="wp-block-quote is-style-ma-pull"><!-- wp:paragraph --><p>A jewel is finished only when it disappears into the person who wears it.</p><!-- /wp:paragraph --><cite>Head of Atelier</cite></blockquote><!-- /wp:quote -->'
			. '<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{page:contact}}">Book an atelier visit</a></div><!-- /wp:button --></div><!-- /wp:buttons -->',
	),
	'contact'       => array(
		'title'    => 'Contact',
		'template' => 'page-templates/template-contact.php',
		'excerpt'  => 'Our client care team and the atelier are here to help — in person, by video or in writing.',
		'image'    => 'contact.webp',
		'content'  => $p( 'Whether you are choosing an engagement ring, commissioning a bespoke piece or caring for a jewel you already own, our client care team replies to every message within one working day.' )
			. '<!-- wp:shortcode -->[maison_aurelle_contact]<!-- /wp:shortcode -->',
	),
	'faq'           => array(
		'title'    => 'Frequently Asked Questions',
		'template' => 'page-templates/template-faq.php',
		'excerpt'  => 'Orders, sizing, delivery, returns and the care of your jewels.',
		'content'  => $h2( 'Orders & payment' )
			. $faq( 'Is it safe to order online?', 'Yes. Payments are processed by our payment provider over an encrypted connection; we never see or store your card details. Every parcel is fully insured until it is signed for.' )
			. $faq( 'Which payment methods do you accept?', 'We accept the major credit and debit cards and the payment methods shown at checkout. Bank transfer is available for orders over 10,000 on request.' )
			. $faq( 'Can I reserve a piece to see it in person?', 'Of course. Book a private appointment and we will have your chosen pieces ready in the Paris salon, or present them to you by video.' )
			. $h2( 'Sizing' )
			. $faq( 'How do I find my ring size?', 'Request our complimentary sizing kit from client care, or visit the atelier. Ring sizes are shown in EU sizes with US equivalents.' )
			. $faq( 'Can rings be resized?', 'Most rings can be resized once free of charge within the first year. Full eternity rings cannot be resized, so we recommend confirming your size first.' )
			. $h2( 'Delivery & returns' )
			. $faq( 'How long does delivery take?', 'Pieces in stock are delivered in 2–4 working days with complimentary insured delivery. Made-to-order pieces are ready in 3–4 weeks.' )
			. $faq( 'What is your returns policy?', 'You may return or exchange unworn pieces in their original packaging within 30 days. Engraved and made-to-order pieces are final sale. See our <a href="{{page:returns}}">returns policy</a>.' )
			. $h2( 'Care & guarantee' )
			. $faq( 'How should I care for my jewellery?', 'Store each piece separately in its pouch, remove it for sport and swimming, and clean it gently with warm soapy water and a soft brush.' )
			. $faq( 'What does the guarantee cover?', 'Every piece carries a two-year guarantee against manufacturing defects and a lifetime of complimentary cleaning and inspection at the atelier.' ),
	),
	'shipping'      => array(
		'title'    => 'Shipping Policy',
		'template' => 'page-templates/template-legal.php',
		'content'  => $legal_note
			. $h2( 'Complimentary insured delivery' ) . $p( 'All orders are delivered free of charge with a fully insured, signature-on-delivery courier service. Parcels are discreetly packed with no external branding.' )
			. $h2( 'Delivery times' ) . $p( 'In-stock pieces are dispatched within 1–2 working days and typically arrive within 2–4 working days. Made-to-order, resized and engraved pieces are dispatched within 3–4 weeks; we will confirm your date by email.' )
			. $h2( 'International orders' ) . $p( 'We deliver to most countries. Import duties and taxes may apply outside the European Union and are shown at checkout where they can be calculated.' )
			. $h2( 'Collecting from the atelier' ) . $p( 'You may choose to collect your order from our Paris salon by appointment. We will contact you when it is ready.' ),
	),
	'returns'       => array(
		'title'    => 'Returns and Refunds',
		'template' => 'page-templates/template-legal.php',
		'content'  => $legal_note
			. $h2( '30-day returns' ) . $p( 'If you are not completely delighted, you may return unworn pieces in their original condition and packaging within 30 days of delivery for a full refund or exchange.' )
			. $h2( 'Exclusions' ) . $p( 'Engraved, bespoke, resized and made-to-order pieces are created especially for you and cannot be returned unless faulty.' )
			. $h2( 'How to return' ) . $p( 'Contact client care with your order number and we will arrange a free insured collection. Refunds are issued to the original payment method within 10 working days of the piece being received and inspected.' )
			. $h2( 'Faulty items' ) . $p( 'If a piece develops a manufacturing fault within two years, we will repair or replace it free of charge.' ),
	),
	'privacy-policy' => array(
		'title'    => 'Privacy Policy',
		'template' => 'page-templates/template-legal.php',
		'content'  => $legal_note
			. $h2( 'Who we are' ) . $p( 'This website is operated by Maison Aurelle (a fictional company used for demonstration). Our contact details are shown on the contact page.' )
			. $h2( 'What we collect' ) . $p( 'We collect the information you provide when you place an order, create an account, subscribe to our letters or contact us: your name, contact details, delivery address and order history. Payments are handled by our payment provider; we do not store card details.' )
			. $h2( 'Cookies' ) . $p( 'We use essential cookies to keep your bag and account working, a cookie to remember your wishlist and recently viewed pieces, and — only with your consent — analytics cookies.' )
			. $h2( 'How we use your data' ) . $p( 'To fulfil orders, provide client care, send the letters you have asked for and meet our legal obligations. We never sell your data.' )
			. $h2( 'Your rights' ) . $p( 'You can ask to access, correct, export or delete your personal data at any time by contacting us.' ),
	),
	'terms'         => array(
		'title'    => 'Terms and Conditions',
		'template' => 'page-templates/template-legal.php',
		'content'  => $legal_note
			. $h2( 'About these terms' ) . $p( 'These terms apply to every order placed on this website. Please read them before ordering.' )
			. $h2( 'Prices and availability' ) . $p( 'Prices include VAT where applicable. Because many pieces are made by hand in small numbers, availability may change; we will contact you if a piece cannot be supplied.' )
			. $h2( 'Contract' ) . $p( 'Your order is an offer to buy. The contract is formed when we email to confirm dispatch.' )
			. $h2( 'Made-to-order pieces' ) . $p( 'Made-to-order, bespoke and engraved pieces begin production once payment is received and cannot be cancelled once work has started.' )
			. $h2( 'Liability' ) . $p( 'Nothing in these terms limits your statutory rights as a consumer.' ),
	),
	'wishlist'      => array(
		'title'    => 'Wishlist',
		'template' => '',
		'content'  => '<!-- wp:shortcode -->[maison_aurelle_wishlist]<!-- /wp:shortcode -->',
	),
);
