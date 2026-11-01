/**
 * Head script: printed inline at the top of <head> (src/Front.php), it reads the visitor's settings from the
 * jalt_a11y cookie and puts them on <html> before the first paint, so pages served from a page cache show each
 * visitor their own settings with no flash.
 *
 * The cookie is client-controlled, so every value is validated exactly as the server validates it, against the
 * site-wide configuration in window.jaltA11yHead (allowlists, numeric ranges under the site's limits, locks and site
 * defaults). Only numbers, allowlisted words, constant font stacks and #rrggbb colours reach the style attribute.
 *
 * @package
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */
( function () {
	'use strict';

	const cfg = window.jaltA11yHead;
	if ( ! cfg || window.jaltA11y ) {
		return;
	}
	const html = document.documentElement;
	const HEX = /^#[0-9a-f]{6}$/;
	const SCHEME = [
		'--a11y-page',
		'--a11y-surface1',
		'--a11y-surface2',
		'--a11y-field',
		'--a11y-hover',
		'--a11y-text',
		'--a11y-link',
	];
	const OTHER = [
		'--a11y-size',
		'--a11y-lh',
		'--a11y-ls',
		'--a11y-ws',
		'--a11y-measure',
		'--a11y-font',
	];
	const FACE_ID = 'jalt-a11y-face';

	/**
	 * Hundredths as a short decimal with a point: 150 => "1.5", -5 => "-0.05".
	 *
	 * @param {number} n
	 * @return {string} The decimal.
	 */
	const hundredths = ( n ) =>
		( n / 100 ).toFixed( 2 ).replace( /\.?0+$/, '' );

	/**
	 * The cookie's data: an object, {} when it is unreadable, null when there is no cookie.
	 *
	 * @return {Object|null} Cookie data.
	 */
	const readCookie = () => {
		const prefix = cfg.c + '=';
		const part = (
			document.cookie ? document.cookie.split( '; ' ) : []
		).find( ( p ) => p.indexOf( prefix ) === 0 );
		if ( part === undefined ) {
			return null;
		}
		const raw = part.slice( prefix.length );
		if ( raw.length > cfg.m ) {
			return {};
		}
		try {
			const data = JSON.parse( decodeURIComponent( raw ) );
			return data && typeof data === 'object' && ! Array.isArray( data )
				? data
				: {};
		} catch {
			return {};
		}
	};

	/**
	 * Whether a value is allowed for a feature (src/Feature/*::validate()).
	 *
	 * @param {string}  id
	 * @param {unknown} v
	 * @return {boolean} Whether it is valid.
	 */
	const valid = ( id, v ) => {
		const f = cfg.f[ id ];
		if ( ! f || typeof v !== 'string' ) {
			return false;
		}
		if ( f.r ) {
			if ( v === f.d ) {
				return true;
			}
			if ( ! /^-?\d{1,4}$/.test( v ) || String( Number( v ) ) !== v ) {
				return false;
			}
			return Number( v ) >= f.r[ 0 ] && Number( v ) <= f.r[ 1 ];
		}
		return f.v.indexOf( v ) !== -1;
	};

	/**
	 * Whether a custom scheme's expanded form is well formed: seven #rrggbb colours, the mode, a 0/1 flag.
	 *
	 * @param {unknown} cv
	 * @return {boolean} Whether it is valid.
	 */
	const validScheme = ( cv ) =>
		Array.isArray( cv ) &&
		cv.length === 9 &&
		cv
			.slice( 0, 7 )
			.every( ( c ) => typeof c === 'string' && HEX.test( c ) ) &&
		( cv[ 7 ] === 'light' || cv[ 7 ] === 'dark' ) &&
		( cv[ 8 ] === 0 || cv[ 8 ] === 1 );

	/**
	 * Effective values of every enabled feature: the stored value when valid and not locked, else the site default.
	 *
	 * @param {Object|null} stored
	 * @return {Object} Feature id => value.
	 */
	const effective = ( stored ) => {
		const out = {};
		Object.keys( cfg.f ).forEach( ( id ) => {
			const f = cfg.f[ id ];
			const v = stored ? stored[ id ] : undefined;
			let value = ! f.k && valid( id, v ) ? v : f.s;
			if ( value === 'custom' && ! validScheme( stored && stored.cv ) ) {
				value = f.s === 'custom' ? f.d : f.s;
			}
			out[ id ] = value;
		} );
		return out;
	};

	/**
	 * The expanded colours of a scheme value: a preset or site scheme, or the custom one.
	 *
	 * @param {string}  value
	 * @param {unknown} cv    the custom scheme's expanded form
	 * @return {Array|null} Expanded scheme.
	 */
	const schemeOf = ( value, cv ) => {
		if ( value === 'custom' ) {
			return validScheme( cv ) ? cv : null;
		}
		return Object.prototype.hasOwnProperty.call( cfg.sc, value )
			? cfg.sc[ value ]
			: null;
	};

	/**
	 * Put values on <html>: a data-a11y-<id> attribute for each one that differs from the feature's built-in default,
	 * with its custom properties, and the uploaded font's faces while it is chosen. Everything the plugin set before
	 * is cleared first, so the panel can call this after every change.
	 *
	 * @param {Object}  values effective values
	 * @param {unknown} cv     the custom scheme's expanded form
	 */
	const render = ( values, cv ) => {
		Array.from( html.attributes ).forEach( ( a ) => {
			if ( a.name.indexOf( 'data-a11y-' ) === 0 ) {
				html.removeAttribute( a.name );
			}
		} );
		SCHEME.concat( OTHER ).forEach( ( p ) =>
			html.style.removeProperty( p )
		);
		let faces = '';
		Object.keys( cfg.f ).forEach( ( id ) => {
			const f = cfg.f[ id ];
			const v = values[ id ];
			if ( v === undefined || v === f.d || ! valid( id, v ) ) {
				return;
			}
			if ( id === 'colour' ) {
				const s = schemeOf( v, cv );
				if ( ! s ) {
					return;
				}
				SCHEME.forEach( ( p, i ) =>
					html.style.setProperty( p, s[ i ] )
				);
				html.setAttribute( 'data-a11y-mode', s[ 7 ] );
				if ( s[ 8 ] === 1 ) {
					html.setAttribute( 'data-a11y-lowcontrast', '1' );
				}
			} else if ( id === 'font' ) {
				if ( ! cfg.fs[ v ] ) {
					return;
				}
				html.style.setProperty( '--a11y-font', cfg.fs[ v ] );
				faces = cfg.ff[ v ] || '';
			} else if ( f.p ) {
				const n = Number( v );
				html.style.setProperty(
					f.p[ 0 ],
					( f.p[ 1 ] === 100 ? hundredths( n ) : String( n ) ) +
						f.p[ 2 ]
				);
			}
			html.setAttribute( 'data-a11y-' + id, v );
		} );
		let style = document.getElementById( FACE_ID );
		if ( faces && ! style ) {
			style = document.createElement( 'style' );
			style.id = FACE_ID;
			( document.head || html ).appendChild( style );
		}
		if ( style ) {
			style.textContent = faces;
		}
	};

	const stored = readCookie();
	const values = effective( stored );
	render( values, stored && stored.cv );

	window.jaltA11y = {
		cfg,
		stored,
		values,
		valid,
		validScheme,
		effective,
		render,
		readCookie,
		hundredths,
	};
} )();
