<?php
/**
 * Checks the markup of a running store. Reads pages only, changes nothing.
 *
 *   php tests/check-pages.php https://example.com
 *
 * @package Craft_Time_SEO
 */

if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) ) {
	exit( 1 );
}
$base   = rtrim( $argv[1], '/' );
$failed = 0;

function ctseo_get( $url ) {
	$body = file_get_contents( $url, false, stream_context_create( array( 'http' => array( 'ignore_errors' => true, 'timeout' => 60 ) ) ) );
	preg_match( '/ (\d{3})/', $http_response_header[0], $m );
	return array( (int) $m[1], (string) $body );
}

function ctseo_expect( $ok, $label ) {
	global $failed;
	$failed += $ok ? 0 : 1;
	echo ( $ok ? '  ok   ' : '  FAIL ' ) . $label . "\n";
}

function ctseo_page( $url ) {
	list( $status, $html ) = ctseo_get( $url );
	$dom                   = new DOMDocument();
	libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="UTF-8">' . $html );
	$x    = new DOMXPath( $dom );
	$page = array(
		'status'    => $status,
		'title'     => array(),
		'canonical' => array(),
		'meta'      => array(),
		'types'     => array(),
		'nodes'     => array(),
	);
	foreach ( $x->query( '//head/title' ) as $n ) {
		$page['title'][] = $n->textContent;
	}
	foreach ( $x->query( '//link[@rel="canonical"]' ) as $n ) {
		$page['canonical'][] = $n->getAttribute( 'href' );
	}
	foreach ( $x->query( '//meta[@name or @property]' ) as $n ) {
		$page['meta'][ $n->getAttribute( 'name' ) . $n->getAttribute( 'property' ) ][] = $n->getAttribute( 'content' );
	}
	foreach ( $x->query( '//script[@type="application/ld+json"]' ) as $n ) {
		$data = json_decode( $n->textContent, true );
		ctseo_expect( is_array( $data ), 'JSON-LD parses' );
		foreach ( isset( $data['@graph'] ) ? $data['@graph'] : array( $data ) as $node ) {
			$page['types'][]                = $node['@type'];
			$page['nodes'][ $node['@type'] ] = $node;
		}
	}
	return $page;
}

$sitemap = ctseo_get( $base . '/wp-sitemap.xml' )[1];
preg_match_all( '#<loc>([^<]+)</loc>#', $sitemap, $m );
$maps = implode( ' ', $m[1] );
echo "Sitemap and robots\n";
ctseo_expect( false !== strpos( $maps, 'posts-product' ) && false !== strpos( $maps, 'product_cat' ), 'products and categories listed' );
ctseo_expect( ! preg_match( '/users|taxonomies-category|posts-post/', $maps ), 'no users, blog categories or sample post' );
$pages = ctseo_get( $base . '/wp-sitemap-posts-page-1.xml' )[1];
ctseo_expect( ! preg_match( '#/(cart|checkout|my-account)/#', $pages ) && false !== strpos( $pages, '/shop/' ), 'shop listed; cart, checkout and account left out' );
$robots = ctseo_get( $base . '/robots.txt' )[1];
ctseo_expect( false !== stripos( $robots, 'Sitemap: ' . $base . '/wp-sitemap.xml' ) && ! preg_match( '#^Disallow: /\s*$#mi', $robots ), 'robots.txt names the sitemap and does not block the site' );
preg_match_all( '#<loc>([^<]+)</loc>#', ctseo_get( $base . '/wp-sitemap-posts-product-1.xml' )[1], $products );
preg_match_all( '#<loc>([^<]+)</loc>#', ctseo_get( $base . '/wp-sitemap-taxonomies-product_cat-1.xml' )[1], $cats );

$sample = array();
foreach ( array( 'casio', 'citizen', 'seiko' ) as $brand ) {
	$found  = array_values( preg_grep( '#/product/' . $brand . '#', $products[1] ) );
	$sample = array_merge( $sample, array_slice( $found, 0, 1 ), array_slice( $found, -1 ) );
}
$views = array( $base . '/' => 'home', $base . '/shop/' => 'shop', $base . '/shop/page/2/' => 'shop' );
$views += array_fill_keys( $cats[1], 'category' ) + array_fill_keys( $sample, 'product' );
$want   = array(
	'home'     => array( 'OnlineStore', 'WebSite' ),
	'shop'     => array( 'CollectionPage' ),
	'category' => array( 'BreadcrumbList', 'CollectionPage' ),
	'product'  => array( 'BreadcrumbList', 'Product' ),
);
$seen = array();
foreach ( $views as $url => $view ) {
	echo $view . ' ' . $url . "\n";
	$p = ctseo_page( $url );
	ctseo_expect( 200 === $p['status'] && 1 === count( $p['title'] ), 'one title: ' . implode( ' || ', $p['title'] ) );
	$desc = isset( $p['meta']['description'] ) ? $p['meta']['description'] : array();
	ctseo_expect( 1 === count( $desc ) && mb_strlen( $desc[0] ) >= 50 && mb_strlen( $desc[0] ) <= 160, 'one description: ' . implode( ' || ', $desc ) );
	ctseo_expect( array( $url ) === $p['canonical'], 'one canonical, to itself' );
	foreach ( array( 'og:type', 'og:title', 'og:description', 'og:url', 'og:site_name', 'twitter:card' ) as $tag ) {
		if ( ! isset( $p['meta'][ $tag ] ) || 1 !== count( $p['meta'][ $tag ] ) ) {
			ctseo_expect( false, 'exactly one ' . $tag );
		}
	}
	ctseo_expect( ! empty( $p['meta']['og:image'] ), 'has og:image' );
	sort( $p['types'] );
	$types = array_values( array_diff( $p['types'], 'shop' === $view ? array( 'BreadcrumbList' ) : array() ) );
	ctseo_expect( $want[ $view ] === $types, 'structured data, each once: ' . implode( ', ', $p['types'] ) );
	ctseo_expect( false === strpos( implode( ' ', isset( $p['meta']['robots'] ) ? $p['meta']['robots'] : array() ), 'noindex' ), 'indexable' );
	$json = json_encode( $p['nodes'] );
	ctseo_expect( ! preg_match( '/aggregateRating|"review"|authori[sz]ed|official/i', $json . implode( $desc ) ), 'no rating or authorised-dealer claim' );
	if ( 'product' === $view ) {
		$n = $p['nodes']['Product'];
		ctseo_expect( ! empty( $n['brand']['name'] ) && ! empty( $n['mpn'] ) && ! empty( $n['image'] ) && ! empty( $n['offers'][0]['price'] ) && 'AED' === $n['offers'][0]['priceCurrency'] && ! empty( $n['offers'][0]['availability'] ), 'product has brand, model number, image, price and stock' );
	}
	$key = $p['title'][0] . '|' . $desc[0];
	ctseo_expect( ! isset( $seen[ $key ] ), 'title and description unique' );
	$seen[ $key ] = 1;
}

echo "Views that should stay out of the index\n";
foreach ( array( '/shop/?on_sale=1', '/shop/?min_price=0&max_price=250', '/?s=seiko&post_type=product', '/cart/' ) as $path ) {
	$p = ctseo_page( $base . $path );
	ctseo_expect( isset( $p['meta']['robots'] ) && false !== strpos( implode( ' ', $p['meta']['robots'] ), 'noindex' ), 'noindex ' . $path );
}
$p = ctseo_page( $base . '/shop/?orderby=date' );
ctseo_expect( array( $base . '/shop/' ) === $p['canonical'], 'sorted shop points to /shop/' );

echo "llms.txt\n";
list( $status, $llms ) = ctseo_get( $base . '/llms.txt' );
ctseo_expect( 200 === $status && 0 === strpos( $llms, '# ' ) && false !== strpos( $llms, 'Craft Time SEO' ), 'served, starts with the store name' );
ctseo_expect( ! preg_match( '#hello-world|/cart/|/checkout/|/my-account/#', $llms ), 'no sample post, cart, checkout or account' );
preg_match_all( '#\]\((https?://[^)]+)\)#', $llms, $links );
foreach ( $links[1] as $link ) {
	$status = ctseo_get( $link )[0];
	if ( 200 !== $status ) {
		ctseo_expect( false, $status . ' ' . $link );
	}
}
ctseo_expect( count( $links[1] ) > 10, count( $links[1] ) . ' links checked' );
$full = ctseo_get( $base . '/llms-full.txt' )[1];
ctseo_expect( count( $products[1] ) === substr_count( $full, '](' . $base . '/product/' ), 'llms-full.txt lists all ' . count( $products[1] ) . ' products' );

echo $failed ? "\n$failed checks failed\n" : "\nAll checks passed\n";
exit( $failed ? 1 : 0 );
