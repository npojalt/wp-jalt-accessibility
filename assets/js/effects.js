/**
 * The features that need a script as well as CSS: fixed inline sizes (text size), alt text for hidden images,
 * stopped motion (animated GIFs and video), the reading guide and the read-aloud bar. Each starts only when its
 * feature is on, and follows the jalt-a11y:changed event that the panel dispatches on document.
 *
 * @param {Object} wp     The WordPress script globals (wp.i18n, wp.blocks...).
 * @param {Object} config The page configuration (window.jaltA11yConfig).
 * @package
 * @copyright 2023 Ponlawat Weerapanpisit <ponlawat_w@outlook.co.th>
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */
( function ( wp, config ) {
	'use strict';

	if ( ! config || window !== window.top ) {
		return;
	}
	const { __ } = wp.i18n;
	const html = document.documentElement;
	const sel = config.selectors;
	const UI = '.ja11y-panel, .ja11y-launcher, .ja11y-readbar, .ja11y-guide';
	const EXCLUDE = UI + ( sel.skip ? ', ' + sel.skip : '' );

	/**
	 * Run a callback on every change of one feature.
	 *
	 * @param {string}                  feature
	 * @param {(value: string) => void} callback receives the new value
	 */
	const onChange = ( feature, callback ) => {
		document.addEventListener( 'jalt-a11y:changed', ( e ) => {
			if ( e.detail && e.detail.feature === feature ) {
				callback( e.detail.value );
			}
		} );
	};

	/**
	 * Run once the document has been parsed.
	 *
	 * @param {() => void} callback
	 */
	const ready = ( callback ) => {
		if ( document.readyState === 'loading' ) {
			document.addEventListener( 'DOMContentLoaded', callback, {
				once: true,
			} );
		} else {
			callback();
		}
	};

	/*
	 * Inline sizes. The text size scales the root font size, which moves rem, em and % sizes but not absolute units
	 * or keywords. An inline font-size or line-height in pt, px, pc, in, cm, mm or Q (the editors and pasted Word text
	 * write these) becomes calc(<value> * var(--a11y-size, 100) / 100): unchanged at 100%, and it follows later size
	 * changes without another pass. A font-size keyword becomes its rem equivalent. In authored content only, a fixed
	 * inline height, min-height or max-height scales the same way, so a fixed box grows with its text instead of
	 * clipping it; images, media, frames and maths keep theirs. Nothing runs until a size other than the default is
	 * chosen; from then on, content added to the page later is handled too. Editable regions and the plugin's own UI
	 * are left alone, so a rewritten value can never be saved into content.
	 */
	const inlineSize = ( () => {
		const SELECTOR = '[style*="font-size" i], [style*="height" i]';
		const SKIP = '[contenteditable], ' + EXCLUDE;
		const MEDIA =
			'img, picture, svg, video, audio, iframe, canvas, object, embed, math, .MathJax, mjx-container';
		const BOXES = [ 'height', 'min-height', 'max-height' ];
		const ABSOLUTE = /^(\d*\.?\d+)(px|pt|pc|in|cm|mm|q)$/i;
		const KEYWORDS = {
			'xx-small': '0.5625rem',
			'x-small': '0.625rem',
			small: '0.8125rem',
			medium: '1rem',
			large: '1.125rem',
			'x-large': '1.5rem',
			'xx-large': '2rem',
			'xxx-large': '3rem',
		};
		let started = false;

		const scaled = ( value ) =>
			ABSOLUTE.test( value )
				? 'calc(' + value + ' * var(--a11y-size, 100) / 100)'
				: null;

		const rewrite = ( el ) => {
			const value = ( p ) =>
				el.style.getPropertyValue( p ).trim().toLowerCase();
			const size = value( 'font-size' );
			const changes = {
				'font-size': KEYWORDS[ size ] || scaled( size ),
				'line-height': scaled( value( 'line-height' ) ),
			};
			BOXES.forEach( ( p ) => {
				changes[ p ] = scaled( value( p ) );
			} );
			const props = Object.keys( changes ).filter(
				( p ) => changes[ p ]
			);
			if ( ! props.length || el.closest( SKIP ) ) {
				return;
			}
			const boxes =
				sel.content &&
				el.closest( sel.content ) &&
				! el.closest( MEDIA );
			props
				.filter( ( p ) => boxes || ! BOXES.includes( p ) )
				.forEach( ( p ) =>
					el.style.setProperty(
						p,
						changes[ p ],
						el.style.getPropertyPriority( p )
					)
				);
		};

		const scan = ( root ) => {
			if ( root.matches( SELECTOR ) ) {
				rewrite( root );
			}
			root.querySelectorAll( SELECTOR ).forEach( rewrite );
		};

		const start = () => {
			if (
				started ||
				! html.hasAttribute( 'data-a11y-size' ) ||
				! document.body
			) {
				return;
			}
			started = true;
			scan( document.body );
			new window.MutationObserver( ( records ) =>
				records.forEach( ( r ) =>
					r.addedNodes.forEach( ( n ) => {
						if ( n.nodeType === window.Node.ELEMENT_NODE ) {
							scan( n );
						}
					} )
				)
			).observe( document.body, { childList: true, subtree: true } );
		};

		return () => {
			ready( start );
			onChange( 'size', start );
		};
	} )();

	/*
	 * Alt text for hidden images. The text must reach assistive technology exactly once: while Images is "hide" the
	 * stylesheet hides the image with visibility:hidden, which takes it (and its alt) out of the accessibility tree,
	 * and shows the span right after it; otherwise the span is display:none and the image carries the alt itself.
	 */
	const images = ( () => {
		const SELECTOR =
			'img:not(.avatar, .emoji, .wp-smiley, .custom-logo, [class*="icon"])';

		const addAlts = () => {
			document.querySelectorAll( SELECTOR ).forEach( ( img ) => {
				if (
					img.dataset.ja11yAlt ||
					! img.alt ||
					img.closest( EXCLUDE )
				) {
					return;
				}
				const span = document.createElement( 'span' );
				span.className = 'ja11y-alt';
				span.textContent = img.alt;
				img.after( span );
				img.dataset.ja11yAlt = '1';
			} );
		};

		return () => {
			ready( () => {
				if ( html.getAttribute( 'data-a11y-images' ) === 'hide' ) {
					addAlts();
				}
			} );
			onChange( 'images', ( value ) => {
				if ( value === 'hide' ) {
					addAlts();
				}
			} );
		};
	} )();

	/*
	 * Stop motion: pause playing video and freeze animated GIFs (the stylesheet stops CSS animation). Only
	 * same-origin images are frozen: a canvas drawn from another origin would taint, and nothing cross-origin is
	 * fetched. Images whose URL does not say .gif are asked about with a HEAD request, at most 30 per pass.
	 */
	const motion = ( () => {
		const MAX_HEADS = 30;
		const frozen = new Map();
		const verdicts = new Map();
		let headsSent = 0;

		const isSameOrigin = ( img ) => {
			try {
				return (
					new URL( img.currentSrc, window.location.href ).origin ===
					window.location.origin
				);
			} catch {
				return false;
			}
		};

		const isGif = ( img ) => {
			if (
				! img.currentSrc ||
				! img.complete ||
				! img.naturalWidth ||
				! isSameOrigin( img )
			) {
				return Promise.resolve( false );
			}
			if ( /\.gif(\?|#|$)/i.test( img.currentSrc ) ) {
				return Promise.resolve( true );
			}
			const url = img.currentSrc;
			if ( ! verdicts.has( url ) ) {
				if ( headsSent >= MAX_HEADS ) {
					return Promise.resolve( false );
				}
				headsSent++;
				verdicts.set(
					url,
					window
						.fetch( url, {
							method: 'HEAD',
							credentials: 'same-origin',
						} )
						.then( ( r ) =>
							(
								r.headers.get( 'Content-Type' ) || ''
							).startsWith( 'image/gif' )
						)
						.catch( () => false )
				);
			}
			return verdicts.get( url );
		};

		const freeze = ( img ) => {
			if ( frozen.has( img ) || ! img.complete || ! img.naturalWidth ) {
				return;
			}
			const c = document.createElement( 'canvas' );
			c.width = img.naturalWidth;
			c.height = img.naturalHeight;
			c.style.width = img.width + 'px';
			c.style.height = img.height + 'px';
			c.className = img.className;
			if ( img.alt ) {
				c.setAttribute( 'role', 'img' );
				c.setAttribute( 'aria-label', img.alt );
			} else {
				c.setAttribute( 'aria-hidden', 'true' );
			}
			try {
				c.getContext( '2d' ).drawImage( img, 0, 0 );
			} catch {
				return;
			}
			img.style.display = 'none';
			img.after( c );
			frozen.set( img, c );
		};

		const isOn = () => html.getAttribute( 'data-a11y-motion' ) === 'on';

		const set = async ( stop ) => {
			document.querySelectorAll( 'video' ).forEach( ( v ) => {
				if ( stop && ! v.paused ) {
					v.pause();
					v.dataset.ja11yPaused = '1';
				} else if ( ! stop && v.dataset.ja11yPaused ) {
					delete v.dataset.ja11yPaused;
				}
				v.autoplay = ! stop && v.hasAttribute( 'autoplay' );
			} );
			if ( stop ) {
				headsSent = 0;
				for ( const img of document.querySelectorAll( 'body img' ) ) {
					if ( img.closest( EXCLUDE ) ) {
						continue;
					}
					// Motion may have been switched back on while a HEAD request was in flight.
					if ( ( await isGif( img ) ) && isOn() ) {
						freeze( img );
					}
				}
			} else {
				frozen.forEach( ( c, img ) => {
					c.remove();
					img.style.display = '';
				} );
				frozen.clear();
			}
		};

		return () => {
			// Images must have loaded to be drawn.
			const begin = () => {
				if ( isOn() ) {
					set( true );
				}
			};
			if ( document.readyState === 'complete' ) {
				begin();
			} else {
				window.addEventListener( 'load', begin, { once: true } );
			}
			onChange( 'motion', ( value ) => set( value === 'on' ) );
		};
	} )();

	/*
	 * Reading ruler and mask that follow the pointer, drawn in px over the page, never focusable and never taking
	 * pointer events.
	 */
	const guide = ( () => {
		let el = null;
		let y = 0;
		let queued = false;

		const draw = () => {
			queued = false;
			if ( el ) {
				el.style.setProperty( '--ja11y-guide-y', y + 'px' );
			}
		};

		const set = ( value ) => {
			if ( value !== 'ruler' && value !== 'mask' ) {
				if ( el ) {
					el.remove();
				}
				el = null;
				return;
			}
			if ( ! el ) {
				el = document.createElement( 'div' );
				el.setAttribute( 'aria-hidden', 'true' );
				document.body.appendChild( el );
			}
			el.className = 'ja11y-guide ja11y-guide-' + value;
			draw();
		};

		return () => {
			ready( () =>
				set( html.getAttribute( 'data-a11y-guide' ) || 'off' )
			);
			document.addEventListener(
				'pointermove',
				( e ) => {
					y = e.clientY;
					if ( el && ! queued ) {
						queued = true;
						window.requestAnimationFrame( draw );
					}
				},
				{ passive: true }
			);
			onChange( 'guide', set );
		};
	} )();

	/*
	 * Read aloud with the browser's own on-device voices; nothing leaves the browser. It reads the selection, or
	 * the main content, sentence by sentence in chunks of at most 200 characters. A new token cancels the callbacks
	 * of an older reading (cancel() fires onerror). Escape is not handled here: it closes the panel.
	 */
	const read = ( () => {
		const CHUNK = 200;
		const state = { available: null };
		let token = 0;
		let chunks = [];
		let index = 0;
		let bar = null;
		let message = null;
		let on = false;

		const split = ( text ) => {
			const sentences =
				text
					.replace( /\s+/g, ' ' )
					.match( /[^.!?。！？]+[.!?。！？]*\s*/g ) || [];
			const out = [];
			sentences.forEach( ( s ) => {
				while ( s.length > CHUNK ) {
					const space = s.lastIndexOf( ' ', CHUNK );
					const cut = space > 0 ? space : CHUNK;
					out.push( s.slice( 0, cut ) );
					s = s.slice( cut );
				}
				if ( s.trim() ) {
					out.push( s );
				}
			} );
			return out;
		};

		const voice = () => {
			const lang = ( html.lang || 'en' ).toLowerCase();
			const voices = window.speechSynthesis
				.getVoices()
				.filter( ( v ) => v.localService );
			return (
				voices.find( ( v ) => v.lang.toLowerCase() === lang ) ||
				voices.find( ( v ) =>
					v.lang.toLowerCase().startsWith( lang.split( '-' )[ 0 ] )
				) ||
				null
			);
		};

		const halt = () => {
			token++;
			window.speechSynthesis.cancel();
		};

		const speak = ( rate, chosen ) => {
			const mine = ++token;
			const next = () => {
				if ( mine !== token || index >= chunks.length ) {
					return;
				}
				const u = new window.SpeechSynthesisUtterance(
					chunks[ index ]
				);
				u.voice = chosen;
				u.lang = chosen.lang;
				u.rate = rate;
				const advance = () => {
					if ( mine === token ) {
						index++;
						next();
					}
				};
				u.onend = advance;
				u.onerror = advance;
				window.speechSynthesis.speak( u );
			};
			next();
		};

		const source = () => {
			const selection = html.ownerDocument.defaultView
				.getSelection()
				.toString()
				.trim();
			if ( selection ) {
				return selection;
			}
			const main =
				( sel.main && document.querySelector( sel.main ) ) ||
				document.body;
			return main.innerText;
		};

		const button = ( action, label, primary ) => {
			const b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'ja11y-btn' + ( primary ? ' ja11y-btn-primary' : '' );
			b.dataset.read = action;
			b.textContent = label;
			return b;
		};

		const build = () => {
			bar = document.createElement( 'div' );
			bar.className = 'ja11y-readbar';
			bar.setAttribute( 'role', 'region' );
			bar.setAttribute(
				'aria-label',
				__( 'Read aloud', 'jalt-accessibility' )
			);
			bar.hidden = true;
			const rate = document.createElement( 'select' );
			rate.dataset.read = 'rate';
			[ '0.8', '1', '1.25', '1.5' ].forEach( ( r ) => {
				const o = document.createElement( 'option' );
				o.value = r;
				o.textContent = r + '×';
				o.selected = r === '1';
				rate.appendChild( o );
			} );
			const label = document.createElement( 'label' );
			label.className = 'ja11y-rate';
			label.append( __( 'Speed', 'jalt-accessibility' ), ' ', rate );
			message = document.createElement( 'span' );
			message.className = 'ja11y-readmsg';
			message.setAttribute( 'role', 'status' );
			bar.append(
				button( 'play', __( 'Read', 'jalt-accessibility' ), true ),
				button( 'stop', __( 'Stop', 'jalt-accessibility' ), false ),
				button(
					'restart',
					__( 'Restart', 'jalt-accessibility' ),
					false
				),
				label,
				message
			);
			bar.addEventListener( 'click', ( e ) => {
				const target = e.target.closest( '[data-read]' );
				const action = target ? target.dataset.read : '';
				if ( ! [ 'play', 'stop', 'restart' ].includes( action ) ) {
					return;
				}
				halt();
				message.textContent = '';
				if ( action === 'stop' ) {
					return;
				}
				const chosen = voice();
				if ( ! chosen ) {
					message.textContent = __(
						'No speech voice is available in this browser.',
						'jalt-accessibility'
					);
					return;
				}
				if ( action === 'play' ) {
					chunks = split( source() );
				}
				index = 0;
				speak( parseFloat( rate.value ), chosen );
			} );
			document.body.appendChild( bar );
		};

		// Without an on-device voice the tile is hidden, so the bar is hidden too: a saved Read = on would otherwise
		// leave a bar on screen that nothing in the panel can turn off.
		const show = () => {
			const visible = on && state.available !== false;
			if ( visible && ! bar ) {
				build();
			}
			if ( bar ) {
				bar.hidden = ! visible;
			}
			if ( ! visible ) {
				halt();
			}
		};

		const check = () => {
			const was = state.available;
			state.available = !! voice();
			if ( was !== state.available ) {
				document.dispatchEvent(
					new window.CustomEvent( 'jalt-a11y:voices', {
						detail: { available: state.available },
					} )
				);
			}
			show();
		};

		return {
			state,
			init: () => {
				if ( ! ( 'speechSynthesis' in window ) ) {
					state.available = false;
					return;
				}
				on = html.getAttribute( 'data-a11y-read' ) === 'on';
				window.speechSynthesis.addEventListener(
					'voiceschanged',
					check
				);
				window.setTimeout( check, 1500 );
				ready( show );
				onChange( 'read', ( value ) => {
					on = value === 'on';
					show();
				} );
				window.addEventListener( 'pagehide', halt );
			},
		};
	} )();

	inlineSize();
	images();
	motion();
	guide();
	read.init();

	window.jaltA11yEffects = { voices: read.state };
} )( window.wp, window.jaltA11yConfig );
