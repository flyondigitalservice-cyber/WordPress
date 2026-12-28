<?php
/**
 * Starter catalogue. Imported once by "wp tarkey setup"; edit products in wp-admin after that.
 *
 * @package Tarkey_Store
 */

defined( 'ABSPATH' ) || exit;

$tarkey_dobby = 'A solid colour with something going on up close. The dobby weave puts a small raised texture through the cotton, so it catches light where a flat shirt would not. Wear it buttoned with dark jeans or open over a white t-shirt.';
$tarkey_check = 'The check is woven from dyed thread, so it looks the same on the inside of the cuff as it does on the front. The cotton has a dry, linen-like hand and sits a little loose, which is what you want from April to October.';
$tarkey_strip = 'Uneven stripes, woven in rather than printed. The cotton has a dry, linen-like hand and creases softly. It looks better by the evening than it did in the morning.';
$tarkey_util  = 'Two chest pockets with buttoned flaps, deep enough for a phone. The cotton is a little heavier than our dobby, so it also works as a light layer over a t-shirt.';
$tarkey_print = 'A shirt for the wedding after-party, the long weekend and the photo. Keep everything else plain: dark jeans, clean shoes, done.';

$tarkey_shirt = array(
	'cats'   => array( 'shirts' ),
	'price'  => '1399',
	'sizes'  => array( 'M', 'L', 'XL' ),
	'fabric' => '100% cotton',
	'fit'    => 'Regular',
);
$tarkey_jean  = array(
	'cats'   => array( 'jeans' ),
	'price'  => '1799',
	'sizes'  => array( '30', '32', '34', '36' ),
	'fabric' => 'Cotton denim',
);

$tarkey_items = array();
foreach ( array(
	array( 'WHT', 'White', '#f1f1ec', 'White', 'd_white', 'floor-white' ),
	array( 'PBL', 'Powder blue', '#a7bfdc', 'Blue', 'd_powder-blue', 'floor-blue' ),
	array( 'ROS', 'Dusty rose', '#d7a5a8', 'Pink', 'd_dusty-rose', '' ),
	array( 'LIL', 'Lilac', '#b9a6ce', 'Purple', 'd_lilac', '' ),
	array( 'MNT', 'Mint', '#b0d0bf', 'Green', 'd_mint', '' ),
	array( 'TEA', 'Teal', '#2c6a74', 'Blue', 'd_teal', '' ),
	array( 'OLV', 'Olive', '#6a6a3c', 'Green', 'd_olive', '' ),
	array( 'FOR', 'Forest', '#23483a', 'Green', 'd_forest', '' ),
	array( 'RST', 'Rust', '#a5482b', 'Rust', 'd_rust', '' ),
	array( 'PLM', 'Plum', '#57283f', 'Purple', 'd_plum', '' ),
	array( 'BLK', 'Black', '#222225', 'Black', 'd_black', '' ),
) as $tarkey_row ) {
	$tarkey_items[] = array(
		'sku'    => 'TK-DOB-' . $tarkey_row[0],
		'name'   => $tarkey_row[1] . ' dobby shirt',
		'style'  => 'dobby',
		'cats'   => array( 'shirts', 'solid-shirts' ),
		'colour' => $tarkey_row[1],
		'hex'    => $tarkey_row[2],
		'family' => $tarkey_row[3],
		'short'  => 'Textured dobby cotton, one chest pocket, double shoulders.',
		'desc'   => $tarkey_dobby,
		'image'  => $tarkey_row[4],
		'real'   => $tarkey_row[5],
		'collar' => 'Button-down',
		'pocket' => 'One, chest',
	) + $tarkey_shirt;
}
foreach ( array(
	array( 'TK-CHK-BLK', 'Black and white check shirt', 'check', 'check-shirts', 'Black and white', '#3a3a3c', 'Black', 'A big, graphic check in linen-look cotton.', $tarkey_check, 'c_bw', 'floor-bw', 'One, chest' ),
	array( 'TK-CHK-SAG', 'Sage check shirt', 'check', 'check-shirts', 'Sage', '#5d8a72', 'Green', 'Soft green and off-white, in linen-look cotton.', $tarkey_check, 'c_sage', 'floor-sage', 'One, chest' ),
	array( 'TK-CHK-RED', 'Red madras check shirt', 'check', 'check-shirts', 'Red madras', '#a63d3f', 'Red', 'Brick red, navy and cream, in linen-look cotton.', $tarkey_check, 'c_red', 'floor-madras', 'One, chest' ),
	array( 'TK-CHK-AQU', 'Aqua check shirt', 'check', 'check-shirts', 'Aqua', '#5fa9b5', 'Blue', 'A small sea-blue check in linen-look cotton.', $tarkey_check, 'c_aqua', 'floor-aqua', 'One, chest' ),
	array( 'TK-STR-GRY', 'Grey stripe shirt', 'stripe', 'stripe-shirts', 'Grey', '#9aa0a6', 'Grey', 'Wide grey stripes on white, in linen-look cotton.', $tarkey_strip, 's_grey', 'floor-stripe', 'One, chest' ),
	array( 'TK-STR-BLU', 'Blue stripe shirt', 'stripe', 'stripe-shirts', 'Blue', '#7f9fcb', 'Blue', 'Narrow blue stripes on white, in linen-look cotton.', $tarkey_strip, 's_blue', '', 'One, chest' ),
	array( 'TK-DBL-NVY', 'Navy double-pocket shirt', 'double', 'double-pocket-shirts', 'Navy', '#2b4470', 'Navy', 'Two flap pockets and white buttons.', $tarkey_util, 'u_navy', '', 'Two, with flaps' ),
	array( 'TK-DBL-SAG', 'Sage double-pocket shirt', 'double', 'double-pocket-shirts', 'Sage', '#7b9a83', 'Green', 'Two flap pockets and white buttons.', $tarkey_util, 'u_sage', '', 'Two, with flaps' ),
	array( 'TK-DBL-COR', 'Coral double-pocket shirt', 'double', 'double-pocket-shirts', 'Coral', '#e08e84', 'Pink', 'Two flap pockets and white buttons.', $tarkey_util, 'u_coral', '', 'Two, with flaps' ),
	array( 'TK-PRT-LIL', 'Navy lily print shirt', 'print', 'printed-shirts', 'Navy lily', '#1c2640', 'Navy', 'White lilies on deep navy.', $tarkey_print, 'f_lily', '', 'None' ),
	array( 'TK-PRT-ROS', 'White rose print shirt', 'print', 'printed-shirts', 'White rose', '#efeef0', 'White', 'Small red roses on white.', $tarkey_print, 'f_rose', '', 'One, chest' ),
	array( 'TK-PRT-MAR', 'Navy marigold print shirt', 'print', 'printed-shirts', 'Navy marigold', '#e0a92f', 'Navy', 'Yellow and pink marigolds on navy.', $tarkey_print, 'f_gold', '', 'One, chest' ),
) as $tarkey_row ) {
	$tarkey_items[] = array(
		'sku'    => $tarkey_row[0],
		'name'   => $tarkey_row[1],
		'style'  => $tarkey_row[2],
		'cats'   => array( 'shirts', $tarkey_row[3] ),
		'colour' => $tarkey_row[4],
		'hex'    => $tarkey_row[5],
		'family' => $tarkey_row[6],
		'short'  => $tarkey_row[7],
		'desc'   => $tarkey_row[8],
		'image'  => $tarkey_row[9],
		'real'   => $tarkey_row[10],
		'pocket' => $tarkey_row[11],
		'collar' => 'Classic',
	) + $tarkey_shirt;
}
foreach ( array(
	array( 'TK-JNS-IND', 'Slim indigo jeans', 'Indigo', '#26324d', 'Navy', 'Slim', 'Dark, almost unwashed', 'The dark pair. Smart enough for the office on Friday.', 'Deep indigo with very little fading, cut slim from the thigh down. The darkest blue we make, and the easiest to dress up.', 'j_indigo' ),
	array( 'TK-JNS-MID', 'Straight mid blue jeans', 'Mid blue', '#4a6b92', 'Blue', 'Straight', 'Mid blue, faded at the thigh', 'The everyday pair. Goes with every shirt on the rail.', 'A classic faded blue with a straight leg that sits cleanly over sneakers or boots. Start here if you only want one pair.', 'j_mid' ),
	array( 'TK-JNS-BLK', 'Slim black jeans', 'Black', '#2a2a2c', 'Black', 'Slim', 'Soft black', 'Black, slim and quiet.', 'Washed once so the black is soft rather than shiny. Good under a print or a check, and after dark.', 'j_black' ),
	array( 'TK-JNS-LGT', 'Relaxed light blue jeans', 'Light blue', '#8fb0cc', 'Blue', 'Relaxed', 'Light, well faded', 'A wider leg and a lighter wash.', 'Room through the thigh and a leg that falls straight. The lightest wash we have, best with white, olive or a stripe.', 'j_light' ),
	array( 'TK-JNS-GRY', 'Tapered grey jeans', 'Grey', '#6d7074', 'Grey', 'Tapered', 'Stone grey', 'For when blue is not the answer.', 'Easy at the top and narrow at the ankle, in a faded stone grey. Sits well with navy, coral and black.', 'j_grey' ),
) as $tarkey_row ) {
	$tarkey_items[] = array(
		'sku'    => $tarkey_row[0],
		'name'   => $tarkey_row[1],
		'style'  => 'jeans',
		'colour' => $tarkey_row[2],
		'hex'    => $tarkey_row[3],
		'family' => $tarkey_row[4],
		'fit'    => $tarkey_row[5],
		'wash'   => $tarkey_row[6],
		'short'  => $tarkey_row[7],
		'desc'   => $tarkey_row[8],
		'image'  => $tarkey_row[9],
		'back'   => 'TK-JNS-MID' === $tarkey_row[0] ? 'j_back' : '',
		'real'   => '',
	) + $tarkey_jean;
}

return array(
	'colours'    => array(
		'White'  => '#f1f1ec',
		'Black'  => '#222225',
		'Grey'   => '#8c9196',
		'Blue'   => '#7fa3d1',
		'Navy'   => '#2a3f66',
		'Green'  => '#5f8a70',
		'Purple' => '#8b6a9c',
		'Pink'   => '#dba0a2',
		'Red'    => '#a63d3f',
		'Rust'   => '#a5482b',
	),
	'sizes'      => array( 'M', 'L', 'XL', '30', '32', '34', '36' ),
	'fits'       => array( 'Regular', 'Slim', 'Straight', 'Relaxed', 'Tapered' ),
	'categories' => array(
		'shirts'               => array( 'Shirts', '', 'All shirts', 'Cotton shirts in solids, checks, stripes and prints. Sizes M, L and XL.', 'd_olive' ),
		'solid-shirts'         => array( 'Solid shirts', 'shirts', 'Solids', 'Dobby cotton in eleven colours. Smooth from across the room, textured up close.', 'd_rust' ),
		'check-shirts'         => array( 'Check shirts', 'shirts', 'Checks', 'Yarn-dyed checks in cotton with a linen look.', 'c_red' ),
		'stripe-shirts'        => array( 'Stripe shirts', 'shirts', 'Stripes', 'Yarn-dyed stripes in cotton with a linen look.', 's_grey' ),
		'double-pocket-shirts' => array( 'Double-pocket shirts', 'shirts', 'Double pocket', 'Two flap pockets, white buttons, slightly heavier cotton.', 'u_navy' ),
		'printed-shirts'       => array( 'Printed shirts', 'shirts', 'Prints', 'Lilies, roses and marigolds.', 'f_lily' ),
		'jeans'                => array( 'Jeans', '', 'Jeans', 'Five washes, four fits. Waist 30 to 36.', 'j_mid' ),
	),
	'products'   => $tarkey_items,
	/* Shelf order in the shop: a mix, so the first screen shows the range. */
	'order'      => array(
		'TK-DOB-OLV', 'TK-CHK-RED', 'TK-JNS-MID', 'TK-DOB-PBL', 'TK-PRT-LIL', 'TK-STR-GRY',
		'TK-CHK-BLK', 'TK-JNS-IND', 'TK-DOB-RST', 'TK-DBL-NVY', 'TK-DOB-WHT', 'TK-CHK-SAG',
		'TK-DOB-TEA', 'TK-PRT-ROS', 'TK-JNS-BLK', 'TK-DOB-ROS', 'TK-STR-BLU', 'TK-DOB-FOR',
		'TK-DBL-SAG', 'TK-JNS-LGT', 'TK-CHK-AQU', 'TK-DOB-PLM', 'TK-PRT-MAR', 'TK-DOB-MNT',
		'TK-DBL-COR', 'TK-DOB-BLK', 'TK-JNS-GRY', 'TK-DOB-LIL',
	),
	'pairs'      => array(
		'jeans'  => array( 'TK-DOB-WHT', 'TK-CHK-RED', 'TK-DOB-OLV', 'TK-STR-GRY' ),
		'shirts' => array( 'TK-JNS-MID', 'TK-JNS-IND', 'TK-JNS-BLK', 'TK-JNS-LGT' ),
	),
);
