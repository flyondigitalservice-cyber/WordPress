<?php
/**
 * Demo product categories and attributes.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

return array(
	'categories' => array(
		// slug => [ name, parent slug, description, image set used for the thumbnail ].
		'rings'              => array( 'Rings', '', 'From the Lumière solitaire to sculptural gold, every ring is set to order in our Paris atelier.', 'sillage-dome' ),
		'engagement-rings'   => array( 'Engagement Rings', 'rings', 'Diamonds chosen one by one and set so finely the metal all but disappears. Every engagement ring is made to order in your size and metal, with an independent grading report.', 'lumiere-oval-solitaire' ),
		'wedding-rings'      => array( 'Wedding Rings', 'rings', 'Bands designed to sit beside our engagement rings, in every metal and width.', 'aube-band-2mm' ),
		'diamond-rings'      => array( 'Diamond Rings', 'rings', 'Solitaires, eternity rings and pavé — diamond rings for every chapter.', 'lumiere-eternity' ),
		'gold-rings'         => array( 'Gold Rings', 'rings', 'Signets, domes and bands in recycled 18k gold.', 'heritage-signet' ),
		'necklaces'          => array( 'Necklaces', '', 'Chains that move like silk and diamonds that float — necklaces for layering, and for ever.', 'sillage-oval-chain' ),
		'pendants'           => array( 'Pendants', 'necklaces', 'A single drop of light, worn close.', 'lumiere-pear-pendant' ),
		'earrings'           => array( 'Earrings', '', 'Studs to sleep in, hoops to live in and drops for the moments that matter.', 'lumiere-studs-050' ),
		'stud-earrings'      => array( 'Stud Earrings', 'earrings', 'Diamond studs set in our signature four-claw basket.', 'lumiere-studs-100' ),
		'statement-earrings' => array( 'Statement Earrings', 'earrings', 'Articulated diamonds that move with you.', 'aube-champagne-drops' ),
		'hoop-earrings'      => array( 'Hoop Earrings', 'earrings', 'Huggies and hoops in polished 18k gold.', 'sillage-twist-hoops' ),
		'bracelets'          => array( 'Bracelets', '', 'Tennis bracelets, bangles and chains, finished by hand.', 'lumiere-tennis' ),
		'bangles'            => array( 'Bangles', 'bracelets', 'Rigid forms in polished gold, some touched with diamonds.', 'aube-baguette-bangle' ),
		'wedding-jewellery'  => array( 'Wedding Jewellery', '', 'Wedding bands, eternity rings and the quiet pieces you will wear on the day and every day after.', 'lumiere-eternity' ),
		'bridal'             => array( 'Bridal Collection', '', 'The Aube bridal collection and our most-loved engagement rings, made to order in the Paris atelier. Book a private appointment to see them in person.', 'aube-champagne-drops' ),
		'fine-jewellery'     => array( 'Fine Jewellery', '', 'Our most exceptional pieces: rivières, statement earrings and diamonds of rare quality.', 'lumiere-riviere' ),
	),
	'attributes' => array(
		// slug => [ label, has_archives, terms ].
		'metal'      => array(
			'Metal',
			false,
			array(
				'yellow-gold' => '18k Yellow Gold',
				'white-gold'  => '18k White Gold',
				'rose-gold'   => '18k Rose Gold',
				'platinum'    => 'Platinum 950',
			),
		),
		'ring-size'  => array(
			'Ring size',
			false,
			array(
				'48' => '48 (US 4½)',
				'50' => '50 (US 5¼)',
				'52' => '52 (US 6)',
				'54' => '54 (US 7)',
				'56' => '56 (US 7¾)',
				'58' => '58 (US 8½)',
			),
		),
		'gemstone'   => array(
			'Gemstone',
			false,
			array(
				'diamond'           => 'Diamond',
				'champagne-diamond' => 'Champagne diamond',
				'pearl'             => 'Pearl',
			),
		),
		'collection' => array(
			'Collection',
			true,
			array(
				'lumiere'  => 'Lumière',
				'sillage'  => 'Sillage',
				'aube'     => 'Aube',
				'heritage' => 'Héritage',
			),
		),
	),
	'collection_descriptions' => array(
		'lumiere'  => 'Lumière lets the diamond float: claws drawn to a single point and galleries cut away so light enters from every side.',
		'sillage'  => 'Sillage — the trace a movement leaves behind. Fluid gold, carved by hand and finished in two textures.',
		'aube'     => 'Aube, the first light of morning: our bridal collection of soft halos, pearls and champagne diamonds.',
		'heritage' => 'Héritage reinterprets the oldest forms in jewellery — the signet, the huggie — for the next generation.',
	),
);
