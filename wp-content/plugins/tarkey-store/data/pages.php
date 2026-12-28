<?php
/**
 * Starter pages. Created once by "wp tarkey setup"; edit them in wp-admin after that.
 * The delivery, returns, size and policy wording is a draft for the shop owner to confirm.
 *
 * @package Tarkey_Store
 */

defined( 'ABSPATH' ) || exit;

$p  = static fn( $text ) => "<!-- wp:paragraph -->\n<p>{$text}</p>\n<!-- /wp:paragraph -->\n\n";
$h  = static fn( $text ) => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">{$text}</h2>\n<!-- /wp:heading -->\n\n";
$sc = static fn( $text ) => "<!-- wp:shortcode -->\n{$text}\n<!-- /wp:shortcode -->\n\n";
$ul = static fn( $items ) => "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode( '', array_map( static fn( $item ) => "<!-- wp:list-item -->\n<li>{$item}</li>\n<!-- /wp:list-item -->", $items ) ) . "</ul>\n<!-- /wp:list -->\n\n";
$tb = static function ( $head, $rows ) {
	$cells = static fn( $row, $tag ) => '<tr>' . implode( '', array_map( static fn( $cell ) => "<{$tag}>{$cell}</{$tag}>", $row ) ) . '</tr>';
	return "<!-- wp:table -->\n<figure class=\"wp-block-table\"><table class=\"has-fixed-layout\"><thead>" . $cells( $head, 'th' ) . '</thead><tbody>' . implode( '', array_map( static fn( $row ) => $cells( $row, 'td' ), $rows ) ) . "</tbody></table></figure>\n<!-- /wp:table -->\n\n";
};

return array(
	'home'             => array( 'Home', '' ),
	'shop'             => array( 'Shop', '' ),
	'cart'             => array( 'Your cart', $sc( '[woocommerce_cart]' ) ),
	'checkout'         => array( 'Checkout', $sc( '[woocommerce_checkout]' ) ),
	'my-account'       => array( 'Your account', $sc( '[woocommerce_my_account]' ) ),
	'wishlist'         => array( 'Wishlist', "<!-- wp:html -->\n<div data-wishlist aria-live=\"polite\"><p>Your saved products are kept in this browser.</p></div>\n<!-- /wp:html -->" ),
	'track-order'      => array( 'Track your order', $p( 'Enter the order number from your confirmation and the email you used at checkout.' ) . $sc( '[woocommerce_order_tracking]' ) ),
	'size-guide'       => array(
		'Size guide',
		$h( 'Shirts' ) . $p( 'Measure around the fullest part of your chest, under the arms. If you fall between two sizes, take the larger one for a looser fit.' )
		. $tb( array( 'Size', 'Chest, inches', 'Chest, cm' ), array( array( 'M', '38 to 40', '97 to 102' ), array( 'L', '40 to 42', '102 to 107' ), array( 'XL', '42 to 44', '107 to 112' ) ) )
		. $h( 'Jeans' ) . $p( 'Measure your waist where you wear your jeans, or lay your best pair flat, measure across the waistband and double it.' )
		. $tb( array( 'Size', 'Waist, inches', 'Waist, cm' ), array( array( '30', '30', '76' ), array( '32', '32', '81' ), array( '34', '34', '86' ), array( '36', '36', '91' ) ) ),
	),
	'wholesale'        => array(
		'Wholesale',
		$p( 'We supply shirts and jeans to shops. The minimum order is 60 pieces.' )
		. $p( 'Fill in how many you want of each and send the sheet. We reply with prices and dates.' )
		. $sc( '[tarkey_enquiry kind="wholesale"]' ),
	),
	'about'            => array(
		'About Tarkey',
		$p( 'Tarkey is a small shirt and jeans brand from Mumbai. The name is a registered trademark, and you will find it on the brown paper tag and the cream label inside every collar.' )
		. $p( 'Most of what we make is cotton shirts: dobby solids in eleven colours, and checks and stripes woven from dyed thread. We put a second layer of cloth across the shoulders, because that is where a shirt gives up first.' )
		. $p( 'We sell to people one shirt at a time, and to shops from 60 pieces.' ),
		'real/floor-white',
		'White Tarkey shirt with its brown tag at the front of a full rail',
	),
	'contact'          => array(
		'Contact',
		$p( 'Call or WhatsApp <a href="tel:+919892464787">+91 98924 64787</a>, or leave a message here.' ) . $sc( '[tarkey_enquiry kind="contact"]' ),
		'real/floor-blue',
		'Powder blue Tarkey shirt on the rail',
	),
	'shipping-returns' => array(
		'Delivery and returns',
		$h( 'Delivery' ) . $p( 'We deliver across India. Delivery is free on orders over ₹1,999 and costs ₹80 below that. You will see the exact charge before you pay.' )
		. $p( 'We will message you on the mobile number you give at checkout when the parcel is on its way.' )
		. $h( 'Cash on delivery' ) . $p( 'Choose cash on delivery at checkout and pay the courier when the parcel arrives. We ask you to confirm the order on WhatsApp before we pack it.' )
		. $h( 'Returns and exchanges' ) . $p( 'If the size is wrong or you change your mind, tell us within 7 days of delivery. The item has to be unworn, unwashed and still have its tag.' )
		. $ul( array( 'Exchange it for another size or colour, if we have it.', 'Or send it back and we refund what you paid for the item.', 'If we sent the wrong or a damaged item, we pay for the return.' ) )
		. $p( '<a href="' . esc_url( home_url( '/exchange/' ) ) . '">Ask for an exchange</a> with your order number and mobile number.' ),
	),
	'exchange'         => array(
		'Exchange a size',
		$p( 'Tell us within 7 days of delivery. The item has to be unworn, unwashed and still have its tag.' ) . $sc( '[tarkey_exchange]' ),
	),
	'privacy-policy'   => array(
		'Privacy policy',
		$p( 'This page explains what we collect when you shop here and why.' )
		. $h( 'What we collect' ) . $ul( array( 'Your name, address, mobile number and email, so we can deliver your order and contact you about it.', 'What you ordered and how you chose to pay.', 'If you send an enquiry, a wholesale order sheet or an exchange request, whatever you write in the form.' ) )
		. $h( 'Who sees it' ) . $p( 'We share your name, address and mobile number with the courier who delivers your parcel. We do not sell your details.' )
		. $h( 'Cookies' ) . $p( 'The shop uses cookies to remember your cart and keep you signed in. Your wishlist is stored only in your own browser.' )
		. $h( 'Your choices' ) . $p( 'Ask us to show, correct or delete the details we hold about you at any time through the contact page.' ),
	),
	'terms'            => array(
		'Terms',
		$p( 'These terms apply when you buy from this website.' )
		. $h( 'Prices' ) . $p( 'Prices are in Indian rupees and include all taxes. Delivery is shown separately at checkout.' )
		. $h( 'Orders' ) . $p( 'Your order is confirmed when you see the confirmation page. If something turns out to be out of stock we will tell you and cancel or change that item.' )
		. $h( 'Colours' ) . $p( 'Screens show colour differently. The cloth may look slightly lighter or darker in your hand.' )
		. $h( 'Returns' ) . $p( 'See the delivery and returns page.' )
		. $h( 'Law' ) . $p( 'These terms are governed by the laws of India, and the courts of Mumbai have jurisdiction.' ),
	),
);
