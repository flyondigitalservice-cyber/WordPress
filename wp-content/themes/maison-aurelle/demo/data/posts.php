<?php
/**
 * Demo Journal articles.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

$p  = static fn( string $text ): string => '<!-- wp:paragraph --><p>' . $text . '</p><!-- /wp:paragraph -->';
$h2 = static fn( string $text ): string => '<!-- wp:heading --><h2 class="wp-block-heading">' . $text . '</h2><!-- /wp:heading -->';
$q  = static fn( string $text, string $cite ): string => '<!-- wp:quote {"className":"is-style-ma-pull"} --><blockquote class="wp-block-quote is-style-ma-pull"><!-- wp:paragraph --><p>' . $text . '</p><!-- /wp:paragraph --><cite>' . $cite . '</cite></blockquote><!-- /wp:quote -->';

return array(
	'choosing-an-engagement-ring' => array(
		'title'    => 'How to choose an engagement ring, according to our master setter',
		'category' => 'Guides',
		'image'    => 'journal-1.webp',
		'days_ago' => 6,
		'excerpt'  => 'Shape, setting, metal and the question nobody asks: how will it look in ten years? Our head setter shares what she tells every couple.',
		'content'  => $p( 'Every week, couples sit down at the long oak table in our salon with the same mixture of excitement and nerves. Before we look at a single diamond, our head setter asks them one question: how does the person who will wear it actually live?' )
			. $h2( 'Start with the hand, not the stone' ) . $p( 'An oval elongates the finger; a round brilliant is the most luminous; a cushion is softer and more romantic. Try each on — photographs never tell the whole story.' )
			. $h2( 'Choose a setting for everyday life' ) . $p( 'Six claws hold a stone more securely than four; a lower basket suits a busy life. Our Lumière setting raises the stone just enough to let the light in, without catching on knitwear.' )
			. $q( 'The best ring is the one you forget you are wearing — until the light catches it.', 'Head Setter, Maison Aurelle' )
			. $h2( 'Think about the wedding band now' ) . $p( 'If the wedding band should sit flush, choose an engagement ring designed for it. Every Lumière solitaire pairs with the Aube bands without a gap.' )
			. '<!-- wp:paragraph --><p><a href="{{cat:engagement-rings}}">Explore engagement rings</a></p><!-- /wp:paragraph -->',
	),
	'the-four-cs'                 => array(
		'title'    => 'The 4Cs, explained without the jargon',
		'category' => 'Guides',
		'image'    => 'journal-2.webp',
		'days_ago' => 21,
		'excerpt'  => 'Cut, colour, clarity and carat — what matters, what matters less, and where we spend our clients’ budgets first.',
		'content'  => $p( 'The four Cs describe a diamond, but they do not describe beauty. Here is how we balance them when we choose stones for the atelier.' )
			. $h2( 'Cut comes first' ) . $p( 'Cut decides how a diamond returns light. A beautifully cut stone of slightly lower colour will always outshine a poorly cut one of higher colour.' )
			. $h2( 'Colour and clarity' ) . $p( 'Most eyes cannot tell an F from a G once set. We look for stones that are eye-clean rather than flawless, and spend the difference on cut.' )
			. $h2( 'Carat, last' ) . $p( 'Size is the most visible C and the least important to beauty. A well-cut 0.90 ct can look larger than a deep 1.00 ct.' ),
	),
	'caring-for-fine-jewellery'   => array(
		'title'    => 'Caring for fine jewellery: a short guide',
		'category' => 'Care',
		'image'    => 'journal-3.webp',
		'days_ago' => 40,
		'excerpt'  => 'Five simple habits that keep gold bright and diamonds brilliant — and when to bring them back to the atelier.',
		'content'  => $p( 'Fine jewellery is made to be worn. A few habits keep it looking as it did on the first day.' )
			. $h2( 'Last on, first off' ) . $p( 'Put jewellery on after perfume and lotions, and take it off before sport, swimming or the gym.' )
			. $h2( 'Clean gently' ) . $p( 'Warm water, a drop of mild soap and a soft brush are all a diamond needs. Dry with a lint-free cloth.' )
			. $h2( 'Store separately' ) . $p( 'Diamonds scratch gold and each other. Keep every piece in its own pouch or compartment.' )
			. $h2( 'Visit the atelier' ) . $p( 'Bring your pieces to us once a year for a complimentary inspection, re-tightening and polish.' ),
	),
	'inside-the-atelier'          => array(
		'title'    => 'Inside the atelier: 120 hours of a rivière',
		'category' => 'Atelier',
		'image'    => 'journal-4.webp',
		'days_ago' => 60,
		'excerpt'  => 'From the first drawing to the final polish, we followed the Lumière rivière through four months at the bench.',
		'content'  => $p( 'The Lumière rivière begins long before anyone touches gold: our gemmologist spends weeks assembling forty-one diamonds that grade in a seamless line from centre to clasp.' )
			. $h2( 'Forty-one collets' ) . $p( 'Each stone sits in its own collet, built by hand and articulated to its neighbours so the necklace falls like water.' )
			. $q( 'You can only set a rivière when the atelier is quiet. Every claw is a held breath.', 'Setter, Maison Aurelle' )
			. $h2( 'The last ten hours' ) . $p( 'Polishing between the collets is done with threads and the finest compounds. Only then is the necklace signed.' ),
	),
	'the-art-of-layering-gold'    => array(
		'title'    => 'The art of layering gold',
		'category' => 'Style',
		'image'    => 'journal-5.webp',
		'days_ago' => 85,
		'excerpt'  => 'Three lengths, two textures, one drop of light: a simple formula for layering Sillage chains with a Lumière pendant.',
		'content'  => $p( 'Layering is less about quantity than rhythm. Our stylists use three simple rules.' )
			. $h2( 'Vary the lengths' ) . $p( 'Keep at least 4 cm between layers so each chain has room to move: 40, 45 and 50 cm is a perfect start.' )
			. $h2( 'Mix weights' ) . $p( 'Pair a fine chain with a substantial oval link, then add a single pendant to draw the eye.' )
			. $h2( 'Keep one metal' ) . $p( 'Staying in one gold colour lets texture and shape do the talking.' )
			. '<!-- wp:paragraph --><p><a href="{{cat:necklaces}}">Shop necklaces</a></p><!-- /wp:paragraph -->',
	),
);
