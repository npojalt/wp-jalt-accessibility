/**
 * The browser colour engine (assets/js/colour.js) gives the same results as the PHP engine: both are checked
 * against tests/fixtures/colour.json (tests/php/test-colour.php checks the PHP side).
 *
 * @package
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */
const { test } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const path = require( 'node:path' );
const fixtures = require( '../fixtures/colour.json' );
const engine = require( path.join( __dirname, '../../assets/js/colour.js' ) );

test( 'WCAG ratios match the fixtures both ways round', () => {
	for ( const [ fg, bg, expected ] of fixtures.ratios ) {
		assert.ok(
			Math.abs( engine.ratio( fg, bg ) - expected ) < 0.01,
			`${ fg } on ${ bg }`
		);
		assert.ok(
			Math.abs( engine.ratio( bg, fg ) - expected ) < 0.01,
			`${ bg } on ${ fg }`
		);
	}
} );

test( 'expanded schemes match the PHP engine exactly', () => {
	for ( const c of fixtures.schemes ) {
		assert.deepEqual(
			engine.vars( engine.custom( c.bg, c.text, c.link, c.exact ) ),
			c.vars,
			JSON.stringify( c )
		);
	}
} );

test( 'normalise refuses anything but #rgb and #rrggbb', () => {
	assert.equal( engine.normalise( '#ABC' ), '#aabbcc' );
	for ( const bad of [
		'red',
		'#12345',
		'#12345g',
		'#123456;color:red',
		'#123456\n',
		'',
		null,
		5,
	] ) {
		assert.equal( engine.normalise( bad ), null, String( bad ) );
	}
} );

test( 'auto-adjusted schemes reach 7:1 on every shade; exact ones under 1.5:1 are refused', () => {
	const samples = [
		'#3a6ea5',
		'#ffffff',
		'#000000',
		'#808080',
		'#ff00ff',
		'#123456',
		'#fedcba',
		'#00ff00',
	];
	for ( const bg of samples ) {
		for ( const fg of samples ) {
			const s = engine.custom( bg, fg, fg, false );
			assert.ok(
				engine.worst( s.text, s.ramp ) >= 7,
				`${ fg } on ${ bg }`
			);
			assert.ok(
				engine.worst( s.link, s.ramp ) >= 7,
				`${ fg } link on ${ bg }`
			);
		}
	}
	assert.throws(
		() => engine.custom( '#ffffff', '#fafafa', '#0000c0', true ),
		/floor/
	);
	assert.throws(
		() => engine.custom( '#fff;}', '#000', '#00f', false ),
		/hex/
	);
} );
