/**
 * The head script (assets/js/head.js) validates the client-controlled cookie exactly as the server does and only
 * ever writes numbers, allowlisted words, constant font stacks and #rrggbb colours onto <html>. It runs here
 * against a minimal stand-in for the document.
 *
 * @package
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */
const { test } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );

const SOURCE = fs.readFileSync(
	path.join( __dirname, '../../assets/js/head.js' ),
	'utf8'
);

const CONFIG = {
	c: 'jalt_a11y',
	m: 2000,
	f: {
		size: {
			d: '100',
			s: '100',
			k: 0,
			r: [ 1, 1000 ],
			p: [ '--a11y-size', 1, '' ],
		},
		font: {
			d: 'default',
			s: 'default',
			k: 0,
			v: [ 'default', 'sans', 'dyslexic', 'up_andika' ],
		},
		lineheight: {
			d: 'default',
			s: 'default',
			k: 0,
			r: [ 0, 1000 ],
			p: [ '--a11y-lh', 100, '' ],
		},
		letterspacing: {
			d: 'default',
			s: 'default',
			k: 0,
			r: [ -500, 500 ],
			p: [ '--a11y-ls', 100, 'em' ],
		},
		narrow: {
			d: 'off',
			s: 'off',
			k: 0,
			r: [ 1, 300 ],
			p: [ '--a11y-measure', 1, 'ch' ],
		},
		colour: {
			d: 'default',
			s: 'default',
			k: 0,
			v: [ 'default', 'highcontrast', 'custom' ],
		},
		align: {
			d: 'default',
			s: 'center',
			k: 0,
			v: [ 'default', 'left', 'center' ],
		},
		links: { d: 'off', s: 'off', k: 1, v: [ 'off', 'underline' ] },
	},
	fs: {
		sans: 'system-ui, sans-serif',
		dyslexic: 'jalt_a11y_dyslexic, system-ui, sans-serif',
		up_andika: '"jalt_a11y_up_andika", system-ui, sans-serif',
	},
	ff: {
		up_andika:
			'@font-face{font-family:"jalt_a11y_up_andika";src:url("x.woff2")}',
	},
	sc: {
		highcontrast: [
			'#000000',
			'#161616',
			'#292929',
			'#1f1f1f',
			'#383838',
			'#ffffff',
			'#ffff00',
			'dark',
			0,
		],
	},
};

/**
 * Run the head script with a cookie and return what it put on <html>.
 *
 * @param {Object|string|null} cookie data, a raw cookie value, or null for none
 * @return {Object} {attrs, style, faces, api}
 */
const run = ( cookie ) => {
	const attrs = new Map();
	const style = new Map();
	let faces = null;
	const html = {
		get attributes() {
			return [ ...attrs.keys() ].map( ( name ) => ( { name } ) );
		},
		setAttribute: ( n, v ) => attrs.set( n, String( v ) ),
		removeAttribute: ( n ) => attrs.delete( n ),
		hasAttribute: ( n ) => attrs.has( n ),
		style: {
			setProperty: ( p, v ) => style.set( p, v ),
			removeProperty: ( p ) => style.delete( p ),
		},
		appendChild: () => null,
	};
	let raw = '';
	if ( cookie !== null ) {
		raw =
			'other=1; jalt_a11y=' +
			( typeof cookie === 'string'
				? cookie
				: encodeURIComponent( JSON.stringify( cookie ) ) );
	}
	const document = {
		documentElement: html,
		cookie: raw,
		head: { appendChild: ( el ) => ( faces = el ) },
		getElementById: () => faces,
		createElement: () => ( { id: '', textContent: '' } ),
	};
	const window = { jaltA11yHead: CONFIG };
	vm.runInNewContext( SOURCE, {
		window,
		document,
		JSON,
		Object,
		Array,
		Number,
		String,
		decodeURIComponent,
	} );
	return {
		attrs: Object.fromEntries( attrs ),
		style: Object.fromEntries( style ),
		faces,
		api: window.jaltA11y,
		live: { attrs, style },
	};
};

test( 'no cookie: only site defaults that differ from the built-in default are applied', () => {
	const r = run( null );
	assert.deepEqual( r.attrs, { 'data-a11y-align': 'center' } );
	assert.deepEqual( r.style, {} );
	assert.equal( r.api.stored, null );
} );

test( 'valid values become attributes and custom properties', () => {
	const r = run( {
		size: '150',
		lineheight: '150',
		letterspacing: '-5',
		narrow: '70',
		font: 'dyslexic',
		colour: 'highcontrast',
		align: 'left',
	} );
	assert.equal( r.attrs[ 'data-a11y-size' ], '150' );
	assert.equal( r.attrs[ 'data-a11y-colour' ], 'highcontrast' );
	assert.equal( r.attrs[ 'data-a11y-mode' ], 'dark' );
	assert.equal( r.attrs[ 'data-a11y-align' ], 'left' );
	assert.equal( r.style[ '--a11y-size' ], '150' );
	assert.equal( r.style[ '--a11y-lh' ], '1.5' );
	assert.equal( r.style[ '--a11y-ls' ], '-0.05em' );
	assert.equal( r.style[ '--a11y-measure' ], '70ch' );
	assert.equal(
		r.style[ '--a11y-font' ],
		'jalt_a11y_dyslexic, system-ui, sans-serif'
	);
	assert.equal( r.style[ '--a11y-page' ], '#000000' );
	assert.equal( r.style[ '--a11y-link' ], '#ffff00' );
} );

test( 'invalid, out-of-range and locked values fall back to the site default', () => {
	const r = run( {
		size: '1001',
		lineheight: '-0',
		letterspacing: '007',
		narrow: '0',
		font: 'comic',
		colour: 'red',
		align: 'right',
		links: 'underline',
	} );
	assert.deepEqual( r.attrs, { 'data-a11y-align': 'center' } );
	assert.deepEqual( r.style, {} );
} );

test( 'nothing but numbers, allowlisted words, constant stacks and #rrggbb colours reach the style attribute', () => {
	const evil = '150;background:url(javascript:alert(1))';
	const r = run( {
		size: evil,
		font: '"evil"; color: red',
		colour: 'custom',
		cv: [
			'#000;}',
			'#161616',
			'#292929',
			'#1f1f1f',
			'#383838',
			'#ffffff',
			'#ffff00',
			'dark',
			0,
		],
		align: '<script>',
	} );
	assert.deepEqual( r.style, {} );
	assert.equal( r.attrs[ 'data-a11y-colour' ], undefined );
	for ( const value of Object.values(
		run( {
			colour: 'custom',
			cv: [
				'#101010',
				'#202020',
				'#303030',
				'#404040',
				'#505050',
				'#ffffff',
				'#ffff00',
				'dark',
				1,
			],
		} ).style
	) ) {
		assert.match( value, /^#[0-9a-f]{6}$/ );
	}
} );

test( 'a valid custom scheme is applied with its low-contrast flag', () => {
	const r = run( {
		colour: 'custom',
		cv: [
			'#101010',
			'#202020',
			'#303030',
			'#404040',
			'#505050',
			'#ffffff',
			'#ffff00',
			'dark',
			1,
		],
	} );
	assert.equal( r.attrs[ 'data-a11y-colour' ], 'custom' );
	assert.equal( r.attrs[ 'data-a11y-lowcontrast' ], '1' );
	assert.equal( r.style[ '--a11y-surface2' ], '#303030' );
} );

test( 'an uploaded font brings its @font-face only while chosen', () => {
	assert.match(
		run( { font: 'up_andika' } ).faces.textContent,
		/@font-face/
	);
	assert.equal( run( { font: 'sans' } ).faces, null );
} );

test( 'a cookie that is not JSON, not an object, or too long is ignored', () => {
	for ( const raw of [
		'not-json',
		encodeURIComponent( '[1,2]' ),
		encodeURIComponent( '"x"' ),
		'a'.repeat( 2001 ),
		'%E0%A4%A',
	] ) {
		const r = run( raw );
		assert.deepEqual(
			r.attrs,
			{ 'data-a11y-align': 'center' },
			raw.slice( 0, 20 )
		);
	}
} );

test( 'render() clears what it set before, so the panel can call it after every change', () => {
	const r = run( { size: '150', colour: 'highcontrast' } );
	assert.equal( r.live.attrs.get( 'data-a11y-mode' ), 'dark' );
	r.api.render( { size: '100', colour: 'default', align: 'center' }, null );
	assert.deepEqual( Object.fromEntries( r.live.attrs ), {
		'data-a11y-align': 'center',
	} );
	assert.deepEqual( Object.fromEntries( r.live.style ), {} );
	assert.equal( r.api.valid( 'size', '150' ), true );
	assert.equal( r.api.valid( 'size', '150.5' ), false );
	assert.equal( r.api.hundredths( 200 ), '2' );
	assert.equal( r.api.hundredths( -5 ), '-0.05' );
	assert.equal( r.api.hundredths( 1000 ), '10' );
} );
