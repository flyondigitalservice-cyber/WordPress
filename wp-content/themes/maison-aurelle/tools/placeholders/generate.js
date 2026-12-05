/**
 * Maison Aurelle — placeholder image generator.
 *
 * Renders text-free, vector still-life placeholders (jewel silhouettes on
 * studio backgrounds) for every demo product and editorial slot, then encodes
 * them to WebP in headless Chromium. Replace them at any time with real
 * photography using the same file names (see IMAGE-BRIEF.md).
 *
 * Usage (from the theme root): node tools/placeholders/generate.js
 * Requires: playwright (with a Chromium build).
 */
'use strict';

const fs = require( 'fs' );
const path = require( 'path' );
const { chromium } = require( 'playwright' );

const THEME = path.resolve( __dirname, '../..' );
const PRODUCT_DIR = path.join( THEME, 'demo/images' );
const EDITORIAL_DIR = path.join( THEME, 'assets/images/editorial' );
const BRAND_DIR = path.join( THEME, 'assets/images/brand' );

/* Palettes ------------------------------------------------------------ */
const METALS = {
	'yellow-gold': [ '#fbedc0', '#d9b46a', '#a97c35', '#f3d891', '#c99d4f' ],
	'rose-gold': [ '#fbe1d3', '#d9a088', '#a86a55', '#f2c6b1', '#c98a73' ],
	'white-gold': [ '#ffffff', '#d9dadb', '#9fa2a6', '#f2f2f1', '#c3c5c8' ],
	platinum: [ '#fafbfc', '#cfd3d8', '#8f949b', '#eceef1', '#b7bcc2' ],
};

const SCENES = [
	{ bg: [ '#fbf8f2', '#efe7da' ], shadow: 0.22, scale: 1, rotate: 0, dx: 0, dy: 0 },
	{ bg: [ '#f3ece0', '#e2d6c3' ], shadow: 0.18, scale: 1.6, rotate: -10, dx: 0, dy: 260 },
	{ bg: [ '#ebe0cf', '#cdbb9f' ], shadow: 0.32, scale: 0.88, rotate: 12, dx: 30, dy: 20, silk: true },
	{ bg: [ '#34302b', '#141312' ], shadow: 0.55, scale: 1.04, rotate: -4, dx: 0, dy: 0, dark: true },
];

/* Products: image set => drawing recipe ------------------------------- */
const PRODUCTS = {
	'lumiere-oval-solitaire': { type: 'ring', stone: 'oval', metal: 'platinum' },
	'lumiere-round-solitaire': { type: 'ring', stone: 'round', metal: 'white-gold' },
	'aube-pave-halo': { type: 'ring', stone: 'halo', metal: 'rose-gold' },
	'lumiere-eternity': { type: 'ring', stone: 'eternity', metal: 'yellow-gold' },
	'sillage-dome': { type: 'ring', stone: 'dome', metal: 'yellow-gold' },
	'heritage-signet': { type: 'ring', stone: 'signet', metal: 'yellow-gold' },
	'aube-band-2mm': { type: 'ring', stone: 'band', band: 16, metal: 'rose-gold' },
	'aube-band-5mm': { type: 'ring', stone: 'band', band: 36, metal: 'yellow-gold' },
	'lumiere-riviere': { type: 'necklace', pendant: 'riviere', metal: 'white-gold' },
	'sillage-oval-chain': { type: 'necklace', pendant: 'links', metal: 'yellow-gold' },
	'lumiere-pear-pendant': { type: 'necklace', pendant: 'pear', metal: 'yellow-gold' },
	'sillage-fine-chain': { type: 'necklace', pendant: 'none', metal: 'yellow-gold' },
	'aube-pearl-pendant': { type: 'necklace', pendant: 'pearl', metal: 'yellow-gold' },
	'lumiere-studs-050': { type: 'earrings', style: 'studs', size: 46, metal: 'white-gold' },
	'lumiere-studs-100': { type: 'earrings', style: 'studs', size: 64, metal: 'platinum' },
	'aube-champagne-drops': { type: 'earrings', style: 'drops', metal: 'rose-gold' },
	'sillage-twist-hoops': { type: 'earrings', style: 'hoops', metal: 'yellow-gold' },
	'heritage-huggies': { type: 'earrings', style: 'huggies', metal: 'yellow-gold' },
	'lumiere-tennis': { type: 'bracelet', style: 'tennis', metal: 'white-gold' },
	'aube-baguette-bangle': { type: 'bracelet', style: 'baguette', metal: 'yellow-gold' },
	'sillage-bangle': { type: 'bracelet', style: 'bangle', metal: 'yellow-gold' },
	'sillage-chain-bracelet': { type: 'bracelet', style: 'chain', metal: 'rose-gold' },
};

/* SVG helpers ---------------------------------------------------------- */
const f = ( n ) => Math.round( n * 10 ) / 10;

function defs( metal, dark ) {
	const m = METALS[ metal ] || METALS[ 'yellow-gold' ];
	return `<defs>
	<linearGradient id="m" x1="0" y1="0" x2="1" y2="1">
		<stop offset="0" stop-color="${ m[ 0 ] }"/><stop offset=".28" stop-color="${ m[ 1 ] }"/>
		<stop offset=".5" stop-color="${ m[ 2 ] }"/><stop offset=".72" stop-color="${ m[ 3 ] }"/>
		<stop offset="1" stop-color="${ m[ 4 ] }"/>
	</linearGradient>
	<linearGradient id="mv" x1="0" y1="0" x2="0" y2="1">
		<stop offset="0" stop-color="${ m[ 3 ] }"/><stop offset=".45" stop-color="${ m[ 1 ] }"/><stop offset="1" stop-color="${ m[ 2 ] }"/>
	</linearGradient>
	<radialGradient id="dia" cx=".42" cy=".38" r=".7">
		<stop offset="0" stop-color="#ffffff"/><stop offset=".45" stop-color="#eef3f6"/>
		<stop offset=".8" stop-color="#b9c6ce"/><stop offset="1" stop-color="#8d9ca6"/>
	</radialGradient>
	<radialGradient id="cha" cx=".4" cy=".35" r=".75">
		<stop offset="0" stop-color="#fff6e6"/><stop offset=".5" stop-color="#e8c491"/><stop offset="1" stop-color="#a87b47"/>
	</radialGradient>
	<radialGradient id="pearl" cx=".38" cy=".32" r=".75">
		<stop offset="0" stop-color="#ffffff"/><stop offset=".55" stop-color="#f3ebe0"/><stop offset="1" stop-color="#c7b8a4"/>
	</radialGradient>
	<radialGradient id="glow" cx=".5" cy=".5" r=".5">
		<stop offset="0" stop-color="#fff" stop-opacity="${ dark ? 0.16 : 0.75 }"/><stop offset="1" stop-color="#fff" stop-opacity="0"/>
	</radialGradient>
	<filter id="soft" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="28"/></filter>
	<filter id="blur6" x="-20%" y="-20%" width="140%" height="140%"><feGaussianBlur stdDeviation="6"/></filter>
	<filter id="grain"><feTurbulence type="fractalNoise" baseFrequency=".85" numOctaves="2" stitchTiles="stitch"/><feColorMatrix values="0 0 0 0 .5  0 0 0 0 .45  0 0 0 0 .4  0 0 0 .07 0"/></filter>
</defs>`;
}

function stone( cx, cy, r, fill = 'url(#dia)', shape = 'round' ) {
	if ( shape === 'oval' ) {
		return `<ellipse cx="${ f( cx ) }" cy="${ f( cy ) }" rx="${ f( r * 0.78 ) }" ry="${ f( r ) }" fill="${ fill }" stroke="#ffffff" stroke-opacity=".6" stroke-width="1.5"/>
		<path d="M${ f( cx - r * 0.78 ) } ${ f( cy ) }L${ f( cx ) } ${ f( cy - r * 0.45 ) }L${ f( cx + r * 0.78 ) } ${ f( cy ) }L${ f( cx ) } ${ f( cy + r * 0.45 ) }Z M${ f( cx ) } ${ f( cy - r ) }V${ f( cy + r ) }" fill="none" stroke="#fff" stroke-opacity=".55" stroke-width="1.2"/>`;
	}
	if ( shape === 'pear' ) {
		return `<path d="M${ f( cx ) } ${ f( cy - r * 1.5 ) }C${ f( cx + r * 0.5 ) } ${ f( cy - r * 0.6 ) } ${ f( cx + r ) } ${ f( cy - r * 0.1 ) } ${ f( cx + r ) } ${ f( cy + r * 0.35 ) }A${ f( r ) } ${ f( r ) } 0 0 1 ${ f( cx - r ) } ${ f( cy + r * 0.35 ) }C${ f( cx - r ) } ${ f( cy - r * 0.1 ) } ${ f( cx - r * 0.5 ) } ${ f( cy - r * 0.6 ) } ${ f( cx ) } ${ f( cy - r * 1.5 ) }Z" fill="${ fill }" stroke="#fff" stroke-opacity=".6" stroke-width="1.5"/>
		<path d="M${ f( cx ) } ${ f( cy - r * 1.5 ) }L${ f( cx ) } ${ f( cy + r * 1.35 ) }M${ f( cx - r ) } ${ f( cy + r * 0.35 ) }L${ f( cx ) } ${ f( cy - r * 0.2 ) }L${ f( cx + r ) } ${ f( cy + r * 0.35 ) }" fill="none" stroke="#fff" stroke-opacity=".5" stroke-width="1.2"/>`;
	}
	if ( shape === 'baguette' ) {
		return `<rect x="${ f( cx - r * 0.45 ) }" y="${ f( cy - r ) }" width="${ f( r * 0.9 ) }" height="${ f( r * 2 ) }" fill="${ fill }" stroke="#fff" stroke-opacity=".6" stroke-width="1.2"/>`;
	}
	const facets = r > 18
		? `<path d="M${ f( cx - r * 0.55 ) } ${ f( cy ) }L${ f( cx ) } ${ f( cy - r * 0.55 ) }L${ f( cx + r * 0.55 ) } ${ f( cy ) }L${ f( cx ) } ${ f( cy + r * 0.55 ) }Z" fill="none" stroke="#fff" stroke-opacity=".55" stroke-width="${ f( Math.max( 0.8, r / 40 ) ) }"/><circle cx="${ f( cx - r * 0.3 ) }" cy="${ f( cy - r * 0.32 ) }" r="${ f( r * 0.14 ) }" fill="#fff" opacity=".85"/>`
		: '';
	return `<circle cx="${ f( cx ) }" cy="${ f( cy ) }" r="${ f( r ) }" fill="${ fill }" stroke="#ffffff" stroke-opacity=".5" stroke-width="${ f( Math.max( 0.8, r / 30 ) ) }"/>${ facets }`;
}

function claws( cx, cy, r, n = 6 ) {
	let out = '';
	for ( let i = 0; i < n; i++ ) {
		const a = ( Math.PI * 2 * i ) / n + Math.PI / n;
		out += `<path d="M${ f( cx + Math.cos( a ) * r * 0.82 ) } ${ f( cy + Math.sin( a ) * r * 0.95 ) }L${ f( cx + Math.cos( a ) * r * 1.12 ) } ${ f( cy + Math.sin( a ) * r * 1.2 ) }" stroke="url(#mv)" stroke-width="${ f( r * 0.12 ) }" stroke-linecap="round"/>`;
	}
	return out;
}

function ellipsePoints( cx, cy, rx, ry, n, from = 0, to = Math.PI * 2 ) {
	const pts = [];
	for ( let i = 0; i < n; i++ ) {
		const t = from + ( ( to - from ) * i ) / ( to - from >= Math.PI * 2 ? n : n - 1 );
		pts.push( { x: cx + rx * Math.cos( t ), y: cy + ry * Math.sin( t ), depth: ( 1 + Math.sin( t ) ) / 2 } );
	}
	return pts;
}

/* Jewels (drawn around 600,760 in a 1200x1500 frame) ------------------- */
function ring( spec ) {
	const cx = 600;
	const cy = 860;
	const rx = 250;
	const ry = 92;
	const band = spec.band || ( spec.stone === 'dome' ? 58 : spec.stone === 'signet' ? 34 : 24 );
	let back = `<path d="M${ cx - rx } ${ cy }A${ rx } ${ ry } 0 0 1 ${ cx + rx } ${ cy }" fill="none" stroke="url(#mv)" stroke-width="${ band * 0.9 }" opacity=".75"/>`;
	let front = `<path d="M${ cx - rx } ${ cy }A${ rx } ${ ry } 0 0 0 ${ cx + rx } ${ cy }" fill="none" stroke="url(#m)" stroke-width="${ band }"/>
	<path d="M${ cx - rx + 8 } ${ cy - band * 0.2 }A${ rx - 8 } ${ ry - 6 } 0 0 0 ${ cx + rx - 8 } ${ cy - band * 0.2 }" fill="none" stroke="#fff" stroke-opacity=".55" stroke-width="2"/>`;
	let top = '';
	const sy = cy - ry - 10;

	switch ( spec.stone ) {
		case 'oval':
			top = `${ claws( cx, sy - 60, 72 ) }${ stone( cx, sy - 60, 82, 'url(#dia)', 'oval' ) }<path d="M${ cx - 40 } ${ sy + 8 }Q${ cx } ${ sy + 40 } ${ cx + 40 } ${ sy + 8 }" stroke="url(#m)" stroke-width="10" fill="none"/>`;
			break;
		case 'round':
			top = `${ claws( cx, sy - 50, 62, 4 ) }${ stone( cx, sy - 50, 64 ) }<path d="M${ cx - 34 } ${ sy + 4 }Q${ cx } ${ sy + 34 } ${ cx + 34 } ${ sy + 4 }" stroke="url(#m)" stroke-width="10" fill="none"/>`;
			break;
		case 'halo':
			top = ellipsePoints( cx, sy - 50, 86, 86, 18 ).map( ( p ) => stone( p.x, p.y, 11 ) ).join( '' ) + stone( cx, sy - 50, 60 ) + `<path d="M${ cx - 44 } ${ sy + 30 }Q${ cx } ${ sy + 56 } ${ cx + 44 } ${ sy + 30 }" stroke="url(#m)" stroke-width="10" fill="none"/>`;
			break;
		case 'eternity':
			front += ellipsePoints( cx, cy, rx, ry, 17, 0.1, Math.PI - 0.1 ).map( ( p ) => stone( p.x, p.y, 9 + 9 * p.depth ) ).join( '' );
			back = back.replace( 'opacity=".75"', 'opacity=".6"' ) + ellipsePoints( cx, cy, rx, ry, 13, Math.PI + 0.2, Math.PI * 2 - 0.2 ).map( ( p ) => stone( p.x, p.y, 7 ) ).join( '' );
			break;
		case 'dome':
			front += ellipsePoints( cx, cy + 4, rx * 0.4, ry * 0.25, 9, 0.2, Math.PI - 0.2 ).map( ( p ) => stone( p.x, p.y + 30, 6 ) ).join( '' );
			break;
		case 'signet':
			top = `<ellipse cx="${ cx }" cy="${ cy + ry - 8 }" rx="92" ry="70" fill="url(#m)" stroke="#fff" stroke-opacity=".4" stroke-width="2"/>
			<ellipse cx="${ cx }" cy="${ cy + ry - 8 }" rx="66" ry="48" fill="none" stroke="#000" stroke-opacity=".16" stroke-width="3"/>
			<path d="M${ cx - 22 } ${ cy + ry + 14 }L${ cx } ${ cy + ry - 30 }L${ cx + 22 } ${ cy + ry + 14 }M${ cx - 12 } ${ cy + ry - 2 }H${ cx + 12 }" fill="none" stroke="#000" stroke-opacity=".2" stroke-width="3"/>`;
			break;
	}
	return back + front + top;
}

function necklace( spec ) {
	const thin = spec.pendant === 'links' ? 9 : spec.pendant === 'none' ? 3 : 4;
	const dash = spec.pendant === 'links' ? 'stroke-dasharray="30 9" stroke-linecap="round"' : 'stroke-dasharray="7 4"';
	const chain = `M120 -20 C 180 600, 420 980, 600 1000 C 780 980, 1020 600, 1080 -20`;
	let out = `<path d="${ chain }" fill="none" stroke="url(#mv)" stroke-width="${ thin }" ${ dash }/>`;
	if ( spec.pendant === 'links' ) {
		out = `<path d="${ chain }" fill="none" stroke="url(#mv)" stroke-width="22" stroke-dasharray="40 10" stroke-linecap="round" opacity=".9"/><path d="${ chain }" fill="none" stroke="#fff" stroke-opacity=".35" stroke-width="3" stroke-dasharray="40 10"/>`;
	}
	switch ( spec.pendant ) {
		case 'pear':
			out += `<circle cx="600" cy="1014" r="9" fill="none" stroke="url(#m)" stroke-width="5"/>${ stone( 600, 1110, 52, 'url(#dia)', 'pear' ) }`;
			break;
		case 'pearl':
			out += `<path d="M600 1004 V1040" stroke="url(#m)" stroke-width="5"/>${ stone( 600, 1038, 9 ) }${ stone( 600, 1110, 60, 'url(#pearl)' ).replace( /<path[^>]*\/>/, '' ) }`;
			break;
		case 'riviere': {
			const bez = ( t, a0, a1, a2, a3 ) => Math.pow( 1 - t, 3 ) * a0 + 3 * Math.pow( 1 - t, 2 ) * t * a1 + 3 * ( 1 - t ) * t * t * a2 + t * t * t * a3;
			for ( let k = 11; k >= 0; k-- ) {
				const t = 1 - k * 0.045;
				const x = bez( t, 120, 180, 420, 600 );
				const y = bez( t, -20, 600, 980, 1000 );
				out += stone( x, y, 24 - k * 1.2 );
				if ( k > 0 ) {
					out += stone( 1200 - x, y, 24 - k * 1.2 );
				}
			}
			break;
		}
	}
	return out;
}

function earrings( spec ) {
	let out = '';
	[ 380, 820 ].forEach( ( x, n ) => {
		const y = n ? 700 : 660;
		switch ( spec.style ) {
			case 'studs':
				out += claws( x, y, spec.size, 4 ) + stone( x, y, spec.size );
				break;
			case 'drops':
				out += stone( x, y - 120, 22 ) + `<path d="M${ x } ${ y - 98 } V${ y - 40 }" stroke="url(#mv)" stroke-width="6"/>` + stone( x, y + 40, 52, 'url(#cha)', 'pear' );
				break;
			case 'hoops':
				out += `<circle cx="${ x }" cy="${ y }" r="160" fill="none" stroke="url(#m)" stroke-width="20"/><circle cx="${ x }" cy="${ y }" r="160" fill="none" stroke="#000" stroke-opacity=".14" stroke-width="20" stroke-dasharray="6 18"/>`;
				break;
			case 'huggies':
				out += `<circle cx="${ x }" cy="${ y }" r="88" fill="none" stroke="url(#m)" stroke-width="28"/>` + ellipsePoints( x, y, 88, 88, 9, Math.PI * 0.15, Math.PI * 0.85 ).map( ( p ) => stone( p.x, p.y, 8 ) ).join( '' );
				break;
		}
	} );
	return out;
}

function bracelet( spec ) {
	const cx = 600;
	const cy = 780;
	const rx = 330;
	const ry = 150;
	const w = spec.style === 'bangle' ? 46 : spec.style === 'baguette' ? 34 : 18;
	let out = `<ellipse cx="${ cx }" cy="${ cy }" rx="${ rx }" ry="${ ry }" fill="none" stroke="url(#mv)" stroke-width="${ w }" ${ spec.style === 'chain' ? 'stroke-dasharray="34 10" stroke-linecap="round"' : '' }/>`;
	if ( spec.style === 'bangle' || spec.style === 'baguette' ) {
		out += `<path d="M${ cx - rx + 10 } ${ cy + 10 }A${ rx - 10 } ${ ry - 10 } 0 0 0 ${ cx + rx - 10 } ${ cy + 10 }" fill="none" stroke="#fff" stroke-opacity=".5" stroke-width="3"/>`;
	}
	if ( spec.style === 'tennis' ) {
		out += ellipsePoints( cx, cy, rx, ry, 40 ).sort( ( a, b ) => a.depth - b.depth ).map( ( p ) => stone( p.x, p.y, 8 + 10 * p.depth ) ).join( '' );
	}
	if ( spec.style === 'baguette' ) {
		out += ellipsePoints( cx, cy, rx, ry, 9, Math.PI * 0.3, Math.PI * 0.7 ).map( ( p ) => stone( p.x, p.y, 15, 'url(#dia)', 'baguette' ) ).join( '' );
	}
	return out;
}

function jewel( spec ) {
	return { ring, necklace, earrings, bracelet }[ spec.type ]( spec );
}

/* Scenes --------------------------------------------------------------- */
function productSvg( spec, sceneIndex ) {
	const s = SCENES[ sceneIndex ];
	const W = 1200;
	const H = 1500;
	const transform = `translate(${ 600 + s.dx } ${ 760 + s.dy }) rotate(${ s.rotate }) scale(${ s.scale }) translate(-600 -760)`;
	const silk = s.silk
		? `<path d="M-100 1150 C 300 980, 700 1300, 1300 1060 L1300 1600 L-100 1600Z" fill="#fff" opacity=".22"/><path d="M-100 1260 C 360 1120, 760 1420, 1300 1220" fill="none" stroke="#fff" stroke-opacity=".35" stroke-width="3"/>`
		: '';
	return `<svg xmlns="http://www.w3.org/2000/svg" width="${ W }" height="${ H }" viewBox="0 0 ${ W } ${ H }">${ defs( spec.metal, s.dark ) }
	<radialGradient id="bg" cx=".5" cy=".42" r=".8"><stop offset="0" stop-color="${ s.bg[ 0 ] }"/><stop offset="1" stop-color="${ s.bg[ 1 ] }"/></radialGradient>
	<rect width="${ W }" height="${ H }" fill="url(#bg)"/>
	<ellipse cx="600" cy="640" rx="520" ry="420" fill="url(#glow)"/>
	${ silk }
	<ellipse cx="${ 600 + s.dx }" cy="${ 1120 + s.dy * 0.2 }" rx="${ 380 * s.scale }" ry="${ 46 * s.scale }" fill="#2b241c" opacity="${ s.shadow }" filter="url(#soft)"/>
	<g transform="${ transform }">${ jewel( spec ) }</g>
	<rect width="${ W }" height="${ H }" filter="url(#grain)" opacity=".9"/>
</svg>`;
}

/* Editorial compositions ----------------------------------------------- */
const EDITORIAL = [
	[ 'hero.webp', 2400, 1350, { tone: 'dark', jewel: 'lumiere-oval-solitaire', x: 0.66, y: 0.55, s: 1.25 } ],
	[ 'hero-mobile.webp', 900, 1400, { tone: 'dark', jewel: 'lumiere-oval-solitaire', x: 0.5, y: 0.2, s: 0.62 } ],
	[ 'collection-1.webp', 1200, 1500, { tone: 'ivory', jewel: 'lumiere-riviere', x: 0.5, y: 0.45, s: 1 } ],
	[ 'collection-2.webp', 1200, 1500, { tone: 'sand', jewel: 'sillage-twist-hoops', x: 0.5, y: 0.5, s: 0.95 } ],
	[ 'collection-3.webp', 1200, 1500, { tone: 'blush', jewel: 'aube-pearl-pendant', x: 0.5, y: 0.42, s: 1 } ],
	[ 'new-arrivals.webp', 1200, 1500, { tone: 'parchment', jewel: 'aube-champagne-drops', x: 0.5, y: 0.5, s: 1 } ],
	[ 'editorial-1.webp', 1200, 1500, { tone: 'sand', jewel: 'sillage-oval-chain', x: 0.5, y: 0.42, s: 1 } ],
	[ 'editorial-2.webp', 900, 1125, { tone: 'ivory', jewel: 'heritage-signet', x: 0.5, y: 0.45, s: 0.75 } ],
	[ 'craftsmanship.webp', 1200, 1500, { tone: 'dark', jewel: 'aube-band-5mm', x: 0.5, y: 0.5, s: 1.1, arcs: true } ],
	[ 'signature.webp', 2400, 1350, { tone: 'dark', jewel: 'lumiere-tennis', x: 0.68, y: 0.5, s: 1.3 } ],
	[ 'gifting.webp', 1600, 1067, { tone: 'blush', jewel: 'lumiere-studs-050', x: 0.5, y: 0.52, s: 0.8, box: true } ],
	[ 'mega-feature.webp', 600, 750, { tone: 'parchment', jewel: 'lumiere-pear-pendant', x: 0.5, y: 0.4, s: 0.5 } ],
	[ 'about-hero.webp', 1200, 1500, { tone: 'sand', jewel: 'aube-pave-halo', x: 0.5, y: 0.5, s: 1, arcs: true } ],
	[ 'about-1.webp', 1600, 1067, { tone: 'ivory', jewel: 'sillage-bangle', x: 0.5, y: 0.5, s: 0.75 } ],
	[ 'about-2.webp', 1600, 1067, { tone: 'dark', jewel: 'lumiere-eternity', x: 0.5, y: 0.52, s: 0.8 } ],
	[ 'craft-hero.webp', 2400, 1350, { tone: 'dark', jewel: 'sillage-dome', x: 0.62, y: 0.55, s: 1.1, arcs: true } ],
	[ 'craft-1.webp', 1600, 1067, { tone: 'parchment', jewel: 'aube-band-2mm', x: 0.5, y: 0.5, s: 0.8, arcs: true } ],
	[ 'craft-2.webp', 1600, 1067, { tone: 'sand', jewel: 'lumiere-round-solitaire', x: 0.5, y: 0.55, s: 0.8 } ],
	[ 'craft-3.webp', 1600, 1067, { tone: 'dark', jewel: 'heritage-huggies', x: 0.5, y: 0.5, s: 0.75 } ],
	[ 'craft-4.webp', 1600, 1067, { tone: 'ivory', jewel: 'aube-baguette-bangle', x: 0.5, y: 0.5, s: 0.75 } ],
	[ 'craft-5.webp', 1600, 1067, { tone: 'blush', jewel: 'sillage-chain-bracelet', x: 0.5, y: 0.5, s: 0.75 } ],
	[ 'contact.webp', 1200, 1500, { tone: 'parchment', jewel: 'lumiere-studs-100', x: 0.5, y: 0.45, s: 0.95, box: true } ],
	[ 'journal-1.webp', 1600, 1067, { tone: 'sand', jewel: 'lumiere-oval-solitaire', x: 0.5, y: 0.55, s: 0.75 } ],
	[ 'journal-2.webp', 1600, 1067, { tone: 'ivory', jewel: 'sillage-fine-chain', x: 0.5, y: 0.45, s: 0.75 } ],
	[ 'journal-3.webp', 1600, 1067, { tone: 'dark', jewel: 'aube-band-5mm', x: 0.5, y: 0.55, s: 0.75, arcs: true } ],
	[ 'journal-4.webp', 1600, 1067, { tone: 'blush', jewel: 'aube-champagne-drops', x: 0.5, y: 0.5, s: 0.75 } ],
	[ 'journal-5.webp', 1600, 1067, { tone: 'parchment', jewel: 'lumiere-tennis', x: 0.5, y: 0.5, s: 0.7 } ],
	[ 'collection-new.webp', 2400, 1350, { tone: 'parchment', jewel: 'aube-pearl-pendant', x: 0.7, y: 0.4, s: 1 } ],
	[ 'collection-bestsellers.webp', 2400, 1350, { tone: 'dark', jewel: 'lumiere-studs-100', x: 0.68, y: 0.55, s: 0.9 } ],
];
for ( let i = 1; i <= 6; i++ ) {
	const keys = [ 'lumiere-pear-pendant', 'sillage-twist-hoops', 'aube-pave-halo', 'lumiere-tennis', 'heritage-signet', 'aube-pearl-pendant' ];
	const tones = [ 'ivory', 'dark', 'sand', 'blush', 'parchment', 'dark' ];
	EDITORIAL.push( [ `gallery-${ i }.webp`, 800, 800, { tone: tones[ i - 1 ], jewel: keys[ i - 1 ], x: 0.5, y: 0.52, s: 0.6 } ] );
}

const TONES = {
	ivory: [ '#fbf8f2', '#e9dfcf' ],
	parchment: [ '#f2eadc', '#d9c9ae' ],
	sand: [ '#e7dac5', '#bfa984' ],
	blush: [ '#f3e3da', '#d3b3a3' ],
	dark: [ '#3a342e', '#121110' ],
};

function editorialSvg( W, H, o ) {
	const spec = PRODUCTS[ o.jewel ];
	const t = TONES[ o.tone ];
	const dark = o.tone === 'dark';
	const scale = o.s * ( Math.min( W, H * 0.8 ) / 1200 );
	const arcs = o.arcs
		? [ 0.9, 1.25, 1.6 ].map( ( r ) => `<circle cx="${ W * o.x }" cy="${ H * o.y }" r="${ f( Math.min( W, H ) * 0.32 * r ) }" fill="none" stroke="${ dark ? '#c9b48a' : '#a8895a' }" stroke-opacity=".28" stroke-width="1.5"/>` ).join( '' )
		: '';
	const box = o.box
		? `<g transform="translate(${ W * 0.16 } ${ H * 0.58 })"><rect width="${ W * 0.22 }" height="${ W * 0.16 }" fill="${ dark ? '#2a2622' : '#f7f3ec' }" stroke="#a8895a" stroke-opacity=".4"/><rect y="${ W * 0.045 }" width="${ W * 0.22 }" height="${ W * 0.018 }" fill="#a8895a" opacity=".55"/></g>`
		: '';
	return `<svg xmlns="http://www.w3.org/2000/svg" width="${ W }" height="${ H }" viewBox="0 0 ${ W } ${ H }">${ defs( spec.metal, dark ) }
	<radialGradient id="bg" cx="${ o.x }" cy="${ o.y }" r="1"><stop offset="0" stop-color="${ t[ 0 ] }"/><stop offset="1" stop-color="${ t[ 1 ] }"/></radialGradient>
	<rect width="${ W }" height="${ H }" fill="url(#bg)"/>
	<ellipse cx="${ W * o.x }" cy="${ H * o.y }" rx="${ W * 0.38 }" ry="${ H * 0.42 }" fill="url(#glow)"/>
	<path d="M0 ${ H * 0.78 } C ${ W * 0.3 } ${ H * 0.66 }, ${ W * 0.65 } ${ H * 0.95 }, ${ W } ${ H * 0.72 } L${ W } ${ H } L0 ${ H }Z" fill="#fff" opacity="${ dark ? 0.04 : 0.18 }"/>
	${ arcs }${ box }
	<ellipse cx="${ W * o.x }" cy="${ H * o.y + 360 * scale }" rx="${ 380 * scale }" ry="${ 46 * scale }" fill="#1c1712" opacity="${ dark ? 0.6 : 0.25 }" filter="url(#soft)"/>
	<g transform="translate(${ W * o.x } ${ H * o.y }) scale(${ f( scale * 100 ) / 100 }) translate(-600 -760)">${ jewel( spec ) }</g>
	<rect width="${ W }" height="${ H }" filter="url(#grain)" opacity=".9"/>
</svg>`;
}

/* Render --------------------------------------------------------------- */
async function main() {
	const only = process.argv[ 2 ] || 'all';
	fs.mkdirSync( PRODUCT_DIR, { recursive: true } );
	fs.mkdirSync( EDITORIAL_DIR, { recursive: true } );
	fs.mkdirSync( BRAND_DIR, { recursive: true } );

	const jobs = [];
	if ( only === 'all' || only === 'products' ) {
		Object.entries( PRODUCTS ).forEach( ( [ name, spec ] ) => {
			for ( let i = 0; i < 4; i++ ) {
				jobs.push( { file: path.join( PRODUCT_DIR, `${ name }-${ i + 1 }.webp` ), w: 1200, h: 1500, svg: productSvg( spec, i ) } );
			}
		} );
	}
	if ( only === 'all' || only === 'editorial' ) {
		EDITORIAL.forEach( ( [ file, w, h, o ] ) => jobs.push( { file: path.join( EDITORIAL_DIR, file ), w, h, svg: editorialSvg( w, h, o ) } ) );
		// WooCommerce placeholder: an empty studio backdrop with the monogram.
		const mark = fs.readFileSync( path.join( BRAND_DIR, 'logo-mark.svg' ), 'utf8' ).replace( /<svg[^>]*>|<\/svg>/g, '' );
		jobs.push( {
			file: path.join( BRAND_DIR, 'placeholder.webp' ),
			w: 1200,
			h: 1500,
			svg: `<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="1500" viewBox="0 0 1200 1500"><radialGradient id="bg" cx=".5" cy=".45" r=".8"><stop offset="0" stop-color="#f7f3ec"/><stop offset="1" stop-color="#e6dccb"/></radialGradient><rect width="1200" height="1500" fill="url(#bg)"/><g transform="translate(450 600) scale(3)" fill="#a8895a" color="#a8895a" opacity=".4">${ mark }</g></svg>`,
		} );
	}

	const browser = await chromium.launch();
	const page = await browser.newPage();
	for ( const job of jobs ) {
		const data = await page.evaluate(
			async ( { svg, w, h } ) => {
				const img = new Image();
				img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent( svg );
				await img.decode();
				const canvas = document.createElement( 'canvas' );
				canvas.width = w;
				canvas.height = h;
				canvas.getContext( '2d' ).drawImage( img, 0, 0, w, h );
				return canvas.toDataURL( 'image/webp', 0.8 );
			},
			job
		);
		fs.writeFileSync( job.file, Buffer.from( data.split( ',' )[ 1 ], 'base64' ) );
		process.stdout.write( '.' );
	}
	await browser.close();
	process.stdout.write( `\n${ jobs.length } images written.\n` );
}

main().catch( ( error ) => {
	console.error( error );
	process.exit( 1 );
} );
