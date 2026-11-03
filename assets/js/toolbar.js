/**
 * The accessibility dialog: launcher, profiles, tiles that state their values, drawers and detail views, the −/+
 * steppers, the colour swatches and custom colour editor, saving (cookie for guests, REST for users), Alt+A and
 * the device preferences on a first visit.
 *
 * The page's values are applied by the head script's render() (assets/js/head.js), which validates every value
 * as the server does; this script keeps the panel's state and calls it after each change. Changes show at once
 * and are saved; the steppers save 500 ms after the last change. Locked features show their value but cannot be
 * changed, and the server refuses them as well.
 *
 * @param {Object} wp     The WordPress script globals (wp.i18n, wp.blocks...).
 * @param {Object} api    The head script's API (window.jaltA11y).
 * @param {Object} engine The colour engine (window.jaltA11yColour).
 * @param {Object} config The page configuration (window.jaltA11yConfig).
 * @package
 * @copyright 2023 Ponlawat Weerapanpisit <ponlawat_w@outlook.co.th>
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */
( function ( wp, api, engine, config ) {
	'use strict';

	if ( ! wp || ! api || ! engine || ! config || window !== window.top ) {
		return;
	}
	const { __, sprintf } = wp.i18n;
	const html = document.documentElement;
	const F = config.features;
	const PANEL_ID = 'jalt-accessibility-panel';
	// Everything natively tabbable (aria-disabled buttons stay tabbable, so the trap must include them).
	const FOCUSABLE =
		'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
	const EDITABLE =
		'input, textarea, select, [contenteditable]:not([contenteditable="false"])';
	const CONTROLS = '[aria-controls="' + PANEL_ID + '"]';
	const TRIGGERS =
		'.ja11y-launcher, .ja11y-trigger, a[href$="#jalt-accessibility"]';
	const OPTION = '[role="radio"]';
	const GROUP = '[role="radiogroup"]';
	const SPACING = {
		lineheight: 'line-height',
		letterspacing: 'letter-spacing',
		wordspacing: 'word-spacing',
	};
	// Steppers save this long after the last change, so holding a button does not send a request per step.
	const SAVE_DELAY = 500;
	// Holding a stepper button repeats after this long, then at the second interval.
	const REPEAT_DELAY = 400;
	const REPEAT_INTERVAL = 80;
	const ANNOUNCE_DELAY = 500;
	const SITE_SWATCH = [ '#ffffff', '#1e1e1e' ];

	/* Icons, drawn for this plugin on a 24px grid with round 2px strokes. */
	const ICONS = {
		size: 'M4 7V5h10v2 M9 5v14 M7 19h4 M18 9v10 M16 11l2-2l2 2 M16 17l2 2l2-2',
		font: 'M5 20L12 4l7 16 M8 14h8',
		spacing: 'M12 3v18 M8 7l4-4l4 4 M8 17l4 4l4-4',
		'text-width': 'M4 5h16 M12 5v9 M7 17l-3 2l3 2 M17 17l3 2l-3 2 M4 19h16',
		width: 'M3 12h18 M7 8l-4 4l4 4 M17 8l4 4l-4 4',
		'align-left': 'M4 6h16 M4 10h10 M4 14h16 M4 18h10',
		'align-center': 'M4 6h16 M7 10h10 M4 14h16 M7 18h10',
		'align-right': 'M4 6h16 M10 10h10 M4 14h16 M10 18h10',
		'align-justify': 'M4 6h16 M4 10h16 M4 14h16 M4 18h16',
		undo: 'M4 4v5h5 M4.5 9a8 8 0 1 1 1.8 7.5',
		palette:
			'M12 3a9 9 0 1 0 0 18c1.4 0 2-.8 2-1.8c0-1.4-1.2-1.6-1.2-2.7c0-.9.7-1.5 1.7-1.5H17a4 4 0 0 0 4-4c0-4.4-4-8-9-8z M7.5 11.5h.01 M10 7.5h.01 M15 7.5h.01',
		link: 'M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1 M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1',
		ban: 'M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18z M5.6 5.6l12.8 12.8',
		underline: 'M7 4v6a5 5 0 0 0 10 0V4 M5 20h14',
		outline: 'M3 4h18v16H3z M8 15l4-8l4 8 M9.5 12h5',
		highlighter:
			'M4 20h7 M9 15l-2.5 2.5h4L12 16 M9 15l7.5-10.5l3.5 3l-7.5 10.5z',
		image: 'M3 5h18v14H3z M3 16l5-5l4 4l3-3l6 6 M15.5 8.5h.01',
		'eye-off':
			'M3 3l18 18 M10.6 6.1A9.8 9.8 0 0 1 12 6c5 0 9 6 9 6a16.6 16.6 0 0 1-2.7 3.3 M6.6 6.6C4.3 8.2 3 12 3 12s4 6 9 6c1.6 0 3-.4 4.3-1.1 M9.9 9.9a3 3 0 0 0 4.2 4.2',
		half: 'M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18z M12 3v18 M12 8h4 M12 12h5 M12 16h4',
		ruler: 'M3 8h18v8H3z M7 8v3 M11 8v4 M15 8v3 M19 8v4',
		mask: 'M3 6h18 M3 18h18 M3 10h18v4H3z',
		play: 'M7 4l13 8l-13 8z',
		pause: 'M8 5v14 M16 5v14',
		mute: 'M4 9h4l5-4v14l-5-4H4z M17 9l4 6 M21 9l-4 6',
		volume: 'M4 9h4l5-4v14l-5-4H4z M16.5 8.5a5 5 0 0 1 0 7 M19 6a8.5 8.5 0 0 1 0 12',
		droplet: 'M12 3s6 7 6 11a6 6 0 0 1-12 0c0-4 6-11 6-11z',
		'droplet-off':
			'M12 3s6 7 6 11a6 6 0 0 1-12 0c0-4 6-11 6-11z M3 3l18 18',
		crosshairs:
			'M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18z M12 1v5 M12 18v5 M1 12h5 M18 12h5',
		ring: 'M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18z M12 9.5a2.5 2.5 0 1 0 0 5a2.5 2.5 0 1 0 0-5z',
		bullseye:
			'M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18z M12 7a5 5 0 1 0 0 10a5 5 0 1 0 0-10z M12 11a1 1 0 1 0 0 2a1 1 0 1 0 0-2z',
		pointer: 'M6 3l12 9l-5.5 1l3 6l-2.5 1.2l-3-6L6 18z',
		mouse: 'M12 3a6 6 0 0 0-6 6v6a6 6 0 0 0 12 0V9a6 6 0 0 0-6-6z M12 7v4',
		lock: 'M6 11h12v10H6z M8 11V7a4 4 0 0 1 8 0v4',
		warn: 'M12 3l10 18H2z M12 10v5 M12 18h.01',
		close: 'M6 6l12 12 M18 6L6 18',
		minus: 'M5 12h14',
		plus: 'M12 5v14 M5 12h14',
		back: 'M15 5l-7 7l7 7',
		pen: 'M4 20l1-5L16 4l4 4L9 19z M14 6l4 4',
	};

	let panel = null;
	let opener = null;
	let deviceNote = false;
	// The cookie's data (a guest's settings, or the mirror of a user's).
	let stored = api.stored ? Object.assign( {}, api.stored ) : null;
	// Feature id => the current value.
	const state = {};
	// Feature id => the value the server (or cookie) has, once the feature has been changed in this page.
	const saved = {};
	// Feature id => {id, resolve} of a save waiting for SAVE_DELAY.
	const timers = {};
	// Feature id => the chain of its saves, so they arrive in order.
	const chains = {};
	// The stepper button being held: {button, timer}.
	let held = null;
	// Every save, the custom scheme and Reset All go through one queue, so they reach the server in order: a change
	// made while Reset All is still being saved is not wiped by it.
	let queue = Promise.resolve();

	/**
	 * Run a save after the ones already queued.
	 *
	 * @param {() => Promise} task
	 * @return {Promise} The task's result.
	 */
	const enqueue = ( task ) => {
		const run = queue.then( task );
		queue = run.catch( () => null );
		return run;
	};

	/* ---------------------------------------------------------------- Storage */

	/**
	 * Write the cookie the head script reads.
	 *
	 * @param {Object} data
	 */
	const writeCookie = ( data ) => {
		const c = config.cookie;
		let cookie =
			c.name +
			'=' +
			encodeURIComponent( JSON.stringify( data ) ) +
			'; path=' +
			c.path +
			'; max-age=' +
			c.maxAge +
			'; SameSite=Lax';
		if ( c.domain ) {
			cookie += '; domain=' + c.domain;
		}
		if ( c.secure ) {
			cookie += '; Secure';
		}
		document.cookie = cookie;
		stored = data;
	};

	/**
	 * POST to one of the plugin's REST routes with the REST nonce.
	 *
	 * @param {string} path
	 * @param {Object} body
	 * @return {Promise<Object>} The response.
	 */
	const post = async ( path, body ) => {
		const response = await window.fetch( config.rest.root + path, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': config.rest.nonce,
			},
			body: JSON.stringify( body || {} ),
		} );
		const data = await response.json().catch( () => null );
		if ( ! response.ok || ! data ) {
			const error = new Error(
				( data && data.message ) || 'save failed'
			);
			error.code = data && data.code;
			throw error;
		}
		if ( data.mirror ) {
			writeCookie( data.mirror );
		}
		return data;
	};

	/**
	 * Save one value: in the cookie for guests (the site default by deleting it), through REST for users.
	 *
	 * @param {string} feature
	 * @param {string} value
	 * @return {Promise} Resolved once saved.
	 */
	const save = ( feature, value ) => {
		if ( config.rest ) {
			return post( '/preference', { feature, value } );
		}
		const data = Object.assign( {}, api.readCookie() || {} );
		if ( value === F[ feature ].site ) {
			delete data[ feature ];
		} else {
			data[ feature ] = value;
		}
		writeCookie( data );
		return Promise.resolve();
	};

	/**
	 * Save a custom scheme and select it. Guests store it expanded by the client engine; for users the server
	 * expands and returns it.
	 *
	 * @param {Object} inputs {bg, text, link, exact}
	 * @return {Promise<Object>} The scheme from engine.custom(), as stored.
	 */
	const saveCustom = async ( inputs ) => {
		if ( config.rest ) {
			// The server's colours are authoritative (already adjusted unless exact), so they are taken as they are.
			const r = await post( '/custom-scheme', inputs );
			const s = engine.custom( r.bg, r.text, r.link, true );
			s.exact = !! r.exact;
			return s;
		}
		const s = engine.custom(
			inputs.bg,
			inputs.text,
			inputs.link,
			inputs.exact
		);
		const data = Object.assign( {}, api.readCookie() || {} );
		data.cc = {
			bg: s.ramp.page,
			text: s.text,
			link: s.link,
			exact: s.exact,
		};
		data.cv = engine.vars( s );
		data.colour = 'custom';
		writeCookie( data );
		return s;
	};

	/**
	 * Clear every setting. Guests keep an empty cookie, so a first visit is not detected again.
	 *
	 * @return {Promise} Resolved once reset.
	 */
	const reset = () => {
		if ( config.rest ) {
			return post( '/reset', {} );
		}
		writeCookie( {} );
		return Promise.resolve();
	};

	/* ---------------------------------------------------------------- Values */

	const isNumber = ( value ) => /^-?\d+$/.test( value );

	/**
	 * A numeric value in the user's units, as typed in its field: "1.8", "0.12", "150", "60".
	 *
	 * @param {string}        feature
	 * @param {string|number} value   an integer in the feature's encoding
	 * @return {string} The number.
	 */
	const userNumber = ( feature, value ) => {
		const m = F[ feature ].stepper;
		return m.scale === 100
			? api.hundredths( Number( value ) ).replace( '.', config.decsep )
			: String( Number( value ) );
	};

	const optionOf = ( feature, value ) =>
		F[ feature ].options.find( ( o ) => o.value === value );

	/**
	 * The custom scheme's expanded form, when there is a valid one.
	 *
	 * @return {Array|null} Expanded scheme.
	 */
	const customVars = () =>
		stored && api.validScheme( stored.cv ) ? stored.cv : null;

	/**
	 * Whether a feature accepts a value now (as the server does; it checks again).
	 *
	 * @param {string} feature
	 * @param {string} value
	 * @return {boolean} Whether it is valid.
	 */
	const isValid = ( feature, value ) =>
		!! F[ feature ] &&
		api.valid( feature, value ) &&
		( value !== 'custom' || !! customVars() );

	/**
	 * The label of a value: its option's, or a number in the user's units ("1.8", "150%", "60 characters").
	 *
	 * @param {string} feature
	 * @param {string} value
	 * @return {string} The label.
	 */
	const labelOf = ( feature, value ) => {
		if ( F[ feature ].stepper && isNumber( value ) ) {
			const n = userNumber( feature, value );
			if ( feature === 'size' ) {
				/* translators: %s: a percentage of the normal text size, e.g. 150 */
				return sprintf( __( '%s%%', 'jalt-accessibility' ), n );
			}
			if ( feature === 'narrow' ) {
				return sprintf(
					/* translators: %s: a number of characters per line */
					__( '%s characters', 'jalt-accessibility' ),
					n
				);
			}
			return n;
		}
		const o = optionOf( feature, value );
		return o ? o.label : value;
	};

	/**
	 * Put the current values on the page and tell the effects.
	 *
	 * @param {string} feature the feature that changed
	 */
	const apply = ( feature ) => {
		api.render( Object.assign( {}, state ), customVars() );
		document.dispatchEvent(
			new window.CustomEvent( 'jalt-a11y:changed', {
				detail: { feature, value: state[ feature ] },
			} )
		);
		if ( panel ) {
			replaceDrawer();
		}
	};

	/* ---------------------------------------------------------------- DOM helpers */

	/**
	 * Create an element.
	 *
	 * @param {string}        tag
	 * @param {Object}        attrs    attributes; className, text and hidden are properties
	 * @param {Array|Element} children elements or strings
	 * @return {HTMLElement} The element.
	 */
	const el = ( tag, attrs, children ) => {
		const node = document.createElement( tag );
		Object.entries( attrs || {} ).forEach( ( [ k, v ] ) => {
			if ( v === null || v === undefined || v === false ) {
				return;
			}
			if ( k === 'className' ) {
				node.className = v;
			} else if ( k === 'text' ) {
				node.textContent = v;
			} else if ( k === 'hidden' ) {
				node.hidden = true;
			} else {
				node.setAttribute( k, v === true ? '' : String( v ) );
			}
		} );
		( Array.isArray( children ) ? children : [ children ] ).forEach(
			( c ) => {
				if ( c !== null && c !== undefined && c !== false ) {
					node.append( c );
				}
			}
		);
		return node;
	};

	/**
	 * An icon.
	 *
	 * @param {string} name
	 * @param {string} className extra class
	 * @return {SVGElement} The icon.
	 */
	const icon = ( name, className ) => {
		const ns = 'http://www.w3.org/2000/svg';
		const svg = document.createElementNS( ns, 'svg' );
		svg.setAttribute(
			'class',
			'ja11y-icon' + ( className ? ' ' + className : '' )
		);
		svg.setAttribute( 'viewBox', '0 0 24 24' );
		svg.setAttribute( 'aria-hidden', 'true' );
		svg.setAttribute( 'focusable', 'false' );
		const path = document.createElementNS( ns, 'path' );
		path.setAttribute( 'd', ICONS[ name ] || ICONS.ban );
		svg.appendChild( path );
		return svg;
	};

	const isVisible = ( node ) =>
		!! node &&
		document.contains( node ) &&
		node.getClientRects().length > 0;

	const firstOperable = ( root ) =>
		root
			? [ ...root.querySelectorAll( FOCUSABLE ) ].find(
					( node ) =>
						node.getAttribute( 'aria-disabled' ) !== 'true' &&
						isVisible( node )
				)
			: undefined;

	const tileOf = ( id ) =>
		panel && panel.querySelector( '.ja11y-tile[data-tile="' + id + '"]' );

	const announce = ( message ) => {
		const live = panel && panel.querySelector( '.ja11y-live' );
		if ( live ) {
			live.textContent = message;
		}
	};

	/**
	 * A feature's name: its tile's, or its group's in a shared view (Line height in the Spacing view).
	 *
	 * @param {string} feature
	 * @return {string} The name.
	 */
	const featureLabel = ( feature ) => F[ feature ].label;

	/* ---------------------------------------------------------------- Radio groups, drawers and views */

	const optionsOf = ( group ) => [ ...group.querySelectorAll( OPTION ) ];

	/**
	 * Make one option its group's single Tab stop.
	 *
	 * @param {Element}           group
	 * @param {Element|undefined} target the first option when undefined
	 */
	const rove = ( group, target ) => {
		const all = optionsOf( group );
		const stop = target && all.includes( target ) ? target : all[ 0 ];
		all.forEach( ( o ) =>
			o.setAttribute( 'tabindex', o === stop ? '0' : '-1' )
		);
	};

	/**
	 * Show which value of a feature is chosen in every group that offers it.
	 *
	 * @param {string} feature
	 * @param {string} value
	 */
	const check = ( feature, value ) => {
		if ( ! panel ) {
			return;
		}
		const groups = new Set();
		panel.querySelectorAll( OPTION ).forEach( ( o ) => {
			if ( o.dataset.feature !== feature ) {
				return;
			}
			o.setAttribute(
				'aria-checked',
				o.dataset.value === value ? 'true' : 'false'
			);
			const group = o.closest( GROUP );
			if ( group ) {
				groups.add( group );
			}
		} );
		groups.forEach( ( g ) =>
			rove(
				g,
				g.querySelector( OPTION + '[aria-checked="true"]' ) || undefined
			)
		);
	};

	const isDisabled = ( node ) =>
		node.getAttribute( 'aria-disabled' ) === 'true' ||
		( node.closest( GROUP ) &&
			node.closest( GROUP ).getAttribute( 'aria-disabled' ) === 'true' );

	const openDrawer = () =>
		panel.querySelector( '.ja11y-drawer:not([hidden])' );

	const closeDrawer = ( focusTile ) => {
		const drawer = openDrawer();
		if ( ! drawer ) {
			return false;
		}
		drawer.hidden = true;
		const tile = tileOf( drawer.dataset.drawer );
		if ( tile ) {
			tile.setAttribute( 'aria-expanded', 'false' );
			if ( focusTile ) {
				tile.focus();
			}
		}
		return true;
	};

	/**
	 * The last tile of a tile's grid row, counted from the grid's columns rather than measured, so an open drawer
	 * (which ends a row early) does not change the answer.
	 *
	 * @param {HTMLElement} tile
	 * @return {HTMLElement} The tile at the end of the row.
	 */
	const rowEnd = ( tile ) => {
		const grid = panel.querySelector( '.ja11y-grid' );
		const tiles = [
			...grid.querySelectorAll( ':scope > .ja11y-tile' ),
		].filter( ( t ) => ! t.hidden && t.getClientRects().length > 0 );
		const at = tiles.indexOf( tile );
		if ( at < 0 ) {
			return tile;
		}
		const columns = Math.max(
			window
				.getComputedStyle( grid )
				.gridTemplateColumns.split( ' ' )
				.filter( ( c ) => c !== '' ).length,
			1
		);
		return tiles[
			Math.min(
				( Math.floor( at / columns ) + 1 ) * columns,
				tiles.length
			) - 1
		];
	};

	/**
	 * Put a drawer straight after the last tile of its tile's row. One already there is not moved (moving a node
	 * takes focus from inside it); one that moves keeps its focus.
	 *
	 * @param {HTMLElement} drawer
	 * @param {HTMLElement} tile
	 */
	const place = ( drawer, tile ) => {
		const end = rowEnd( tile );
		if ( end.nextElementSibling === drawer ) {
			return;
		}
		const focused = drawer.contains( panel.ownerDocument.activeElement )
			? panel.ownerDocument.activeElement
			: null;
		end.after( drawer );
		if ( focused ) {
			focused.focus();
		}
	};

	const toggleDrawer = ( tile ) => {
		const drawer = panel.querySelector(
			'#ja11y-drawer-' + tile.dataset.tile
		);
		if ( ! drawer ) {
			return;
		}
		const wasOpen = ! drawer.hidden;
		closeDrawer( false );
		if ( wasOpen ) {
			tile.focus();
			return;
		}
		place( drawer, tile );
		drawer.hidden = false;
		tile.setAttribute( 'aria-expanded', 'true' );
		// A stepper drawer (line width) has no options: its value field takes focus.
		const target =
			drawer.querySelector( OPTION + '[tabindex="0"]' ) ||
			drawer.querySelector( OPTION ) ||
			drawer.querySelector( '.ja11y-stepvalue' );
		if ( target ) {
			target.focus();
		}
	};

	const replaceDrawer = () => {
		const drawer = openDrawer();
		const tile = drawer ? tileOf( drawer.dataset.drawer ) : null;
		if ( drawer && tile ) {
			place( drawer, tile );
		}
	};

	const openView = () => panel.querySelector( '.ja11y-view:not([hidden])' );

	const setGridHidden = ( hidden ) => {
		panel
			.querySelectorAll(
				'.ja11y-grid, .ja11y-profiles, .ja11y-devicenote'
			)
			.forEach( ( node ) => {
				node.hidden = hidden;
			} );
	};

	const showView = ( tile ) => {
		const view = panel.querySelector(
			'.ja11y-view[data-view="' + tile.dataset.tile + '"]'
		);
		if ( ! view ) {
			return null;
		}
		closeDrawer( false );
		setGridHidden( true );
		view.hidden = false;
		view.querySelector( '.ja11y-viewtitle' ).focus();
		return view;
	};

	const hideView = ( focusTile ) => {
		const view = openView();
		if ( ! view ) {
			return false;
		}
		view.hidden = true;
		setGridHidden( false );
		if ( focusTile ) {
			const tile = tileOf( view.dataset.view );
			if ( tile ) {
				tile.focus();
			}
		}
		return true;
	};

	/**
	 * Load an uploaded font's faces for its preview in the font view, once. Failures leave the fallback font.
	 *
	 * @param {HTMLElement} view
	 */
	const loadFaces = ( view ) => {
		if (
			view.dataset.facesLoaded ||
			! ( 'FontFace' in window ) ||
			! document.fonts
		) {
			return;
		}
		view.dataset.facesLoaded = '1';
		( F.font ? F.font.options : [] ).forEach( ( o ) => {
			( o.faces || [] ).forEach( ( f ) => {
				try {
					const face = new window.FontFace(
						'jalt_a11y_' + o.value,
						'url(' +
							JSON.stringify( String( f.url ) ) +
							') format(' +
							JSON.stringify( String( f.format ) ) +
							')',
						{
							weight: String( f.weight ),
							style: f.style === 'italic' ? 'italic' : 'normal',
						}
					);
					document.fonts.add( face );
					face.load().catch( () => null );
				} catch {
					// A face the browser refuses leaves the fallback font in the preview.
				}
			} );
		} );
	};

	/* ---------------------------------------------------------------- Building the dialog */

	/**
	 * The site's own body font, for the "Site default" font preview, measured while no font is chosen.
	 *
	 * @return {string} A font-family value.
	 */
	const siteFont = () => {
		let font = '';
		try {
			if ( ! html.hasAttribute( 'data-a11y-font' ) ) {
				font = window.getComputedStyle( document.body ).fontFamily;
				window.localStorage.setItem( 'jalt_a11y_sitefont', font );
			} else {
				font =
					window.localStorage.getItem( 'jalt_a11y_sitefont' ) || '';
			}
		} catch {
			// Storage can be unavailable; the preview then inherits.
		}
		return font || 'inherit';
	};

	/**
	 * One radio option: an icon or preview, and its label.
	 *
	 * @param {string}  feature
	 * @param {Object}  o       {value, label, icon?, preview?, stack?, vars?}
	 * @param {Object}  extra   {sample, sampleStyle, labelStyle, bar, swatch}
	 * @param {boolean} locked
	 * @return {HTMLElement} The option.
	 */
	const option = ( feature, o, extra, locked ) => {
		const x = extra || {};
		const sample = x.sample
			? el( 'span', {
					className: 'ja11y-sample',
					'aria-hidden': 'true',
					text: x.sample,
				} )
			: null;
		if ( sample && x.sampleStyle ) {
			Object.entries( x.sampleStyle ).forEach( ( [ p, v ] ) =>
				sample.style.setProperty( p, v )
			);
		}
		const label = el( 'span', {
			className:
				'ja11y-optlabel' + ( x.labelStyle ? ' ja11y-ownfont' : '' ),
			text: o.label,
		} );
		if ( x.labelStyle ) {
			Object.entries( x.labelStyle ).forEach( ( [ p, v ] ) =>
				label.style.setProperty( p, v )
			);
		}
		let bar = null;
		if ( x.bar !== undefined ) {
			const fill = el( 'span', { className: 'ja11y-barfill' } );
			fill.style.inlineSize = x.bar + '%';
			bar = el(
				'span',
				{ className: 'ja11y-bar', 'aria-hidden': 'true' },
				fill
			);
		}
		return el(
			'div',
			{
				role: 'radio',
				className: 'ja11y-option' + ( x.swatch ? ' ja11y-swatch' : '' ),
				tabindex: '-1',
				'aria-checked': state[ feature ] === o.value ? 'true' : 'false',
				'data-feature': feature,
				'data-value': o.value,
				'aria-disabled': locked ? 'true' : null,
			},
			[ o.icon ? icon( o.icon ) : null, sample, bar, label ]
		);
	};

	/**
	 * A radio group.
	 *
	 * @param {string}        labelledby id of its label
	 * @param {boolean}       locked
	 * @param {HTMLElement[]} options
	 * @param {string}        className  extra class
	 * @return {HTMLElement} The group.
	 */
	const radiogroup = ( labelledby, locked, options, className ) => {
		const group = el(
			'div',
			{
				className:
					'ja11y-options' + ( className ? ' ' + className : '' ),
				role: 'radiogroup',
				'aria-labelledby': labelledby,
				'aria-disabled': locked ? 'true' : null,
			},
			options
		);
		rove(
			group,
			group.querySelector( OPTION + '[aria-checked="true"]' ) || undefined
		);
		return group;
	};

	const barWidth = ( value ) =>
		isNumber( value )
			? Math.max(
					1,
					Math.min(
						100,
						Math.round( ( Number( value ) / 90 ) * 100 )
					)
				)
			: 100;

	/**
	 * The current value in words of a tile.
	 *
	 * @param {Object} t tile config
	 * @return {string} The value text.
	 */
	const tileText = ( t ) => {
		if ( t.id === 'spacing' ) {
			const parts = t.members
				.filter( ( f ) => state[ f ] !== F[ f ].default )
				.map( ( f ) => {
					const value = labelOf( f, state[ f ] );
					if ( f === 'lineheight' ) {
						return sprintf(
							/* translators: %s: line height, e.g. 1.5 */
							__( 'Line %s', 'jalt-accessibility' ),
							value
						);
					}
					if ( f === 'letterspacing' ) {
						return sprintf(
							/* translators: %s: letter spacing in em, e.g. 0.12 */
							__( 'Letter %s', 'jalt-accessibility' ),
							value
						);
					}
					return sprintf(
						/* translators: %s: word spacing in em, e.g. 0.16 */
						__( 'Word %s', 'jalt-accessibility' ),
						value
					);
				} );
			return parts.length
				? parts.join( ' · ' )
				: __( 'Site default', 'jalt-accessibility' );
		}
		return labelOf( t.members[ 0 ], state[ t.members[ 0 ] ] );
	};

	/**
	 * Show a tile's current value in words, its accessible name and whether it differs from the default.
	 *
	 * @param {string} tileid
	 */
	const updateTile = ( tileid ) => {
		const tile = tileOf( tileid );
		const t = config.tiles.find( ( x ) => x.id === tileid );
		if ( ! tile || ! t ) {
			return;
		}
		const text = tile.dataset.forced
			? __( 'Controlled by your device', 'jalt-accessibility' )
			: tileText( t );
		tile.querySelector( '.ja11y-value' ).textContent = text;
		tile.setAttribute(
			'aria-label',
			t.label +
				', ' +
				text +
				( tile.dataset.locked
					? ' (' + __( 'locked', 'jalt-accessibility' ) + ')'
					: '' )
		);
		if ( t.members.some( ( f ) => state[ f ] !== F[ f ].default ) ) {
			tile.setAttribute( 'data-active', 'true' );
		} else {
			tile.removeAttribute( 'data-active' );
		}
		const warn = tile.querySelector( '.ja11y-warn' );
		if ( warn ) {
			// An <svg> has no .hidden property: set the attribute (the stylesheet hides svg[hidden]).
			warn.toggleAttribute(
				'hidden',
				! (
					state.colour === 'custom' &&
					customVars() &&
					customVars()[ 8 ] === 1
				)
			);
		}
	};

	const tile = ( t ) => {
		const locked = t.members.some( ( f ) => F[ f ].locked );
		const node = el(
			'button',
			{
				type: 'button',
				className: 'ja11y-tile',
				'data-tile': t.id,
				'data-kind': t.kind,
				'aria-expanded': t.kind === 'drawer' ? 'false' : null,
				'aria-controls':
					t.kind === 'drawer' ? 'ja11y-drawer-' + t.id : null,
				// A locked tile still opens its drawer or view, which show the value and the lock, so it is not
				// aria-disabled itself: its options are.
				'data-locked': locked ? 'true' : null,
			},
			[
				icon( t.icon ),
				el( 'span', {
					className: 'ja11y-label',
					'aria-hidden': 'true',
					text: t.label,
				} ),
				// A space between the words, so the visible text reads as words inside the accessible name.
				' ',
				el( 'span', {
					className: 'ja11y-value',
					'aria-hidden': 'true',
				} ),
				locked ? icon( 'lock', 'ja11y-lock' ) : null,
				t.id === 'colour' ? icon( 'warn', 'ja11y-warn' ) : null,
			]
		);
		return node;
	};

	/**
	 * One drawer under its tile: a short list of options, or a numeric feature's single stepper (line width),
	 * named by the drawer's label.
	 *
	 * @param {Object} t The tile.
	 * @return {HTMLElement} The drawer.
	 */
	const drawer = ( t ) => {
		const id = t.members[ 0 ];
		const locked = F[ id ].locked;
		const labelId = 'ja11y-drawer-' + t.id + '-label';
		return el(
			'div',
			{
				className: 'ja11y-drawer',
				id: 'ja11y-drawer-' + t.id,
				'data-drawer': t.id,
				hidden: true,
			},
			[
				el( 'p', {
					className: 'ja11y-grouplabel',
					id: labelId,
					text: t.label,
				} ),
				F[ id ].stepper
					? stepper( id, locked, labelId )
					: radiogroup(
							labelId,
							locked,
							F[ id ].options.map( ( o ) =>
								option( id, o, null, locked )
							)
						),
			]
		);
	};

	const viewHead = ( t, locked ) =>
		el( 'div', { className: 'ja11y-viewhead' }, [
			el(
				'button',
				{
					type: 'button',
					className: 'ja11y-btn ja11y-back',
					'data-action': 'back',
				},
				[ icon( 'back' ), __( 'All settings', 'jalt-accessibility' ) ]
			),
			el( 'h3', {
				className: 'ja11y-viewtitle',
				id: 'ja11y-view-' + t.id + '-title',
				tabindex: '-1',
				text: t.label,
			} ),
			locked
				? el( 'p', { className: 'ja11y-viewlock' }, [
						icon( 'lock' ),
						' ',
						__(
							'This setting is set by your site administrator.',
							'jalt-accessibility'
						),
					] )
				: null,
		] );

	/**
	 * One −/+ stepper of a numeric feature.
	 *
	 * @param {string}      feature
	 * @param {boolean}     locked
	 * @param {string|null} labelid id of the element that names it; null to show the feature's name as a heading
	 * @return {HTMLElement} The stepper.
	 */
	const stepper = ( feature, locked, labelid ) => {
		const m = F[ feature ].stepper;
		const id = labelid || 'ja11y-group-' + feature;
		const isSize = feature === 'size';
		const unitId = m.unit ? 'ja11y-unit-' + feature : null;
		const field = el( 'input', {
			type: 'text',
			inputmode: 'decimal',
			className: 'ja11y-stepvalue',
			id: 'ja11y-field-' + feature,
			'data-feature': feature,
			size: '6',
			autocomplete: 'off',
			'aria-labelledby': id + ( unitId ? ' ' + unitId : '' ),
			readonly: locked,
			'aria-disabled': locked ? 'true' : null,
		} );
		const button = ( action, iconName, label ) =>
			el(
				'button',
				{
					type: 'button',
					className:
						'ja11y-btn ' +
						( action === 'stepdefault'
							? 'ja11y-stepdefault'
							: 'ja11y-step' ),
					'data-action': action,
					'data-feature': feature,
					'aria-disabled': locked ? 'true' : null,
				},
				[ icon( iconName ), label ]
			);
		let preview = null;
		if ( SPACING[ feature ] ) {
			preview = el( 'p', {
				className: 'ja11y-sample ja11y-stepsample',
				'aria-hidden': 'true',
				text: __( 'Aa Bb Cc Dd', 'jalt-accessibility' ),
			} );
		} else if ( feature === 'narrow' ) {
			preview = el(
				'span',
				{ className: 'ja11y-bar', 'aria-hidden': 'true' },
				el( 'span', { className: 'ja11y-barfill' } )
			);
		}
		return el(
			'div',
			{
				className: 'ja11y-group ja11y-stepper',
				role: 'group',
				'aria-labelledby': id,
				'data-feature': feature,
				'aria-disabled': locked ? 'true' : null,
			},
			[
				labelid
					? null
					: el( 'h4', {
							className: 'ja11y-grouplabel',
							id,
							text: F[ feature ].label,
						} ),
				// Site default comes first, as the default does in every list.
				el( 'div', { className: 'ja11y-stepcontrols' }, [
					button(
						'stepdefault',
						'undo',
						__( 'Site default', 'jalt-accessibility' )
					),
					button(
						'stepdown',
						'minus',
						isSize
							? __( 'Smaller', 'jalt-accessibility' )
							: __( 'Less', 'jalt-accessibility' )
					),
					el( 'span', { className: 'ja11y-stepfield' }, [
						field,
						unitId
							? el( 'span', {
									className: 'ja11y-stepunit',
									id: unitId,
									text: m.unit,
								} )
							: null,
					] ),
					button(
						'stepup',
						'plus',
						isSize
							? __( 'Larger', 'jalt-accessibility' )
							: __( 'More', 'jalt-accessibility' )
					),
				] ),
				preview,
			]
		);
	};

	/**
	 * Show a numeric feature's value in its stepper: the field (empty, with the default's label, at a non-numeric
	 * default), which buttons can act, and the preview.
	 *
	 * @param {string} feature
	 */
	const showStepper = ( feature ) => {
		const node =
			panel &&
			panel.querySelector(
				'.ja11y-stepper[data-feature="' + feature + '"]'
			);
		const m = F[ feature ].stepper;
		if ( ! m || ! node ) {
			return;
		}
		const value = state[ feature ];
		const number = isNumber( value );
		const field = node.querySelector( '.ja11y-stepvalue' );
		field.value = number ? userNumber( feature, value ) : '';
		field.placeholder = number ? '' : labelOf( feature, value );
		if ( ! F[ feature ].locked ) {
			// Unlimited, the minus button is never disabled: pressing it at the minimum keeps the minimum.
			node.querySelector( '[data-action="stepdown"]' ).setAttribute(
				'aria-disabled',
				m.nonnegative && number && Number( value ) <= m.min
					? 'true'
					: 'false'
			);
			node.querySelector( '[data-action="stepup"]' ).setAttribute(
				'aria-disabled',
				( number ? Number( value ) >= m.max : m.defaultismax )
					? 'true'
					: 'false'
			);
		}
		const sample = node.querySelector( '.ja11y-stepsample' );
		if ( sample ) {
			sample.style.setProperty(
				SPACING[ feature ],
				number
					? ( m.scale === 100
							? api.hundredths( Number( value ) )
							: value ) + m.cssunit
					: 'normal'
			);
		}
		const fill = node.querySelector( '.ja11y-barfill' );
		if ( fill ) {
			fill.style.inlineSize = barWidth( value ) + '%';
		}
	};

	const view = ( t ) => {
		const id = t.members[ 0 ];
		const locked = t.members.some( ( f ) => F[ f ].locked );
		const section = el( 'section', {
			className: 'ja11y-view ja11y-view-' + t.id,
			id: 'ja11y-view-' + t.id,
			'data-view': t.id,
			'aria-labelledby': 'ja11y-view-' + t.id + '-title',
			hidden: true,
		} );
		section.append( viewHead( t, locked ) );
		const titleId = 'ja11y-view-' + t.id + '-title';
		if ( t.id === 'size' ) {
			section.append( stepper( 'size', locked, titleId ) );
			section.append(
				el( 'h4', {
					className: 'ja11y-grouplabel',
					id: 'ja11y-view-size-quick',
					text: __( 'Quick picks', 'jalt-accessibility' ),
				} )
			);
			section.append(
				radiogroup(
					'ja11y-view-size-quick',
					locked,
					config.quick
						.filter( ( v ) => api.valid( 'size', v ) )
						.map( ( v ) =>
							option(
								'size',
								{ value: v, label: labelOf( 'size', v ) },
								{
									sample: __( 'Aa', 'jalt-accessibility' ),
									sampleStyle: {
										'font-size':
											Number( v ) * 0.0075 + 'em',
									},
								},
								locked
							)
						)
				)
			);
			section.append(
				el( 'p', {
					className: 'ja11y-sizepreview',
					text: __(
						'The quick brown fox jumps over the lazy dog.',
						'jalt-accessibility'
					),
				} )
			);
		} else if ( t.id === 'font' ) {
			const site = siteFont();
			section.append(
				radiogroup(
					titleId,
					locked,
					F.font.options.map( ( o ) => {
						const family = { 'font-family': o.stack || site };
						return option(
							'font',
							o,
							{
								sample: __( 'Aa', 'jalt-accessibility' ),
								sampleStyle: family,
								labelStyle: family,
							},
							locked
						);
					} ),
					'ja11y-fonts'
				)
			);
		} else if ( t.id === 'spacing' ) {
			t.members.forEach( ( f ) =>
				section.append( stepper( f, locked, null ) )
			);
		} else if ( t.id === 'colour' ) {
			colourView( section, titleId, locked );
		} else {
			section.append(
				radiogroup(
					titleId,
					locked,
					F[ id ].options.map( ( o ) =>
						option( id, o, null, locked )
					)
				)
			);
		}
		return section;
	};

	/* ---------------------------------------------------------------- Colours */

	const swatch = ( value, label, colours, locked ) =>
		option(
			'colour',
			{ value, label },
			{
				sample: __( 'Aa', 'jalt-accessibility' ),
				sampleStyle: { background: colours[ 0 ], color: colours[ 1 ] },
				swatch: true,
			},
			locked
		);

	const swatches = ( locked ) => {
		const out = [];
		F.colour.options.forEach( ( o ) => {
			if ( o.value === 'default' ) {
				out.push( swatch( 'default', o.label, SITE_SWATCH, locked ) );
			} else if ( o.value === 'custom' ) {
				const cv = customVars();
				if ( cv ) {
					out.push(
						swatch(
							'custom',
							o.label,
							[ cv[ 0 ], cv[ 5 ] ],
							locked
						)
					);
				}
			} else if ( o.vars ) {
				out.push(
					swatch(
						o.value,
						o.label,
						[ o.vars[ 0 ], o.vars[ 5 ] ],
						locked
					)
				);
			}
		} );
		return out;
	};

	/**
	 * The colour view: swatches, the Custom colours button and the custom editor.
	 *
	 * @param {HTMLElement} section
	 * @param {string}      titleId
	 * @param {boolean}     locked
	 */
	const colourView = ( section, titleId, locked ) => {
		const group = radiogroup(
			titleId,
			locked,
			swatches( locked ),
			'ja11y-swatches'
		);
		const penRow = el(
			'div',
			{ className: 'ja11y-row' },
			el(
				'button',
				{
					type: 'button',
					className: 'ja11y-btn ja11y-customcolours',
					'data-action': 'customcolours',
					'aria-disabled': locked ? 'true' : null,
				},
				[ icon( 'pen' ), __( 'Custom colours', 'jalt-accessibility' ) ]
			)
		);
		const cc = ( stored && stored.cc ) || {};
		const colourInput = ( name, value ) =>
			el( 'input', { type: 'color', name, value } );
		const fields = {
			bg: colourInput( 'bg', engine.normalise( cc.bg ) || '#ffffff' ),
			text: colourInput(
				'text',
				engine.normalise( cc.text ) || '#000000'
			),
			link: colourInput(
				'link',
				engine.normalise( cc.link ) || '#0000c0'
			),
			exact: el( 'input', {
				type: 'checkbox',
				name: 'exact',
				checked: cc.exact === true,
			} ),
		};
		const previewLink = el( 'u', {
			text: __( 'a link', 'jalt-accessibility' ),
		} );
		const preview = el( 'p', { className: 'ja11y-preview' }, [
			__( 'Sample text with', 'jalt-accessibility' ),
			' ',
			previewLink,
		] );
		const ratioEl = el( 'p', { className: 'ja11y-ratio' } );
		const protest = el( 'p', { className: 'ja11y-protest', hidden: true } );
		const announcer = el( 'p', {
			className: 'ja11y-announce ja11y-visually-hidden',
			'aria-live': 'polite',
		} );
		const applyButton = el( 'button', {
			type: 'button',
			className: 'ja11y-btn ja11y-btn-primary',
			'data-action': 'applycolours',
			text: __( 'Apply', 'jalt-accessibility' ),
		} );
		const editor = el( 'div', { className: 'ja11y-editor', hidden: true }, [
			el( 'h4', {
				className: 'ja11y-edittitle',
				text: __( 'Custom colours', 'jalt-accessibility' ),
			} ),
			el( 'label', { className: 'ja11y-row' }, [
				__( 'Background', 'jalt-accessibility' ),
				fields.bg,
			] ),
			el( 'label', { className: 'ja11y-row' }, [
				__( 'Text', 'jalt-accessibility' ),
				fields.text,
			] ),
			el( 'label', { className: 'ja11y-row' }, [
				__( 'Links', 'jalt-accessibility' ),
				fields.link,
			] ),
			preview,
			ratioEl,
			el( 'label', { className: 'ja11y-row ja11y-exactrow' }, [
				fields.exact,
				' ',
				__( 'Use my exact colours', 'jalt-accessibility' ),
			] ),
			protest,
			announcer,
			el( 'div', { className: 'ja11y-row ja11y-actions' }, [
				applyButton,
				el( 'button', {
					type: 'button',
					className: 'ja11y-btn',
					'data-action': 'cancelcolours',
					text: __( 'Cancel', 'jalt-accessibility' ),
				} ),
			] ),
		] );
		section.append( group, penRow, editor );

		let announceTimer = null;
		const inputs = () => ( {
			bg: fields.bg.value,
			text: fields.text.value,
			link: fields.link.value,
			exact: fields.exact.checked,
		} );
		let applied = inputs();
		const restoreInputs = () => {
			fields.bg.value = applied.bg;
			fields.text.value = applied.text;
			fields.link.value = applied.link;
			fields.exact.checked = applied.exact;
		};
		const showEditor = ( show ) => {
			editor.hidden = ! show;
			group.hidden = show;
			penRow.hidden = show;
		};
		const isLow = ( s ) =>
			s.exact && ( s.textratio < engine.AAA || s.linkratio < engine.AAA );

		/**
		 * Recompute the scheme from the inputs and update the visible preview, ratio, warning and Apply state.
		 *
		 * @return {Object|null} The scheme, or null when refused.
		 */
		const render = () => {
			const v = inputs();
			let s = null;
			let refused = '?';
			try {
				s = engine.custom( v.bg, v.text, v.link, v.exact );
			} catch {
				const bg = engine.normalise( v.bg );
				const r = bg ? engine.ramp( bg ) : null;
				const text = engine.normalise( v.text );
				const link = engine.normalise( v.link );
				if ( r && text && link ) {
					refused = Math.min(
						engine.worst( text, r ),
						engine.worst( link, r )
					).toFixed( 2 );
				}
			}
			applyButton.disabled = s === null;
			if ( ! s ) {
				ratioEl.textContent = sprintf(
					/* translators: %s: contrast ratio, e.g. 1.05 */
					__(
						'These colours are almost invisible together (%s:1). Choose colours further apart.',
						'jalt-accessibility'
					),
					refused
				);
				protest.hidden = true;
				return null;
			}
			const t = s.textratio.toFixed( 2 );
			const l = s.linkratio.toFixed( 2 );
			let text = sprintf(
				/* translators: 1: contrast ratio of the text, 2: contrast ratio of links */
				__( 'Text %1$s:1 · Links %2$s:1', 'jalt-accessibility' ),
				t,
				l
			);
			if ( s.adjusted ) {
				text +=
					' · ' +
					sprintf(
						/* translators: %s: the adjusted background, text and link colours */
						__( 'Adjusted to reach 7:1: %s', 'jalt-accessibility' ),
						[ s.ramp.page, s.text, s.link ].join( ' / ' )
					);
			}
			ratioEl.textContent = text;
			protest.hidden = ! isLow( s );
			protest.textContent = isLow( s )
				? sprintf(
						/* translators: 1: contrast ratio of the text, 2: contrast ratio of links */
						__(
							'Text %1$s:1, links %2$s:1: below the 7:1 recommended for readability. Your exact colours will be used.',
							'jalt-accessibility'
						),
						t,
						l
					)
				: '';
			preview.style.background = s.ramp.page;
			preview.style.color = s.text;
			previewLink.style.color = s.link;
			return s;
		};

		// The ratio text is not a live region: the announcement waits for the user to settle.
		const announceRatio = ( delay ) => {
			clearTimeout( announceTimer );
			announceTimer = setTimeout( () => {
				if ( ! editor.hidden ) {
					announcer.textContent =
						ratioEl.textContent +
						( protest.hidden ? '' : ' ' + protest.textContent );
				}
			}, delay );
		};

		const closeEditor = ( focusPen ) => {
			clearTimeout( announceTimer );
			showEditor( false );
			restoreInputs();
			if ( focusPen ) {
				penRow.querySelector( 'button' ).focus();
			}
		};

		const applyColours = async () => {
			const s = render();
			if ( ! s ) {
				return;
			}
			// A native confirm is deliberate: it is keyboard and screen reader accessible, and sits above the dialog.
			// eslint-disable-next-line no-alert
			if ( isLow( s ) && ! window.confirm( protest.textContent ) ) {
				return;
			}
			let final;
			try {
				const chosen = inputs();
				final = await enqueue( () => saveCustom( chosen ) );
			} catch {
				announce(
					sprintf(
						/* translators: %s: name of a setting */
						__(
							'Your change to %s could not be saved.',
							'jalt-accessibility'
						),
						F.colour.label
					)
				);
				return;
			}
			saved.colour = 'custom';
			applied = {
				bg: final.ramp.page,
				text: final.text,
				link: final.link,
				exact: final.exact,
			};
			state.colour = 'custom';
			apply( 'colour' );
			// The Custom swatch shows the new colours.
			const old = group.querySelector( '[data-value="custom"]' );
			const fresh = swatch(
				'custom',
				optionOf( 'colour', 'custom' ).label,
				[ final.ramp.page, final.text ],
				locked
			);
			if ( old ) {
				old.replaceWith( fresh );
			} else {
				group.append( fresh );
			}
			check( 'colour', 'custom' );
			updateTile( 'colour' );
			closeEditor( true );
			announce(
				sprintf(
					/* translators: 1: name of a setting, 2: its new value */
					__( '%1$s: %2$s', 'jalt-accessibility' ),
					F.colour.label,
					optionOf( 'colour', 'custom' ).label
				)
			);
		};

		editor.addEventListener( 'input', () => {
			render();
			announceRatio( ANNOUNCE_DELAY );
		} );
		editor.addEventListener( 'change', () => {
			render();
			announceRatio( 0 );
		} );
		// Escape closes the editor first, not the view or the dialog: capture runs before the dialog's handler.
		panel.addEventListener(
			'keydown',
			( e ) => {
				if ( e.key === 'Escape' && ! editor.hidden ) {
					e.preventDefault();
					e.stopPropagation();
					closeEditor( true );
				}
			},
			true
		);
		document.addEventListener( 'jalt-a11y:open', () =>
			closeEditor( false )
		);
		section.addEventListener( 'click', ( e ) => {
			if ( e.target.closest( '[data-action="back"]' ) ) {
				closeEditor( false );
			} else if ( e.target.closest( '[data-action="customcolours"]' ) ) {
				if (
					penRow
						.querySelector( 'button' )
						.getAttribute( 'aria-disabled' ) === 'true'
				) {
					return;
				}
				restoreInputs();
				showEditor( true );
				fields.bg.focus();
				render();
				announceRatio( 0 );
			} else if ( e.target.closest( '[data-action="cancelcolours"]' ) ) {
				closeEditor( true );
			} else if ( e.target.closest( '[data-action="applycolours"]' ) ) {
				applyColours();
			}
		} );
	};

	/**
	 * Build the dialog's contents.
	 */
	const build = () => {
		panel.textContent = '';
		const head = el( 'div', { className: 'ja11y-head' }, [
			el( 'h2', {
				id: 'ja11y-title',
				className: 'ja11y-title',
				text: __( 'Accessibility', 'jalt-accessibility' ),
			} ),
			el( 'button', {
				type: 'button',
				className: 'ja11y-btn ja11y-reset',
				'data-action': 'reset',
				text: __( 'Reset All', 'jalt-accessibility' ),
			} ),
			el(
				'button',
				{
					type: 'button',
					className: 'ja11y-btn ja11y-close',
					'data-action': 'close',
					'aria-label': __(
						'Close accessibility settings',
						'jalt-accessibility'
					),
				},
				icon( 'close' )
			),
		] );
		panel.append( head );
		if ( config.profiles.length ) {
			panel.append(
				el(
					'div',
					{
						className: 'ja11y-profiles',
						role: 'group',
						'aria-label': __( 'Profiles', 'jalt-accessibility' ),
					},
					config.profiles.map( ( p ) =>
						el( 'button', {
							type: 'button',
							className: 'ja11y-btn ja11y-profile',
							'data-profile': p.id,
							text: p.name,
						} )
					)
				)
			);
		}
		if ( deviceNote ) {
			const undo = el( 'button', {
				type: 'button',
				className: 'ja11y-btn',
				'data-action': 'undodevice',
				text: __( 'Undo', 'jalt-accessibility' ),
			} );
			panel.append(
				el( 'p', { className: 'ja11y-devicenote' }, [
					__(
						'Started from your device settings.',
						'jalt-accessibility'
					),
					undo,
				] )
			);
		}
		const grid = el( 'div', { className: 'ja11y-grid' } );
		config.tiles.forEach( ( t ) => grid.append( tile( t ) ) );
		config.tiles
			.filter( ( t ) => t.kind === 'drawer' )
			.forEach( ( t ) => grid.append( drawer( t ) ) );
		panel.append( grid );
		config.tiles
			.filter( ( t ) => t.kind !== 'drawer' )
			.forEach( ( t ) => panel.append( view( t ) ) );
		panel.append(
			el( 'div', {
				className: 'ja11y-live ja11y-visually-hidden',
				'aria-live': 'polite',
			} )
		);
		config.tiles.forEach( ( t ) => updateTile( t.id ) );
		Object.keys( F ).forEach( showStepper );
		showReadTile();
		initPanelEvents();
		initForcedColours();
	};

	/* ---------------------------------------------------------------- Choosing */

	/**
	 * Make a value current: the page, the options that offer it, its stepper and the tile.
	 *
	 * @param {string} feature
	 * @param {string} value
	 */
	const setValue = ( feature, value ) => {
		state[ feature ] = value;
		apply( feature );
		check( feature, value );
		showStepper( feature );
		updateTile( F[ feature ].tile );
	};

	/**
	 * Save a feature's current value unless it is saved already, and announce it. When the save fails (offline, a
	 * lock set after the page loaded) the saved value is put back and announced as not saved, in the live region
	 * rather than an error dialog, which would open behind this one.
	 *
	 * @param {string} feature
	 */
	const commit = async ( feature ) => {
		const value = state[ feature ];
		if ( value !== saved[ feature ] ) {
			try {
				await enqueue( () => save( feature, value ) );
				saved[ feature ] = value;
			} catch {
				if ( state[ feature ] === value ) {
					setValue( feature, saved[ feature ] );
				}
				announce(
					sprintf(
						/* translators: %s: name of a setting */
						__(
							'Your change to %s could not be saved.',
							'jalt-accessibility'
						),
						featureLabel( feature )
					)
				);
				return;
			}
		}
		let label = labelOf( feature, value );
		const m = F[ feature ].stepper;
		if (
			m &&
			m.unit &&
			isNumber( value ) &&
			feature !== 'size' &&
			feature !== 'narrow'
		) {
			label += ' ' + m.unit;
		}
		announce(
			sprintf(
				/* translators: 1: name of a setting, 2: its new value */
				__( '%1$s: %2$s', 'jalt-accessibility' ),
				featureLabel( feature ),
				label
			)
		);
	};

	/**
	 * Choose a value. The change shows at once and is saved, after a delay for the steppers so that a held button
	 * saves once. A locked feature, or a value the feature does not accept, does nothing.
	 *
	 * @param {string} feature
	 * @param {string} value
	 * @param {number} delay   milliseconds to wait for further changes before saving
	 * @return {Promise} Resolved once this change is saved, or replaced by a later one.
	 */
	const choose = ( feature, value, delay = 0 ) => {
		if (
			! F[ feature ] ||
			F[ feature ].locked ||
			! isValid( feature, value )
		) {
			return Promise.resolve();
		}
		if ( ! ( feature in saved ) ) {
			saved[ feature ] = state[ feature ];
		}
		setValue( feature, value );
		const previous = timers[ feature ];
		if ( previous ) {
			clearTimeout( previous.id );
			previous.resolve();
		}
		return new Promise( ( resolve ) => {
			timers[ feature ] = {
				resolve,
				id: setTimeout( () => {
					delete timers[ feature ];
					chains[ feature ] = (
						chains[ feature ] || Promise.resolve()
					)
						.then( () => commit( feature ) )
						.catch( () => null )
						.finally( resolve );
				}, delay ),
			};
		} );
	};

	/**
	 * The value one press of a stepper button gives: a step from the current number, or from the feature's
	 * starting number at a non-numeric default, kept inside the range. Null when + is pressed at a default that is
	 * already the widest (full width).
	 *
	 * @param {string} feature
	 * @param {number} direction 1 or -1
	 * @return {string|null} The new value.
	 */
	const stepped = ( feature, direction ) => {
		const m = F[ feature ].stepper;
		const value = state[ feature ];
		const number = isNumber( value );
		if ( ! number && direction > 0 && m.defaultismax ) {
			return null;
		}
		const from = number ? Number( value ) : m.start;
		return String(
			Math.min( m.max, Math.max( m.min, from + direction * m.step ) )
		);
	};

	const pressStep = ( button ) => {
		const feature = button.dataset.feature;
		if (
			! F[ feature ] ||
			! F[ feature ].stepper ||
			isDisabled( button ) ||
			F[ feature ].locked
		) {
			return false;
		}
		if ( button.dataset.action === 'stepdefault' ) {
			choose( feature, F[ feature ].default );
			return true;
		}
		const value = stepped(
			feature,
			button.dataset.action === 'stepup' ? 1 : -1
		);
		if ( value === null ) {
			return false;
		}
		choose( feature, value, SAVE_DELAY );
		return true;
	};

	const release = () => {
		if ( held ) {
			clearTimeout( held.timer );
			held = null;
		}
	};

	/**
	 * Apply the number typed in a stepper's field: rounded to the feature's encoding, or the default when the field
	 * is empty. An entry that is not a number in the range is put back and announced.
	 *
	 * @param {HTMLInputElement} field
	 */
	const applyField = ( field ) => {
		const feature = field.dataset.feature;
		if ( ! F[ feature ] || ! F[ feature ].stepper || F[ feature ].locked ) {
			return;
		}
		const m = F[ feature ].stepper;
		const typed = field.value.trim();
		// Accept a typographic minus, the user's decimal separator or a point, and a trailing unit such as % or em.
		const text = typed
			.replace( /−/g, '-' )
			.replace( /\s+/g, '' )
			.split( config.decsep )
			.join( '.' )
			.replace( /(\d)[^\d.]+$/, '$1' );
		let value = null;
		if ( typed === '' ) {
			value = F[ feature ].default;
		} else if ( /^-?(\d+\.?\d*|\.\d+)$/.test( text ) ) {
			value = String( Math.round( Number( text ) * m.scale ) || 0 );
		}
		if ( value === state[ feature ] ) {
			showStepper( feature );
			return;
		}
		if ( value === null || ! isValid( feature, value ) ) {
			showStepper( feature );
			announce(
				sprintf(
					/* translators: 1: what was typed, 2: name of a setting, 3: smallest value, 4: largest value */
					__(
						'%1$s was not applied to %2$s: enter a number from %3$s to %4$s.',
						'jalt-accessibility'
					),
					typed,
					featureLabel( feature ),
					userNumber( feature, m.min ),
					userNumber( feature, m.max )
				)
			);
			return;
		}
		choose( feature, value );
	};

	/**
	 * Whether the user may change a feature from the panel.
	 *
	 * @param {string} feature
	 * @return {boolean} Whether it is changeable.
	 */
	const isChangeable = ( feature ) =>
		!! F[ feature ] && ! F[ feature ].locked;

	/**
	 * Apply a profile. It replaces the user's settings: every feature the user can change takes the profile's
	 * value, or the site default when the profile leaves it out (a saved custom scheme stays saved, for later).
	 * Confirm first if the user has changed anything they could change.
	 *
	 * @param {HTMLElement} button
	 */
	const applyProfile = async ( button ) => {
		const profile = config.profiles.find(
			( p ) => p.id === button.dataset.profile
		);
		if ( ! profile ) {
			return;
		}
		const changed = Object.keys( F ).some(
			( f ) => isChangeable( f ) && state[ f ] !== F[ f ].site
		);
		// A native confirm is deliberate: it sits above the dialog and is keyboard and screen reader accessible.
		if (
			changed &&
			// eslint-disable-next-line no-alert
			! window.confirm(
				__(
					'Replace all your settings with this profile? Settings the profile does not include go back to the site default.',
					'jalt-accessibility'
				)
			)
		) {
			return;
		}
		for ( const feature of Object.keys( F ) ) {
			const value = Object.prototype.hasOwnProperty.call(
				profile.values,
				feature
			)
				? profile.values[ feature ]
				: F[ feature ].site;
			if ( isChangeable( feature ) && state[ feature ] !== value ) {
				await choose( feature, value );
			}
		}
		announce(
			sprintf(
				/* translators: %s: name of a profile */
				__( 'Profile applied: %s', 'jalt-accessibility' ),
				profile.name
			)
		);
	};

	/**
	 * Reset everything to the site defaults.
	 *
	 * @return {Promise<boolean>} Whether the reset was saved.
	 */
	const resetAll = async () => {
		// The defaults show at once, as every change does; the old values come back if the reset is refused.
		const before = Object.assign( {}, state );
		Object.keys( F ).forEach( ( f ) => setValue( f, F[ f ].site ) );
		try {
			await enqueue( reset );
		} catch {
			Object.keys( F ).forEach( ( f ) => setValue( f, before[ f ] ) );
			announce(
				sprintf(
					/* translators: %s: name of a setting */
					__(
						'Your change to %s could not be saved.',
						'jalt-accessibility'
					),
					__( 'Reset All', 'jalt-accessibility' )
				)
			);
			return false;
		}
		Object.keys( F ).forEach( ( f ) => {
			if ( state[ f ] === F[ f ].site ) {
				saved[ f ] = F[ f ].site;
			}
		} );
		const custom = panel.querySelector(
			'.ja11y-swatch[data-value="custom"]'
		);
		if ( custom ) {
			custom.remove();
		}
		announce(
			__(
				'All settings are back to the site defaults.',
				'jalt-accessibility'
			)
		);
		return true;
	};

	/**
	 * Undo the settings taken from the device on a first visit: a reset, applied live like every other choice so
	 * the panel stays open; the note goes and focus moves to Reset All.
	 */
	const undoDevice = async () => {
		if ( await resetAll() ) {
			const note = panel.querySelector( '.ja11y-devicenote' );
			if ( note ) {
				note.remove();
			}
			const resetButton = panel.querySelector( '[data-action="reset"]' );
			if ( resetButton ) {
				resetButton.focus();
			}
		}
	};

	/* ---------------------------------------------------------------- Opening and closing */

	const returnTarget = () =>
		[ opener, document.querySelector( '.ja11y-launcher' ) ].find(
			isVisible
		) || null;

	/**
	 * Open the dialog. Focus goes to the first setting, not to Reset All, which would wipe every setting on a
	 * repeated Enter.
	 *
	 * @param {HTMLElement|null} from the control that opened it
	 */
	const open = ( from ) => {
		if ( ! panel.firstChild ) {
			build();
		}
		opener = from || panel.ownerDocument.activeElement;
		panel.hidden = false;
		document
			.querySelectorAll( CONTROLS )
			.forEach( ( b ) => b.setAttribute( 'aria-expanded', 'true' ) );
		hideView( false );
		closeDrawer( false );
		document.dispatchEvent( new window.CustomEvent( 'jalt-a11y:open' ) );
		const first =
			firstOperable( panel.querySelector( '.ja11y-grid' ) ) ||
			firstOperable( panel );
		if ( first ) {
			first.focus();
		}
	};

	/**
	 * Close the dialog.
	 *
	 * @param {boolean} returnFocus false when the user clicked elsewhere, so focus stays where they clicked
	 */
	const close = ( returnFocus = true ) => {
		panel.hidden = true;
		document
			.querySelectorAll( CONTROLS )
			.forEach( ( b ) => b.setAttribute( 'aria-expanded', 'false' ) );
		const target = returnFocus ? returnTarget() : null;
		if ( target ) {
			target.focus();
		}
	};

	/**
	 * Whether a keydown is the Alt+A shortcut. Characters typed with Alt/Option (macOS å, Polish ą) are never
	 * taken: the physical-key fallback only applies when the key produced no character.
	 *
	 * @param {KeyboardEvent} e
	 * @return {boolean} Whether it is the shortcut.
	 */
	const isShortcut = ( e ) => {
		if (
			! e.altKey ||
			e.ctrlKey ||
			e.metaKey ||
			e.repeat ||
			typeof e.key !== 'string'
		) {
			return false;
		}
		if ( e.key === 'a' || e.key === 'A' ) {
			return true;
		}
		const editable =
			e.target instanceof window.Element &&
			e.target.closest( EDITABLE ) !== null;
		return e.code === 'KeyA' && e.key.length !== 1 && ! editable;
	};

	/* ---------------------------------------------------------------- Events */

	const showReadTile = () => {
		const effects = window.jaltA11yEffects;
		const t = tileOf( 'read' );
		const d = panel && panel.querySelector( '#ja11y-drawer-read' );
		const none = !! effects && effects.voices.available === false;
		if ( t ) {
			t.hidden = none;
		}
		if ( d && none && ! d.hidden ) {
			d.hidden = true;
			t.setAttribute( 'aria-expanded', 'false' );
		}
	};

	/**
	 * Disable the colour, saturation and links controls while forced colours are active, and show "Controlled by
	 * your device" as the colour tile's value. Controls locked by the admin are never changed.
	 */
	const initForcedColours = () => {
		const forced = window.matchMedia( '(forced-colors: active)' );
		const mark = () => {
			panel
				.querySelectorAll(
					'.ja11y-swatch, [data-action="customcolours"], .ja11y-tile[data-tile="colour"], .ja11y-tile[data-tile="saturation"], .ja11y-tile[data-tile="links"], .ja11y-option[data-feature="saturation"], .ja11y-option[data-feature="links"]'
				)
				.forEach( ( node ) => {
					if ( forced.matches ) {
						if ( node.getAttribute( 'aria-disabled' ) !== 'true' ) {
							node.setAttribute( 'aria-disabled', 'true' );
							node.setAttribute( 'data-ja11y-forced', '1' );
						}
					} else if ( node.hasAttribute( 'data-ja11y-forced' ) ) {
						node.removeAttribute( 'aria-disabled' );
						node.removeAttribute( 'data-ja11y-forced' );
					}
				} );
			const t = tileOf( 'colour' );
			if ( t ) {
				if ( forced.matches ) {
					t.dataset.forced = '1';
				} else {
					delete t.dataset.forced;
				}
				updateTile( 'colour' );
			}
		};
		mark();
		forced.addEventListener( 'change', mark );
	};

	const initPanelEvents = () => {
		panel.addEventListener( 'click', ( e ) => {
			const profile = e.target.closest( '.ja11y-profile' );
			if ( profile ) {
				applyProfile( profile );
				return;
			}
			// A locked tile still opens its drawer or view, which show the options and their lock.
			const t = e.target.closest( '.ja11y-tile[data-tile]' );
			if ( t ) {
				if ( t.dataset.kind === 'drawer' ) {
					toggleDrawer( t );
				} else {
					const v = showView( t );
					if ( v && t.dataset.tile === 'font' ) {
						loadFaces( v );
					}
				}
				return;
			}
			const step = e.target.closest(
				'.ja11y-step[data-action], .ja11y-stepdefault'
			);
			if ( step ) {
				if ( step.dataset.pressed ) {
					delete step.dataset.pressed; // Already stepped on pointerdown.
				} else {
					pressStep( step );
				}
				return;
			}
			const opt = e.target.closest( '.ja11y-option[data-feature]' );
			if ( opt ) {
				if ( ! isDisabled( opt ) ) {
					choose( opt.dataset.feature, opt.dataset.value );
				}
				return;
			}
			if ( e.target.closest( '[data-action="back"]' ) ) {
				hideView( true );
			} else if ( e.target.closest( '[data-action="close"]' ) ) {
				close();
			} else if ( e.target.closest( '[data-action="reset"]' ) ) {
				resetAll();
			} else if ( e.target.closest( '[data-action="undodevice"]' ) ) {
				undoDevice();
			}
		} );

		// Radio groups: arrow keys, Home and End move focus between a group's options; Enter or Space chooses.
		panel.addEventListener( 'keydown', ( e ) => {
			if (
				e.altKey ||
				e.ctrlKey ||
				e.metaKey ||
				! ( e.target instanceof window.Element )
			) {
				return;
			}
			const opt = e.target.closest( OPTION );
			const group = opt && opt.closest( GROUP );
			if ( ! group ) {
				return;
			}
			if ( e.key === 'Enter' || e.key === ' ' ) {
				e.preventDefault();
				opt.click();
				return;
			}
			const all = optionsOf( group ).filter(
				( o ) => o.getClientRects().length > 0
			);
			const at = all.indexOf( opt );
			// Left and right follow the reading direction.
			const rtl = window.getComputedStyle( group ).direction === 'rtl';
			const step = {
				ArrowDown: 1,
				ArrowUp: -1,
				ArrowRight: rtl ? -1 : 1,
				ArrowLeft: rtl ? 1 : -1,
			}[ e.key ];
			let next;
			if ( step ) {
				next = all[ ( at + step + all.length ) % all.length ];
			} else if ( e.key === 'Home' ) {
				next = all[ 0 ];
			} else if ( e.key === 'End' ) {
				next = all[ all.length - 1 ];
			}
			if ( next ) {
				e.preventDefault();
				rove( group, next );
				next.focus();
			}
		} );

		// Escape goes back one step at a time: a view to the grid, an open drawer to its tile, then the dialog closes.
		// Tab is kept inside the dialog.
		panel.addEventListener( 'keydown', ( e ) => {
			if ( e.key === 'Escape' ) {
				e.preventDefault();
				if ( ! hideView( true ) && ! closeDrawer( true ) ) {
					close();
				}
				return;
			}
			if ( e.key !== 'Tab' ) {
				return;
			}
			const items = [ ...panel.querySelectorAll( FOCUSABLE ) ].filter(
				isVisible
			);
			const first = items[ 0 ];
			const last = items[ items.length - 1 ];
			if (
				e.shiftKey &&
				( panel.ownerDocument.activeElement === first ||
					! panel.contains( panel.ownerDocument.activeElement ) )
			) {
				e.preventDefault();
				last.focus();
			} else if (
				! e.shiftKey &&
				panel.ownerDocument.activeElement === last
			) {
				e.preventDefault();
				first.focus();
			}
		} );

		// Steppers: buttons step on a click or a key and repeat while held; the field applies a typed number on
		// Enter or when it loses focus.
		panel.addEventListener( 'pointerdown', ( e ) => {
			const button = e.target.closest( '.ja11y-step[data-action]' );
			if ( ! button || e.button !== 0 ) {
				return;
			}
			release();
			button.dataset.pressed = '1'; // The click that follows this press is not a second step.
			if ( ! pressStep( button ) ) {
				return;
			}
			const repeat = ( wait ) => {
				held = {
					button,
					timer: setTimeout( () => {
						if ( pressStep( button ) ) {
							repeat( REPEAT_INTERVAL );
						} else {
							release();
						}
					}, wait ),
				};
			};
			repeat( REPEAT_DELAY );
		} );
		document.addEventListener( 'pointerup', release );
		document.addEventListener( 'pointercancel', release );
		panel.addEventListener( 'pointerout', ( e ) => {
			if (
				held &&
				e.target.closest( '.ja11y-step' ) === held.button &&
				! held.button.contains( e.relatedTarget )
			) {
				release();
			}
		} );
		panel.addEventListener( 'keydown', ( e ) => {
			const step = e.target.closest( '.ja11y-step' );
			if ( step ) {
				delete step.dataset.pressed; // A key press is never the click of an earlier pointer press.
			}
			const field = e.target.closest( '.ja11y-stepvalue' );
			if ( field && e.key === 'Enter' ) {
				e.preventDefault();
				applyField( field );
			}
		} );
		panel.addEventListener( 'change', ( e ) => {
			const field = e.target.closest( '.ja11y-stepvalue' );
			if ( field ) {
				applyField( field );
			}
		} );
		document.addEventListener( 'jalt-a11y:voices', showReadTile );
	};

	/* ---------------------------------------------------------------- Device preferences */

	const flag = ( key, value ) => {
		try {
			if ( value === undefined ) {
				return window.sessionStorage.getItem( key );
			}
			if ( value === null ) {
				window.sessionStorage.removeItem( key );
			} else {
				window.sessionStorage.setItem( key, value );
			}
			return true;
		} catch {
			return value === undefined ? null : false;
		}
	};

	/**
	 * On a first visit, adopt the device's reduced-motion and more-contrast settings, then reload once. A
	 * sessionStorage guard is set before saving, so a failing save, or storage that cannot hold the guard, never
	 * produces a reload loop.
	 */
	const initDeviceSettings = async () => {
		const firstVisit = config.user
			? ! config.user.initialised
			: api.stored === null;
		if ( firstVisit && ! flag( 'jalt_a11y_devicetried' ) ) {
			const wants = {};
			if (
				window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches
			) {
				wants.motion = 'on';
			}
			if ( window.matchMedia( '(prefers-contrast: more)' ).matches ) {
				wants.colour = 'highcontrast';
			}
			// Without a working guard a reload could repeat, so do nothing then.
			if (
				Object.keys( wants ).length &&
				flag( 'jalt_a11y_devicetried', '1' )
			) {
				let count = 0;
				for ( const [ feature, value ] of Object.entries( wants ) ) {
					if (
						! isChangeable( feature ) ||
						! isValid( feature, value )
					) {
						continue;
					}
					try {
						await save( feature, value );
						count++;
					} catch {
						// Silent on purpose: the visitor did nothing.
					}
				}
				if ( count && flag( 'jalt_a11y_fromdevice', '1' ) ) {
					window.location.reload();
					return;
				}
			}
		}
		if ( flag( 'jalt_a11y_fromdevice' ) ) {
			flag( 'jalt_a11y_fromdevice', null );
			deviceNote = true;
		}
	};

	/* ---------------------------------------------------------------- Start */

	/**
	 * For a logged-in user the server's copy is the source of truth: when the cookie differs (another device, a
	 * cleared cookie), rewrite it and show the server's values now.
	 */
	const resync = () => {
		if ( ! config.user ) {
			return;
		}
		const mirror = config.user.mirror;
		if ( JSON.stringify( stored ) === JSON.stringify( mirror ) ) {
			return;
		}
		writeCookie( mirror );
		const before = Object.assign( {}, state );
		Object.assign( state, api.effective( mirror ) );
		api.render( Object.assign( {}, state ), customVars() );
		Object.keys( state ).forEach( ( f ) => {
			if ( state[ f ] !== before[ f ] ) {
				document.dispatchEvent(
					new window.CustomEvent( 'jalt-a11y:changed', {
						detail: { feature: f, value: state[ f ] },
					} )
				);
			}
		} );
	};

	Object.assign( state, api.values );
	resync();

	const start = () => {
		panel = document.getElementById( PANEL_ID );
		if ( ! panel ) {
			return;
		}
		document.querySelectorAll( '.ja11y-launcher' ).forEach( ( l ) => {
			l.hidden = false;
		} );
		document.addEventListener( 'click', ( e ) => {
			const trigger =
				e.target instanceof window.Element
					? e.target.closest( TRIGGERS )
					: null;
			if ( trigger ) {
				e.preventDefault();
				if ( panel.hidden ) {
					open( trigger );
				} else {
					close();
				}
				return;
			}
			// The event's path is fixed at dispatch: a control the panel removed while handling this click (the
			// device note's Undo) is no longer in the panel by now, but the click was still inside it.
			if ( ! panel.hidden && ! e.composedPath().includes( panel ) ) {
				close( false );
			}
		} );
		if ( config.shortcut ) {
			document.addEventListener( 'keydown', ( e ) => {
				if ( isShortcut( e ) ) {
					e.preventDefault();
					if ( panel.hidden ) {
						open( null );
					} else {
						close();
					}
				}
			} );
		}
		// Keep the floating launcher off the focused element (WCAG 2.4.11).
		const launcher = document.querySelector( '.ja11y-launcher' );
		if ( launcher ) {
			document.addEventListener( 'focusin', ( e ) => {
				if ( ! ( e.target instanceof window.Element ) ) {
					return;
				}
				const r = e.target.getBoundingClientRect();
				const l = launcher.getBoundingClientRect();
				const overlaps =
					r.right > l.left &&
					r.left < l.right &&
					r.bottom > l.top &&
					r.top < l.bottom;
				launcher.classList.toggle(
					'ja11y-launcher-shifted',
					overlaps &&
						! panel.contains( e.target ) &&
						e.target !== launcher
				);
			} );
		}
		window.addEventListener( 'resize', () => {
			if ( ! panel.hidden ) {
				replaceDrawer();
			}
		} );
		initDeviceSettings();
	};

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start, { once: true } );
	} else {
		start();
	}

	// For the browser tests: the panel's state, read only.
	window.jaltA11yPanel = { state, open: () => open( null ) };
} )( window.wp, window.jaltA11y, window.jaltA11yColour, window.jaltA11yConfig );
