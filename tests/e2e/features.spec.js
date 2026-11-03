/**
 * The features on a real page, asserted with computed styles: text size (fixed pt/px/keyword sizes, nested sizes
 * not compounding, live changes), colour schemes over authored colours, images (hide/dim, background photos, the
 * hover lift, alt text once), focus ring, motion and line width.
 *
 * @package
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */
const { test, expect } = require( '@playwright/test' );
const {
	fixture,
	watchConsole,
	choose,
	css,
	openPanel,
} = require( './helpers' );

const px = ( v ) => parseFloat( v );

test.describe( 'features', () => {
	test( 'at the default size nothing is rewritten', async ( { page } ) => {
		await page.goto( fixture() );
		expect(
			await page.locator( '[data-test="px"]' ).getAttribute( 'style' )
		).toBe( 'font-size: 20px' );
		expect( px( await css( page, 'px', 'font-size' ) ) ).toBe( 20 );
	} );

	test( 'text size scales fixed inline sizes once, without compounding, and follows a new size live', async ( {
		page,
	} ) => {
		const clean = watchConsole( page );
		await page.goto( fixture() );
		// Theme text sized by a font-size preset (often px or a px clamp()) doubles too.
		const preset = px( await css( page, 'preset', 'font-size' ) );
		await choose( page, 'Text size', '200%' );
		await expect
			.poll(
				async () =>
					Math.round(
						( px( await css( page, 'preset', 'font-size' ) ) /
							preset ) *
							10
					) / 10
			)
			.toBe( 2 );
		await expect( page.locator( 'html' ) ).toHaveAttribute(
			'data-a11y-size',
			'200'
		);
		expect(
			px(
				await page
					.locator( 'html' )
					.evaluate( ( h ) => window.getComputedStyle( h ).fontSize )
			)
		).toBe( 32 );
		expect( px( await css( page, 'px', 'font-size' ) ) ).toBe( 40 );
		expect( px( await css( page, 'nested', 'font-size' ) ) ).toBe( 20 );
		expect( px( await css( page, 'pt', 'font-size' ) ) ).toBe( 32 );
		expect( px( await css( page, 'pt', 'line-height' ) ) ).toBe( 48 );
		expect( px( await css( page, 'keyword', 'font-size' ) ) ).toBe( 26 );
		// Authored boxes grow; images keep their height; editable regions are never rewritten.
		expect( px( await css( page, 'box', 'height' ) ) ).toBe( 80 );
		expect( px( await css( page, 'tallimg', 'height' ) ) ).toBe( 30 );
		expect(
			await page
				.locator( '[data-test="editable"]' )
				.getAttribute( 'style' )
		).toBe( 'font-size: 20px' );
		// The panel itself grows with the text.
		expect(
			px(
				await page
					.locator( '#jalt-accessibility-panel' )
					.evaluate( ( p ) => window.getComputedStyle( p ).fontSize )
			)
		).toBe( 32 );
		await page.getByRole( 'radio', { name: '150%', exact: true } ).click();
		expect( px( await css( page, 'px', 'font-size' ) ) ).toBe( 30 );
		expect( px( await css( page, 'nested', 'font-size' ) ) ).toBe( 15 );
		clean();
	} );

	test( 'a colour scheme recolours the page and authored inline colours, not images', async ( {
		page,
	} ) => {
		await page.goto( fixture() );
		const panel = page.getByRole( 'dialog', { name: 'Accessibility' } );
		await choose( page, 'Colours', 'High contrast' );
		// The low-contrast warning belongs to a custom scheme only.
		await expect( panel.locator( '.ja11y-warn' ) ).toBeHidden();
		await expect( page.locator( 'html' ) ).toHaveAttribute(
			'data-a11y-colour',
			'highcontrast'
		);
		expect(
			await page
				.locator( 'body' )
				.evaluate(
					( b ) => window.getComputedStyle( b ).backgroundColor
				)
		).toBe( 'rgb(0, 0, 0)' );
		expect( await css( page, 'authored', 'color' ) ).toBe(
			'rgb(255, 255, 255)'
		);
		expect( await css( page, 'authored', 'background-color' ) ).toBe(
			'rgba(0, 0, 0, 0)'
		);
		expect( await css( page, 'font', 'color' ) ).toBe(
			'rgb(255, 255, 255)'
		);
		// Themes may animate link colours (Astra: a { transition: all .2s }): wait for the settled value.
		await expect
			.poll( () => css( page, 'link', 'color' ) )
			.toBe( 'rgb(255, 255, 0)' );
		expect( await css( page, 'img', 'opacity' ) ).toBe( '1' );
		expect( await css( page, 'bgphoto', 'background-image' ) ).toContain(
			'w-logo-blue'
		);
		// Max Mega Menu and idea-flow's table of contents paint fixed colours (ID selectors, no !important): the
		// bar takes surface2, sub-menus and the contents box surface1, an open sub-menu's opener the hover surface,
		// and the opener (role="button") stays a link, not a filled button.
		const surfaces = {
			mmm: 'rgb(41, 41, 41)',
			'mmm-sub': 'rgb(22, 22, 22)',
			'mmm-opener': 'rgb(56, 56, 56)',
			'mmm-link': 'rgba(0, 0, 0, 0)',
			toc: 'rgb(22, 22, 22)',
			// The Events Calendar's list widget, striped by the site's own CSS: the stripes become the two
			// surface tiers, and an event's <article class="hentry"> takes its row's surface.
			'tec-odd': 'rgb(22, 22, 22)',
			'tec-even': 'rgb(41, 41, 41)',
			'tec-article': 'rgba(0, 0, 0, 0)',
		};
		for ( const [ id, bg ] of Object.entries( surfaces ) ) {
			expect( await css( page, id, 'background-color' ), id ).toBe( bg );
		}
		expect( await css( page, 'tec-month', 'color' ) ).toBe(
			'rgb(255, 255, 255)'
		);
		for ( const id of [ 'mmm-opener', 'mmm-link', 'toc-link' ] ) {
			await expect
				.poll( () => css( page, id, 'color' ), id )
				.toBe( 'rgb(255, 255, 0)' );
		}
		// Every scheme surface keeps 7:1 for the text the plugin recolours: spot-check the panel too.
		const dialog = page.locator( '#jalt-accessibility-panel' );
		expect(
			await dialog.evaluate(
				( d ) => window.getComputedStyle( d ).backgroundColor
			)
		).toBe( 'rgb(0, 0, 0)' );
	} );

	test( 'images: hidden with their alt text once, background photos dropped; dimmed with the hover lift', async ( {
		page,
	} ) => {
		await page.goto( fixture() );
		await choose( page, 'Images', 'Hidden, alt text shown' );
		expect( await css( page, 'img', 'visibility' ) ).toBe( 'hidden' );
		const alt = page.locator( '[data-test="img"] + .ja11y-alt' );
		await expect( alt ).toBeVisible();
		await expect( alt ).toHaveText( 'WordPress logo' );
		// Exactly once for assistive technology: the hidden image is out of the tree, the span is in it.
		await expect(
			page.getByRole( 'img', { name: 'WordPress logo' } )
		).toHaveCount( 0 );
		await expect(
			page.getByText( 'WordPress logo', { exact: true } )
		).toHaveCount( 1 );
		expect( await css( page, 'bgphoto', 'background-image' ) ).toBe(
			'none'
		);
		await expect( page.locator( '[data-test="bgtext"]' ) ).toBeVisible();

		await page
			.getByRole( 'radio', { name: 'Dimmed', exact: true } )
			.click();
		await expect( alt ).toBeHidden();
		expect( await css( page, 'img', 'opacity' ) ).toBe( '0.4' );
		expect( await css( page, 'bgphoto', 'box-shadow' ) ).toContain(
			'inset'
		);
		await page.keyboard.press( 'Escape' );
		await page.keyboard.press( 'Escape' );
		await page.locator( '[data-test="img"]' ).hover();
		expect( await css( page, 'img', 'opacity' ) ).toBe( '1' );
		await page.locator( '[data-test="imglink"]' ).hover();
		expect( await css( page, 'img2', 'opacity' ) ).toBe( '1' );
		await page.locator( '[data-test="bgphoto"]' ).hover();
		expect( await css( page, 'bgphoto', 'box-shadow' ) ).toBe( 'none' );
	} );

	test( 'focus ring, line width, links and stopped motion', async ( {
		page,
	} ) => {
		await page.goto( fixture() );
		await choose( page, 'Focus ring', 'Strong' );
		await choose( page, 'Links', 'Underline and outline' );
		await choose( page, 'Motion', 'Stopped' );
		await page.keyboard.press( 'Escape' );
		await page.keyboard.press( 'Escape' );
		await page.locator( '[data-test="link"]' ).focus();
		await page.keyboard.press( 'Shift+Tab' );
		await page.keyboard.press( 'Tab' );
		expect( await css( page, 'link', 'outline-style' ) ).toBe( 'solid' );
		expect( await css( page, 'link', 'text-decoration-line' ) ).toContain(
			'underline'
		);
		expect(
			parseFloat( await css( page, 'spin', 'animation-duration' ) )
		).toBeLessThan( 0.001 );
		await expect(
			page.locator( '[data-test="gif"] + canvas' )
		).toHaveCount( 1 );
	} );

	test( 'line width limits text blocks in the main content', async ( {
		page,
	} ) => {
		await page.goto( fixture() );
		const dialog = await openPanel( page );
		await dialog.getByRole( 'button', { name: /^Line width,/ } ).click();
		await dialog.getByRole( 'button', { name: 'Less' } ).click();
		await expect( page.locator( 'html' ) ).toHaveAttribute(
			'data-a11y-narrow',
			'90'
		);
		expect( await css( page, 'li', 'max-inline-size' ) ).toMatch( /px$/ );
		expect(
			await dialog.evaluate(
				( d ) => window.getComputedStyle( d ).maxInlineSize
			)
		).not.toMatch( /ch$/ );
	} );

	test( 'the large cursor shows over every control but text entry', async ( {
		page,
	} ) => {
		await page.goto( fixture() );
		await choose( page, 'Cursor', 'Large' );
		const cursors = await page.evaluate( () => {
			const box = document.createElement( 'p' );
			box.innerHTML =
				'<input type="checkbox" id="t-check"> <input type="radio" id="t-radio">' +
				' <select id="t-select"><option>A</option></select> <button type="button" id="t-button">B</button>' +
				' <input type="text" id="t-text"> <textarea id="t-area"></textarea>';
			document.body.append( box );
			return Object.fromEntries(
				[ ...box.querySelectorAll( '[id]' ) ].map( ( el ) => [
					el.id,
					window.getComputedStyle( el ).cursor,
				] )
			);
		} );
		for ( const id of [ 't-check', 't-radio', 't-select', 't-button' ] ) {
			expect( cursors[ id ], id ).toContain( 'cursor.svg' );
		}
		for ( const id of [ 't-text', 't-area' ] ) {
			expect( cursors[ id ], id ).not.toContain( 'cursor.svg' );
		}
	} );

	test( 'icons inside a highlighted link follow its text colour', async ( {
		page,
	} ) => {
		await page.goto( fixture() );
		await choose( page, 'Links', 'Highlighted' );
		const colour = await page.evaluate( () => {
			const p = document.createElement( 'p' );
			p.innerHTML =
				'<a href="#"><i class="icon" id="t-icon" style="color: #fff">*</i> Bell</a>';
			document.body.append( p );
			return window.getComputedStyle(
				document.getElementById( 't-icon' )
			).color;
		} );
		expect( colour ).toBe( 'rgb(29, 33, 37)' );
	} );
} );
